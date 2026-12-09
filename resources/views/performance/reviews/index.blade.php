@extends('layouts.app')

@section('title', 'Performance Reviews')
@section('page_title', 'Performance Reviews')
@section('breadcrumb', 'Talent / Performance')

@section('content')
    @php $u = auth()->user(); @endphp

    <div class="page-head">
        <div>
            <h2>Performance Reviews</h2>
            <p>Run structured appraisal cycles, capture manager feedback and track employee acknowledgement.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('performance.goals.index') }}" class="btn btn-light"><i class="fa-solid fa-bullseye"></i> Goals &amp; KPIs</a>
            @if ($u->hasPermission('performance.manage'))
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createReview"><i class="fa-solid fa-plus"></i> New review</button>
            @endif
        </div>
    </div>

    <div class="stat-grid mb-4">
        <x-stat-card label="Total Reviews" :value="number_format($stats['total'])" icon="fa-solid fa-chart-line" color="#2563eb" />
        <x-stat-card label="Completed" :value="number_format($stats['completed'])" icon="fa-solid fa-circle-check" color="#16a34a" />
        <x-stat-card label="In Progress" :value="number_format($stats['pending'])" icon="fa-solid fa-hourglass-half" color="#d97706" />
        <x-stat-card label="Average Rating" :value="number_format($stats['average'], 2).' / 5'" icon="fa-solid fa-star" color="#eab308" />
    </div>

    <div class="card">
        <div class="card-header">
            <form action="{{ route('performance.reviews.index') }}" method="GET" class="d-flex flex-wrap gap-2 align-items-end w-100">
                <select name="status" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">All statuses</option>
                    @foreach (['draft' => 'Draft', 'in_progress' => 'In progress', 'submitted' => 'Submitted', 'completed' => 'Completed', 'acknowledged' => 'Acknowledged'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="type" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">All types</option>
                    @foreach (['annual' => 'Annual', 'mid_year' => 'Mid-year', 'quarterly' => 'Quarterly', 'probation' => 'Probation', 'probation_end' => 'Probation end'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="employee" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">All employees</option>
                    @foreach ($employees as $employee)
                        <option value="{{ $employee->id }}" @selected(request('employee') == $employee->id)>{{ $employee->full_name }}</option>
                    @endforeach
                </select>
                <button class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Filter</button>
                <a href="{{ route('performance.reviews.index') }}" class="btn btn-light btn-sm">Reset</a>
            </form>
        </div>
        <div class="table-wrap">
            <table class="table table-app">
                <thead><tr><th>Review</th><th>Employee</th><th>Period</th><th>Type</th><th>Goals</th><th>Rating</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse ($reviews as $review)
                        <tr>
                            <td>
                                <a href="{{ route('performance.reviews.show', $review) }}" class="cell-title text-decoration-none d-block">{{ $review->review_no }}</a>
                                <span class="cell-sub">{{ $review->created_at?->format('d M Y') }}</span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ $review->employee?->photoUrl() }}" class="avatar avatar-sm" alt="">
                                    <span>
                                        <a href="{{ route('performance.reviews.show', $review) }}" class="cell-title text-decoration-none d-block">{{ $review->employee?->full_name }}</a>
                                        <span class="cell-sub">{{ $review->employee?->department?->name }}</span>
                                    </span>
                                </div>
                            </td>
                            <td>
                                <span class="cell-title d-block">{{ $review->period }}</span>
                                <span class="cell-sub">{{ $review->period_start?->format('d M') }} – {{ $review->period_end?->format('d M Y') }}</span>
                            </td>
                            <td><span class="badge badge-soft-secondary">{{ ucwords(str_replace('_', ' ', $review->review_type)) }}</span></td>
                            <td>
                                @if ($review->goals_total)
                                    <span class="cell-title d-block">{{ $review->goals_completed ?? 0 }} / {{ $review->goals_total }}</span>
                                    <div class="progress mt-1" style="height:5px"><div class="progress-bar" style="width:{{ round((($review->goals_completed ?? 0) / max($review->goals_total, 1)) * 100) }}%"></div></div>
                                @else
                                    <span class="cell-sub">—</span>
                                @endif
                            </td>
                            <td>
                                @if ($review->overall_rating)
                                    <span class="badge badge-soft-warning">{{ number_format($review->overall_rating, 1) }} / 5</span>
                                @else
                                    <span class="cell-sub">Not rated</span>
                                @endif
                            </td>
                            <td><span class="badge badge-soft-{{ $review->statusColor() }}">{{ ucwords(str_replace('_', ' ', $review->status)) }}</span></td>
                            <td class="text-end"><a href="{{ route('performance.reviews.show', $review) }}" class="btn btn-icon btn-sm"><i class="fa-regular fa-eye"></i></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="table-empty"><i class="fa-solid fa-chart-line"></i>No performance reviews match your filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($reviews->hasPages())
            <div class="px-3 py-2 border-top" style="border-color:var(--hr-border)!important">{{ $reviews->links() }}</div>
        @endif
    </div>
@endsection

@push('modals')
    @if (auth()->user()->hasPermission('performance.manage'))
        <div class="modal fade" id="createReview" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <form action="{{ route('performance.reviews.store') }}" method="POST" class="modal-content">
                    @csrf
                    <div class="modal-header"><h5 class="modal-title">New Performance Review</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label required">Employee</label>
                                <select name="employee_id" class="form-select" required>
                                    <option value="">Select employee</option>
                                    @foreach ($employees as $employee)
                                        <option value="{{ $employee->id }}" @selected(old('employee_id') == $employee->id)>{{ $employee->full_name }} ({{ $employee->employee_code }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Reviewer</label>
                                <select name="reviewer_id" class="form-select">
                                    <option value="">Myself</option>
                                    @foreach ($employees as $employee)
                                        <option value="{{ $employee->id }}" @selected(old('reviewer_id') == $employee->id)>{{ $employee->full_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6"><label class="form-label required">Period label</label><input type="text" name="period" value="{{ old('period', now()->year.' Annual Review') }}" class="form-control" maxlength="80" required></div>
                            <div class="col-md-6">
                                <label class="form-label required">Review type</label>
                                <select name="review_type" class="form-select" required>
                                    @foreach (['annual' => 'Annual', 'mid_year' => 'Mid-year', 'quarterly' => 'Quarterly', 'probation' => 'Probation', 'probation_end' => 'Probation end'] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('review_type') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6"><label class="form-label required">Period start</label><input type="date" name="period_start" value="{{ old('period_start', now()->startOfYear()->format('Y-m-d')) }}" class="form-control" required></div>
                            <div class="col-md-6"><label class="form-label required">Period end</label><input type="date" name="period_end" value="{{ old('period_end', now()->format('Y-m-d')) }}" class="form-control" required></div>
                            <div class="col-md-3"><label class="form-label">Goals completed</label><input type="number" name="goals_completed" value="{{ old('goals_completed', 0) }}" class="form-control" min="0" max="100"></div>
                            <div class="col-md-3"><label class="form-label">Goals total</label><input type="number" name="goals_total" value="{{ old('goals_total', 0) }}" class="form-control" min="0" max="100"></div>
                            <div class="col-md-3"><label class="form-label">Overall rating</label><input type="number" step="0.1" name="overall_rating" value="{{ old('overall_rating') }}" class="form-control" min="0" max="5"></div>
                            <div class="col-md-3"><label class="form-label">Status</label>
                                <select name="status" class="form-select">
                                    <option value="draft">Draft</option>
                                    <option value="in_progress">In progress</option>
                                </select>
                            </div>
                            <div class="col-12"><label class="form-label">Strengths</label><textarea name="strengths" rows="2" class="form-control" maxlength="3000">{{ old('strengths') }}</textarea></div>
                            <div class="col-12"><label class="form-label">Areas for improvement</label><textarea name="improvements" rows="2" class="form-control" maxlength="3000">{{ old('improvements') }}</textarea></div>
                            <div class="col-12"><label class="form-label">Manager feedback</label><textarea name="manager_feedback" rows="3" class="form-control" maxlength="3000">{{ old('manager_feedback') }}</textarea></div>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary"><i class="fa-solid fa-check"></i> Create review</button></div>
                </form>
            </div>
        </div>
    @endif
@endpush
