<?php

namespace App\Services;

use App\Models\Child;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Child Mode service backed by exact PDF Data Dictionary tables:
 * Daily_Routine, Routine_Activity, Activity_Progress, Activity_Request, Reward.
 */
class ChildModeService
{
    // Reward shop: key => [name, icon, star cost]
    public const REWARDS = [
        'game' => ['Extra Game Time', '🎮', 5],
        'story' => ['Extra Story Time', '📖', 3],
        'cartoon' => ['Watch Cartoons', '📺', 4],
        'sticker' => ['New Toy or Sticker', '🧸', 10],
    ];

    // The 5 tasks every child gets on a new day. The parent can change them in Daily Routine.
    public const DEFAULT_TASKS = [
        ['name' => 'Wake up', 'time' => '06:30', 'duration' => 5, 'icon' => '⏰'],
        ['name' => 'Brush teeth', 'time' => '07:00', 'duration' => 3, 'icon' => '🪥'],
        ['name' => 'Breakfast', 'time' => '07:15', 'duration' => 15, 'icon' => '🥣'],
        ['name' => 'Get ready for school', 'time' => '07:45', 'duration' => 10, 'icon' => '🎒'],
        ['name' => 'Lunch', 'time' => '12:00', 'duration' => 30, 'icon' => '🍱'],
    ];

    private ParentModeService $parentMode;

    public function __construct(ParentModeService $parentMode)
    {
        $this->parentMode = $parentMode;
    }

    // Only when the child has no routine yet today.
    public function addDefaultTasks(Child $child, string $parentEmail): void
    {
        $today = today()->toDateString();

        $hasRoutine = DB::table('Daily_Routine')
            ->where('ChildID', $child->ChildID)
            ->where('RoutineDate', $today)
            ->exists();

        if ($hasRoutine) {
            return;
        }

        foreach (self::DEFAULT_TASKS as $task) {
            $task['instructions'] = '';
            $this->parentMode->addActivity($child, $parentEmail, $task, $today);
        }
    }

    // ------------------------------------------------------------ activities

    public function todayActivities(Child $child): Collection
    {
        return $this->parentMode->activities($child, today()->toDateString());
    }

    // An activity is "open" if the child has not finished it yet
    public static function isOpen(object $activity): bool
    {
        return in_array($activity->status, ['Not Started', 'In Progress'], true);
    }

    // The activity the child should do now (the first one that is not finished today)
    public function currentActivity(Child $child): ?object
    {
        foreach ($this->todayActivities($child) as $activity) {
            if (self::isOpen($activity)) {
                return $activity;
            }
        }

        return null;
    }

    // The activity after the current one
    public function nextActivity(Child $child, object $current): ?object
    {
        $foundCurrent = false;

        foreach ($this->todayActivities($child) as $activity) {
            if ($foundCurrent && self::isOpen($activity)) {
                return $activity;
            }
            if ((int) $activity->ActivityID === (int) $current->ActivityID) {
                $foundCurrent = true;
            }
        }

        return null;
    }

    // Timer: total seconds of the activity
    public static function totalSeconds(object $activity): int
    {
        return $activity->duration * 60;
    }

    // Timer: how many seconds are left
    public static function secondsLeft(object $activity): int
    {
        $total = self::totalSeconds($activity);

        if ($activity->status !== 'In Progress' || !$activity->started_at) {
            return $total;
        }

        $passed = now()->timestamp - Carbon::parse($activity->started_at)->timestamp;

        return max(0, $total - $passed);
    }

    // Records status change in Activity_Progress.
    // Completing an activity generates at most one Reward row (1 star).
    public function setStatus(Child $child, object $activity, string $status): void
    {
        $progressId = (int) DB::table('Activity_Progress')->insertGetId([
            'ActivityID' => $activity->ActivityID,
            'ChildID' => $child->ChildID,
            'ActivityStatus' => $status,
            'UpdateDateTime' => now(),
        ]);

        if ($status === 'Completed') {
            $this->giveStar($child, (int) $activity->ActivityID, $progressId);
        }
    }

    private function giveStar(Child $child, int $activityId, int $progressId): void
    {
        // Reward tasks given by the parent do not earn another star.
        if (Cache::get('aess_reward_task_' . $activityId)) {
            return;
        }

        // Each activity gives at most one star reward.
        $alreadyGiven = DB::table('Reward')
            ->join('Activity_Progress', 'Activity_Progress.ProgressID', '=', 'Reward.ProgressID')
            ->where('Activity_Progress.ActivityID', $activityId)
            ->exists();

        if ($alreadyGiven) {
            return;
        }

        DB::table('Reward')->insert([
            'ProgressID' => $progressId,
            'ChildID' => $child->ChildID,
            'StarAwarded' => 1,
            'RewardDateTime' => now(),
        ]);
    }

    // -------------------------------------------------- requests to the parent

    // $type is "Change Activity", "Give Up", "Help" or "Reward"
    public function sendRequest(Child $child, ?object $activity, string $type, string $value = ''): void
    {
        $activityId = $activity ? (int) $activity->ActivityID : null;
        $requestValue = $value !== '' ? $value : null;

        DB::table('Activity_Request')->insert([
            'ChildID' => $child->ChildID,
            'ActivityID' => $activityId,
            'ReviewedByPEmail' => null,
            'RequestType' => $type,
            'RequestDescription' => $requestValue,
            'RequestStatus' => 'Pending',
            'RequestDateTime' => now(),
            'DecisionDateTime' => null,
        ]);

        // Also notify Parent (in-app Notification + Email to Parent.Pemail)
        $parentProfile = $child->parentProfile;
        if ($parentProfile) {
            $activityName = $activity?->ActivityName ?? 'an activity';
            $notifMessage = match ($type) {
                'Change Activity' => "{$child->Cname} requested to change activity ({$activityName}) to {$value}.",
                'Give Up' => "{$child->Cname} feels tired and skipped {$activityName}.",
                'Reward' => "{$child->Cname} redeemed a reward: {$value}. Please give it to your child.",
                default => "{$child->Cname} needs urgent help with {$activityName}.",
            };

            app(ParentNotificationService::class)->notifyParent(
                recipient: $parentProfile,
                message: $notifMessage,
                subject: "AESS Child Alert: {$child->Cname} ({$type})",
                actionUrl: route('parent.routine.requests'),
                actionLabel: 'View Child Requests',
            );
        }
    }

    // ---------------------------------------------------------------- rewards

    // The child spends stars on a reward. Returns false if there are not enough stars.
    public function redeem(Child $child, string $key): bool
    {
        if (!isset(self::REWARDS[$key])) {
            return false;
        }

        $reward = self::REWARDS[$key];
        $name = $reward[0];
        $cost = $reward[2];

        return DB::transaction(function () use ($child, $name, $cost) {
            $balance = (int) DB::table('Reward')
                ->where('ChildID', $child->ChildID)
                ->sum('StarAwarded');

            if ($balance < $cost) {
                return false;
            }

            // Deduct stars via Reward transaction ledger
            DB::table('Reward')->insert([
                'ProgressID' => null,
                'ChildID' => $child->ChildID,
                'StarAwarded' => -$cost,
                'RewardDateTime' => now(),
            ]);

            // Notify parent via Activity_Request so they can give the reward
            $this->sendRequest($child, null, 'Reward', $name);

            return true;
        });
    }

    // The rewards this child redeemed (newest first)
    public function myRewards(Child $child): Collection
    {
        return DB::table('Activity_Request')
            ->where('ChildID', $child->ChildID)
            ->where('RequestType', 'Reward')
            ->orderByDesc('RequestID')
            ->get();
    }
}
