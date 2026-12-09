<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Candidate extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'first_name', 'last_name', 'email', 'phone', 'address', 'gender', 'date_of_birth',
        'resume_path', 'current_company', 'current_designation', 'experience_years',
        'current_salary', 'expected_salary', 'notice_period', 'skills', 'source',
        'linkedin_url', 'portfolio_url', 'notes',
    ];

    protected $appends = ['full_name'];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'experience_years' => 'float',
            'current_salary' => 'float',
            'expected_salary' => 'float',
        ];
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function applications()
    {
        return $this->hasMany(JobApplication::class);
    }

    public function resumeUrl(): ?string
    {
        return $this->resume_path ? asset('storage/'.$this->resume_path) : null;
    }
}
