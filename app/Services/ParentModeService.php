<?php

namespace App\Services;

use App\Models\Child;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;

/*
 * Parent Mode service backed by exact PDF Data Dictionary tables:
 * Parent, Child, Daily_Routine, Routine_Activity, Activity_Progress, Activity_Request, Reward.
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

    public const RACE_LIST = ['Malay', 'Chinese', 'Indian', 'Bumiputera Sabah/Sarawak', 'Other'];

    // ---------------------------------------------------------- children

    public function children(User $parent): Collection
    {
        $pemail = $parent->parentProfile?->Pemail;
        if (!$pemail) {
            return collect();
        }

        return Child::where('Pemail', $pemail)->orderBy('ChildID')->get();
    }

    public function findChild(User $parent, int $childId): ?Child
    {
        $pemail = $parent->parentProfile?->Pemail;
        if (!$pemail) {
            return null;
        }

        return Child::where('Pemail', $pemail)->where('ChildID', $childId)->first();
    }

    // The active child (the routine pages show this child). Kept in the session.
    public function activeChild(User $parent): ?Child
    {
        $id = (int) session('active_child_id', 0);
        $child = $id ? $this->findChild($parent, $id) : null;

        if (!$child) {
            $pemail = $parent->parentProfile?->Pemail;
            $child = $pemail ? Child::where('Pemail', $pemail)->orderBy('ChildID')->first() : null;
            session(['active_child_id' => $child?->ChildID]);
        }

        return $child;
    }

    public function setActiveChild(Child $child): void
    {
        session(['active_child_id' => $child->ChildID]);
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
        $parts = [self::age($child->Cdateofbirth)];
        if ($child->Crace) {
            $parts[] = $child->Crace;
        }

        return implode(' • ', array_filter($parts));
    }

    // Photo if there is one, if not an emoji.
    public static function avatar(?Child $child): HtmlString
    {
        if ($child && $child->Cphoto) {
            return new HtmlString('<img src="' . e(asset('aess/routine/images/' . $child->Cphoto)) . '" alt="">');
        }

        return new HtmlString($child && $child->Cgender === 'Male' ? '👦' : '👧');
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
        return DB::table('Routine_Activity')
            ->join('Daily_Routine', 'Daily_Routine.RoutineID', '=', 'Routine_Activity.RoutineID')
            ->where('Daily_Routine.ChildID', $child->ChildID)
            ->select('Routine_Activity.*', 'Daily_Routine.RoutineDate', 'Daily_Routine.ChildID');
    }

    public function enrichActivity(object $activity): object
    {
        $progressRows = DB::table('Activity_Progress')
            ->where('ActivityID', $activity->ActivityID)
            ->orderByDesc('ProgressID')
            ->get();

        $latest = $progressRows->first();
        $started = $progressRows->firstWhere('ActivityStatus', 'In Progress');
        $completed = $progressRows->firstWhere('ActivityStatus', 'Completed');

        $meta = Cache::get('aess_activity_meta_' . $activity->ActivityID, []);
        $defaultDuration = 10;
        foreach (ChildModeService::DEFAULT_TASKS as $task) {
            if ($task['name'] === $activity->ActivityName) {
                $defaultDuration = $task['duration'];
                break;
            }
        }

        $activity->status = $latest?->ActivityStatus ?? 'Not Started';
        $activity->started_at = $started?->UpdateDateTime;
        $activity->completed_at = $completed?->UpdateDateTime;
        $activity->icon = $activity->ActivityPicture ?: '⭐';
        $activity->duration = (int) ($meta['duration'] ?? $defaultDuration);
        $activity->instructions = $meta['instructions'] ?? null;

        return $activity;
    }

    public function activities(Child $child, string $date): Collection
    {
        return $this->activityQuery($child)
            ->where('Daily_Routine.RoutineDate', $date)
            ->orderBy('Routine_Activity.ActivitySequence')
            ->orderBy('Routine_Activity.ActivityID')
            ->get()
            ->map(fn ($activity) => $this->enrichActivity($activity));
    }

    public function findActivity(Child $child, int $activityId): ?object
    {
        $activity = $this->activityQuery($child)
            ->where('Routine_Activity.ActivityID', $activityId)
            ->first();

        return $activity ? $this->enrichActivity($activity) : null;
    }

    // Counts the activities by status between two dates.
    public function countActivities(?Child $child, string $from, string $to): array
    {
        $count = ['total' => 0, 'Completed' => 0, 'In Progress' => 0, 'Not Started' => 0, 'Skipped' => 0, 'percent' => 0];

        if (!$child) {
            return $count;
        }

        $activities = $this->activityQuery($child)
            ->whereBetween('Daily_Routine.RoutineDate', [$from, $to])
            ->get();

        foreach ($activities as $activity) {
            $enriched = $this->enrichActivity($activity);
            $count['total']++;
            $count[$enriched->status] = ($count[$enriched->status] ?? 0) + 1;
        }

        if ($count['total'] > 0) {
            $count['percent'] = (int) round($count['Completed'] / $count['total'] * 100);
        }

        return $count;
    }

    private function routineFor(Child $child, string $date, string $parentEmail): int
    {
        $routine = DB::table('Daily_Routine')
            ->where('ChildID', $child->ChildID)
            ->where('RoutineDate', $date)
            ->orderBy('RoutineID')
            ->first();

        if ($routine) {
            return (int) $routine->RoutineID;
        }

        return (int) DB::table('Daily_Routine')->insertGetId([
            'Pemail' => $parentEmail,
            'ChildID' => $child->ChildID,
            'RoutineName' => 'Daily Routine',
            'RoutineDate' => $date,
            'CreatedDateTime' => now(),
        ]);
    }

    public function addActivity(Child $child, string $parentEmail, array $data, string $date): int
    {
        $routineId = $this->routineFor($child, $date, $parentEmail);
        $order = (int) DB::table('Routine_Activity')->where('RoutineID', $routineId)->max('ActivitySequence') + 1;

        $activityId = (int) DB::table('Routine_Activity')->insertGetId([
            'RoutineID' => $routineId,
            'ActivityName' => $data['name'],
            'ScheduledTime' => $data['time'],
            'ActivityPicture' => $data['icon'] ?? '⭐',
            'ActivitySequence' => $order,
        ]);

        Cache::forever('aess_activity_meta_' . $activityId, [
            'duration' => (int) ($data['duration'] ?? 10),
            'instructions' => ($data['instructions'] ?? '') !== '' ? $data['instructions'] : null,
        ]);

        return $activityId;
    }

    public function deleteActivity(Child $child, int $activityId): void
    {
        $owned = $this->activityQuery($child)
            ->where('Routine_Activity.ActivityID', $activityId)
            ->exists();

        if ($owned) {
            DB::table('Routine_Activity')->where('ActivityID', $activityId)->delete();
            Cache::forget('aess_activity_meta_' . $activityId);
        }
    }

    // $ids is the new order, for example [3, 1, 2]
    public function reorderActivities(Child $child, array $ids): void
    {
        $validIds = $this->activityQuery($child)->pluck('Routine_Activity.ActivityID')->all();

        DB::transaction(function () use ($ids, $validIds) {
            foreach (array_values($ids) as $position => $id) {
                $intId = (int) $id;
                if (in_array($intId, $validIds, true)) {
                    DB::table('Routine_Activity')
                        ->where('ActivityID', $intId)
                        ->update(['ActivitySequence' => $position + 1]);
                }
            }
        });
    }

    // ---------------------------------------------------------- requests

    // All requests for this parent's children, newest first.
    public function requests(User $parent): Collection
    {
        $pemail = $parent->parentProfile?->Pemail;
        if (!$pemail) {
            return collect();
        }

        return DB::table('Activity_Request')
            ->join('Child', 'Child.ChildID', '=', 'Activity_Request.ChildID')
            ->leftJoin('Routine_Activity', 'Routine_Activity.ActivityID', '=', 'Activity_Request.ActivityID')
            ->where('Child.Pemail', $pemail)
            ->orderByDesc('Activity_Request.RequestDateTime')
            ->orderByDesc('Activity_Request.RequestID')
            ->select('Activity_Request.*', 'Child.Cname', 'Routine_Activity.ActivityName')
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
        $name = $request->Cname;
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
                'dismiss' => 'Rejected',
                default => $isReward ? 'Given' : 'Seen',
            };

            DB::table('Activity_Request')->where('RequestID', $request->RequestID)->update([
                'RequestStatus' => $status,
                'ReviewedByPEmail' => $parent->parentProfile->Pemail,
                'DecisionDateTime' => now(),
            ]);

            // The parent gave the reward: it becomes a task of today
            if ($isReward && $decision === 'seen') {
                $this->giveRewardTask($parent, $request);

                return;
            }

            if ($decision !== 'approve' || !$request->ActivityID) {
                return;
            }

            $old = DB::table('Routine_Activity')->where('ActivityID', $request->ActivityID)->first();

            if (!$old) {
                return;
            }

            // The new activity takes the place of the old one.
            // The old one moves to the end of the list.
            $last = (int) DB::table('Routine_Activity')->where('RoutineID', $old->RoutineID)->max('ActivitySequence');

            $newId = (int) DB::table('Routine_Activity')->insertGetId([
                'RoutineID' => $old->RoutineID,
                'ActivityName' => (string) $request->RequestDescription,
                'ScheduledTime' => now()->format('H:i'),
                'ActivityPicture' => self::CHANGE_OPTIONS[$request->RequestDescription] ?? '⭐',
                'ActivitySequence' => $old->ActivitySequence,
            ]);

            Cache::forever('aess_activity_meta_' . $newId, [
                'duration' => 15,
                'instructions' => null,
            ]);

            DB::table('Routine_Activity')->where('ActivityID', $old->ActivityID)->update([
                'ActivitySequence' => $last + 1,
            ]);
        });
    }

    // The reward becomes a task at the end of today's list, so the child can enjoy it.
    private function giveRewardTask(User $parent, object $request): void
    {
        $child = Child::where('ChildID', $request->ChildID)->first();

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
        $routineId = $this->routineFor($child, $today, $parent->parentProfile->Pemail);
        $order = (int) DB::table('Routine_Activity')->where('RoutineID', $routineId)->max('ActivitySequence') + 1;

        $activityId = (int) DB::table('Routine_Activity')->insertGetId([
            'RoutineID' => $routineId,
            'ActivityName' => (string) $request->RequestDescription,
            'ScheduledTime' => now()->format('H:i'),
            'ActivityPicture' => $icon,
            'ActivitySequence' => $order,
        ]);

        Cache::forever('aess_activity_meta_' . $activityId, [
            'duration' => 15,
            'instructions' => 'This is your reward. Enjoy it!',
        ]);
        Cache::forever('aess_reward_task_' . $activityId, true);
    }
}
