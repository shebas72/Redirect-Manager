<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UsersController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $users = User::query()->whereNull('deleted_at')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($builder) use ($search): void {
                    $builder->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->orderByDesc('created_at')
            ->get();
        $editUser = $request->filled('edit')
            ? User::query()->where('id', $request->integer('edit'))->whereNull('deleted_at')->first()
            : null;

        return view('users.index', compact('users', 'search', 'editUser'));
    }

    public function manage(Request $request): RedirectResponse
    {
        $action = $request->input('action');
        $id = $request->integer('id');
        $user = User::query()->where('id', $id)->whereNull('deleted_at')->first();

        if ($action === 'create') {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255'],
                'password' => ['required', 'string', 'min:8'],
            ]);
            $data['email'] = strtolower(trim($data['email']));

            if (User::query()->where('email', $data['email'])->exists()) {
                return back()->withInput($request->except('password'))
                    ->withErrors(['email' => 'An admin with that email already exists.']);
            }

            User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password_hash' => Hash::make($data['password']),
                'must_change_password' => 1,
            ]);

            return back()->with('status', 'Admin created. They must change password on next login.')
                ->with('status_type', 'success');
        }

        if ($user === null) {
            return back()->with('status', 'Admin not found.')->with('status_type', 'error');
        }

        if ($action === 'edit') {
            if ((int) $user->id === (int) $request->user()->id) {
                return back()->with('status', 'You cannot edit your own account from here.')
                    ->with('status_type', 'error');
            }

            $data = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255'],
            ]);
            $email = strtolower(trim($data['email']));

            if (User::query()->where('email', $email)->where('id', '!=', $user->id)->exists()) {
                return back()->withInput()->withErrors(['email' => 'That email is already taken.']);
            }

            $user->forceFill([
                'name' => $data['name'],
                'email' => $email,
                'is_active' => $request->boolean('is_active'),
            ])->save();

            return back()->with('status', 'Admin updated.')->with('status_type', 'success');
        }

        if (in_array($action, ['disable', 'delete'], true)
            && (int) $user->id === (int) $request->user()->id) {
            return back()->with('status', 'You cannot '.($action === 'delete' ? 'delete' : 'disable').' yourself.')
                ->with('status_type', 'error');
        }

        if ($action === 'disable' || $action === 'enable') {
            $user->forceFill(['is_active' => $action === 'enable'])->save();

            return back()->with('status', 'Admin '.($action === 'enable' ? 'enabled' : 'disabled').'.')
                ->with('status_type', 'success');
        }

        if ($action === 'delete') {
            $user->forceFill(['deleted_at' => now()->toDateTimeString()])->save();

            return back()->with('status', 'Admin deleted (soft).')->with('status_type', 'success');
        }

        if ($action === 'reset_password') {
            $data = $request->validate(['password' => ['required', 'string', 'min:8']]);
            $user->forceFill([
                'password_hash' => Hash::make($data['password']),
                'must_change_password' => 1,
                'session_version' => (int) $user->session_version + 1,
            ])->save();

            return back()->with('status', 'Password reset. Admin must change it on next login.')
                ->with('status_type', 'success');
        }

        abort(422, 'Invalid admin action.');
    }
}
