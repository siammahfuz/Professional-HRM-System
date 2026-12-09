@extends('layouts.app')

@section('title', 'HR Request')
@section('page_title', 'HR Request')
@section('breadcrumb', 'Workplace / HR Requests / Details')

@section('content')
    @php $u = auth()->user(); @endphp

    <div class="page-head">
        <div>
            <h2>{{ $hrRequest->subject }}</h2>
            <p>{{ $hrRequest->request_no }} &middot; {{ $hrRequest->category }} &middot; submitted {{ $hrRequest->created_at->format('d M Y, h:i A') }}</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('hr-requests.index') }}" class="btn btn-light"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header">
                    <div class="d-flex align-items-center gap-3 w-100">
                        <img src="{{ $hrRequest->employee?->photoUrl() }}" class="avatar avatar-lg" alt="">
                        <div class="flex-grow-1">
                            <h5 class="mb-0">{{ $hrRequest->employee?->full_name }}</h5>
                            <div class="card-subtitle">{{ $hrRequest->employee?->employee_code }} &middot; {{ $hrRequest->employee?->department?->name }}</div>
                        </div>
                        <span class="badge badge-soft-{{ $hrRequest->statusColor() }}">{{ ucwords(str_replace('_', ' ', $hrRequest->status)) }}</span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <span class="badge badge-soft-{{ $hrRequest->priorityColor() }}">{{ ucfirst($hrRequest->priority) }} priority</span>
                        <span class="badge badge-soft-secondary">{{ $hrRequest->category }}</span>
                        @if ($hrRequest->resolved_at)
                            <span class="badge badge-soft-success">Resolved {{ $hrRequest->resolved_at->format('d M Y') }}</span>
                        @endif
                    </div>
                    <h6>Description</h6>
                    <p style="color:var(--hr-muted);white-space:pre-line">{{ $hrRequest->description }}</p>

                    @if ($hrRequest->response)
                        <hr>
                        <h6><i class="fa-solid fa-reply text-primary me-2"></i>HR Response</h6>
                        <p class="mb-0" style="white-space:pre-line">{{ $hrRequest->response }}</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            @if ($u->hasPermission('requests.manage'))
                <div class="card mb-3">
                    <div class="card-header"><h5>Update Request</h5></div>
                    <div class="card-body">
                        <form action="{{ route('hr-requests.update', $hrRequest) }}" method="POST">
                            @csrf @method('PUT')
                            <div class="mb-3">
                                <label class="form-label required">Status</label>
                                <select name="status" class="form-select" required>
                                    @foreach (['open' => 'Open', 'in_progress' => 'In progress', 'resolved' => 'Resolved', 'closed' => 'Closed'] as $value => $label)
                                        <option value="{{ $value }}" @selected($hrRequest->status === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label required">Priority</label>
                                <select name="priority" class="form-select" required>
                                    @foreach (['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'] as $value => $label)
                                        <option value="{{ $value }}" @selected($hrRequest->priority === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Assign to</label>
                                <select name="assigned_to" class="form-select">
                                    <option value="">Unassigned</option>
                                    @foreach (\App\Models\User::whereIn('role_id', \App\Models\Role::whereIn('slug', ['super_admin', 'hr_manager', 'hr_executive'])->pluck('id'))->orderBy('name')->get() as $agent)
                                        <option value="{{ $agent->id }}" @selected($hrRequest->assigned_to === $agent->id)>{{ $agent->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Response to employee</label>
                                <textarea name="response" rows="4" class="form-control" maxlength="3000">{{ $hrRequest->response }}</textarea>
                            </div>
                            <button class="btn btn-primary w-100"><i class="fa-solid fa-floppy-disk"></i> Save & notify</button>
                        </form>
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-header"><h5>Request Info</h5></div>
                <div class="card-body">
                    <div class="detail-list">
                        <div class="detail-item"><i class="fa-solid fa-hashtag"></i><div><div class="label">Request no</div><div class="value">{{ $hrRequest->request_no }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-layer-group"></i><div><div class="label">Category</div><div class="value">{{ $hrRequest->category }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-user-tie"></i><div><div class="label">Assigned to</div><div class="value">{{ $hrRequest->assignee?->name ?? 'Unassigned' }}</div></div></div>
                        <div class="detail-item"><i class="fa-regular fa-calendar"></i><div><div class="label">Submitted</div><div class="value">{{ $hrRequest->created_at->format('d M Y, h:i A') }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-clock"></i><div><div class="label">Last updated</div><div class="value">{{ $hrRequest->updated_at->diffForHumans() }}</div></div></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
