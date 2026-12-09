@extends('layouts.app')

@section('title', 'Mark Attendance')
@section('page_title', 'Mark Attendance')
@section('breadcrumb', 'Time & Attendance / Mark')

@section('content')
    <div class="page-head">
        <div>
            <h2>Daily Attendance Sheet</h2>
            <p>Record attendance for {{ $date->format('l, d F Y') }}. Existing entries are pre-filled.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('attendance.index') }}" class="btn btn-light"><i class="fa-solid fa-arrow-left"></i> Back to register</a>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <form action="{{ route('attendance.mark') }}" method="GET" class="d-flex flex-wrap gap-2 align-items-end">
                <div>
                    <label class="form-label">Date</label>
                    <input type="date" name="date" value="{{ $date->format('Y-m-d') }}" class="form-control form-control-sm">
                </div>
                <div>
                    <label class="form-label">Department</label>
                    <select name="department" class="form-select form-select-sm">
                        <option value="">All departments</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected($departmentId === $department->id)>{{ $department->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Load sheet</button>
                <button type="button" class="btn btn-light btn-sm" id="markAllPresent"><i class="fa-solid fa-check-double"></i> Mark all present</button>
            </form>
        </div>

        <form action="{{ route('attendance.mark.store') }}" method="POST">
            @csrf
            <input type="hidden" name="date" value="{{ $date->format('Y-m-d') }}">
            <div class="table-wrap">
                <table class="table table-app">
                    <thead>
                        <tr><th>Employee</th><th>Department</th><th style="width:150px">Status</th><th style="width:130px">Check in</th><th style="width:130px">Check out</th><th>Current</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($employees as $employee)
                            @php $row = $existing->get($employee->id); @endphp
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="{{ $employee->photoUrl() }}" class="avatar avatar-sm" alt="">
                                        <span>
                                            <span class="cell-title d-block">{{ $employee->full_name }}</span>
                                            <span class="cell-sub">{{ $employee->employee_code }}</span>
                                        </span>
                                    </div>
                                </td>
                                <td>{{ $employee->department?->name ?? '—' }}</td>
                                <td>
                                    <select name="attendance[{{ $employee->id }}][status]" class="form-select form-select-sm attendance-status">
                                        @foreach (['present' => 'Present', 'absent' => 'Absent', 'late' => 'Late', 'half_day' => 'Half day', 'on_leave' => 'On leave', 'holiday' => 'Holiday'] as $value => $label)
                                            <option value="{{ $value }}" @selected(old("attendance.{$employee->id}.status", $row?->status ?? 'present') === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td><input type="time" name="attendance[{{ $employee->id }}][check_in]" value="{{ old("attendance.{$employee->id}.check_in", $row?->check_in ? substr($row->check_in, 0, 5) : '09:00') }}" class="form-control form-control-sm"></td>
                                <td><input type="time" name="attendance[{{ $employee->id }}][check_out]" value="{{ old("attendance.{$employee->id}.check_out", $row?->check_out ? substr($row->check_out, 0, 5) : '18:00') }}" class="form-control form-control-sm"></td>
                                <td>
                                    @if ($row)
                                        <span class="badge badge-soft-{{ $row->status === 'absent' ? 'danger' : 'success' }}">{{ $row->status_label }}</span>
                                        <span class="cell-sub d-block">{{ $row->check_in_formatted }} – {{ $row->check_out_formatted }}</span>
                                    @else
                                        <span class="cell-sub">Not recorded</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="table-empty"><i class="fa-regular fa-users"></i>No active employees found for this selection.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($employees->count())
                <div class="p-3 d-flex justify-content-end gap-2 border-top" style="border-color:var(--hr-border)!important">
                    <a href="{{ route('attendance.index') }}" class="btn btn-light">Cancel</a>
                    <button class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save attendance ({{ $employees->count() }} employees)</button>
                </div>
            @endif
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        document.getElementById('markAllPresent')?.addEventListener('click', function () {
            document.querySelectorAll('.attendance-status').forEach(function (select) {
                select.value = 'present';
            });
        });
    </script>
@endpush
