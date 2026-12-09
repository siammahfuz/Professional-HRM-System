<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalaryComponent extends Model
{
    protected $fillable = [
        'name', 'code', 'type', 'calculation_type', 'default_value', 'is_taxable', 'is_active',
    ];

    protected function casts(): array
    {
        return ['default_value' => 'float', 'is_taxable' => 'boolean', 'is_active' => 'boolean'];
    }

    public function scopeEarnings($query)
    {
        return $query->where('type', 'earning');
    }

    public function scopeDeductions($query)
    {
        return $query->where('type', 'deduction');
    }
}
