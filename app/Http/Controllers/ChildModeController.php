<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Services\ChildModeService;
use App\Services\ParentModeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * All the pages of Child Mode (was routine/child/*.php).
 * The child uses the account of the parent who is signed in, and the active child chosen in My Children.
 */
class ChildModeController extends Controller
{
    private $parentMode;
    private $mode;

    public function __construct(ParentModeService $parentMode, ChildModeService $mode)
    {
        $this->parentMode = $parentMode;
        $this->mode = $mode;
    }

    // Every Child Mode page needs a child. Returns null if the parent has none yet.
    private function child(Request $request): ?Child
    {
        $child = $this->parentMode->activeChild($request->user());

        if ($child) {
            $this->mode->addDefaultTasks($child, $request->user()->parentProfile->Pemail);
        }

        return $child;
    }

    private function needChild(): RedirectResponse
    {
        return redirect()
            ->route('parent.children')
            ->with('message', 'Please add a child profile first.')
            ->with('messageType', 'error');
    }

    // ------------------------------------------------------------------ Home
    public function home(Request $request)
    {
        $child = $this->child($request);

        if (!$child) {
            return $this->needChild();
        }

        $now = $this->mode->currentActivity($child);
        $today = today()->toDateString();

        $next = null;
        if ($now) {
            $next = $this->mode->nextActivity($child, $now);
        }

        return view('child.home', [
            'child' => $child,
            'now' => $now,
            'next' => $next,
            'count' => $this->parentMode->countActivities($child, $today, $today),
        ]);
    }

    // The child taps the NOW card to start the activity
    public function start(Request $request): RedirectResponse
    {
        $child = $this->child($request);

        if (!$child) {
            return $this->needChild();
        }

        $now = $this->mode->currentActivity($child);

        if ($now && $now->status === 'Not Started') {
            $this->mode->setStatus($child, $now, 'In Progress');
        }

        return redirect()->route('child.task');
    }

    // ------------------------------------------------------- Task with timer
    public function task(Request $request)
    {
        $child = $this->child($request);

        if (!$child) {
            return $this->needChild();
        }

        $now = $this->mode->currentActivity($child);

        if (!$now) {
            return redirect()->route('parent.child-mode');
        }

        return view('child.task', [
            'child' => $child,
            'now' => $now,
            'next' => $this->mode->nextActivity($child, $now),
            'total' => ChildModeService::totalSeconds($now),
            'left' => ChildModeService::secondsLeft($now),
        ]);
    }

    // "I am done"
    public function finish(Request $request): RedirectResponse
    {
        $child = $this->child($request);

        if (!$child) {
            return $this->needChild();
        }

        $now = $this->mode->currentActivity($child);

        if ($now && $now->status === 'In Progress') {
            $this->mode->setStatus($child, $now, 'Completed');
        }

        return redirect()->route('child.done');
    }

    public function done(Request $request)
    {
        $child = $this->child($request);

        if (!$child) {
            return $this->needChild();
        }

        return view('child.done', ['child' => $child]);
    }

    // ----------------------------------------------------------------- Break
    public function breakPage(Request $request)
    {
        $child = $this->child($request);

        if (!$child) {
            return $this->needChild();
        }

        if (!$this->mode->currentActivity($child)) {
            return redirect()->route('parent.child-mode');
        }

        return view('child.break', ['child' => $child]);
    }

    // Give up: the activity is skipped and the parent is told
    public function giveUp(Request $request): RedirectResponse
    {
        $child = $this->child($request);

        if (!$child) {
            return $this->needChild();
        }

        $now = $this->mode->currentActivity($child);

        if ($now) {
            $this->mode->setStatus($child, $now, 'Skipped');
            $this->mode->sendRequest($child, $now, 'Give Up');
        }

        return redirect()
            ->route('parent.child-mode')
            ->with('notice', 'Okay. Your parent knows you need a break.');
    }

    // -------------------------------------------------------- Change Activity
    public function changePage(Request $request)
    {
        $child = $this->child($request);

        if (!$child) {
            return $this->needChild();
        }

        if (!$this->mode->currentActivity($child)) {
            return redirect()->route('parent.child-mode');
        }

        return view('child.change', [
            'child' => $child,
            'options' => ParentModeService::CHANGE_OPTIONS,
        ]);
    }

    // The child picks another activity. The parent will answer.
    public function storeChange(Request $request): RedirectResponse
    {
        $child = $this->child($request);

        if (!$child) {
            return $this->needChild();
        }

        $data = $request->validate([
            'pick' => ['required', 'string', Rule::in(array_keys(ParentModeService::CHANGE_OPTIONS))],
        ]);

        $now = $this->mode->currentActivity($child);

        if ($now) {
            $this->mode->sendRequest($child, $now, 'Change Activity', $data['pick']);
        }

        return redirect()
            ->route('parent.child-mode')
            ->with('notice', 'Your request was sent. Please wait for your parent.');
    }

    // ------------------------------------------------------------ Urgent help
    public function help(Request $request)
    {
        $child = $this->child($request);

        if (!$child) {
            return $this->needChild();
        }

        return view('child.help', [
            'child' => $child,
            'now' => $this->mode->currentActivity($child),
            'helpSent' => $request->has('sent'),
        ]);
    }

    // The HELP button tells the parent
    public function sendHelp(Request $request): RedirectResponse
    {
        $child = $this->child($request);

        if (!$child) {
            return $this->needChild();
        }

        $now = $this->mode->currentActivity($child);

        if ($now) {
            $this->mode->sendRequest($child, $now, 'Help');
        }

        return redirect()->route('child.help', ['sent' => 1]);
    }

    // -------------------------------------------------------------- My Tasks
    public function tasks(Request $request)
    {
        $child = $this->child($request);

        if (!$child) {
            return $this->needChild();
        }

        $today = today()->toDateString();

        return view('child.tasks', [
            'child' => $child,
            'activities' => $this->mode->todayActivities($child),
            'count' => $this->parentMode->countActivities($child, $today, $today),
            'now' => $this->mode->currentActivity($child),
        ]);
    }

    // --------------------------------------------------------------- Rewards
    public function rewards(Request $request)
    {
        $child = $this->child($request);

        if (!$child) {
            return $this->needChild();
        }

        return view('child.rewards', [
            'child' => $child,
            'rewards' => ChildModeService::REWARDS,
            'myRewards' => $this->mode->myRewards($child),
        ]);
    }

    // The child spends stars on a reward
    public function redeem(Request $request): RedirectResponse
    {
        $child = $this->child($request);

        if (!$child) {
            return $this->needChild();
        }

        $data = $request->validate(['item' => ['required', 'string']]);

        if ($this->mode->redeem($child, $data['item'])) {
            $notice = 'Reward redeemed. Your parent will give it to you!';
        } else {
            $notice = 'You need more stars for that one.';
        }

        return redirect()->route('child.rewards')->with('notice', $notice);
    }
}
