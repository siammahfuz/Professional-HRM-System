@extends('layouts.app')

@section('title', 'Departments')
@section('page_title', 'Departments')
@section('breadcrumb', 'People / Departments')

@section('content')
    @php $u = auth()->user(); @endphp

    <div class="page-head">
        <div>
            <h2>Organisation Structure</h2>
            <p>Group your workforce into departments and assign accountable department heads.</p>
        </div>
        <div class="page-actions">
            @if ($u->hasPermission('departments.create'))
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addDepartmentModal">
                    <i class="fa-solid fa-plus"></i> Add department
                </button>
            @endif
        </div>
    </div>

    <div class="stat-grid mb-4">
        <x-stat-card label="Departments" :value="number_format($stats['departments'])" icon="fa-solid fa-sitemap" color="#2563eb" />
        <x-stat-card label="Active Employees" :value="number_format($stats['employees'])" icon="fa-solid fa-users" color="#16a34a" />
        <x-stat-card label="Designations" :value="number_format($stats['designations'])" icon="fa-solid fa-ranking-star" color="#0891b2" />
        <x-stat-card label="Unassigned" :value="number_format($stats['unassigned'])" icon="fa-solid fa-triangle-exclamation" color="#d97706" />
    </div>

    <div class="row g-3">
        @forelse ($departments as $department)
            <div class="col-md-6 col-xl-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-start gap-3 mb-3">
                            <span class="stat-icon" style="--stat-color:#2563eb;width:48px;height:48px"><i class="fa-solid fa-sitemap"></i></span>
                            <div class="flex-grow-1 min-w-0">
                                <h5 class="mb-1 text-truncate">{{ $department->name }}</h5>
                                <div class="cell-sub" style="font-size:.72rem">{{ $department->code }} &middot; {{ $department->designations_count }} designation(s)</div>
                            </div>
                            @if ($u->hasPermission('departments.update'))
                                <div class="dropdown">
                                    <button class="btn btn-icon btn-sm" data-bs-toggle="dropdown" aria-label="Actions"><i class="fa-solid fa-ellipsis-vertical"></i></button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li><button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#editDepartment{{ $department->id }}"><i class="fa-solid fa-pen fa-fw"></i> Edit</button></li>
                                        @if ($u->hasPermission('departments.delete'))
                                            <li>
                                                <form action="{{ route('departments.destroy', $department) }}" method="POST" data-confirm="Delete {{ $department->name }}?">
                                                    @csrf @method('DELETE')
                                                    <button class="dropdown-item text-danger"><i class="fa-solid fa-trash fa-fw"></i> Delete</button>
                                                </form>
                                            </li>
                                        @endif
                                    </ul>
                                </div>
                            @endif
                        </div>
                        <p class="mb-3" style="font-size:.8rem;color:var(--hr-muted);min-height:38px">{{ $department->description ?: 'No description provided for this department.' }}</p>
                        <div class="d-flex justify-content-between align-items-center pt-3" style="border-top:1px solid var(--hr-border)">
                            <div class="d-flex align-items-center gap-2">
                                @if ($department->head)
                                    <img src="{{ $department->head->photoUrl() }}" class="avatar avatar-sm" alt="">
                                    <span style="font-size:.76rem">{{ $department->head->full_name }}</span>
                                @else
                                    <span style="font-size:.76rem;color:var(--hr-muted)"><i class="fa-solid fa-user-slash me-1"></i>No head assigned</span>
                                @endif
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge badge-soft-{{ $department->is_active ? 'success' : 'secondary' }}">{{ $department->is_active ? 'Active' : 'Inactive' }}</span>
                                <span class="badge badge-soft-primary">{{ $department->employees_count }} staff</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12"><div class="card"><div class="table-empty"><i class="fa-solid fa-sitemap"></i>No departments created yet.</div></div></div>
        @endforelse
    </div>

    @if ($u->hasPermission('departments.create'))
        <div class="modal fade" id="addDepartmentModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form action="{{ route('departments.store') }}" method="POST" class="modal-content">
                    @csrf
                    <div class="modal-header"><h5 class="modal-title">Add Department</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <div class="mb-3"><label class="form-label required">Name</label><input type="text" name="name" class="form-control" required></div>
                        <div class="mb-3"><label class="form-label required">Code</label><input type="text" name="code" class="form-control" maxlength="10" placeholder="ENG" required></div>
                        <div class="mb-3">
                            <label class="form-label">Department head</label>
                            <select name="head_id" class="form-select">
                                <option value="">No head</option>
                                @foreach ($employees as $employee)
                                    <option value="{{ $employee->id }}">{{ $employee->full_name }} ({{ $employee->employee_code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-0"><label class="form-label">Description</label><textarea name="description" rows="3" class="form-control"></textarea></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Create department</button></div>
                </form>
            </div>
        </div>
    @endif
@endsection

@push('modals')
    @if (auth()->user()->hasPermission('departments.update'))
        @foreach ($departments as $department)
            <div class="modal fade" id="editDepartment{{ $department->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <form action="{{ route('departments.update', $department) }}" method="POST" class="modal-content">
                        @csrf @method('PUT')
                        <div class="modal-header"><h5 class="modal-title">Edit {{ $department->name }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                        <div class="modal-body">
                            <div class="mb-3"><label class="form-label required">Name</label><input type="text" name="name" value="{{ $department->name }}" class="form-control" required></div>
                            <div class="mb-3"><label class="form-label required">Code</label><input type="text" name="code" value="{{ $department->code }}" class="form-control" maxlength="10" required></div>
                            <div class="mb-3">
                                <label class="form-label">Department head</label>
                                <select name="head_id" class="form-select">
                                    <option value="">No head</option>
                                    @foreach ($employees as $employee)
                                        <option value="{{ $employee->id }}" @selected($department->head_id === $employee->id)>{{ $employee->full_name }} ({{ $employee->employee_code }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3"><label class="form-label">Description</label><textarea name="description" rows="3" class="form-control">{{ $department->description }}</textarea></div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="deptActive{{ $department->id }}" @checked($department->is_active)>
                                <label class="form-check-label" for="deptActive{{ $department->id }}">Department is active</label>
                            </div>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save changes</button></div>
                    </form>
                </div>
            </div>
        @endforeach
    @endif
@endpush
