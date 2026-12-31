<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sign In - App manager</title>
<link rel="stylesheet" href="{{ asset('assets/style.css?v=6') }}">
</head>
<body class="login-body">
<main class="login-shell">
    <a class="login-brand" href="{{ route('home') }}">
        <img class="header-logo" src="{{ asset('assets/nesma.png') }}" alt="" width="75">
       
    </a>
     
    <section class="login-page">
    <p class="eyebrow">ADMINISTRATOR ACCESS</p>
    <h2>Welcome back</h2>
    <p class="login-copy">Sign in to manage your Applications.</p>
    @if (session('disabled'))
        <div class="flash error">This account is disabled.</div>
    @endif
    @if ($errors->any())
        <div class="flash error">{{ $errors->first() }}</div>
    @endif
    <form method="POST" action="{{ route('login.submit') }}">
        @csrf
        <div class="field-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required value="{{ old('email') }}" autocomplete="username">
        </div>
        <div class="field-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">
        </div>
        <div class="actions">
            <button type="submit" class="btn">Sign in</button>
        </div>
    </form>
    </section>
    <p class="login-footer">Secure redirect workspace</p>
</main>
</body>
</html>
