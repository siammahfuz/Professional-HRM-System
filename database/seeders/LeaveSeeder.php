<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LeaveApplication;
use App\Models\LeaveApproval;
use App\Models\LeaveBalance;
use App\Models\LeaveType;
use App\Services\LeaveService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class LeaveSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['name' => 'Casual Leave', 'code' => 'CL', 'color' => '#2563eb', 'days_per_year' => 12, 'is_paid' => true, 'carry_forward' => false, 'description' => 'Short-notice personal leave for everyday needs.'],
            ['name' => 'Sick Leave', 'code' => 'SL', 'color' => '#dc2626', 'days_per_year' => 10, 'is_paid' => true, 'carry_forward' => false, 'description' => 'Paid leave for illness or medical appointments.'],
            ['name' => 'Annual Leave', 'code' => 'AL', 'color' => '#16a34a', 'days_per_year' => 18, 'is_paid' => true, 'carry_forward' => true, 'description' => 'Planned annual vacation entitlement.'],
            ['name' => 'Earned Leave', 'code' => 'EL', 'color' => '#0891b2', 'days_per_year' => 15, 'is_paid' => true, 'carry_forward' => true, 'description' => 'Leave earned through continuous service.'],
            ['name' => 'Maternity Leave', 'code' => 'MAT', 'color' => '#db2777', 'days_per_year' => 90, 'is_paid' => true, 'carry_forward' => false, 'description' => 'Maternity leave as per company policy.'],
            ['name' => 'Paternity Leave', 'code' => 'PAT', 'color' => '#7c3aed', 'days_per_year' => 10, 'is_paid' => true, 'carry_forward' => false, 'description' => 'Paternity leave for new fathers.'],
            ['name' => 'Unpaid Leave', 'code' => 'UPL', 'color' => '#64748b', 'days_per_year' => 30, 'is_paid' => false, 'carry_forward' => false, 'description' => 'Leave without pay, subject to management approval.'],
        ];

        $typeModels = [];
        foreach ($types as $type) {
            $typeModels[$type['code']] = LeaveType::updateOrCreate(['code' => $type['code']], $type + ['is_active' => true, 'requires_approval' => true, 'max_carry_forward' => $type['carry_forward'] ? 5 : 0]);
        }

        $employees = Employee::where('status', 'active')->with('manager.user', 'user')->get();
        $year = 2026;

        foreach ($employees as $employee) {
            foreach ($typeModels as $type) {
                LeaveBalance::updateOrCreate(
                    ['employee_id' => $employee->id, 'leave_type_id' => $type->id, 'year' => $year],
                    ['allocated' => $type->days_per_year, 'used' => 0, 'pending' => 0]
                );
            }
        }

        $service = app(LeaveService::class);
        $users = \App\Models\User::pluck('id', 'email');
        $byName = $employees->keyBy(fn ($e) => $e->first_name.' '.$e->last_name);
        $byCode = $employees->keyBy('employee_code');
        $hrUserId = $users['hr.manager@atlashr.test'] ?? null;
        $adminUserId = $users['admin@atlashr.test'] ?? null;

        $applications = [
            ['James Anderson', 'AL', '2026-12-21', '2026-12-24', 'pending', 'Family vacation and travel time with relatives.'],
            ['Emily Carter', 'SL', '2026-12-14', '2026-12-15', 'pending', 'Flu symptoms — doctor has advised two days of rest.'],
            ['Priya Sharma', 'CL', '2026-12-18', '2026-12-18', 'manager_approved', 'Personal errand that requires a full day.'],
            ['Daniel Okafor', 'AL', '2026-11-10', '2026-11-14', 'approved', 'Pre-booked annual family trip.'],
            ['Sofia Rossi', 'CL', '2026-10-05', '2026-10-06', 'rejected', 'Extended weekend trip.'],
            ['Michael Rodriguez', 'AL', '2026-12-28', '2026-12-31', 'manager_approved', 'Year-end break with family.'],
            ['Ava Thompson', 'SL', '2026-09-14', '2026-09-15', 'approved', 'Migraine and medical consultation.'],
            ['Noah Kim', 'CL', '2026-12-22', '2026-12-23', 'pending', 'Moving apartments.'],
            ['David Chen', 'AL', '2026-12-24', '2026-12-24', 'pending', 'Holiday travel.'],
            ['Ethan Brooks', 'UPL', '2026-11-23', '2026-11-23', 'approved', 'Personal matter — unpaid day requested.'],
            ['Lucas Silva', 'AL', '2026-08-17', '2026-08-21', 'approved', 'Summer vacation.'],
            ['Benjamin Park', 'SL', '2026-12-11', '2026-12-11', 'pending', 'Medical appointment.'],
            ['Arjun Mehta', 'EL', '2026-09-07', '2026-09-09', 'approved', 'Earned leave for a short break.'],
            ['Isabella Garcia', 'CL', '2026-12-29', '2026-12-30', 'pending', 'Family commitment.'],
        ];

        foreach ($applications as $i => $row) {
            [$name, $typeCode, $startStr, $endStr, $status, $reason] = $row;
            $employee = $byName->get($name);
            $type = $typeModels[$typeCode];

            if (! $employee) {
                continue;
            }

            $start = Carbon::parse($startStr);
            $end = Carbon::parse($endStr);
            $days = $service->workingDaysBetween($start, $end);

            $managerUser = $employee->manager?->user;
            $currentApprover = match (true) {
                $status === 'pending' => $managerUser?->id ?? $hrUserId,
                $status === 'manager_approved' => $hrUserId,
                default => null,
            };

            $managerActionAt = in_array($status, ['manager_approved', 'approved', 'rejected'], true)
                ? $start->copy()->subDays(3)->setTime(11, 30)
                : null;
            $hrActionAt = in_array($status, ['approved', 'rejected'], true)
                ? $start->copy()->subDays(2)->setTime(14, 15)
                : null;

            $application = LeaveApplication::create([
                'application_no' => 'LV-2026-'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'employee_id' => $employee->id,
                'leave_type_id' => $type->id,
                'start_date' => $start,
                'end_date' => $end,
                'total_days' => $days,
                'is_half_day' => false,
                'reason' => $reason,
                'status' => $status,
                'current_approver_id' => $currentApprover,
                'manager_action_by' => in_array($status, ['manager_approved', 'approved', 'rejected'], true) && $managerUser ? $managerUser->id : null,
                'manager_action_at' => $managerActionAt,
                'manager_comment' => in_array($status, ['manager_approved', 'approved'], true) ? 'Approved — coverage arranged with the team.' : ($status === 'rejected' ? 'Rejected due to project deadlines.' : null),
                'hr_action_by' => in_array($status, ['approved', 'rejected'], true) ? ($status === 'rejected' ? $hrUserId : ($hrUserId ?? $adminUserId)) : null,
                'hr_action_at' => $hrActionAt,
                'hr_comment' => $status === 'approved' ? 'Approved and recorded in the leave register.' : ($status === 'rejected' ? 'Insufficient notice for the requested dates.' : null),
            ]);

            LeaveApproval::create([
                'leave_application_id' => $application->id,
                'approver_id' => $employee->user_id,
                'level' => 'employee',
                'action' => 'submitted',
                'comment' => 'Leave request submitted.',
                'acted_at' => $start->copy()->subDays(5)->setTime(9, 15),
            ]);

            if ($managerActionAt && $managerUser) {
                LeaveApproval::create([
                    'leave_application_id' => $application->id,
                    'approver_id' => $managerUser->id,
                    'level' => 'manager',
                    'action' => $status === 'rejected' ? 'rejected' : 'approved',
                    'comment' => $status === 'rejected' ? 'Project deadlines.' : 'Approved.',
                    'acted_at' => $managerActionAt,
                ]);
            }

            if ($hrActionAt) {
                LeaveApproval::create([
                    'leave_application_id' => $application->id,
                    'approver_id' => $application->hr_action_by,
                    'level' => 'hr',
                    'action' => $status === 'rejected' ? 'rejected' : 'approved',
                    'comment' => $application->hr_comment,
                    'acted_at' => $hrActionAt,
                ]);
            }

            $balance = LeaveBalance::where('employee_id', $employee->id)
                ->where('leave_type_id', $type->id)
                ->where('year', $start->year)
                ->first();

            if (! $balance) {
                $balance = LeaveBalance::create([
                    'employee_id' => $employee->id,
                    'leave_type_id' => $type->id,
                    'year' => $start->year,
                    'allocated' => $type->days_per_year,
                    'used' => 0,
                    'pending' => 0,
                ]);
            }

            if ($status === 'approved') {
                $balance->increment('used', $days);
                $this->markAttendance($application);
            } elseif (in_array($status, ['pending', 'manager_approved'], true)) {
                $balance->increment('pending', $days);
            }
        }
    }

    private function markAttendance(LeaveApplication $application): void
    {
        $cursor = $application->start_date->copy();
        $service = app(LeaveService::class);

        while ($cursor->lte($application->end_date)) {
            if (\App\Support\Settings::isWorkingDay($cursor)) {
                Attendance::updateOrCreate(
                    ['employee_id' => $application->employee_id, 'date' => $cursor->toDateString()],
                    [
                        'status' => Attendance::STATUS_LEAVE,
                        'check_in' => null,
                        'check_out' => null,
                        'worked_minutes' => 0,
                        'late_minutes' => 0,
                        'early_minutes' => 0,
                        'overtime_minutes' => 0,
                        'source' => 'leave',
                        'remarks' => 'Approved '.$application->leaveType->name.' ('.$application->application_no.')',
                    ]
                );
            }
            $cursor->addDay();
        }
    }
}
