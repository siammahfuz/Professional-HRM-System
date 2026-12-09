@extends('layouts.guest')

@section('title', 'Reset password')

@section('content')
    <h2>Choose a new password</h2>
    <p class="auth-sub">Create a strong password to secure your account.</p>

    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="mb-3">
            <label for="email" class="form-label required">Work email</label>
            <input id="email" type="email" name="email" value="{{ old('email', $email) }}" class="form-control" required autocomplete="username">
        </div>
        <div class="mb-3">
            <label for="password" class="form-label required">New password</label>
            <div class="input-group">
                <input id="password" type="password" name="password" class="form-control" required autocomplete="new-password">
                <button class="btn btn-light border" type="button" data-password-toggle="#password" aria-label="Show password"><i class="fa-regular fa-eye"></i></button>
            </div>
        </div>
        <div class="mb-4">
            <label for="password_confirmation" class="form-label required">Confirm new password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required autocomplete="new-password">
        </div>
        <button type="submit" class="btn btn-primary btn-lg w-100"><i class="fa-solid fa-shield-halved"></i> Reset password</button>
    </form>

    <div class="text-center mt-4">
        <a href="{{ route('login') }}" class="text-decoration-none" style="font-size:.82rem"><i class="fa-solid fa-arrow-left me-1"></i> Back to sign in</a>
    </div>
@endsection
