<?php
// The redirects manager now lives on the dashboard.
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    require __DIR__ . '/dashboard.php';
    exit;
}

$target = '/';
$query = $_SERVER['QUERY_STRING'] ?? '';
if ($query !== '') {
    $target .= '?' . $query;
}
header('Location: ' . $target);
exit;
