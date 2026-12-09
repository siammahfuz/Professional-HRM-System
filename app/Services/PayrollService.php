<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\EmployeeLoan;
use App\Models\Payroll;
use App\Models\PayrollItem;
use App\Models\SalaryAdvance;
use App\Support\Settings;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PayrollService
{
    public function workingDays(int $year, int $month): int
    {
        $start = Carbon::create($year, $month, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $days = 0;

        while ($start->lte($end)) {
            if (Settings::isWorkingDay($start)) {
                $days++;
            }
            $start->addDay();
        }

        return $days;
    }

    public function generateForMonth(int $year, int $month, ?array $employeeIds = null, float $bonus = 0): Collection
    {
        $employees = Employee::query()
            ->where('status', 'active')
            ->whereHas('salaryStructure')
            ->when($employeeIds, fn ($q) => $q->whereIn('id', $employeeIds))
            ->with(['salaryStructure', 'user'])
            ->get();

        $created = collect();
        $workingDays = $this->workingDays($year, $month);

        foreach ($employees as $employee) {
            $payroll = $this->generateForEmployee($employee, $year, $month, $workingDays, $bonus);
            if ($payroll) {
                $created->push($payroll);
            }
        }

        return $created;
    }

    public function generateForEmployee(Employee $employee, int $year, int $month, ?int $workingDays = null, float $bonus = 0): ?Payroll
    {
        $structure = $employee->salaryStructure;

        if (! $structure) {
            return null;
        }

        $exists = Payroll::withTrashed()
            ->where('employee_id', $employee->id)
            ->where('month', $month)
            ->where('year', $year)
            ->exists();

        if ($exists) {
            return null;
        }

        $workingDays ??= $this->workingDays($year, $month);
        $start = Carbon::create($year, $month, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $records = Attendance::where('employee_id', $employee->id)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->get();

        $present = $records->whereIn('status', [Attendance::STATUS_PRESENT, Attendance::STATUS_LATE])->count();
        $halfDays = $records->where('status', Attendance::STATUS_HALF_DAY)->count();
        $leaveDays = $records->where('status', Attendance::STATUS_LEAVE)->count();
        $absentDays = $records->where('status', Attendance::STATUS_ABSENT)->count();
        $overtimeMinutes = (int) $records->sum('overtime_minutes');

        $gross = round($structure->basic_salary + $structure->total_allowances, 2);
        $dailyRate = $workingDays > 0 ? $gross / $workingDays : 0;

        $attendanceDeduction = Settings::bool('payroll.attendance_deduction_enabled', true)
            ? round($absentDays * $dailyRate, 2)
            : 0;

        $overtimeHours = round($overtimeMinutes / 60, 2);
        $overtimeAmount = round($overtimeHours * $structure->overtime_rate, 2);

        $advanceDeduction = round((float) SalaryAdvance::where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->whereBetween('repayment_date', [$start->toDateString(), $end->toDateString()])
            ->sum('amount'), 2);

        $loan = EmployeeLoan::where('employee_id', $employee->id)
            ->where('status', 'active')
            ->where('paid_installments', '<', DB::raw('total_installments'))
            ->first();
        $loanDeduction = $loan ? round($loan->installment_amount, 2) : 0;

        $tax = round((float) $structure->tax_deduction, 2);
        if ($tax <= 0) {
            $taxPercent = (float) Settings::get('payroll.tax_percent', 0);
            $tax = round($gross * ($taxPercent / 100), 2);
        }

        $otherDeduction = round((float) $structure->other_deduction, 2);

        $totalDeductions = round($tax + $attendanceDeduction + $advanceDeduction + $loanDeduction + $otherDeduction, 2);
        $net = round($gross + $overtimeAmount + $bonus - $totalDeductions, 2);

        return DB::transaction(function () use (
            $employee, $year, $month, $structure, $gross, $overtimeHours, $overtimeAmount, $bonus,
            $tax, $attendanceDeduction, $advanceDeduction, $loanDeduction, $otherDeduction,
            $totalDeductions, $net, $workingDays, $present, $absentDays, $leaveDays, $halfDays
        ) {
            $payroll = Payroll::create([
                'payroll_no' => 'PAY-'.$year.str_pad((string) $month, 2, '0', STR_PAD_LEFT).'-'.str_pad((string) $employee->id, 4, '0', STR_PAD_LEFT),
                'employee_id' => $employee->id,
                'month' => $month,
                'year' => $year,
                'basic_salary' => $structure->basic_salary,
                'total_allowances' => $structure->total_allowances,
                'gross_salary' => $gross,
                'overtime_hours' => $overtimeHours,
                'overtime_amount' => $overtimeAmount,
                'bonus' => $bonus,
                'tax_deduction' => $tax,
                'advance_deduction' => $advanceDeduction,
                'loan_deduction' => $loanDeduction,
                'other_deduction' => $otherDeduction,
                'total_deductions' => $totalDeductions,
                'net_salary' => $net,
                'working_days' => $workingDays,
                'present_days' => $present,
                'absent_days' => $absentDays,
                'leave_days' => $leaveDays,
                'attendance_deduction' => $attendanceDeduction,
                'status' => Payroll::STATUS_PENDING,
                'processed_by' => auth()->id(),
            ]);

            $items = [
                ['Basic Salary', 'earning', $structure->basic_salary],
                ['House Rent Allowance', 'earning', $structure->house_rent],
                ['Medical Allowance', 'earning', $structure->medical_allowance],
                ['Transport Allowance', 'earning', $structure->transport_allowance],
                ['Other Allowance', 'earning', $structure->other_allowance],
                ['Overtime', 'earning', $overtimeAmount],
                ['Bonus', 'earning', $bonus],
                ['Income Tax', 'deduction', $tax],
                ['Attendance Deduction', 'deduction', $attendanceDeduction],
                ['Salary Advance', 'deduction', $advanceDeduction],
                ['Loan Installment', 'deduction', $loanDeduction],
                ['Other Deduction', 'deduction', $otherDeduction],
            ];

            foreach ($items as [$name, $type, $amount]) {
                if ($amount > 0) {
                    PayrollItem::create([
                        'payroll_id' => $payroll->id,
                        'component_name' => $name,
                        'component_type' => $type,
                        'amount' => $amount,
                    ]);
                }
            }

            return $payroll->refresh();
        });
    }

    public function netForStructure(\App\Models\SalaryStructure $structure): float
    {
        return round($structure->gross_salary - $structure->monthly_deductions, 2);
    }
}
