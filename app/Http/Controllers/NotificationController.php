<?php

namespace App\Http\Controllers;

use App\Models\SystemNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        $notifications = SystemNotification::where('user_id', $user->user_id)
            ->orderByDesc('created_at')
            ->orderByDesc('notification_id')
            ->get()
            ->map(function ($n) {
                $meta = is_array($n->data) ? $n->data : (json_decode($n->data ?? '{}', true) ?: []);
                $childId = $meta['child_id'] ?? null;
                $screeningId = $meta['screening_id'] ?? null;
                $childName = null;

                if ($childId) {
                    $child = DB::table('children')->where('child_id', $childId)->first();
                    $childName = $child->child_name ?? null;

                    if (!$screeningId) {
                        $recordQuery = DB::table('screening_records')->where('child_id', $childId);
                        if (isset($meta['score'])) {
                            $recordQuery->where('total_score', $meta['score']);
                        }
                        $record = $recordQuery->orderByDesc('screening_id')->first();
                        $screeningId = $record->screening_id ?? null;
                    }
                }

                $n->child_id = $childId;
                $n->child_name = $childName;
                $n->screening_id = $screeningId;
                $n->risk_level = $meta['risk_level'] ?? null;
                $n->score = $meta['score'] ?? null;
                return $n;
            });

        $unreadCount = $notifications->whereNull('read_at')->count();

        return view('notifications.admin', compact('notifications', 'unreadCount'));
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
