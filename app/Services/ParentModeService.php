<?php

namespace App\Services;

use App\Models\Child;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;

/**
 * Database version of routine/includes/functions.php for Parent Mode.
 * (The old file kept everything in $_SESSION as demo data.)
 */
class ParentModeService
{
    public const ICONS = ['⏰', '🪥', '🥣', '🎒', '🍱', '🛏️', '🚿', '👕', '📚', '✏️', '🎮', '🧸', '🎨', '🧩', '🎵', '🍎', '⚽', '🚌'];

    public const CHANGE_OPTIONS = [
        'Play Puzzle' => '🧩',
        'Drawing' => '🎨',
        'Listen Music' => '🎵',
        'Rest / Quiet Time' => '🌙',
        'Read a Book' => '📖',
        'Walk Around' => '🚶',
    ];

    public const DIAGNOSIS_LIST = ['Autism Spectrum Disorder', 'Under screening', 'No diagnosis', 'Other'];

    // ---------------------------------------------------------- children

    public function children(User $parent): Collection
    {
        return Child::where('parent_id', $parent->user_id)->orderBy('child_id')->get();
    }

    public function findChild(User $parent, int $childId): ?Child
    {
        return Child::where('parent_id', $parent->user_id)->where('child_id', $childId)->first();
    }

    // The active child (the routine pages show this child). Kept in the session.
    public function activeChild(User $parent): ?Child
    {
        $id = (int) session('active_child_id', 0);
        $child = $id ? $this->findChild($parent, $id) : null;

        if (!$child) {
            $child = Child::where('parent_id', $parent->user_id)->orderBy('child_id')->first();
            session(['active_child_id' => $child?->child_id]);
        }

        return $child;
    }

    public function setActiveChild(Child $child): void
    {
        session(['active_child_id' => $child->child_id]);
    }

    public static function age(Carbon|string|null $dob): string
    {
        if (!$dob) {
            return '';
        }

        $difference = Carbon::parse($dob)->startOfDay()->diff(today());

        if ($difference->y >= 2) {
            return 'Age ' . $difference->y;
        }

        return ($difference->y * 12 + $difference->m) . ' months';
    }

    public static function childInfo(Child $child): string
    {
        return self::age($child->date_of_birth) . ' • ' . (string) $child->diagnosis_level;
    }

    // Photo if there is one, if not an emoji.
    public static function avatar(?Child $child): HtmlString
    {
        if ($child && $child->photo_path) {
            return new HtmlString('<img src="' . e(asset('aess/routine/images/' . $child->photo_path)) . '" alt="">');
        }

        return new HtmlString($child && $child->gender === 'Male' ? '👦' : '👧');
    }

    // Saves the photo in public/aess/routine/images and returns the file name.
    public function storePhoto($file): string
    {
        $name = uniqid('photo_') . '.' . strtolower($file->getClientOriginalExtension());
        $file->move(public_path('aess/routine/images'), $name);

        return $name;
    }

    // -------------------------------------------------------- activities

    public static function isValidDate(?string $date): bool
    {
        return is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1;
    }

    // The date chosen in the tabs (?d=2026-12-08). If there is none, use today.
    public static function selectedDate(?string $date): string
    {
        return self::isValidDate($date) ? $date : today()->toDateString();
    }

    // The Today / Thu 10 / Fri 11 / Sat 12 tabs
    public static function dayTabs(): array
    {
        $tabs = [];

        for ($i = 0; $i < 4; $i++) {
            $date = today()->addDays($i);
            $tabs[$date->toDateString()] = $i === 0 ? 'Today' : $date->format('D j');
        }

        return $tabs;
    }

    private function activityQuery(Child $child)
    {
        return DB::table('routine_activity')
            ->join('daily_routine', 'daily_routine.RoutineID', '=', 'routine_activity.routine_id')
            ->where('routine_activity.child_id', $child->child_id)
            ->select('routine_activity.*', 'daily_routine.RoutineDate');
    }

    public function activities(Child $child, string $date): Collection
    {
        return $this->activityQuery($child)
            ->where('daily_routine.RoutineDate', $date)
            ->orderBy('routine_activity.ActivitySequence')
            ->orderBy('routine_activity.ActivityID')
            ->get();
    }

