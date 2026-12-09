@extends('layouts.app')

@section('title', 'Audit Logs')
@section('page_title', 'Audit Logs')
@section('breadcrumb', 'Administration / Audit Logs')

@section('content')
    <div class="page-head">
        <div>
            <h2>System Activity Trail</h2>
            <p>A tamper-evident record of key actions taken across the platform for compliance and security.</p>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <form action="{{ route('audit.index') }}" method="GET" class="d-flex flex-wrap gap-2 align-items-end w-100">
                <div class="search-field">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search description or action…">
                </div>
                <select name="module" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">All modules</option>
                    @foreach ($modules as $module)
                        <option value="{{ $module }}" @selected(request('module') === $module)>{{ ucfirst($module) }}</option>
                    @endforeach
                </select>
                <select name="user" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">All users</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected(request('user') == $user->id)>{{ $user->name }}</option>
                    @endforeach
                </select>
                <div>
                    <label class="form-label">From</label>
                    <input type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm">
                </div>
                <div>
                    <label class="form-label">To</label>
                    <input type="date" name="to" value="{{ request('to') }}" class="form-control form-control-sm">
                </div>
                <button class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Apply</button>
                <a href="{{ route('audit.index') }}" class="btn btn-light btn-sm">Reset</a>
            </form>
        </div>
        <div class="table-wrap">
            <table class="table table-app">
                <thead><tr><th>Time</th><th>User</th><th>Module</th><th>Action</th><th>Description</th><th>IP</th></tr></thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td>
                                <span class="cell-title d-block">{{ $log->created_at->format('d M Y') }}</span>
                                <span class="cell-sub">{{ $log->created_at->format('h:i:s A') }}</span>
                            </td>
                            <td>
                                @if ($log->user)
                                    <span class="cell-title d-block">{{ $log->user->name }}</span>
                                    <span class="cell-sub">{{ $log->user->email }}</span>
                                @else
                                    <span class="cell-sub">System</span>
                                @endif
                            </td>
                            <td><span class="badge badge-soft-secondary">{{ ucfirst($log->module) }}</span></td>
                            <td><code style="font-size:.72rem">{{ $log->action }}</code></td>
                            <td style="max-width:380px">{{ $log->description }}</td>
                            <td><span class="cell-sub">{{ $log->ip_address }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="table-empty"><i class="fa-solid fa-clock-rotate-left"></i>No audit entries match your filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
            <div class="px-3 py-2 border-top" style="border-color:var(--hr-border)!important">{{ $logs->links() }}</div>
        @endif
    </div>
@endsection
