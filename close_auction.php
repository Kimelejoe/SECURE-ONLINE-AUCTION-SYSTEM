<?php
header('Content-Type: application/json');
include 'db_connector.php';
include 'audit_helper.php';

if (!isset($_GET['id'])) {
    echo json_encode(['error'=>'missing_id']);
    exit();
}
$item_id = intval($_GET['id']);

$sql = "SELECT status FROM items WHERE item_id='$item_id'";
$res = mysqli_query($conn, $sql);
if (!$res || mysqli_num_rows($res) == 0) {
    echo json_encode(['error'=>'not_found']);
    exit();
}
$item = mysqli_fetch_assoc($res);
if (!in_array($item['status'], ['open', 'active'], true)) {
    echo json_encode(['status'=>'already_closed']);
    exit();
}

$columns = [];
$colResult = mysqli_query($conn, "SHOW COLUMNS FROM transactions");
if ($colResult && mysqli_num_rows($colResult) > 0) {
    while ($row = mysqli_fetch_assoc($colResult)) {
        $columns[$row['Field']] = true;
    }
}

if (empty($columns)) {
    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS transactions (
        transaction_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        item_id INT NOT NULL,
        buyer_id INT NOT NULL,
        amount DECIMAL(12,2) NOT NULL,
        payment_method VARCHAR(50) DEFAULT NULL,
        payment_reference VARCHAR(100) DEFAULT NULL,
        payment_status ENUM('pending','completed','failed') NOT NULL DEFAULT 'pending',
        due_at DATETIME NOT NULL,
        payment_time DATETIME DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
} else {
    $alter = [];
    if (!isset($columns['payment_method'])) {
        $alter[] = "ADD COLUMN payment_method VARCHAR(50) DEFAULT NULL";
    }
    if (!isset($columns['payment_reference'])) {
        $alter[] = "ADD COLUMN payment_reference VARCHAR(100) DEFAULT NULL";
    }
    if (!isset($columns['due_at'])) {
        $alter[] = "ADD COLUMN due_at DATETIME NULL";
    }
    if (!isset($columns['payment_time'])) {
        $alter[] = "ADD COLUMN payment_time DATETIME DEFAULT NULL";
    }
    if (!isset($columns['created_at'])) {
        $alter[] = "ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP";
    }
    if (!isset($columns['updated_at'])) {
        $alter[] = "ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP";
    }
    if ($alter) {
        mysqli_query($conn, "ALTER TABLE transactions " . implode(', ', $alter));
    }
}

// Find highest bid
$sql2 = "SELECT buyer_id, bid_amount FROM bids WHERE item_id='$item_id' ORDER BY bid_amount DESC LIMIT 1";
$res2 = mysqli_query($conn, $sql2);
if ($res2 && mysqli_num_rows($res2) > 0) {
    $row = mysqli_fetch_assoc($res2);
    $buyer_id = $row['buyer_id'];
    $price = $row['bid_amount'];
    $due_at = date('Y-m-d H:i:s', strtotime('+24 hours'));

    $checkTx = mysqli_query($conn, "SELECT transaction_id FROM transactions WHERE item_id='$item_id' AND buyer_id='$buyer_id' AND payment_status='pending' LIMIT 1");
    if (!$checkTx || mysqli_num_rows($checkTx) == 0) {
        if (mysqli_query($conn, "INSERT INTO transactions (item_id, buyer_id, amount, due_at) VALUES ('$item_id', '$buyer_id', '$price', '$due_at')")) {
            audit_log($conn, $buyer_id, "Created payment transaction for item {$item_id} amount {$price}");
        }
    }

    mysqli_query($conn, "UPDATE items SET status='pending_payment' WHERE item_id='$item_id'");
    echo json_encode(['status'=>'pending_payment','buyer_id'=>$buyer_id,'price'=>$price,'due_at'=>$due_at]);
    exit();
} else {
    // no bids -> close auction
    $u = "UPDATE items SET status='closed' WHERE item_id='$item_id'";
    mysqli_query($conn, $u);
    echo json_encode(['status'=>'closed']);
    exit();
}

?>
