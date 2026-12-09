@extends('layouts.app')

@section('title', 'Leave Calendar')
@section('page_title', 'Leave Calendar')
@section('breadcrumb', 'Time & Leave / Calendar')

@section('content')
    @php
        $start = $month->copy()->startOfMonth();
        $gridStart = $start->copy()->startOfWeek(\Carbon\CarbonInterface::MONDAY);
        $gridEnd = $month->copy()->endOfMonth()->endOfWeek(\Carbon\CarbonInterface::SUNDAY);
        $day = $gridStart->copy();
    @endphp

    <div class="page-head">
        <div>
            <h2>Team Leave Calendar</h2>
            <p>Approved and manager-approved leave for {{ $month->format('F Y') }}.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('leaves.calendar', ['month' => $prev]) }}" class="btn btn-light"><i class="fa-solid fa-chevron-left"></i></a>
            <a href="{{ route('leaves.calendar') }}" class="btn btn-light">Today</a>
            <a href="{{ route('leaves.calendar', ['month' => $next]) }}" class="btn btn-light"><i class="fa-solid fa-chevron-right"></i></a>
            <a href="{{ route('leaves.index') }}" class="btn btn-primary"><i class="fa-solid fa-list"></i> List view</a>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">{{ $month->format('F Y') }}</h5>
            <div class="ms-auto d-flex gap-3 flex-wrap">
                @foreach ($leaves->pluck('leaveType')->filter()->unique('id') as $type)
                    <span class="d-flex align-items-center gap-1" style="font-size:.72rem;color:var(--hr-muted)">
                        <span style="width:9px;height:9px;border-radius:50%;background:{{ $type->color }}"></span>{{ $type->name }}
                    </span>
                @endforeach
            </div>
        </div>
        <div class="card-body p-0">
            <div style="display:grid;grid-template-columns:repeat(7,1fr);border-bottom:1px solid var(--hr-border)">
                @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $label)
                    <div class="text-center py-2" style="font-size:.7rem;font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:var(--hr-muted);background:var(--hr-surface-2)">{{ $label }}</div>
                @endforeach
            </div>
            <div style="display:grid;grid-template-columns:repeat(7,1fr)">
                @while ($day->lte($gridEnd))
                    @php
                        $dayLeaves = $leaves->filter(fn ($l) => $l->start_date->lte($day) && $l->end_date->gte($day));
                        $inMonth = $day->month === $month->month;
                        $isToday = $day->isToday();
                        $isWeekend = in_array($day->dayOfWeekIso, [6, 7], true);
                    @endphp
                    <div style="min-height:105px;padding:.5rem;border-right:1px solid var(--hr-border);border-bottom:1px solid var(--hr-border);{{ ! $inMonth ? 'opacity:.4;' : '' }}{{ $isWeekend ? 'background:var(--hr-surface-2);' : '' }}">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="fw-semibold" style="font-size:.76rem;{{ $isToday ? 'background:var(--hr-brand);color:#fff;border-radius:50%;width:22px;height:22px;display:inline-flex;align-items:center;justify-content:center;' : '' }}">{{ $day->day }}</span>
                            @if ($dayLeaves->count() > 2)
                                <span class="badge badge-soft-primary" style="font-size:.6rem">+{{ $dayLeaves->count() - 2 }}</span>
                            @endif
                        </div>
                        @foreach ($dayLeaves->take(2) as $leave)
                            <a href="{{ route('leaves.show', $leave) }}" class="d-block text-decoration-none mb-1 text-truncate"
                               style="font-size:.66rem;line-height:1.3;padding:2px 5px;border-radius:4px;background:{{ $leave->leaveType?->color }}1a;color:{{ $leave->leaveType?->color }}"
                               title="{{ $leave->employee?->full_name }} — {{ $leave->leaveType?->name }}">
                                {{ $leave->employee?->full_name }}
                            </a>
                        @endforeach
                    </div>
                    @php $day->addDay(); @endphp
                @endwhile
            </div>
        </div>
    </div>
@endsection
