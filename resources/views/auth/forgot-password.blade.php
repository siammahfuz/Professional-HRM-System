@extends('layouts.guest')

@section('title', 'Forgot password')

@section('content')
    <h2>Reset your password</h2>
    <p class="auth-sub">Enter your work email and we'll send you a secure link to reset your password.</p>

    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <div class="mb-4">
            <label for="email" class="form-label required">Work email</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fa-regular fa-envelope"></i></span>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control" placeholder="you@company.com" required autofocus>
            </div>
        </div>
        <button type="submit" class="btn btn-primary btn-lg w-100"><i class="fa-solid fa-paper-plane"></i> Send reset link</button>
    </form>

    <div class="text-center mt-4">
        <a href="{{ route('login') }}" class="text-decoration-none" style="font-size:.82rem"><i class="fa-solid fa-arrow-left me-1"></i> Back to sign in</a>
    </div>

    <div class="demo-accounts mt-4">
        <div style="font-size:.72rem;color:var(--hr-muted);line-height:1.5">
            <i class="fa-solid fa-circle-info me-1"></i>
            For this local installation, outgoing mail is written to <code>storage/logs/laravel.log</code> unless SMTP is configured in System Settings. An administrator can also reset your password.
        </div>
    </div>
@endsection
