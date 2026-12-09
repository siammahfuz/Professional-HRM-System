@extends('layouts.app')

@section('title', 'Applications')
@section('page_title', 'Applications')
@section('breadcrumb', 'Talent / Applications')

@section('content')
    @php $u = auth()->user(); @endphp

    <div class="page-head">
        <div>
            <h2>Hiring Pipeline</h2>
            <p>Track every application from first contact to signed offer.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('recruitment.jobs.index') }}" class="btn btn-light"><i class="fa-solid fa-briefcase"></i> Job postings</a>
        </div>
    </div>

    <div class="row g-2 mb-4">
        @foreach ($statuses as $status)
            <div class="col-6 col-md-4 col-xl-2">
                <a href="{{ route('recruitment.applications.index', ['status' => $status]) }}" class="card text-decoration-none h-100 {{ request('status') === $status ? 'border-primary' : '' }}">
                    <div class="card-body py-3">
                        <div class="stat-label">{{ ucfirst($status) }}</div>
                        <div class="stat-value" style="font-size:1.35rem">{{ number_format($counts[$status] ?? 0) }}</div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header">
            <form action="{{ route('recruitment.applications.index') }}" method="GET" class="d-flex flex-wrap gap-2 align-items-end w-100">
                <div class="search-field">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search candidate name or email…">
                </div>
                <select name="job" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">All roles</option>
                    @foreach ($jobs as $job)
                        <option value="{{ $job->id }}" @selected(request('job') == $job->id)>{{ $job->title }}</option>
                    @endforeach
                </select>
                <select name="status" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
                <button class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Filter</button>
                <a href="{{ route('recruitment.applications.index') }}" class="btn btn-light btn-sm">Reset</a>
            </form>
        </div>
        <div class="table-wrap">
            <table class="table table-app">
                <thead><tr><th>Application</th><th>Candidate</th><th>Role</th><th>Interviews</th><th>Applied</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse ($applications as $application)
                        <tr>
                            <td><a href="{{ route('recruitment.applications.show', $application) }}" class="cell-title text-decoration-none">{{ $application->application_no }}</a></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="avatar avatar-sm avatar-initials">{{ str($application->candidate?->full_name ?? 'NA')->substr(0, 2)->upper() }}</span>
                                    <span>
                                        <a href="{{ route('recruitment.candidates.show', $application->candidate) }}" class="cell-title text-decoration-none d-block">{{ $application->candidate?->full_name }}</a>
                                        <span class="cell-sub">{{ $application->candidate?->email }}</span>
                                    </span>
                                </div>
                            </td>
                            <td>
                                <a href="{{ route('recruitment.jobs.show', $application->job) }}" class="cell-title text-decoration-none d-block">{{ $application->job?->title }}</a>
                                <span class="cell-sub">{{ $application->job?->department?->name }}</span>
                            </td>
                            <td>
                                @if ($application->interviews->count())
                                    <span class="chip">{{ $application->interviews->count() }} scheduled</span>
                                @else
                                    <span class="cell-sub">—</span>
                                @endif
                            </td>
                            <td>{{ $application->created_at?->format('d M Y') }}</td>
                            <td><span class="badge badge-soft-{{ $application->statusColor() }}">{{ ucfirst($application->status) }}</span></td>
                            <td class="text-end"><a href="{{ route('recruitment.applications.show', $application) }}" class="btn btn-icon btn-sm"><i class="fa-regular fa-eye"></i></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="table-empty"><i class="fa-solid fa-file-signature"></i>No applications match your filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($applications->hasPages())
            <div class="px-3 py-2 border-top" style="border-color:var(--hr-border)!important">{{ $applications->links() }}</div>
        @endif
    </div>
@endsection
