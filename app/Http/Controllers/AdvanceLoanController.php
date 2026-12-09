<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\EmployeeLoan;
use App\Models\SalaryAdvance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdvanceLoanController extends Controller
{
    public function index(Request $request): View
    {
        $advances = SalaryAdvance::with(['employee', 'approver'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->latest()->paginate(10, ['*'], 'advances_page');

        $loans = EmployeeLoan::with('employee')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->latest()->paginate(10, ['*'], 'loans_page');

        $stats = [
            'advance_total' => (float) SalaryAdvance::where('status', 'approved')->sum('amount'),
            'advance_pending' => SalaryAdvance::where('status', 'pending')->count(),
            'loan_outstanding' => (float) EmployeeLoan::where('status', 'active')->get()->sum(fn ($l) => $l->remainingAmount()),
            'loan_active' => EmployeeLoan::where('status', 'active')->count(),
        ];

        return view('loans.index', [
            'advances' => $advances,
            'loans' => $loans,
            'employees' => Employee::active()->orderBy('first_name')->get(),
            'stats' => $stats,
        ]);
    }

    public function storeAdvance(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'reason' => ['required', 'string', 'max:500'],
            'request_date' => ['required', 'date'],
            'repayment_date' => ['required', 'date', 'after_or_equal:request_date'],
        ]);

        SalaryAdvance::create($data + ['status' => 'pending']);

        return back()->with('success', 'Salary advance request created.');
    }

    public function approveAdvance(Request $request, SalaryAdvance $advance): RedirectResponse
    {
        $advance->update([
            'status' => 'approved',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        AuditLog::record('advance_approved', 'payroll', 'Approved salary advance for '.$advance->employee->full_name, $advance);

        return back()->with('success', 'Salary advance approved — it will be deducted on the repayment date.');
    }

    public function rejectAdvance(Request $request, SalaryAdvance $advance): RedirectResponse
    {
        $advance->update(['status' => 'rejected', 'approved_by' => $request->user()->id, 'approved_at' => now()]);

        return back()->with('success', 'Salary advance rejected.');
    }

    public function storeLoan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'principal_amount' => ['required', 'numeric', 'min:1'],
            'interest_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'installment_amount' => ['required', 'numeric', 'min:1'],
            'total_installments' => ['required', 'integer', 'min:1', 'max:120'],
            'start_date' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $count = EmployeeLoan::whereYear('created_at', now()->year)->count() + 1;

        EmployeeLoan::create($data + [
            'loan_no' => 'LN-'.now()->year.'-'.str_pad((string) $count, 4, '0', STR_PAD_LEFT),
            'interest_rate' => $data['interest_rate'] ?? 0,
            'paid_installments' => 0,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Employee loan created and pending approval.');
    }

    public function approveLoan(Request $request, EmployeeLoan $loan): RedirectResponse
    {
        $loan->update(['status' => 'active', 'approved_by' => $request->user()->id]);

        AuditLog::record('loan_approved', 'payroll', 'Approved employee loan '.$loan->loan_no, $loan);

        return back()->with('success', 'Loan approved and activated.');
    }

    public function rejectLoan(Request $request, EmployeeLoan $loan): RedirectResponse
    {
        $loan->update(['status' => 'rejected', 'approved_by' => $request->user()->id]);

        return back()->with('success', 'Loan rejected.');
    }
}
