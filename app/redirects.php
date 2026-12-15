<?php
// Redirect management: list, create, edit, disable, delete
declare(strict_types=1);

$message = '';
$messageType = '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_post();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $slug = strtolower(trim($_POST['slug'] ?? ''));
        $url = trim($_POST['url'] ?? '');

        // Validate slug
        if (!preg_match('/^[a-z0-9_-]+$/', $slug)) {
            $message = 'Slug must contain only letters, numbers, hyphens and underscores.';
            $messageType = 'error';
        } elseif (in_array($slug, ['login', 'logout', 'redirects', 'users', 'account', 'assets', 'admin', 'api'], true)) {
            $message = 'That slug is reserved.';
            $messageType = 'error';
        } elseif (!preg_match('/^https?:\/\//i', $url)) {
            $message = 'URL must start with http:// or https://.';
            $messageType = 'error';
        } else {
            // Check not pointing to own domain
            $host = parse_url($url, PHP_URL_HOST);
            $ownHost = parse_url('//' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);
            if (is_string($host) && is_string($ownHost) && strcasecmp($host, $ownHost) === 0) {
                $message = 'URL cannot point to your own domain.';
                $messageType = 'error';
            } else {
                try {
                    $stmt = $pdo->prepare(
                        'INSERT INTO redirects (slug, url, created_by, updated_by) VALUES (?, ?, ?, ?)'
                    );
                    $stmt->execute([$slug, $url, $_SESSION['user_id'], $_SESSION['user_id']]);
                    $message = 'Redirect created.';
                    $messageType = 'success';
                } catch (PDOException $e) {
                    $message = 'That slug is already taken.';
                    $messageType = 'error';
                }
            }
        }
    } elseif ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $slug = strtolower(trim($_POST['slug'] ?? ''));
        $url = trim($_POST['url'] ?? '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if (!preg_match('/^[a-z0-9_-]+$/', $slug)) {
            $message = 'Slug must contain only letters, numbers, hyphens and underscores.';
            $messageType = 'error';
        } elseif (in_array($slug, ['login', 'logout', 'redirects', 'users', 'account', 'assets', 'admin', 'api'], true)) {
            $message = 'That slug is reserved.';
            $messageType = 'error';
        } elseif (!preg_match('/^https?:\/\//i', $url)) {
            $message = 'URL must start with http:// or https://.';
            $messageType = 'error';
        } else {
            $host = parse_url($url, PHP_URL_HOST);
            $ownHost = parse_url('//' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);
            if (is_string($host) && is_string($ownHost) && strcasecmp($host, $ownHost) === 0) {
                $message = 'URL cannot point to your own domain.';
                $messageType = 'error';
            } else {
                try {
                    $stmt = $pdo->prepare(
                        'UPDATE redirects SET slug = ?, url = ?, is_active = ?, updated_by = ?, updated_at = ? WHERE id = ? AND deleted_at IS NULL'
                    );
                    $stmt->execute([$slug, $url, $isActive, $_SESSION['user_id'], date('Y-m-d H:i:s'), $id]);
                    if ($stmt->rowCount() === 0) {
                        $message = 'Redirect not found.';
                        $messageType = 'error';
                    } else {
                        $message = 'Redirect updated.';
                        $messageType = 'success';
                    }
                } catch (PDOException $e) {
                    $message = 'That slug is already taken.';
                    $messageType = 'error';
                }
            }
        }
    } elseif ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT is_active FROM redirects WHERE id = ? AND deleted_at IS NULL');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row) {
            $newActive = (int)$row['is_active'] === 1 ? 0 : 1;
            $stmt = $pdo->prepare('UPDATE redirects SET is_active = ?, updated_by = ?, updated_at = ? WHERE id = ?');
            $stmt->execute([$newActive, $_SESSION['user_id'], date('Y-m-d H:i:s'), $id]);
            $message = 'Redirect ' . ($newActive ? 'enabled' : 'disabled') . '.';
            $messageType = 'success';
        } else {
            $message = 'Redirect not found.';
            $messageType = 'error';
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('UPDATE redirects SET deleted_at = ?, updated_by = ? WHERE id = ? AND deleted_at IS NULL');
        $stmt->execute([date('Y-m-d H:i:s'), $_SESSION['user_id'], $id]);
        if ($stmt->rowCount() > 0) {
            $message = 'Redirect deleted (soft).';
            $messageType = 'success';
        } else {
            $message = 'Redirect not found.';
            $messageType = 'error';
        }
    }
}
// List with search and pagination
$search = trim($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;
$offset = ($page - 1) * $perPage;

$where = 'WHERE r.deleted_at IS NULL';
$params = [];

if ($search !== '') {
    $where .= ' AND (slug LIKE ? OR url LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
}

// Count
$countSql = "SELECT COUNT(*) FROM redirects r $where";
$stmt = $pdo->prepare($countSql);
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();

// Fetch
$sql = "SELECT r.*, u.name AS creator_name FROM redirects r
        LEFT JOIN users u ON r.created_by = u.id
        $where
        ORDER BY r.created_at DESC
        LIMIT ? OFFSET ?";
$stmt = $pdo->prepare($sql);
foreach ($params as $i => $p) {
    $stmt->bindValue($i + 1, $p, PDO::PARAM_STR);
}
$stmt->bindValue(count($params) + 1, $perPage, PDO::PARAM_INT);
$stmt->bindValue(count($params) + 2, $offset, PDO::PARAM_INT);
$stmt->execute();
$redirects = $stmt->fetchAll();

$totalPages = max(1, (int)ceil($total / $perPage));

// Get a single redirect for edit modal (if editing)
$editRedirect = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare('SELECT * FROM redirects WHERE id = ? AND deleted_at IS NULL');
    $stmt->execute([$editId]);
    $editRedirect = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Redirects - Redirect Manager</title>
<link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<header>
    <h1>Redirect Manager</h1>
    <nav>
        <a href="/redirects" aria-current="page">Redirects</a>
        <a href="/users">Admins</a>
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

    <section style="margin-bottom: 1.5rem;">
        <h2 style="margin-top: 0;">Create Redirect</h2>
        <form method="POST" action="/redirects">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="create">
            <div class="field-group">
                <label for="slug">Slug</label>
                <input type="text" id="slug" name="slug" required maxlength="100"
                       placeholder="e.g. my-page" value="<?php echo h($_POST['slug'] ?? ''); ?>">
                <div class="note">Letters, numbers, hyphens and underscores. Stored lowercase.</div>
            </div>
            <div class="field-group">
                <label for="url">Destination URL</label>
                <input type="url" id="url" name="url" required
                       placeholder="https://example.com/page" value="<?php echo h($_POST['url'] ?? ''); ?>">
            </div>
            <div class="actions">
                <button type="submit" class="btn">Create</button>
            </div>
        </form>
    </section>
    <section>
        <h2 style="margin-top: 0;">All Redirects</h2>
        <form method="GET" action="/redirects" class="search-form" style="margin-bottom:1rem;">
            <input type="text" name="search" placeholder="Search slug or URL" value="<?php echo h($search); ?>">
            <button type="submit" class="btn">Search</button>
            <?php if ($search !== ''): ?>
                <a href="/redirects" class="btn secondary">Clear</a>
            <?php endif; ?>
        </form>
        <?php if (count($redirects) > 0): ?>
        <table>
            <thead>
            <tr>
                <th>Slug</th>
                <th>Destination</th>
                <th>Short URL</th>
                <th>Status</th>
                <th>Clicks</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($redirects as $r): ?>
                <tr>
                    <td class="slug-cell"><?php echo h($r['slug']); ?></td>
                    <td class="url-cell"><?php echo h($r['url']); ?></td>
                    <td>
                        <span class="full-url"><?php echo h((!empty($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . h($_SERVER['HTTP_HOST'] ?? '') . '/' . h($r['slug'])); ?></span>
                        <button type="button" class="copy-btn" data-url="<?php echo h((!empty($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . h($_SERVER['HTTP_HOST'] ?? '') . '/' . h($r['slug'])); ?>" title="Copy">Copy</button>
                    </td>
                    <td><span class="badge <?php echo (int)$r['is_active'] === 1 ? 'active' : 'inactive'; ?>">
                        <?php echo (int)$r['is_active'] === 1 ? 'Active' : 'Disabled'; ?>
                    </span></td>
                    <td><?php echo (int)$r['clicks']; ?></td>
                    <td><?php echo h($r['created_at']); ?></td>
                    <td class="actions-cell">
                        <form method="POST" action="/redirects" style="display:inline;" onsubmit="return confirm('Toggle this redirect?');">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                            <button type="submit" class="btn secondary" style="padding:0.3rem 0.6rem;">
                                <?php echo (int)$r['is_active'] === 1 ? 'Disable' : 'Enable'; ?>
                            </button>
                        </form>
                        <form method="POST" action="/redirects" style="display:inline; margin-left:0.3rem;" onsubmit="return confirm('Soft-delete this redirect? The slug stays taken.');">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                            <button type="submit" class="btn danger" style="padding:0.3rem 0.6rem;">Delete</button>
                        </form>
                        <a href="/redirects?edit=<?php echo (int)$r['id']; ?>" class="btn secondary" style="padding:0.3rem 0.6rem; font-size:0.85rem;">Edit</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <?php if ($p === $page): ?>
                    <span class="current"><?php echo $p; ?></span>
                <?php else: ?>
                    <a href="/redirects?page=<?php echo $p; ?><?php echo $search !== '' ? '&search=' . urlencode($search) : ''; ?>">
                        <?php echo $p; ?>
                    </a>
                <?php endif; ?>
            <?php endfor; ?>
        </div>
        <?php endif; ?>

        <?php else: ?>
        <div class="empty">No redirects found.</div>
        <?php endif; ?>
    <?php if ($editRedirect): ?>
    <section style="margin-top:2rem;">
        <h2>Edit Redirect</h2>
        <form method="POST" action="/redirects">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" value="<?php echo (int)$editRedirect['id']; ?>">
            <div class="field-group">
                <label for="edit_slug">Slug</label>
                <input type="text" id="edit_slug" name="slug" required maxlength="100"
                       value="<?php echo h($editRedirect['slug']); ?>">
            </div>
            <div class="field-group">
                <label for="edit_url">Destination URL</label>
                <input type="url" id="edit_url" name="url" required
                       value="<?php echo h($editRedirect['url']); ?>">
            </div>
            <div class="field-group">
                <label><input type="checkbox" name="is_active" value="1" <?php echo (int)$editRedirect['is_active'] === 1 ? 'checked' : ''; ?>>
                    Active
                </label>
            </div>
            <div class="actions">
                <button type="submit" class="btn">Save Changes</button>
                <a href="/redirects" class="btn secondary">Cancel</a>
            </div>
        </form>
    </section>
    <?php endif; ?>
</div>

<script>
// Copy button
document.querySelectorAll('.copy-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
        const url = this.getAttribute('data-url');
        navigator.clipboard.writeText(url).then(function() {
            btn.textContent = 'Copied!';
            btn.classList.add('copied');
            setTimeout(function() {
                btn.textContent = 'Copy';
                btn.classList.remove('copied');
            }, 1500);
        });
    });
});
</script>
</body>
</html>
    </section>