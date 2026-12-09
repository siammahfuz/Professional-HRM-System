@php
    $u = $navUser ?? auth()->user();
    $can = fn (string $p) => $u->hasPermission($p) || $u->isSuperAdmin();
    $groups = [];

    $groups['Workspace'] = [
        ['label' => 'Dashboard', 'icon' => 'fa-solid fa-grid-2', 'route' => route('dashboard'), 'active' => request()->routeIs('dashboard'), 'show' => true],
        ['label' => 'My Workspace', 'icon' => 'fa-solid fa-id-badge', 'route' => route('me.dashboard'), 'active' => request()->routeIs('me.*'), 'show' => true],
    ];

    $people = array_values(array_filter([
        ['label' => 'Employees', 'icon' => 'fa-solid fa-users', 'route' => route('employees.index'), 'active' => request()->routeIs('employees.*'), 'show' => $can('employees.view')],
        ['label' => 'Departments', 'icon' => 'fa-solid fa-sitemap', 'route' => route('departments.index'), 'active' => request()->routeIs('departments.*'), 'show' => $can('departments.view')],
        ['label' => 'Designations', 'icon' => 'fa-solid fa-ranking-star', 'route' => route('designations.index'), 'active' => request()->routeIs('designations.*'), 'show' => $can('designations.view')],
    ], fn ($i) => $i['show']));
    if ($people) {
        $groups['People'] = $people;
    }

    $time = array_values(array_filter([
        ['label' => 'Attendance', 'icon' => 'fa-solid fa-clock', 'route' => route('attendance.index'), 'active' => request()->routeIs('attendance.*'), 'show' => $can('attendance.view')],
        ['label' => 'Leave Requests', 'icon' => 'fa-solid fa-calendar-check', 'route' => route('leaves.index'), 'active' => request()->routeIs('leaves.*') && ! request()->routeIs('leaves.types.*', 'leaves.calendar', 'leaves.balances'), 'badge' => $pendingLeaveCount ?? 0, 'show' => $can('leave.view')],
        ['label' => 'Leave Calendar', 'icon' => 'fa-solid fa-calendar-days', 'route' => route('leaves.calendar'), 'active' => request()->routeIs('leaves.calendar'), 'show' => $can('leave.view')],
        ['label' => 'Leave Types', 'icon' => 'fa-solid fa-tags', 'route' => route('leaves.types.index'), 'active' => request()->routeIs('leaves.types.*'), 'show' => $can('leave.manage')],
        ['label' => 'Leave Balances', 'icon' => 'fa-solid fa-scale-balanced', 'route' => route('leaves.balances'), 'active' => request()->routeIs('leaves.balances'), 'show' => $can('leave.manage')],
    ], fn ($i) => $i['show']));
    if ($time) {
        $groups['Time & Leave'] = $time;
    }

    $finance = array_values(array_filter([
        ['label' => 'Payroll', 'icon' => 'fa-solid fa-money-check-dollar', 'route' => route('payroll.index'), 'active' => request()->routeIs('payroll.*'), 'show' => $can('payroll.view')],
        ['label' => 'Salary Structures', 'icon' => 'fa-solid fa-layer-group', 'route' => route('salaries.index'), 'active' => request()->routeIs('salaries.*'), 'show' => $can('payroll.view')],
        ['label' => 'Advances & Loans', 'icon' => 'fa-solid fa-hand-holding-dollar', 'route' => route('loans.index'), 'active' => request()->routeIs('loans.*'), 'show' => $can('payroll.manage')],
    ], fn ($i) => $i['show']));
    if ($finance) {
        $groups['Finance'] = $finance;
    }

    $talent = array_values(array_filter([
        ['label' => 'Job Postings', 'icon' => 'fa-solid fa-briefcase', 'route' => route('recruitment.jobs.index'), 'active' => request()->routeIs('recruitment.jobs.*'), 'show' => $can('recruitment.view')],
        ['label' => 'Candidates', 'icon' => 'fa-solid fa-user-tie', 'route' => route('recruitment.candidates.index'), 'active' => request()->routeIs('recruitment.candidates.*'), 'show' => $can('recruitment.view')],
        ['label' => 'Applications', 'icon' => 'fa-solid fa-file-signature', 'route' => route('recruitment.applications.index'), 'active' => request()->routeIs('recruitment.applications.*'), 'show' => $can('recruitment.view')],
        ['label' => 'Interviews', 'icon' => 'fa-solid fa-comments', 'route' => route('recruitment.interviews.index'), 'active' => request()->routeIs('recruitment.interviews.*'), 'show' => $can('recruitment.view')],
        ['label' => 'Performance', 'icon' => 'fa-solid fa-chart-line', 'route' => route('performance.reviews.index'), 'active' => request()->routeIs('performance.reviews.*'), 'show' => $can('performance.view')],
        ['label' => 'Goals & KPIs', 'icon' => 'fa-solid fa-bullseye', 'route' => route('performance.goals.index'), 'active' => request()->routeIs('performance.goals.*'), 'show' => $can('performance.view')],
    ], fn ($i) => $i['show']));
    if ($talent) {
        $groups['Talent'] = $talent;
    }

    $workplace = array_values(array_filter([
        ['label' => 'Announcements', 'icon' => 'fa-solid fa-bullhorn', 'route' => route('announcements.index'), 'active' => request()->routeIs('announcements.*'), 'show' => $can('announcements.view')],
        ['label' => 'HR Requests', 'icon' => 'fa-solid fa-headset', 'route' => $can('requests.manage') ? route('hr-requests.index') : route('me.requests'), 'active' => request()->routeIs('hr-requests.*', 'me.requests*'), 'show' => true],
        ['label' => 'Notifications', 'icon' => 'fa-solid fa-bell', 'route' => route('notifications.index'), 'active' => request()->routeIs('notifications.*'), 'show' => true],
    ], fn ($i) => $i['show']));
    if ($workplace) {
        $groups['Workplace'] = $workplace;
    }

    if ($can('reports.view')) {
        $groups['Insights'] = [
            ['label' => 'Reports & Analytics', 'icon' => 'fa-solid fa-chart-pie', 'route' => route('reports.index'), 'active' => request()->routeIs('reports.*'), 'show' => true],
        ];
    }

    $admin = array_values(array_filter([
        ['label' => 'Users', 'icon' => 'fa-solid fa-user-gear', 'route' => route('users.index'), 'active' => request()->routeIs('users.*'), 'show' => $can('users.manage')],
        ['label' => 'Roles & Permissions', 'icon' => 'fa-solid fa-shield-halved', 'route' => route('roles.index'), 'active' => request()->routeIs('roles.*'), 'show' => $can('roles.manage')],
        ['label' => 'System Settings', 'icon' => 'fa-solid fa-sliders', 'route' => route('settings.index'), 'active' => request()->routeIs('settings.*'), 'show' => $can('settings.manage')],
        ['label' => 'Audit Logs', 'icon' => 'fa-solid fa-clock-rotate-left', 'route' => route('audit.index'), 'active' => request()->routeIs('audit.*'), 'show' => $can('audit.view')],
    ], fn ($i) => $i['show']));
    if ($admin) {
        $groups['Administration'] = $admin;
    }
