<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class LeaveApplication extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_MANAGER_APPROVED = 'manager_approved';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'application_no', 'employee_id', 'leave_type_id', 'start_date', 'end_date', 'total_days',
        'is_half_day', 'reason', 'status', 'attachment', 'current_approver_id',
        'manager_action_by', 'manager_action_at', 'manager_comment',
        'hr_action_by', 'hr_action_at', 'hr_comment',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'total_days' => 'float',
            'is_half_day' => 'boolean',
            'manager_action_at' => 'datetime',
            'hr_action_at' => 'datetime',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function leaveType()
    {
        return $this->belongsTo(LeaveType::class);
    }

    public function approvals()
    {
        return $this->hasMany(LeaveApproval::class);
    }

    public function currentApprover()
    {
        return $this->belongsTo(User::class, 'current_approver_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_MANAGER_APPROVED => 'Manager Approved',
            default => ucfirst($this->status),
        };
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            self::STATUS_APPROVED => 'success',
            self::STATUS_PENDING, self::STATUS_MANAGER_APPROVED => 'warning',
            self::STATUS_REJECTED => 'danger',
            default => 'secondary',
        };
    }

    public static function generateApplicationNo(): string
    {
        $year = now()->format('Y');
        $last = static::where('application_no', 'like', "LV-{$year}-%")->orderByDesc('id')->value('application_no');
        $next = $last ? ((int) Str::afterLast($last, '-')) + 1 : 1;

        return "LV-{$year}-".str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    public function scopePending($query)
    {
        return $query->whereIn('status', [self::STATUS_PENDING, self::STATUS_MANAGER_APPROVED]);
    }

    public function isPending(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_MANAGER_APPROVED], true);
    }
}
