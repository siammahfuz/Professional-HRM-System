<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveBalance extends Model
{
    protected $fillable = ['employee_id', 'leave_type_id', 'year', 'allocated', 'used', 'pending'];

    protected function casts(): array
    {
        return [
            'allocated' => 'float',
            'used' => 'float',
            'pending' => 'float',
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

    public function getAvailableAttribute(): float
    {
        return max(0, round($this->allocated - $this->used - $this->pending, 1));
    }
}