@endphp

<aside class="sidebar" id="appSidebar">
    <a href="{{ route('dashboard') }}" class="sidebar-brand text-decoration-none">
        <span class="brand-mark">
            @if ($companyLogo)
                <img src="{{ asset('storage/'.$companyLogo) }}" alt="{{ $companyName }}">
            @else
                <img src="{{ asset('images/brand-mark.svg') }}" alt="Atlas HR">
            @endif
        </span>
        <span class="brand-text">
            <strong>{{ $companyName }}</strong>
            <span>Human Resources</span>
        </span>
    </a>

    <div class="sidebar-scroll">
        @foreach ($groups as $section => $items)
            @if (count($items))
                <div class="nav-section">{{ $section }}</div>
                @foreach ($items as $item)
                    <a href="{{ $item['route'] }}" class="sidebar-link {{ ! empty($item['active']) ? 'active' : '' }}">
                        <span class="nav-icon"><i class="{{ $item['icon'] }}"></i></span>
                        <span class="nav-text">{{ $item['label'] }}</span>
                        @if (! empty($item['badge']))
                            <span class="nav-badge">{{ $item['badge'] > 99 ? '99+' : $item['badge'] }}</span>
                        @endif
                    </a>
                @endforeach
            @endif
        @endforeach
    </div>

    <div class="sidebar-foot">
        <span class="dot"></span>
        <span>System operational</span>
    </div>
</aside>
