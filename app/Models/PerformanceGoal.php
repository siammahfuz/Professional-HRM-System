<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PerformanceGoal extends Model
{
    protected $fillable = [
        'employee_id', 'performance_review_id', 'title', 'description', 'kpi', 'target',
        'weight', 'due_date', 'progress', 'status',
    ];

    protected function casts(): array
    {
        return ['due_date' => 'date'];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function review()
    {
        return $this->belongsTo(PerformanceReview::class, 'performance_review_id');
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'completed' => 'success',
            'in_progress' => 'primary',
            'overdue' => 'danger',
            default => 'secondary',
        };
    }
}
