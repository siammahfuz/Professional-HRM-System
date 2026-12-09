@php $u = $navUser ?? auth()->user(); @endphp
<header class="topbar">
    <button class="icon-btn" data-sidebar-toggle type="button" aria-label="Toggle navigation">
        <i class="fa-solid fa-bars-staggered"></i>
    </button>

    <div class="topbar-title">
        <div class="crumb">@yield('breadcrumb', 'Workspace / Overview')</div>
        <h1>@yield('page_title', 'Dashboard')</h1>
    </div>

    <div class="topbar-actions">
        @if ($u->hasPermission('employees.view'))
            <form action="{{ route('employees.index') }}" method="GET" class="d-none d-xl-block me-2">
                <div class="input-group input-group-sm" style="width:240px">
                    <span class="input-group-text bg-transparent border-end-0"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="search" name="q" class="form-control border-start-0 ps-0" placeholder="Search employees…" aria-label="Search employees">
                </div>
            </form>
        @endif

        <button class="icon-btn" data-theme-toggle type="button" title="Toggle light / dark mode">
            <i class="fa-solid fa-moon" data-theme-icon></i>
        </button>

        <div class="dropdown">
            <button class="icon-btn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-label="Notifications">
                <i class="fa-regular fa-bell"></i>
                @if ($unreadNotificationCount > 0)
                    <span class="badge-dot">{{ $unreadNotificationCount > 9 ? '9+' : $unreadNotificationCount }}</span>
                @endif
            </button>
            <div class="dropdown-menu dropdown-menu-end notification-menu">
                <div class="notif-head">
                    <span>Notifications</span>
                    @if ($unreadNotificationCount > 0)
                        <form action="{{ route('notifications.read-all') }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size:.72rem">Mark all read</button>
                        </form>
                    @endif
                </div>
                <div class="notification-list">
                    @forelse ($headerNotifications as $notification)
                        <a href="{{ $notification->action_url ?: route('notifications.index') }}" class="notification-item {{ $notification->is_read ? '' : 'unread' }}">
                            <span class="notification-icon">
                                <i class="fa-solid fa-{{ $notification->icon }}"></i>
                            </span>
                            <span class="flex-grow-1">
                                <span class="n-title">{{ $notification->title }}</span>
                                <span class="n-msg">{{ $notification->message }}</span>
                                <span class="n-time">{{ $notification->created_at->diffForHumans() }}</span>
                            </span>
                        </a>
                    @empty
                        <div class="p-4 text-center" style="color:var(--hr-muted);font-size:.8rem">
                            <i class="fa-regular fa-bell-slash d-block mb-2" style="font-size:1.5rem;opacity:.4"></i>
                            You're all caught up
                        </div>
                    @endforelse
                </div>
                <div class="p-2 border-top" style="border-color:var(--hr-border)!important">
                    <a href="{{ route('notifications.index') }}" class="btn btn-light btn-sm w-100">View all notifications</a>
                </div>
            </div>
        </div>

        <div class="dropdown ms-1">
            <button class="profile-trigger" data-bs-toggle="dropdown" aria-label="Account menu">
                <img src="{{ $u->avatarUrl() }}" class="avatar avatar-md" alt="{{ $u->name }}">
                <span class="profile-meta">
                    <strong>{{ $u->name }}</strong>
                    <span>{{ $u->role?->name ?? 'Team Member' }}</span>
                </span>
                <i class="fa-solid fa-chevron-down ms-1" style="font-size:.6rem;color:var(--hr-muted)"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end" style="min-width:230px">
                <li class="px-3 py-2">
                    <div class="fw-semibold" style="font-size:.84rem">{{ $u->name }}</div>
                    <div style="font-size:.72rem;color:var(--hr-muted)">{{ $u->email }}</div>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="{{ route('me.profile') }}"><i class="fa-regular fa-user fa-fw"></i> My Profile</a></li>
                <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="fa-solid fa-gear fa-fw"></i> Account Settings</a></li>
                <li><a class="dropdown-item" href="{{ route('me.dashboard') }}"><i class="fa-solid fa-id-badge fa-fw"></i> Employee Portal</a></li>
                <li>
                    <button class="dropdown-item" type="button" data-bs-toggle="modal" data-bs-target="#changePasswordModal">
                        <i class="fa-solid fa-key fa-fw"></i> Change Password
                    </button>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger"><i class="fa-solid fa-arrow-right-from-bracket fa-fw"></i> Sign out</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>

<div class="modal fade" id="changePasswordModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('profile.password.update') }}" method="POST" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title"><i class="fa-solid fa-key me-2 text-primary"></i>Change Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label required">Current password</label>
                    <input type="password" name="current_password" class="form-control" required autocomplete="current-password">
                </div>
                <div class="mb-3">
                    <label class="form-label required">New password</label>
                    <input type="password" name="password" class="form-control" required minlength="8" autocomplete="new-password">
                    <div class="form-text">Minimum 8 characters, with letters and numbers.</div>
                </div>
                <div class="mb-0">
                    <label class="form-label required">Confirm new password</label>
                    <input type="password" name="password_confirmation" class="form-control" required autocomplete="new-password">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Update password</button>
            </div>
        </form>
    </div>
</div>
