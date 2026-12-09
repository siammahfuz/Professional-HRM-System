@extends('layouts.app')

@section('title', 'Goals & KPIs')
@section('page_title', 'Goals & KPIs')
@section('breadcrumb', 'Talent / Goals & KPIs')

@section('content')
    @php $u = auth()->user(); @endphp

    <div class="page-head">
        <div>
            <h2>Objectives &amp; Key Results</h2>
            <p>Set measurable goals, track progress and link them to performance reviews.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('performance.reviews.index') }}" class="btn btn-light"><i class="fa-solid fa-chart-line"></i> Reviews</a>
            @if ($u->hasPermission('performance.manage'))
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createGoal"><i class="fa-solid fa-plus"></i> New goal</button>
            @endif
        </div>
    </div>

    <div class="stat-grid mb-4">
        <x-stat-card label="Total Goals" :value="number_format($stats['total'])" icon="fa-solid fa-bullseye" color="#2563eb" />
        <x-stat-card label="In Progress" :value="number_format($stats['in_progress'])" icon="fa-solid fa-spinner" color="#d97706" />
        <x-stat-card label="Completed" :value="number_format($stats['completed'])" icon="fa-solid fa-circle-check" color="#16a34a" />
        <x-stat-card label="Avg. Progress" :value="number_format($stats['average_progress'], 1).'%'" icon="fa-solid fa-gauge-high" color="#0891b2" />
    </div>

    <div class="card">
        <div class="card-header">
            <form action="{{ route('performance.goals.index') }}" method="GET" class="d-flex flex-wrap gap-2 align-items-end w-100">
                <select name="status" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">All statuses</option>
                    @foreach (['not_started' => 'Not started', 'in_progress' => 'In progress', 'completed' => 'Completed', 'overdue' => 'Overdue', 'cancelled' => 'Cancelled'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="employee" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">All employees</option>
                    @foreach ($employees as $employee)
                        <option value="{{ $employee->id }}" @selected(request('employee') == $employee->id)>{{ $employee->full_name }}</option>
                    @endforeach
                </select>
                <button class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Filter</button>
                <a href="{{ route('performance.goals.index') }}" class="btn btn-light btn-sm">Reset</a>
            </form>
        </div>
        <div class="table-wrap">
            <table class="table table-app">
                <thead><tr><th>Goal</th><th>Employee</th><th>KPI / Target</th><th>Weight</th><th>Progress</th><th>Due</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse ($goals as $goal)
                        <tr>
                            <td>
                                <span class="cell-title d-block">{{ $goal->title }}</span>
                                @if ($goal->review)
                                    <a href="{{ route('performance.reviews.show', $goal->review) }}" class="cell-sub text-decoration-none">{{ $goal->review->review_no }}</a>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ $goal->employee?->photoUrl() }}" class="avatar avatar-sm" alt="">
                                    <span>
                                        <span class="cell-title d-block">{{ $goal->employee?->full_name }}</span>
                                        <span class="cell-sub">{{ $goal->employee?->department?->name }}</span>
                                    </span>
                                </div>
                            </td>
                            <td>
                                <span class="cell-title d-block">{{ $goal->kpi ?? '—' }}</span>
                                <span class="cell-sub">{{ $goal->target }}</span>
                            </td>
                            <td>{{ $goal->weight ?? 0 }}%</td>
                            <td style="min-width:130px">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1" style="height:6px"><div class="progress-bar bg-{{ $goal->statusColor() }}" style="width:{{ $goal->progress }}%"></div></div>
                                    <span style="font-size:.72rem">{{ $goal->progress }}%</span>
                                </div>
                            </td>
                            <td>{{ $goal->due_date?->format('d M Y') ?? '—' }}</td>
                            <td><span class="badge badge-soft-{{ $goal->statusColor() }}">{{ ucwords(str_replace('_', ' ', $goal->status)) }}</span></td>
                            <td class="text-end">
                                @if ($u->hasPermission('performance.manage'))
                                    <div class="d-flex gap-1 justify-content-end">
                                        <button class="btn btn-icon btn-sm" data-bs-toggle="modal" data-bs-target="#editGoal{{ $goal->id }}" title="Edit"><i class="fa-solid fa-pen"></i></button>
                                        <form action="{{ route('performance.goals.destroy', $goal) }}" method="POST" data-confirm="Delete this goal?">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-icon btn-sm text-danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="table-empty"><i class="fa-solid fa-bullseye"></i>No goals match your filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($goals->hasPages())
            <div class="px-3 py-2 border-top" style="border-color:var(--hr-border)!important">{{ $goals->links() }}</div>
        @endif
    </div>
@endsection

@push('modals')
    @if (auth()->user()->hasPermission('performance.manage'))
        <div class="modal fade" id="createGoal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <form action="{{ route('performance.goals.store') }}" method="POST" class="modal-content">
                    @csrf
                    <div class="modal-header"><h5 class="modal-title">Create Goal</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        @include('performance.goals._fields', ['goal' => null])
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary"><i class="fa-solid fa-check"></i> Create goal</button></div>
                </form>
            </div>
        </div>

        @foreach ($goals as $goal)
            <div class="modal fade" id="editGoal{{ $goal->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg">
                    <form action="{{ route('performance.goals.update', $goal) }}" method="POST" class="modal-content">
                        @csrf @method('PUT')
                        <div class="modal-header"><h5 class="modal-title">Edit Goal</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                        <div class="modal-body">
                            @include('performance.goals._fields', ['goal' => $goal])
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save changes</button></div>
                    </form>
                </div>
            </div>
        @endforeach
    @endif
@endpush
