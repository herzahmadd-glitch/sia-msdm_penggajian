<?php
$root = dirname(__DIR__);
$uri  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$file = ltrim($uri, '/');

if ($file === '' || $file === '/') {
    $file = 'index.php';
}

$realRoot = realpath($root);
$target   = realpath($root . '/' . $file);

if (
    $target &&
    $realRoot &&
    str_starts_with($target, $realRoot) &&
    is_file($target) &&
    pathinfo($target, PATHINFO_EXTENSION) === 'php'
) {
    chdir($realRoot);
    require $target;
} else {
    http_response_code(404);
    echo '404 Not Found';
}