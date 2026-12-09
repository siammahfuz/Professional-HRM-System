<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Careers') · {{ $companyName }}</title>
    <script>
        (function () {
            var theme = localStorage.getItem('atlas-theme') || 'light';
            document.documentElement.setAttribute('data-bs-theme', theme);
        })();
    </script>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body>
    <header class="public-nav">
        <div class="container d-flex align-items-center gap-3">
            <a href="{{ route('careers.index') }}" class="d-inline-flex align-items-center gap-2 text-decoration-none">
                <span class="brand-mark"><img src="{{ asset('images/brand-mark.svg') }}" alt=""></span>
                <span class="brand-text"><strong>{{ $companyName }}</strong><span>Careers</span></span>
            </a>
            <nav class="ms-auto d-none d-md-flex align-items-center gap-4">
                <a href="{{ route('careers.index') }}" class="public-link">Open roles</a>
                <a href="{{ url('/') }}" class="public-link">HR portal</a>
                <a href="{{ route('login') }}" class="btn btn-sm btn-primary">Employee login</a>
            </nav>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="public-footer">
        <div class="container d-flex flex-wrap align-items-center justify-content-between gap-2">
            <span>&copy; {{ now()->year }} {{ $companyName }}. All rights reserved.</span>
            <span class="cell-sub">Equal opportunity employer · Your data is handled responsibly.</span>
        </div>
    </footer>

    @stack('modals')
    @stack('scripts')
</body>
</html>
