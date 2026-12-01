# 📊 Enhanced Audit System Guide

Hapa ndio jinsi ya kutumia system mpya ya detailed audit logging kwenye application yako.

## Kazi Tatu za Audit

### 1. `audit_log()` - Basic Action Logging
Kwa logging rahisi ya action zenye maelezo mfupi.

```php
audit_log($conn, $userId, 'Item listed for auction', [
    'item_id' => 123,
    'title' => 'Samsung Phone',
    'price' => 50000
]);
```

### 2. `audit_process_start()` - Start Tracking Process
Kwa kuanza kufuatilia process yote (mfano: checkout process)

```php
$processId = audit_process_start($conn, $userId, 'PAYMENT_CHECKOUT', $transactionId, [
    'amount' => 50000,
    'currency' => 'TZS',
    'method' => 'azampay'
]);
```

**Output:**
- IP address ya user
- User agent / browser info
- Process type
- Related item/transaction ID
- Metadata ya process

### 3. `audit_process_event()` - Track Event Steps
Kwa kurekodi kila step inayotendeka kwenye process

```php
// Wakati unaomba token
audit_process_event($conn, $userId, 'TOKEN_GENERATION', 'success', [
    'provider' => 'azampay',
    'token_length' => strlen($token)
]);

// Wakati checkout inarudishwa
audit_process_event($conn, $userId, 'CHECKOUT_RESPONSE', 'success', [
    'payment_url' => $paymentUrl,
    'external_id' => $externalId
]);

// Wakati callback inapokea response
audit_process_event($conn, $userId, 'PAYMENT_CALLBACK', 'completed', [
    'payment_id' => $paymentId,
    'status' => 'success',
    'amount' => $amount
]);
```

### 4. `audit_transaction()` - Log Transaction Status
Kwa detailed tracking ya transaction flow

```php
// Transaction inaanza
audit_transaction($conn, $userId, $transactionId, 'initiated', $amount, [
    'buyer_id' => $buyerId,
    'item_id' => $itemId
]);

// Transaction pending
audit_transaction($conn, $userId, $transactionId, 'pending', $amount, [
    'payment_gateway' => 'azampay',
    'reference_id' => $paymentRef
]);

// Transaction completed
audit_transaction($conn, $userId, $transactionId, 'completed', $amount, [
    'confirmation_code' => $confirmCode,
    'completed_at' => date('Y-m-d H:i:s')
]);

// Transaction failed
audit_transaction($conn, $userId, $transactionId, 'failed', $amount, [
    'error_code' => $errorCode,
    'error_message' => $errorMsg,
    'retry_count' => 3
]);
```

## Mahali Pa Kuingiza Logging

### payment_azampay.php - Payment Initiation
```php
// Log process start
$processId = audit_process_start($conn, $_SESSION['user_id'], 'AZAMPAY_CHECKOUT', $transaction_id, [
    'amount' => $tx['amount'],
    'item_id' => $tx['item_id']
]);

// ... token request ...

// Log token event
audit_process_event($conn, $_SESSION['user_id'], 'TOKEN_REQUEST', 
    $tokenResult['success'] ? 'success' : 'failed',
    ['http_code' => $tokenResult['http_code']]
);

// ... checkout request ...

// Log checkout event
audit_process_event($conn, $_SESSION['user_id'], 'CHECKOUT_REQUEST',
    $response['success'] ? 'success' : 'failed',
    ['payment_url' => $paymentUrl ?? null]
);
```

### azampay_callback.php - Payment Confirmation
```php
// Log callback received
audit_process_event($conn, intval($tx['buyer_id']), 'PAYMENT_CALLBACK_RECEIVED', 'success', [
    'payment_id' => $paymentId,
    'merchant_ref' => $merchantRef,
    'status_received' => $status,
    'amount' => $amount
]);

// Log transaction status update
audit_transaction($conn, intval($tx['buyer_id']), $localTxId, $payment_status, $amount, [
    'payment_reference' => $paymentId,
    'gateway_status' => $status
]);

// If payment succeeded
if ($payment_status === 'completed') {
    audit_process_event($conn, intval($tx['buyer_id']), 'PAYMENT_SUCCESS', 'completed', [
        'item_marked_sold' => true,
        'item_id' => $tx['item_id']
    ]);
}
```

### place_bid.php - Bid Placement
```php
audit_log($conn, $_SESSION['user_id'], 'Bid placed on item', [
    'item_id' => $itemId,
    'bid_amount' => $bidAmount,
    'current_price' => $currentPrice,
    'item_title' => $itemTitle
]);
```

### add_item.php - Item Listing
```php
audit_log($conn, $_SESSION['user_id'], 'Item listed for auction', [
    'item_id' => $insertedId,
    'title' => $title,
    'starting_price' => $startingPrice,
    'category' => $category
]);
```

## Database Preparation

Endesha SQL migration hii kwenye MySQL:

```bash
cd xampp/htdocs/online\ auction\ system/db
mysql -u root < migrate_enhance_audit_logs.sql
```

Ikiwa kuna error, jaza manu:

```sql
ALTER TABLE audit_logs 
ADD COLUMN `details` JSON DEFAULT NULL,
ADD INDEX idx_action (action),
ADD INDEX idx_timestamp (timestamp),
ADD INDEX idx_user_id (user_id);
```

## Jinsi Ya Kuangalia Logs

1. Nenda `audit_logs.php` kwenye browser
2. Angalia kwa mfilter (user, action, date range)
3. Kila event ina button "Details" kuangalia JSON yote

## Taarifa Zitakapokuwa Kwenye JSON

Kila event italipitia, data itakuwa:

```json
{
  "user": "John Doe",
  "action": "TRANSACTION",
  "transaction_id": 42,
  "status": "completed",
  "amount": 50000,
  "timestamp": "2026-06-11 14:30:45",
  "details": {
    "payment_reference": "pg-ref-001",
    "gateway_status": "success",
    "confirmation_code": "CONF123"
  },
  "ip_address": "192.168.1.100",
  "user_agent": "Mozilla/5.0...",
  "metadata": {
    "item_id": 123,
    "buyer_id": 456
  }
}
```

## Taarifa Muhimu

- **Kila** action ina timestamp automatic
- **Kila** event ina user info
- **Kila** process inaweza kufuatiliwa from start to finish
- **JSON** inasave detailed data kwa posterity
- **Filters** kwenye report kuangalia exactly nini kilichotendeka

**Sasa unaweza kuuliza:** "Nani alifanya nini, lini, na kwa nini?" - na data itakuwa kwenye audit logs!
