@extends('layouts.app')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard')
@section('breadcrumb', 'Workspace / Overview')

@section('content')
    @php $u = auth()->user(); @endphp
    <div class="page-head">
        <div>
            <h2>Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening') }}, {{ str($u->name)->before(' ') }}</h2>
            <p>{{ now()->format('l, d F Y') }} &middot; Here is what is happening across {{ $companyName }} today.</p>
        </div>
        <div class="page-actions">
            @if ($u->hasPermission('employees.create'))
                <a href="{{ route('employees.create') }}" class="btn btn-light"><i class="fa-solid fa-user-plus"></i> Add employee</a>
            @endif
            @if ($u->hasPermission('payroll.manage'))
                <a href="{{ route('payroll.create') }}" class="btn btn-primary"><i class="fa-solid fa-money-check-dollar"></i> Run payroll</a>
            @endif
        </div>
    </div>

    <div class="stat-grid mb-4">
        <x-stat-card label="Total Employees" :value="number_format($stats['total_employees'])" icon="fa-solid fa-users" color="#2563eb" :trend="$stats['active_employees'].' active'" :hint="$stats['inactive_employees'].' inactive'" />
        <x-stat-card label="Present Today" :value="number_format($stats['present_today'])" icon="fa-solid fa-user-check" color="#16a34a" :trend="$stats['attendance_rate'].'% attendance'" hint="of active workforce" />
        <x-stat-card label="Pending Leave" :value="number_format($stats['pending_leaves'])" icon="fa-solid fa-calendar-clock" color="#d97706" hint="requests awaiting action" />
        <x-stat-card label="Monthly Payroll" :value="\App\Support\Settings::money($stats['monthly_payroll'])" icon="fa-solid fa-money-check-dollar" color="#0891b2" hint="net payroll this month" />
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header">
                    <div>
                        <h5>Attendance Trend</h5>
                        <div class="card-subtitle">Present vs absent over the last 10 working days</div>
                    </div>
                    <a href="{{ route('attendance.index') }}" class="btn btn-light btn-sm ms-auto">View attendance</a>
                </div>
                <div class="card-body">
                    <div class="chart-box">
                        <canvas data-chart="{{ json_encode([
                            'type' => 'line',
                            'data' => [
                                'labels' => $trendLabels,
                                'datasets' => [
                                    ['label' => 'Present', 'data' => $presentSeries, 'borderColor' => '#2563eb', 'backgroundColor' => 'rgba(37,99,235,.12)', 'fill' => true, 'tension' => .4, 'borderWidth' => 2.5, 'pointRadius' => 3],
                                    ['label' => 'Absent', 'data' => $absentSeries, 'borderColor' => '#ef4444', 'backgroundColor' => 'rgba(239,68,68,.08)', 'fill' => true, 'tension' => .4, 'borderWidth' => 2, 'pointRadius' => 2],
                                ],
                            ],
                            'options' => ['plugins' => ['legend' => ['display' => true, 'position' => 'top', 'align' => 'end', 'labels' => ['boxWidth' => 10, 'usePointStyle' => true, 'font' => ['size' => 11]]]]],
                        ]) }}"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header">
                    <div>
                        <h5>Workforce by Department</h5>
                        <div class="card-subtitle">Active employees</div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="chart-box">
                        <canvas data-chart="{{ json_encode([
                            'type' => 'doughnut',
                            'data' => [
                                'labels' => $departmentData->pluck('name'),
                                'datasets' => [['data' => $departmentData->pluck('employees_count'), 'backgroundColor' => ['#2563eb', '#06b6d4', '#16a34a', '#f59e0b', '#8b5cf6', '#ef4444', '#0ea5e9'], 'borderWidth' => 0, 'hoverOffset' => 6]],
                            ],
                        ]) }}"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header">
                    <div>
                        <h5>Payroll Trend</h5>
                        <div class="card-subtitle">Net payroll cost over the last 6 months</div>
                    </div>
                    @if ($u->hasPermission('payroll.view'))
                        <a href="{{ route('payroll.index') }}" class="btn btn-light btn-sm ms-auto">Payroll</a>
                    @endif
                </div>
                <div class="card-body">
                    <div class="chart-box">
                        <canvas data-chart="{{ json_encode([
                            'type' => 'bar',
                            'data' => [
                                'labels' => $payrollLabels,
                                'datasets' => [['label' => 'Net payroll', 'data' => $payrollSeries, 'backgroundColor' => 'rgba(37,99,235,.7)', 'hoverBackgroundColor' => '#1d4ed8', 'borderRadius' => 6, 'maxBarThickness' => 38]],
                            ],
                        ]) }}"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header">
                    <div>
                        <h5>Leave Distribution</h5>
                        <div class="card-subtitle">Approved leave by type, {{ now()->year }}</div>
                    </div>
                </div>
                <div class="card-body">
                    @if ($leaveData->count())
                        <div class="chart-box">
                            <canvas data-chart="{{ json_encode([
                                'type' => 'doughnut',
                                'data' => [
                                    'labels' => $leaveData->pluck('name'),
                                    'datasets' => [['data' => $leaveData->pluck('applications_count'), 'backgroundColor' => $leaveData->pluck('color'), 'borderWidth' => 0, 'hoverOffset' => 6]],
                                ],
                            ]) }}"></canvas>
                        </div>
                    @else
                        <div class="text-center py-5" style="color:var(--hr-muted)">No approved leave recorded yet.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header">
                    <div>
                        <h5>Pending Leave Approvals</h5>
                        <div class="card-subtitle">Requests waiting for manager or HR action</div>
                    </div>
                    <a href="{{ route('leaves.index', ['status' => 'pending']) }}" class="btn btn-light btn-sm ms-auto">View all</a>
                </div>
                <div class="table-wrap">
                    <table class="table table-app">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Type</th>
                                <th>Dates</th>
                                <th>Days</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($pendingLeaveList as $leave)
                                <tr>
                                    <td>
                                        <a href="{{ route('leaves.show', $leave) }}" class="d-flex align-items-center gap-2 text-decoration-none">
                                            <img src="{{ $leave->employee->photoUrl() }}" class="avatar avatar-sm" alt="">
                                            <span>
                                                <span class="cell-title d-block">{{ $leave->employee->full_name }}</span>
                                                <span class="cell-sub">{{ $leave->employee->employee_code }}</span>
                                            </span>
                                        </a>
                                    </td>
                                    <td><span class="badge" style="background:{{ $leave->leaveType->color }}1a;color:{{ $leave->leaveType->color }}">{{ $leave->leaveType->name }}</span></td>
                                    <td>{{ $leave->start_date->format('d M') }} – {{ $leave->end_date->format('d M Y') }}</td>
                                    <td>{{ rtrim(rtrim(number_format($leave->total_days, 1), '0'), '.') }}</td>
                                    <td>
                                        <span class="badge badge-soft-{{ $leave->statusColor() }}">{{ $leave->status_label }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="table-empty"><i class="fa-regular fa-calendar-check"></i>No pending leave requests. Everything is up to date.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card mb-3">
                <div class="card-header">
                    <h5>Upcoming Interviews</h5>
                    <a href="{{ route('recruitment.interviews.index') }}" class="btn btn-light btn-sm ms-auto">All</a>
                </div>
                <div class="card-body py-2">
                    @forelse ($upcomingInterviews as $interview)
                        <div class="d-flex gap-3 py-2 {{ ! $loop->last ? 'border-bottom' : '' }}" style="border-color:var(--hr-border)!important">
                            <div class="text-center flex-shrink-0" style="width:46px">
                                <div class="fw-bold" style="font-size:1.05rem;color:var(--hr-brand)">{{ $interview->scheduled_at->format('d') }}</div>
                                <div style="font-size:.65rem;text-transform:uppercase;color:var(--hr-muted)">{{ $interview->scheduled_at->format('M') }}</div>
                            </div>
                            <div class="min-w-0">
                                <div class="cell-title">{{ $interview->application?->candidate?->full_name }}</div>
                                <div class="cell-sub text-truncate">{{ $interview->round }} &middot; {{ $interview->scheduled_at->format('h:i A') }}</div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-4" style="color:var(--hr-muted);font-size:.8rem">No interviews scheduled.</div>
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h5>Latest Announcements</h5>
                    <a href="{{ route('announcements.index') }}" class="btn btn-light btn-sm ms-auto">All</a>
                </div>
                <div class="card-body py-2">
                    @forelse ($announcements as $announcement)
                        <a href="{{ route('announcements.show', $announcement) }}" class="d-flex gap-2 py-2 text-decoration-none {{ ! $loop->last ? 'border-bottom' : '' }}" style="border-color:var(--hr-border)!important">
                            <span class="notification-icon"><i class="fa-solid fa-bullhorn"></i></span>
                            <span class="min-w-0">
                                <span class="cell-title d-block text-truncate">{{ $announcement->title }}</span>
                                <span class="cell-sub">{{ $announcement->published_at?->diffForHumans() }}</span>
                            </span>
                        </a>
                    @empty
                        <div class="text-center py-4" style="color:var(--hr-muted);font-size:.8rem">No announcements yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header">
                    <h5>Recent Joiners</h5>
                    <a href="{{ route('employees.index') }}" class="btn btn-light btn-sm ms-auto">Employee directory</a>
                </div>
                <div class="table-wrap">
                    <table class="table table-app">
                        <thead>
                            <tr><th>Employee</th><th>Department</th><th>Designation</th><th>Joined</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($recentEmployees as $employee)
                                <tr>
                                    <td>
                                        <a href="{{ route('employees.show', $employee) }}" class="d-flex align-items-center gap-2 text-decoration-none">
                                            <img src="{{ $employee->photoUrl() }}" class="avatar avatar-sm" alt="">
                                            <span>
                                                <span class="cell-title d-block">{{ $employee->full_name }}</span>
                                                <span class="cell-sub">{{ $employee->employee_code }}</span>
                                            </span>
                                        </a>
                                    </td>
                                    <td>{{ $employee->department?->name ?? '—' }}</td>
                                    <td>{{ $employee->designation?->title ?? '—' }}</td>
                                    <td>{{ $employee->joining_date?->format('d M Y') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="table-empty">No employees found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header">
                    <div>
                        <h5>Hiring Momentum</h5>
                        <div class="card-subtitle">New joiners over the last 6 months</div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="chart-box">
                        <canvas data-chart="{{ json_encode([
                            'type' => 'bar',
                            'data' => [
                                'labels' => $joiningLabels,
                                'datasets' => [['label' => 'New joiners', 'data' => $joiningSeries, 'backgroundColor' => 'rgba(6,182,212,.7)', 'hoverBackgroundColor' => '#0891b2', 'borderRadius' => 6, 'maxBarThickness' => 34]],
                            ],
                        ]) }}"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
