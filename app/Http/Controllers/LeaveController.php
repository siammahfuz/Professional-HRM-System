<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveApplication;
use App\Models\LeaveBalance;
use App\Models\LeaveType;
use App\Services\LeaveService;
use App\Support\Settings;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaveController extends Controller
{
    public function __construct(protected LeaveService $leaveService)
    {
    }

    public function index(Request $request): View
    {
        $query = LeaveApplication::with(['employee.department', 'leaveType', 'currentApprover']);

        $this->scopeQuery($query);

        if ($request->filled('status')) {
            $status = $request->string('status');
            $status === 'pending'
                ? $query->pending()
                : $query->where('status', $status);
        }
        if ($request->filled('type')) {
            $query->where('leave_type_id', $request->integer('type'));
        }
        if ($request->filled('department')) {
            $query->whereHas('employee', fn ($q) => $q->where('department_id', $request->integer('department')));
        }
        if ($request->filled('employee')) {
            $query->where('employee_id', $request->integer('employee'));
        }
        if ($request->filled('from')) {
            $query->where('end_date', '>=', $request->date('from'));
        }
        if ($request->filled('to')) {
            $query->where('start_date', '<=', $request->date('to'));
        }

        $leaves = $query->latest('start_date')->paginate(15)->withQueryString();

        $base = LeaveApplication::query();
        $this->scopeQuery($base);
        $stats = [
            'pending' => (clone $base)->pending()->count(),
            'approved' => (clone $base)->where('status', LeaveApplication::STATUS_APPROVED)->count(),
            'rejected' => (clone $base)->where('status', LeaveApplication::STATUS_REJECTED)->count(),
            'days_taken' => round((float) (clone $base)->where('status', LeaveApplication::STATUS_APPROVED)
                ->whereYear('start_date', now()->year)->sum('total_days'), 1),
        ];

        return view('leaves.index', [
            'leaves' => $leaves,
            'types' => LeaveType::where('is_active', true)->orderBy('name')->get(),
            'departments' => Department::orderBy('name')->get(),
            'employees' => $this->employeeOptions(),
            'stats' => $stats,
        ]);
    }

    public function create(Request $request): View
    {
        $employee = $this->actingEmployee($request);
        abort_unless($employee, 403, 'No employee profile is linked to your account.');

        $year = (int) now()->year;
        $balances = LeaveType::where('is_active', true)->orderBy('name')->get()->map(function (LeaveType $type) use ($employee, $year) {
            $balance = LeaveBalance::firstOrCreate(
                ['employee_id' => $employee->id, 'leave_type_id' => $type->id, 'year' => $year],
                ['allocated' => $type->days_per_year, 'used' => 0, 'pending' => 0]
            );

            return ['type' => $type, 'balance' => $balance];
        });

        return view('leaves.create', [
            'employee' => $employee,
            'balances' => $balances,
            'allowHalfDay' => Settings::bool('leave.allow_half_day', true),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $employee = $this->actingEmployee($request);
        abort_unless($employee, 403, 'No employee profile is linked to your account.');

        $data = $request->validate([
            'leave_type_id' => ['required', 'exists:leave_types,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'is_half_day' => ['nullable', 'boolean'],
            'reason' => ['required', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
        ]);

        $type = LeaveType::findOrFail($data['leave_type_id']);
        $start = Carbon::parse($data['start_date']);
        $end = Carbon::parse($data['end_date']);

        $maxConsecutive = (int) Settings::get('leave.max_consecutive_days', 30);
        $workingDays = $this->leaveService->workingDaysBetween($start, $end);
        if ($workingDays > $maxConsecutive) {
            return back()->withInput()->withErrors(['end_date' => "A single request cannot exceed {$maxConsecutive} working days."]);
        }

        $attachment = $request->hasFile('attachment')
            ? $request->file('attachment')->store('leave/attachments', 'public')
            : null;

        $application = $this->leaveService->apply(
            $employee,
            $type,
            $start,
            $end,
            $request->boolean('is_half_day'),
            $data['reason'],
            $attachment
        );

        AuditLog::record('leave_applied', 'leave', 'Leave application '.$application->application_no.' submitted', $application);

        return redirect()->route('leaves.show', $application)
            ->with('success', 'Leave request '.$application->application_no.' submitted successfully.');
    }

    public function show(LeaveApplication $leave): View
    {
        $this->authorizeView($leave);

        $leave->load(['employee.department', 'employee.designation', 'leaveType', 'approvals.approver', 'currentApprover']);

        return view('leaves.show', ['leave' => $leave]);
    }

    public function cancel(LeaveApplication $leave): RedirectResponse
    {
        $user = auth()->user();
        abort_unless($leave->employee?->user_id === $user->id || $user->hasPermission('leave.manage'), 403);

        $this->leaveService->cancel($leave);

        return back()->with('success', 'Leave request cancelled.');
    }

    public function managerApprove(Request $request, LeaveApplication $leave): RedirectResponse
    {
        abort_unless($leave->status === LeaveApplication::STATUS_PENDING, 403);
        $this->leaveService->approveByManager($leave, $request->user(), $request->input('comment'));

        AuditLog::record('leave_approved', 'leave', 'Manager approved leave '.$leave->application_no, $leave);

        return back()->with('success', 'Leave request approved and forwarded to HR.');
    }

    public function hrApprove(Request $request, LeaveApplication $leave): RedirectResponse
    {
        $this->leaveService->approveByHr($leave, $request->user(), $request->input('comment'));

        AuditLog::record('leave_approved', 'leave', 'HR approved leave '.$leave->application_no, $leave);

        return back()->with('success', 'Leave request fully approved. Attendance has been updated.');
    }

    public function reject(Request $request, LeaveApplication $leave): RedirectResponse
    {
        $data = $request->validate(['comment' => ['required', 'string', 'max:500']]);
        $level = $leave->status === LeaveApplication::STATUS_PENDING && auth()->user()->isManager() ? 'manager' : 'hr';

        $this->leaveService->reject($leave, $request->user(), $data['comment'], $level);

        AuditLog::record('leave_rejected', 'leave', 'Rejected leave '.$leave->application_no, $leave);

        return back()->with('success', 'Leave request rejected.');
    }

    public function calendar(Request $request): View
    {
        $month = $request->filled('month') ? Carbon::parse($request->month.'-01') : now()->startOfMonth();
        $query = LeaveApplication::with(['employee', 'leaveType'])
            ->whereIn('status', [LeaveApplication::STATUS_APPROVED, LeaveApplication::STATUS_MANAGER_APPROVED])
            ->where(fn ($q) => $q->whereBetween('start_date', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
                ->orWhereBetween('end_date', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
                ->orWhere(fn ($q2) => $q2->where('start_date', '<=', $month->copy()->startOfMonth())->where('end_date', '>=', $month->copy()->endOfMonth())));
        $this->scopeQuery($query);

        $leaves = $query->orderBy('start_date')->get();

        $events = $leaves->map(fn (LeaveApplication $leave) => [
            'id' => $leave->id,
            'title' => $leave->employee?->full_name.' · '.$leave->leaveType?->name,
            'start' => $leave->start_date->toDateString(),
            'end' => $leave->end_date->copy()->addDay()->toDateString(),
            'color' => $leave->leaveType?->color ?? '#2563eb',
            'url' => route('leaves.show', $leave),
        ]);

        return view('leaves.calendar', [
            'month' => $month,
            'leaves' => $leaves,
            'events' => $events,
            'prev' => $month->copy()->subMonth()->format('Y-m'),
            'next' => $month->copy()->addMonth()->format('Y-m'),
        ]);
    }

    protected function actingEmployee(Request $request): ?Employee
    {
        if ($request->user()->hasPermission('leave.manage') && $request->filled('employee')) {
            return Employee::find($request->integer('employee'));
        }

        return $request->user()->employee;
    }

    protected function scopeQuery($query): void
    {
        $user = auth()->user();

        if ($user->isEmployeeOnly() || (! $user->hasPermission('leave.approve') && $user->hasPermission('leave.apply'))) {
            $query->where('employee_id', $user->employee?->id ?? 0);
        } elseif ($user->isManager()) {
            $dept = $user->employee?->department_id;
            $query->whereHas('employee', fn ($q) => $q->where('department_id', $dept));
        }
    }

    protected function authorizeView(LeaveApplication $leave): void
    {
        $user = auth()->user();

        if ($user->hasPermission('leave.manage') || ($user->hasPermission('leave.approve') && $user->isHr())) {
            return;
        }
        if ($leave->employee?->user_id === $user->id) {
            return;
        }
        if ($user->isManager() && $leave->employee?->department_id === $user->employee?->department_id) {
            return;
        }

        abort(403);
    }

    protected function employeeOptions()
    {
        $query = Employee::active()->orderBy('first_name');
        $user = auth()->user();
        if ($user->isManager()) {
            $query->where('department_id', $user->employee?->department_id);
        }
        if ($user->isEmployeeOnly()) {
            $query->where('id', $user->employee?->id ?? 0);
        }

        return $query->get();
    }
}
