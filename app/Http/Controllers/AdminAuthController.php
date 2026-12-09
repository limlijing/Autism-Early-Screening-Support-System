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
 * NGO administrator sign in (was auth/admin_login.php).
 * Administrators sign in with a username; the account lives in
 * users + administrators and uses the same "web" guard as parents.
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

        $admin = Administrator::with('user')->where('username', $username)->first();

        $signedIn = false;

        if ($admin && $admin->user) {
            $signedIn = Auth::attempt([
                'email' => $admin->user->email,
                'password' => $data['password'],
                'is_active' => true,
            ]);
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
