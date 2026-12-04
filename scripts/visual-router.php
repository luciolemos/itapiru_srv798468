<?php

declare(strict_types=1);

foreach (['APP_ENV', 'APP_BASE_PATH', 'APP_DB_PATH'] as $key) {
    $value = getenv($key);
    if ($value !== false) {
        $_ENV[$key] = $value;
    }
}

$basePath = trim((string) ($_ENV['APP_BASE_PATH'] ?? '/itapiru'));
$basePath = '/' . trim($basePath, '/');
$projectRoot = dirname(__DIR__);
$publicDirectory = $projectRoot . '/public';
$publicRoot = realpath($publicDirectory);
$requestPath = rawurldecode((string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/'));

if ($requestPath === $basePath) {
    $queryString = (string) ($_SERVER['QUERY_STRING'] ?? '');
    header('Location: ' . $basePath . '/' . ($queryString === '' ? '' : '?' . $queryString), true, 308);
    return;
} elseif (str_starts_with($requestPath, $basePath . '/')) {
    $relativePath = substr($requestPath, strlen($basePath));
} else {
    http_response_code(404);
    echo 'Not Found';
    return;
}

$candidatePath = realpath($publicDirectory . $relativePath);
if (
    $relativePath !== '/'
    && $publicRoot !== false
    && $candidatePath !== false
    && str_starts_with($candidatePath, $publicRoot . DIRECTORY_SEPARATOR)
    && is_file($candidatePath)
) {
    $extension = strtolower(pathinfo($candidatePath, PATHINFO_EXTENSION));
    $mimeType = match ($extension) {
        'css' => 'text/css; charset=UTF-8',
        'js' => 'application/javascript; charset=UTF-8',
        'svg' => 'image/svg+xml',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        default => mime_content_type($candidatePath) ?: 'application/octet-stream',
    };
    header('Content-Type: ' . $mimeType);
    readfile($candidatePath);
    return;
}

$_SERVER['SCRIPT_NAME'] = $basePath . '/index.php';
$_SERVER['PHP_SELF'] = $_SERVER['SCRIPT_NAME'];
$_SERVER['SCRIPT_FILENAME'] = $publicDirectory . '/index.php';
$_ENV['APP_BASE_PATH'] = $basePath;

require $publicDirectory . '/index.php';
