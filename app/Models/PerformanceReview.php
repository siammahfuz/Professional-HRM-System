<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PerformanceReview extends Model
{
    protected $fillable = [
        'review_no', 'employee_id', 'reviewer_id', 'period', 'period_start', 'period_end',
        'review_type', 'overall_rating', 'strengths', 'improvements', 'manager_feedback',
        'employee_feedback', 'goals_completed', 'goals_total', 'status', 'submitted_at',
        'acknowledged_at',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'overall_rating' => 'float',
            'submitted_at' => 'datetime',
            'acknowledged_at' => 'datetime',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(Employee::class, 'reviewer_id');
    }

    public function goals()
    {
        return $this->hasMany(PerformanceGoal::class, 'performance_review_id');
    }

    public static function generateReviewNo(): string
    {
        $year = now()->format('Y');
        $last = static::where('review_no', 'like', "PR-{$year}-%")->orderByDesc('id')->value('review_no');
        $next = $last ? ((int) Str::afterLast($last, '-')) + 1 : 1;

        return "PR-{$year}-".str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'completed', 'acknowledged' => 'success',
            'submitted' => 'primary',
            'in_progress' => 'warning',
            default => 'secondary',
        };
    }
}
