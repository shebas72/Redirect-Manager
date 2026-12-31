<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>@yield('title', 'App manager')</title>
<link rel="stylesheet" href="{{ asset('assets/style.css?v=8') }}">
</head>
<body>
<header>
    <h1>
        <a href="{{ route('home') }}">
            <img class="header-logo" src="{{ asset('assets/nesma.png') }}" alt="" width="34" height="34">
            <span>App manager</span>
        </a>
    </h1>
    <nav>
        @auth
            <a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard', 'home', 'redirects.*')) aria-current="page" @endif>Dashboard</a>
            <a href="{{ route('users.index') }}" @if(request()->routeIs('users.*')) aria-current="page" @endif>Admins</a>
            <details class="profile-menu">
                <summary class="profile-trigger" aria-label="Account menu for {{ auth()->user()->name }}">
                    <span class="profile-avatar" aria-hidden="true">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none"><path d="M20 21a8 8 0 0 0-16 0M12 13a5 5 0 1 0 0-10 5 5 0 0 0 0 10Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    </span>
                    <span class="profile-name">{{ auth()->user()->name }}</span>
                    <svg class="profile-chevron" width="14" height="14" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </summary>
                <div class="profile-dropdown">
                    <div class="profile-dropdown-heading">
                        <span class="profile-dropdown-label">Signed in as</span>
                        <strong>{{ auth()->user()->name }}</strong>
                    </div>
                    <a href="{{ route('account.show') }}" class="profile-dropdown-link" @if(request()->routeIs('account.*')) aria-current="page" @endif>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8" r="3.5" stroke="currentColor" stroke-width="1.7"/><path d="M5 20a7 7 0 0 1 14 0M19 4v4m-2-2h4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                        Profile &amp; security
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="profile-dropdown-link profile-signout">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M10 17l5-5-5-5m5 5H3m9-9h5a3 3 0 0 1 3 3v12a3 3 0 0 1-3 3h-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            Sign out
                        </button>
                    </form>
                </div>
            </details>
        @else
            <a href="{{ route('login') }}" class="btn secondary">Admin sign in</a>
        @endauth
    </nav>
</header>

@if (session('status'))
    <div class="container">
        <div class="flash {{ session('status_type') === 'success' ? 'success' : 'error' }}">{{ session('status') }}</div>
    </div>
@endif

@yield('content')
</body>
</html>
