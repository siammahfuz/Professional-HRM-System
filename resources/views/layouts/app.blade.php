<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Atlas HR — Enterprise Human Resource Management System">
    <title>@yield('title', 'Dashboard') · {{ $companyName }}</title>
    <script>
        (function () {
            var theme = localStorage.getItem('atlas-theme') || 'light';
            document.documentElement.setAttribute('data-bs-theme', theme);
        })();
    </script>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body>
    <div class="sidebar-backdrop"></div>
    @include('partials.sidebar')

    <div class="main-wrap">
        @include('partials.topbar')

        <main class="page-content">
            @include('partials.flash')
            @yield('content')
        </main>

        <footer class="px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2 no-print"
                style="border-top:1px solid var(--hr-border); font-size:.75rem; color:var(--hr-muted)">
            <span>&copy; {{ now()->year }} {{ $companyName }}. All rights reserved.</span>
            <span>Atlas HR v1.0 &middot; Enterprise HRM</span>
        </footer>
    </div>

    @stack('modals')
    @stack('scripts')
</body>
</html>
