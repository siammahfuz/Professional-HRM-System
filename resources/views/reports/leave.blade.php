@extends('layouts.app')

@section('title', 'Leave Report')
@section('page_title', 'Leave Report')
@section('breadcrumb', 'Insights / Reports / Leave')

@section('content')
    <div class="page-head">
        <div>
            <h2>Leave Report — {{ $year }}</h2>
            <p>Leave demand, approval ratios and days taken across the organization.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('reports.index') }}" class="btn btn-light"><i class="fa-solid fa-arrow-left"></i> Analytics</a>
            <a href="{{ route('reports.export', ['leave', 'pdf']) }}?{{ http_build_query(request()->query()) }}" class="btn btn-light"><i class="fa-solid fa-file-pdf text-danger"></i> PDF</a>
            <a href="{{ route('reports.export', ['leave', 'xlsx']) }}?{{ http_build_query(request()->query()) }}" class="btn btn-primary"><i class="fa-solid fa-file-excel"></i> Export Excel</a>
        </div>
    </div>

    <div class="stat-grid mb-4">
        <x-stat-card label="Requests" :value="number_format($stats['requests'])" icon="fa-solid fa-calendar-check" color="#2563eb" />
        <x-stat-card label="Approved" :value="number_format($stats['approved'])" icon="fa-solid fa-circle-check" color="#16a34a" />
        <x-stat-card label="Rejected" :value="number_format($stats['rejected'])" icon="fa-solid fa-circle-xmark" color="#dc2626" />
        <x-stat-card label="Days Taken" :value="number_format($stats['days'], 1)" icon="fa-solid fa-umbrella-beach" color="#d97706" hint="approved leave days" />
    </div>

    <div class="card">
        <div class="card-header">
            <form action="{{ route('reports.leave') }}" method="GET" class="d-flex flex-wrap gap-2 align-items-end w-100">
                <select name="year" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    @foreach ($years as $y)
                        <option value="{{ $y }}" @selected($year == $y)>{{ $y }}</option>
                    @endforeach
                </select>
                <select name="type" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">All leave types</option>
                    @foreach ($types as $type)
                        <option value="{{ $type->id }}" @selected(request('type') == $type->id)>{{ $type->name }}</option>
                    @endforeach
                </select>
                <select name="status" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">All statuses</option>
                    @foreach (['pending' => 'Pending', 'manager_approved' => 'Manager approved', 'approved' => 'Approved', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="department" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">All departments</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected(request('department') == $department->id)>{{ $department->name }}</option>
                    @endforeach
                </select>
                <button class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Apply</button>
                <a href="{{ route('reports.leave') }}" class="btn btn-light btn-sm">Reset</a>
            </form>
        </div>
        <div class="table-wrap">
            <table class="table table-app">
                <thead><tr><th>Application</th><th>Employee</th><th>Type</th><th>Dates</th><th>Days</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($leaves as $leave)
                        <tr>
                            <td><a href="{{ route('leaves.show', $leave) }}" class="cell-title text-decoration-none">{{ $leave->application_no }}</a></td>
                            <td>
                                <span class="cell-title d-block">{{ $leave->employee?->full_name }}</span>
                                <span class="cell-sub">{{ $leave->employee?->department?->name }}</span>
                            </td>
                            <td><span class="badge" style="background:{{ $leave->leaveType?->color }}1a;color:{{ $leave->leaveType?->color }}">{{ $leave->leaveType?->name }}</span></td>
                            <td>{{ $leave->start_date->format('d M') }} – {{ $leave->end_date->format('d M Y') }}</td>
                            <td>{{ rtrim(rtrim(number_format($leave->total_days, 1), '0'), '.') }}</td>
                            <td><span class="badge badge-soft-{{ $leave->statusColor() }}">{{ ucwords(str_replace('_', ' ', $leave->status)) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="table-empty"><i class="fa-solid fa-calendar-check"></i>No leave records match your filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($leaves->hasPages())
            <div class="px-3 py-2 border-top" style="border-color:var(--hr-border)!important">{{ $leaves->links() }}</div>
        @endif
    </div>
@endsection
