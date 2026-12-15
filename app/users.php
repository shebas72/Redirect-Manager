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
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admins - Redirect Manager</title>
<link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<header>
    <h1>Redirect Manager</h1>
    <nav>
        <a href="/">Dashboard</a>
        <a href="/redirects">Redirects</a>
        <a href="/redirects/create">Create Redirect</a>
        <a href="/users" aria-current="page">Admins</a>
        <a href="/account">Account</a>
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