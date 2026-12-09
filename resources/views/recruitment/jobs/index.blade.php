@extends('layouts.app')

@section('title', 'Job Postings')
@section('page_title', 'Job Postings')
@section('breadcrumb', 'Talent / Job Postings')

@section('content')
    @php $u = auth()->user(); @endphp

    <div class="page-head">
        <div>
            <h2>Recruitment Pipeline</h2>
            <p>Publish openings, track applications and manage the hiring funnel from one place.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('recruitment.applications.index') }}" class="btn btn-light"><i class="fa-solid fa-file-signature"></i> Applications</a>
            @if ($u->hasPermission('recruitment.manage'))
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createJob"><i class="fa-solid fa-plus"></i> Post a job</button>
            @endif
        </div>
    </div>

    <div class="stat-grid mb-4">
        <x-stat-card label="Open Roles" :value="number_format($stats['open'])" icon="fa-solid fa-briefcase" color="#2563eb" />
        <x-stat-card label="Applications" :value="number_format($stats['applications'])" icon="fa-solid fa-file-signature" color="#0891b2" />
        <x-stat-card label="Hired" :value="number_format($stats['hired'])" icon="fa-solid fa-user-check" color="#16a34a" />
        <x-stat-card label="Closed" :value="number_format($stats['closed'])" icon="fa-solid fa-circle-xmark" color="#64748b" />
    </div>

    <div class="card">
        <div class="card-header">
            <form action="{{ route('recruitment.jobs.index') }}" method="GET" class="d-flex flex-wrap gap-2 align-items-end w-100">
                <div class="search-field">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search title or location…">
                </div>
                <select name="status" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">All statuses</option>
                    @foreach (['open' => 'Open', 'on_hold' => 'On hold', 'closed' => 'Closed', 'draft' => 'Draft'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="category" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                <button class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Filter</button>
                <a href="{{ route('recruitment.jobs.index') }}" class="btn btn-light btn-sm">Reset</a>
            </form>
        </div>
        <div class="table-wrap">
            <table class="table table-app">
                <thead><tr><th>Role</th><th>Department</th><th>Type</th><th>Applicants</th><th>Closing</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse ($jobs as $job)
                        <tr>
                            <td>
                                <a href="{{ route('recruitment.jobs.show', $job) }}" class="cell-title text-decoration-none d-block">{{ $job->title }}</a>
                                <span class="cell-sub"><i class="fa-solid fa-location-dot me-1"></i>{{ $job->location }} &middot; {{ $job->vacancies }} {{ \Illuminate\Support\Str::plural('vacancy', $job->vacancies) }}</span>
                            </td>
                            <td>
                                <span class="cell-title d-block">{{ $job->department?->name ?? '—' }}</span>
                                <span class="cell-sub">{{ $job->category?->name ?? 'Uncategorized' }}</span>
                            </td>
                            <td>
                                <span class="badge badge-soft-secondary">{{ ucwords(str_replace('_', ' ', $job->employment_type)) }}</span>
                                <span class="cell-sub d-block mt-1">{{ ucfirst($job->work_mode) }}</span>
                            </td>
                            <td><a href="{{ route('recruitment.applications.index', ['job' => $job->id]) }}" class="badge badge-soft-primary text-decoration-none">{{ $job->applications_count }}</a></td>
                            <td>
                                <span class="cell-title d-block">{{ $job->posted_date?->format('d M Y') }}</span>
                                <span class="cell-sub">{{ $job->closing_date ? 'closes '.$job->closing_date->format('d M Y') : 'No closing date' }}</span>
                            </td>
                            <td><span class="badge badge-soft-{{ $job->statusColor() }}">{{ ucwords(str_replace('_', ' ', $job->status)) }}</span></td>
                            <td class="text-end">
                                <div class="d-flex gap-1 justify-content-end">
                                    @if ($job->status === 'open')
                                        <a href="{{ route('careers.show', $job) }}" target="_blank" class="btn btn-icon btn-sm" title="View public page"><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                                    @endif
                                    <a href="{{ route('recruitment.jobs.show', $job) }}" class="btn btn-icon btn-sm" title="View"><i class="fa-regular fa-eye"></i></a>
                                    @if ($u->hasPermission('recruitment.manage'))
                                        <button class="btn btn-icon btn-sm" data-bs-toggle="modal" data-bs-target="#editJob{{ $job->id }}" title="Edit"><i class="fa-solid fa-pen"></i></button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="table-empty"><i class="fa-solid fa-briefcase"></i>No job postings match your filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($jobs->hasPages())
            <div class="px-3 py-2 border-top" style="border-color:var(--hr-border)!important">{{ $jobs->links() }}</div>
        @endif
    </div>
@endsection

@push('modals')
    @if (auth()->user()->hasPermission('recruitment.manage'))
        <div class="modal fade" id="createJob" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
                <form action="{{ route('recruitment.jobs.store') }}" method="POST" class="modal-content">
                    @csrf
                    <div class="modal-header"><h5 class="modal-title">Post a New Job</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        @include('recruitment.jobs._fields', ['job' => null])
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary"><i class="fa-solid fa-paper-plane"></i> Publish job</button></div>
                </form>
            </div>
        </div>

        @foreach ($jobs as $job)
            <div class="modal fade" id="editJob{{ $job->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
                    <form action="{{ route('recruitment.jobs.update', $job) }}" method="POST" class="modal-content">
                        @csrf @method('PUT')
                        <div class="modal-header"><h5 class="modal-title">Edit Job Posting</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                        <div class="modal-body">
                            @include('recruitment.jobs._fields', ['job' => $job])
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                            <button class="btn btn-primary">Save changes</button>
                        </div>
                    </form>
                </div>
            </div>
        @endforeach
    @endif
@endpush
