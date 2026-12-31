<?php
// User management: add, edit, disable, delete, restore admins
declare(strict_types=1);

$message = '';
$messageType = '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_post();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        if ($name === '' || $email === '' || $password === '') {
            $message = 'Name, email and password are required.';
            $messageType = 'error';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = 'Invalid email address.';
            $messageType = 'error';
        } elseif (strlen($password) < 8) {
            $message = 'Password must be at least 8 characters.';
            $messageType = 'error';
        } else {
            try {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare(
                    'INSERT INTO users (name, email, password_hash, must_change_password) VALUES (?, ?, ?, 1)'
                );
                $stmt->execute([$name, $email, $hash]);
                $message = 'Admin created. They must change password on next login.';
                $messageType = 'success';
            } catch (PDOException $e) {
                $message = 'An admin with that email already exists.';
                $messageType = 'error';
            }
        }
    } elseif ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($id === (int)$_SESSION['user_id']) {
            $message = 'You cannot edit your own account from here.';
            $messageType = 'error';
        } elseif ($name === '' || $email === '') {
            $message = 'Name and email are required.';
            $messageType = 'error';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = 'Invalid email address.';
            $messageType = 'error';
        } else {
            try {
                $stmt = $pdo->prepare(
                    'UPDATE users SET name = ?, email = ?, is_active = ? WHERE id = ? AND deleted_at IS NULL'
                );
                $stmt->execute([$name, $email, $isActive, $id]);
                if ($stmt->rowCount() === 0) {
                    $message = 'Admin not found.';
                    $messageType = 'error';
                } else {
                    $message = 'Admin updated.';
                    $messageType = 'success';
                }
            } catch (PDOException $e) {
                $message = 'That email is already taken.';
                $messageType = 'error';
            }
        }
    } elseif ($action === 'disable') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)$_SESSION['user_id']) {
            $message = 'You cannot disable yourself.';
            $messageType = 'error';
        } else {
            $stmt = $pdo->prepare('UPDATE users SET is_active = 0 WHERE id = ? AND deleted_at IS NULL');
            $stmt->execute([$id]);
            if ($stmt->rowCount() > 0) {
                $message = 'Admin disabled.';
                $messageType = 'success';
            } else {
                $message = 'Admin not found.';
                $messageType = 'error';
            }
        }
    } elseif ($action === 'enable') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('UPDATE users SET is_active = 1 WHERE id = ? AND deleted_at IS NULL');
        $stmt->execute([$id]);
        if ($stmt->rowCount() > 0) {
            $message = 'Admin enabled.';
            $messageType = 'success';
        } else {
            $message = 'Admin not found.';
            $messageType = 'error';
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)$_SESSION['user_id']) {
            $message = 'You cannot delete yourself.';
            $messageType = 'error';
        } else {
            $stmt = $pdo->prepare('UPDATE users SET deleted_at = ? WHERE id = ? AND deleted_at IS NULL');
            $stmt->execute([date('Y-m-d H:i:s'), $id]);
            if ($stmt->rowCount() > 0) {
                $message = 'Admin deleted (soft).';
                $messageType = 'success';
            } else {
                $message = 'Admin not found.';
                $messageType = 'error';
            }
        }
    } elseif ($action === 'reset_password') {
        $id = (int)($_POST['id'] ?? 0);
        $password = $_POST['password'] ?? '';
        if (strlen($password) < 8) {
            $message = 'Password must be at least 8 characters.';
            $messageType = 'error';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                'UPDATE users SET password_hash = ?, must_change_password = 1, session_version = session_version + 1 WHERE id = ? AND deleted_at IS NULL'
            );
            $stmt->execute([$hash, $id]);
            if ($stmt->rowCount() > 0) {
                $message = 'Password reset. Admin must change it on next login.';
                $messageType = 'success';
            } else {
                $message = 'Admin not found.';
                $messageType = 'error';
            }
        }
    }
}
// List users with search
$search = trim($_GET['search'] ?? '');
$where = 'WHERE deleted_at IS NULL';
$params = [];

if ($search !== '') {
    $where .= ' AND (name LIKE ? OR email LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
}

$stmt = $pdo->prepare("SELECT * FROM users $where ORDER BY created_at DESC");
foreach ($params as $i => $p) {
    $stmt->bindValue($i + 1, $p, PDO::PARAM_STR);
}
$stmt->execute();
$users = $stmt->fetchAll();
$adminName = active_admin_name();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admins - App manager</title>
<link rel="stylesheet" href="/assets/style.css?v=2">
</head>
<body>
<header>
    <h1><a href="/"><img class="header-logo" src="/assets/nesma.png" alt="" width="34" height="34"><span>App manager</span></a></h1>
    <nav>
        <a href="/">Dashboard</a>
        <a href="/users" aria-current="page">Admins</a>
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
                <a href="/account" class="profile-dropdown-link">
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
        <h2 style="margin-top: 0;">Add Admin</h2>
        <form method="POST" action="/users">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="create">
            <div class="field-group">
                <label for="name">Name</label>
                <input type="text" id="name" name="name" required value="<?php echo h($_POST['name'] ?? ''); ?>">
            </div>
            <div class="field-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required value="<?php echo h($_POST['email'] ?? ''); ?>">
            </div>
            <div class="field-group">
                <label for="password">Password (min 8 chars)</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="actions">
                <button type="submit" class="btn">Create Admin</button>
            </div>
        </form>
    </section>

    <section style="margin-top: 2rem;">
        <h2>All Admins</h2>
        <form method="GET" action="/users" class="search-form" style="margin-bottom:1rem;">
            <input type="text" name="search" placeholder="Search name or email" value="<?php echo h($search); ?>">
            <button type="submit" class="btn">Search</button>
            <?php if ($search !== ''): ?>
                <a href="/users" class="btn secondary">Clear</a>
            <?php endif; ?>
        </form>

        <?php if (count($users) > 0): ?>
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
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?php echo h($u['name']); ?></td>
                    <td><?php echo h($u['email']); ?></td>
                    <td><span class="badge <?php echo (int)$u['is_active'] === 1 ? 'active' : 'inactive'; ?>">
                        <?php echo (int)$u['is_active'] === 1 ? 'Active' : 'Disabled'; ?>
                    </span></td>
                    <td><?php echo (int)$u['must_change_password'] === 1 ? 'Yes' : 'No'; ?></td>
                    <td><?php echo h($u['created_at']); ?></td>
                    <td class="actions-cell">
                        <?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?>
                            <form method="POST" action="/users" style="display:inline;" onsubmit="return confirm('<?php echo (int)$u['is_active'] === 1 ? 'Disable this admin?' : 'Enable this admin?'; ?>');">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="<?php echo (int)$u['is_active'] === 1 ? 'disable' : 'enable'; ?>">
                                <input type="hidden" name="id" value="<?php echo (int)$u['id']; ?>">
                                <button type="submit" class="btn secondary" style="padding:0.3rem 0.6rem;">
                                    <?php echo (int)$u['is_active'] === 1 ? 'Disable' : 'Enable'; ?>
                                </button>
                            </form>
                            <form method="POST" action="/users" style="display:inline; margin-left:0.3rem;" onsubmit="return confirm('Soft-delete this admin?');">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo (int)$u['id']; ?>">
                                <button type="submit" class="btn danger" style="padding:0.3rem 0.6rem;">Delete</button>
                            </form>
                        <?php else: ?>
                            <span class="note">You</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="empty">No admins found.</div>
        <?php endif; ?>
    </section>
</div>
</body>
</html>