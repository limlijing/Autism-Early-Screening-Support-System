<?php

namespace App\Http\Controllers;

use App\Models\SystemNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class NotificationController extends Controller
{
    private function readIds(int $userId): array
    {
        return Cache::get('aess_notif_read_' . $userId, []);
    }

    private function saveReadIds(int $userId, array $ids): void
    {
        Cache::forever('aess_notif_read_' . $userId, array_values(array_unique(array_map('intval', $ids))));
    }

    public function parentIndex(Request $request): View
    {
        $user = $request->user();
        $readIds = $this->readIds($user->UserID);

        $notifications = SystemNotification::where('UserID', $user->UserID)
            ->orderByDesc('NotificationDate')
            ->orderByDesc('NotificationID')
            ->get()
            ->map(function ($n) use ($readIds) {
                $n->is_read = in_array((int) $n->NotificationID, $readIds, true);
                return $n;
            });

        $unreadCount = $notifications->where('is_read', false)->count();

        return view('notifications.parent', compact('notifications', 'unreadCount'));
    }

    public function adminIndex(Request $request): View
    {
        $user = $request->user();
        $readIds = $this->readIds($user->UserID);

        $notifications = SystemNotification::where('UserID', $user->UserID)
            ->orderByDesc('NotificationDate')
            ->orderByDesc('NotificationID')
            ->get()
            ->map(function ($n) use ($readIds) {
                $msg = (string) $n->NotificationMessage;
                $n->is_read = in_array((int) $n->NotificationID, $readIds, true);

                // Parse metadata from notification message
                $riskLevel = null;
                $score = null;
                $childName = null;
                $childId = null;
                $screeningId = null;

                if (preg_match('/\((Low Risk|Moderate Risk|High Risk),\s*Score:\s*(\d+)\/\d+\)\s*completed for\s*(.+?)\./i', $msg, $m)) {
                    $riskLevel = $m[1];
                    $score = (int) $m[2];
                    $childName = trim($m[3]);

                    $child = DB::table('Child')->where('Cname', $childName)->first();
                    if ($child) {
                        $childId = (int) $child->ChildID;
                        $screening = DB::table('Screening')
                            ->join('Screening_Result', 'Screening_Result.ScreeningID', '=', 'Screening.ScreeningID')
                            ->where('Screening.ChildID', $childId)
                            ->where('Screening_Result.SRscore', $score)
                            ->orderByDesc('Screening.ScreeningID')
                            ->first();
                        $screeningId = $screening ? (int) $screening->ScreeningID : null;
                    }
                }

                $n->notification_type = match (true) {
                    stripos($msg, 'High Risk') !== false => 'HighRiskAlert',
                    stripos($msg, 'Screening') !== false => 'ScreeningResult',
                    default => 'SystemUpdate',
                };
                $n->child_id = $childId;
                $n->child_name = $childName;
                $n->screening_id = $screeningId;
                $n->risk_level = $riskLevel;
                $n->score = $score;

                return $n;
            });

        $unreadCount = $notifications->where('is_read', false)->count();

        return view('notifications.admin', compact('notifications', 'unreadCount'));
    }

    public function markRead(Request $request, SystemNotification $notification): RedirectResponse
    {
        $userId = (int) $request->user()->UserID;
        abort_unless((int) $notification->UserID === $userId, 403);

        $readIds = $this->readIds($userId);
        $readIds[] = (int) $notification->NotificationID;
        $this->saveReadIds($userId, $readIds);

        return back();
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $userId = (int) $request->user()->UserID;
        $allIds = SystemNotification::where('UserID', $userId)->pluck('NotificationID')->all();
        $this->saveReadIds($userId, $allIds);

        return back()->with('message', 'All notifications marked as read.');
    }

    public function destroy(Request $request, SystemNotification $notification): RedirectResponse
    {
        abort_unless((int) $notification->UserID === (int) $request->user()->UserID, 403);

        $notification->delete();

        return back()->with('message', 'Notification deleted.');
    }
}
