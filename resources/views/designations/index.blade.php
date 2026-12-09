@extends('layouts.app')

@section('title', 'Designations')
@section('page_title', 'Designations')
@section('breadcrumb', 'People / Designations')

@section('content')
    @php $u = auth()->user(); @endphp

    <div class="page-head">
        <div>
            <h2>Job Titles & Levels</h2>
            <p>Maintain the designation catalogue used across the employee directory and recruitment.</p>
        </div>
        <div class="page-actions">
            @if ($u->hasPermission('designations.create'))
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addDesignationModal"><i class="fa-solid fa-plus"></i> Add designation</button>
            @endif
        </div>
    </div>

    <div class="stat-grid mb-4">
        <x-stat-card label="Designations" :value="number_format($stats['total'])" icon="fa-solid fa-ranking-star" color="#2563eb" />
        <x-stat-card label="Active" :value="number_format($stats['active'])" icon="fa-solid fa-circle-check" color="#16a34a" />
        <x-stat-card label="Employees Without Title" :value="number_format($stats['unassigned'])" icon="fa-solid fa-triangle-exclamation" color="#d97706" />
        <x-stat-card label="Departments" :value="number_format($departments->count())" icon="fa-solid fa-sitemap" color="#0891b2" />
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h5>All Designations</h5>
                <div class="card-subtitle">{{ $designations->count() }} title(s) in the catalogue</div>
            </div>
            <form action="{{ route('designations.index') }}" method="GET" class="ms-auto">
                <select name="department" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">All departments</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected(request('department') == $department->id)>{{ $department->name }}</option>
                    @endforeach
                </select>
            </form>
        </div>
        <div class="table-wrap">
            <table class="table table-app">
                <thead>
                    <tr><th>Title</th><th>Department</th><th>Level</th><th>Employees</th><th>Status</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                    @forelse ($designations as $designation)
                        <tr>
                            <td>
                                <span class="cell-title d-block">{{ $designation->title }}</span>
                                <span class="cell-sub">{{ $designation->description ?: '—' }}</span>
                            </td>
                            <td>{{ $designation->department?->name ?? '—' }}</td>
                            <td>{{ $designation->level ? ucwords(str_replace('_', ' ', $designation->level)) : '—' }}</td>
                            <td><span class="badge badge-soft-primary">{{ $designation->employees_count }}</span></td>
                            <td><span class="badge badge-soft-{{ $designation->is_active ? 'success' : 'secondary' }}">{{ $designation->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td class="text-end">
                                @if ($u->hasPermission('designations.update'))
                                    <div class="dropdown">
                                        <button class="btn btn-icon btn-sm" data-bs-toggle="dropdown" aria-label="Actions"><i class="fa-solid fa-ellipsis-vertical"></i></button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li><button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#editDesignation{{ $designation->id }}"><i class="fa-solid fa-pen fa-fw"></i> Edit</button></li>
                                            @if ($u->hasPermission('designations.delete'))
                                                <li>
                                                    <form action="{{ route('designations.destroy', $designation) }}" method="POST" data-confirm="Delete {{ $designation->title }}?">
                                                        @csrf @method('DELETE')
                                                        <button class="dropdown-item text-danger"><i class="fa-solid fa-trash fa-fw"></i> Delete</button>
                                                    </form>
                                                </li>
                                            @endif
                                        </ul>
                                    </div>
                                @else
                                    <span style="color:var(--hr-muted)">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="table-empty"><i class="fa-solid fa-ranking-star"></i>No designations found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($u->hasPermission('designations.create'))
        <div class="modal fade" id="addDesignationModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form action="{{ route('designations.store') }}" method="POST" class="modal-content">
                    @csrf
                    <div class="modal-header"><h5 class="modal-title">Add Designation</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <div class="mb-3"><label class="form-label required">Title</label><input type="text" name="title" class="form-control" required></div>
                        <div class="mb-3">
                            <label class="form-label required">Department</label>
                            <select name="department_id" class="form-select" required>
                                <option value="">Select department</option>
                                @foreach ($departments as $department)
                                    <option value="{{ $department->id }}">{{ $department->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Level</label>
                            <select name="level" class="form-select">
                                <option value="">Select level</option>
                                @foreach (['entry', 'junior', 'mid', 'senior', 'lead', 'manager', 'director', 'executive'] as $level)
                                    <option value="{{ $level }}">{{ ucfirst($level) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-0"><label class="form-label">Description</label><textarea name="description" rows="3" class="form-control"></textarea></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Create designation</button></div>
                </form>
            </div>
        </div>
    @endif
@endsection

@push('modals')
    @if (auth()->user()->hasPermission('designations.update'))
        @foreach ($designations as $designation)
            <div class="modal fade" id="editDesignation{{ $designation->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <form action="{{ route('designations.update', $designation) }}" method="POST" class="modal-content">
                        @csrf @method('PUT')
                        <div class="modal-header"><h5 class="modal-title">Edit {{ $designation->title }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                        <div class="modal-body">
                            <div class="mb-3"><label class="form-label required">Title</label><input type="text" name="title" value="{{ $designation->title }}" class="form-control" required></div>
                            <div class="mb-3">
                                <label class="form-label required">Department</label>
                                <select name="department_id" class="form-select" required>
                                    @foreach ($departments as $department)
                                        <option value="{{ $department->id }}" @selected($designation->department_id === $department->id)>{{ $department->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Level</label>
                                <select name="level" class="form-select">
                                    <option value="">Select level</option>
                                    @foreach (['entry', 'junior', 'mid', 'senior', 'lead', 'manager', 'director', 'executive'] as $level)
                                        <option value="{{ $level }}" @selected($designation->level === $level)>{{ ucfirst($level) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3"><label class="form-label">Description</label><textarea name="description" rows="3" class="form-control">{{ $designation->description }}</textarea></div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="desigActive{{ $designation->id }}" @checked($designation->is_active)>
                                <label class="form-check-label" for="desigActive{{ $designation->id }}">Designation is active</label>
                            </div>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save changes</button></div>
                    </form>
                </div>
            </div>
        @endforeach
    @endif
@endpush
