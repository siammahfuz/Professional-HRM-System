@extends('layouts.app')

@section('title', 'Recruitment Report')
@section('page_title', 'Recruitment Report')
@section('breadcrumb', 'Insights / Reports / Recruitment')

@section('content')
    <div class="page-head">
        <div>
            <h2>Recruitment Analytics</h2>
            <p>Pipeline health, source effectiveness and time-to-hire signals.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('reports.index') }}" class="btn btn-light"><i class="fa-solid fa-arrow-left"></i> Analytics</a>
            <a href="{{ route('recruitment.applications.index') }}" class="btn btn-primary"><i class="fa-solid fa-file-signature"></i> Applications</a>
        </div>
    </div>

    <div class="stat-grid mb-4">
        <x-stat-card label="Open Roles" :value="number_format($stats['open'])" icon="fa-solid fa-briefcase" color="#2563eb" />
        <x-stat-card label="Applications" :value="number_format($stats['applications'])" icon="fa-solid fa-file-signature" color="#0891b2" />
        <x-stat-card label="Interviewing" :value="number_format($stats['interviewing'])" icon="fa-solid fa-comments" color="#d97706" />
        <x-stat-card label="Conversion" :value="number_format($stats['conversion'], 1).'%'" icon="fa-solid fa-user-check" color="#16a34a" :hint="$stats['hired'].' hired'" />
    </div>

    <div class="row g-3 mb-3">
        <div class="col-xl-5">
            <div class="card h-100">
                <div class="card-header"><h5>Pipeline by Stage</h5></div>
                <div class="card-body">
                    <div class="chart-box" style="height:260px">
                        <canvas data-chart="{{ json_encode([
                            'type' => 'doughnut',
                            'data' => [
                                'labels' => collect(\App\Models\JobApplication::STATUSES)->map(fn ($s) => ucfirst($s))->all(),
                                'datasets' => [[
                                    'data' => collect(\App\Models\JobApplication::STATUSES)->map(fn ($s) => (int) ($pipeline[$s] ?? 0))->all(),
                                    'backgroundColor' => ['#94a3b8', '#0891b2', '#d97706', '#2563eb', '#dc2626', '#16a34a'],
                                    'borderWidth' => 0,
                                ]],
                            ],
                        ]) }}"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-7">
            <div class="card h-100">
                <div class="card-header"><h5>Top Roles by Applications</h5></div>
                <div class="table-wrap">
                    <table class="table table-app">
                        <thead><tr><th>Role</th><th>Department</th><th>Applicants</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse ($jobs as $job)
                                <tr>
                                    <td><a href="{{ route('recruitment.jobs.show', $job) }}" class="cell-title text-decoration-none">{{ $job->title }}</a></td>
                                    <td>{{ $job->department?->name ?? '—' }}</td>
                                    <td><span class="badge badge-soft-primary">{{ $job->applications_count }}</span></td>
                                    <td><span class="badge badge-soft-{{ $job->statusColor() }}">{{ ucwords(str_replace('_', ' ', $job->status)) }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="table-empty">No job postings yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h5>Candidate Sources</h5></div>
        <div class="card-body">
            @php $maxSource = max($sources->max(), 1); @endphp
            <div class="row g-3">
                @forelse ($sources as $source => $total)
                    <div class="col-md-6 col-xl-4">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span style="font-size:.82rem">{{ $source ?: 'Unknown' }}</span>
                            <span class="badge badge-soft-secondary">{{ $total }}</span>
                        </div>
                        <div class="progress" style="height:7px"><div class="progress-bar" style="width:{{ round(($total / $maxSource) * 100) }}%"></div></div>
                    </div>
                @empty
                    <div class="col-12"><div class="table-empty py-3">No source data available.</div></div>
                @endforelse
            </div>
        </div>
    </div>
@endsection
