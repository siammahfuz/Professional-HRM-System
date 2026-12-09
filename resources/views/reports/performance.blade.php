@extends('layouts.app')

@section('title', 'Performance Report')
@section('page_title', 'Performance Report')
@section('breadcrumb', 'Insights / Reports / Performance')

@section('content')
    <div class="page-head">
        <div>
            <h2>Performance Analytics</h2>
            <p>Rating distribution, departmental averages and individual review outcomes.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('reports.index') }}" class="btn btn-light"><i class="fa-solid fa-arrow-left"></i> Analytics</a>
            <a href="{{ route('performance.reviews.index') }}" class="btn btn-primary"><i class="fa-solid fa-chart-line"></i> All reviews</a>
        </div>
    </div>

    <div class="stat-grid mb-4">
        <x-stat-card label="Average Rating" :value="number_format($stats['average'], 2).' / 5'" icon="fa-solid fa-star" color="#eab308" />
        <x-stat-card label="Highest Rating" :value="number_format((float) $stats['highest'], 2)" icon="fa-solid fa-trophy" color="#16a34a" />
        <x-stat-card label="Total Reviews" :value="number_format($stats['reviews'])" icon="fa-solid fa-chart-line" color="#2563eb" />
        <x-stat-card label="Acknowledged" :value="number_format($stats['acknowledged'])" icon="fa-solid fa-check-double" color="#0891b2" />
    </div>

    <div class="row g-3 mb-3">
        <div class="col-xl-5">
            <div class="card h-100">
                <div class="card-header"><h5>Rating Distribution</h5></div>
                <div class="card-body">
                    <div class="chart-box" style="height:260px">
                        <canvas data-chart="{{ json_encode([
                            'type' => 'bar',
                            'data' => [
                                'labels' => collect(range(0, 5))->map(fn ($r) => $r.' star'.($r === 1 ? '' : 's'))->all(),
                                'datasets' => [[
                                    'label' => 'Reviews',
                                    'data' => collect(range(0, 5))->map(fn ($r) => (int) ($distribution[(string) $r] ?? 0))->all(),
                                    'backgroundColor' => ['#94a3b8', '#f87171', '#fb923c', '#facc15', '#4ade80', '#16a34a'],
                                    'borderRadius' => 5,
                                ]],
                            ],
                        ]) }}"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-7">
            <div class="card h-100">
                <div class="card-header"><h5>Average by Department</h5></div>
                <div class="card-body">
                    @php $topAvg = max($byDepartment->max('average'), 1); @endphp
                    @forelse ($byDepartment as $row)
                        <div class="{{ ! $loop->last ? 'mb-3' : '' }}">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span style="font-size:.82rem">{{ $row['name'] }} <span class="cell-sub">({{ $row['count'] }} reviews)</span></span>
                                <strong style="font-size:.8rem">{{ number_format($row['average'], 2) }} / 5</strong>
                            </div>
                            <div class="progress" style="height:7px"><div class="progress-bar bg-success" style="width:{{ round(($row['average'] / 5) * 100) }}%"></div></div>
                        </div>
                    @empty
                        <div class="table-empty py-3">No rated reviews yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h5>Review Results</h5></div>
        <div class="table-wrap">
            <table class="table table-app">
                <thead><tr><th>Employee</th><th>Department</th><th>Period</th><th>Type</th><th>Rating</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse ($reviews as $review)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ $review->employee?->photoUrl() }}" class="avatar avatar-sm" alt="">
                                    <span class="cell-title">{{ $review->employee?->full_name }}</span>
                                </div>
                            </td>
                            <td>{{ $review->employee?->department?->name ?? '—' }}</td>
                            <td>{{ $review->period }}</td>
                            <td><span class="badge badge-soft-secondary">{{ ucwords(str_replace('_', ' ', $review->review_type)) }}</span></td>
                            <td><span class="badge badge-soft-warning">{{ number_format($review->overall_rating, 1) }} / 5</span></td>
                            <td><span class="badge badge-soft-{{ $review->statusColor() }}">{{ ucwords(str_replace('_', ' ', $review->status)) }}</span></td>
                            <td class="text-end"><a href="{{ route('performance.reviews.show', $review) }}" class="btn btn-icon btn-sm"><i class="fa-regular fa-eye"></i></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="table-empty"><i class="fa-solid fa-star"></i>No rated performance reviews yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($reviews->hasPages())
            <div class="px-3 py-2 border-top" style="border-color:var(--hr-border)!important">{{ $reviews->links() }}</div>
        @endif
    </div>
@endsection
