<?php
declare(strict_types=1);

$message = '';
$messageType = '';
$slug = '';
$url = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_post();
    $slug = strtolower(trim($_POST['slug'] ?? ''));
    $url = trim($_POST['url'] ?? '');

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
                    'INSERT INTO redirects (slug, url, created_by, updated_by) VALUES (?, ?, ?, ?)'
                );
                $stmt->execute([$slug, $url, $_SESSION['user_id'], $_SESSION['user_id']]);
                $_SESSION['redirect_flash'] = [
                    'message' => 'Redirect created.',
                    'type' => 'success',
                ];
                header('Location: /');
                exit;
            } catch (PDOException $e) {
                $message = 'That slug is already taken.';
                $messageType = 'error';
            }
        }
    }
}
$adminName = active_admin_name();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Create Redirect - App manager</title>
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
    <div class="page-heading">
        <div>
            <h2>Create a redirect</h2>
            <p class="page-subtitle">Choose a short slug and the destination URL it should open.</p>
        </div>
        <a href="/" class="btn secondary">Dashboard</a>
    </div>

    <?php if ($message): ?>
        <div class="flash <?php echo $messageType === 'success' ? 'success' : 'error'; ?>">
            <?php echo h($message); ?>
        </div>
    <?php endif; ?>

    <section>
        <form method="POST" action="/redirects/create">
            <?php echo csrf_field(); ?>
            <div class="field-group">
                <label for="slug">Slug</label>
                <input type="text" id="slug" name="slug" required maxlength="100"
                       placeholder="e.g. my-page" value="<?php echo h($slug); ?>">
                <div class="note">Use lowercase letters, numbers, hyphens, or underscores.</div>
            </div>
            <div class="field-group">
                <label for="url">Destination URL</label>
                <input type="url" id="url" name="url" required
                       placeholder="https://example.com/page" value="<?php echo h($url); ?>">
            </div>
            <div class="actions">
                <button type="submit" class="btn">Create redirect</button>
                <a href="/" class="btn secondary">Cancel</a>
            </div>
        </form>
    </section>
</main>
</body>
</html>
