<?php

namespace App\Http\Controllers;

use App\Exports\AttendanceExport;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Support\Settings;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        [$from, $to] = $this->dateRange($request);

        $query = Attendance::with(['employee.department', 'employee.designation'])
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()]);

        if ($request->filled('employee')) {
            $query->where('employee_id', $request->integer('employee'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('department')) {
            $query->whereHas('employee', fn ($q) => $q->where('department_id', $request->integer('department')));
        }

        $this->scopeToManager($query);

        $records = $query->orderByDesc('date')->orderBy('employee_id')->paginate(25)->withQueryString();

        $statsQuery = Attendance::whereBetween('date', [$from->toDateString(), $to->toDateString()]);
        if ($request->filled('department')) {
            $statsQuery->whereHas('employee', fn ($q) => $q->where('department_id', $request->integer('department')));
        }
        $this->scopeToManager($statsQuery);
        $aggregate = (clone $statsQuery)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $stats = [
            'present' => (int) (($aggregate['present'] ?? 0) + ($aggregate['late'] ?? 0) + ($aggregate['half_day'] ?? 0)),
            'absent' => (int) ($aggregate['absent'] ?? 0),
            'late' => (int) ($aggregate['late'] ?? 0),
            'on_leave' => (int) ($aggregate['on_leave'] ?? 0),
            'overtime_hours' => round((float) (clone $statsQuery)->sum('overtime_minutes') / 60, 1),
        ];

        $corrections = AttendanceCorrection::with(['employee', 'approver'])
            ->where('status', 'pending')
            ->latest()
            ->limit(10)
            ->get();

        return view('attendance.index', [
            'records' => $records,
            'from' => $from,
            'to' => $to,
            'stats' => $stats,
            'employees' => $this->employeeOptions(),
            'departments' => Department::orderBy('name')->get(),
            'corrections' => $corrections,
        ]);
    }

    public function mark(Request $request): View
    {
        $date = $request->filled('date') ? Carbon::parse($request->date) : today();
        $departmentId = $request->integer('department') ?: null;

        $employees = Employee::active()
            ->with(['department', 'designation'])
            ->when($departmentId, fn ($q) => $q->where('department_id', $departmentId))
            ->orderBy('first_name')
            ->get();

        $existing = Attendance::whereDate('date', $date)
            ->whereIn('employee_id', $employees->pluck('id'))
            ->get()
            ->keyBy('employee_id');

        return view('attendance.mark', [
            'date' => $date,
            'employees' => $employees,
            'existing' => $existing,
            'departments' => Department::orderBy('name')->get(),
            'departmentId' => $departmentId,
        ]);
    }

    public function storeBulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'attendance' => ['required', 'array'],
            'attendance.*.status' => ['required', 'in:present,absent,late,half_day,on_leave,holiday'],
            'attendance.*.check_in' => ['nullable', 'date_format:H:i'],
            'attendance.*.check_out' => ['nullable', 'date_format:H:i'],
        ]);

        $date = Carbon::parse($data['date']);
        $count = 0;

        DB::transaction(function () use ($data, $date, &$count) {
            foreach ($data['attendance'] as $employeeId => $row) {
                $employee = Employee::find($employeeId);
                if (! $employee) {
                    continue;
                }

                $checkIn = $row['check_in'] ?? null;
                $checkOut = $row['check_out'] ?? null;
                $status = $row['status'];

                $computed = ($checkIn && in_array($status, ['present', 'late', 'half_day'], true))
                    ? Attendance::calculate($checkIn, $checkOut, Settings::workStart(), Settings::workEnd())
                    : ['worked_minutes' => 0, 'late_minutes' => 0, 'early_minutes' => 0, 'overtime_minutes' => 0];

                Attendance::updateOrCreate(
                    ['employee_id' => $employee->id, 'date' => $date->toDateString()],
                    [
                        'check_in' => $checkIn,
                        'check_out' => $checkOut,
                        'status' => $status,
                        'worked_minutes' => $computed['worked_minutes'],
                        'late_minutes' => $computed['late_minutes'],
                        'early_minutes' => $computed['early_minutes'],
                        'overtime_minutes' => $computed['overtime_minutes'],
                        'source' => 'manual',
                        'created_by' => auth()->id(),
                    ]
                );
                $count++;
            }
        });

        AuditLog::record('attendance_marked', 'attendance', "Marked attendance for {$count} employees on ".$date->toDateString());

        return redirect()->route('attendance.mark', ['date' => $date->toDateString()])
            ->with('success', "Attendance saved for {$count} employees.");
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateRecord($request);
        $computed = Attendance::calculate($data['check_in'], $data['check_out'] ?? null, Settings::workStart(), Settings::workEnd());

        Attendance::updateOrCreate(
            ['employee_id' => $data['employee_id'], 'date' => $data['date']],
            array_merge($data, $computed, ['source' => 'manual', 'created_by' => auth()->id()])
        );

        return back()->with('success', 'Attendance record saved.');
    }

    public function update(Request $request, Attendance $attendance): RedirectResponse
    {
        $data = $this->validateRecord($request, true);
        $computed = Attendance::calculate($data['check_in'], $data['check_out'] ?? null, Settings::workStart(), Settings::workEnd());

        $attendance->update(array_merge($data, $computed));

        AuditLog::record('attendance_updated', 'attendance', 'Updated attendance for '.$attendance->employee->full_name, $attendance);

        return back()->with('success', 'Attendance record updated.');
    }

    public function destroy(Attendance $attendance): RedirectResponse
    {
        $attendance->delete();

        return back()->with('success', 'Attendance record deleted.');
    }

    public function export(Request $request): BinaryFileResponse
    {
        [$from, $to] = $this->dateRange($request);

        return Excel::download(
            new AttendanceExport($from, $to, $request->filled('department') ? $request->integer('department') : null),
            'attendance-'.$from->format('Y-m-d').'-to-'.$to->format('Y-m-d').'.xlsx'
        );
    }

    public function checkIn(Request $request): RedirectResponse
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403, 'No employee profile is linked to your account.');

        $record = Attendance::firstOrNew(['employee_id' => $employee->id, 'date' => today()->toDateString()]);

        if ($record->exists && $record->check_in) {
            return back()->with('warning', 'You have already checked in today at '.$record->check_in_formatted.'.');
        }

        $now = now();
        $computed = Attendance::calculate($now->format('H:i:s'), null, Settings::workStart(), Settings::workEnd());

        $record->fill([
            'check_in' => $now->format('H:i:s'),
            'check_out' => null,
            'status' => $computed['status'] === Attendance::STATUS_PRESENT ? Attendance::STATUS_PRESENT : $computed['status'],
            'worked_minutes' => 0,
            'late_minutes' => $computed['late_minutes'],
            'early_minutes' => 0,
            'overtime_minutes' => 0,
            'source' => 'self',
        ])->save();

        return back()->with('success', 'Checked in at '.$now->format('h:i A').'. Have a productive day!');
    }

    public function checkOut(Request $request): RedirectResponse
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403, 'No employee profile is linked to your account.');

        $record = Attendance::where('employee_id', $employee->id)
            ->whereDate('date', today())
            ->first();

        if (! $record || ! $record->check_in) {
            return back()->with('error', 'You need to check in before checking out.');
        }
        if ($record->check_out) {
            return back()->with('warning', 'You have already checked out today.');
        }

        $now = now()->format('H:i:s');
        $computed = Attendance::calculate($record->check_in, $now, Settings::workStart(), Settings::workEnd());

        $record->update([
            'check_out' => $now,
            'status' => $computed['status'],
            'worked_minutes' => $computed['worked_minutes'],
            'late_minutes' => $computed['late_minutes'],
            'early_minutes' => $computed['early_minutes'],
            'overtime_minutes' => $computed['overtime_minutes'],
        ]);

        return back()->with('success', 'Checked out at '.now()->format('h:i A').'. Total worked: '.$record->fresh()->worked_hours.'.');
    }

    public function requestCorrection(Request $request): RedirectResponse
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403, 'No employee profile is linked to your account.');

        $data = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:today'],
            'requested_check_in' => ['nullable', 'date_format:H:i'],
            'requested_check_out' => ['nullable', 'date_format:H:i'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        if (empty($data['requested_check_in']) && empty($data['requested_check_out'])) {
            return back()->withErrors(['requested_check_in' => 'Provide a corrected check-in or check-out time.']);
        }

        $attendance = Attendance::where('employee_id', $employee->id)->whereDate('date', $data['date'])->first();

        AttendanceCorrection::create([
            'employee_id' => $employee->id,
            'attendance_id' => $attendance?->id,
            'date' => $data['date'],
            'requested_check_in' => $data['requested_check_in'],
            'requested_check_out' => $data['requested_check_out'],
            'reason' => $data['reason'],
            'status' => 'pending',
        ]);

        return back()->with('success', 'Correction request submitted for approval.');
    }

    public function approveCorrection(Request $request, AttendanceCorrection $correction): RedirectResponse
    {
        abort_unless($correction->status === 'pending', 404);

        DB::transaction(function () use ($correction, $request) {
            $attendance = $correction->attendance ?: Attendance::firstOrNew([
                'employee_id' => $correction->employee_id,
                'date' => $correction->date->toDateString(),
            ]);

            $checkIn = $correction->requested_check_in ?: $attendance->check_in;
            $checkOut = $correction->requested_check_out ?: $attendance->check_out;
            $computed = $checkIn
                ? Attendance::calculate($checkIn, $checkOut, Settings::workStart(), Settings::workEnd())
                : ['worked_minutes' => 0, 'late_minutes' => 0, 'early_minutes' => 0, 'overtime_minutes' => 0, 'status' => Attendance::STATUS_ABSENT];

            $attendance->fill(array_merge($computed, [
                'employee_id' => $correction->employee_id,
                'date' => $correction->date->toDateString(),
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'source' => 'correction',
            ]))->save();

            $correction->update([
                'status' => 'approved',
                'attendance_id' => $attendance->id,
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
                'admin_note' => $request->input('admin_note'),
            ]);
        });

        return back()->with('success', 'Attendance correction approved.');
    }

    public function rejectCorrection(Request $request, AttendanceCorrection $correction): RedirectResponse
    {
        abort_unless($correction->status === 'pending', 404);

        $correction->update([
            'status' => 'rejected',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'admin_note' => $request->input('admin_note', 'Rejected by administrator.'),
        ]);

        return back()->with('success', 'Attendance correction rejected.');
    }

    protected function validateRecord(Request $request, bool $partial = false): array
    {
        return $request->validate([
            'employee_id' => [$partial ? 'sometimes' : 'required', 'exists:employees,id'],
            'date' => [$partial ? 'sometimes' : 'required', 'date'],
            'check_in' => ['required', 'date_format:H:i'],
            'check_out' => ['nullable', 'date_format:H:i'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);
    }

    protected function dateRange(Request $request): array
    {
        $from = $request->filled('from') ? Carbon::parse($request->from) : now()->startOfMonth();
        $to = $request->filled('to') ? Carbon::parse($request->to) : now();

        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        return [$from->startOfDay(), $to->endOfDay()];
    }

    protected function employeeOptions()
    {
        $query = Employee::active()->orderBy('first_name');
        if (auth()->user()->isManager()) {
            $dept = auth()->user()->employee?->department_id;
            $query->where('department_id', $dept);
        }

        return $query->get();
    }

    protected function scopeToManager($query): void
    {
        if (auth()->user()->isManager()) {
            $dept = auth()->user()->employee?->department_id;
            $query->whereHas('employee', fn ($q) => $q->where('department_id', $dept));
        }
    }
}
