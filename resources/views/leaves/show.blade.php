@extends('layouts.app')

@section('title', 'Leave Application')
@section('page_title', 'Leave Application')
@section('breadcrumb', 'Time & Leave / Requests / Details')

@section('content')
    @php
        $u = auth()->user();
        $leave->loadMissing(['employee.department', 'employee.designation', 'leaveType', 'approvals.approver', 'currentApprover']);
        $canApprove = $u->hasPermission('leave.approve')
            && (($leave->status === 'pending' && $leave->current_approver_id === $u->id) || ($leave->status === 'manager_approved' && $u->isHr()));
        $canManage = $u->hasPermission('leave.manage') || $leave->employee?->user_id === $u->id;
    @endphp

    <div class="page-head">
        <div>
            <h2>{{ $leave->application_no }}</h2>
            <p>{{ $leave->leaveType?->name }} request submitted {{ $leave->created_at->format('d M Y, h:i A') }}</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('leaves.index') }}" class="btn btn-light"><i class="fa-solid fa-arrow-left"></i> Back</a>
            @if ($canManage && in_array($leave->status, ['pending', 'manager_approved'], true))
                <form action="{{ route('leaves.cancel', $leave) }}" method="POST" data-confirm="Cancel this leave request?">
                    @csrf
                    <button class="btn btn-outline-danger"><i class="fa-solid fa-ban"></i> Cancel request</button>
                </form>
            @endif
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header">
                    <div class="d-flex align-items-center gap-3 w-100">
                        <img src="{{ $leave->employee?->photoUrl() }}" class="avatar avatar-lg" alt="">
                        <div class="flex-grow-1">
                            <h5 class="mb-0">{{ $leave->employee?->full_name }}</h5>
                            <div class="card-subtitle">{{ $leave->employee?->designation?->title }} &middot; {{ $leave->employee?->department?->name }}</div>
                        </div>
                        <span class="badge badge-soft-{{ $leave->statusColor() }}">{{ $leave->status_label }}</span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-3 mb-4">
                        <div class="col-sm-3">
                            <div style="font-size:.7rem;text-transform:uppercase;letter-spacing:.05em;color:var(--hr-muted)">Leave type</div>
                            <div class="fw-semibold mt-1"><span class="badge" style="background:{{ $leave->leaveType?->color }}1a;color:{{ $leave->leaveType?->color }}">{{ $leave->leaveType?->name }}</span></div>
                        </div>
                        <div class="col-sm-3">
                            <div style="font-size:.7rem;text-transform:uppercase;letter-spacing:.05em;color:var(--hr-muted)">From</div>
                            <div class="fw-semibold mt-1">{{ $leave->start_date->format('d M Y') }}</div>
                        </div>
                        <div class="col-sm-3">
                            <div style="font-size:.7rem;text-transform:uppercase;letter-spacing:.05em;color:var(--hr-muted)">To</div>
                            <div class="fw-semibold mt-1">{{ $leave->end_date->format('d M Y') }}</div>
                        </div>
                        <div class="col-sm-3">
                            <div style="font-size:.7rem;text-transform:uppercase;letter-spacing:.05em;color:var(--hr-muted)">Total days</div>
                            <div class="fw-semibold mt-1">{{ rtrim(rtrim(number_format($leave->total_days, 1), '0'), '.') }}{{ $leave->is_half_day ? ' (half day)' : '' }}</div>
                        </div>
                    </div>

                    <h6>Reason</h6>
                    <p style="color:var(--hr-muted)">{{ $leave->reason }}</p>

                    @if ($leave->attachment)
                        <a href="{{ asset('storage/'.$leave->attachment) }}" target="_blank" class="btn btn-light btn-sm"><i class="fa-solid fa-paperclip"></i> View attachment</a>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5>Approval Timeline</h5></div>
                <div class="card-body">
                    <div class="timeline">
                        <div class="timeline-item">
                            <div class="timeline-date">{{ $leave->created_at->format('d M Y, h:i A') }}</div>
                            <div class="timeline-title">Request submitted</div>
                            <div class="timeline-desc">Applied by {{ $leave->employee?->full_name }}</div>
                        </div>
                        @foreach ($leave->approvals as $approval)
                            <div class="timeline-item">
                                <div class="timeline-date">{{ $approval->created_at->format('d M Y, h:i A') }}</div>
                                <div class="timeline-title">{{ $approval->approver?->name ?? 'System' }} — {{ ucwords(str_replace('_', ' ', $approval->action ?? $approval->status ?? 'action')) }}</div>
                                <div class="timeline-desc">{{ $approval->comment ?: 'No comment provided.' }}</div>
                            </div>
                        @endforeach
                        @if ($leave->status === 'approved')
                            <div class="timeline-item">
                                <div class="timeline-date">{{ $leave->hr_action_at?->format('d M Y, h:i A') }}</div>
                                <div class="timeline-title">Leave approved</div>
                                <div class="timeline-desc">Attendance has been updated for the approved dates.</div>
                            </div>
                        @elseif ($leave->status === 'rejected')
                            <div class="timeline-item">
                                <div class="timeline-date">{{ ($leave->hr_action_at ?? $leave->manager_action_at)?->format('d M Y, h:i A') }}</div>
                                <div class="timeline-title">Request rejected</div>
                                <div class="timeline-desc">{{ $leave->hr_comment ?? $leave->manager_comment ?? 'No reason provided.' }}</div>
                            </div>
                        @elseif ($leave->status === 'cancelled')
                            <div class="timeline-item">
                                <div class="timeline-date">{{ $leave->updated_at->format('d M Y, h:i A') }}</div>
                                <div class="timeline-title">Request cancelled</div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header"><h5>Current Status</h5></div>
                <div class="card-body">
                    <div class="text-center py-3">
                        <span class="badge badge-soft-{{ $leave->statusColor() }} mb-2" style="font-size:.8rem;padding:.5em .9em">{{ $leave->status_label }}</span>
                        @if ($leave->currentApprover)
                            <p class="mb-0" style="font-size:.8rem;color:var(--hr-muted)">Awaiting action from<br><strong>{{ $leave->currentApprover->name }}</strong></p>
                        @elseif ($leave->status === 'approved')
                            <p class="mb-0" style="font-size:.8rem;color:var(--hr-muted)">Fully approved. Enjoy your time off!</p>
                        @endif
                    </div>
                    @if ($canApprove)
                        <hr>
                        <form action="{{ route('leaves.' . ($leave->status === 'pending' ? 'manager-approve' : 'hr-approve'), $leave) }}" method="POST" class="mb-2">
                            @csrf
                            <label class="form-label">Comment (optional)</label>
                            <textarea name="comment" rows="2" class="form-control mb-2" placeholder="Add a note…"></textarea>
                            <button class="btn btn-success w-100"><i class="fa-solid fa-check"></i> Approve request</button>
                        </form>
                        <form action="{{ route('leaves.reject', $leave) }}" method="POST">
                            @csrf
                            <label class="form-label required">Rejection reason</label>
                            <textarea name="comment" rows="2" class="form-control mb-2" required></textarea>
                            <button class="btn btn-outline-danger w-100"><i class="fa-solid fa-xmark"></i> Reject request</button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5>Employee Balance</h5></div>
                <div class="card-body">
                    @php
                        $balance = $leave->employee?->leaveBalances
                            ? $leave->employee->leaveBalances->firstWhere(fn ($b) => $b->leave_type_id === $leave->leave_type_id && (int) $b->year === (int) $leave->start_date->year)
                            : null;
                    @endphp
                    @if ($balance)
                        <div class="d-flex justify-content-between mb-1" style="font-size:.8rem"><span>Available</span><strong>{{ rtrim(rtrim(number_format($balance->available, 1), '0'), '.') }} day(s)</strong></div>
                        <div class="progress mb-3" style="height:6px">
                            <div class="progress-bar" style="width:{{ $balance->allocated > 0 ? min(100, ($balance->used / $balance->allocated) * 100) : 0 }}%"></div>
                        </div>
                        <div class="d-flex justify-content-between" style="font-size:.76rem;color:var(--hr-muted)"><span>Allocated: {{ $balance->allocated }}</span><span>Used: {{ $balance->used }}</span></div>
                    @else
                        <p class="mb-0" style="font-size:.8rem;color:var(--hr-muted)">No balance record found for this leave type.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
