@extends('layouts.app')

@section('title', 'Interviews')
@section('page_title', 'Interviews')
@section('breadcrumb', 'Talent / Interviews')

@section('content')
    @php $u = auth()->user(); @endphp

    <div class="page-head">
        <div>
            <h2>Interview Schedule</h2>
            <p>Coordinate panels, keep candidates informed and capture structured feedback.</p>
        </div>
        <div class="page-actions">
            @if ($u->hasPermission('recruitment.manage'))
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#scheduleInterview"><i class="fa-solid fa-calendar-plus"></i> Schedule interview</button>
            @endif
        </div>
    </div>

    <div class="stat-grid mb-4">
        <x-stat-card label="Scheduled" :value="number_format($stats['scheduled'])" icon="fa-solid fa-calendar-check" color="#2563eb" />
        <x-stat-card label="Today" :value="number_format($stats['today'])" icon="fa-solid fa-clock" color="#d97706" />
        <x-stat-card label="Completed" :value="number_format($stats['completed'])" icon="fa-solid fa-circle-check" color="#16a34a" />
        <x-stat-card label="Cancelled / No-show" :value="number_format($stats['cancelled'])" icon="fa-solid fa-circle-xmark" color="#dc2626" />
    </div>

    <div class="row g-3">
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header">
                    <form action="{{ route('recruitment.interviews.index') }}" method="GET" class="d-flex flex-wrap gap-2 align-items-center w-100">
                        <h5 class="mb-0 me-auto">All Interviews</h5>
                        <select name="status" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                            <option value="">All statuses</option>
                            @foreach (['scheduled' => 'Scheduled', 'completed' => 'Completed', 'cancelled' => 'Cancelled', 'no_show' => 'No show'] as $value => $label)
                                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <select name="type" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                            <option value="">All types</option>
                            @foreach (['in_person' => 'In person', 'video' => 'Video', 'phone' => 'Phone', 'assessment' => 'Assessment'] as $value => $label)
                                <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <a href="{{ route('recruitment.interviews.index') }}" class="btn btn-light btn-sm">Reset</a>
                    </form>
                </div>
                <div class="table-wrap">
                    <table class="table table-app">
                        <thead><tr><th>When</th><th>Candidate</th><th>Round</th><th>Type</th><th>Interviewer</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                        <tbody>
                            @forelse ($interviews as $interview)
                                <tr>
                                    <td>
                                        <span class="cell-title d-block">{{ $interview->scheduled_at?->format('d M Y') }}</span>
                                        <span class="cell-sub">{{ $interview->scheduled_at?->format('h:i A') }} · {{ $interview->duration_minutes }}m</span>
                                    </td>
                                    <td>
                                        <a href="{{ route('recruitment.applications.show', $interview->application) }}" class="cell-title text-decoration-none d-block">{{ $interview->application?->candidate?->full_name }}</a>
                                        <span class="cell-sub">{{ $interview->application?->job?->title }}</span>
                                    </td>
                                    <td>{{ $interview->round }}</td>
                                    <td><span class="badge badge-soft-secondary">{{ ucwords(str_replace('_', ' ', $interview->type)) }}</span></td>
                                    <td>{{ $interview->interviewer?->name ?? 'Unassigned' }}</td>
                                    <td><span class="badge badge-soft-{{ $interview->statusColor() }}">{{ ucfirst(str_replace('_', ' ', $interview->status)) }}</span></td>
                                    <td class="text-end">
                                        @if ($u->hasPermission('recruitment.manage'))
                                            <div class="d-flex gap-1 justify-content-end">
                                                <button class="btn btn-icon btn-sm" data-bs-toggle="modal" data-bs-target="#editInterview{{ $interview->id }}" title="Reschedule"><i class="fa-solid fa-pen"></i></button>
                                                @if ($interview->status === 'scheduled')
                                                    <button class="btn btn-icon btn-sm" data-bs-toggle="modal" data-bs-target="#feedback{{ $interview->id }}" title="Feedback"><i class="fa-solid fa-comment-dots"></i></button>
                                                @endif
                                                <form action="{{ route('recruitment.interviews.destroy', $interview) }}" method="POST" data-confirm="Remove this interview from the schedule?">
                                                    @csrf @method('DELETE')
                                                    <button class="btn btn-icon btn-sm text-danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                                </form>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="table-empty"><i class="fa-solid fa-comments"></i>No interviews match your filters.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($interviews->hasPages())
                    <div class="px-3 py-2 border-top" style="border-color:var(--hr-border)!important">{{ $interviews->links() }}</div>
                @endif
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h5>Upcoming</h5></div>
                <div class="card-body">
                    @forelse ($upcoming as $interview)
                        <div class="d-flex gap-2 {{ ! $loop->last ? 'mb-3 pb-3' : '' }}" @if (! $loop->last) style="border-bottom:1px solid var(--hr-border)" @endif>
                            <div class="text-center flex-shrink-0" style="width:46px">
                                <div style="font-size:.65rem;text-transform:uppercase;color:var(--hr-muted);font-weight:700">{{ $interview->scheduled_at?->format('M') }}</div>
                                <div style="font-size:1.15rem;font-weight:700;line-height:1">{{ $interview->scheduled_at?->format('d') }}</div>
                                <div style="font-size:.62rem;color:var(--hr-muted)">{{ $interview->scheduled_at?->format('h:i A') }}</div>
                            </div>
                            <div class="min-w-0">
                                <a href="{{ route('recruitment.applications.show', $interview->application) }}" class="cell-title text-decoration-none d-block">{{ $interview->application?->candidate?->full_name }}</a>
                                <span class="cell-sub d-block">{{ $interview->round }} · {{ $interview->application?->job?->title }}</span>
                                <span class="badge badge-soft-secondary mt-1">{{ ucwords(str_replace('_', ' ', $interview->type)) }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="table-empty py-4"><i class="fa-regular fa-calendar"></i>No upcoming interviews.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection

@push('modals')
    @if (auth()->user()->hasPermission('recruitment.manage'))
        @php $interviewFields = ['applications' => $applications, 'users' => $users, 'interview' => null]; @endphp
        <div class="modal fade" id="scheduleInterview" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form action="{{ route('recruitment.interviews.store') }}" method="POST" class="modal-content">
                    @csrf
                    <div class="modal-header"><h5 class="modal-title">Schedule Interview</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        @include('recruitment.interviews._fields', $interviewFields)
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary"><i class="fa-solid fa-calendar-plus"></i> Schedule</button></div>
                </form>
            </div>
        </div>

        @foreach ($interviews as $interview)
            <div class="modal fade" id="editInterview{{ $interview->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <form action="{{ route('recruitment.interviews.update', $interview) }}" method="POST" class="modal-content">
                        @csrf @method('PUT')
                        <div class="modal-header"><h5 class="modal-title">Edit Interview</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                        <div class="modal-body">
                            @include('recruitment.interviews._fields', ['applications' => $applications, 'users' => $users, 'interview' => $interview])
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save changes</button></div>
                    </form>
                </div>
            </div>

            @if ($interview->status === 'scheduled')
                <div class="modal fade" id="feedback{{ $interview->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <form action="{{ route('recruitment.interviews.feedback', $interview) }}" method="POST" class="modal-content">
                            @csrf
                            <div class="modal-header"><h5 class="modal-title">Interview Feedback</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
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
                                                <option value="{{ $value }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save feedback</button></div>
                        </form>
                    </div>
                </div>
            @endif
        @endforeach
    @endif
@endpush
