<?php

namespace App\Http\Controllers;

use App\Services\ParentModeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/*
Daily Routine pages of Parent Mode (was routine/parent/routine.php, daily.php,
customise.php, add_activity.php, requests.php, progress.php).
 */
class RoutineController extends Controller
{
    public function __construct(private ParentModeService $mode)
    {
    }

    // Every routine page needs a child. Returns null if the parent has none yet.
    private function child(Request $request)
    {
        return $this->mode->activeChild($request->user());
    }

    private function needChild(): RedirectResponse
    {
        return redirect()
            ->route('parent.children')
            ->with('message', 'Please add a child profile first.')
            ->with('messageType', 'error');
    }

    // ------------------------------------------------- Daily Routine Management
    public function index(Request $request)
    {
        if (!$child = $this->child($request)) {
            return $this->needChild();
        }

        $today = today()->toDateString();

        return view('parent.routine.index', [
            'child' => $child,
            'today' => $this->mode->countActivities($child, $today, $today),
            'pending' => $this->mode->countPending($request->user()),
        ]);
    }

    // ------------------------------------------------------------ View Routine
    public function daily(Request $request)
    {
        if (!$child = $this->child($request)) {
            return $this->needChild();
        }

        $date = ParentModeService::selectedDate($request->query('d'));

        return view('parent.routine.daily', [
            'date' => $date,
            'activities' => $this->mode->activities($child, $date),
            'count' => $this->mode->countActivities($child, $date, $date),
        ]);
    }

    // ------------------------------------------------------- Customize Routine
    public function customise(Request $request)
    {
        if (!$child = $this->child($request)) {
            return $this->needChild();
        }

        $date = ParentModeService::selectedDate($request->query('d'));

        return view('parent.routine.customise', [
            'date' => $date,
            'activities' => $this->mode->activities($child, $date),
        ]);
    }

    public function saveCustomise(Request $request): RedirectResponse
    {
        if (!$child = $this->child($request)) {
            return $this->needChild();
        }

        $date = ParentModeService::selectedDate($request->input('d'));
        $action = $request->input('action');

        // Delete one activity
        if ($action === 'delete') {
            $this->mode->deleteActivity($child, (int) $request->input('id'));
            session()->flash('message', 'Activity removed.');
        }

        // Save the new order (it comes as text like "3,1,2")
        if ($action === 'saveOrder') {
            $ids = array_filter(explode(',', (string) $request->input('order')), fn ($id) => $id !== '');
            $this->mode->reorderActivities($child, array_map('intval', $ids));
            session()->flash('message', 'Routine saved.');
        }

        return redirect()->route('parent.routine.customise', ['d' => $date]);
    }

    // ------------------------------------------------------------ Add Activity
    public function createActivity(Request $request)
    {
        if (!$this->child($request)) {
            return $this->needChild();
        }

        return view('parent.routine.add-activity', [
            'date' => ParentModeService::selectedDate($request->query('d')),
        ]);
    }

    public function storeActivity(Request $request): RedirectResponse
    {
        if (!$child = $this->child($request)) {
            return $this->needChild();
        }

        $date = ParentModeService::selectedDate($request->input('d'));

        $request->merge([
            'name' => trim((string) $request->input('name')),
            'time' => trim((string) $request->input('time')),
            'instructions' => trim((string) $request->input('instructions')),
            'icon' => $request->input('icon') ?: '⭐', // no preset chosen: use the star
            'duration' => $request->input('duration', 10),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'time' => ['required', 'date_format:H:i'],
            'duration' => ['required', 'integer', Rule::in([3, 5, 10, 15, 20, 30, 45, 60])],
            'icon' => ['required', 'string', Rule::in(array_merge(ParentModeService::ICONS, ['⭐']))],
            'instructions' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Activity name is required.',
            'time.required' => 'Scheduled time is required.',
            'time.date_format' => 'Scheduled time is required.',
        ]);

        $data['instructions'] = (string) ($data['instructions'] ?? '');

        $this->mode->addActivity($child, $request->user()->parentProfile->Pemail, $data, $date);

        return redirect()
            ->route('parent.routine.customise', ['d' => $date])
            ->with('message', 'Activity added.');
    }

    // --------------------------------------------------------- Change Requests
    public function requests(Request $request)
    {
        $all = $this->mode->requests($request->user());

        return view('parent.routine.requests', [
            'tab' => $request->query('tab') === 'history' ? 'history' : 'pending',
            'pending' => $all->filter(fn ($r) => ParentModeService::isPending($r))->values(),
            'history' => $all->reject(fn ($r) => ParentModeService::isPending($r))->values(),
        ]);
    }

    public function answerRequest(Request $request): RedirectResponse
    {
        $decision = (string) $request->input('decision');

        if (in_array($decision, ['approve', 'dismiss', 'seen'], true)) {
            $requestId = (int) $request->input('id');
            $isReward = DB::table('Activity_Request')->where('RequestID', $requestId)->where('RequestType', 'Reward')->exists();

            $this->mode->reviewRequest($request->user(), $requestId, $decision);

            session()->flash('message', match ($decision) {
                'approve' => 'Request approved. The routine was updated.',
                'dismiss' => 'Request dismissed. The routine was not changed.',
                default => $isReward ? 'The reward was added to the tasks of your child.' : 'Marked as seen.',
            });
        }

        return redirect()->route('parent.routine.requests');
    }

    // ----------------------------------------------------- Progress Monitoring
    public function progress(Request $request)
    {
        if (!$child = $this->child($request)) {
            return $this->needChild();
        }

        $view = $request->query('view', 'daily');

        if ($view === 'weekly') {
            $from = Carbon::today()->startOfWeek(Carbon::MONDAY);
            $to = Carbon::today()->endOfWeek(Carbon::SUNDAY);
            $label = 'This week';
        } elseif ($view === 'monthly') {
            $from = Carbon::today()->startOfMonth();
            $to = Carbon::today()->endOfMonth();
            $label = Carbon::today()->format('F Y');
        } else {
            $view = 'daily';
            $from = $to = Carbon::today();
            $label = 'Today';
        }

        return view('parent.routine.progress', [
            'child' => $child,
            'view' => $view,
            'label' => $label,
            'count' => $this->mode->countActivities($child, $from->toDateString(), $to->toDateString()),
        ]);
    }
}
