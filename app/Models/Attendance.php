<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    protected $table = 'attendance';

    public const STATUS_PRESENT = 'present';
    public const STATUS_ABSENT = 'absent';
    public const STATUS_LATE = 'late';
    public const STATUS_HALF_DAY = 'half_day';
    public const STATUS_LEAVE = 'on_leave';
    public const STATUS_HOLIDAY = 'holiday';
    public const STATUS_WEEKEND = 'weekend';

    protected $fillable = [
        'employee_id', 'date', 'check_in', 'check_out', 'status', 'worked_minutes',
        'late_minutes', 'early_minutes', 'overtime_minutes', 'source', 'remarks', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'worked_minutes' => 'integer',
            'late_minutes' => 'integer',
            'early_minutes' => 'integer',
            'overtime_minutes' => 'integer',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getCheckInFormattedAttribute(): string
    {
        return $this->check_in ? substr($this->check_in, 0, 5) : '—';
    }

    public function getCheckOutFormattedAttribute(): string
    {
        return $this->check_out ? substr($this->check_out, 0, 5) : '—';
    }

    public function getWorkedHoursAttribute(): string
    {
        return $this->worked_minutes ? round($this->worked_minutes / 60, 1).'h' : '—';
    }

    public function getStatusLabelAttribute(): string
    {
        return ucwords(str_replace('_', ' ', $this->status));
    }

    public static function calculate(string $checkIn, ?string $checkOut, string $officeStart = '09:00', string $officeEnd = '18:00'): array
    {
        $in = strtotime($checkIn);
        $out = $checkOut ? strtotime($checkOut) : null;

        if ($out === null || $out <= $in) {
            $out = $out !== null && $out <= $in ? $out + 86400 : null;
        }

        $worked = $out ? max(0, (int) round(($out - $in) / 60)) : 0;
        $late = max(0, (int) round(($in - strtotime($officeStart)) / 60));
        $early = $out ? max(0, (int) round((strtotime($officeEnd) - $out) / 60)) : 0;
        $expected = max(1, (int) round((strtotime($officeEnd) - strtotime($officeStart)) / 60));
        $overtime = max(0, $worked - $expected);

        $status = self::STATUS_PRESENT;
        if ($late > 0 && $late <= 60) {
            $status = self::STATUS_LATE;
        }
        if ($worked > 0 && $worked < $expected / 2) {
            $status = self::STATUS_HALF_DAY;
        }

        return [
            'worked_minutes' => $worked,
            'late_minutes' => $late,
            'early_minutes' => $early,
            'overtime_minutes' => $overtime,
            'status' => $status,
        ];
    }
}
