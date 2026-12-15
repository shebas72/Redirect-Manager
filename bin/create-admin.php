<?php
// First admin and recovery
declare(strict_types=1);

require_once __DIR__ . '/../app/db.php';

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo 'CLI only.';
    exit;
}

$email = $argv[1] ?? '';
$name = $argv[2] ?? 'Administrator';
$password = $argv[3] ?? '';

if ($email === '' || $password === '') {
    echo "Usage: php bin/create-admin.php <email> <name> <password>\n";
    exit(1);
}

try {
    // Check if admin already exists
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? COLLATE NOCASE');
    $stmt->execute([strtolower($email)]);
    $existing = $stmt->fetch();

    if ($existing) {
        // Restore if deleted
        $stmt = $pdo->prepare('UPDATE users SET is_active = 1, deleted_at = NULL, must_change_password = 1 WHERE email = ? COLLATE NOCASE');
        $stmt->execute([strtolower($email)]);
        echo "Admin restored: $email\n";
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare(
            'INSERT INTO users (name, email, password_hash, must_change_password) VALUES (?, ?, ?, 1)'
        );
        $stmt->execute([$name, strtolower($email), $hash]);
        echo "Admin created: $email\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}