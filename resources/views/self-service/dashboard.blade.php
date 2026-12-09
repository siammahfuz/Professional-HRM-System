@extends('layouts.app')

@section('title', 'My Workspace')
@section('page_title', 'My Workspace')
@section('breadcrumb', 'Workspace / My Workspace')

@section('content')
    <div class="page-head">
        <div>
            <h2>Hello, {{ str($employee->first_name)->title() }} 👋</h2>
            <p>{{ now()->format('l, d F Y') }} &middot; {{ $employee->designation?->title ?? 'Team member' }} · {{ $employee->department?->name ?? 'Unassigned' }}</p>
        </div>
        <div class="page-actions">
            @if (! $today?->check_in)
                <form action="{{ route('attendance.check-in') }}" method="POST">
                    @csrf
                    <button class="btn btn-primary"><i class="fa-solid fa-fingerprint"></i> Check in</button>
                </form>
            @elseif (! $today?->check_out)
                <form action="{{ route('attendance.check-out') }}" method="POST">
                    @csrf
                    <button class="btn btn-success"><i class="fa-solid fa-right-from-bracket"></i> Check out ({{ $today->check_in_formatted }})</button>
                </form>
            @else
                <span class="btn btn-light disabled"><i class="fa-solid fa-circle-check text-success"></i> Day complete · {{ $today->worked_hours }}</span>
            @endif
            <a href="{{ route('leaves.create') }}" class="btn btn-light"><i class="fa-solid fa-calendar-plus"></i> Request leave</a>
        </div>
    </div>

    <div class="stat-grid mb-4">
        <x-stat-card label="Present This Month" :value="number_format($summary['present'])" icon="fa-solid fa-user-check" color="#16a34a" :hint="$summary['late'].' late arrivals'" />
        <x-stat-card label="Leave Days" :value="number_format($summary['leave'])" icon="fa-solid fa-umbrella-beach" color="#d97706" :hint="$summary['absent'].' absences'" />
        <x-stat-card label="Overtime" :value="number_format($summary['overtime'], 1).' hrs'" icon="fa-solid fa-clock" color="#0891b2" />
        <x-stat-card label="Latest Net Pay" :value="$latestPayroll ? number_format($latestPayroll->net_salary, 2) : '—'" icon="fa-solid fa-money-check-dollar" color="#2563eb" :hint="$latestPayroll?->periodLabel()" />
    </div>

    <div class="row g-3">
        <div class="col-xl-8">
            <div class="card mb-3">
                <div class="card-header"><h5>Today</h5><span class="cell-sub">{{ now()->format('l, d M Y') }}</span></div>
                <div class="card-body">
                    @if ($today)
                        <div class="row g-3">
                            <div class="col-6 col-md-3">
                                <div class="p-3 rounded text-center" style="background:var(--hr-bg)">
                                    <div class="stat-label">Check In</div>
                                    <div style="font-weight:700;font-size:1.05rem">{{ $today->check_in_formatted }}</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="p-3 rounded text-center" style="background:var(--hr-bg)">
                                    <div class="stat-label">Check Out</div>
                                    <div style="font-weight:700;font-size:1.05rem">{{ $today->check_out_formatted }}</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="p-3 rounded text-center" style="background:var(--hr-bg)">
                                    <div class="stat-label">Worked</div>
                                    <div style="font-weight:700;font-size:1.05rem">{{ $today->worked_hours }}</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="p-3 rounded text-center" style="background:var(--hr-bg)">
                                    <div class="stat-label">Status</div>
                                    <div class="mt-1"><span class="badge badge-soft-primary">{{ $today->status_label }}</span></div>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="d-flex flex-wrap align-items-center gap-3">
                            <div class="flex-grow-1">
                                <h6 class="mb-1">You have not checked in yet</h6>
                                <p class="mb-0" style="font-size:.82rem;color:var(--hr-muted)">Start your day by checking in. Attendance is recorded against your profile automatically.</p>
                            </div>
                            <form action="{{ route('attendance.check-in') }}" method="POST">
                                @csrf
                                <button class="btn btn-primary"><i class="fa-solid fa-fingerprint"></i> Check in now</button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-header"><h5>Leave Balances</h5><a href="{{ route('me.leaves') }}" class="btn btn-sm btn-light">View</a></div>
                        <div class="card-body">
                            @forelse ($balances as $row)
                                <div class="{{ ! $loop->last ? 'mb-3' : '' }}">
                                    <div class="d-flex align-items-center justify-content-between mb-1">
                                        <span style="font-size:.8rem">{{ $row['type']->name }}</span>
                                        <span style="font-size:.75rem;color:var(--hr-muted)">{{ rtrim(rtrim(number_format($row['balance']->available, 1), '0'), '.') }} / {{ rtrim(rtrim(number_format($row['balance']->allocated, 1), '0'), '.') }} days</span>
                                    </div>
                                    <div class="progress" style="height:6px">
                                        <div class="progress-bar" style="width:{{ $row['balance']->allocated ? min(100, round(($row['balance']->available / $row['balance']->allocated) * 100)) : 0 }}%;background:{{ $row['type']->color }}"></div>
                                    </div>
                                </div>
                            @empty
                                <div class="table-empty py-3">No leave types configured.</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-header"><h5>My Goals</h5><a href="{{ route('performance.goals.index') }}" class="btn btn-sm btn-light">View</a></div>
                        <div class="card-body">
                            @forelse ($goals as $goal)
                                <div class="{{ ! $loop->last ? 'mb-3' : '' }}">
                                    <div class="d-flex align-items-center justify-content-between mb-1">
                                        <span style="font-size:.8rem">{{ \Illuminate\Support\Str::limit($goal->title, 28) }}</span>
                                        <span class="badge badge-soft-{{ $goal->statusColor() }}">{{ $goal->progress }}%</span>
                                    </div>
                                    <div class="progress" style="height:5px"><div class="progress-bar bg-{{ $goal->statusColor() }}" style="width:{{ $goal->progress }}%"></div></div>
                                </div>
                            @empty
                                <div class="table-empty py-3">No goals assigned to you.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card mb-3">
                <div class="card-header"><h5>Quick Actions</h5></div>
                <div class="card-body d-grid gap-2">
                    <a href="{{ route('me.attendance') }}" class="quick-action"><span class="nav-icon"><i class="fa-solid fa-clock"></i></span> My attendance</a>
                    <a href="{{ route('me.payslips') }}" class="quick-action"><span class="nav-icon"><i class="fa-solid fa-file-invoice-dollar"></i></span> Payslips</a>
                    <a href="{{ route('me.requests') }}" class="quick-action"><span class="nav-icon"><i class="fa-solid fa-headset"></i></span> HR requests</a>
                    <a href="{{ route('profile.edit') }}" class="quick-action"><span class="nav-icon"><i class="fa-solid fa-user-pen"></i></span> Account settings</a>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><h5>Announcements</h5><a href="{{ route('announcements.index') }}" class="btn btn-sm btn-light">All</a></div>
                <div class="card-body">
                    @forelse ($announcements as $announcement)
                        <div class="{{ ! $loop->last ? 'mb-3 pb-3' : '' }}" @if (! $loop->last) style="border-bottom:1px solid var(--hr-border)" @endif>
                            <a href="{{ route('announcements.show', $announcement) }}" class="cell-title text-decoration-none d-block">{{ \Illuminate\Support\Str::limit($announcement->title, 46) }}</a>
                            <span class="cell-sub">{{ $announcement->published_at?->diffForHumans() }}</span>
                        </div>
                    @empty
                        <div class="table-empty py-3">No announcements yet.</div>
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5>Recent Leave</h5><a href="{{ route('me.leaves') }}" class="btn btn-sm btn-light">All</a></div>
                <div class="card-body">
                    @forelse ($leaves as $leave)
                        <div class="d-flex align-items-center justify-content-between {{ ! $loop->last ? 'mb-2 pb-2' : '' }}" @if (! $loop->last) style="border-bottom:1px solid var(--hr-border)" @endif>
                            <div>
                                <div class="cell-title" style="font-size:.8rem">{{ $leave->leaveType?->name }}</div>
                                <div class="cell-sub">{{ $leave->start_date->format('d M') }} – {{ $leave->end_date->format('d M') }}</div>
                            </div>
                            <span class="badge badge-soft-{{ $leave->statusColor() }}">{{ ucwords(str_replace('_', ' ', $leave->status)) }}</span>
                        </div>
                    @empty
                        <div class="table-empty py-3">No leave requests yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
