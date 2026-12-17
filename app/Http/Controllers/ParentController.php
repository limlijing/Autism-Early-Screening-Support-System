<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Services\OkuFormService;
use App\Services\ParentModeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Parent Mode pages (Home, Profile, Mode Chooser).
 */
class ParentController extends Controller
{
    // "Lim Li Jing" becomes "LL"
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
    // Parent Home
    // ------------------------------------------------------------------
    public function home(Request $request)
    {
        $parent = $request->user()->load('parentProfile');

        $child = $this->firstChild($request);
        $todayDate = today()->toDateString();
        $today = app(ParentModeService::class)->countActivities($child, $todayDate, $todayDate);

        $okuApplication = $child ? app(OkuFormService::class)->find($child) : null;
        $oku = match (true) {
            !$okuApplication => ['label' => 'Not filled yet', 'class' => 'new'],
            $okuApplication->isCompleted() => ['label' => 'Completed', 'class' => 'done'],
            default => ['label' => 'Draft', 'class' => 'draft'],
        };

        return view('parent.home', compact('parent', 'child', 'today', 'oku'));
    }

    // ------------------------------------------------------------------
    // Profile
    // ------------------------------------------------------------------
    public function profile(Request $request)
    {
        return view('parent.profile', ['parent' => $request->user()->load('parentProfile')]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user()->load('parentProfile');
        $profile = $user->parentProfile;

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

            $user->forceFill(['Upassword' => $request->input('newPassword')])->save();

            $request->session()->regenerate();

            return redirect()->route('parent.profile')->with('message', 'Password changed.');
        }

        // Form 1: personal information (Parent table attributes)
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'email' => strtolower(trim((string) $request->input('email'))),
            'address' => trim((string) $request->input('address', '')),
            'occupation' => trim((string) $request->input('occupation', '')),
            'mykad' => trim((string) $request->input('mykad', '')),
        ]);

        $data = $request->validateWithBag('info', [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255',
                Rule::unique('Parent', 'Pemail')->ignore($profile->Pemail, 'Pemail')],
            'address' => ['nullable', 'string', 'max:255'],
            'occupation' => ['nullable', 'string', 'max:100'],
            'mykad' => ['nullable', 'digits:12'],
        ], [
            'name.required' => 'Full name is required.',
            'email.required' => 'Email is required.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'This email address is already used by another account.',
            'mykad.digits' => 'MyKad must be 12 digits.',
        ]);

        DB::table('Parent')
            ->where('UserID', $user->UserID)
            ->update([
                'Pname' => $data['name'],
                'Pemail' => $data['email'],
                'Paddress' => $data['address'] !== '' ? $data['address'] : null,
                'Poccupation' => $data['occupation'] !== '' ? $data['occupation'] : null,
                'PMyKad' => $data['mykad'] !== '' ? $data['mykad'] : null,
            ]);

        return redirect()->route('parent.profile')->with('message', 'Profile updated.');
    }

    // ------------------------------------------------------------------
    // Choose Parent Mode or Child Mode
    // ------------------------------------------------------------------
    public function chooseMode(Request $request)
    {
        return view('parent.mode', ['child' => $this->firstChild($request)]);
    }

    private function firstChild(Request $request): ?Child
    {
        return app(ParentModeService::class)->activeChild($request->user());
    }
}
