@extends('layouts.guest')

@section('title', 'Sign in')

@section('content')
    <h2>Welcome back</h2>
    <p class="auth-sub">Sign in to your {{ $companyName }} workspace to continue.</p>

    <form method="POST" action="{{ route('login.store') }}">
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label required">Work email</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fa-regular fa-envelope"></i></span>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control" placeholder="you@company.com" required autofocus autocomplete="username">
            </div>
        </div>

        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center">
                <label for="password" class="form-label required">Password</label>
                <a href="{{ route('password.request') }}" class="text-decoration-none" style="font-size:.75rem">Forgot password?</a>
            </div>
            <div class="input-group">
                <span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
                <input id="password" type="password" name="password" class="form-control" placeholder="Enter your password" required autocomplete="current-password">
                <button class="btn btn-light border" type="button" data-password-toggle="#password" aria-label="Show password"><i class="fa-regular fa-eye"></i></button>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                <label class="form-check-label" for="remember" style="font-size:.8rem">Keep me signed in</label>
            </div>
        </div>

        <button type="submit" class="btn btn-primary btn-lg w-100">
            <i class="fa-solid fa-arrow-right-to-bracket"></i> Sign in
        </button>
    </form>

    <div class="demo-accounts">
        <div class="demo-title"><i class="fa-solid fa-flask me-1"></i> Demo accounts — click to autofill</div>
        <div class="demo-account"><span>Super Admin</span><button type="button" data-demo-email="admin@atlashr.test">admin@atlashr.test</button></div>
        <div class="demo-account"><span>HR Manager</span><button type="button" data-demo-email="hr.manager@atlashr.test">hr.manager@atlashr.test</button></div>
        <div class="demo-account"><span>HR Executive</span><button type="button" data-demo-email="hr.executive@atlashr.test">hr.executive@atlashr.test</button></div>
        <div class="demo-account"><span>Department Manager</span><button type="button" data-demo-email="manager@atlashr.test">manager@atlashr.test</button></div>
        <div class="demo-account"><span>Accountant</span><button type="button" data-demo-email="accountant@atlashr.test">accountant@atlashr.test</button></div>
        <div class="demo-account"><span>Employee</span><button type="button" data-demo-email="employee@atlashr.test">employee@atlashr.test</button></div>
        <div class="mt-2 pt-2 border-top" style="border-color:var(--hr-border)!important;font-size:.72rem;color:var(--hr-muted)">
            Demo password: <strong>Password@123</strong>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-demo-email]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.getElementById('email').value = btn.dataset.demoEmail;
                document.getElementById('password').value = 'Password@123';
                document.getElementById('password').focus();
            });
        });
    </script>
@endpush
