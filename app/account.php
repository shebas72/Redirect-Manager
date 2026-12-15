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
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Account - Redirect Manager</title>
<link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<header>
    <h1>Redirect Manager</h1>
    <nav>
        <a href="/">Dashboard</a>
        <a href="/redirects">Redirects</a>
        <a href="/redirects/create">Create Redirect</a>
        <a href="/users">Admins</a>
        <a href="/account" aria-current="page">Account</a>
        <a href="/logout" class="btn secondary" style="padding:0.4rem 0.8rem;">Sign out</a>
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