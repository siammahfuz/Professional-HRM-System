<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Interview;
use App\Models\JobApplication;
use App\Models\LeaveApplication;
use App\Models\LeaveType;
use App\Models\Payroll;
use App\Support\Settings;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View|RedirectResponse
    {
        $user = auth()->user();

        if ($user->isEmployeeOnly() || ! $user->employee) {
            return redirect()->route('me.dashboard');
        }

        $employeeScope = $this->scopedEmployeeIds($user);

        $employeesQuery = Employee::query()->when($employeeScope !== null, fn ($q) => $q->whereIn('id', $employeeScope));
        $totalEmployees = (clone $employeesQuery)->count();
        $activeEmployees = (clone $employeesQuery)->where('status', 'active')->count();
        $inactiveEmployees = $totalEmployees - $activeEmployees;

        $attendanceToday = Attendance::whereDate('date', today())
            ->when($employeeScope !== null, fn ($q) => $q->whereIn('employee_id', $employeeScope));
        $presentToday = (clone $attendanceToday)->whereIn('status', [Attendance::STATUS_PRESENT, Attendance::STATUS_LATE, Attendance::STATUS_HALF_DAY])->count();
        $absentToday = (clone $attendanceToday)->where('status', Attendance::STATUS_ABSENT)->count();

        $pendingLeaves = LeaveApplication::pending()
            ->when($employeeScope !== null, fn ($q) => $q->whereIn('employee_id', $employeeScope));
        $pendingLeaveCount = (clone $pendingLeaves)->count();

        $payrollQuery = Payroll::where('month', now()->month)->where('year', now()->year)
            ->when($employeeScope !== null, fn ($q) => $q->whereIn('employee_id', $employeeScope));
        $monthlyPayroll = (clone $payrollQuery)->sum('net_salary');
        $newApplications = JobApplication::whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count();

        $stats = [
            'total_employees' => $totalEmployees,
            'active_employees' => $activeEmployees,
            'inactive_employees' => $inactiveEmployees,
            'departments' => Department::count(),
            'present_today' => $presentToday,
            'absent_today' => $absentToday,
            'pending_leaves' => $pendingLeaveCount,
            'monthly_payroll' => $monthlyPayroll,
            'new_applications' => $newApplications,
            'attendance_rate' => $activeEmployees > 0 ? round(($presentToday / $activeEmployees) * 100, 1) : 0,
        ];

        // Department distribution
        $departmentData = Department::withCount(['employees' => fn ($q) => $q->where('status', 'active')])
            ->orderByDesc('employees_count')->get();

        // Last 10 working days attendance trend
        $trendLabels = [];
        $presentSeries = [];
        $absentSeries = [];
        $cursor = today()->copy();
        $days = [];
        while (count($days) < 10) {
            if (Settings::isWorkingDay($cursor)) {
                $days[] = $cursor->copy();
            }
            $cursor->subDay();
        }
        foreach (array_reverse($days) as $day) {
            $trendLabels[] = $day->format('d M');
            $records = Attendance::whereDate('date', $day)
                ->when($employeeScope !== null, fn ($q) => $q->whereIn('employee_id', $employeeScope));
            $presentSeries[] = (clone $records)->whereIn('status', [Attendance::STATUS_PRESENT, Attendance::STATUS_LATE, Attendance::STATUS_HALF_DAY])->count();
            $absentSeries[] = (clone $records)->where('status', Attendance::STATUS_ABSENT)->count();
        }

        // Payroll trend (last 6 months)
        $payrollLabels = [];
        $payrollSeries = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->copy()->subMonths($i);
            $payrollLabels[] = $month->format('M Y');
            $payrollSeries[] = round((float) Payroll::where('month', $month->month)->where('year', $month->year)->sum('net_salary'), 2);
        }

        // Leave distribution (approved, current year)
        $leaveData = LeaveType::withCount(['applications' => function ($q) {
            $q->where('status', LeaveApplication::STATUS_APPROVED)->whereYear('start_date', now()->year);
        }])->having('applications_count', '>', 0)->get();

        // Recruitment pipeline
        $recruitmentData = JobApplication::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        // Joining trend (last 6 months)
        $joiningLabels = [];
        $joiningSeries = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->copy()->subMonths($i)->startOfMonth();
            $joiningLabels[] = $month->format('M');
            $joiningSeries[] = Employee::whereBetween('joining_date', [$month->toDateString(), $month->copy()->endOfMonth()->toDateString()])->count();
        }

        $pendingLeaveList = LeaveApplication::with(['employee', 'leaveType'])
            ->pending()
            ->when($employeeScope !== null, fn ($q) => $q->whereIn('employee_id', $employeeScope))
            ->latest()->limit(5)->get();

        $recentEmployees = Employee::with(['department', 'designation'])
            ->when($employeeScope !== null, fn ($q) => $q->whereIn('id', $employeeScope))
            ->latest('joining_date')->limit(5)->get();

        $upcomingInterviews = Interview::with(['application.candidate', 'application.job'])
            ->where('status', 'scheduled')->where('scheduled_at', '>=', now())
            ->orderBy('scheduled_at')->limit(4)->get();

        $announcements = Announcement::published()->latest('published_at')->limit(3)->get();

        return view('dashboard.index', compact(
            'stats', 'departmentData', 'trendLabels', 'presentSeries', 'absentSeries',
            'payrollLabels', 'payrollSeries', 'leaveData', 'recruitmentData',
            'joiningLabels', 'joiningSeries', 'pendingLeaveList', 'recentEmployees',
            'upcomingInterviews', 'announcements'
        ));
    }

    protected function scopedEmployeeIds($user): ?array
    {
        if (! $user->isManager()) {
            return null;
        }

        $employee = $user->employee;
        if (! $employee || ! $employee->department_id) {
            return [];
        }

        return Employee::where('department_id', $employee->department_id)->pluck('id')->all();
    }
}
