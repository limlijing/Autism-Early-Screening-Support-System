<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Services\OkuFormService;
use App\Services\ParentModeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

/**
 * Parent Mode pages that were moved from routine/parent/*.php.
 * They now show the parent who is signed in, instead of the demo "Mrs Lee".
 */
class ParentController extends Controller
{
    // "Lim Li Jing" becomes "LL" (same as getInitials() in routine/includes/functions.php)
    public static function initials(string $name): string
    {
        $initials = '';

        foreach (explode(' ', trim($name)) as $word) {
            if ($word !== '') {
                $initials .= strtoupper(substr($word, 0, 1));
            }
        }

        return substr($initials, 0, 2);
    }

    // ------------------------------------------------------------------
    // Parent Home (was routine/parent/home.php)
    // ------------------------------------------------------------------
    public function home(Request $request)
    {
        $parent = $request->user();

        // The child shown on the banner: the parent's first child, if any.
        $child = $this->firstChild($request);

        $today = ['total' => 0, 'Completed' => 0];

        if ($child && Schema::hasTable('activities') && Schema::hasTable('routines')) {
            $statuses = DB::table('activities')
                ->join('routines', 'routines.routine_id', '=', 'activities.routine_id')
                ->where('activities.child_id', $child->child_id)
                ->whereDate('routines.routine_date', today())
                ->pluck('activities.status');

            $today['total'] = $statuses->count();
            $today['Completed'] = $statuses->filter(fn ($status) => $status === 'Completed')->count();
        }

        // BPPOKU form of the child on the banner: not started, draft or completed.
        $okuApplication = $child ? app(OkuFormService::class)->find($child) : null;
        $oku = match (true) {
            !$okuApplication => ['label' => 'Not filled yet', 'class' => 'new'],
            $okuApplication->isCompleted() => ['label' => 'Completed', 'class' => 'done'],
            default => ['label' => 'Draft', 'class' => 'draft'],
        };

        return view('parent.home', compact('parent', 'child', 'today', 'oku'));
    }

    // ------------------------------------------------------------------
    // Profile (was routine/parent/profile.php)
    // ------------------------------------------------------------------
    public function profile(Request $request)
    {
        return view('parent.profile', ['parent' => $request->user()]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        // Form 2: change password
        if ($request->input('action') === 'password') {
            $request->validateWithBag('password', [
                'oldPassword' => ['required', 'current_password'],
                'newPassword' => ['required', 'string', 'min:8'],
                'confirmPassword' => ['same:newPassword'],
            ], [
                'oldPassword.required' => 'Current password is incorrect.',
                'oldPassword.current_password' => 'Current password is incorrect.',
                'newPassword.required' => 'New password must be at least 8 characters.',
                'newPassword.min' => 'New password must be at least 8 characters.',
                'confirmPassword.same' => 'New password and confirmation do not match.',
            ]);

            $user->forceFill(['password_hash' => $request->input('newPassword')])->save(); // hashed by the model cast

            // New session id after a password change.
            $request->session()->regenerate();

            return redirect()->route('parent.profile')->with('message', 'Password changed.');
        }

        // Form 1: personal information
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'email' => strtolower(trim((string) $request->input('email'))),
            'phone' => trim((string) $request->input('phone')),
        ]);

        $data = $request->validateWithBag('info', [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($user->user_id, 'user_id')],
            'phone' => ['nullable', 'string', 'max:20'],
        ], [
            'name.required' => 'Full name is required.',
            'email.required' => 'Email is required.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'This email address is already used by another account.',
        ]);

        $user->update([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone_number' => $data['phone'] !== '' ? $data['phone'] : null,
        ]);

        return redirect()->route('parent.profile')->with('message', 'Profile updated.');
    }

    // ------------------------------------------------------------------
    // Choose Parent Mode or Child Mode (was routine/index.php)
    // ------------------------------------------------------------------
    public function chooseMode(Request $request)
    {
        return view('parent.mode', ['child' => $this->firstChild($request)]);
    }

    public function childMode(Request $request)
    {
        return view('parent.child-mode', ['child' => $this->firstChild($request)]);
    }

    // The active child chosen in My Children (or the first child).
    private function firstChild(Request $request): ?Child
    {
        return app(ParentModeService::class)->activeChild($request->user());
    }
}
