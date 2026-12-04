<?php

// Enrutador para el servidor integrado de PHP durante desarrollo local.
// IIS utiliza public/web.config en producción; `php -S` necesita esta traducción explícita.
$requestPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/';
$documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? __DIR__;
$requestedFile = rtrim($documentRoot, '/') . $requestPath;

if ($requestPath !== '/backend/public/' && is_file($requestedFile)) {
    return false;
}

$basePath = '/backend/public/';
$route = str_starts_with($requestPath, $basePath)
    ? substr($requestPath, strlen($basePath))
    : ltrim($requestPath, '/');

$_GET['url'] = trim($route, '/');
require __DIR__ . '/index.php';
