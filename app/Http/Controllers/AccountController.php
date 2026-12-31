<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function show(): View
    {
        return view('account.show');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:8'],
        ]);
        $user = $request->user();

        if (! Hash::check($data['current_password'], $user->password_hash)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $newVersion = (int) $user->session_version + 1;
        $user->forceFill([
            'password_hash' => Hash::make($data['new_password']),
            'must_change_password' => 0,
            'session_version' => $newVersion,
        ])->save();
        $request->session()->put('session_version', $newVersion);

        return back()->with('status', 'Password changed. All other sessions are now logged out.')
            ->with('status_type', 'success');
    }
}
