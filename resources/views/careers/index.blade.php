@extends('layouts.public')

@section('title', 'Careers')
@section('content')
    <section class="public-hero">
        <div class="container">
            <span class="badge badge-soft-primary mb-3">We are hiring</span>
            <h1>Build your career where people come first.</h1>
            <p class="mt-3 mb-4">Join a team that invests in growth, wellbeing and meaningful work. Explore our open roles and find where you belong.</p>

            <form action="{{ route('careers.index') }}" method="GET" class="row g-2" style="max-width:760px">
                <div class="col-md-5">
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search role, location or keyword…">
                </div>
                <div class="col-md-3">
                    <select name="category" class="form-select">
                        <option value="">All categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="mode" class="form-select">
                        <option value="">Any mode</option>
                        @foreach (['onsite' => 'On-site', 'remote' => 'Remote', 'hybrid' => 'Hybrid'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('mode') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button class="btn btn-primary"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
                </div>
            </form>
        </div>
    </section>

    <section class="public-body">
        <div class="container">
            <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-4">
                <div>
                    <h2 class="mb-1">Open Positions</h2>
                    <p class="mb-0" style="color:var(--hr-muted);font-size:.88rem">{{ $jobs->total() }} {{ \Illuminate\Support\Str::plural('role', $jobs->total()) }} currently accepting applications.</p>
                </div>
                @if (request()->hasAny(['q', 'category', 'mode']))
                    <a href="{{ route('careers.index') }}" class="btn btn-light btn-sm"><i class="fa-solid fa-xmark"></i> Clear filters</a>
                @endif
            </div>

            <div class="row g-3">
                @forelse ($jobs as $job)
                    <div class="col-md-6 col-xl-4">
                        <div class="card job-tile">
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                                    <div>
                                        <h5 class="mb-1">{{ $job->title }}</h5>
                                        <div class="cell-sub">{{ $job->department?->name ?? 'General' }} · {{ $job->location }}</div>
                                    </div>
                                    <span class="badge badge-soft-{{ $job->work_mode === 'remote' ? 'info' : ($job->work_mode === 'hybrid' ? 'warning' : 'secondary') }}">{{ ucfirst($job->work_mode) }}</span>
                                </div>

                                <div class="d-flex flex-wrap gap-1 mb-3">
                                    <span class="chip"><i class="fa-solid fa-briefcase"></i> {{ ucwords(str_replace('_', ' ', $job->employment_type)) }}</span>
                                    <span class="chip"><i class="fa-solid fa-ranking-star"></i> {{ $job->experience_min ?? 0 }}–{{ $job->experience_max ?? '∞' }} yrs</span>
                                    @if ($job->category)
                                        <span class="chip"><i class="fa-solid fa-layer-group"></i> {{ $job->category->name }}</span>
                                    @endif
                                </div>

                                <p style="font-size:.84rem;color:var(--hr-muted)" class="mb-3">{{ \Illuminate\Support\Str::limit(strip_tags($job->description), 120) }}</p>

                                <div class="mt-auto d-flex align-items-center justify-content-between pt-2" style="border-top:1px solid var(--hr-border)">
                                    <span class="cell-sub">
                                        @if ($job->closing_date)
                                            <i class="fa-regular fa-calendar-xmark me-1"></i>Closes {{ $job->closing_date->format('d M') }}
                                        @else
                                            <i class="fa-regular fa-calendar me-1"></i>Open until filled
                                        @endif
                                    </span>
                                    <a href="{{ route('careers.show', $job) }}" class="btn btn-sm btn-primary">View role <i class="fa-solid fa-arrow-right"></i></a>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="card"><div class="table-empty py-5"><i class="fa-solid fa-briefcase"></i>No open roles match your search. Check back soon or clear your filters.</div></div>
                    </div>
                @endforelse
            </div>

            @if ($jobs->hasPages())
                <div class="mt-4">{{ $jobs->links() }}</div>
            @endif
        </div>
    </section>
@endsection
