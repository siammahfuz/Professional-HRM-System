<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeEducation extends Model
{
    protected $table = 'employee_education';

    protected $fillable = [
        'employee_id', 'degree', 'institution', 'field_of_study', 'start_year', 'end_year', 'grade',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
