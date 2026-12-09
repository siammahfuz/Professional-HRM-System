<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\AuditLog;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JobApplicationController extends Controller
{
    public function index(Request $request): View
    {
        $query = JobApplication::with(['candidate', 'job', 'interviews']);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('job')) {
            $query->where('job_posting_id', $request->integer('job'));
        }
        if ($term = $request->string('q')->trim()->toString()) {
            $query->whereHas('candidate', fn ($q) => $q->where('first_name', 'like', "%{$term}%")
                ->orWhere('last_name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"));
        }

        return view('recruitment.applications.index', [
            'applications' => $query->latest()->paginate(15)->withQueryString(),
            'jobs' => JobPosting::orderBy('title')->get(),
            'statuses' => JobApplication::STATUSES,
            'counts' => JobApplication::selectRaw('status, count(*) total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function show(JobApplication $application): View
    {
        $application->load(['candidate', 'job.department', 'interviews.interviewer', 'reviewer']);

        return view('recruitment.applications.show', [
            'application' => $application,
            'statuses' => JobApplication::STATUSES,
        ]);
    }

    public function updateStatus(Request $request, JobApplication $application): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(JobApplication::STATUSES)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $old = $application->status;
        $application->update([
            'status' => $data['status'],
            'notes' => $data['notes'] ?? $application->notes,
            'reviewed_by' => $request->user()->id,
            'status_changed_at' => now(),
        ]);

        AuditLog::record('application_status_changed', 'recruitment',
            'Application '.$application->application_no.' moved from '.$old.' to '.$data['status'], $application);

        return back()->with('success', 'Application status updated to '.ucfirst(str_replace('_', ' ', $data['status'])).'.');
    }
}
