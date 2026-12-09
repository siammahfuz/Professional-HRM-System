@extends('layouts.app')

@section('title', $job->title)
@section('page_title', 'Job Details')
@section('breadcrumb', 'Talent / Job Postings / Details')

@section('content')
    @php $u = auth()->user(); @endphp

    <div class="page-head">
        <div>
            <h2>{{ $job->title }}</h2>
            <p>{{ $job->department?->name }} &middot; {{ $job->location }} &middot; {{ ucwords(str_replace('_', ' ', $job->employment_type)) }} &middot; {{ $job->vacancies }} {{ \Illuminate\Support\Str::plural('vacancy', $job->vacancies) }}</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('recruitment.jobs.index') }}" class="btn btn-light"><i class="fa-solid fa-arrow-left"></i> Back</a>
            @if ($job->status === 'open')
                <a href="{{ route('careers.show', $job) }}" target="_blank" class="btn btn-light"><i class="fa-solid fa-arrow-up-right-from-square"></i> Public page</a>
            @endif
            @if ($u->hasPermission('recruitment.manage'))
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#editJob"><i class="fa-solid fa-pen"></i> Edit</button>
            @endif
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header">
                    <div class="d-flex flex-wrap align-items-center gap-2 w-100">
                        <h5 class="mb-0 flex-grow-1">About the role</h5>
                        <span class="badge badge-soft-{{ $job->statusColor() }}">{{ ucwords(str_replace('_', ' ', $job->status)) }}</span>
                        <span class="badge badge-soft-secondary">{{ ucfirst($job->work_mode) }}</span>
                    </div>
                </div>
                <div class="card-body">
                    <div style="white-space:pre-line;color:var(--hr-ink)">{{ $job->description }}</div>

                    @if ($job->requirements)
                        <hr>
                        <h6>Requirements</h6>
                        <div style="white-space:pre-line;color:var(--hr-muted)">{{ $job->requirements }}</div>
                    @endif
                    @if ($job->responsibilities)
                        <hr>
                        <h6>Responsibilities</h6>
                        <div style="white-space:pre-line;color:var(--hr-muted)">{{ $job->responsibilities }}</div>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Applicants ({{ $job->applications->count() }})</h5>
                </div>
                <div class="table-wrap">
                    <table class="table table-app">
                        <thead><tr><th>Candidate</th><th>Applied</th><th>Interviews</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                        <tbody>
                            @forelse ($job->applications as $application)
                                <tr>
                                    <td>
                                        <span class="cell-title d-block">{{ $application->candidate?->full_name }}</span>
                                        <span class="cell-sub">{{ $application->candidate?->email }}</span>
                                    </td>
                                    <td>{{ $application->created_at?->format('d M Y') }}</td>
                                    <td>{{ $application->interviews->count() }}</td>
                                    <td><span class="badge badge-soft-{{ $application->statusColor() }}">{{ ucfirst($application->status) }}</span></td>
                                    <td class="text-end"><a href="{{ route('recruitment.applications.show', $application) }}" class="btn btn-icon btn-sm"><i class="fa-regular fa-eye"></i></a></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="table-empty"><i class="fa-solid fa-user-tie"></i>No applications for this role yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header"><h5>Summary</h5></div>
                <div class="card-body">
                    <div class="detail-list">
                        <div class="detail-item"><i class="fa-solid fa-layer-group"></i><div><div class="label">Category</div><div class="value">{{ $job->category?->name ?? 'Uncategorized' }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-sitemap"></i><div><div class="label">Department</div><div class="value">{{ $job->department?->name ?? '—' }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-ranking-star"></i><div><div class="label">Designation</div><div class="value">{{ $job->designation?->title ?? '—' }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-briefcase"></i><div><div class="label">Experience</div><div class="value">{{ $job->experience_min ?? 0 }}–{{ $job->experience_max ?? '∞' }} years</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-money-bill-wave"></i><div><div class="label">Salary range</div><div class="value">{{ $job->salary_min ? number_format($job->salary_min).' – '.number_format($job->salary_max ?? $job->salary_min) : 'Not disclosed' }}</div></div></div>
                        <div class="detail-item"><i class="fa-regular fa-calendar"></i><div><div class="label">Posted</div><div class="value">{{ $job->posted_date?->format('d M Y') ?? '—' }}</div></div></div>
                        <div class="detail-item"><i class="fa-regular fa-calendar-xmark"></i><div><div class="label">Closing</div><div class="value">{{ $job->closing_date?->format('d M Y') ?? 'Open until filled' }}</div></div></div>
                    </div>
                </div>
            </div>

            @if ($u->hasPermission('recruitment.manage'))
                <div class="card">
                    <div class="card-header"><h5>Danger Zone</h5></div>
                    <div class="card-body">
                        <p style="font-size:.8rem;color:var(--hr-muted)">Jobs with existing applications are closed instead of deleted to preserve candidate records.</p>
                        <form action="{{ route('recruitment.jobs.destroy', $job) }}" method="POST" data-confirm="Delete this job posting?">
                            @csrf @method('DELETE')
                            <button class="btn btn-outline-danger w-100"><i class="fa-solid fa-trash"></i> Delete job posting</button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

@push('modals')
    @if (auth()->user()->hasPermission('recruitment.manage'))
        <div class="modal fade" id="editJob" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
                <form action="{{ route('recruitment.jobs.update', $job) }}" method="POST" class="modal-content">
                    @csrf @method('PUT')
                    <div class="modal-header"><h5 class="modal-title">Edit Job Posting</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        @include('recruitment.jobs._fields', ['job' => $job])
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save changes</button></div>
                </form>
            </div>
        </div>
    @endif
@endpush
