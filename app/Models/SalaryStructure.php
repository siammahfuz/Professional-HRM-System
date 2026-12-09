<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalaryStructure extends Model
{
    protected $fillable = [
        'employee_id', 'basic_salary', 'house_rent', 'medical_allowance', 'transport_allowance',
        'other_allowance', 'tax_deduction', 'other_deduction', 'overtime_rate', 'currency',
        'effective_from', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'basic_salary' => 'float',
            'house_rent' => 'float',
            'medical_allowance' => 'float',
            'transport_allowance' => 'float',
            'other_allowance' => 'float',
            'tax_deduction' => 'float',
            'other_deduction' => 'float',
            'overtime_rate' => 'float',
            'effective_from' => 'date',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function getTotalAllowancesAttribute(): float
    {
        return round($this->house_rent + $this->medical_allowance + $this->transport_allowance + $this->other_allowance, 2);
    }

    public function getGrossSalaryAttribute(): float
    {
        return round($this->basic_salary + $this->total_allowances, 2);
    }

    public function getMonthlyDeductionsAttribute(): float
    {
        return round($this->tax_deduction + $this->other_deduction, 2);
    }

    public function getNetSalaryAttribute(): float
    {
        return round($this->gross_salary - $this->monthly_deductions, 2);
    }

    public function getCurrencySymbolAttribute(): string
    {
        return \App\Support\Settings::currencySymbol($this->currency);
    }

    public function allowanceBreakdown(): array
    {
        return [
            'House Rent' => $this->house_rent,
            'Medical' => $this->medical_allowance,
            'Transport' => $this->transport_allowance,
            'Other' => $this->other_allowance,
        ];
    }
}