    public function findActivity(Child $child, int $activityId): ?object
    {
        return $this->activityQuery($child)->where('routine_activity.ActivityID', $activityId)->first();
    }

    // Counts the activities by status between two dates.
    public function countActivities(?Child $child, string $from, string $to): array
    {
        $count = ['total' => 0, 'Completed' => 0, 'In Progress' => 0, 'Not Started' => 0, 'Skipped' => 0, 'percent' => 0];

        if (!$child) {
            return $count;
        }

        $statuses = $this->activityQuery($child)
            ->whereBetween('daily_routine.RoutineDate', [$from, $to])
            ->pluck('routine_activity.status');

        foreach ($statuses as $status) {
            $count['total']++;
            $count[$status] = ($count[$status] ?? 0) + 1;
        }

        if ($count['total'] > 0) {
            $count['percent'] = (int) round($count['Completed'] / $count['total'] * 100);
        }

        return $count;
    }

    private function routineFor(Child $child, string $date, int $createdBy): int
    {
        $routine = DB::table('daily_routine')
            ->where('child_id', $child->child_id)
            ->where('RoutineDate', $date)
            ->orderBy('RoutineID')
            ->first();

        if ($routine) {
            return $routine->RoutineID;
        }

        return DB::table('daily_routine')->insertGetId([
            'child_id' => $child->child_id,
            'created_by_user_id' => $createdBy,
            'RoutineName' => 'Daily Routine',
            'RoutineDate' => $date,
            'CreatedDateTime' => now(),
            'updated_at' => now(),
        ]);
    }

