@extends('layouts.app')

@section('title', 'Users')
@section('page_title', 'User Accounts')
@section('breadcrumb', 'Administration / Users')

@section('content')
    @php $u = auth()->user(); @endphp

    <div class="page-head">
        <div>
            <h2>System Users</h2>
            <p>Manage login accounts, assign roles and control access to Atlas HR.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('roles.index') }}" class="btn btn-light"><i class="fa-solid fa-shield-halved"></i> Roles &amp; permissions</a>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createUser"><i class="fa-solid fa-user-plus"></i> New user</button>
        </div>
    </div>

    <div class="stat-grid mb-4">
        <x-stat-card label="Total Users" :value="number_format($stats['total'])" icon="fa-solid fa-user-gear" color="#2563eb" />
        <x-stat-card label="Active" :value="number_format($stats['active'])" icon="fa-solid fa-user-check" color="#16a34a" />
        <x-stat-card label="Inactive" :value="number_format($stats['inactive'])" icon="fa-solid fa-user-slash" color="#dc2626" />
        <x-stat-card label="Never Logged In" :value="number_format($stats['never_logged_in'])" icon="fa-solid fa-clock" color="#d97706" />
    </div>

    <div class="card">
        <div class="card-header">
            <form action="{{ route('users.index') }}" method="GET" class="d-flex flex-wrap gap-2 align-items-end w-100">
                <div class="search-field">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search name or email…">
                </div>
                <select name="role" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">All roles</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->id }}" @selected(request('role') == $role->id)>{{ $role->name }}</option>
                    @endforeach
                </select>
                <select name="status" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">All statuses</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                </select>
                <button class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Filter</button>
                <a href="{{ route('users.index') }}" class="btn btn-light btn-sm">Reset</a>
            </form>
        </div>
        <div class="table-wrap">
            <table class="table table-app">
                <thead><tr><th>User</th><th>Role</th><th>Linked Employee</th><th>Last Login</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ $user->avatarUrl() }}" class="avatar avatar-sm" alt="">
                                    <span>
                                        <span class="cell-title d-block">{{ $user->name }} @if ($user->id === $u->id)<span class="badge badge-soft-primary" style="font-size:.58rem">You</span>@endif</span>
                                        <span class="cell-sub">{{ $user->email }}</span>
                                    </span>
                                </div>
                            </td>
                            <td><span class="badge badge-soft-primary">{{ $user->role?->name ?? 'No role' }}</span></td>
                            <td>
                                @if ($user->employee)
                                    <a href="{{ route('employees.show', $user->employee) }}" class="cell-title text-decoration-none d-block">{{ $user->employee->full_name }}</a>
                                    <span class="cell-sub">{{ $user->employee->employee_code }}</span>
                                @else
                                    <span class="cell-sub">Not linked</span>
                                @endif
                            </td>
                            <td>{{ $user->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                            <td><span class="badge badge-soft-{{ $user->is_active ? 'success' : 'secondary' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td class="text-end">
                                <div class="d-flex gap-1 justify-content-end">
                                    <button class="btn btn-icon btn-sm" data-bs-toggle="modal" data-bs-target="#editUser{{ $user->id }}" title="Edit"><i class="fa-solid fa-pen"></i></button>
                                    <button class="btn btn-icon btn-sm" data-bs-toggle="modal" data-bs-target="#resetPassword{{ $user->id }}" title="Reset password"><i class="fa-solid fa-key"></i></button>
                                    @if ($user->id !== $u->id)
                                        <form action="{{ route('users.toggle', $user) }}" method="POST">
                                            @csrf
                                            <button class="btn btn-icon btn-sm {{ $user->is_active ? 'text-warning' : 'text-success' }}" title="{{ $user->is_active ? 'Deactivate' : 'Activate' }}">
                                                <i class="fa-solid fa-{{ $user->is_active ? 'toggle-on' : 'toggle-off' }}"></i>
                                            </button>
                                        </form>
                                        <form action="{{ route('users.destroy', $user) }}" method="POST" data-confirm="Delete this user account? This cannot be undone.">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-icon btn-sm text-danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="table-empty"><i class="fa-solid fa-user-gear"></i>No users match your filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())
            <div class="px-3 py-2 border-top" style="border-color:var(--hr-border)!important">{{ $users->links() }}</div>
        @endif
    </div>
@endsection

@push('modals')
    <div class="modal fade" id="createUser" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('users.store') }}" method="POST" class="modal-content">
                @csrf
                <div class="modal-header"><h5 class="modal-title">Create User Account</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12"><label class="form-label required">Full name</label><input type="text" name="name" value="{{ old('name') }}" class="form-control" maxlength="120" required></div>
                        <div class="col-12"><label class="form-label required">Email</label><input type="email" name="email" value="{{ old('email') }}" class="form-control" maxlength="150" required></div>
                        <div class="col-md-6">
                            <label class="form-label required">Role</label>
                            <select name="role_id" class="form-select" required>
                                <option value="">Select role</option>
                                @foreach ($roles as $role)
                                    <option value="{{ $role->id }}" @selected(old('role_id') == $role->id)>{{ $role->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6"><label class="form-label">Phone</label><input type="text" name="phone" value="{{ old('phone') }}" class="form-control" maxlength="30"></div>
                        <div class="col-12"><label class="form-label required">Temporary password</label><input type="text" name="password" class="form-control" minlength="8" required><div class="form-text">Minimum 8 characters with letters and numbers.</div></div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary"><i class="fa-solid fa-user-plus"></i> Create account</button></div>
            </form>
        </div>
    </div>

    @foreach ($users as $user)
        <div class="modal fade" id="editUser{{ $user->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form action="{{ route('users.update', $user) }}" method="POST" class="modal-content">
                    @csrf @method('PUT')
                    <div class="modal-header"><h5 class="modal-title">Edit {{ $user->name }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-12"><label class="form-label required">Full name</label><input type="text" name="name" value="{{ $user->name }}" class="form-control" maxlength="120" required></div>
                            <div class="col-12"><label class="form-label required">Email</label><input type="email" name="email" value="{{ $user->email }}" class="form-control" maxlength="150" required></div>
                            <div class="col-md-6">
                                <label class="form-label required">Role</label>
                                <select name="role_id" class="form-select" required>
                                    @foreach ($roles as $role)
                                        <option value="{{ $role->id }}" @selected($user->role_id === $role->id)>{{ $role->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6"><label class="form-label">Phone</label><input type="text" name="phone" value="{{ $user->phone }}" class="form-control" maxlength="30"></div>
                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="active{{ $user->id }}" @checked($user->is_active) @disabled($user->id === $u->id)>
                                    <label class="form-check-label" for="active{{ $user->id }}">Account is active</label>
                                </div>
                                @if ($user->id === $u->id)
                                    <input type="hidden" name="is_active" value="1">
                                    <div class="form-text">You cannot deactivate your own account.</div>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save changes</button></div>
                </form>
            </div>
        </div>

        <div class="modal fade" id="resetPassword{{ $user->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form action="{{ route('users.reset-password', $user) }}" method="POST" class="modal-content">
                    @csrf
                    <div class="modal-header"><h5 class="modal-title">Reset Password · {{ $user->name }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <div class="mb-3"><label class="form-label required">New password</label><input type="password" name="password" class="form-control" minlength="8" required></div>
                        <div><label class="form-label required">Confirm password</label><input type="password" name="password_confirmation" class="form-control" minlength="8" required></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary"><i class="fa-solid fa-key"></i> Reset password</button></div>
                </form>
            </div>
        </div>
    @endforeach
@endpush
