@extends('layouts.app')

@section('title', 'Review '.$review->review_no)
@section('page_title', 'Performance Review')
@section('breadcrumb', 'Talent / Performance / Review')

@section('content')
    @php $u = auth()->user(); @endphp

    <div class="page-head">
        <div>
            <h2>{{ $review->employee?->full_name }} · {{ $review->period }}</h2>
            <p>{{ $review->review_no }} &middot; {{ ucwords(str_replace('_', ' ', $review->review_type)) }} review &middot; {{ $review->period_start?->format('d M Y') }} – {{ $review->period_end?->format('d M Y') }}</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('performance.reviews.index') }}" class="btn btn-light"><i class="fa-solid fa-arrow-left"></i> Back</a>
            @if ($u->hasPermission('performance.manage') && in_array($review->status, ['draft', 'in_progress']))
                <form action="{{ route('performance.reviews.submit', $review) }}" method="POST">
                    @csrf
                    <button class="btn btn-primary"><i class="fa-solid fa-paper-plane"></i> Submit review</button>
                </form>
            @endif
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header">
                    <div class="d-flex flex-wrap align-items-center gap-2 w-100">
                        <h5 class="mb-0 flex-grow-1">Review Summary</h5>
                        <span class="badge badge-soft-{{ $review->statusColor() }}">{{ ucwords(str_replace('_', ' ', $review->status)) }}</span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <div class="p-3 rounded text-center" style="background:var(--hr-bg)">
                                <div class="stat-label">Overall Rating</div>
                                <div class="stat-value text-warning">{{ $review->overall_rating ? number_format($review->overall_rating, 1) : '—' }}<span style="font-size:.85rem;color:var(--hr-muted)"> / 5</span></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 rounded text-center" style="background:var(--hr-bg)">
                                <div class="stat-label">Goals Met</div>
                                <div class="stat-value">{{ $review->goals_completed ?? 0 }}<span style="font-size:.85rem;color:var(--hr-muted)"> / {{ $review->goals_total ?? 0 }}</span></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 rounded text-center" style="background:var(--hr-bg)">
                                <div class="stat-label">Reviewer</div>
                                <div style="font-weight:600;margin-top:.35rem">{{ $review->reviewer?->full_name ?? 'HR' }}</div>
                            </div>
                        </div>
                    </div>

                    @foreach (['strengths' => 'Strengths', 'improvements' => 'Areas for Improvement', 'manager_feedback' => 'Manager Feedback'] as $field => $label)
                        @if ($review->{$field})
                            <div class="mb-3">
                                <h6>{{ $label }}</h6>
                                <div style="white-space:pre-line;color:var(--hr-muted)">{{ $review->{$field} }}</div>
                            </div>
                        @endif
                    @endforeach

                    @if ($review->employee_feedback)
                        <hr>
                        <h6><i class="fa-solid fa-comment text-primary me-1"></i>Employee Feedback</h6>
                        <div style="white-space:pre-line;color:var(--hr-muted)">{{ $review->employee_feedback }}</div>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5>Linked Goals ({{ $review->goals->count() }})</h5></div>
                <div class="table-wrap">
                    <table class="table table-app">
                        <thead><tr><th>Goal</th><th>KPI / Target</th><th>Weight</th><th>Progress</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse ($review->goals as $goal)
                                <tr>
                                    <td>
                                        <span class="cell-title d-block">{{ $goal->title }}</span>
                                        <span class="cell-sub">{{ $goal->due_date?->format('due d M Y') }}</span>
                                    </td>
                                    <td>{{ $goal->kpi ?? '—' }}<span class="cell-sub d-block">{{ $goal->target }}</span></td>
                                    <td>{{ $goal->weight ?? 0 }}%</td>
                                    <td style="min-width:120px">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="progress flex-grow-1" style="height:6px"><div class="progress-bar bg-{{ $goal->statusColor() }}" style="width:{{ $goal->progress }}%"></div></div>
                                            <span style="font-size:.72rem">{{ $goal->progress }}%</span>
                                        </div>
                                    </td>
                                    <td><span class="badge badge-soft-{{ $goal->statusColor() }}">{{ ucwords(str_replace('_', ' ', $goal->status)) }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="table-empty"><i class="fa-solid fa-bullseye"></i>No goals linked to this review.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header"><h5>Employee</h5></div>
                <div class="card-body">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <img src="{{ $review->employee?->photoUrl() }}" class="avatar avatar-lg" alt="">
                        <div>
                            <div class="cell-title">{{ $review->employee?->full_name }}</div>
                            <div class="cell-sub">{{ $review->employee?->designation?->title }}</div>
                        </div>
                    </div>
                    <div class="detail-list">
                        <div class="detail-item"><i class="fa-solid fa-sitemap"></i><div><div class="label">Department</div><div class="value">{{ $review->employee?->department?->name }}</div></div></div>
                        <div class="detail-item"><i class="fa-regular fa-calendar"></i><div><div class="label">Joined</div><div class="value">{{ $review->employee?->joining_date?->format('d M Y') ?? '—' }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-paper-plane"></i><div><div class="label">Submitted</div><div class="value">{{ $review->submitted_at?->format('d M Y') ?? 'Not submitted' }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-check-double"></i><div><div class="label">Acknowledged</div><div class="value">{{ $review->acknowledged_at?->format('d M Y') ?? 'Pending' }}</div></div></div>
                    </div>
                </div>
            </div>

            @if ($review->status === 'submitted' && ($u->id === $review->employee?->user_id || $u->hasPermission('performance.manage')))
                <div class="card mb-3">
                    <div class="card-header"><h5>Acknowledge Review</h5></div>
                    <div class="card-body">
                        <form action="{{ route('performance.reviews.acknowledge', $review) }}" method="POST">
                            @csrf
                            <div class="mb-3"><label class="form-label">Your feedback (optional)</label><textarea name="employee_feedback" rows="3" class="form-control" maxlength="2000" placeholder="Share your thoughts on this review…">{{ $review->employee_feedback }}</textarea></div>
                            <button class="btn btn-success w-100"><i class="fa-solid fa-check-double"></i> Acknowledge</button>
                        </form>
                    </div>
                </div>
            @endif

            @if ($u->hasPermission('performance.manage'))
                <div class="card">
                    <div class="card-header"><h5>Actions</h5></div>
                    <div class="card-body d-grid gap-2">
                        <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#editReview"><i class="fa-solid fa-pen"></i> Edit review</button>
                        <form action="{{ route('performance.reviews.destroy', $review) }}" method="POST" data-confirm="Delete this performance review?">
                            @csrf @method('DELETE')
                            <button class="btn btn-outline-danger w-100"><i class="fa-solid fa-trash"></i> Delete review</button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

@push('modals')
    @if (auth()->user()->hasPermission('performance.manage'))
        <div class="modal fade" id="editReview" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <form action="{{ route('performance.reviews.update', $review) }}" method="POST" class="modal-content">
                    @csrf @method('PUT')
                    <div class="modal-header"><h5 class="modal-title">Edit Performance Review</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label required">Employee</label>
                                <select name="employee_id" class="form-select" required>
                                    @foreach (\App\Models\Employee::orderBy('first_name')->get() as $employee)
                                        <option value="{{ $employee->id }}" @selected($review->employee_id == $employee->id)>{{ $employee->full_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Reviewer</label>
                                <select name="reviewer_id" class="form-select">
                                    <option value="">—</option>
                                    @foreach (\App\Models\Employee::orderBy('first_name')->get() as $employee)
                                        <option value="{{ $employee->id }}" @selected($review->reviewer_id == $employee->id)>{{ $employee->full_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6"><label class="form-label required">Period</label><input type="text" name="period" value="{{ $review->period }}" class="form-control" required></div>
                            <div class="col-md-6">
                                <label class="form-label required">Review type</label>
                                <select name="review_type" class="form-select" required>
                                    @foreach (['annual' => 'Annual', 'mid_year' => 'Mid-year', 'quarterly' => 'Quarterly', 'probation' => 'Probation', 'probation_end' => 'Probation end'] as $value => $label)
                                        <option value="{{ $value }}" @selected($review->review_type === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6"><label class="form-label required">Period start</label><input type="date" name="period_start" value="{{ $review->period_start?->format('Y-m-d') }}" class="form-control" required></div>
                            <div class="col-md-6"><label class="form-label required">Period end</label><input type="date" name="period_end" value="{{ $review->period_end?->format('Y-m-d') }}" class="form-control" required></div>
                            <div class="col-md-3"><label class="form-label">Goals completed</label><input type="number" name="goals_completed" value="{{ $review->goals_completed }}" class="form-control" min="0" max="100"></div>
                            <div class="col-md-3"><label class="form-label">Goals total</label><input type="number" name="goals_total" value="{{ $review->goals_total }}" class="form-control" min="0" max="100"></div>
                            <div class="col-md-3"><label class="form-label">Overall rating</label><input type="number" step="0.1" name="overall_rating" value="{{ $review->overall_rating }}" class="form-control" min="0" max="5"></div>
                            <div class="col-md-3"><label class="form-label">Status</label>
                                <select name="status" class="form-select">
                                    @foreach (['draft' => 'Draft', 'in_progress' => 'In progress', 'submitted' => 'Submitted', 'completed' => 'Completed', 'acknowledged' => 'Acknowledged'] as $value => $label)
                                        <option value="{{ $value }}" @selected($review->status === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12"><label class="form-label">Strengths</label><textarea name="strengths" rows="2" class="form-control">{{ $review->strengths }}</textarea></div>
                            <div class="col-12"><label class="form-label">Areas for improvement</label><textarea name="improvements" rows="2" class="form-control">{{ $review->improvements }}</textarea></div>
                            <div class="col-12"><label class="form-label">Manager feedback</label><textarea name="manager_feedback" rows="3" class="form-control">{{ $review->manager_feedback }}</textarea></div>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save changes</button></div>
                </form>
            </div>
        </div>
    @endif
@endpush
