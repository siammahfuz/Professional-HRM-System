<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class JobPosting extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'title', 'slug', 'job_category_id', 'department_id', 'designation_id', 'employment_type',
        'location', 'work_mode', 'experience_min', 'experience_max', 'salary_min', 'salary_max',
        'vacancies', 'description', 'requirements', 'responsibilities', 'status',
        'posted_date', 'closing_date', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'posted_date' => 'date',
            'closing_date' => 'date',
            'salary_min' => 'float',
            'salary_max' => 'float',
        ];
    }

    public function category()
    {
        return $this->belongsTo(JobCategory::class, 'job_category_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function designation()
    {
        return $this->belongsTo(Designation::class);
    }

    public function applications()
    {
        return $this->hasMany(JobApplication::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeOpen($query)
    {
        return $query->where('status', 'open');
    }

    public function applicationsCount(): int
    {
        return $this->applications()->count();
    }

    public static function generateSlug(string $title): string
    {
        $slug = Str::slug($title);
        $count = static::withTrashed()->where('slug', 'like', $slug.'%')->count();

        return $count ? $slug.'-'.($count + 1) : $slug;
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'open' => 'success',
            'closed' => 'secondary',
            'on_hold' => 'warning',
            default => 'info',
        };
    }
}
