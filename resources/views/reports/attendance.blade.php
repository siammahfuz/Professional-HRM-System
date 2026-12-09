@extends('layouts.app')

@section('title', 'Attendance Report')
@section('page_title', 'Attendance Report')
@section('breadcrumb', 'Insights / Reports / Attendance')

@section('content')
    <div class="page-head">
        <div>
            <h2>Attendance Report</h2>
            <p>{{ $from->format('d M Y') }} – {{ $to->format('d M Y') }} &middot; daily attendance, lateness and overtime.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('reports.index') }}" class="btn btn-light"><i class="fa-solid fa-arrow-left"></i> Analytics</a>
            <a href="{{ route('reports.export', ['attendance', 'pdf']) }}?{{ http_build_query(request()->query()) }}" class="btn btn-light"><i class="fa-solid fa-file-pdf text-danger"></i> PDF</a>
            <a href="{{ route('reports.export', ['attendance', 'xlsx']) }}?{{ http_build_query(request()->query()) }}" class="btn btn-primary"><i class="fa-solid fa-file-excel"></i> Export Excel</a>
        </div>
    </div>

    <div class="stat-grid mb-4">
        <x-stat-card label="Present" :value="number_format($summary['present'])" icon="fa-solid fa-user-check" color="#16a34a" />
        <x-stat-card label="Absent" :value="number_format($summary['absent'])" icon="fa-solid fa-user-xmark" color="#dc2626" />
        <x-stat-card label="On Leave" :value="number_format($summary['leave'])" icon="fa-solid fa-umbrella-beach" color="#d97706" />
        <x-stat-card label="Overtime" :value="number_format($summary['overtime'], 1).' hrs'" icon="fa-solid fa-clock" color="#0891b2" :hint="number_format($summary['late']).' late arrivals'" />
    </div>

    <div class="card">
        <div class="card-header">
            <form action="{{ route('reports.attendance') }}" method="GET" class="d-flex flex-wrap gap-2 align-items-end w-100">
                <div><label class="form-label">From</label><input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="form-control form-control-sm"></div>
                <div><label class="form-label">To</label><input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="form-control form-control-sm"></div>
                <select name="department" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">All departments</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected(request('department') == $department->id)>{{ $department->name }}</option>
                    @endforeach
                </select>
                <select name="status" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">All statuses</option>
                    @foreach (['present' => 'Present', 'late' => 'Late', 'half_day' => 'Half day', 'absent' => 'Absent', 'on_leave' => 'On leave', 'holiday' => 'Holiday', 'weekend' => 'Weekend'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Apply</button>
                <a href="{{ route('reports.attendance') }}" class="btn btn-light btn-sm">Reset</a>
            </form>
        </div>
        <div class="table-wrap">
            <table class="table table-app">
                <thead><tr><th>Date</th><th>Employee</th><th>Department</th><th>Check In</th><th>Check Out</th><th>Worked</th><th>Late</th><th>Overtime</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($records as $record)
                        <tr>
                            <td>
                                <span class="cell-title d-block">{{ $record->date->format('d M Y') }}</span>
                                <span class="cell-sub">{{ $record->date->format('l') }}</span>
                            </td>
                            <td>
                                <span class="cell-title d-block">{{ $record->employee?->full_name }}</span>
                                <span class="cell-sub">{{ $record->employee?->employee_code }}</span>
                            </td>
                            <td>{{ $record->employee?->department?->name ?? '—' }}</td>
                            <td>{{ $record->check_in_formatted }}</td>
                            <td>{{ $record->check_out_formatted }}</td>
                            <td>{{ $record->worked_hours }}</td>
                            <td>{{ $record->late_minutes ? $record->late_minutes.'m' : '—' }}</td>
                            <td>{{ $record->overtime_minutes ? round($record->overtime_minutes / 60, 1).'h' : '—' }}</td>
                            <td>
                                @php $color = match ($record->status) { 'present' => 'success', 'late' => 'warning', 'half_day' => 'info', 'absent' => 'danger', 'on_leave' => 'primary', default => 'secondary' }; @endphp
                                <span class="badge badge-soft-{{ $color }}">{{ $record->status_label }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="table-empty"><i class="fa-solid fa-clock"></i>No attendance records match your filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($records->hasPages())
            <div class="px-3 py-2 border-top" style="border-color:var(--hr-border)!important">{{ $records->links() }}</div>
        @endif
    </div>
@endsection
