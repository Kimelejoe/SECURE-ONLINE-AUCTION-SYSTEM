<?php
require_once __DIR__ . '/clickpesa_config.php';

$item_id = isset($_GET['item_id']) ? intval($_GET['item_id']) : null;
$transaction_id = isset($_GET['transaction_id']) ? intval($_GET['transaction_id']) : null;

if (!$item_id && !$transaction_id) {
    clickpesa_config_response([
        'success' => false,
        'error' => 'missing_item_id_or_transaction_id',
    ], 400);
}

$url = 'payments/payment.php';
$params = [];
if ($transaction_id) {
    $params['transaction_id'] = $transaction_id;
} else {
    $params['item_id'] = $item_id;
}
$url .= '?' . http_build_query($params);

clickpesa_config_response([
    'success' => true,
    'checkout_url' => $url,
    'redirect' => $url,
]);
