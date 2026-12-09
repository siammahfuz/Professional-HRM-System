<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeLoan;
use App\Models\Payroll;
use App\Models\Payslip;
use App\Services\PayrollService;
use App\Support\Settings;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PayrollController extends Controller
{
    public function __construct(protected PayrollService $payrollService)
    {
    }

    public function index(Request $request): View
    {
        $month = $request->integer('month') ?: (int) now()->month;
        $year = $request->integer('year') ?: (int) now()->year;

        $query = Payroll::with(['employee.department', 'employee.designation'])
            ->where('month', $month)->where('year', $year)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('department'), fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('department_id', $request->integer('department'))))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->string('q');
                $q->whereHas('employee', fn ($e) => $e->search($term)->orWhere('employee_code', 'like', "%{$term}%"));
            });

        $payrolls = $query->orderBy('employee_id')->paginate(20)->withQueryString();

        $all = Payroll::forMonth($month, $year);
        $stats = [
            'employees' => (clone $all)->count(),
            'gross' => (float) (clone $all)->sum('gross_salary'),
            'deductions' => (float) (clone $all)->sum('total_deductions'),
            'net' => (float) (clone $all)->sum('net_salary'),
            'pending' => (clone $all)->where('status', Payroll::STATUS_PENDING)->count(),
            'approved' => (clone $all)->where('status', Payroll::STATUS_APPROVED)->count(),
            'paid' => (clone $all)->where('status', Payroll::STATUS_PAID)->count(),
        ];

        $periods = Payroll::selectRaw('year, month')->distinct()->orderByDesc('year')->orderByDesc('month')->get();

        return view('payroll.index', [
            'payrolls' => $payrolls,
            'month' => $month,
            'year' => $year,
            'stats' => $stats,
            'departments' => Department::orderBy('name')->get(),
            'periods' => $periods,
        ]);
    }

    public function create(): View
    {
        $employees = Employee::active()
            ->with(['salaryStructure', 'department', 'designation'])
            ->whereHas('salaryStructure')
            ->orderBy('first_name')
            ->get();

        return view('payroll.create', [
            'employees' => $employees,
            'month' => (int) now()->month,
            'year' => (int) now()->year,
            'existing' => Payroll::forMonth((int) now()->month, (int) now()->year)->pluck('employee_id'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'between:2000,2100'],
            'employees' => ['nullable', 'array'],
            'employees.*' => ['integer', 'exists:employees,id'],
            'bonus' => ['nullable', 'numeric', 'min:0'],
        ]);

        $generated = $this->payrollService->generateForMonth(
            (int) $data['year'],
            (int) $data['month'],
            ! empty($data['employees']) ? array_map('intval', $data['employees']) : null,
            (float) ($data['bonus'] ?? 0)
        );

        AuditLog::record('payroll_generated', 'payroll', "Generated payroll for {$data['month']}/{$data['year']} ({$generated->count()} employees)");

        if ($generated->isEmpty()) {
            return back()->with('warning', 'No payroll records were generated. The selected employees may already have payroll for this period.');
        }

        return redirect()->route('payroll.index', ['month' => $data['month'], 'year' => $data['year']])
            ->with('success', "Payroll generated for {$generated->count()} employee(s). Review and approve when ready.");
    }

    public function show(Payroll $payroll): View
    {
        $payroll->load(['employee.department', 'employee.designation', 'employee.salaryStructure', 'items', 'processor', 'approver', 'payslip']);

        return view('payroll.show', ['payroll' => $payroll]);
    }

    public function payslip(Payroll $payroll): Response
    {
        $payroll->load(['employee.department', 'employee.designation', 'items']);

        $payslip = Payslip::updateOrCreate(
            ['payroll_id' => $payroll->id],
            [
                'payslip_no' => 'PS-'.$payroll->year.str_pad((string) $payroll->month, 2, '0', STR_PAD_LEFT).'-'.str_pad((string) $payroll->employee_id, 4, '0', STR_PAD_LEFT),
                'generated_at' => now(),
                'generated_by' => auth()->id(),
            ]
        );

        $pdf = Pdf::loadView('pdf.payslip', [
            'payroll' => $payroll,
            'payslip' => $payslip,
            'companyName' => Settings::companyName(),
            'companyAddress' => Settings::get('company.address'),
            'companyTaxId' => Settings::get('company.tax_id'),
        ])->setPaper('a4');

        return $pdf->download(str_replace('/', '-', $payslip->payslip_no).'.pdf');
    }

    public function submit(Payroll $payroll): RedirectResponse
    {
        $payroll->update(['status' => Payroll::STATUS_PENDING]);

        return back()->with('success', 'Payroll submitted for approval.');
    }

    public function approve(Request $request, Payroll $payroll): RedirectResponse
    {
        if ($payroll->status === Payroll::STATUS_PAID) {
            return back()->with('warning', 'This payroll has already been paid.');
        }

        $payroll->update([
            'status' => Payroll::STATUS_APPROVED,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        AuditLog::record('payroll_approved', 'payroll', 'Approved payroll '.$payroll->payroll_no, $payroll);
        AppNotification::send($payroll->employee->user_id ?? 0, 'Payslip approved',
            "Your payslip for {$payroll->periodLabel()} has been approved.", 'info', route('me.payslips'), 'file-invoice-dollar');

        return back()->with('success', 'Payroll approved for '.$payroll->employee->full_name.'.');
    }

    public function pay(Request $request, Payroll $payroll): RedirectResponse
    {
        if ($payroll->status === Payroll::STATUS_PAID) {
            return back()->with('warning', 'This payroll has already been paid.');
        }

        DB::transaction(function () use ($payroll, $request) {
            $payroll->update([
                'status' => Payroll::STATUS_PAID,
                'approved_by' => $payroll->approved_by ?? $request->user()->id,
                'approved_at' => $payroll->approved_at ?? now(),
                'paid_at' => now(),
                'payment_method' => $request->input('payment_method', 'bank_transfer'),
            ]);

            if ($payroll->loan_deduction > 0) {
                $loan = EmployeeLoan::where('employee_id', $payroll->employee_id)
                    ->where('status', 'active')->first();
                if ($loan) {
                    $loan->increment('paid_installments');
                    if ($loan->paid_installments >= $loan->total_installments) {
                        $loan->update(['status' => 'completed']);
                    }
                }
            }
        });

        AuditLog::record('payroll_paid', 'payroll', 'Marked payroll '.$payroll->payroll_no.' as paid', $payroll);

        if ($payroll->employee->user_id) {
            AppNotification::send($payroll->employee->user_id, 'Salary credited',
                "Your salary for {$payroll->periodLabel()} has been credited. Payslip is available to download.",
                'success', route('me.payslips'), 'money-check-dollar');
        }

        return back()->with('success', 'Payroll marked as paid.');
    }

    public function destroy(Payroll $payroll): RedirectResponse
    {
        if ($payroll->status === Payroll::STATUS_PAID) {
            return back()->with('error', 'Paid payroll cannot be deleted.');
        }

        $payroll->delete();

        return back()->with('success', 'Payroll record removed.');
    }
}
