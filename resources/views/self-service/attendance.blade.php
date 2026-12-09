@extends('layouts.app')

@section('title', 'My Attendance')
@section('page_title', 'My Attendance')
@section('breadcrumb', 'Workspace / My Attendance')

@section('content')
    <div class="page-head">
        <div>
            <h2>Attendance — {{ $month->format('F Y') }}</h2>
            <p>Your daily attendance log, worked hours and approved corrections.</p>
        </div>
        <div class="page-actions">
            @if (! $today?->check_in)
                <form action="{{ route('attendance.check-in') }}" method="POST">
                    @csrf
                    <button class="btn btn-primary"><i class="fa-solid fa-fingerprint"></i> Check in</button>
                </form>
            @elseif (! $today?->check_out)
                <form action="{{ route('attendance.check-out') }}" method="POST">
                    @csrf
                    <button class="btn btn-success"><i class="fa-solid fa-right-from-bracket"></i> Check out</button>
                </form>
            @else
                <span class="btn btn-light disabled"><i class="fa-solid fa-circle-check text-success"></i> Day complete</span>
            @endif
            @if ($today)
                <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#requestCorrection"><i class="fa-solid fa-pen-to-square"></i> Request correction</button>
            @endif
        </div>
    </div>

    <div class="stat-grid mb-4">
        <x-stat-card label="Present Days" :value="number_format($summary['present'])" icon="fa-solid fa-user-check" color="#16a34a" :hint="$summary['late'].' late arrivals'" />
        <x-stat-card label="Absent" :value="number_format($summary['absent'])" icon="fa-solid fa-user-xmark" color="#dc2626" />
        <x-stat-card label="Leave" :value="number_format($summary['leave'])" icon="fa-solid fa-umbrella-beach" color="#d97706" />
        <x-stat-card label="Worked / Overtime" :value="number_format($summary['worked'], 1).'h'" icon="fa-solid fa-clock" color="#0891b2" :hint="number_format($summary['overtime'], 1).'h overtime'" />
    </div>

    <div class="row g-3">
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header">
                    <form action="{{ route('me.attendance') }}" method="GET" class="d-flex flex-wrap gap-2 align-items-center w-100">
                        <h5 class="mb-0 me-auto">Daily Records</h5>
                        <input type="month" name="month" value="{{ $month->format('Y-m') }}" class="form-control form-control-sm" style="width:auto">
                        <button class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Go</button>
                    </form>
                </div>
                <div class="table-wrap">
                    <table class="table table-app">
                        <thead><tr><th>Date</th><th>Check In</th><th>Check Out</th><th>Worked</th><th>Late</th><th>Overtime</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse ($records as $record)
                                <tr>
                                    <td>
                                        <span class="cell-title d-block">{{ $record->date->format('d M Y') }}</span>
                                        <span class="cell-sub">{{ $record->date->format('l') }}</span>
                                    </td>
                                    <td>{{ $record->check_in_formatted }}</td>
                                    <td>{{ $record->check_out_formatted }}</td>
                                    <td>{{ $record->worked_hours }}</td>
                                    <td>{{ $record->late_minutes ? $record->late_minutes.'m' : '—' }}</td>
                                    <td>{{ $record->overtime_minutes ? round($record->overtime_minutes / 60, 1).'h' : '—' }}</td>
                                    <td>
                                        @php $color = match ($record->status) { 'present' => 'success', 'late' => 'warning', 'half_day' => 'info', 'absent' => 'danger', 'on_leave' => 'primary', default => 'secondary' }; @endphp
                                        <span class="badge badge-soft-{{ $color }}">{{ $record->status_label }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="table-empty"><i class="fa-solid fa-clock"></i>No attendance recorded for this month.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h5>Correction Requests</h5></div>
                <div class="card-body">
                    @forelse ($corrections as $correction)
                        <div class="{{ ! $loop->last ? 'mb-3 pb-3' : '' }}" @if (! $loop->last) style="border-bottom:1px solid var(--hr-border)" @endif>
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="cell-title" style="font-size:.82rem">{{ $correction->date->format('d M Y') }}</span>
                                @php $color = match ($correction->status) { 'approved' => 'success', 'rejected' => 'danger', default => 'warning' }; @endphp
                                <span class="badge badge-soft-{{ $color }}">{{ ucfirst($correction->status) }}</span>
                            </div>
                            <div class="cell-sub">
                                {{ $correction->requested_check_in ? 'In '.$correction->requested_check_in : '' }}
                                {{ $correction->requested_check_out ? '· Out '.$correction->requested_check_out : '' }}
                            </div>
                            <div class="cell-sub">{{ \Illuminate\Support\Str::limit($correction->reason, 60) }}</div>
                        </div>
                    @empty
                        <div class="table-empty py-3"><i class="fa-solid fa-clipboard-check"></i>No correction requests.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection

@push('modals')
    <div class="modal fade" id="requestCorrection" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('attendance.correction.store') }}" method="POST" class="modal-content">
                @csrf
                <div class="modal-header"><h5 class="modal-title">Request Attendance Correction</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12"><label class="form-label required">Date</label><input type="date" name="date" value="{{ now()->format('Y-m-d') }}" max="{{ now()->format('Y-m-d') }}" class="form-control" required></div>
                        <div class="col-6"><label class="form-label">Corrected check in</label><input type="time" name="requested_check_in" class="form-control"></div>
                        <div class="col-6"><label class="form-label">Corrected check out</label><input type="time" name="requested_check_out" class="form-control"></div>
                        <div class="col-12"><label class="form-label required">Reason</label><textarea name="reason" rows="3" class="form-control" maxlength="500" placeholder="Explain what needs correcting…" required></textarea></div>
                    </div>
                    <div class="form-text mt-2">Provide at least one corrected time. HR will review and approve.</div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary"><i class="fa-solid fa-paper-plane"></i> Submit request</button></div>
            </form>
        </div>
    </div>
@endpush
