<?php
declare(strict_types=1);

$stats = $pdo->query(
    'SELECT COUNT(*) AS total,
            COALESCE(SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END), 0) AS active,
            COALESCE(SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END), 0) AS disabled,
            COALESCE(SUM(clicks), 0) AS clicks
     FROM redirects
     WHERE deleted_at IS NULL'
)->fetch();

$recentStmt = $pdo->query(
    'SELECT slug, url, is_active, clicks, created_at
     FROM redirects
     WHERE deleted_at IS NULL
     ORDER BY created_at DESC
     LIMIT 5'
);
$recentRedirects = $recentStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard - Redirect Manager</title>
<link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<header>
    <h1>Redirect Manager</h1>
    <nav>
        <a href="/" aria-current="page">Dashboard</a>
        <a href="/redirects">Redirects</a>
        <a href="/redirects/create">Create Redirect</a>
        <a href="/users">Admins</a>
        <a href="/account">Account</a>
        <a href="/logout" class="btn secondary">Sign out</a>
    </nav>
</header>

<main class="container">
    <div class="page-heading">
        <div>
            <p class="eyebrow page-eyebrow">OVERVIEW</p>
            <h2>Welcome back, <?php echo h($_SESSION['user_name'] ?? 'Administrator'); ?></h2>
            <p class="page-subtitle">Here’s how your redirects are performing.</p>
        </div>
        <a href="/redirects/create" class="btn">Create redirect</a>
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
            <span class="stat-label">Total clicks</span>
            <strong class="stat-value"><?php echo (int)$stats['clicks']; ?></strong>
            <span class="stat-hint">Across all redirects</span>
        </article>
        <article class="stat-card">
            <span class="stat-label">Disabled</span>
            <strong class="stat-value"><?php echo (int)$stats['disabled']; ?></strong>
            <span class="stat-hint">Not currently redirecting</span>
        </article>
    </section>

    <section class="panel">
        <div class="panel-heading">
            <div>
                <h3>Recently added</h3>
                <p class="page-subtitle">Your latest redirect links.</p>
            </div>
            <a href="/redirects" class="text-link">View all redirects</a>
        </div>
        <?php if ($recentRedirects): ?>
        <table>
            <thead>
            <tr>
                <th>Slug</th>
                <th>Destination</th>
                <th>Status</th>
                <th>Clicks</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($recentRedirects as $redirect): ?>
                <tr>
                    <td class="slug-cell"><?php echo h($redirect['slug']); ?></td>
                    <td class="url-cell"><?php echo h($redirect['url']); ?></td>
                    <td>
                        <span class="badge <?php echo (int)$redirect['is_active'] === 1 ? 'active' : 'inactive'; ?>">
                            <?php echo (int)$redirect['is_active'] === 1 ? 'Active' : 'Disabled'; ?>
                        </span>
                    </td>
                    <td><?php echo (int)$redirect['clicks']; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="empty">
            <p>No redirects yet. Create your first short link to get started.</p>
            <a href="/redirects/create" class="btn">Create redirect</a>
        </div>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
