<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Payroll extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_PAID = 'paid';

    protected $fillable = [
        'payroll_no', 'employee_id', 'month', 'year', 'basic_salary', 'total_allowances',
        'gross_salary', 'overtime_hours', 'overtime_amount', 'bonus', 'tax_deduction',
        'advance_deduction', 'loan_deduction', 'other_deduction', 'total_deductions',
        'net_salary', 'working_days', 'present_days', 'absent_days', 'leave_days',
        'attendance_deduction', 'status', 'payment_method', 'notes', 'processed_by',
        'approved_by', 'approved_at', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'month' => 'integer',
            'year' => 'integer',
            'basic_salary' => 'float',
            'total_allowances' => 'float',
            'gross_salary' => 'float',
            'overtime_hours' => 'float',
            'overtime_amount' => 'float',
            'bonus' => 'float',
            'tax_deduction' => 'float',
            'advance_deduction' => 'float',
            'loan_deduction' => 'float',
            'other_deduction' => 'float',
            'total_deductions' => 'float',
            'net_salary' => 'float',
            'attendance_deduction' => 'float',
            'approved_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function items()
    {
        return $this->hasMany(PayrollItem::class);
    }

    public function payslip()
    {
        return $this->hasOne(Payslip::class);
    }

    public function processor()
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function periodLabel(): string
    {
        return now()->setMonth($this->month)->setYear($this->year)->format('F Y');
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            self::STATUS_PAID => 'success',
            self::STATUS_APPROVED => 'primary',
            self::STATUS_PENDING => 'warning',
            default => 'secondary',
        };
    }

    public function scopeForMonth($query, int $month, int $year)
    {
        return $query->where('month', $month)->where('year', $year);
    }
}
