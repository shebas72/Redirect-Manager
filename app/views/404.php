<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Not Found - Redirect Manager</title>
<link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<main class="not-found">
<div class="not-found-card">
    <h1>404 - Not Found</h1>
    <p>The requested redirect was not found or is not active.</p>
    <?php if (function_exists('is_signed_in') && is_signed_in()): ?>
        <p><a href="/redirects" class="btn">Manage Redirects</a></p>
    <?php endif; ?>
</div>
</main>
</body>
</html>