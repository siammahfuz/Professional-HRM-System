@extends('layouts.app')

@section('title', 'Notifications')
@section('page_title', 'Notifications')
@section('breadcrumb', 'Workplace / Notifications')

@section('content')
    <div class="page-head">
        <div>
            <h2>Your Notifications</h2>
            <p>{{ $unread }} unread of {{ $total }} total notifications. Stay up to date with approvals, payroll and announcements.</p>
        </div>
        <div class="page-actions">
            @if ($unread > 0)
                <form action="{{ route('notifications.read-all') }}" method="POST">
                    @csrf
                    <button class="btn btn-primary"><i class="fa-solid fa-check-double"></i> Mark all as read</button>
                </form>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="nav nav-pills gap-1">
                <a href="{{ route('notifications.index') }}" class="nav-link {{ request('filter') !== 'unread' ? 'active' : '' }}" style="font-size:.8rem;padding:.4rem .8rem;border-radius:8px">All ({{ $total }})</a>
                <a href="{{ route('notifications.index', ['filter' => 'unread']) }}" class="nav-link {{ request('filter') === 'unread' ? 'active' : '' }}" style="font-size:.8rem;padding:.4rem .8rem;border-radius:8px">Unread ({{ $unread }})</a>
            </div>
        </div>
        <div class="list-group list-group-flush">
            @forelse ($notifications as $notification)
                <div class="list-group-item d-flex gap-3 py-3 {{ $notification->is_read ? '' : 'bg-body-tertiary' }}" style="border-color:var(--hr-border)">
                    <span class="notification-icon flex-shrink-0"><i class="fa-solid fa-{{ $notification->icon }}"></i></span>
                    <div class="flex-grow-1 min-w-0">
                        <div class="d-flex align-items-center gap-2">
                            <strong style="font-size:.84rem">{{ $notification->title }}</strong>
                            @if (! $notification->is_read)
                                <span class="badge badge-soft-primary" style="font-size:.6rem">New</span>
                            @endif
                        </div>
                        <div style="font-size:.8rem;color:var(--hr-muted)">{{ $notification->message }}</div>
                        <div style="font-size:.7rem;color:var(--hr-muted);margin-top:.25rem">
                            <i class="fa-regular fa-clock me-1"></i>{{ $notification->created_at->diffForHumans() }}
                            @if ($notification->read_at)
                                &middot; read {{ $notification->read_at->diffForHumans() }}
                            @endif
                        </div>
                    </div>
                    <form action="{{ route('notifications.read', $notification) }}" method="POST" class="flex-shrink-0">
                        @csrf
                        <button class="btn btn-sm btn-light" title="{{ $notification->is_read ? 'Open' : 'Mark read' }}">
                            <i class="fa-solid fa-arrow-right"></i>
                        </button>
                    </form>
                </div>
            @empty
                <div class="table-empty py-5">
                    <i class="fa-regular fa-bell-slash"></i>
                    {{ request('filter') === 'unread' ? 'You have no unread notifications.' : 'You have no notifications yet.' }}
                </div>
            @endforelse
        </div>
        @if ($notifications->hasPages())
            <div class="px-3 py-2 border-top" style="border-color:var(--hr-border)!important">{{ $notifications->links() }}</div>
        @endif
    </div>
@endsection
