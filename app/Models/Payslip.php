<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payslip extends Model
{
    protected $fillable = ['payroll_id', 'payslip_no', 'generated_at', 'generated_by'];

    protected function casts(): array
    {
        return ['generated_at' => 'datetime'];
    }

    public function payroll()
    {
        return $this->belongsTo(Payroll::class);
    }
}
