@extends('layouts.app')

@section('title', 'Employee Report')
@section('page_title', 'Employee Report')
@section('breadcrumb', 'Insights / Reports / Employees')

@section('content')
    <div class="page-head">
        <div>
            <h2>Employee Report</h2>
            <p>Workforce composition, employment status and salary cost with full export options.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('reports.index') }}" class="btn btn-light"><i class="fa-solid fa-arrow-left"></i> Analytics</a>
            <a href="{{ route('reports.export', ['employees', 'pdf']) }}?{{ http_build_query(request()->query()) }}" class="btn btn-light"><i class="fa-solid fa-file-pdf text-danger"></i> PDF</a>
            <a href="{{ route('reports.export', ['employees', 'xlsx']) }}?{{ http_build_query(request()->query()) }}" class="btn btn-primary"><i class="fa-solid fa-file-excel"></i> Export Excel</a>
        </div>
    </div>

    <div class="stat-grid mb-4">
        <x-stat-card label="Employees (filtered)" :value="number_format($stats['total'])" icon="fa-solid fa-users" color="#2563eb" />
        <x-stat-card label="Active" :value="number_format($stats['active'])" icon="fa-solid fa-user-check" color="#16a34a" />
        <x-stat-card label="Monthly Salary Cost" :value="number_format($stats['payroll_cost'], 2)" icon="fa-solid fa-money-check-dollar" color="#0891b2" hint="gross salary structures" />
        <x-stat-card label="Departments" :value="number_format($departments->count())" icon="fa-solid fa-sitemap" color="#d97706" />
    </div>

    <div class="card">
        <div class="card-header">
            <form action="{{ route('reports.employees') }}" method="GET" class="d-flex flex-wrap gap-2 align-items-end w-100">
                <select name="department" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">All departments</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected(request('department') == $department->id)>{{ $department->name }}</option>
                    @endforeach
                </select>
                <select name="status" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">All statuses</option>
                    @foreach (['active' => 'Active', 'probation' => 'Probation', 'on_leave' => 'On leave', 'resigned' => 'Resigned', 'terminated' => 'Terminated'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="employment_type" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">All types</option>
                    @foreach (['full_time' => 'Full time', 'part_time' => 'Part time', 'contract' => 'Contract', 'intern' => 'Intern'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('employment_type') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Apply</button>
                <a href="{{ route('reports.employees') }}" class="btn btn-light btn-sm">Reset</a>
            </form>
        </div>
        <div class="table-wrap">
            <table class="table table-app">
                <thead><tr><th>Employee</th><th>Department</th><th>Designation</th><th>Type</th><th>Joined</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($employees as $employee)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ $employee->photoUrl() }}" class="avatar avatar-sm" alt="">
                                    <span>
                                        <span class="cell-title d-block">{{ $employee->full_name }}</span>
                                        <span class="cell-sub">{{ $employee->employee_code }} · {{ $employee->email }}</span>
                                    </span>
                                </div>
                            </td>
                            <td>{{ $employee->department?->name ?? '—' }}</td>
                            <td>{{ $employee->designation?->title ?? '—' }}</td>
                            <td><span class="badge badge-soft-secondary">{{ ucwords(str_replace('_', ' ', $employee->employment_type)) }}</span></td>
                            <td>{{ $employee->joining_date?->format('d M Y') ?? '—' }}</td>
                            <td><span class="badge badge-soft-{{ $employee->status === 'active' ? 'success' : ($employee->status === 'probation' ? 'warning' : 'secondary') }}">{{ ucwords(str_replace('_', ' ', $employee->status)) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="table-empty"><i class="fa-solid fa-users"></i>No employees match your filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($employees->hasPages())
            <div class="px-3 py-2 border-top" style="border-color:var(--hr-border)!important">{{ $employees->links() }}</div>
        @endif
    </div>
@endsection
