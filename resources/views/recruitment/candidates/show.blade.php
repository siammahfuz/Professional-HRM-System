@extends('layouts.app')

@section('title', $candidate->full_name)
@section('page_title', 'Candidate Profile')
@section('breadcrumb', 'Talent / Candidates / Profile')

@section('content')
    @php $u = auth()->user(); @endphp

    <div class="page-head">
        <div>
            <h2>{{ $candidate->full_name }}</h2>
            <p>{{ $candidate->current_designation ?? 'Candidate' }}{{ $candidate->current_company ? ' at '.$candidate->current_company : '' }}</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('recruitment.candidates.index') }}" class="btn btn-light"><i class="fa-solid fa-arrow-left"></i> Back</a>
            @if ($candidate->resumeUrl())
                <a href="{{ $candidate->resumeUrl() }}" target="_blank" class="btn btn-light"><i class="fa-solid fa-file-pdf"></i> Resume</a>
            @endif
            @if ($u->hasPermission('recruitment.manage'))
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#editCandidate"><i class="fa-solid fa-pen"></i> Edit</button>
            @endif
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-body text-center">
                    <span class="avatar avatar-xl avatar-initials mx-auto mb-3">{{ str($candidate->full_name)->substr(0, 2)->upper() }}</span>
                    <h5 class="mb-1">{{ $candidate->full_name }}</h5>
                    <p class="mb-2" style="font-size:.82rem;color:var(--hr-muted)">{{ $candidate->current_designation ?? '—' }}</p>
                    <div class="d-flex justify-content-center gap-2">
                        <a href="mailto:{{ $candidate->email }}" class="btn btn-sm btn-light"><i class="fa-regular fa-envelope"></i></a>
                        <a href="tel:{{ $candidate->phone }}" class="btn btn-sm btn-light"><i class="fa-solid fa-phone"></i></a>
                        @if ($candidate->linkedin_url)
                            <a href="{{ $candidate->linkedin_url }}" target="_blank" class="btn btn-sm btn-light"><i class="fa-brands fa-linkedin-in"></i></a>
                        @endif
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5>Profile</h5></div>
                <div class="card-body">
                    <div class="detail-list">
                        <div class="detail-item"><i class="fa-regular fa-envelope"></i><div><div class="label">Email</div><div class="value">{{ $candidate->email }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-phone"></i><div><div class="label">Phone</div><div class="value">{{ $candidate->phone }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-briefcase"></i><div><div class="label">Experience</div><div class="value">{{ $candidate->experience_years ?? 0 }} years</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-money-bill-wave"></i><div><div class="label">Expected salary</div><div class="value">{{ $candidate->expected_salary ? number_format($candidate->expected_salary) : '—' }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-hourglass-half"></i><div><div class="label">Notice period</div><div class="value">{{ $candidate->notice_period ?? '—' }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-location-dot"></i><div><div class="label">Address</div><div class="value">{{ $candidate->address ?? '—' }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-tag"></i><div><div class="label">Source</div><div class="value">{{ $candidate->source ?? '—' }}</div></div></div>
                    </div>
                    @if ($candidate->skills)
                        <hr>
                        <div class="label mb-2" style="font-size:.7rem;text-transform:uppercase;color:var(--hr-muted);font-weight:600">Skills</div>
                        <div class="d-flex flex-wrap gap-1">
                            @foreach (array_filter(array_map('trim', explode(',', $candidate->skills))) as $skill)
                                <span class="chip">{{ $skill }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            @if ($candidate->notes)
                <div class="card mb-3">
                    <div class="card-header"><h5>Recruiter Notes</h5></div>
                    <div class="card-body"><div style="white-space:pre-line;color:var(--hr-muted)">{{ $candidate->notes }}</div></div>
                </div>
            @endif

            <div class="card">
                <div class="card-header"><h5>Applications ({{ $candidate->applications->count() }})</h5></div>
                <div class="table-wrap">
                    <table class="table table-app">
                        <thead><tr><th>Application</th><th>Role</th><th>Interviews</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                        <tbody>
                            @forelse ($candidate->applications as $application)
                                <tr>
                                    <td>
                                        <a href="{{ route('recruitment.applications.show', $application) }}" class="cell-title text-decoration-none d-block">{{ $application->application_no }}</a>
                                        <span class="cell-sub">{{ $application->created_at?->format('d M Y') }}</span>
                                    </td>
                                    <td>
                                        <span class="cell-title d-block">{{ $application->job?->title }}</span>
                                        <span class="cell-sub">{{ $application->job?->department?->name }}</span>
                                    </td>
                                    <td>
                                        @forelse ($application->interviews as $interview)
                                            <span class="chip mb-1">{{ $interview->round }} · {{ $interview->scheduled_at?->format('d M') }}</span>
                                        @empty
                                            <span class="cell-sub">None</span>
                                        @endforelse
                                    </td>
                                    <td><span class="badge badge-soft-{{ $application->statusColor() }}">{{ ucfirst($application->status) }}</span></td>
                                    <td class="text-end"><a href="{{ route('recruitment.applications.show', $application) }}" class="btn btn-icon btn-sm"><i class="fa-regular fa-eye"></i></a></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="table-empty"><i class="fa-solid fa-file-signature"></i>This candidate has not applied to any role yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('modals')
    @if (auth()->user()->hasPermission('recruitment.manage'))
        <div class="modal fade" id="editCandidate" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
                <form action="{{ route('recruitment.candidates.update', $candidate) }}" method="POST" enctype="multipart/form-data" class="modal-content">
                    @csrf @method('PUT')
                    <div class="modal-header"><h5 class="modal-title">Edit Candidate</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        @include('recruitment.candidates._fields', ['candidate' => $candidate])
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button class="btn btn-primary">Save changes</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endpush
