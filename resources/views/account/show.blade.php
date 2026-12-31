@extends('layouts.app')

@section('title', 'Account - App manager')

@section('content')
<main class="container">
    @if (request()->boolean('must'))
        <div class="flash error">Please change your password to secure your account.</div>
    @endif
    @if ($errors->any())
        <div class="flash error">{{ $errors->first() }}</div>
    @endif

    <section>
        <h2 style="margin-top: 0;">Change Password</h2>
        <form method="POST" action="{{ route('account.update') }}">
            @csrf
            <div class="field-group">
                <label for="current_password">Current Password</label>
                <input type="password" id="current_password" name="current_password" required autocomplete="current-password">
            </div>
            <div class="field-group">
                <label for="new_password">New Password (min 8 chars)</label>
                <input type="password" id="new_password" name="new_password" required autocomplete="new-password">
            </div>
            <div class="actions">
                <button type="submit" class="btn">Change Password</button>
            </div>
        </form>
    </section>
</main>
@endsection
