@extends('layouts.app')

@section('title', 'Leave Types')
@section('page_title', 'Leave Types')
@section('breadcrumb', 'Time & Leave / Leave Types')

@section('content')
    @php $u = auth()->user(); @endphp

    <div class="page-head">
        <div>
            <h2>Leave Policies</h2>
            <p>Define the leave categories, annual entitlements and carry-forward rules.</p>
        </div>
        <div class="page-actions">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addLeaveTypeModal"><i class="fa-solid fa-plus"></i> Add leave type</button>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><div><h5>Configured Leave Types</h5><div class="card-subtitle">{{ $types->count() }} type(s) available</div></div></div>
        <div class="table-wrap">
            <table class="table table-app">
                <thead>
                    <tr><th>Type</th><th>Days / Year</th><th>Paid</th><th>Approval</th><th>Carry Forward</th><th>Applications</th><th>Status</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                    @forelse ($types as $type)
                        <tr>
                            <td>
                                <span class="d-flex align-items-center gap-2">
                                    <span style="width:10px;height:10px;border-radius:50%;background:{{ $type->color }}"></span>
                                    <span>
                                        <span class="cell-title d-block">{{ $type->name }}</span>
                                        <span class="cell-sub">{{ $type->code }}</span>
                                    </span>
                                </span>
                            </td>
                            <td>{{ rtrim(rtrim(number_format($type->days_per_year, 1), '0'), '.') }}</td>
                            <td><span class="badge badge-soft-{{ $type->is_paid ? 'success' : 'secondary' }}">{{ $type->is_paid ? 'Paid' : 'Unpaid' }}</span></td>
                            <td>{{ $type->requires_approval ? 'Required' : 'Auto-approve' }}</td>
                            <td>{{ $type->carry_forward ? 'Yes, max '.$type->max_carry_forward : 'No' }}</td>
                            <td><span class="badge badge-soft-primary">{{ $type->applications_count }}</span></td>
                            <td><span class="badge badge-soft-{{ $type->is_active ? 'success' : 'secondary' }}">{{ $type->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td class="text-end">
                                <div class="dropdown">
                                    <button class="btn btn-icon btn-sm" data-bs-toggle="dropdown" aria-label="Actions"><i class="fa-solid fa-ellipsis-vertical"></i></button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li><button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#editLeaveType{{ $type->id }}"><i class="fa-solid fa-pen fa-fw"></i> Edit</button></li>
                                        <li>
                                            <form action="{{ route('leaves.types.destroy', $type) }}" method="POST" data-confirm="Deactivate {{ $type->name }}?">
                                                @csrf @method('DELETE')
                                                <button class="dropdown-item text-danger"><i class="fa-solid fa-power-off fa-fw"></i> Deactivate</button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="table-empty"><i class="fa-solid fa-tags"></i>No leave types configured.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="addLeaveTypeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <form action="{{ route('leaves.types.store') }}" method="POST" class="modal-content">
                @csrf
                <div class="modal-header"><h5 class="modal-title">Add Leave Type</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label required">Name</label><input type="text" name="name" class="form-control" required></div>
                        <div class="col-md-3"><label class="form-label required">Code</label><input type="text" name="code" class="form-control" maxlength="10" placeholder="AL" required></div>
                        <div class="col-md-3"><label class="form-label required">Colour</label><input type="color" name="color" value="#2563eb" class="form-control form-control-color w-100" required></div>
                        <div class="col-md-4"><label class="form-label required">Days per year</label><input type="number" name="days_per_year" value="0" min="0" max="365" step="0.5" class="form-control" required></div>
                        <div class="col-md-4"><label class="form-label">Max carry forward</label><input type="number" name="max_carry_forward" value="0" min="0" max="365" class="form-control"></div>
                        <div class="col-md-4 d-flex align-items-end">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" name="is_paid" value="1" id="isPaid" checked>
                                <label class="form-check-label" for="isPaid">Paid leave</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="requires_approval" value="1" id="requiresApproval" checked>
                                <label class="form-check-label" for="requiresApproval">Requires approval</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="carry_forward" value="1" id="carryForward">
                                <label class="form-check-label" for="carryForward">Allow carry forward</label>
                            </div>
                        </div>
                        <div class="col-12"><label class="form-label">Description</label><textarea name="description" rows="2" class="form-control"></textarea></div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Create leave type</button></div>
            </form>
        </div>
    </div>
@endsection

@push('modals')
    @foreach ($types as $type)
        <div class="modal fade" id="editLeaveType{{ $type->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <form action="{{ route('leaves.types.update', $type) }}" method="POST" class="modal-content">
                    @csrf @method('PUT')
                    <div class="modal-header"><h5 class="modal-title">Edit {{ $type->name }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label required">Name</label><input type="text" name="name" value="{{ $type->name }}" class="form-control" required></div>
                            <div class="col-md-3"><label class="form-label required">Code</label><input type="text" name="code" value="{{ $type->code }}" class="form-control" maxlength="10" required></div>
                            <div class="col-md-3"><label class="form-label required">Colour</label><input type="color" name="color" value="{{ $type->color }}" class="form-control form-control-color w-100" required></div>
                            <div class="col-md-4"><label class="form-label required">Days per year</label><input type="number" name="days_per_year" value="{{ $type->days_per_year }}" min="0" max="365" step="0.5" class="form-control" required></div>
                            <div class="col-md-4"><label class="form-label">Max carry forward</label><input type="number" name="max_carry_forward" value="{{ $type->max_carry_forward }}" min="0" max="365" class="form-control"></div>
                            <div class="col-md-4 d-flex align-items-end">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" name="is_paid" value="1" id="paid{{ $type->id }}" @checked($type->is_paid)>
                                    <label class="form-check-label" for="paid{{ $type->id }}">Paid leave</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="requires_approval" value="1" id="approval{{ $type->id }}" @checked($type->requires_approval)>
                                    <label class="form-check-label" for="approval{{ $type->id }}">Requires approval</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="carry_forward" value="1" id="carry{{ $type->id }}" @checked($type->carry_forward)>
                                    <label class="form-check-label" for="carry{{ $type->id }}">Allow carry forward</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="active{{ $type->id }}" @checked($type->is_active)>
                                    <label class="form-check-label" for="active{{ $type->id }}">Active</label>
                                </div>
                            </div>
                            <div class="col-12"><label class="form-label">Description</label><textarea name="description" rows="2" class="form-control">{{ $type->description }}</textarea></div>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save changes</button></div>
                </form>
            </div>
        </div>
    @endforeach
@endpush
