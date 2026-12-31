<?php
// Change own password
declare(strict_types=1);

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_post();
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';

    $user = current_user();
    if ($user === null) {
        header('Location: /login');
        exit;
    }

    if (!password_verify($currentPassword, $user['password_hash'])) {
        $message = 'Current password is incorrect.';
        $messageType = 'error';
    } elseif (strlen($newPassword) < 8) {
        $message = 'New password must be at least 8 characters.';
        $messageType = 'error';
    } else {
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare(
            'UPDATE users SET password_hash = ?, must_change_password = 0, session_version = session_version + 1 WHERE id = ?'
        );
        $stmt->execute([$hash, (int)$user['id']]);

        // End this session too so they must re-login with new password on all devices
        session_regenerate_id(true);
        $_SESSION['session_version'] = (int)$user['session_version'] + 1;

        $message = 'Password changed. All other sessions are now logged out.';
        $messageType = 'success';
    }
}

$user = current_user();
$adminName = trim((string)($user['name'] ?? $_SESSION['user_name'] ?? ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Account - App manager</title>
<link rel="stylesheet" href="/assets/style.css?v=2">
</head>
<body>
<header>
   <h1><a href="/"><img class="header-logo" src="/assets/nesma.png" alt="" width="34" height="34"><span>App manager</span></a></h1>
    <nav>
        <a href="/">Dashboard</a>
        <a href="/users">Admins</a>
        <details class="profile-menu">
            <summary class="profile-trigger" aria-label="Account menu for <?php echo h($adminName); ?>">
                <span class="profile-avatar" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none"><path d="M20 21a8 8 0 0 0-16 0M12 13a5 5 0 1 0 0-10 5 5 0 0 0 0 10Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                </span>
                <span class="profile-name"><?php echo h($adminName); ?></span>
                <svg class="profile-chevron" width="14" height="14" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </summary>
            <div class="profile-dropdown">
                <div class="profile-dropdown-heading">
                    <span class="profile-dropdown-label">Signed in as</span>
                    <strong><?php echo h($adminName); ?></strong>
                </div>
                <a href="/account" class="profile-dropdown-link" aria-current="page">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8" r="3.5" stroke="currentColor" stroke-width="1.7"/><path d="M5 20a7 7 0 0 1 14 0M19 4v4m-2-2h4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                    Profile &amp; security
                </a>
                <a href="/logout" class="profile-dropdown-link profile-signout">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M10 17l5-5-5-5m5 5H3m9-9h5a3 3 0 0 1 3 3v12a3 3 0 0 1-3 3h-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Sign out
                </a>
            </div>
        </details>
    </nav>
</header>

<div class="container">
    <?php if ($message): ?>
        <div class="flash <?php echo $messageType === 'success' ? 'success' : 'error'; ?>">
            <?php echo h($message); ?>
        </div>
    <?php endif; ?>

    <section>
        <h2 style="margin-top: 0;">Change Password</h2>
        <form method="POST" action="/account">
            <?php echo csrf_field(); ?>
            <div class="field-group">
                <label for="current_password">Current Password</label>
                <input type="password" id="current_password" name="current_password" required>
            </div>
            <div class="field-group">
                <label for="new_password">New Password (min 8 chars)</label>
                <input type="password" id="new_password" name="new_password" required>
            </div>
            <div class="actions">
                <button type="submit" class="btn">Change Password</button>
            </div>
        </form>
    </section>
</div>
</body>
</html>