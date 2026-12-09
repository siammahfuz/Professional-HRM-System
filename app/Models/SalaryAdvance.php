<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalaryAdvance extends Model
{
    protected $fillable = [
        'employee_id', 'amount', 'reason', 'request_date', 'repayment_date', 'status',
        'approved_by', 'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'request_date' => 'date',
            'repayment_date' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
