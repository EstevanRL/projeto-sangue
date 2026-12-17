<?php
declare(strict_types=1);

/*
 * Detecta automaticamente a pasta pública da aplicação.
 * Assim o site funciona tanto na raiz do domínio quanto em uma subpasta.
 */
$scriptName = (string) (parse_url($_SERVER['SCRIPT_NAME'] ?? '/index.php', PHP_URL_PATH) ?: '/index.php');
$scriptName = str_replace('\\', '/', $scriptName);
$markers = [];
foreach (['/api/', '/auth/'] as $marker) {
    $position = strpos($scriptName, $marker);
    if ($position !== false) {
        $markers[] = $position;
    }
}

if ($markers !== []) {
    $basePath = substr($scriptName, 0, min($markers));
} else {
    $basePath = dirname($scriptName);
}

$basePath = rtrim(str_replace('\\', '/', $basePath), '/');
if ($basePath === '.' || $basePath === '/') {
    $basePath = '';
}

define('APP_BASE_URL', $basePath);

if (!function_exists('app_url')) {
    function app_url(string $path = ''): string
    {
        $path = ltrim($path, '/');
        return APP_BASE_URL . ($path === '' ? '/' : '/' . $path);
    }
}

require_once __DIR__ . '/Core/ClassLoader.php';

\App\Core\ClassLoader::register();
\App\Core\SecurityHeaders::apply();
\App\Core\SessionManager::start();
