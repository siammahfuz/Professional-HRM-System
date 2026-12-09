@extends('layouts.app')

@section('title', 'Account Settings')
@section('page_title', 'Account Settings')
@section('breadcrumb', 'Workspace / Account Settings')

@section('content')
    <div class="page-head">
        <div>
            <h2>Account Settings</h2>
            <p>Manage your login details, password and profile photo.</p>
        </div>
        @if ($user->employee)
            <div class="page-actions">
                <a href="{{ route('me.profile') }}" class="btn btn-light"><i class="fa-solid fa-id-card"></i> My HR profile</a>
            </div>
        @endif
    </div>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-body text-center">
                    <img src="{{ $user->avatarUrl() }}" class="avatar avatar-xl mx-auto mb-3" alt="{{ $user->name }}">
                    <h5 class="mb-1">{{ $user->name }}</h5>
                    <p class="mb-2" style="font-size:.82rem;color:var(--hr-muted)">{{ $user->role?->name ?? 'No role' }}</p>
                    @if ($user->employee)
                        <div class="chips justify-content-center">
                            <span class="chip"><i class="fa-solid fa-id-badge"></i> {{ $user->employee->employee_code }}</span>
                            <span class="chip"><i class="fa-solid fa-sitemap"></i> {{ $user->employee->department?->name ?? 'Unassigned' }}</span>
                        </div>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5>Profile Photo</h5></div>
                <div class="card-body">
                    <form action="{{ route('profile.avatar') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="file" name="avatar" class="form-control mb-2" accept="image/*" required>
                        <div class="form-text mb-2">JPG or PNG, up to 2MB.</div>
                        <button class="btn btn-primary w-100"><i class="fa-solid fa-upload"></i> Upload photo</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header"><h5>Personal Information</h5></div>
                <div class="card-body">
                    <form action="{{ route('profile.update') }}" method="POST">
                        @csrf @method('PUT')
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label required">Full name</label>
                                <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control" maxlength="120" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label required">Email address</label>
                                <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control" maxlength="150" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone</label>
                                <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control" maxlength="30">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Role</label>
                                <input type="text" value="{{ $user->role?->name ?? '—' }}" class="form-control" disabled>
                                <div class="form-text">Roles are assigned by an administrator.</div>
                            </div>
                            <div class="col-12 d-flex justify-content-end">
                                <button class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save changes</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5>Change Password</h5></div>
                <div class="card-body">
                    <form action="{{ route('profile.password.update') }}" method="POST">
                        @csrf @method('PUT')
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label required">Current password</label>
                                <input type="password" name="current_password" class="form-control" autocomplete="current-password" required>
                                @error('current_password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label required">New password</label>
                                <input type="password" name="password" class="form-control" autocomplete="new-password" minlength="8" required>
                                <div class="form-text">Minimum 8 characters with letters and numbers.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label required">Confirm new password</label>
                                <input type="password" name="password_confirmation" class="form-control" autocomplete="new-password" minlength="8" required>
                            </div>
                            <div class="col-12 d-flex justify-content-end">
                                <button class="btn btn-primary"><i class="fa-solid fa-key"></i> Update password</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
