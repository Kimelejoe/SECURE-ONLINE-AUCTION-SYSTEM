<?php
session_start();
include 'db_connector.php';
include 'api/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = intval($_SESSION['user_id']);
$role = $_SESSION['role'] ?? '';

$bid_id = isset($_GET['bid_id']) ? intval($_GET['bid_id']) : 0;
if (!$bid_id) {
    header('Location: buyer_dashboard.php');
    exit();
}

// fetch bid
$bid_q = mysqli_query($conn, "SELECT b.*, i.title AS item_title, i.seller_id, u.name AS buyer_name, u.email AS buyer_email FROM bids b JOIN items i ON b.item_id = i.item_id JOIN users u ON b.buyer_id = u.id WHERE b.bid_id = '$bid_id' LIMIT 1");
$bid = mysqli_fetch_assoc($bid_q);
if (!$bid) {
    header('HTTP/1.1 404 Not Found');
    echo 'Bid not found';
    exit();
}

// authorization: buyer who placed the bid or seller who owns the item or admin
if ($role !== 'admin' && !($role === 'buyer' && $bid['buyer_id'] == $user_id) && !($role === 'seller' && $bid['seller_id'] == $user_id)) {
    header('HTTP/1.1 403 Forbidden');
    echo 'Access denied';
    exit();
}

// determine whether the bids table has a created_at column and add one if needed
$hasBidCreatedAt = false;
$createdAtCheck = mysqli_query($conn, "SHOW COLUMNS FROM bids LIKE 'created_at'");
if ($createdAtCheck && mysqli_num_rows($createdAtCheck) > 0) {
    $hasBidCreatedAt = true;
} else {
    // if there is a bid_time field, migrate its values into created_at
    $bidTimeCheck = mysqli_query($conn, "SHOW COLUMNS FROM bids LIKE 'bid_time'");
    if ($bidTimeCheck && mysqli_num_rows($bidTimeCheck) > 0) {
        mysqli_query($conn, "ALTER TABLE bids ADD COLUMN created_at DATETIME NULL AFTER bid_time");
        mysqli_query($conn, "UPDATE bids SET created_at = bid_time WHERE created_at IS NULL");
        $hasBidCreatedAt = true;
    } else {
        mysqli_query($conn, "ALTER TABLE bids ADD COLUMN created_at DATETIME NULL");
        $hasBidCreatedAt = true;
    }
}

$historySelect = 'b.bid_id, b.buyer_id, b.bid_amount, u.name AS buyer_name, b.created_at';
$historyOrder = $hasBidCreatedAt ? 'b.created_at DESC' : 'b.bid_id DESC';

// fetch bid history for item
$history_q = mysqli_query($conn, "SELECT $historySelect FROM bids b JOIN users u ON b.buyer_id = u.id WHERE b.item_id = '{$bid['item_id']}' ORDER BY $historyOrder");

?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Bid Tracking - <?php echo htmlspecialchars($bid['item_title']); ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-4">
  <h3>Bid Tracking for Item: <?php echo htmlspecialchars($bid['item_title']); ?> (Bid #<?php echo intval($bid['bid_id']); ?>)</h3>
  <div class="card mb-3">
    <div class="card-body">
      <p><strong>Placed by:</strong> <?php echo htmlspecialchars($bid['buyer_name']); ?> (ID: <?php echo intval($bid['buyer_id']); ?>)</p>
      <p><strong>Amount:</strong> TZS <?php echo number_format($bid['bid_amount'],2); ?></p>
      <p><strong>Placed at:</strong> <?php echo htmlspecialchars($bid['created_at'] ?: ''); ?></p>
  <div class="card mb-4">
    <div class="card-header">Full Bid History (most recent first)</div>
    <div class="card-body">
      <?php if ($history_q && mysqli_num_rows($history_q) > 0): ?>
        <table class="table table-sm table-striped">
          <thead>
            <tr><th>Bid ID</th><th>Buyer</th><th>Amount</th><th>When</th></tr>
          </thead>
          <tbody>
            <?php while ($r = mysqli_fetch_assoc($history_q)): ?>
              <tr>
                <td><?php echo intval($r['bid_id']); ?></td>
                <td><?php echo htmlspecialchars($r['buyer_name']); ?> (<?php echo intval($r['buyer_id']); ?>)</td>
                <td>TZS <?php echo number_format($r['bid_amount'],2); ?></td>
                <td><?php echo htmlspecialchars($r['created_at'] ?: 'N/A'); ?></td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      <?php else: ?>
        <div class="alert alert-info">No other bids found for this item.</div>
      <?php endif; ?>
    </div>
  </div>

  <a href="javascript:history.back()" class="btn btn-secondary">Back</a>
</div>
</body>
</html>