<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LeaveApplication;
use App\Models\LeaveApproval;
use App\Models\LeaveBalance;
use App\Models\LeaveType;
use App\Models\User;
use App\Support\Settings;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LeaveService
{
    public function workingDaysBetween(Carbon $start, Carbon $end): float
    {
        $days = 0.0;
        $cursor = $start->copy();

        while ($cursor->lte($end)) {
            if (Settings::isWorkingDay($cursor)) {
                $days += 1;
            }
            $cursor->addDay();
        }

        return $days;
    }

    public function balanceFor(Employee $employee, LeaveType $type, ?int $year = null): LeaveBalance
    {
        $year ??= (int) now()->year;

        return LeaveBalance::firstOrCreate(
            ['employee_id' => $employee->id, 'leave_type_id' => $type->id, 'year' => $year],
            ['allocated' => $type->days_per_year, 'used' => 0, 'pending' => 0]
        );
    }

    public function apply(Employee $employee, LeaveType $type, Carbon $start, Carbon $end, bool $halfDay, string $reason, ?string $attachment = null): LeaveApplication
    {
        $days = $halfDay ? 0.5 : $this->workingDaysBetween($start, $end);

        if ($start->gt($end)) {
            throw ValidationException::withMessages(['end_date' => 'The end date must be on or after the start date.']);
        }

        if ($days <= 0) {
            throw ValidationException::withMessages(['start_date' => 'The selected dates contain no working days.']);
        }

        if ($halfDay && ! $start->isSameDay($end)) {
            throw ValidationException::withMessages(['end_date' => 'A half-day leave must start and end on the same day.']);
        }

        $balance = $this->balanceFor($employee, $type);
        $available = round($balance->allocated - $balance->used - $balance->pending, 1);

        if ($days > $available) {
            throw ValidationException::withMessages([
                'leave_type_id' => "Insufficient {$type->name} balance. Available: {$available} day(s), requested: {$days} day(s).",
            ]);
        }

        $overlap = LeaveApplication::where('employee_id', $employee->id)
            ->whereIn('status', [LeaveApplication::STATUS_PENDING, LeaveApplication::STATUS_MANAGER_APPROVED, LeaveApplication::STATUS_APPROVED])
            ->where(fn ($q) => $q->whereBetween('start_date', [$start, $end])
                ->orWhereBetween('end_date', [$start, $end])
                ->orWhere(fn ($q2) => $q2->where('start_date', '<=', $start)->where('end_date', '>=', $end)))
            ->exists();

        if ($overlap) {
            throw ValidationException::withMessages(['start_date' => 'You already have a leave request that overlaps these dates.']);
        }

        return DB::transaction(function () use ($employee, $type, $start, $end, $days, $halfDay, $reason, $attachment) {
            $managerUser = $employee->manager?->user;
            $hrUser = $this->hrApprover($employee->user_id);

            $directToHr = ! $managerUser || $managerUser->id === $employee->user_id;

            $application = LeaveApplication::create([
                'application_no' => LeaveApplication::generateApplicationNo(),
                'employee_id' => $employee->id,
                'leave_type_id' => $type->id,
                'start_date' => $start,
                'end_date' => $end,
                'total_days' => $days,
                'is_half_day' => $halfDay,
                'reason' => $reason,
                'status' => $directToHr ? LeaveApplication::STATUS_MANAGER_APPROVED : LeaveApplication::STATUS_PENDING,
                'attachment' => $attachment,
                'current_approver_id' => $directToHr ? $hrUser?->id : $managerUser->id,
            ]);

            LeaveApproval::create([
                'leave_application_id' => $application->id,
                'approver_id' => $employee->user_id,
                'level' => 'employee',
                'action' => 'submitted',
                'comment' => 'Leave request submitted.',
                'acted_at' => now(),
            ]);

            $this->balanceFor($employee, $type)->increment('pending', $days);

            $target = $directToHr ? $hrUser : $managerUser;
            if ($target) {
                AppNotification::send(
                    $target,
                    'New leave request',
                    "{$employee->full_name} requested {$days} day(s) of {$type->name}.",
                    'warning',
                    route('leaves.show', $application),
                    'calendar-plus'
                );
            }

            return $application;
        });
    }

    public function approveByManager(LeaveApplication $application, User $approver, ?string $comment = null): void
    {
        if ($application->status !== LeaveApplication::STATUS_PENDING) {
            throw ValidationException::withMessages(['status' => 'This request is not awaiting manager approval.']);
        }

        DB::transaction(function () use ($application, $approver, $comment) {
            $hr = $this->hrApprover($application->employee->user_id);

            $application->update([
                'status' => LeaveApplication::STATUS_MANAGER_APPROVED,
                'manager_action_by' => $approver->id,
                'manager_action_at' => now(),
                'manager_comment' => $comment,
                'current_approver_id' => $hr?->id,
            ]);

            LeaveApproval::create([
                'leave_application_id' => $application->id,
                'approver_id' => $approver->id,
                'level' => 'manager',
                'action' => 'approved',
                'comment' => $comment,
                'acted_at' => now(),
            ]);

            if ($application->employee->user) {
                AppNotification::send(
                    $application->employee->user,
                    'Leave approved by manager',
                    "Your {$application->leaveType->name} request {$application->application_no} was approved and is now with HR.",
                    'info',
                    route('me.leaves'),
                    'calendar-check'
                );
            }

            if ($hr) {
                AppNotification::send(
                    $hr,
                    'Leave awaiting HR approval',
                    "{$application->employee->full_name}'s {$application->leaveType->name} request is ready for final approval.",
                    'warning',
                    route('leaves.show', $application),
                    'calendar-check'
                );
            }
        });
    }

    public function approveByHr(LeaveApplication $application, User $approver, ?string $comment = null): void
    {
        if (! in_array($application->status, [LeaveApplication::STATUS_PENDING, LeaveApplication::STATUS_MANAGER_APPROVED], true)) {
            throw ValidationException::withMessages(['status' => 'This request cannot be approved in its current state.']);
        }

        DB::transaction(function () use ($application, $approver, $comment) {
            $application->update([
                'status' => LeaveApplication::STATUS_APPROVED,
                'hr_action_by' => $approver->id,
                'hr_action_at' => now(),
                'hr_comment' => $comment,
                'current_approver_id' => null,
            ]);

            LeaveApproval::create([
                'leave_application_id' => $application->id,
                'approver_id' => $approver->id,
                'level' => 'hr',
                'action' => 'approved',
                'comment' => $comment,
                'acted_at' => now(),
            ]);

            $balance = $this->balanceFor($application->employee, $application->leaveType, (int) $application->start_date->year);
            $balance->decrement('pending', $application->total_days);
            $balance->increment('used', $application->total_days);

            $this->markAttendanceOnLeave($application);

            if ($application->employee->user) {
                AppNotification::send(
                    $application->employee->user,
                    'Leave request approved',
                    "Your {$application->leaveType->name} request {$application->application_no} ({$application->total_days} day(s)) has been fully approved.",
                    'success',
                    route('me.leaves'),
                    'circle-check'
                );
            }
        });
    }

    public function reject(LeaveApplication $application, User $approver, string $comment, string $level = 'hr'): void
    {
        if (! $application->isPending()) {
            throw ValidationException::withMessages(['status' => 'Only pending requests can be rejected.']);
        }

        DB::transaction(function () use ($application, $approver, $comment, $level) {
            $actionBy = $level === 'manager' ? 'manager_action_by' : 'hr_action_by';
            $actionAt = $level === 'manager' ? 'manager_action_at' : 'hr_action_at';
            $commentField = $level === 'manager' ? 'manager_comment' : 'hr_comment';

            $application->update([
                'status' => LeaveApplication::STATUS_REJECTED,
                'current_approver_id' => null,
                $actionBy => $approver->id,
                $actionAt => now(),
                $commentField => $comment,
            ]);

            LeaveApproval::create([
                'leave_application_id' => $application->id,
                'approver_id' => $approver->id,
                'level' => $level,
                'action' => 'rejected',
                'comment' => $comment,
                'acted_at' => now(),
            ]);

            $this->balanceFor($application->employee, $application->leaveType, (int) $application->start_date->year)
                ->decrement('pending', $application->total_days);

            if ($application->employee->user) {
                AppNotification::send(
                    $application->employee->user,
                    'Leave request rejected',
                    "Your {$application->leaveType->name} request {$application->application_no} was rejected. Reason: {$comment}",
                    'danger',
                    route('me.leaves'),
                    'circle-xmark'
                );
            }
        });
    }

    public function cancel(LeaveApplication $application): void
    {
        if (! $application->isPending()) {
            throw ValidationException::withMessages(['status' => 'Only pending requests can be cancelled.']);
        }

        DB::transaction(function () use ($application) {
            $application->update([
                'status' => LeaveApplication::STATUS_CANCELLED,
                'current_approver_id' => null,
            ]);

            $this->balanceFor($application->employee, $application->leaveType, (int) $application->start_date->year)
                ->decrement('pending', $application->total_days);
        });
    }

    protected function markAttendanceOnLeave(LeaveApplication $application): void
    {
        $cursor = $application->start_date->copy();

        while ($cursor->lte($application->end_date)) {
            if (Settings::isWorkingDay($cursor)) {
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

    protected function hrApprover(?int $excludeUserId = null): ?User
    {
        return User::whereHas('role', fn ($q) => $q->whereIn('slug', [User::ROLE_HR_MANAGER, User::ROLE_SUPER_ADMIN]))
            ->where('is_active', true)
            ->when($excludeUserId, fn ($q) => $q->where('id', '!=', $excludeUserId))
            ->orderByRaw("CASE WHEN role_id = (SELECT id FROM roles WHERE slug = 'hr_manager') THEN 0 ELSE 1 END")
            ->first();
    }
}
