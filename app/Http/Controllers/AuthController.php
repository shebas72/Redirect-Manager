<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);
        $email = strtolower(trim($validated['email']));
        $password = $validated['password'];
        $ip = $request->ip() ?? '0.0.0.0';
        $now = (int) (microtime(true) * 1000);
        $windowStart = $now - (15 * 60 * 1000);

        $failures = DB::table('login_attempts')
            ->where('email', $email)
            ->where('ip', $ip)
            ->where('attempted_at', '>', $windowStart)
            ->count();

        if ($failures >= 5) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Too many failed attempts. Try again later.']);
        }

        $user = User::query()->where('email', $email)->whereNull('deleted_at')->first();

        if ($user === null || ! Hash::check($password, $user->password_hash)) {
            DB::table('login_attempts')->insert([
                'email' => $email,
                'ip' => $ip,
                'attempted_at' => $now,
            ]);

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Invalid email or password.']);
        }

        if (! $user->is_active) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'This account is disabled.']);
        }

        DB::table('login_attempts')->where('email', $email)->where('ip', $ip)->delete();
        $user->forceFill(['last_login_at' => now()->toDateTimeString()])->save();
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('session_version', (int) $user->session_version);

        if ($user->must_change_password) {
            return redirect()->route('account.show', ['must' => 1]);
        }

        return redirect()->route('dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
