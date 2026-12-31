<?php
declare(strict_types=1);

$flash = $_SESSION['redirect_flash'] ?? null;
unset($_SESSION['redirect_flash']);
$message = is_array($flash) ? ($flash['message'] ?? '') : '';
$messageType = is_array($flash) ? ($flash['type'] ?? '') : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_post();
    $action = $_POST['action'] ?? '';

    if ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $slug = strtolower(trim($_POST['slug'] ?? ''));
        $url = trim($_POST['url'] ?? '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if (!preg_match('/^[a-z0-9_-]+$/', $slug)) {
            $message = 'Slug must contain only letters, numbers, hyphens and underscores.';
            $messageType = 'error';
        } elseif (in_array($slug, ['login', 'logout', 'dashboard', 'redirects', 'users', 'account', 'assets', 'admin', 'api'], true)) {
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

$countSql = "SELECT COUNT(*) FROM redirects r $where";
$stmt = $pdo->prepare($countSql);
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();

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

$editRedirect = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare('SELECT * FROM redirects WHERE id = ? AND deleted_at IS NULL');
    $stmt->execute([$editId]);
    $editRedirect = $stmt->fetch();
}

$stats = $pdo->query(
    'SELECT COUNT(*) AS total,
            COALESCE(SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END), 0) AS active,
            COALESCE(SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END), 0) AS disabled
     FROM redirects
     WHERE deleted_at IS NULL'
)->fetch();
$adminName = active_admin_name();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard - App manager</title>
<link rel="stylesheet" href="/assets/style.css?v=3">
</head>
<body>
<header>
    <h1><a href="/"><img class="header-logo" src="/assets/nesma.png" alt="" width="34" height="34"><span>App manager</span></a></h1>
    <nav>
        <a href="/" aria-current="page">Dashboard</a>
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

<main class="container">
    <?php if ($message): ?>
        <div class="flash <?php echo $messageType === 'success' ? 'success' : 'error'; ?>">
            <?php echo h($message); ?>
        </div>
    <?php endif; ?>

    <div class="page-heading">
        <div>
            <h2>Welcome back, <?php echo h($_SESSION['user_name'] ?? 'Administrator'); ?></h2>
            <p class="page-subtitle">Here’s how your redirects are performing.</p>
        </div>
    </div>

    <section class="stats-grid" aria-label="Redirect statistics">
        <article class="stat-card">
            <span class="stat-label">Total redirects</span>
            <strong class="stat-value"><?php echo (int)$stats['total']; ?></strong>
            <span class="stat-hint">All current links</span>
        </article>
        <article class="stat-card">
            <span class="stat-label">Active</span>
            <strong class="stat-value"><?php echo (int)$stats['active']; ?></strong>
            <span class="stat-hint">Available to visitors</span>
        </article>
        <article class="stat-card">
            <span class="stat-label">Disabled</span>
            <strong class="stat-value"><?php echo (int)$stats['disabled']; ?></strong>
            <span class="stat-hint">Not currently redirecting</span>
        </article>
    </section>

    <section>
        <div class="page-heading">
            <div>
                <h2>All redirects</h2>
                <p class="page-subtitle">Manage, search, and monitor your short links.</p>
            </div>
            <a href="/redirects/create" class="btn">Create redirect</a>
        </div>
        <form method="GET" action="/" class="search-form" style="margin-bottom:1rem;">
            <input type="text" name="search" placeholder="Search slug or URL" value="<?php echo h($search); ?>">
            <button type="submit" class="btn">Search</button>
            <?php if ($search !== ''): ?>
                <a href="/" class="btn secondary">Clear</a>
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
                        <form method="POST" action="/" style="display:inline;" onsubmit="return confirm('Toggle this redirect?');">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                            <button type="submit" class="btn secondary" style="padding:0.3rem 0.6rem;">
                                <?php echo (int)$r['is_active'] === 1 ? 'Disable' : 'Enable'; ?>
                            </button>
                        </form>
                        <form method="POST" action="/" style="display:inline; margin-left:0.3rem;" onsubmit="return confirm('Soft-delete this redirect? The slug stays taken.');">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                            <button type="submit" class="btn danger" style="padding:0.3rem 0.6rem;">Delete</button>
                        </form>
                        <a href="/?edit=<?php echo (int)$r['id']; ?>" class="btn secondary" style="padding:0.3rem 0.6rem; font-size:0.85rem;">Edit</a>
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
                    <a href="/?page=<?php echo $p; ?><?php echo $search !== '' ? '&search=' . urlencode($search) : ''; ?>">
                        <?php echo $p; ?>
                    </a>
                <?php endif; ?>
            <?php endfor; ?>
        </div>
        <?php endif; ?>

        <?php else: ?>
        <div class="empty">No redirects found.</div>
        <?php endif; ?>
    </section>
    <?php if ($editRedirect): ?>
    <section style="margin-top:2rem;">
        <h2>Edit Redirect</h2>
        <form method="POST" action="/">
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
                <a href="/" class="btn secondary">Cancel</a>
            </div>
        </form>
    </section>
    <?php endif; ?>
</main>

<script>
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
