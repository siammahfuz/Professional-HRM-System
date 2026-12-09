<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HrRequest extends Model
{
    protected $fillable = [
        'request_no', 'employee_id', 'category', 'subject', 'description', 'priority',
        'status', 'assigned_to', 'response', 'resolved_at',
    ];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'resolved' => 'success',
            'in_progress' => 'primary',
            'closed' => 'secondary',
            default => 'warning',
        };
    }

    public function priorityColor(): string
    {
        return match ($this->priority) {
            'urgent' => 'danger',
            'high' => 'warning',
            'low' => 'secondary',
            default => 'info',
        };
    }
}
