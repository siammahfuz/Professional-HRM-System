<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\EmployeeLoan;
use App\Models\Payroll;
use App\Models\SalaryAdvance;
use App\Models\SalaryComponent;
use App\Models\SalaryStructure;
use App\Models\User;
use App\Services\PayrollService;
use Illuminate\Database\Seeder;

class PayrollSeeder extends Seeder
{
    public function run(): void
    {
        $components = [
            ['Basic Salary', 'BASIC', 'earning', 'fixed', 0, true],
            ['House Rent Allowance', 'HRA', 'earning', 'percentage', 20, true],
            ['Medical Allowance', 'MED', 'earning', 'percentage', 6, true],
            ['Transport Allowance', 'TRANS', 'earning', 'percentage', 4, true],
            ['Other Allowance', 'OTHER', 'earning', 'fixed', 0, true],
            ['Overtime', 'OT', 'earning', 'hourly', 0, true],
            ['Performance Bonus', 'BONUS', 'earning', 'fixed', 0, true],
            ['Income Tax', 'TAX', 'deduction', 'percentage', 10, false],
            ['Salary Advance', 'ADV', 'deduction', 'fixed', 0, false],
            ['Loan Repayment', 'LOAN', 'deduction', 'fixed', 0, false],
            ['Other Deduction', 'DED', 'deduction', 'fixed', 0, false],
        ];

        foreach ($components as [$name, $code, $type, $calc, $default, $taxable]) {
            SalaryComponent::updateOrCreate(
                ['code' => $code],
                ['name' => $name, 'type' => $type, 'calculation_type' => $calc, 'default_value' => $default, 'is_taxable' => $taxable, 'is_active' => true]
            );
        }

        $basics = [
            'EMP-0001' => 8500, 'EMP-0002' => 7200, 'EMP-0003' => 4200, 'EMP-0004' => 9800,
            'EMP-0005' => 6500, 'EMP-0006' => 4800, 'EMP-0007' => 4600, 'EMP-0008' => 4300,
            'EMP-0009' => 5600, 'EMP-0010' => 3200, 'EMP-0011' => 7800, 'EMP-0012' => 5200,
            'EMP-0013' => 4400, 'EMP-0014' => 3300, 'EMP-0015' => 6900, 'EMP-0016' => 4300,
            'EMP-0017' => 3800, 'EMP-0018' => 3700, 'EMP-0019' => 7000, 'EMP-0020' => 4000,
            'EMP-0021' => 3400, 'EMP-0022' => 6200, 'EMP-0023' => 3600, 'EMP-0024' => 3500,
            'EMP-0025' => 3700,
        ];

        $admin = User::where('email', 'admin@atlashr.test')->first();
        $employees = Employee::all();

        foreach ($employees as $employee) {
            $basic = $basics[$employee->employee_code] ?? 4000;
            $house = round($basic * 0.20, 2);
            $medical = round($basic * 0.06, 2);
            $transport = round($basic * 0.04, 2);
            $other = round($basic * 0.05, 2);
            $gross = $basic + $house + $medical + $transport + $other;

            SalaryStructure::updateOrCreate(
                ['employee_id' => $employee->id],
                [
                    'basic_salary' => $basic,
                    'house_rent' => $house,
                    'medical_allowance' => $medical,
                    'transport_allowance' => $transport,
                    'other_allowance' => $other,
                    'tax_deduction' => round($gross * 0.10, 2),
                    'other_deduction' => 0,
                    'overtime_rate' => round(($basic / 176) * 1.5, 2),
                    'currency' => 'USD',
                    'effective_from' => $employee->joining_date,
                    'notes' => 'Standard compensation package.',
                    'created_by' => $admin?->id,
                ]
            );
        }

        $james = Employee::where('employee_code', 'EMP-0005')->first();
        $emily = Employee::where('employee_code', 'EMP-0006')->first();
        $lucas = Employee::where('employee_code', 'EMP-0017')->first();

        if ($james) {
            SalaryAdvance::updateOrCreate(
                ['employee_id' => $james->id, 'request_date' => '2026-11-20'],
                [
                    'amount' => 500,
                    'reason' => 'Emergency home repair.',
                    'repayment_date' => '2026-12-15',
                    'status' => 'approved',
                    'approved_by' => $admin?->id,
                    'approved_at' => '2026-11-21 10:30:00',
                ]
            );
        }

        if ($lucas) {
            SalaryAdvance::updateOrCreate(
                ['employee_id' => $lucas->id, 'request_date' => '2026-12-05'],
                [
                    'amount' => 300,
                    'reason' => 'Travel expense bridge.',
                    'repayment_date' => '2027-01-15',
                    'status' => 'pending',
                ]
            );
        }

        if ($emily) {
            EmployeeLoan::updateOrCreate(
                ['loan_no' => 'LN-2026-0001'],
                [
                    'employee_id' => $emily->id,
                    'principal_amount' => 3000,
                    'interest_rate' => 0,
                    'installment_amount' => 500,
                    'total_installments' => 6,
                    'paid_installments' => 2,
                    'start_date' => '2026-09-01',
                    'reason' => 'Relocation support loan.',
                    'status' => 'active',
                    'approved_by' => $admin?->id,
                ]
            );
        }

        if ($admin) {
            auth()->loginUsingId($admin->id);
        }

        $service = app(PayrollService::class);

        // Previous month: completed and paid cycle.
        $november = $service->generateForMonth(2026, 11);
        foreach ($november as $payroll) {
            $payroll->update([
                'status' => Payroll::STATUS_PAID,
                'approved_by' => $admin?->id,
                'approved_at' => '2026-12-01 09:30:00',
                'paid_at' => '2026-12-01 10:00:00',
                'payment_method' => 'bank_transfer',
            ]);

            $loan = EmployeeLoan::where('employee_id', $payroll->employee_id)->where('status', 'active')->first();
            if ($loan && $payroll->loan_deduction > 0) {
                $loan->increment('paid_installments');
                if ($loan->paid_installments >= $loan->total_installments) {
                    $loan->update(['status' => 'completed']);
                }
            }
        }

        // Current month: pending approval.
        $service->generateForMonth(2026, 12);

        if ($admin) {
            auth()->logout();
        }
    }
}
