@extends('layouts.app')

@section('title', 'HR Requests')
@section('page_title', 'HR Requests')
@section('breadcrumb', 'Workplace / HR Requests')

@section('content')
    @php $u = auth()->user(); @endphp

    <div class="page-head">
        <div>
            <h2>Employee HR Requests</h2>
            <p>Track and respond to employee queries across letters, payroll, benefits, IT and workplace topics.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('me.requests') }}" class="btn btn-light"><i class="fa-solid fa-headset"></i> My requests</a>
        </div>
    </div>

    <div class="stat-grid mb-4">
        <x-stat-card label="Open" :value="number_format($stats['open'])" icon="fa-solid fa-inbox" color="#2563eb" />
        <x-stat-card label="In Progress" :value="number_format($stats['in_progress'])" icon="fa-solid fa-spinner" color="#d97706" />
        <x-stat-card label="Resolved" :value="number_format($stats['resolved'])" icon="fa-solid fa-circle-check" color="#16a34a" />
        <x-stat-card label="Urgent" :value="number_format($stats['urgent'])" icon="fa-solid fa-triangle-exclamation" color="#dc2626" />
    </div>

    <div class="card">
        <div class="card-header">
            <form action="{{ route('hr-requests.index') }}" method="GET" class="d-flex flex-wrap gap-2 align-items-end w-100">
                <div class="search-field">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search subject, request no, employee…">
                </div>
                <select name="status" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">All statuses</option>
                    @foreach (['open' => 'Open', 'in_progress' => 'In progress', 'resolved' => 'Resolved', 'closed' => 'Closed'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="priority" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">All priorities</option>
                    @foreach (['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('priority') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="category" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category }}" @selected(request('category') === $category)>{{ $category }}</option>
                    @endforeach
                </select>
                <button class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Apply</button>
                <a href="{{ route('hr-requests.index') }}" class="btn btn-light btn-sm">Reset</a>
            </form>
        </div>
        <div class="table-wrap">
            <table class="table table-app">
                <thead><tr><th>Request</th><th>Employee</th><th>Category</th><th>Priority</th><th>Assigned</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse ($requests as $hrRequest)
                        <tr>
                            <td>
                                <a href="{{ route('hr-requests.show', $hrRequest) }}" class="cell-title text-decoration-none d-block">{{ $hrRequest->subject }}</a>
                                <span class="cell-sub">{{ $hrRequest->request_no }} &middot; {{ $hrRequest->created_at->diffForHumans() }}</span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ $hrRequest->employee?->photoUrl() }}" class="avatar avatar-sm" alt="">
                                    <span>
                                        <span class="cell-title d-block">{{ $hrRequest->employee?->full_name }}</span>
                                        <span class="cell-sub">{{ $hrRequest->employee?->department?->name }}</span>
                                    </span>
                                </div>
                            </td>
                            <td>{{ $hrRequest->category }}</td>
                            <td><span class="badge badge-soft-{{ $hrRequest->priorityColor() }}">{{ ucfirst($hrRequest->priority) }}</span></td>
                            <td>{{ $hrRequest->assignee?->name ?? 'Unassigned' }}</td>
                            <td><span class="badge badge-soft-{{ $hrRequest->statusColor() }}">{{ ucwords(str_replace('_', ' ', $hrRequest->status)) }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('hr-requests.show', $hrRequest) }}" class="btn btn-icon btn-sm" title="View & respond"><i class="fa-regular fa-eye"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="table-empty"><i class="fa-solid fa-headset"></i>No HR requests match your filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($requests->hasPages())
            <div class="px-3 py-2 border-top" style="border-color:var(--hr-border)!important">{{ $requests->links() }}</div>
        @endif
    </div>
@endsection
