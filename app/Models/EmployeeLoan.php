<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeLoan extends Model
{
    protected $fillable = [
        'loan_no', 'employee_id', 'principal_amount', 'interest_rate', 'installment_amount',
        'total_installments', 'paid_installments', 'start_date', 'reason', 'status', 'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'principal_amount' => 'float',
            'interest_rate' => 'float',
            'installment_amount' => 'float',
            'start_date' => 'date',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function remainingAmount(): float
    {
        return round(max(0, $this->principal_amount - ($this->installment_amount * $this->paid_installments)), 2);
    }
}
