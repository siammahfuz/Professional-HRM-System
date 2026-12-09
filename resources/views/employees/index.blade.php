@extends('layouts.app')

@section('title', 'Employees')
@section('page_title', 'Employee Directory')
@section('breadcrumb', 'People / Employees')

@section('content')
    <div class="page-head">
        <div>
            <h2>Employee Directory</h2>
            <p>Manage your people, their roles, reporting lines and employment records.</p>
        </div>
        <div class="page-actions">
            @if (auth()->user()->hasPermission('employees.create'))
                <a href="{{ route('employees.create') }}" class="btn btn-primary"><i class="fa-solid fa-user-plus"></i> Add employee</a>
            @endif
        </div>
    </div>

    <div class="stat-grid mb-4">
        <x-stat-card label="Total Employees" :value="number_format($stats['total'])" icon="fa-solid fa-users" color="#2563eb" />
        <x-stat-card label="Active" :value="number_format($stats['active'])" icon="fa-solid fa-user-check" color="#16a34a" />
        <x-stat-card label="On Leave" :value="number_format($stats['on_leave'])" icon="fa-solid fa-umbrella-beach" color="#d97706" />
        <x-stat-card label="Departments" :value="number_format($stats['departments'])" icon="fa-solid fa-sitemap" color="#0891b2" />
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h5>All Employees</h5>
                <div class="card-subtitle">{{ $employees->total() }} record(s) found</div>
            </div>
            <form action="{{ route('employees.index') }}" method="GET" class="d-flex gap-2 ms-auto flex-wrap">
                <div class="search-field">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search name, ID, email…">
                </div>
                <select name="department" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">All departments</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected(request('department') == $department->id)>{{ $department->name }}</option>
                    @endforeach
                </select>
                <select name="designation" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">All designations</option>
                    @foreach ($designations as $designation)
                        <option value="{{ $designation->id }}" @selected(request('designation') == $designation->id)>{{ $designation->title }}</option>
                    @endforeach
                </select>
                <select name="status" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">All statuses</option>
                    @foreach (['active', 'probation', 'on_leave', 'resigned', 'terminated'] as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucwords(str_replace('_', ' ', $status)) }}</option>
                    @endforeach
                </select>
                <select name="sort" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="latest" @selected(request('sort', 'latest') === 'latest')>Newest first</option>
                    <option value="oldest" @selected(request('sort') === 'oldest')>Oldest first</option>
                    <option value="name" @selected(request('sort') === 'name')>Name A–Z</option>
                </select>
                <a href="{{ route('employees.index') }}" class="btn btn-light btn-sm" title="Reset filters"><i class="fa-solid fa-rotate-left"></i></a>
            </form>
        </div>
        <div class="table-wrap">
            <table class="table table-app">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Department</th>
                        <th>Designation</th>
                        <th>Type</th>
                        <th>Joined</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($employees as $employee)
                        @php
                            $statusColor = match ($employee->status) {
                                'active' => 'success',
                                'probation' => 'info',
                                'on_leave' => 'warning',
                                'resigned' => 'secondary',
                                default => 'danger',
                            };
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('employees.show', $employee) }}" class="d-flex align-items-center gap-2 text-decoration-none">
                                    <img src="{{ $employee->photoUrl() }}" class="avatar avatar-md" alt="">
                                    <span>
                                        <span class="cell-title d-block">{{ $employee->full_name }}</span>
                                        <span class="cell-sub">{{ $employee->employee_code }} · {{ $employee->email }}</span>
                                    </span>
                                </a>
                            </td>
                            <td>{{ $employee->department?->name ?? '—' }}</td>
                            <td>{{ $employee->designation?->title ?? '—' }}</td>
                            <td><span class="badge badge-soft-secondary">{{ ucwords(str_replace('_', ' ', $employee->employment_type)) }}</span></td>
                            <td>{{ $employee->joining_date?->format('d M Y') }}</td>
                            <td><span class="badge badge-soft-{{ $statusColor }}">{{ ucwords(str_replace('_', ' ', $employee->status)) }}</span></td>
                            <td class="text-end">
                                <div class="dropdown">
                                    <button class="btn btn-icon" data-bs-toggle="dropdown" aria-label="Actions"><i class="fa-solid fa-ellipsis-vertical"></i></button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li><a class="dropdown-item" href="{{ route('employees.show', $employee) }}"><i class="fa-regular fa-eye fa-fw"></i> View profile</a></li>
                                        @if (auth()->user()->hasPermission('employees.update'))
                                            <li><a class="dropdown-item" href="{{ route('employees.edit', $employee) }}"><i class="fa-solid fa-pen fa-fw"></i> Edit</a></li>
                                            <li>
                                                <form action="{{ route('employees.archive', $employee) }}" method="POST" data-confirm="Archive {{ $employee->full_name }}? Their record will be hidden from the directory.">
                                                    @csrf
                                                    <button type="submit" class="dropdown-item text-danger"><i class="fa-solid fa-box-archive fa-fw"></i> Archive</button>
                                                </form>
                                            </li>
                                        @endif
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="table-empty">
                                <i class="fa-regular fa-users"></i>
                                No employees match your filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($employees->hasPages())
            <div class="px-3 py-2 border-top" style="border-color:var(--hr-border)!important">{{ $employees->links() }}</div>
        @endif
    </div>
@endsection
