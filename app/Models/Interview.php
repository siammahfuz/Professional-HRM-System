<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Interview extends Model
{
    protected $fillable = [
        'job_application_id', 'round', 'type', 'scheduled_at', 'duration_minutes', 'location',
        'meeting_link', 'interviewer_id', 'status', 'feedback', 'rating', 'recommendation',
    ];

    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime'];
    }

    public function application()
    {
        return $this->belongsTo(JobApplication::class, 'job_application_id');
    }

    public function interviewer()
    {
        return $this->belongsTo(User::class, 'interviewer_id');
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'completed' => 'success',
            'cancelled', 'no_show' => 'danger',
            default => 'warning',
        };
    }
}
