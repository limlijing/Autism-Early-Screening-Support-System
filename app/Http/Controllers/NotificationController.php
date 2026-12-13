<?php

namespace App\Http\Controllers;

use App\Models\SystemNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function parentIndex(Request $request): View
    {
        $user = $request->user();

        $notifications = SystemNotification::where('user_id', $user->user_id)
            ->orderByDesc('created_at')
            ->orderByDesc('notification_id')
            ->get();

        $unreadCount = $notifications->whereNull('read_at')->count();

        return view('notifications.parent', compact('notifications', 'unreadCount'));
    }

    public function adminIndex(Request $request): View
    {
        $user = $request->user();
        $filter = $request->query('filter') === 'unread' ? 'unread' : 'all';

        $unreadCount = SystemNotification::where('user_id', $user->user_id)
            ->whereNull('read_at')
            ->count();

        $query = SystemNotification::where('user_id', $user->user_id)
            ->orderByDesc('created_at')
            ->orderByDesc('notification_id');

        if ($filter === 'unread') {
            $query->whereNull('read_at');
        }

        $notifications = $query->get();

        return view('notifications.admin', compact('notifications', 'unreadCount', 'filter'));
    }

    public function markRead(Request $request, SystemNotification $notification): RedirectResponse
    {
        abort_unless((int) $notification->user_id === (int) $request->user()->user_id, 403);

        if (is_null($notification->read_at)) {
            $notification->update(['read_at' => now()]);
        }

        return back();
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        SystemNotification::where('user_id', $request->user()->user_id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('message', 'All notifications marked as read.');
    }

    public function destroy(Request $request, SystemNotification $notification): RedirectResponse
    {
        abort_unless((int) $notification->user_id === (int) $request->user()->user_id, 403);

        $notification->delete();

        return back()->with('message', 'Notification deleted.');
    }
}
