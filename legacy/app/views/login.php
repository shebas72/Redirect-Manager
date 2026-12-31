<?php
// Login view
$error = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sign In - App manager</title>
<link rel="stylesheet" href="/assets/style.css">
</head>
<body class="login-body">
<main class="login-shell">
    <div class="login-brand"><img class="header-logo" src="/assets/nesma.png" alt="" width="34" height="34"><span>App manager</span></div>
    <section class="login-page">
    <p class="eyebrow">ADMINISTRATOR ACCESS</p>
    <h2>Welcome back</h2>
    <p class="login-copy">Sign in to manage your redirects.</p>
    <?php if ($error): ?>
        <div class="flash error"><?php echo h($error); ?></div>
    <?php endif; ?>
    <form method="POST" action="/login">
        <?php echo csrf_field(); ?>
        <div class="field-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required value="<?php echo h($_POST['email'] ?? ''); ?>">
        </div>
        <div class="field-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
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