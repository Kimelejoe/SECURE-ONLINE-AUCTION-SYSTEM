<?php
require_once __DIR__ . '/api/config.php';
require_once __DIR__ . '/api/clickpesa.php';

function clickpesa_config_response($payload, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}

function clickpesa_callback_url() {
    $callback = getenv('CLICKPESA_CALLBACK_URL');
    if (!empty($callback)) {
        return $callback;
    }

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? ($_SERVER['SERVER_NAME'] ?? 'localhost');
    $path = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
    return sprintf('%s://%s%s/callback.php', $scheme, $host, $path === '/' ? '' : $path);
}
