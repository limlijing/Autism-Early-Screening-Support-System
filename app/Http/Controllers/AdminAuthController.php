<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ThrottlesLogins;
use App\Models\Administrator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * NGO administrator sign in using User + NGO_Administrator(Ausername, UserID).
 */
class AdminAuthController extends Controller
{
    use ThrottlesLogins;

    public function showLogin()
    {
        return view('auth.admin-login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username is required.',
            'password.required' => 'Password is required.',
        ]);

        $username = trim($data['username']);

        $this->ensureNotRateLimited($request, $username, 'username');

        $admin = Administrator::with('user')->where('Ausername', $username)->first();

        $signedIn = false;

        if ($admin && $admin->user && Hash::check($data['password'], $admin->user->Upassword)) {
            Auth::login($admin->user);
            $signedIn = true;
        } else {
            // Spend the same time as a real check so usernames cannot be guessed by timing.
            Hash::make($data['password']);
        }

        if (!$signedIn) {
            $this->hitLoginThrottle($request, $username);

            throw ValidationException::withMessages([
                'username' => 'Invalid username or password.',
            ]);
        }

        $this->clearLoginThrottle($request, $username);
        $request->session()->regenerate();

        return redirect()->route('admin.dashboard');
    }
}
