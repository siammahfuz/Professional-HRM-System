@extends('layouts.app')

@section('title', 'Reports & Analytics')
@section('page_title', 'Reports & Analytics')
@section('breadcrumb', 'Insights / Overview')

@section('content')
    <div class="page-head">
        <div>
            <h2>People Analytics</h2>
            <p>A live view of headcount, attendance, payroll, leave, hiring and performance across the organization.</p>
        </div>
        <div class="page-actions">
            <div class="dropdown">
                <button class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown"><i class="fa-solid fa-file-export"></i> Export centre</button>
                <ul class="dropdown-menu dropdown-menu-end">
                    @foreach (['employees' => 'Employee Report', 'attendance' => 'Attendance Report', 'leave' => 'Leave Report', 'payroll' => 'Payroll Report'] as $type => $label)
                        <li><h6 class="dropdown-header">{{ $label }}</h6></li>
                        <li><a class="dropdown-item" href="{{ route('reports.export', [$type, 'pdf']) }}"><i class="fa-solid fa-file-pdf me-2 text-danger"></i> PDF</a></li>
                        <li><a class="dropdown-item" href="{{ route('reports.export', [$type, 'xlsx']) }}"><i class="fa-solid fa-file-excel me-2 text-success"></i> Excel</a></li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>

    <div class="stat-grid mb-4">
        <x-stat-card label="Headcount" :value="number_format($headcount['total'])" icon="fa-solid fa-users" color="#2563eb" :hint="$headcount['active'].' active · '.$headcount['probation'].' on probation'" />
        <x-stat-card label="Annual Payroll (MTD)" :value="number_format($payrollTrend->last()['net'] ?? 0, 0)" icon="fa-solid fa-money-check-dollar" color="#16a34a" hint="net pay this month" />
        <x-stat-card label="Open Vacancies" :value="number_format($recruitment['open_jobs'])" icon="fa-solid fa-briefcase" color="#d97706" :hint="$recruitment['applications'].' applications in pipeline'" />
        <x-stat-card label="Avg. Performance" :value="number_format($performance['average'], 2).' / 5'" icon="fa-solid fa-star" color="#eab308" :hint="$performance['completed'].' of '.$performance['reviews'].' reviews completed'" />
    </div>

    <div class="row g-3 mb-3">
        <div class="col-xl-8">
            <div class="card h-100">
                <div class="card-header">
                    <h5>Payroll Trend</h5>
                    <span class="cell-sub">Net salary paid over the last 6 months</span>
                </div>
                <div class="card-body">
                    <div class="chart-box" style="height:280px">
                        <canvas data-chart="{{ json_encode([
                            'type' => 'line',
                            'data' => [
                                'labels' => $payrollTrend->pluck('label')->all(),
                                'datasets' => [[
                                    'label' => 'Net payroll',
                                    'data' => $payrollTrend->pluck('net')->all(),
                                    'borderColor' => '#2563eb',
                                    'backgroundColor' => 'rgba(37,99,235,.12)',
                                    'fill' => true,
                                    'tension' => 0.35,
                                    'pointRadius' => 4,
                                    'pointBackgroundColor' => '#2563eb',
                                ]],
                            ],
                        ]) }}"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card h-100">
                <div class="card-header"><h5>Workforce Status</h5></div>
                <div class="card-body">
                    <div class="chart-box" style="height:280px">
                        <canvas data-chart="{{ json_encode([
                            'type' => 'doughnut',
                            'data' => [
                                'labels' => ['Active', 'Probation', 'Exited'],
                                'datasets' => [[
                                    'data' => [$headcount['active'], $headcount['probation'], $headcount['exited']],
                                    'backgroundColor' => ['#16a34a', '#d97706', '#94a3b8'],
                                    'borderWidth' => 0,
                                ]],
                            ],
                        ]) }}"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-xl-8">
            <div class="card h-100">
                <div class="card-header">
                    <h5>Attendance — Last 7 Days</h5>
                    <a href="{{ route('reports.attendance') }}" class="btn btn-sm btn-light">Full report</a>
                </div>
                <div class="card-body">
                    <div class="chart-box" style="height:260px">
                        <canvas data-chart="{{ json_encode([
                            'type' => 'bar',
                            'data' => [
                                'labels' => $attendanceTrend->pluck('label')->all(),
                                'datasets' => [
                                    ['label' => 'Present', 'data' => $attendanceTrend->pluck('present')->all(), 'backgroundColor' => '#2563eb', 'borderRadius' => 5],
                                    ['label' => 'Absent', 'data' => $attendanceTrend->pluck('absent')->all(), 'backgroundColor' => '#f87171', 'borderRadius' => 5],
                                ],
                            ],
                            'options' => ['plugins' => ['legend' => ['display' => true, 'position' => 'top', 'labels' => ['boxWidth' => 10, 'usePointStyle' => true]]]],
                        ]) }}"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card h-100">
                <div class="card-header"><h5>Hiring Pipeline</h5></div>
                <div class="card-body">
                    <div class="chart-box" style="height:140px">
                        <canvas data-chart="{{ json_encode([
                            'type' => 'doughnut',
                            'data' => [
                                'labels' => collect(\App\Models\JobApplication::STATUSES)->map(fn ($s) => ucfirst($s))->all(),
                                'datasets' => [[
                                    'data' => collect(\App\Models\JobApplication::STATUSES)->map(fn ($s) => (int) ($pipeline[$s] ?? 0))->all(),
                                    'backgroundColor' => ['#94a3b8', '#0891b2', '#d97706', '#2563eb', '#dc2626', '#16a34a'],
                                    'borderWidth' => 0,
                                ]],
                            ],
                        ]) }}"></canvas>
                    </div>
                    <div class="detail-list mt-3">
                        <div class="detail-item"><i class="fa-solid fa-briefcase"></i><div><div class="label">Open roles</div><div class="value">{{ $recruitment['open_jobs'] }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-comments"></i><div><div class="label">Interviews scheduled</div><div class="value">{{ $recruitment['interviews'] }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-user-check"></i><div><div class="label">Hired</div><div class="value">{{ $recruitment['hired'] }}</div></div></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-7">
            <div class="card h-100">
                <div class="card-header">
                    <h5>Headcount by Department</h5>
                    <a href="{{ route('reports.employees') }}" class="btn btn-sm btn-light">Employee report</a>
                </div>
                <div class="table-wrap">
                    <table class="table table-app">
                        <thead><tr><th>Department</th><th>Active staff</th><th style="width:40%">Share</th></tr></thead>
                        <tbody>
                            @php $maxDept = max($departments->max('employees_count'), 1); @endphp
                            @forelse ($departments as $department)
                                <tr>
                                    <td>
                                        <span class="cell-title d-block">{{ $department->name }}</span>
                                        <span class="cell-sub">{{ $department->code }}</span>
                                    </td>
                                    <td><span class="badge badge-soft-primary">{{ $department->employees_count }}</span></td>
                                    <td>
                                        <div class="progress" style="height:7px"><div class="progress-bar" style="width:{{ round(($department->employees_count / $maxDept) * 100) }}%"></div></div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="table-empty">No departments yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card mb-3">
                <div class="card-header">
                    <h5>Leave by Type ({{ now()->year }})</h5>
                    <a href="{{ route('reports.leave') }}" class="btn btn-sm btn-light">Leave report</a>
                </div>
                <div class="card-body">
                    @forelse ($leaveByType as $type)
                        <div class="d-flex align-items-center gap-2 {{ ! $loop->last ? 'mb-3' : '' }}">
                            <span class="dot" style="background:{{ $type->color }};width:9px;height:9px;border-radius:50%;flex-shrink:0"></span>
                            <span class="flex-grow-1" style="font-size:.82rem">{{ $type->name }}</span>
                            <span class="badge badge-soft-secondary">{{ $type->applications_count }} approved</span>
                        </div>
                    @empty
                        <div class="table-empty py-3">No leave types configured.</div>
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h5>Top Performers</h5>
                    <a href="{{ route('reports.performance') }}" class="btn btn-sm btn-light">Performance report</a>
                </div>
                <div class="card-body">
                    @forelse ($performance['top'] as $review)
                        <div class="d-flex align-items-center gap-2 {{ ! $loop->last ? 'mb-3 pb-3' : '' }}" @if (! $loop->last) style="border-bottom:1px solid var(--hr-border)" @endif>
                            <img src="{{ $review->employee?->photoUrl() }}" class="avatar avatar-sm" alt="">
                            <div class="flex-grow-1">
                                <div class="cell-title">{{ $review->employee?->full_name }}</div>
                                <div class="cell-sub">{{ $review->employee?->department?->name }}</div>
                            </div>
                            <span class="badge badge-soft-warning"><i class="fa-solid fa-star me-1"></i>{{ number_format($review->overall_rating, 1) }}</span>
                        </div>
                    @empty
                        <div class="table-empty py-3">No rated reviews yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
