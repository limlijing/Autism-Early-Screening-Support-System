<?php

namespace App\Services;

use App\Models\Child;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Database version of the Child Mode functions of routine/includes/functions.php:
 * the current activity, the timer, stars, requests to the parent and the reward shop.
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

    private $parentMode;

    public function __construct(ParentModeService $parentMode)
    {
        $this->parentMode = $parentMode;
    }

    // Only when the child has no routine yet today. If the parent later deletes the tasks,
    // the routine row stays, so the 5 tasks do not come back.
    public function addDefaultTasks(Child $child, int $parentId): void
    {
        $today = today()->toDateString();

        $hasRoutine = DB::table('routines')
            ->where('child_id', $child->child_id)
            ->where('routine_date', $today)
            ->exists();

        if ($hasRoutine) {
            return;
        }

        foreach (self::DEFAULT_TASKS as $task) {
            $task['instructions'] = '';
            $this->parentMode->addActivity($child, $parentId, $task, $today);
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
            if ($activity->activity_id === $current->activity_id) {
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

    // Changes the status and saves it in activity_progress.
    // Completing an activity gives the child one star (only one time).
    public function setStatus(Child $child, object $activity, string $status): void
    {
        $changes = ['status' => $status, 'updated_at' => now()];

        if ($status === 'In Progress') {
            $changes['started_at'] = now();
        }
        if ($status === 'Completed') {
            $changes['completed_at'] = now();
        }

        DB::table('activities')->where('activity_id', $activity->activity_id)->update($changes);

        DB::table('activity_progress')->insert([
            'activity_id' => $activity->activity_id,
            'child_id' => $child->child_id,
            'activity_status' => $status,
            'updated_at' => now(),
        ]);

        if ($status === 'Completed') {
            $this->giveStar($child, $activity->activity_id);
        }
    }

    private function giveStar(Child $child, int $activityId): void
    {
        // each activity gives only one star
        $alreadyGiven = DB::table('rewards')
            ->where('activity_id', $activityId)
            ->where('reward_type', 'Star')
            ->exists();

        if ($alreadyGiven) {
            return;
        }

        DB::table('rewards')->insert([
            'child_id' => $child->child_id,
            'activity_id' => $activityId,
            'reward_type' => 'Star',
            'stars_awarded' => 1,
            'date_earned' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Child::where('child_id', $child->child_id)->increment('stars');
    }

    // -------------------------------------------------- requests to the parent

    // $type is "Change Activity", "Give Up", "Help" or "Reward"
    public function sendRequest(Child $child, ?object $activity, string $type, string $value = ''): void
    {
        $activityId = null;
        if ($activity) {
            $activityId = $activity->activity_id;
        }

        $requestValue = null;
        if ($value !== '') {
            $requestValue = $value;
        }

        // only "Change Activity" needs a decision from the parent
        $status = 'New';
        if ($type === 'Change Activity') {
            $status = 'Pending';
        }

        DB::table('change_requests')->insert([
            'child_id' => $child->child_id,
            'activity_id' => $activityId,
            'request_type' => $type,
            'request_value' => $requestValue,
            'request_status' => $status,
            'request_date' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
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

        // take the stars only if the child has enough (one query, so a double tap cannot spend them twice)
        $taken = Child::where('child_id', $child->child_id)
            ->where('stars', '>=', $cost)
            ->decrement('stars', $cost);

        if ($taken === 0) {
            return false;
        }

        DB::table('rewards')->insert([
            'child_id' => $child->child_id,
            'reward_type' => $name,
            'reward_key' => $key,
            'stars_awarded' => $cost, // the stars that were spent
            'date_earned' => now(),
            'redeemed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // The parent has to give the reward in real life, so it goes to the requests page.
        $this->sendRequest($child, null, 'Reward', $name);

        return true;
    }

    // The rewards this child redeemed (newest first)
    public function myRewards(Child $child): Collection
    {
        return DB::table('change_requests')
            ->where('child_id', $child->child_id)
            ->where('request_type', 'Reward')
            ->orderByDesc('request_id')
            ->get();
    }
}
