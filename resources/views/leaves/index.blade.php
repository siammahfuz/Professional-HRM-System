@extends('layouts.app')

@section('title', 'Leave Requests')
@section('page_title', 'Leave Requests')
@section('breadcrumb', 'Time & Leave / Requests')

@section('content')
    @php $u = auth()->user(); @endphp

    <div class="page-head">
        <div>
            <h2>Leave Management</h2>
            <p>Review requests, monitor balances and keep teams covered with a shared leave calendar.</p>
        </div>
        <div class="page-actions">
            @if ($u->hasPermission('leave.apply'))
                <a href="{{ route('leaves.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Apply for leave</a>
            @endif
            <a href="{{ route('leaves.calendar') }}" class="btn btn-light"><i class="fa-solid fa-calendar-days"></i> Calendar</a>
        </div>
    </div>

    <div class="stat-grid mb-4">
        <x-stat-card label="Pending" :value="number_format($stats['pending'])" icon="fa-solid fa-hourglass-half" color="#d97706" hint="awaiting approval" />
        <x-stat-card label="Approved" :value="number_format($stats['approved'])" icon="fa-solid fa-circle-check" color="#16a34a" />
        <x-stat-card label="Rejected" :value="number_format($stats['rejected'])" icon="fa-solid fa-circle-xmark" color="#dc2626" />
        <x-stat-card label="Days Taken" :value="number_format($stats['days_taken'], 1)" icon="fa-solid fa-umbrella-beach" color="#0891b2" hint="{{ now()->year }} approved days" />
    </div>

    <div class="card">
        <div class="card-header">
            <form action="{{ route('leaves.index') }}" method="GET" class="d-flex flex-wrap gap-2 align-items-end w-100">
                <div>
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All statuses</option>
                        @foreach (['pending' => 'Pending', 'manager_approved' => 'Manager approved', 'approved' => 'Approved', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Type</label>
                    <select name="type" class="form-select form-select-sm">
                        <option value="">All types</option>
                        @foreach ($types as $type)
                            <option value="{{ $type->id }}" @selected(request('type') == $type->id)>{{ $type->name }}</option>
                        @endforeach
                    </select>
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
                    <label class="form-label">From</label>
                    <input type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm">
                </div>
                <div>
                    <label class="form-label">To</label>
                    <input type="date" name="to" value="{{ request('to') }}" class="form-control form-control-sm">
                </div>
                <button class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Apply</button>
                <a href="{{ route('leaves.index') }}" class="btn btn-light btn-sm">Reset</a>
            </form>
        </div>
        <div class="table-wrap">
            <table class="table table-app">
                <thead>
                    <tr><th>Application</th><th>Employee</th><th>Type</th><th>Dates</th><th>Days</th><th>Approver</th><th>Status</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                    @forelse ($leaves as $leave)
                        <tr>
                            <td><a href="{{ route('leaves.show', $leave) }}" class="cell-title text-decoration-none">{{ $leave->application_no }}</a></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ $leave->employee?->photoUrl() }}" class="avatar avatar-sm" alt="">
                                    <span>
                                        <span class="cell-title d-block">{{ $leave->employee?->full_name }}</span>
                                        <span class="cell-sub">{{ $leave->employee?->department?->name }}</span>
                                    </span>
                                </div>
                            </td>
                            <td><span class="badge" style="background:{{ $leave->leaveType?->color }}1a;color:{{ $leave->leaveType?->color }}">{{ $leave->leaveType?->name }}</span></td>
                            <td>{{ $leave->start_date->format('d M') }} – {{ $leave->end_date->format('d M Y') }}</td>
                            <td>{{ rtrim(rtrim(number_format($leave->total_days, 1), '0'), '.') }}</td>
                            <td>{{ $leave->currentApprover?->name ?? '—' }}</td>
                            <td><span class="badge badge-soft-{{ $leave->statusColor() }}">{{ $leave->status_label }}</span></td>
                            <td class="text-end">
                                <div class="d-flex gap-1 justify-content-end">
                                    @if ($u->hasPermission('leave.approve') && $leave->status === 'pending' && $leave->current_approver_id === $u->id)
                                        <form action="{{ route('leaves.manager-approve', $leave) }}" method="POST">
                                            @csrf
                                            <button class="btn btn-sm btn-success" title="Approve"><i class="fa-solid fa-check"></i></button>
                                        </form>
                                    @endif
                                    @if ($u->hasPermission('leave.approve') && $leave->status === 'manager_approved' && $u->isHr())
                                        <form action="{{ route('leaves.hr-approve', $leave) }}" method="POST">
                                            @csrf
                                            <button class="btn btn-sm btn-success" title="Approve as HR"><i class="fa-solid fa-check-double"></i></button>
                                        </form>
                                    @endif
                                    <a href="{{ route('leaves.show', $leave) }}" class="btn btn-icon btn-sm" title="View"><i class="fa-regular fa-eye"></i></a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="table-empty"><i class="fa-regular fa-calendar-check"></i>No leave requests match your filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($leaves->hasPages())
            <div class="px-3 py-2 border-top" style="border-color:var(--hr-border)!important">{{ $leaves->links() }}</div>
        @endif
    </div>
@endsection
