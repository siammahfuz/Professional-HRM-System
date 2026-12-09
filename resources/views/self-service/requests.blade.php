@extends('layouts.app')

@section('title', 'My HR Requests')
@section('page_title', 'My HR Requests')
@section('breadcrumb', 'Workspace / HR Requests')

@section('content')
    <div class="page-head">
        <div>
            <h2>HR Helpdesk</h2>
            <p>Raise requests about letters, payroll, benefits, equipment and more — and track their progress.</p>
        </div>
        <div class="page-actions">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createRequest"><i class="fa-solid fa-plus"></i> New request</button>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h5 class="mb-0">My Requests</h5></div>
        <div class="table-wrap">
            <table class="table table-app">
                <thead><tr><th>Request</th><th>Category</th><th>Priority</th><th>Submitted</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse ($requests as $hrRequest)
                        <tr>
                            <td>
                                <span class="cell-title d-block">{{ $hrRequest->subject }}</span>
                                <span class="cell-sub">{{ $hrRequest->request_no }}</span>
                            </td>
                            <td><span class="badge badge-soft-secondary">{{ $hrRequest->category }}</span></td>
                            <td><span class="badge badge-soft-{{ $hrRequest->priorityColor() }}">{{ ucfirst($hrRequest->priority) }}</span></td>
                            <td>{{ $hrRequest->created_at?->format('d M Y') }}</td>
                            <td><span class="badge badge-soft-{{ $hrRequest->statusColor() }}">{{ ucwords(str_replace('_', ' ', $hrRequest->status)) }}</span></td>
                            <td class="text-end">
                                @if (auth()->user()->hasPermission('requests.manage'))
                                    <a href="{{ route('hr-requests.show', $hrRequest) }}" class="btn btn-icon btn-sm" title="View"><i class="fa-regular fa-eye"></i></a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="table-empty"><i class="fa-solid fa-headset"></i>You have not raised any HR requests yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($requests->hasPages())
            <div class="px-3 py-2 border-top" style="border-color:var(--hr-border)!important">{{ $requests->links() }}</div>
        @endif
    </div>
@endsection

@push('modals')
    <div class="modal fade" id="createRequest" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('me.requests.store') }}" method="POST" class="modal-content">
                @csrf
                <div class="modal-header"><h5 class="modal-title">New HR Request</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-7">
                            <label class="form-label required">Category</label>
                            <select name="category" class="form-select" required>
                                <option value="">Select category</option>
                                @foreach (['Employment letter', 'Payroll', 'Benefits', 'Equipment', 'Training', 'IT support', 'Workplace', 'Other'] as $category)
                                    <option value="{{ $category }}" @selected(old('category') === $category)>{{ $category }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label required">Priority</label>
                            <select name="priority" class="form-select" required>
                                @foreach (['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('priority', 'normal') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12"><label class="form-label required">Subject</label><input type="text" name="subject" value="{{ old('subject') }}" class="form-control" maxlength="150" required></div>
                        <div class="col-12"><label class="form-label required">Description</label><textarea name="description" rows="4" class="form-control" maxlength="2000" placeholder="Provide all the details HR needs to help you…" required>{{ old('description') }}</textarea></div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary"><i class="fa-solid fa-paper-plane"></i> Submit request</button></div>
            </form>
        </div>
    </div>
@endpush
