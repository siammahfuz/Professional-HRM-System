<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 · Access denied · {{ $companyName ?? 'Atlas HR' }}</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body>
    <div class="d-flex flex-column align-items-center justify-content-center text-center" style="min-height:100vh;padding:2rem;background:var(--hr-bg)">
        <span class="brand-mark mb-4" style="width:56px;height:56px"><img src="{{ asset('images/brand-mark.svg') }}" alt=""></span>
        <div style="font-size:4.5rem;font-weight:800;letter-spacing:-.05em;line-height:1;color:var(--hr-primary)">403</div>
        <h1 class="mt-2" style="font-size:1.5rem">Access denied</h1>
        <p style="max-width:440px;color:var(--hr-muted)">You don't have permission to view this page. If you believe this is a mistake, contact your HR administrator to review your role permissions.</p>
        <div class="d-flex flex-wrap gap-2 justify-content-center mt-3">
            <a href="{{ url('/') }}" class="btn btn-primary"><i class="fa-solid fa-house"></i> Go home</a>
            <button type="button" class="btn btn-light" onclick="history.back()"><i class="fa-solid fa-arrow-left"></i> Go back</button>
        </div>
    </div>
</body>
</html>
