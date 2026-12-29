<?php
// Session, login, CSRF
declare(strict_types=1);

require_once __DIR__ . '/db.php';

session_name('redirector_session');

// Session cookie settings: HttpOnly, Secure, SameSite=Lax
$secure = !empty($_SERVER['HTTPS']) || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_secure', $secure ? '1' : '0');
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.use_only_cookies', '1');
ini_set('session.gc_maxlifetime', '1440');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function verify_csrf(string $token): bool
{
    $expected = $_SESSION['csrf_token'] ?? '';
    if (empty($expected) || !hash_equals($expected, $token)) {
        return false;
    }
    return true;
}

function is_signed_in(): bool
{
    return !empty($_SESSION['user_id']);
}

function require_sign_in(): void
{
    if (!is_signed_in()) {
        http_response_code(403);
        header('Location: /login');
        exit;
    }
}

function current_user(): ?array
{
    if (!is_signed_in()) {
        return null;
    }
    global $pdo;
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? AND deleted_at IS NULL');
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

function active_admin_name(): string
{
    $user = current_user();
    if ($user !== null && trim((string)($user['name'] ?? '')) !== '') {
        return trim((string)$user['name']);
    }
    return trim((string)($_SESSION['user_name'] ?? ''));
}

function is_admin_active(int $userId): bool
{
    global $pdo;
    $stmt = $pdo->prepare('SELECT is_active FROM users WHERE id = ? AND deleted_at IS NULL');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    return $row !== false && (int)$row['is_active'] === 1;
}

function check_admin_still_active(): void
{
    if (!is_signed_in()) {
        return;
    }
    if (!is_admin_active((int)$_SESSION['user_id'])) {
        session_destroy();
        setcookie(session_name(), '', time() - 3600, '/');
        header('Location: /login?disabled=1');
        exit;
    }
}

function attempt_login(string $email, string $password, string $ip): array
{
    global $pdo;

    $now = (int)(microtime(true) * 1000);

    // Check lockout: 5 failures in last 15 minutes blocks for 15 minutes
    $windowStart = $now - (15 * 60 * 1000);
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) AS cnt FROM login_attempts WHERE email = ? AND ip = ? AND attempted_at > ?'
    );
    $stmt->execute([strtolower($email), $ip, $windowStart]);
    $failures = (int)$stmt->fetchColumn();

    if ($failures >= 5) {
        return ['ok' => false, 'message' => 'Too many failed attempts. Try again later.'];
    }

    // Find user
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? COLLATE NOCASE AND deleted_at IS NULL');
    $stmt->execute([strtolower($email)]);
    $user = $stmt->fetch();

    if ($user === false || !password_verify($password, $user['password_hash'])) {
        // Record failure
        $stmt = $pdo->prepare('INSERT INTO login_attempts (email, ip, attempted_at) VALUES (?, ?, ?)');
        $stmt->execute([strtolower($email), $ip, $now]);
        return ['ok' => false, 'message' => 'Invalid email or password.'];
    }

    if ((int)$user['is_active'] !== 1) {
        return ['ok' => false, 'message' => 'This account is disabled.'];
    }

    // Clear old attempts on success
    $stmt = $pdo->prepare('DELETE FROM login_attempts WHERE email = ? AND ip = ?');
    $stmt->execute([strtolower($email), $ip]);

    // Regenerate session ID at login
    session_regenerate_id(true);

    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['session_version'] = (int)$user['session_version'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_name'] = $user['name'];

    // Update last login
    $stmt = $pdo->prepare('UPDATE users SET last_login_at = ? WHERE id = ?');
    $stmt->execute([date('Y-m-d H:i:s'), (int)$user['id']]);

    $mustChange = (int)$user['must_change_password'] === 1;
    return ['ok' => true, 'must_change_password' => $mustChange];
}

function logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $params['path'], $params['domain'], $params['secure'], true);
    }
    session_destroy();
}

function h(string $value = ''): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function require_csrf_post(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf($token)) {
        http_response_code(400);
        echo 'CSRF token invalid.';
        exit;
    }
}