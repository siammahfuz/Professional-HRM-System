<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveType extends Model
{
    protected $fillable = [
        'name', 'code', 'color', 'days_per_year', 'is_paid', 'requires_approval',
        'carry_forward', 'max_carry_forward', 'is_active', 'description',
    ];

    protected function casts(): array
    {
        return [
            'is_paid' => 'boolean',
            'requires_approval' => 'boolean',
            'carry_forward' => 'boolean',
            'is_active' => 'boolean',
            'days_per_year' => 'float',
            'max_carry_forward' => 'float',
        ];
    }

    public function applications()
    {
        return $this->hasMany(LeaveApplication::class);
    }

    public function balances()
    {
        return $this->hasMany(LeaveBalance::class);
    }
}
