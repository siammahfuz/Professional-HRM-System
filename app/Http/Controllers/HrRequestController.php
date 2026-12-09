<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\AuditLog;
use App\Models\HrRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HrRequestController extends Controller
{
    public function index(Request $request): View
    {
        $query = HrRequest::with(['employee.department', 'assignee']);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('priority')) {
            $query->where('priority', $request->string('priority'));
        }
        if ($request->filled('category')) {
            $query->where('category', $request->string('category'));
        }
        if ($term = $request->string('q')->trim()->toString()) {
            $query->where(fn ($q) => $q->where('subject', 'like', "%{$term}%")
                ->orWhere('request_no', 'like', "%{$term}%")
                ->orWhereHas('employee', fn ($e) => $e->where('first_name', 'like', "%{$term}%")->orWhere('last_name', 'like', "%{$term}%")));
        }

        $requests = $query->latest()->paginate(15)->withQueryString();

        return view('hr-requests.index', [
            'requests' => $requests,
            'categories' => HrRequest::select('category')->distinct()->pluck('category'),
            'stats' => [
                'open' => HrRequest::where('status', 'open')->count(),
                'in_progress' => HrRequest::where('status', 'in_progress')->count(),
                'resolved' => HrRequest::where('status', 'resolved')->count(),
                'urgent' => HrRequest::where('priority', 'urgent')->whereIn('status', ['open', 'in_progress'])->count(),
            ],
        ]);
    }

    public function show(HrRequest $hrRequest): View
    {
        $hrRequest->load(['employee.department', 'assignee']);

        return view('hr-requests.show', ['hrRequest' => $hrRequest]);
    }

    public function update(Request $request, HrRequest $hrRequest): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:open,in_progress,resolved,closed'],
            'priority' => ['required', 'in:low,normal,high,urgent'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'response' => ['nullable', 'string', 'max:3000'],
        ]);

        $data['resolved_at'] = $data['status'] === 'resolved' ? ($hrRequest->resolved_at ?? now()) : null;
        $hrRequest->update($data);

        if ($hrRequest->employee?->user_id) {
            AppNotification::send(
                $hrRequest->employee->user_id,
                'HR request updated',
                'Your request '.$hrRequest->request_no.' is now '.str_replace('_', ' ', $data['status']).'.',
                'info',
                route('me.requests'),
                'headset'
            );
        }

        AuditLog::record('hr_request_updated', 'requests', 'Updated HR request '.$hrRequest->request_no, $hrRequest);

        return back()->with('success', 'Request updated.');
    }
}
