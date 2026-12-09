<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\JobCategory;
use App\Models\JobPosting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JobPostingController extends Controller
{
    public function index(Request $request): View
    {
        $query = JobPosting::with(['category', 'department'])->withCount('applications');

        if ($term = $request->string('q')->trim()->toString()) {
            $query->where(fn ($q) => $q->where('title', 'like', "%{$term}%")->orWhere('location', 'like', "%{$term}%"));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('category')) {
            $query->where('job_category_id', $request->integer('category'));
        }

        $jobs = $query->latest('posted_date')->paginate(10)->withQueryString();

        return view('recruitment.jobs.index', [
            'jobs' => $jobs,
            'categories' => JobCategory::orderBy('name')->get(),
            'departments' => Department::orderBy('name')->get(),
            'stats' => [
                'open' => JobPosting::where('status', 'open')->count(),
                'closed' => JobPosting::where('status', 'closed')->count(),
                'applications' => \App\Models\JobApplication::count(),
                'hired' => \App\Models\JobApplication::where('status', 'hired')->count(),
            ],
        ]);
    }

    public function show(JobPosting $jobPosting): View
    {
        $jobPosting->load(['category', 'department', 'applications.candidate', 'applications.interviews']);

        return view('recruitment.jobs.show', [
            'job' => $jobPosting,
            'categories' => JobCategory::orderBy('name')->get(),
            'departments' => Department::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = JobPosting::generateSlug($data['title']);
        $data['created_by'] = auth()->id();

        $job = JobPosting::create($data);

        AuditLog::record('job_created', 'recruitment', 'Created job posting '.$job->title, $job);

        return back()->with('success', 'Job posting created.');
    }

    public function update(Request $request, JobPosting $jobPosting): RedirectResponse
    {
        $data = $this->validated($request);

        if ($data['title'] !== $jobPosting->title) {
            $data['slug'] = JobPosting::generateSlug($data['title']);
        }

        $jobPosting->update($data);

        AuditLog::record('job_updated', 'recruitment', 'Updated job posting '.$jobPosting->title, $jobPosting);

        return back()->with('success', 'Job posting updated.');
    }

    public function destroy(JobPosting $jobPosting): RedirectResponse
    {
        if ($jobPosting->applications()->exists()) {
            $jobPosting->update(['status' => 'closed']);

            return back()->with('warning', 'This job has applications, so it was closed instead of deleted.');
        }

        $jobPosting->delete();

        return back()->with('success', 'Job posting deleted.');
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'job_category_id' => ['nullable', 'exists:job_categories,id'],
            'department_id' => ['required', 'exists:departments,id'],
            'designation_id' => ['nullable', 'exists:designations,id'],
            'employment_type' => ['required', 'in:full_time,part_time,contract,intern,temporary'],
            'location' => ['required', 'string', 'max:120'],
            'work_mode' => ['required', 'in:onsite,remote,hybrid'],
            'experience_min' => ['nullable', 'integer', 'min:0', 'max:50'],
            'experience_max' => ['nullable', 'integer', 'min:0', 'max:50', 'gte:experience_min'],
            'salary_min' => ['nullable', 'numeric', 'min:0'],
            'salary_max' => ['nullable', 'numeric', 'min:0', 'gte:salary_min'],
            'vacancies' => ['required', 'integer', 'min:1', 'max:100'],
            'description' => ['required', 'string'],
            'requirements' => ['nullable', 'string'],
            'responsibilities' => ['nullable', 'string'],
            'status' => ['required', 'in:open,closed,on_hold,draft'],
            'posted_date' => ['required', 'date'],
            'closing_date' => ['nullable', 'date', 'after_or_equal:posted_date'],
        ]);

        return $data;
    }
}
