<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Candidate;
use App\Models\JobApplication;
use App\Models\JobCategory;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PublicCareerController extends Controller
{
    public function index(Request $request): View
    {
        $query = JobPosting::with(['category', 'department'])->where('status', 'open');

        if ($term = $request->string('q')->trim()->toString()) {
            $query->where(fn ($q) => $q->where('title', 'like', "%{$term}%")
                ->orWhere('location', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%"));
        }
        if ($request->filled('category')) {
            $query->where('job_category_id', $request->integer('category'));
        }
        if ($request->filled('mode')) {
            $query->where('work_mode', $request->string('mode'));
        }

        return view('careers.index', [
            'jobs' => $query->latest('posted_date')->paginate(9)->withQueryString(),
            'categories' => JobCategory::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function show(JobPosting $jobPosting): View
    {
        abort_unless($jobPosting->status === 'open', 404);

        $jobPosting->load(['category', 'department']);

        return view('careers.show', [
            'job' => $jobPosting,
            'related' => JobPosting::where('status', 'open')->whereKeyNot($jobPosting->id)->limit(3)->get(),
        ]);
    }

    public function apply(Request $request, JobPosting $jobPosting): RedirectResponse
    {
        abort_unless($jobPosting->status === 'open', 404);

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'current_company' => ['nullable', 'string', 'max:120'],
            'current_designation' => ['nullable', 'string', 'max:120'],
            'experience_years' => ['nullable', 'numeric', 'min:0', 'max:60'],
            'expected_salary' => ['nullable', 'numeric', 'min:0'],
            'notice_period' => ['nullable', 'string', 'max:40'],
            'skills' => ['nullable', 'string', 'max:1000'],
            'cover_letter' => ['nullable', 'string', 'max:4000'],
            'resume' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
            'consent' => ['accepted'],
        ]);

        $candidate = Candidate::firstOrCreate(
            ['email' => $data['email']],
            [
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'phone' => $data['phone'],
                'current_company' => $data['current_company'] ?? null,
                'current_designation' => $data['current_designation'] ?? null,
                'experience_years' => $data['experience_years'] ?? 0,
                'expected_salary' => $data['expected_salary'] ?? null,
                'notice_period' => $data['notice_period'] ?? null,
                'skills' => $data['skills'] ?? null,
                'source' => 'Website',
                'resume_path' => $request->file('resume')->store('candidates/resumes', 'public'),
            ]
        );

        $exists = JobApplication::where('job_posting_id', $jobPosting->id)->where('candidate_id', $candidate->id)->exists();
        if ($exists) {
            return back()->with('warning', 'You have already applied for this role. Our team will be in touch.');
        }

        $application = JobApplication::create([
            'application_no' => JobApplication::generateApplicationNo(),
            'job_posting_id' => $jobPosting->id,
            'candidate_id' => $candidate->id,
            'status' => 'applied',
            'cover_letter' => $data['cover_letter'] ?? null,
        ]);

        User::whereHas('role', fn ($q) => $q->whereIn('slug', [User::ROLE_SUPER_ADMIN, User::ROLE_HR_MANAGER, User::ROLE_HR_EXECUTIVE]))
            ->where('is_active', true)->get()
            ->each(fn (User $user) => AppNotification::send(
                $user,
                'New job application',
                $candidate->full_name.' applied for '.$jobPosting->title.'.',
                'info',
                route('recruitment.applications.show', $application),
                'user-plus'
            ));

        return back()->with('success', 'Thank you! Your application for '.$jobPosting->title.' has been received.');
    }
}
