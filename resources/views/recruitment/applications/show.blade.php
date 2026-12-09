@extends('layouts.app')

@section('title', 'Application '.$application->application_no)
@section('page_title', 'Application')
@section('breadcrumb', 'Talent / Applications / Details')

@section('content')
    @php $u = auth()->user(); @endphp

    <div class="page-head">
        <div>
            <h2>{{ $application->candidate?->full_name }}</h2>
            <p>{{ $application->application_no }} &middot; {{ $application->job?->title }} &middot; applied {{ $application->created_at?->format('d M Y') }}</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('recruitment.applications.index') }}" class="btn btn-light"><i class="fa-solid fa-arrow-left"></i> Back</a>
            <a href="{{ route('recruitment.candidates.show', $application->candidate) }}" class="btn btn-light"><i class="fa-solid fa-user-tie"></i> Candidate</a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header">
                    <div class="d-flex flex-wrap align-items-center gap-2 w-100">
                        <h5 class="mb-0 flex-grow-1">Application Summary</h5>
                        <span class="badge badge-soft-{{ $application->statusColor() }}">{{ ucfirst($application->status) }}</span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="detail-list">
                        <div class="detail-item"><i class="fa-solid fa-briefcase"></i><div><div class="label">Role applied for</div><div class="value">{{ $application->job?->title }} · {{ $application->job?->department?->name }}</div></div></div>
                        <div class="detail-item"><i class="fa-regular fa-envelope"></i><div><div class="label">Email</div><div class="value">{{ $application->candidate?->email }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-phone"></i><div><div class="label">Phone</div><div class="value">{{ $application->candidate?->phone }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-briefcase-clock"></i><div><div class="label">Experience</div><div class="value">{{ $application->candidate?->experience_years ?? 0 }} years · {{ $application->candidate?->current_company ?? 'No current company' }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-user-check"></i><div><div class="label">Last reviewed by</div><div class="value">{{ $application->reviewer?->name ?? 'Not reviewed' }} @if ($application->status_changed_at) · {{ $application->status_changed_at->format('d M Y') }} @endif</div></div></div>
                    </div>

                    @if ($application->cover_letter)
                        <hr>
                        <h6>Cover Letter</h6>
                        <div style="white-space:pre-line;color:var(--hr-muted)">{{ $application->cover_letter }}</div>
                    @endif
                    @if ($application->notes)
                        <hr>
                        <h6>Recruiter Notes</h6>
                        <div style="white-space:pre-line;color:var(--hr-muted)">{{ $application->notes }}</div>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center justify-content-between w-100">
                        <h5 class="mb-0">Interview Schedule ({{ $application->interviews->count() }})</h5>
                        @if ($u->hasPermission('recruitment.manage'))
                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#scheduleInterview"><i class="fa-solid fa-calendar-plus"></i> Schedule</button>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    @if ($application->interviews->count())
                        <div class="timeline">
                            @foreach ($application->interviews->sortBy('scheduled_at') as $interview)
                                <div class="timeline-item">
                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                        <strong>{{ $interview->round }}</strong>
                                        <span class="badge badge-soft-{{ $interview->statusColor() }}">{{ ucfirst(str_replace('_', ' ', $interview->status)) }}</span>
                                        <span class="chip">{{ ucwords(str_replace('_', ' ', $interview->type)) }}</span>
                                        <span class="ms-auto cell-sub">{{ $interview->scheduled_at?->format('d M Y, h:i A') }}</span>
                                    </div>
                                    <div class="cell-sub">
                                        Duration {{ $interview->duration_minutes }} min
                                        @if ($interview->interviewer) · Interviewer: {{ $interview->interviewer->name }} @endif
                                        @if ($interview->location) · {{ $interview->location }} @endif
                                    </div>
                                    @if ($interview->meeting_link)
                                        <a href="{{ $interview->meeting_link }}" target="_blank" style="font-size:.78rem">Join meeting link</a>
                                    @endif
                                    @if ($interview->feedback)
                                        <div class="mt-2 p-2 rounded" style="background:var(--hr-bg);font-size:.8rem">
                                            <strong>Feedback:</strong> {{ $interview->feedback }}
                                            @if ($interview->rating)<span class="badge badge-soft-warning ms-1">{{ $interview->rating }}/5</span>@endif
                                            @if ($interview->recommendation)<span class="badge badge-soft-info ms-1">{{ ucfirst($interview->recommendation) }}</span>@endif
                                        </div>
                                    @endif
                                    @if ($u->hasPermission('recruitment.manage') && $interview->status === 'scheduled')
                                        <button class="btn btn-sm btn-light mt-2" data-bs-toggle="modal" data-bs-target="#feedback{{ $interview->id }}"><i class="fa-solid fa-comment-dots"></i> Add feedback</button>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="table-empty py-4"><i class="fa-solid fa-comments"></i>No interviews scheduled yet.</div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            @if ($u->hasPermission('recruitment.manage'))
                <div class="card mb-3">
                    <div class="card-header"><h5>Move Application</h5></div>
                    <div class="card-body">
                        <form action="{{ route('recruitment.applications.status', $application) }}" method="POST">
                            @csrf @method('PATCH')
                            <div class="mb-3">
                                <label class="form-label required">Stage</label>
                                <select name="status" class="form-select" required>
                                    @foreach ($statuses as $status)
                                        <option value="{{ $status }}" @selected($application->status === $status)>{{ ucfirst($status) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Notes</label>
                                <textarea name="notes" rows="3" class="form-control" maxlength="2000">{{ $application->notes }}</textarea>
                            </div>
                            <button class="btn btn-primary w-100"><i class="fa-solid fa-arrow-right"></i> Update stage</button>
                        </form>
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-header"><h5>Candidate Snapshot</h5></div>
                <div class="card-body">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="avatar avatar-md avatar-initials">{{ str($application->candidate?->full_name ?? 'NA')->substr(0, 2)->upper() }}</span>
                        <div>
                            <div class="cell-title">{{ $application->candidate?->full_name }}</div>
                            <div class="cell-sub">{{ $application->candidate?->current_designation ?? 'Candidate' }}</div>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-1 mb-3">
                        <span class="chip"><i class="fa-solid fa-briefcase"></i> {{ $application->candidate?->experience_years ?? 0 }} yrs</span>
                        @if ($application->candidate?->expected_salary)
                            <span class="chip"><i class="fa-solid fa-money-bill-wave"></i> {{ number_format($application->candidate->expected_salary) }}</span>
                        @endif
                    </div>
                    @if ($application->candidate?->resumeUrl())
                        <a href="{{ $application->candidate->resumeUrl() }}" target="_blank" class="btn btn-light w-100"><i class="fa-solid fa-file-pdf"></i> View resume</a>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('modals')
    @if (auth()->user()->hasPermission('recruitment.manage'))
        <div class="modal fade" id="scheduleInterview" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form action="{{ route('recruitment.interviews.store') }}" method="POST" class="modal-content">
                    @csrf
                    <input type="hidden" name="job_application_id" value="{{ $application->id }}">
                    <div class="modal-header"><h5 class="modal-title">Schedule Interview</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label required">Round</label><input type="text" name="round" value="Technical round" class="form-control" maxlength="120" required></div>
                            <div class="col-md-6">
                                <label class="form-label required">Type</label>
                                <select name="type" class="form-select" required>
                                    @foreach (['in_person' => 'In person', 'video' => 'Video', 'phone' => 'Phone', 'assessment' => 'Assessment'] as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6"><label class="form-label required">Date &amp; time</label><input type="datetime-local" name="scheduled_at" class="form-control" required></div>
                            <div class="col-md-6"><label class="form-label required">Duration (min)</label><input type="number" name="duration_minutes" value="45" class="form-control" min="15" max="480" required></div>
                            <div class="col-12"><label class="form-label">Location</label><input type="text" name="location" class="form-control" maxlength="200" placeholder="Room / address"></div>
                            <div class="col-12"><label class="form-label">Meeting link</label><input type="url" name="meeting_link" class="form-control" maxlength="255" placeholder="https://…"></div>
                            <div class="col-12">
                                <label class="form-label">Interviewer</label>
                                <select name="interviewer_id" class="form-select">
                                    <option value="">Unassigned</option>
                                    @foreach (\App\Models\User::where('is_active', true)->orderBy('name')->get() as $interviewer)
                                        <option value="{{ $interviewer->id }}">{{ $interviewer->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary"><i class="fa-solid fa-calendar-plus"></i> Schedule</button></div>
                </form>
            </div>
        </div>

        @foreach ($application->interviews as $interview)
            <div class="modal fade" id="feedback{{ $interview->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <form action="{{ route('recruitment.interviews.feedback', $interview) }}" method="POST" class="modal-content">
                        @csrf
                        <div class="modal-header"><h5 class="modal-title">Interview Feedback · {{ $interview->round }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                        <div class="modal-body">
                            <div class="mb-3"><label class="form-label required">Feedback</label><textarea name="feedback" rows="4" class="form-control" maxlength="3000" required>{{ $interview->feedback }}</textarea></div>
                            <div class="row g-3">
                                <div class="col-6">
                                    <label class="form-label required">Rating</label>
                                    <select name="rating" class="form-select" required>
                                        @foreach (range(5, 1) as $rating)
                                            <option value="{{ $rating }}" @selected($interview->rating == $rating)>{{ $rating }} / 5</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label required">Recommendation</label>
                                    <select name="recommendation" class="form-select" required>
                                        @foreach (['hire' => 'Hire', 'hold' => 'Hold', 'reject' => 'Reject'] as $value => $label)
                                            <option value="{{ $value }}" @selected($interview->recommendation === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label required">Outcome</label>
                                    <select name="status" class="form-select" required>
                                        @foreach (['completed' => 'Completed', 'no_show' => 'No show', 'cancelled' => 'Cancelled'] as $value => $label)
                                            <option value="{{ $value }}" @selected($interview->status === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save feedback</button></div>
                    </form>
                </div>
            </div>
        @endforeach
    @endif
@endpush
