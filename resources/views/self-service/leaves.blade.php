@extends('layouts.app')

@section('title', 'My Leave')
@section('page_title', 'My Leave')
@section('breadcrumb', 'Workspace / My Leave')

@section('content')
    <div class="page-head">
        <div>
            <h2>Leave &amp; Time Off</h2>
            <p>Your leave balances, history and requests in one place.</p>
        </div>
        <div class="page-actions">
            @if (auth()->user()->hasPermission('leave.apply'))
                <a href="{{ route('leaves.create') }}" class="btn btn-primary"><i class="fa-solid fa-calendar-plus"></i> Request leave</a>
            @endif
        </div>
    </div>

    <div class="row g-3 mb-4">
        @forelse ($balances as $row)
            <div class="col-6 col-md-4 col-xl-3">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span style="width:10px;height:10px;border-radius:50%;background:{{ $row['type']->color }};display:inline-block"></span>
                            <span class="stat-label mb-0">{{ $row['type']->name }}</span>
                        </div>
                        <div class="stat-value" style="font-size:1.5rem">{{ rtrim(rtrim(number_format($row['balance']->available, 1), '0'), '.') }}</div>
                        <div class="cell-sub">of {{ rtrim(rtrim(number_format($row['balance']->allocated, 1), '0'), '.') }} days remaining</div>
                        <div class="progress mt-2" style="height:6px">
                            <div class="progress-bar" style="width:{{ $row['balance']->allocated ? min(100, round(($row['balance']->used / $row['balance']->allocated) * 100)) : 0 }}%;background:{{ $row['type']->color }}"></div>
                        </div>
                        <div class="cell-sub mt-1">{{ rtrim(rtrim(number_format($row['balance']->used, 1), '0'), '.') }} used · {{ rtrim(rtrim(number_format($row['balance']->pending, 1), '0'), '.') }} pending</div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12"><div class="card"><div class="table-empty"><i class="fa-solid fa-umbrella-beach"></i>No leave types configured yet.</div></div></div>
        @endforelse
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Leave History</h5>
        </div>
        <div class="table-wrap">
            <table class="table table-app">
                <thead><tr><th>Application</th><th>Type</th><th>Dates</th><th>Days</th><th>Applied</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse ($leaves as $leave)
                        <tr>
                            <td><span class="cell-title">{{ $leave->application_no }}</span></td>
                            <td><span class="badge" style="background:{{ $leave->leaveType?->color }}1a;color:{{ $leave->leaveType?->color }}">{{ $leave->leaveType?->name }}</span></td>
                            <td>{{ $leave->start_date->format('d M') }} – {{ $leave->end_date->format('d M Y') }}</td>
                            <td>{{ rtrim(rtrim(number_format($leave->total_days, 1), '0'), '.') }}</td>
                            <td>{{ $leave->created_at?->format('d M Y') }}</td>
                            <td><span class="badge badge-soft-{{ $leave->statusColor() }}">{{ ucwords(str_replace('_', ' ', $leave->status)) }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('leaves.show', $leave) }}" class="btn btn-icon btn-sm" title="View"><i class="fa-regular fa-eye"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="table-empty"><i class="fa-solid fa-calendar-check"></i>You have not applied for leave yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($leaves->hasPages())
            <div class="px-3 py-2 border-top" style="border-color:var(--hr-border)!important">{{ $leaves->links() }}</div>
        @endif
    </div>
@endsection
