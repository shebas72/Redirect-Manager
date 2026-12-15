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
                header('Location: /redirects');
                exit;
            } catch (PDOException $e) {
                $message = 'That slug is already taken.';
                $messageType = 'error';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Create Redirect - Redirect Manager</title>
<link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<header>
    <h1>Redirect Manager</h1>
    <nav>
        <a href="/">Dashboard</a>
        <a href="/redirects">Redirects</a>
        <a href="/redirects/create" aria-current="page">Create Redirect</a>
        <a href="/users">Admins</a>
        <a href="/account">Account</a>
        <a href="/logout" class="btn secondary">Sign out</a>
    </nav>
</header>

<main class="container">
    <div class="page-heading">
        <div>
            <h2>Create a redirect</h2>
            <p class="page-subtitle">Choose a short slug and the destination URL it should open.</p>
        </div>
        <a href="/redirects" class="btn secondary">View all redirects</a>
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
                <a href="/redirects" class="btn secondary">Cancel</a>
            </div>
        </form>
    </section>
</main>
</body>
</html>
