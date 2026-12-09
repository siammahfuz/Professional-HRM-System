<?php

namespace App\Http\Controllers;

use App\Exports\ReportExport;
use App\Models\Attendance;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Interview;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\LeaveApplication;
use App\Models\LeaveType;
use App\Models\Payroll;
use App\Models\PerformanceReview;
use App\Support\Settings;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    public function index(): View
    {
        $headcount = [
            'total' => Employee::count(),
            'active' => Employee::where('status', 'active')->count(),
            'probation' => Employee::where('status', 'probation')->count(),
            'exited' => Employee::whereIn('status', ['resigned', 'terminated'])->count(),
        ];

        $departments = Department::withCount(['employees' => fn ($q) => $q->where('status', 'active')])
            ->orderByDesc('employees_count')->get();

        $payrollTrend = collect(range(5, 0))->map(function ($i) {
            $month = now()->copy()->subMonths($i);
            return [
                'label' => $month->format('M Y'),
                'net' => (float) Payroll::where('month', $month->month)->where('year', $month->year)->sum('net_salary'),
            ];
        });

        $attendanceTrend = collect(range(6, 0))->map(function ($i) {
            $day = today()->subDays($i);
            $records = Attendance::whereDate('date', $day);
            return [
                'label' => $day->format('d M'),
                'present' => (clone $records)->whereIn('status', [Attendance::STATUS_PRESENT, Attendance::STATUS_LATE, Attendance::STATUS_HALF_DAY])->count(),
                'absent' => (clone $records)->where('status', Attendance::STATUS_ABSENT)->count(),
            ];
        });

        $leaveByType = LeaveType::withCount(['applications' => fn ($q) => $q->where('status', 'approved')->whereYear('start_date', now()->year)])
            ->get();

        $pipeline = JobApplication::selectRaw('status, count(*) total')->groupBy('status')->pluck('total', 'status');

        return view('reports.index', [
            'headcount' => $headcount,
            'departments' => $departments,
            'payrollTrend' => $payrollTrend,
            'attendanceTrend' => $attendanceTrend,
            'leaveByType' => $leaveByType,
            'pipeline' => $pipeline,
            'recruitment' => [
                'open_jobs' => JobPosting::where('status', 'open')->count(),
                'applications' => JobApplication::count(),
                'interviews' => Interview::where('status', 'scheduled')->count(),
                'hired' => JobApplication::where('status', 'hired')->count(),
            ],
            'performance' => [
                'average' => round((float) PerformanceReview::avg('overall_rating'), 2),
                'reviews' => PerformanceReview::count(),
                'completed' => PerformanceReview::whereIn('status', ['completed', 'acknowledged'])->count(),
                'top' => PerformanceReview::with('employee')->whereNotNull('overall_rating')->orderByDesc('overall_rating')->limit(5)->get(),
            ],
        ]);
    }

    public function employees(Request $request): View
    {
        $query = Employee::with(['department', 'designation'])
            ->when($request->filled('department'), fn ($q) => $q->where('department_id', $request->integer('department')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('employment_type'), fn ($q) => $q->where('employment_type', $request->string('employment_type')));

        return view('reports.employees', [
            'employees' => $query->orderBy('first_name')->paginate(20)->withQueryString(),
            'departments' => Department::orderBy('name')->get(),
            'stats' => [
                'total' => (clone $query)->count(),
                'active' => (clone $query)->where('status', 'active')->count(),
                'payroll_cost' => (float) Employee::when($request->filled('department'), fn ($q) => $q->where('department_id', $request->integer('department')))->get()->sum(fn ($e) => $e->salaryStructure?->gross_salary ?? 0),
            ],
        ]);
    }

    public function attendance(Request $request): View
    {
        [$from, $to] = $this->range($request);

        $query = Attendance::with(['employee.department'])
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->when($request->filled('department'), fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('department_id', $request->integer('department'))))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')));

        $rows = (clone $query)->selectRaw('status, count(*) total')->groupBy('status')->pluck('total', 'status');

        return view('reports.attendance', [
            'records' => $query->orderByDesc('date')->paginate(25)->withQueryString(),
            'from' => $from,
            'to' => $to,
            'departments' => Department::orderBy('name')->get(),
            'summary' => [
                'present' => (int) (($rows['present'] ?? 0) + ($rows['late'] ?? 0) + ($rows['half_day'] ?? 0)),
                'absent' => (int) ($rows['absent'] ?? 0),
                'leave' => (int) ($rows['on_leave'] ?? 0),
                'late' => (int) ($rows['late'] ?? 0),
                'overtime' => round((float) (clone $query)->sum('overtime_minutes') / 60, 1),
            ],
        ]);
    }

    public function leave(Request $request): View
    {
        $year = $request->integer('year') ?: (int) now()->year;

        $query = LeaveApplication::with(['employee.department', 'leaveType'])
            ->whereYear('start_date', $year)
            ->when($request->filled('type'), fn ($q) => $q->where('leave_type_id', $request->integer('type')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('department'), fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('department_id', $request->integer('department'))));

        return view('reports.leave', [
            'leaves' => $query->latest('start_date')->paginate(20)->withQueryString(),
            'types' => LeaveType::orderBy('name')->get(),
            'departments' => Department::orderBy('name')->get(),
            'year' => $year,
            'years' => range((int) now()->year, (int) now()->year - 3),
            'stats' => [
                'requests' => (clone $query)->count(),
                'approved' => (clone $query)->where('status', 'approved')->count(),
                'rejected' => (clone $query)->where('status', 'rejected')->count(),
                'days' => round((float) (clone $query)->where('status', 'approved')->sum('total_days'), 1),
            ],
        ]);
    }

    public function payroll(Request $request): View
    {
        $month = $request->integer('month') ?: (int) now()->month;
        $year = $request->integer('year') ?: (int) now()->year;

        $query = Payroll::with(['employee.department'])
            ->where('month', $month)->where('year', $year)
            ->when($request->filled('department'), fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('department_id', $request->integer('department'))));

        $rows = (clone $query)->get();

        return view('reports.payroll', [
            'payrolls' => $query->orderBy('employee_id')->paginate(25)->withQueryString(),
            'month' => $month,
            'year' => $year,
            'departments' => Department::orderBy('name')->get(),
            'summary' => [
                'gross' => (float) $rows->sum('gross_salary'),
                'deductions' => (float) $rows->sum('total_deductions'),
                'net' => (float) $rows->sum('net_salary'),
                'paid' => (float) $rows->where('status', 'paid')->sum('net_salary'),
            ],
            'byDepartment' => $rows->groupBy(fn ($p) => $p->employee?->department?->name ?? 'Unassigned')
                ->map(fn ($group, $name) => ['name' => $name, 'net' => (float) $group->sum('net_salary'), 'count' => $group->count()])
                ->sortByDesc('net')->values(),
        ]);
    }

    public function recruitment(): View
    {
        return view('reports.recruitment', [
            'pipeline' => JobApplication::selectRaw('status, count(*) total')->groupBy('status')->pluck('total', 'status'),
            'jobs' => JobPosting::withCount('applications')->orderByDesc('applications_count')->limit(10)->get(),
            'sources' => JobApplication::join('candidates', 'candidates.id', '=', 'job_applications.candidate_id')
                ->selectRaw('candidates.source, count(*) total')->groupBy('candidates.source')->pluck('total', 'candidates.source'),
            'stats' => [
                'open' => JobPosting::where('status', 'open')->count(),
                'applications' => JobApplication::count(),
                'interviewing' => JobApplication::where('status', 'interview')->count(),
                'hired' => JobApplication::where('status', 'hired')->count(),
                'conversion' => JobApplication::count() ? round(JobApplication::where('status', 'hired')->count() / JobApplication::count() * 100, 1) : 0,
            ],
        ]);
    }

    public function performance(): View
    {
        $reviews = PerformanceReview::with(['employee.department', 'reviewer'])->whereNotNull('overall_rating');

        return view('reports.performance', [
            'reviews' => (clone $reviews)->orderByDesc('overall_rating')->paginate(20),
            'distribution' => (clone $reviews)->get()->groupBy(fn ($r) => (string) floor($r->overall_rating))->map->count(),
            'byDepartment' => (clone $reviews)->get()->groupBy(fn ($r) => $r->employee?->department?->name ?? 'Unassigned')
                ->map(fn ($group, $name) => ['name' => $name, 'average' => round((float) $group->avg('overall_rating'), 2), 'count' => $group->count()])
                ->sortByDesc('average')->values(),
            'stats' => [
                'average' => round((float) (clone $reviews)->avg('overall_rating'), 2),
                'highest' => (clone $reviews)->max('overall_rating'),
                'reviews' => PerformanceReview::count(),
                'acknowledged' => PerformanceReview::where('status', 'acknowledged')->count(),
            ],
        ]);
    }

    public function export(Request $request, string $type, string $format): Response
    {
        [$title, $headings, $rows] = $this->exportData($request, $type);

        if ($format === 'pdf') {
            return Pdf::loadView('pdf.report', compact('title', 'headings', 'rows'))
                ->setPaper('a4', 'landscape')
                ->download($title.'-'.now()->format('Y-m-d').'.pdf');
        }

        return Excel::download(new ReportExport($rows, $title, $headings), $title.'-'.now()->format('Y-m-d').'.xlsx');
    }

    protected function exportData(Request $request, string $type): array
    {
        if ($type === 'employees') {
            $rows = Employee::with(['department', 'designation'])->orderBy('first_name')->get()->map(fn ($e) => [
                $e->employee_code, $e->full_name, $e->email, $e->department?->name, $e->designation?->title,
                ucfirst($e->status), $e->joining_date?->format('Y-m-d'), $e->phone,
            ])->all();

            return ['Employee Report', ['Code', 'Name', 'Email', 'Department', 'Designation', 'Status', 'Joined', 'Phone'], $rows];
        }

        if ($type === 'attendance') {
            [$from, $to] = $this->range($request);
            $rows = Attendance::with('employee')->whereBetween('date', [$from->toDateString(), $to->toDateString()])
                ->orderBy('date')->get()->map(fn ($a) => [
                    $a->date->format('Y-m-d'), $a->employee?->employee_code, $a->employee?->full_name,
                    $a->status_label, $a->check_in_formatted, $a->check_out_formatted, round($a->worked_minutes / 60, 2),
                ])->all();

            return ['Attendance Report', ['Date', 'Code', 'Employee', 'Status', 'Check In', 'Check Out', 'Hours'], $rows];
        }

        if ($type === 'leave') {
            $year = $request->integer('year') ?: (int) now()->year;
            $rows = LeaveApplication::with(['employee', 'leaveType'])->whereYear('start_date', $year)
                ->orderBy('start_date')->get()->map(fn ($l) => [
                    $l->application_no, $l->employee?->full_name, $l->leaveType?->name,
                    $l->start_date->format('Y-m-d'), $l->end_date->format('Y-m-d'), $l->total_days, $l->status,
                ])->all();

            return ["Leave Report {$year}", ['Application No', 'Employee', 'Type', 'Start', 'End', 'Days', 'Status'], $rows];
        }

        $month = $request->integer('month') ?: (int) now()->month;
        $year = $request->integer('year') ?: (int) now()->year;
        $rows = Payroll::with('employee')->where('month', $month)->where('year', $year)
            ->orderBy('employee_id')->get()->map(fn ($p) => [
                $p->payroll_no, $p->employee?->full_name, $p->gross_salary, $p->total_deductions, $p->net_salary, $p->status,
            ])->all();

        return ["Payroll Report {$month}/{$year}", ['Payroll No', 'Employee', 'Gross', 'Deductions', 'Net', 'Status'], $rows];
    }

    protected function range(Request $request): array
    {
        $from = $request->filled('from') ? Carbon::parse($request->from) : now()->startOfMonth();
        $to = $request->filled('to') ? Carbon::parse($request->to) : now();

        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        return [$from->startOfDay(), $to->endOfDay()];
    }
}
