@extends('layouts.app')

@section('title', 'Leave Balances')
@section('page_title', 'Leave Balances')
@section('breadcrumb', 'Time & Leave / Balances')

@section('content')
    <div class="page-head">
        <div>
            <h2>Leave Entitlements</h2>
            <p>Adjust allocated and used days for each employee. Balances refresh automatically after approvals.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('leaves.types.index') }}" class="btn btn-light"><i class="fa-solid fa-tags"></i> Leave types</a>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <form action="{{ route('leaves.balances') }}" method="GET" class="d-flex flex-wrap gap-2 align-items-end">
                <div>
                    <label class="form-label">Year</label>
                    <select name="year" class="form-select form-select-sm" onchange="this.form.submit()">
                        @foreach ($years as $option)
                            <option value="{{ $option }}" @selected($year == $option)>{{ $option }}</option>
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
                    <label class="form-label">Leave type</label>
                    <select name="type" class="form-select form-select-sm">
                        <option value="">All types</option>
                        @foreach ($types as $type)
                            <option value="{{ $type->id }}" @selected(request('type') == $type->id)>{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Apply</button>
                <a href="{{ route('leaves.balances', ['year' => $year]) }}" class="btn btn-light btn-sm">Reset</a>
            </form>
        </div>
        <div class="table-wrap">
            <table class="table table-app">
                <thead><tr><th>Employee</th><th>Leave Type</th><th>Allocated</th><th>Used</th><th>Pending</th><th>Available</th><th class="text-end">Adjust</th></tr></thead>
                <tbody>
                    @forelse ($balances as $balance)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ $balance->employee?->photoUrl() }}" class="avatar avatar-sm" alt="">
                                    <span>
                                        <span class="cell-title d-block">{{ $balance->employee?->full_name }}</span>
                                        <span class="cell-sub">{{ $balance->employee?->department?->name }}</span>
                                    </span>
                                </div>
                            </td>
                            <td><span class="badge" style="background:{{ $balance->leaveType?->color }}1a;color:{{ $balance->leaveType?->color }}">{{ $balance->leaveType?->name }}</span></td>
                            <td>{{ rtrim(rtrim(number_format($balance->allocated, 1), '0'), '.') }}</td>
                            <td>{{ rtrim(rtrim(number_format($balance->used, 1), '0'), '.') }}</td>
                            <td>{{ rtrim(rtrim(number_format($balance->pending, 1), '0'), '.') }}</td>
                            <td><strong class="text-success">{{ rtrim(rtrim(number_format($balance->available, 1), '0'), '.') }}</strong></td>
                            <td class="text-end">
                                <button class="btn btn-icon btn-sm" data-bs-toggle="modal" data-bs-target="#balance{{ $balance->id }}" title="Adjust balance"><i class="fa-solid fa-sliders"></i></button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="table-empty"><i class="fa-solid fa-scale-balanced"></i>No leave balances recorded for {{ $year }}. Balances are created when leave is first requested.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('modals')
    @foreach ($balances as $balance)
        <div class="modal fade" id="balance{{ $balance->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form action="{{ route('leaves.balances.update', $balance) }}" method="POST" class="modal-content">
                    @csrf @method('PUT')
                    <div class="modal-header"><h5 class="modal-title">Adjust Balance</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <p class="mb-3" style="font-size:.82rem;color:var(--hr-muted)">
                            <strong>{{ $balance->employee?->full_name }}</strong> &middot; {{ $balance->leaveType?->name }} &middot; {{ $balance->year }}
                        </p>
                        <div class="mb-3">
                            <label class="form-label required">Allocated days</label>
                            <input type="number" name="allocated" value="{{ $balance->allocated }}" min="0" max="365" step="0.5" class="form-control" required>
                        </div>
                        <div class="mb-0">
                            <label class="form-label">Used days</label>
                            <input type="number" name="used" value="{{ $balance->used }}" min="0" max="365" step="0.5" class="form-control">
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save balance</button></div>
                </form>
            </div>
        </div>
    @endforeach
@endpush
