@extends('layouts.app')

@section('title', 'Roles & Permissions')
@section('page_title', 'Roles & Permissions')
@section('breadcrumb', 'Administration / Roles')

@section('content')
    @php $u = auth()->user(); @endphp

    <div class="page-head">
        <div>
            <h2>Access Control</h2>
            <p>Define what each role can see and do. Super Admin always has unrestricted access.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('users.index') }}" class="btn btn-light"><i class="fa-solid fa-user-gear"></i> Users</a>
        </div>
    </div>

    <div class="row g-3">
        @foreach ($roles as $role)
            @php
                $members = $roleUsers->get($role->id, collect());
                $isSuper = $role->slug === 'super_admin';
                $rolePermissionIds = $role->permissions->pluck('id')->all();
            @endphp
            <div class="col-md-6 col-xl-4">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex align-items-start justify-content-between mb-2">
                            <div>
                                <h5 class="mb-1">{{ $role->name }}</h5>
                                <code style="font-size:.7rem">{{ $role->slug }}</code>
                            </div>
                            <span class="badge badge-soft-{{ $isSuper ? 'danger' : 'primary' }}">{{ $isSuper ? 'Full access' : $role->permissions->count().' permissions' }}</span>
                        </div>
                        <p style="font-size:.8rem;color:var(--hr-muted);min-height:2.4em">{{ $role->description ?? 'No description provided.' }}</p>

                        <div class="d-flex align-items-center gap-1 mb-3">
                            @foreach ($members->take(5) as $member)
                                <img src="{{ $member->avatarUrl() }}" class="avatar avatar-sm" alt="{{ $member->name }}" title="{{ $member->name }}">
                            @endforeach
                            @if ($members->count() > 5)
                                <span class="chip">+{{ $members->count() - 5 }}</span>
                            @endif
                            <span class="cell-sub ms-auto">{{ $members->count() }} {{ \Illuminate\Support\Str::plural('user', $members->count()) }}</span>
                        </div>

                        <div class="mt-auto">
                            @if ($isSuper)
                                <button class="btn btn-light w-100" disabled><i class="fa-solid fa-lock"></i> Protected role</button>
                            @else
                                <button class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#role{{ $role->id }}"><i class="fa-solid fa-sliders"></i> Manage permissions</button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            @if (! $isSuper)
                <div class="modal fade" id="role{{ $role->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
                        <form action="{{ route('roles.update', $role) }}" method="POST" class="modal-content">
                            @csrf @method('PUT')
                            <div class="modal-header"><h5 class="modal-title">Edit Role · {{ $role->name }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body">
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6"><label class="form-label required">Role name</label><input type="text" name="name" value="{{ $role->name }}" class="form-control" maxlength="80" required></div>
                                    <div class="col-md-6"><label class="form-label">Description</label><input type="text" name="description" value="{{ $role->description }}" class="form-control" maxlength="500"></div>
                                </div>
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <h6 class="mb-0">Permissions</h6>
                                    <div class="d-flex gap-2">
                                        <button type="button" class="btn btn-sm btn-light" data-check-all="role{{ $role->id }}">Select all</button>
                                        <button type="button" class="btn btn-sm btn-light" data-uncheck-all="role{{ $role->id }}">Clear</button>
                                    </div>
                                </div>
                                @foreach ($permissions as $module => $modulePermissions)
                                    <div class="mb-3">
                                        <div class="cell-sub text-uppercase mb-1" style="font-size:.65rem;letter-spacing:.06em">{{ $module }}</div>
                                        <div class="row g-1">
                                            @foreach ($modulePermissions as $permission)
                                                <div class="col-md-6">
                                                    <label class="form-check">
                                                        <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $permission->id }}" data-group="role{{ $role->id }}" @checked(in_array($permission->id, $rolePermissionIds))>
                                                        <span class="form-check-label" style="font-size:.8rem">{{ $permission->name }}</span>
                                                    </label>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save role</button></div>
                        </form>
                    </div>
                </div>
            @endif
        @endforeach
    </div>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-check-all]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.querySelectorAll('input[data-group="' + btn.dataset.checkAll + '"]').forEach(function (box) { box.checked = true; });
            });
        });
        document.querySelectorAll('[data-uncheck-all]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.querySelectorAll('input[data-group="' + btn.dataset.uncheckAll + '"]').forEach(function (box) { box.checked = false; });
            });
        });
    </script>
@endpush