    public function addActivity(Child $child, int $createdBy, array $data, string $date): int
    {
        $routineId = $this->routineFor($child, $date, $createdBy);
        $order = (int) DB::table('routine_activity')->where('routine_id', $routineId)->max('ActivitySequence') + 1;

        return DB::table('routine_activity')->insertGetId([
            'routine_id' => $routineId,
            'child_id' => $child->child_id,
            'ActivityName' => $data['name'],
            'ScheduledTime' => $data['time'],
            'duration' => $data['duration'],
            'icon' => $data['icon'],
            'instructions' => $data['instructions'] !== '' ? $data['instructions'] : null,
            'ActivitySequence' => $order,
            'status' => 'Not Started',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function deleteActivity(Child $child, int $activityId): void
    {
        DB::table('routine_activity')
            ->where('child_id', $child->child_id)
            ->where('ActivityID', $activityId)
            ->delete();
    }

    // $ids is the new order, for example [3, 1, 2]
    public function reorderActivities(Child $child, array $ids): void
    {
        DB::transaction(function () use ($child, $ids) {
            foreach (array_values($ids) as $position => $id) {
                DB::table('routine_activity')
                    ->where('child_id', $child->child_id)
                    ->where('ActivityID', (int) $id)
                    ->update(['ActivitySequence' => $position + 1, 'updated_at' => now()]);
            }
        });
    }

    // ---------------------------------------------------------- requests

    // All requests for this parent's children, newest first.
    public function requests(User $parent): Collection
    {
        return DB::table('activity_requests')
            ->join('children', 'children.child_id', '=', 'activity_requests.child_id')
            ->leftJoin('routine_activity', 'routine_activity.ActivityID', '=', 'activity_requests.activity_id')
            ->where('children.parent_id', $parent->user_id)
            ->orderByDesc('activity_requests.RequestDateTime')
            ->orderByDesc('activity_requests.RequestID')
            ->select('activity_requests.*', 'children.child_name', 'routine_activity.ActivityName')
            ->get();
    }

    public static function isPending(object $request): bool
    {
        return in_array($request->RequestStatus, ['Pending', 'New'], true);
    }

    public function countPending(User $parent): int
    {
        return $this->requests($parent)->filter(fn ($r) => self::isPending($r))->count();
    }

    // The sentence shown on each card
    public static function requestText(object $request): string
    {
        $name = $request->child_name;
        $activity = $request->ActivityName ?? 'an activity';

        if ($request->RequestType === 'Change Activity') {
            return $name . ' wants to do a different activity (' . strtolower((string) $request->RequestDescription) . ').';
        }
        if ($request->RequestType === 'Give Up') {
            return $name . ' feels tired and wants a break. ' . $activity . ' was skipped.';
        }
        if ($request->RequestType === 'Reward') {
            return $name . ' redeemed a reward: ' . $request->RequestDescription . '. Please give it to your child.';
        }

        return $name . ' needs help with ' . strtolower($activity) . '.';
    }

    public static function requestIcon(string $type): string
    {
        return match ($type) {
            'Change Activity' => '🍀',
            'Give Up' => '😴',
            'Reward' => '🎁',
            default => '🆘',
        };
    }

    public static function requestColor(string $type): string
    {
        return match ($type) {
            'Change Activity' => 'purple',
            'Give Up' => 'yellow',
            'Reward' => 'green',
            default => 'red',
        };
    }

    // $decision is "approve", "dismiss" or "seen"
    public function reviewRequest(User $parent, int $requestId, string $decision): void
    {
        $request = $this->requests($parent)->firstWhere('RequestID', $requestId);

        if (!$request) {
            return;
        }

        DB::transaction(function () use ($parent, $request, $decision) {
            $isReward = $request->RequestType === 'Reward';

            $status = match ($decision) {
                'approve' => 'Approved',
                'dismiss' => 'Dismissed',
                default => $isReward ? 'Given' : 'Seen',
            };

            DB::table('activity_requests')->where('RequestID', $request->RequestID)->update([
                'RequestStatus' => $status,
                'responded_by_user_id' => $parent->user_id,
                'DecisionDateTime' => now(),
            ]);

            // The parent gave the reward: it becomes a task of today
            if ($isReward && $decision === 'seen') {
                $this->giveRewardTask($parent, $request);

                return;
            }

            if ($decision !== 'approve' || !$request->activity_id) {
                return;
            }

            $old = DB::table('routine_activity')->where('ActivityID', $request->activity_id)->first();

            if (!$old) {
                return;
            }

            // The new activity takes the place of the old one.
            // The old one moves to the end of the list.
            $last = (int) DB::table('routine_activity')->where('routine_id', $old->routine_id)->max('ActivitySequence');

            DB::table('routine_activity')->insert([
                'routine_id' => $old->routine_id,
                'child_id' => $old->child_id,
                'ActivityName' => (string) $request->RequestDescription,
                'ScheduledTime' => now()->format('H:i'),
                'duration' => 15,
                'icon' => self::CHANGE_OPTIONS[$request->RequestDescription] ?? '⭐',
                'ActivitySequence' => $old->ActivitySequence,
                'status' => 'Not Started',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('routine_activity')->where('ActivityID', $old->ActivityID)->update([
                'ActivitySequence' => $last + 1,
                'status' => 'Not Started',
                'started_at' => null,
                'updated_at' => now(),
            ]);
        });
    }

    // The reward becomes a task at the end of today's list, so the child can enjoy it.
    // It does not give another star (a "Star" row with 0 stars is saved for it).
    private function giveRewardTask(User $parent, object $request): void
    {
        $child = Child::where('child_id', $request->child_id)->first();

        if (!$child) {
            return;
        }

        $icon = '🎁';
        foreach (ChildModeService::REWARDS as $reward) {
            if ($reward[0] === $request->RequestDescription) {
                $icon = $reward[1];
            }
        }

        $today = today()->toDateString();
        $routineId = $this->routineFor($child, $today, $parent->user_id);
        $order = (int) DB::table('routine_activity')->where('routine_id', $routineId)->max('ActivitySequence') + 1;

        $activityId = DB::table('routine_activity')->insertGetId([
            'routine_id' => $routineId,
            'child_id' => $child->child_id,
            'ActivityName' => (string) $request->RequestDescription,
            'ScheduledTime' => now()->format('H:i'),
            'duration' => 15,
            'icon' => $icon,
            'instructions' => 'This is your reward. Enjoy it!',
            'ActivitySequence' => $order,
            'status' => 'Not Started',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('reward')->insert([
            'child_id' => $child->child_id,
            'activity_id' => $activityId,
            'reward_type' => 'Star',
            'StarAwarded' => 0,
            'RewardDateTime' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
