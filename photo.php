<?php
require_once __DIR__ . '/helpers.php';
require_login();

$ref = (string)($_GET['ref'] ?? '');
if (!preg_match('/^db:(\d+)$/', $ref, $m)) {
    http_response_code(404);
    exit;
}

$rows = db_all($conn, "SELECT mime, data FROM employee_photos WHERE id = ?", 'i', [(int)$m[1]]);
if (!$rows) {
    http_response_code(404);
    exit;
}

$mime = (string)($rows[0]['mime'] ?? '');
// Serve only a safe header; the upload itself is unrestricted.
if (!preg_match('#^image/[a-z0-9.+-]+$#i', $mime)) { $mime = 'application/octet-stream'; }
header('Content-Type: ' . $mime);
header('Cache-Control: public, max-age=3600');
$data = base64_decode((string)($rows[0]['data'] ?? ''), true);
echo $data === false ? '' : $data;
exit;
