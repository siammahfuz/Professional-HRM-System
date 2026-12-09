<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $query = $user->appNotifications();

        if ($request->string('filter')->toString() === 'unread') {
            $query->where('is_read', false);
        }

        return view('notifications.index', [
            'notifications' => $query->paginate(15),
            'unread' => $user->appNotifications()->where('is_read', false)->count(),
            'total' => $user->appNotifications()->count(),
        ]);
    }

    public function read(Request $request, AppNotification $notification): RedirectResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 403);

        $notification->markRead();

        return $notification->action_url
            ? redirect($notification->action_url)
            : back()->with('success', 'Notification marked as read.');
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->appNotifications()->where('is_read', false)->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        return back()->with('success', 'All notifications marked as read.');
    }
}
