<?php
// Vercel Single-Entry Router para sa Payroll System
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = trim($uri, '/');

// Default page kapag binuksan ang main domain
if ($uri === '' || $uri === 'index' || $uri === 'index.php') {
    chdir(__DIR__ . '/..');
    require __DIR__ . '/../index.php';
    exit;
}

$file = __DIR__ . '/../' . $uri;

if (file_exists($file) && is_file($file)) {
    chdir(dirname($file));
    require $file;
    exit;
}

if (file_exists($file . '.php')) {
    chdir(dirname($file));
    require $file . '.php';
    exit;
}

http_response_code(404);
echo "404 - Page Not Found: " . htmlspecialchars($uri);