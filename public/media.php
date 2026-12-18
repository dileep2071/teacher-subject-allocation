<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once APP_PATH . '/Core/Database.php';
require_once APP_PATH . '/Core/helpers.php';
require_once APP_PATH . '/Core/Auth.php';

// Profile photos are private: the signed-in owner or an administrator may view them.
$user = Auth::user();
if (!$user) { http_response_code(401); exit('Authentication required.'); }
$type = (string) ($_GET['type'] ?? '');
$file = basename((string) ($_GET['file'] ?? ''));
if ($type !== 'avatars' || $file === '' || !preg_match('/^user-[0-9]+-[a-f0-9]{16}\.(?:jpg|png|webp)$/', $file)) {
    http_response_code(404);
    exit('File not found.');
}
if (!str_starts_with($file, 'user-' . (int) $user['id'] . '-') && $user['role'] !== 'admin') {
    http_response_code(403);
    exit('Access denied.');
}
$root = realpath(STORAGE_PATH . '/uploads/avatars');
$path = realpath(STORAGE_PATH . '/uploads/avatars/' . $file);
if ($root === false || $path === false || !str_starts_with($path, $root . DIRECTORY_SEPARATOR) || !is_file($path)) {
    http_response_code(404);
    exit('File not found.');
}
$mime = mime_content_type($path) ?: 'application/octet-stream';
if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
    http_response_code(415);
    exit('Unsupported file type.');
}
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: inline; filename="' . $file . '"');
header('Cache-Control: private, max-age=3600');
header('X-Content-Type-Options: nosniff');
readfile($path);
exit;
