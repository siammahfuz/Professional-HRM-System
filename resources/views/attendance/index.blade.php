@extends('layouts.app')

@section('title', 'Attendance')
@section('page_title', 'Attendance')
@section('breadcrumb', 'Time & Attendance / Records')

@section('content')
    @php $u = auth()->user(); @endphp

    <div class="page-head">
        <div>
            <h2>Attendance Register</h2>
            <p>Track daily attendance, late arrivals, overtime and correction requests.</p>
        </div>
        <div class="page-actions">
            @if ($u->hasPermission('attendance.manage'))
                <a href="{{ route('attendance.mark') }}" class="btn btn-primary"><i class="fa-solid fa-calendar-check"></i> Mark attendance</a>
            @endif
            <a href="{{ route('attendance.export', request()->only('from', 'to', 'department')) }}" class="btn btn-light"><i class="fa-solid fa-file-excel"></i> Export Excel</a>
        </div>
    </div>

    <div class="stat-grid mb-4">
        <x-stat-card label="Present" :value="number_format($stats['present'])" icon="fa-solid fa-user-check" color="#16a34a" hint="present, late & half days" />
        <x-stat-card label="Absent" :value="number_format($stats['absent'])" icon="fa-solid fa-user-xmark" color="#dc2626" />
        <x-stat-card label="Late Arrivals" :value="number_format($stats['late'])" icon="fa-solid fa-clock" color="#d97706" />
        <x-stat-card label="Overtime" :value="$stats['overtime_hours'].' h'" icon="fa-solid fa-hourglass-half" color="#0891b2" />
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <form action="{{ route('attendance.index') }}" method="GET" class="d-flex flex-wrap gap-2 align-items-end w-100">
                <div>
                    <label class="form-label">From</label>
                    <input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="form-control form-control-sm">
                </div>
                <div>
                    <label class="form-label">To</label>
                    <input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="form-control form-control-sm">
                </div>
                <div>
                    <label class="form-label">Department</label>
                    <select name="department" class="form-select form-select-sm">
                        <option value="">All departments</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected(request('department') == $department->id)>{{ $department->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Employee</label>
                    <select name="employee" class="form-select form-select-sm">
                        <option value="">All employees</option>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}" @selected(request('employee') == $employee->id)>{{ $employee->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All statuses</option>
                        @foreach (['present' => 'Present', 'absent' => 'Absent', 'late' => 'Late', 'half_day' => 'Half day', 'on_leave' => 'On leave', 'holiday' => 'Holiday'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Apply</button>
                <a href="{{ route('attendance.index') }}" class="btn btn-light btn-sm">Reset</a>
            </form>
        </div>
        <div class="table-wrap">
            <table class="table table-app">
                <thead>
                    <tr><th>Date</th><th>Employee</th><th>Department</th><th>Check In</th><th>Check Out</th><th>Worked</th><th>Late</th><th>Status</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                    @forelse ($records as $record)
                        <tr>
                            <td>
                                <span class="cell-title d-block">{{ $record->date->format('d M Y') }}</span>
                                <span class="cell-sub">{{ $record->date->format('l') }}</span>
                            </td>
                            <td>
                                <a href="{{ route('employees.show', $record->employee) }}" class="d-flex align-items-center gap-2 text-decoration-none">
                                    <img src="{{ $record->employee->photoUrl() }}" class="avatar avatar-sm" alt="">
                                    <span>
                                        <span class="cell-title d-block">{{ $record->employee->full_name }}</span>
                                        <span class="cell-sub">{{ $record->employee->employee_code }}</span>
                                    </span>
                                </a>
                            </td>
                            <td>{{ $record->employee->department?->name ?? '—' }}</td>
                            <td>{{ $record->check_in_formatted }}</td>
                            <td>{{ $record->check_out_formatted }}</td>
                            <td>{{ $record->worked_hours }}</td>
                            <td>{{ $record->late_minutes ? $record->late_minutes.' min' : '—' }}</td>
                            <td>
                                <span class="badge badge-soft-{{ match($record->status) { 'present' => 'success', 'late', 'half_day' => 'warning', 'absent' => 'danger', 'on_leave' => 'info', default => 'secondary' } }}">{{ $record->status_label }}</span>
                                @if ($record->overtime_minutes)
                                    <span class="badge badge-soft-primary ms-1">{{ $record->overtime_minutes }}m OT</span>
                                @endif
                            </td>
                            <td class="text-end">
                                @if ($u->hasPermission('attendance.manage'))
                                    <div class="dropdown">
                                        <button class="btn btn-icon btn-sm" data-bs-toggle="dropdown" aria-label="Actions"><i class="fa-solid fa-ellipsis-vertical"></i></button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li><button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#editAttendance{{ $record->id }}"><i class="fa-solid fa-pen fa-fw"></i> Edit</button></li>
                                            <li>
                                                <form action="{{ route('attendance.destroy', $record) }}" method="POST" data-confirm="Delete this attendance record?">
                                                    @csrf @method('DELETE')
                                                    <button class="dropdown-item text-danger"><i class="fa-solid fa-trash fa-fw"></i> Delete</button>
                                                </form>
                                            </li>
                                        </ul>
                                    </div>
                                @else
                                    <span style="color:var(--hr-muted)">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="table-empty"><i class="fa-regular fa-calendar"></i>No attendance records in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($records->hasPages())
            <div class="px-3 py-2 border-top" style="border-color:var(--hr-border)!important">{{ $records->links() }}</div>
        @endif
    </div>

    @if ($u->hasPermission('attendance.correct') && $corrections->count())
        <div class="card">
            <div class="card-header">
                <div><h5>Pending Correction Requests</h5><div class="card-subtitle">Employees have asked to adjust their recorded hours</div></div>
            </div>
            <div class="table-wrap">
                <table class="table table-app">
                    <thead><tr><th>Employee</th><th>Date</th><th>Requested In</th><th>Requested Out</th><th>Reason</th><th class="text-end">Decision</th></tr></thead>
                    <tbody>
                        @foreach ($corrections as $correction)
                            <tr>
                                <td>
                                    <span class="cell-title d-block">{{ $correction->employee?->full_name }}</span>
                                    <span class="cell-sub">{{ $correction->employee?->employee_code }}</span>
                                </td>
                                <td>{{ $correction->date->format('d M Y') }}</td>
                                <td>{{ $correction->requested_check_in ?: '—' }}</td>
                                <td>{{ $correction->requested_check_out ?: '—' }}</td>
                                <td style="max-width:280px">{{ $correction->reason }}</td>
                                <td class="text-end">
                                    <div class="d-flex gap-1 justify-content-end">
                                        <form action="{{ route('attendance.corrections.approve', $correction) }}" method="POST">
                                            @csrf
                                            <button class="btn btn-sm btn-success"><i class="fa-solid fa-check"></i> Approve</button>
                                        </form>
                                        <form action="{{ route('attendance.corrections.reject', $correction) }}" method="POST">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-xmark"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection

@push('modals')
    @if (auth()->user()->hasPermission('attendance.manage'))
        @foreach ($records as $record)
            <div class="modal fade" id="editAttendance{{ $record->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <form action="{{ route('attendance.update', $record) }}" method="POST" class="modal-content">
                        @csrf @method('PUT')
                        <div class="modal-header"><h5 class="modal-title">Edit Attendance</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">Employee</label>
                                <input type="text" value="{{ $record->employee->full_name }}" class="form-control" disabled>
                            </div>
                            <div class="row g-3">
                                <div class="col-6">
                                    <label class="form-label required">Date</label>
                                    <input type="date" name="date" value="{{ $record->date->format('Y-m-d') }}" class="form-control" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Status</label>
                                    <input type="text" value="{{ $record->status_label }}" class="form-control" disabled>
                                </div>
                                <div class="col-6">
                                    <label class="form-label required">Check in</label>
                                    <input type="time" name="check_in" value="{{ substr($record->check_in ?? '09:00', 0, 5) }}" class="form-control" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Check out</label>
                                    <input type="time" name="check_out" value="{{ $record->check_out ? substr($record->check_out, 0, 5) : '' }}" class="form-control">
                                </div>
                            </div>
                            <div class="mt-3 mb-0">
                                <label class="form-label">Remarks</label>
                                <input type="text" name="remarks" value="{{ $record->remarks }}" class="form-control">
                            </div>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save record</button></div>
                    </form>
                </div>
            </div>
        @endforeach
    @endif
@endpush
