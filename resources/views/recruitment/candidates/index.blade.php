@extends('layouts.app')

@section('title', 'Candidates')
@section('page_title', 'Candidates')
@section('breadcrumb', 'Talent / Candidates')

@section('content')
    @php $u = auth()->user(); @endphp

    <div class="page-head">
        <div>
            <h2>Talent Pool</h2>
            <p>Every candidate who has applied or been sourced, with their full history in one profile.</p>
        </div>
        <div class="page-actions">
            @if ($u->hasPermission('recruitment.manage'))
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createCandidate"><i class="fa-solid fa-user-plus"></i> Add candidate</button>
            @endif
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <form action="{{ route('recruitment.candidates.index') }}" method="GET" class="d-flex flex-wrap gap-2 align-items-end w-100">
                <div class="search-field">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search name, email or skill…">
                </div>
                <select name="source" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">All sources</option>
                    @foreach ($sources as $source)
                        <option value="{{ $source }}" @selected(request('source') === $source)>{{ $source }}</option>
                    @endforeach
                </select>
                <select name="experience" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">Any experience</option>
                    @foreach ([1 => '1+ years', 3 => '3+ years', 5 => '5+ years', 10 => '10+ years'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('experience') == $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Filter</button>
                <a href="{{ route('recruitment.candidates.index') }}" class="btn btn-light btn-sm">Reset</a>
            </form>
        </div>
    </div>

    <div class="row g-3">
        @forelse ($candidates as $candidate)
            <div class="col-md-6 col-xl-4">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex align-items-start gap-2 mb-2">
                            <span class="avatar avatar-md avatar-initials">{{ str($candidate->full_name)->substr(0, 2)->upper() }}</span>
                            <div class="flex-grow-1 min-w-0">
                                <a href="{{ route('recruitment.candidates.show', $candidate) }}" class="cell-title text-decoration-none d-block">{{ $candidate->full_name }}</a>
                                <span class="cell-sub">{{ $candidate->current_designation ?? 'Candidate' }}{{ $candidate->current_company ? ' · '.$candidate->current_company : '' }}</span>
                            </div>
                            @if ($candidate->source)
                                <span class="badge badge-soft-secondary">{{ $candidate->source }}</span>
                            @endif
                        </div>
                        <div class="d-flex flex-wrap gap-1 mb-2">
                            <span class="chip"><i class="fa-solid fa-briefcase"></i> {{ $candidate->experience_years ?? 0 }} yrs</span>
                            <span class="chip"><i class="fa-solid fa-file-signature"></i> {{ $candidate->applications_count }} {{ \Illuminate\Support\Str::plural('application', $candidate->applications_count) }}</span>
                            @if ($candidate->expected_salary)
                                <span class="chip"><i class="fa-solid fa-money-bill-wave"></i> {{ number_format($candidate->expected_salary) }}</span>
                            @endif
                        </div>
                        <div class="cell-sub mb-3"><i class="fa-regular fa-envelope me-1"></i>{{ $candidate->email }}</div>
                        <div class="mt-auto d-flex gap-1 pt-2" style="border-top:1px solid var(--hr-border)">
                            <a href="{{ route('recruitment.candidates.show', $candidate) }}" class="btn btn-sm btn-light flex-grow-1"><i class="fa-regular fa-eye"></i> Profile</a>
                            @if ($candidate->resumeUrl())
                                <a href="{{ $candidate->resumeUrl() }}" target="_blank" class="btn btn-sm btn-light" title="Resume"><i class="fa-solid fa-file-pdf"></i></a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12"><div class="card"><div class="table-empty"><i class="fa-solid fa-user-tie"></i>No candidates found. Add your first candidate or wait for website applications.</div></div></div>
        @endforelse
    </div>

    @if ($candidates->hasPages())
        <div class="mt-3">{{ $candidates->links() }}</div>
    @endif
@endsection

@push('modals')
    @if (auth()->user()->hasPermission('recruitment.manage'))
        <div class="modal fade" id="createCandidate" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
                <form action="{{ route('recruitment.candidates.store') }}" method="POST" enctype="multipart/form-data" class="modal-content">
                    @csrf
                    <div class="modal-header"><h5 class="modal-title">Add Candidate</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        @include('recruitment.candidates._fields', ['candidate' => null])
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary"><i class="fa-solid fa-user-plus"></i> Save candidate</button></div>
                </form>
            </div>
        </div>
    @endif
@endpush
