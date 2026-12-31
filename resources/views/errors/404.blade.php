<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Not Found - App manager</title>
<link rel="stylesheet" href="{{ asset('assets/style.css?v=6') }}">
</head>
<body>
<main class="not-found">
<div class="not-found-card">
    <h1>404 - Not Found</h1>
    <p>The requested redirect was not found or is not active.</p>
    @auth
        <p><a href="{{ route('dashboard') }}" class="btn">Manage Redirects</a></p>
    @else
        <p><a href="{{ route('home') }}" class="btn">Back to shortcuts</a></p>
    @endauth
</div>
</main>
</body>
</html>
