<?php
session_start();
include 'db_connector.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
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

$dueCheck = mysqli_query($conn, "SHOW COLUMNS FROM transactions LIKE 'due_at'");
if ($dueCheck && mysqli_num_rows($dueCheck) > 0) {
    mysqli_query($conn, "UPDATE transactions SET due_at = DATE_ADD(COALESCE(payment_time, NOW()), INTERVAL 24 HOUR) WHERE due_at IS NULL");
}

$now = date('Y-m-d H:i:s');
$txResult = mysqli_query($conn, "SELECT transaction_id, item_id, buyer_id, amount, due_at FROM transactions WHERE payment_status='pending' AND due_at < '$now'");
$processed = 0;
$itemsReopened = 0;
$failedIds = [];

while ($tx = mysqli_fetch_assoc($txResult)) {
    $txId = intval($tx['transaction_id']);
    $itemId = intval($tx['item_id']);

    mysqli_query($conn, "UPDATE transactions SET payment_status='failed' WHERE transaction_id='$txId'");
    $processed++;

    mysqli_query($conn, "UPDATE items SET status='open' WHERE item_id='$itemId' AND status='pending_payment'");
    if (mysqli_affected_rows($conn) > 0) {
        $itemsReopened++;
    }
    $failedIds[] = $txId;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Payment Monitoring</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-primary mb-4">
  <div class="container-fluid">
    <a class="navbar-brand" href="admin_dashboard.php">Admin Panel</a>
    <div>
      <a href="admin_dashboard.php" class="btn btn-outline-light btn-sm me-2">Dashboard</a>
      <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
    </div>
  </div>
</nav>
<div class="container">
  <div class="card mb-4">
    <div class="card-header bg-secondary text-white">Payment Monitoring</div>
    <div class="card-body">
      <p class="mb-2">Checked for overdue pending payments at <strong><?php echo htmlspecialchars($now); ?></strong>.</p>
      <p>Pending transactions marked failed: <strong><?php echo $processed; ?></strong></p>
      <p>Items reopened to auction: <strong><?php echo $itemsReopened; ?></strong></p>
      <?php if (!empty($failedIds)): ?>
      <div class="alert alert-warning">Failed transaction IDs: <?php echo implode(', ', $failedIds); ?></div>
      <?php endif; ?>
      <a href="manage_auctions.php" class="btn btn-primary">Manage Auctions</a>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
