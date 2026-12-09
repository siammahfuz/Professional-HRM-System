<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Employee;
use App\Support\Settings;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class AttendanceSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(20261210);

        $employees = Employee::where('status', 'active')->get();
        $adminId = \App\Models\User::where('email', 'admin@atlashr.test')->value('id');
        $start = today()->subDays(45);
        $end = today();

        foreach ($employees as $employee) {
            $joined = $employee->joining_date;

            for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
                if (! Settings::isWorkingDay($date) || $date->lt($joined)) {
                    continue;
                }

                $roll = mt_rand(1, 100);
                $isToday = $date->isToday();

                if ($roll <= 80) {
                    $checkIn = sprintf('%02d:%02d:00', 8, mt_rand(45, 59));
                    if (mt_rand(0, 1)) {
                        $checkIn = sprintf('%02d:%02d:00', 9, mt_rand(0, 9));
                    }
                    $checkOut = $isToday ? null : sprintf('%02d:%02d:00', 18, mt_rand(0, 45));
                    $computed = Attendance::calculate($checkIn, $checkOut, Settings::workStart(), Settings::workEnd());
                } elseif ($roll <= 89) {
                    $checkIn = sprintf('%02d:%02d:00', 9, mt_rand(20, 59));
                    $checkOut = $isToday ? null : sprintf('%02d:%02d:00', 18, mt_rand(0, 35));
                    $computed = Attendance::calculate($checkIn, $checkOut, Settings::workStart(), Settings::workEnd());
                } elseif ($roll <= 93) {
                    $checkIn = sprintf('%02d:%02d:00', 9, mt_rand(0, 20));
                    $checkOut = sprintf('%02d:%02d:00', 13, mt_rand(0, 25));
                    $computed = Attendance::calculate($checkIn, $checkOut, Settings::workStart(), Settings::workEnd());
                    $computed['status'] = Attendance::STATUS_HALF_DAY;
                } elseif ($roll <= 97) {
                    $checkIn = null;
                    $checkOut = null;
                    $computed = ['worked_minutes' => 0, 'late_minutes' => 0, 'early_minutes' => 0, 'overtime_minutes' => 0, 'status' => Attendance::STATUS_ABSENT];
                } else {
                    $checkIn = sprintf('%02d:%02d:00', 9, mt_rand(0, 30));
                    $checkOut = $isToday ? null : sprintf('%02d:%02d:00', 18, mt_rand(10, 50));
                    $computed = Attendance::calculate($checkIn, $checkOut, Settings::workStart(), Settings::workEnd());
                    $computed['status'] = Attendance::STATUS_LATE;
                }

                Attendance::create([
                    'employee_id' => $employee->id,
                    'date' => $date->toDateString(),
                    'check_in' => $checkIn,
                    'check_out' => $checkOut,
                    'status' => $computed['status'],
                    'worked_minutes' => $computed['worked_minutes'],
                    'late_minutes' => $computed['late_minutes'],
                    'early_minutes' => $computed['early_minutes'],
                    'overtime_minutes' => $computed['overtime_minutes'],
                    'source' => 'manual',
                    'created_by' => $adminId,
                ]);
            }
        }
    }
}
