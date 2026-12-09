@extends('layouts.app')

@section('title', 'Apply for Leave')
@section('page_title', 'Apply for Leave')
@section('breadcrumb', 'Time & Leave / Apply')

@section('content')
    <div class="page-head">
        <div>
            <h2>New Leave Request</h2>
            <p>Submitting for <strong>{{ $employee->full_name }}</strong> &middot; {{ $employee->department?->name }}</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('me.leaves') }}" class="btn btn-light"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Please fix the following:</strong>
            <ul class="mb-0 mt-2">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header"><div><h5>Leave Details</h5><div class="card-subtitle">Select the type and dates for your request</div></div></div>
                <div class="card-body">
                    <form action="{{ route('leaves.store', request()->filled('employee') ? ['employee' => request('employee')] : []) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label required">Leave type</label>
                                <select name="leave_type_id" class="form-select" required>
                                    <option value="">Select a leave type</option>
                                    @foreach ($balances as $entry)
                                        <option value="{{ $entry['type']->id }}" @selected(old('leave_type_id') == $entry['type']->id)>
                                            {{ $entry['type']->name }} — {{ rtrim(rtrim(number_format($entry['balance']->available, 1), '0'), '.') }} day(s) available
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label required">Start date</label>
                                <input type="date" name="start_date" id="startDate" value="{{ old('start_date') }}" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label required">End date</label>
                                <input type="date" name="end_date" id="endDate" value="{{ old('end_date') }}" class="form-control" required>
                            </div>
                            @if ($allowHalfDay)
                                <div class="col-12">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="is_half_day" value="1" id="halfDay" @checked(old('is_half_day'))>
                                        <label class="form-check-label" for="halfDay">This is a half-day request (single day only)</label>
                                    </div>
                                </div>
                            @endif
                            <div class="col-12">
                                <label class="form-label required">Reason</label>
                                <textarea name="reason" rows="4" class="form-control" placeholder="Briefly explain the reason for this leave request…" required>{{ old('reason') }}</textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Supporting document</label>
                                <input type="file" name="attachment" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                                <div class="form-text">Optional — medical certificate or other supporting document (max 4 MB).</div>
                            </div>
                        </div>
                        <div class="form-actions">
                            <a href="{{ route('me.leaves') }}" class="btn btn-light">Cancel</a>
                            <button class="btn btn-primary"><i class="fa-solid fa-paper-plane"></i> Submit request</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><h5>Your Balances</h5></div>
                <div class="card-body py-2">
                    @foreach ($balances as $entry)
                        <div class="py-2 {{ ! $loop->last ? 'border-bottom' : '' }}" style="border-color:var(--hr-border)!important">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="d-flex align-items-center gap-2" style="font-size:.8rem">
                                    <span style="width:8px;height:8px;border-radius:50%;background:{{ $entry['type']->color }}"></span>
                                    {{ $entry['type']->name }}
                                </span>
                                <strong style="font-size:.8rem">{{ rtrim(rtrim(number_format($entry['balance']->available, 1), '0'), '.') }} / {{ rtrim(rtrim(number_format($entry['balance']->allocated, 1), '0'), '.') }}</strong>
                            </div>
                            <div class="progress" style="height:5px">
                                <div class="progress-bar" style="width:{{ $entry['balance']->allocated > 0 ? min(100, ($entry['balance']->used / $entry['balance']->allocated) * 100) : 0 }}%;background:{{ $entry['type']->color }}"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="card mt-3">
                <div class="card-body">
                    <h6 class="mb-2"><i class="fa-solid fa-circle-info text-primary me-2"></i>How approval works</h6>
                    <p class="mb-0" style="font-size:.78rem;color:var(--hr-muted)">Requests go to your reporting manager first, then to HR for final approval. You will be notified at every step.</p>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const halfDay = document.getElementById('halfDay');
        const startDate = document.getElementById('startDate');
        const endDate = document.getElementById('endDate');
        halfDay?.addEventListener('change', function () {
            if (this.checked && startDate.value) {
                endDate.value = startDate.value;
            }
            endDate.disabled = this.checked;
        });
        startDate?.addEventListener('change', function () {
            if (halfDay?.checked) endDate.value = this.value;
            if (endDate.value && endDate.value < this.value) endDate.value = this.value;
        });
    </script>
@endpush
