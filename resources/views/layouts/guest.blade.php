<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign in') · {{ $companyName }}</title>
    <script>
        (function () {
            var theme = localStorage.getItem('atlas-theme') || 'light';
            document.documentElement.setAttribute('data-bs-theme', theme);
        })();
    </script>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body>
    <div class="auth-shell">
        <section class="auth-visual">
            <div>
                <a href="{{ url('/') }}" class="d-inline-flex align-items-center gap-2 text-white text-decoration-none mb-5">
                    <span class="brand-mark"><img src="{{ asset('images/brand-mark.svg') }}" alt=""></span>
                    <span class="brand-text"><strong>{{ $companyName }}</strong><span>Human Resources</span></span>
                </a>
                <h1>Everything your people team needs, <span>in one place.</span></h1>
                <p class="lead mt-3">A complete HR operating system for modern organizations — from hire to retire, with attendance, leave, payroll, performance and analytics built in.</p>
                <div class="auth-feature-grid mt-4">
                    <div class="auth-feature"><i class="fa-solid fa-users"></i> Employee lifecycle</div>
                    <div class="auth-feature"><i class="fa-solid fa-fingerprint"></i> Smart attendance</div>
                    <div class="auth-feature"><i class="fa-solid fa-money-check-dollar"></i> Payroll & payslips</div>
                    <div class="auth-feature"><i class="fa-solid fa-chart-pie"></i> HR analytics</div>
                </div>
            </div>
            <div class="auth-stat">
                <div><strong>360°</strong><span>Employee view</span></div>
                <div><strong>6</strong><span>Role types</span></div>
                <div><strong>12+</strong><span>HR modules</span></div>
            </div>
        </section>

        <section class="auth-form-side">
            <div class="auth-card">
                <div class="auth-logo">
                    <span class="brand-mark"><img src="{{ asset('images/brand-mark.svg') }}" alt=""></span>
                    <span>{{ $companyName }}</span>
                </div>
                @include('partials.flash')
                @yield('content')
            </div>
        </section>
    </div>
    @stack('scripts')
</body>
</html>
