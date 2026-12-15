<?php
// Front controller
declare(strict_types=1);

require_once __DIR__ . '/../app/db.php';

$requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$requestUri = rawurldecode($requestUri);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Reserved slugs that must never be redirect targets
$reservedSlugs = ['login', 'logout', 'dashboard', 'redirects', 'redirects/create', 'users', 'account', 'assets', 'admin', 'api'];

// Visitor slug route: handled BEFORE session, so visitors get no cookie
if ($method === 'GET' && preg_match('#^/(.+)$#', $requestUri, $m)) {
    $slug = strtolower($m[1]);
    if (!in_array($slug, $reservedSlugs, true)) {
        $stmt = $pdo->prepare(
            'SELECT id, url, is_active, deleted_at FROM redirects WHERE slug = ? COLLATE NOCASE LIMIT 1'
        );
        $stmt->execute([$slug]);
        $row = $stmt->fetch();

        if ($row !== false && (int)$row['is_active'] === 1 && $row['deleted_at'] === null) {
            // Increment click count (non-fatal if it fails)
            try {
                $pdo->prepare('UPDATE redirects SET clicks = clicks + 1, last_clicked_at = ? WHERE id = ?')
                    ->execute([date('Y-m-d H:i:s'), (int)$row['id']]);
            } catch (Throwable $e) {
                // ignore click tracking failures
            }

            http_response_code(302);
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Location: ' . $row['url']);
            exit;
        }

        // Disabled, deleted, or unknown slug -> 404
        http_response_code(404);
        include __DIR__ . '/../app/views/404.php';
        exit;
    }
}

// From here on, admin routes require a session
require_once __DIR__ . '/../app/auth.php';

check_admin_still_active();

// Route table for admin area
if ($requestUri === '/' || $requestUri === '/index.php') {
    if (is_signed_in()) {
        require __DIR__ . '/../app/dashboard.php';
    } else {
        require __DIR__ . '/../app/views/login.php';
    }
    exit;
}

if ($requestUri === '/login') {
    if ($method === 'POST') {
        require_csrf_post();
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $result = attempt_login($email, $password, $ip);
        if ($result['ok']) {
            if (!empty($result['must_change_password'])) {
                header('Location: /account?must=1');
            } else {
                header('Location: /');
            }
            exit;
        }
        $_SESSION['login_error'] = $result['message'];
        header('Location: /login');
        exit;
    }
    if (is_signed_in()) {
        header('Location: /');
        exit;
    }
    require __DIR__ . '/../app/views/login.php';
    exit;
}

if ($requestUri === '/logout') {
    logout();
    header('Location: /login');
    exit;
}

// Protected admin routes
require_sign_in();

switch ($requestUri) {
    case '/dashboard':
        require __DIR__ . '/../app/dashboard.php';
        break;
    case '/redirects':
        require __DIR__ . '/../app/redirects.php';
        break;
    case '/redirects/create':
        require __DIR__ . '/../app/create-redirect.php';
        break;
    case '/users':
        require __DIR__ . '/../app/users.php';
        break;
    case '/account':
        require __DIR__ . '/../app/account.php';
        break;
    default:
        http_response_code(404);
        include __DIR__ . '/../app/views/404.php';
        break;
}