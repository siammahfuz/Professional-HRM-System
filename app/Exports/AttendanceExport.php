<?php

namespace App\Exports;

use App\Models\Attendance;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class AttendanceExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    public function __construct(
        protected Carbon $from,
        protected Carbon $to,
        protected ?int $departmentId = null,
    ) {
    }

    public function query()
    {
        return Attendance::query()
            ->with(['employee.department', 'employee.designation'])
            ->whereBetween('date', [$this->from->toDateString(), $this->to->toDateString()])
            ->when($this->departmentId, fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('department_id', $this->departmentId)))
            ->orderBy('date')
            ->orderBy('employee_id');
    }

    public function headings(): array
    {
        return ['Date', 'Employee ID', 'Employee', 'Department', 'Status', 'Check In', 'Check Out', 'Worked Hours', 'Late (min)', 'Overtime (min)'];
    }

    public function map($record): array
    {
        return [
            $record->date?->format('Y-m-d'),
            $record->employee?->employee_code,
            $record->employee?->full_name,
            $record->employee?->department?->name,
            $record->status_label,
            $record->check_in_formatted,
            $record->check_out_formatted,
            round($record->worked_minutes / 60, 2),
            $record->late_minutes,
            $record->overtime_minutes,
        ];
    }
}
