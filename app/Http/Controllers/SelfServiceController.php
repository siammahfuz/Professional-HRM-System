<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\AppNotification;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\HrRequest;
use App\Models\LeaveBalance;
use App\Models\LeaveType;
use App\Models\Payroll;
use App\Models\Payslip;
use App\Models\User;
use App\Support\Settings;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class SelfServiceController extends Controller
{
    public function dashboard(Request $request): View
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403, 'No employee profile is linked to your account.');

        $employee->load(['department', 'designation', 'manager']);

        $year = (int) now()->year;
        $types = LeaveType::where('is_active', true)->orderBy('name')->get();
        $balances = $types->map(function (LeaveType $type) use ($employee, $year) {
            $balance = LeaveBalance::firstOrCreate(
                ['employee_id' => $employee->id, 'leave_type_id' => $type->id, 'year' => $year],
                ['allocated' => $type->days_per_year, 'used' => 0, 'pending' => 0]
            );

            return ['type' => $type, 'balance' => $balance];
        });

        $today = Attendance::where('employee_id', $employee->id)->whereDate('date', today())->first();

        $monthRecords = Attendance::where('employee_id', $employee->id)
            ->whereBetween('date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
            ->get();

        $summary = [
            'present' => $monthRecords->whereIn('status', [Attendance::STATUS_PRESENT, Attendance::STATUS_LATE])->count(),
            'late' => $monthRecords->where('status', Attendance::STATUS_LATE)->count(),
            'leave' => $monthRecords->where('status', Attendance::STATUS_LEAVE)->count(),
            'absent' => $monthRecords->where('status', Attendance::STATUS_ABSENT)->count(),
            'overtime' => round((float) $monthRecords->sum('overtime_minutes') / 60, 1),
        ];

        $latestPayroll = Payroll::where('employee_id', $employee->id)
            ->whereIn('status', [Payroll::STATUS_APPROVED, Payroll::STATUS_PAID])
            ->latest('year')->latest('month')->first();

        $payslips = Payroll::where('employee_id', $employee->id)
            ->whereIn('status', [Payroll::STATUS_APPROVED, Payroll::STATUS_PAID])
            ->latest('year')->latest('month')->limit(5)->get();

        $attendanceHistory = Attendance::where('employee_id', $employee->id)->latest('date')->limit(8)->get();
        $leaves = $employee->leaveApplications()->with('leaveType')->latest()->limit(6)->get();
        $requests = $employee->hrRequests()->latest()->limit(5)->get();
        $announcements = Announcement::published()->latest('published_at')->limit(4)->get();
        $goals = $employee->goals()->latest()->limit(5)->get();
        $corrections = AttendanceCorrection::where('employee_id', $employee->id)->latest()->limit(5)->get();

        return view('self-service.dashboard', compact(
            'employee', 'balances', 'today', 'summary', 'latestPayroll', 'payslips',
            'attendanceHistory', 'leaves', 'requests', 'announcements', 'goals', 'corrections'
        ));
    }

    public function profile(Request $request): View
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403, 'No employee profile is linked to your account.');

        $employee->load(['department', 'designation', 'manager', 'documents', 'education', 'experiences', 'user.role']);

        return view('self-service.profile', ['employee' => $employee]);
    }

    public function attendance(Request $request): View
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403);

        $month = $request->filled('month') ? Carbon::parse($request->month.'-01') : now()->startOfMonth();

        $records = Attendance::where('employee_id', $employee->id)
            ->whereBetween('date', [$month->copy()->startOfMonth()->toDateString(), $month->copy()->endOfMonth()->toDateString()])
            ->orderBy('date')
            ->get();

        $summary = [
            'present' => $records->whereIn('status', [Attendance::STATUS_PRESENT, Attendance::STATUS_LATE, Attendance::STATUS_HALF_DAY])->count(),
            'late' => $records->where('status', Attendance::STATUS_LATE)->count(),
            'leave' => $records->where('status', Attendance::STATUS_LEAVE)->count(),
            'absent' => $records->where('status', Attendance::STATUS_ABSENT)->count(),
            'worked' => round((float) $records->sum('worked_minutes') / 60, 1),
            'overtime' => round((float) $records->sum('overtime_minutes') / 60, 1),
        ];

        $corrections = AttendanceCorrection::where('employee_id', $employee->id)->latest()->limit(12)->get();

        return view('self-service.attendance', [
            'employee' => $employee,
            'records' => $records,
            'summary' => $summary,
            'corrections' => $corrections,
            'month' => $month,
            'today' => Attendance::where('employee_id', $employee->id)->whereDate('date', today())->first(),
        ]);
    }

    public function leaves(Request $request): View
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403);

        $year = (int) now()->year;
        $balances = LeaveType::where('is_active', true)->orderBy('name')->get()->map(function (LeaveType $type) use ($employee, $year) {
            $balance = LeaveBalance::firstOrCreate(
                ['employee_id' => $employee->id, 'leave_type_id' => $type->id, 'year' => $year],
                ['allocated' => $type->days_per_year, 'used' => 0, 'pending' => 0]
            );

            return ['type' => $type, 'balance' => $balance];
        });

        $leaves = $employee->leaveApplications()->with('leaveType')->latest('start_date')->paginate(12);

        return view('self-service.leaves', compact('employee', 'balances', 'leaves'));
    }

    public function payslips(Request $request): View
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403);

        $payslips = Payroll::where('employee_id', $employee->id)
            ->whereIn('status', [Payroll::STATUS_APPROVED, Payroll::STATUS_PAID])
            ->orderByDesc('year')->orderByDesc('month')
            ->paginate(12);

        $yearToDate = Payroll::where('employee_id', $employee->id)
            ->where('year', now()->year)
            ->where('status', Payroll::STATUS_PAID)
            ->sum('net_salary');

        return view('self-service.payslips', compact('employee', 'payslips', 'yearToDate'));
    }

    public function downloadPayslip(Request $request, Payroll $payroll): Response
    {
        $employee = $request->user()->employee;
        abort_unless($employee && $payroll->employee_id === $employee->id, 403);
        abort_unless(in_array($payroll->status, [Payroll::STATUS_APPROVED, Payroll::STATUS_PAID], true), 404);

        $payroll->load(['employee.department', 'employee.designation', 'items']);

        $payslip = Payslip::updateOrCreate(
            ['payroll_id' => $payroll->id],
            [
                'payslip_no' => 'PS-'.$payroll->year.str_pad((string) $payroll->month, 2, '0', STR_PAD_LEFT).'-'.str_pad((string) $payroll->employee_id, 4, '0', STR_PAD_LEFT),
                'generated_at' => now(),
                'generated_by' => $request->user()->id,
            ]
        );

        $pdf = Pdf::loadView('pdf.payslip', [
            'payroll' => $payroll,
            'payslip' => $payslip,
            'companyName' => Settings::companyName(),
            'companyAddress' => Settings::get('company.address'),
            'companyTaxId' => Settings::get('company.tax_id'),
        ])->setPaper('a4');

        return $pdf->download($payslip->payslip_no.'.pdf');
    }

    public function requests(Request $request): View
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403);

        return view('self-service.requests', [
            'employee' => $employee,
            'requests' => $employee->hrRequests()->latest()->paginate(12),
        ]);
    }

    public function storeRequest(Request $request): RedirectResponse
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403);

        $data = $request->validate([
            'category' => ['required', 'in:Employment letter,Payroll,Benefits,Equipment,Training,IT support,Workplace,Other'],
            'subject' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:2000'],
            'priority' => ['required', 'in:low,normal,high,urgent'],
        ]);

        $count = HrRequest::whereYear('created_at', now()->year)->count() + 1;

        $hrRequest = HrRequest::create($data + [
            'request_no' => 'REQ-'.now()->year.'-'.str_pad((string) $count, 4, '0', STR_PAD_LEFT),
            'employee_id' => $employee->id,
            'status' => 'open',
        ]);

        User::whereHas('role', fn ($q) => $q->whereIn('slug', [User::ROLE_SUPER_ADMIN, User::ROLE_HR_MANAGER, User::ROLE_HR_EXECUTIVE]))
            ->where('is_active', true)->get()
            ->each(fn (User $user) => AppNotification::send(
                $user,
                'New HR request',
                $employee->full_name.' submitted '.$data['category'].': '.$data['subject'],
                'info',
                route('hr-requests.show', $hrRequest),
                'headset'
            ));

        return back()->with('success', 'Request submitted. The HR team will respond shortly.');
    }
}
