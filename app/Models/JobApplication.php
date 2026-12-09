<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class JobApplication extends Model
{
    public const STATUSES = ['applied', 'shortlisted', 'interview', 'selected', 'rejected', 'hired'];

    protected $fillable = [
        'application_no', 'job_posting_id', 'candidate_id', 'status', 'rating',
        'cover_letter', 'notes', 'reviewed_by', 'status_changed_at',
    ];

    protected function casts(): array
    {
        return ['status_changed_at' => 'datetime'];
    }

    public function job()
    {
        return $this->belongsTo(JobPosting::class, 'job_posting_id');
    }

    public function candidate()
    {
        return $this->belongsTo(Candidate::class);
    }

    public function interviews()
    {
        return $this->hasMany(Interview::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function nextInterview()
    {
        return $this->hasOne(Interview::class)->where('status', 'scheduled')->orderBy('scheduled_at');
    }

    public static function generateApplicationNo(): string
    {
        $year = now()->format('Y');
        $last = static::where('application_no', 'like', "APP-{$year}-%")->orderByDesc('id')->value('application_no');
        $next = $last ? ((int) Str::afterLast($last, '-')) + 1 : 1;

        return "APP-{$year}-".str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'hired' => 'success',
            'selected' => 'primary',
            'shortlisted' => 'info',
            'interview' => 'warning',
            'rejected' => 'danger',
            default => 'secondary',
        };
    }
}
