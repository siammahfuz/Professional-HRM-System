<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Interview;
use App\Models\JobApplication;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InterviewController extends Controller
{
    public function index(Request $request): View
    {
        $query = Interview::with(['application.candidate', 'application.job', 'interviewer']);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('type')) {
            $query->where('type', $request->string('type'));
        }

        $interviews = $query->orderBy('scheduled_at')->paginate(15, ['*'], 'all_page');
        $upcoming = Interview::with(['application.candidate', 'application.job'])
            ->where('status', 'scheduled')->where('scheduled_at', '>=', now())
            ->orderBy('scheduled_at')->limit(8)->get();

        return view('recruitment.interviews.index', [
            'interviews' => $interviews,
            'upcoming' => $upcoming,
            'applications' => JobApplication::with('candidate', 'job')->whereNotIn('status', ['rejected', 'hired'])->orderByDesc('created_at')->get(),
            'users' => User::where('is_active', true)->orderBy('name')->get(),
            'stats' => [
                'scheduled' => Interview::where('status', 'scheduled')->count(),
                'completed' => Interview::where('status', 'completed')->count(),
                'today' => Interview::whereDate('scheduled_at', today())->count(),
                'cancelled' => Interview::whereIn('status', ['cancelled', 'no_show'])->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $interview = Interview::create($data + ['status' => 'scheduled']);

        AuditLog::record('interview_scheduled', 'recruitment', 'Scheduled interview for application #'.$interview->job_application_id, $interview);

        return back()->with('success', 'Interview scheduled.');
    }

    public function update(Request $request, Interview $interview): RedirectResponse
    {
        $data = $this->validated($request);
        $interview->update($data);

        return back()->with('success', 'Interview updated.');
    }

    public function feedback(Request $request, Interview $interview): RedirectResponse
    {
        $data = $request->validate([
            'feedback' => ['required', 'string', 'max:3000'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'recommendation' => ['required', 'in:hire,hold,reject'],
            'status' => ['required', 'in:completed,no_show,cancelled'],
        ]);

        $interview->update($data);

        if ($data['recommendation'] === 'hire' && $interview->application) {
            $interview->application->update([
                'status' => 'shortlisted',
                'status_changed_at' => now(),
            ]);
        }

        return back()->with('success', 'Interview feedback saved.');
    }

    public function destroy(Interview $interview): RedirectResponse
    {
        $interview->delete();

        return back()->with('success', 'Interview removed from the schedule.');
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'job_application_id' => ['required', 'exists:job_applications,id'],
            'round' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:in_person,video,phone,assessment'],
            'scheduled_at' => ['required', 'date'],
            'duration_minutes' => ['required', 'integer', 'between:15,480'],
            'location' => ['nullable', 'string', 'max:200'],
            'meeting_link' => ['nullable', 'url', 'max:255'],
            'interviewer_id' => ['nullable', 'exists:users,id'],
        ]);
    }
}
