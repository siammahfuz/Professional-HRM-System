@extends('layouts.public')

@section('title', $job->title)
@section('content')
    <section class="public-hero" style="padding:3.4rem 0 3rem">
        <div class="container">
            <a href="{{ route('careers.index') }}" class="public-link d-inline-flex align-items-center gap-2 mb-3"><i class="fa-solid fa-arrow-left"></i> All open roles</a>
            <h1>{{ $job->title }}</h1>
            <div class="d-flex flex-wrap gap-2 mt-3">
                <span class="chip"><i class="fa-solid fa-sitemap"></i> {{ $job->department?->name ?? 'General' }}</span>
                <span class="chip"><i class="fa-solid fa-location-dot"></i> {{ $job->location }}</span>
                <span class="chip"><i class="fa-solid fa-briefcase"></i> {{ ucwords(str_replace('_', ' ', $job->employment_type)) }}</span>
                <span class="chip"><i class="fa-solid fa-house-laptop"></i> {{ ucfirst($job->work_mode) }}</span>
                <span class="chip"><i class="fa-solid fa-ranking-star"></i> {{ $job->experience_min ?? 0 }}–{{ $job->experience_max ?? '∞' }} yrs</span>
            </div>
        </div>
    </section>

    <section class="public-body">
        <div class="container">
            @if (session('success'))
                <div class="alert alert-success"><i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}</div>
            @endif
            @if (session('warning'))
                <div class="alert alert-warning"><i class="fa-solid fa-triangle-exclamation me-2"></i>{{ session('warning') }}</div>
            @endif

            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="card mb-3">
                        <div class="card-header"><h5>About the role</h5></div>
                        <div class="card-body">
                            <div style="white-space:pre-line;color:var(--hr-ink)">{{ $job->description }}</div>

                            @if ($job->responsibilities)
                                <hr>
                                <h6>Responsibilities</h6>
                                <div style="white-space:pre-line;color:var(--hr-muted)">{{ $job->responsibilities }}</div>
                            @endif
                            @if ($job->requirements)
                                <hr>
                                <h6>Requirements</h6>
                                <div style="white-space:pre-line;color:var(--hr-muted)">{{ $job->requirements }}</div>
                            @endif
                        </div>
                    </div>

                    @if ($related->count())
                        <div class="card">
                            <div class="card-header"><h5>Similar roles</h5></div>
                            <div class="card-body">
                                @foreach ($related as $item)
                                    <div class="d-flex align-items-center justify-content-between {{ ! $loop->last ? 'mb-3 pb-3' : '' }}" @if (! $loop->last) style="border-bottom:1px solid var(--hr-border)" @endif>
                                        <div>
                                            <a href="{{ route('careers.show', $item) }}" class="cell-title text-decoration-none d-block">{{ $item->title }}</a>
                                            <span class="cell-sub">{{ $item->department?->name }} · {{ $item->location }}</span>
                                        </div>
                                        <a href="{{ route('careers.show', $item) }}" class="btn btn-sm btn-light">View</a>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <div class="col-lg-5">
                    <div class="card mb-3">
                        <div class="card-header"><h5>Role summary</h5></div>
                        <div class="card-body">
                            <div class="detail-list">
                                <div class="detail-item"><i class="fa-solid fa-layer-group"></i><div><div class="label">Category</div><div class="value">{{ $job->category?->name ?? 'General' }}</div></div></div>
                                <div class="detail-item"><i class="fa-solid fa-user-group"></i><div><div class="label">Vacancies</div><div class="value">{{ $job->vacancies }}</div></div></div>
                                <div class="detail-item"><i class="fa-solid fa-money-bill-wave"></i><div><div class="label">Compensation</div><div class="value">{{ $job->salary_min ? number_format($job->salary_min).' – '.number_format($job->salary_max ?? $job->salary_min) : 'Competitive' }}</div></div></div>
                                <div class="detail-item"><i class="fa-regular fa-calendar"></i><div><div class="label">Posted</div><div class="value">{{ $job->posted_date?->format('d M Y') ?? 'Recently' }}</div></div></div>
                                <div class="detail-item"><i class="fa-regular fa-calendar-xmark"></i><div><div class="label">Application deadline</div><div class="value">{{ $job->closing_date?->format('d M Y') ?? 'Open until filled' }}</div></div></div>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header"><h5>Apply for this role</h5></div>
                        <div class="card-body">
                            <form action="{{ route('careers.apply', $job) }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label required">First name</label>
                                        <input type="text" name="first_name" value="{{ old('first_name') }}" class="form-control" maxlength="80" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label required">Last name</label>
                                        <input type="text" name="last_name" value="{{ old('last_name') }}" class="form-control" maxlength="80" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label required">Email</label>
                                        <input type="email" name="email" value="{{ old('email') }}" class="form-control" maxlength="150" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label required">Phone</label>
                                        <input type="text" name="phone" value="{{ old('phone') }}" class="form-control" maxlength="30" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Current company</label>
                                        <input type="text" name="current_company" value="{{ old('current_company') }}" class="form-control" maxlength="120">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Current designation</label>
                                        <input type="text" name="current_designation" value="{{ old('current_designation') }}" class="form-control" maxlength="120">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Experience (yrs)</label>
                                        <input type="number" step="0.5" name="experience_years" value="{{ old('experience_years') }}" class="form-control" min="0" max="60">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Expected salary</label>
                                        <input type="number" step="0.01" name="expected_salary" value="{{ old('expected_salary') }}" class="form-control" min="0">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Notice period</label>
                                        <input type="text" name="notice_period" value="{{ old('notice_period') }}" class="form-control" maxlength="40" placeholder="e.g. 30 days">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Skills</label>
                                        <textarea name="skills" rows="2" class="form-control" maxlength="1000" placeholder="Comma separated skills">{{ old('skills') }}</textarea>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Cover letter</label>
                                        <textarea name="cover_letter" rows="3" class="form-control" maxlength="4000" placeholder="Tell us why you're a great fit…">{{ old('cover_letter') }}</textarea>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label required">Resume (PDF/DOC, max 5MB)</label>
                                        <input type="file" name="resume" class="form-control" accept=".pdf,.doc,.docx" required>
                                    </div>
                                    <div class="col-12">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="consent" value="1" id="consent" required>
                                            <label class="form-check-label" for="consent" style="font-size:.8rem">I consent to the processing of my application data for recruitment purposes.</label>
                                        </div>
                                    </div>
                                    <div class="col-12 d-grid">
                                        <button class="btn btn-primary"><i class="fa-solid fa-paper-plane"></i> Submit application</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
