@extends('layouts.app')

@section('title', 'Admins - App manager')

@section('content')
<main class="container">
    @if ($errors->any())
        <div class="flash error">{{ $errors->first() }}</div>
    @endif

    <section>
        <h2 style="margin-top: 0;">Add Admin</h2>
        <form method="POST" action="{{ route('users.manage') }}">
            @csrf
            <input type="hidden" name="action" value="create">
            <div class="field-group">
                <label for="name">Name</label>
                <input type="text" id="name" name="name" required value="{{ old('name') }}">
            </div>
            <div class="field-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required value="{{ old('email') }}">
            </div>
            <div class="field-group">
                <label for="password">Password (min 8 chars)</label>
                <input type="password" id="password" name="password" required autocomplete="new-password">
            </div>
            <div class="actions">
                <button type="submit" class="btn">Create Admin</button>
            </div>
        </form>
    </section>

    <section style="margin-top: 2rem;">
        <h2>All Admins</h2>
        <form method="GET" action="{{ route('users.index') }}" class="search-form" style="margin-bottom:1rem;">
            <input type="text" name="search" placeholder="Search name or email" value="{{ $search }}">
            <button type="submit" class="btn">Search</button>
            @if ($search !== '')
                <a href="{{ route('users.index') }}" class="btn secondary">Clear</a>
            @endif
        </form>

        @if ($users->count() > 0)
        <table>
            <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Status</th>
                <th>Must Change Password</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            @foreach ($users as $user)
                <tr>
                    <td>{{ $user->name }}</td>
                    <td>{{ $user->email }}</td>
                    <td><span class="badge {{ $user->is_active ? 'active' : 'inactive' }}">
                        {{ $user->is_active ? 'Active' : 'Disabled' }}
                    </span></td>
                    <td>{{ $user->must_change_password ? 'Yes' : 'No' }}</td>
                    <td>{{ $user->created_at }}</td>
                    <td class="actions-cell">
                        @if ((int) $user->id !== (int) auth()->id())
                            <form method="POST" action="{{ route('users.manage') }}" style="display:inline;" onsubmit="return confirm('{{ $user->is_active ? 'Disable' : 'Enable' }} this admin?');">
                                @csrf
                                <input type="hidden" name="action" value="{{ $user->is_active ? 'disable' : 'enable' }}">
                                <input type="hidden" name="id" value="{{ $user->id }}">
                                <button type="submit" class="btn secondary" style="padding:0.3rem 0.6rem;">
                                    {{ $user->is_active ? 'Disable' : 'Enable' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('users.manage') }}" style="display:inline; margin-left:0.3rem;" onsubmit="return confirm('Soft-delete this admin?');">
                                @csrf
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="{{ $user->id }}">
                                <button type="submit" class="btn danger" style="padding:0.3rem 0.6rem;">Delete</button>
                            </form>
                        @else
                            <span class="note">You</span>
                        @endif
                        <details style="margin-top:0.4rem;">
                            <summary>Edit / reset password</summary>
                            <form method="POST" action="{{ route('users.manage') }}" style="margin-top:0.5rem;">
                                @csrf
                                <input type="hidden" name="action" value="edit">
                                <input type="hidden" name="id" value="{{ $user->id }}">
                                <div class="field-group">
                                    <label for="name-{{ $user->id }}">Name</label>
                                    <input id="name-{{ $user->id }}" name="name" value="{{ $user->name }}" required>
                                </div>
                                <div class="field-group">
                                    <label for="email-{{ $user->id }}">Email</label>
                                    <input type="email" id="email-{{ $user->id }}" name="email" value="{{ $user->email }}" required>
                                </div>
                                <label><input type="checkbox" name="is_active" value="1" @checked($user->is_active)> Active</label>
                                <button type="submit" class="btn secondary">Save</button>
                            </form>
                            <form method="POST" action="{{ route('users.manage') }}" style="margin-top:0.5rem;">
                                @csrf
                                <input type="hidden" name="action" value="reset_password">
                                <input type="hidden" name="id" value="{{ $user->id }}">
                                <div class="field-group">
                                    <label for="reset-password-{{ $user->id }}">Temporary password</label>
                                    <input type="password" id="reset-password-{{ $user->id }}" name="password" minlength="8" required autocomplete="new-password">
                                </div>
                                <button type="submit" class="btn secondary">Reset password</button>
                            </form>
                        </details>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        @else
        <div class="empty">No admins found.</div>
        @endif
    </section>
</main>
@endsection
