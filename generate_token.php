<?php
require_once __DIR__ . '/clickpesa_config.php';

$result = clickpesa_generate_token();
if (!empty($result['success']) && $result['success'] === true) {
    clickpesa_config_response([
        'success' => true,
        'token' => $result['token'],
        'cached' => !empty($result['cached']),
    ]);
}

$payload = [
    'success' => false,
    'error' => $result['error'] ?? 'Unable to generate ClickPesa token',
];
if (!empty($result['http_code'])) {
    $payload['http_code'] = intval($result['http_code']);
}
if (!empty($result['raw'])) {
    $payload['raw'] = $result['raw'];
}
clickpesa_config_response($payload, 500);
