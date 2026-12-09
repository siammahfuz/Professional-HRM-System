<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Candidate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CandidateController extends Controller
{
    public function index(Request $request): View
    {
        $query = Candidate::withCount('applications');

        if ($term = $request->string('q')->trim()->toString()) {
            $query->where(fn ($q) => $q->where('first_name', 'like', "%{$term}%")
                ->orWhere('last_name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('skills', 'like', "%{$term}%"));
        }
        if ($request->filled('source')) {
            $query->where('source', $request->string('source'));
        }
        if ($request->filled('experience')) {
            $query->where('experience_years', '>=', $request->integer('experience'));
        }

        return view('recruitment.candidates.index', [
            'candidates' => $query->latest()->paginate(12)->withQueryString(),
            'sources' => Candidate::select('source')->whereNotNull('source')->distinct()->pluck('source'),
        ]);
    }

    public function show(Candidate $candidate): View
    {
        $candidate->load(['applications.job', 'applications.interviews']);

        return view('recruitment.candidates.show', ['candidate' => $candidate]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $candidate = Candidate::create($data);

        AuditLog::record('candidate_created', 'recruitment', 'Added candidate '.$candidate->full_name, $candidate);

        return back()->with('success', 'Candidate added.');
    }

    public function update(Request $request, Candidate $candidate): RedirectResponse
    {
        $data = $this->validated($request, $candidate);

        if ($request->hasFile('resume')) {
            if ($candidate->resume_path) {
                Storage::disk('public')->delete($candidate->resume_path);
            }
            $data['resume_path'] = $request->file('resume')->store('candidates/resumes', 'public');
        }

        $candidate->update($data);

        return back()->with('success', 'Candidate updated.');
    }

    public function destroy(Candidate $candidate): RedirectResponse
    {
        $candidate->delete();

        return back()->with('success', 'Candidate removed.');
    }

    protected function validated(Request $request, ?Candidate $candidate = null): array
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:150', Rule::unique('candidates', 'email')->ignore($candidate?->id)],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'gender' => ['nullable', 'in:male,female,other'],
            'date_of_birth' => ['nullable', 'date'],
            'current_company' => ['nullable', 'string', 'max:120'],
            'current_designation' => ['nullable', 'string', 'max:120'],
            'experience_years' => ['nullable', 'numeric', 'min:0', 'max:60'],
            'current_salary' => ['nullable', 'numeric', 'min:0'],
            'expected_salary' => ['nullable', 'numeric', 'min:0'],
            'notice_period' => ['nullable', 'string', 'max:40'],
            'skills' => ['nullable', 'string', 'max:1000'],
            'source' => ['nullable', 'string', 'max:60'],
            'linkedin_url' => ['nullable', 'url', 'max:255'],
            'portfolio_url' => ['nullable', 'url', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'resume' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
        ]);

        unset($data['resume']);

        if ($request->hasFile('resume')) {
            $data['resume_path'] = $request->file('resume')->store('candidates/resumes', 'public');
        }

        return $data;
    }
}
