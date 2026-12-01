<?php
session_start();
include 'db_connector.php';
include 'audit_helper.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$adminId = intval($_SESSION['user_id']);

function sanitize($conn, $value) {
    return mysqli_real_escape_string($conn, trim($value));
}

$message = '';
$summaryResult = mysqli_query($conn, "SELECT
    COUNT(*) AS total_auctions,
    SUM(status IN ('open','active')) AS active_auctions,
    SUM(status='pending_payment') AS pending_payment_auctions,
    SUM(status='sold') AS sold_auctions,
    SUM(status='closed') AS closed_auctions
FROM items");
$summaryCounts = mysqli_fetch_assoc($summaryResult);

function auctionStatusBadge($status) {
    $status = strtolower($status);
    $class = 'secondary';
    if ($status === 'active' || $status === 'open') {
        $class = 'success';
    } elseif ($status === 'pending_payment') {
        $class = 'warning';
    } elseif ($status === 'sold') {
        $class = 'dark';
    } elseif ($status === 'closed') {
        $class = 'secondary';
    }
    return "<span class='badge bg-" . $class . " text-uppercase'>" . htmlspecialchars(str_replace('_', ' ', $status)) . "</span>";
}

function ensureTransactionsTable($conn) {
    $tableCheck = mysqli_query($conn, "SHOW TABLES LIKE 'transactions'");
    if (!$tableCheck || mysqli_num_rows($tableCheck) === 0) {
        mysqli_query($conn, "CREATE TABLE IF NOT EXISTS transactions (
            transaction_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            item_id INT NOT NULL,
            buyer_id INT NOT NULL,
            amount DECIMAL(12,2) NOT NULL,
            payment_method VARCHAR(50) DEFAULT NULL,
            payment_reference VARCHAR(100) DEFAULT NULL,
            payment_status ENUM('pending','completed','failed') NOT NULL DEFAULT 'pending',
            due_at DATETIME NULL,
            payment_time DATETIME DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )");
        return;
    }

    $columns = [];
    $colResult = mysqli_query($conn, "SHOW COLUMNS FROM transactions");
    if ($colResult) {
        while ($row = mysqli_fetch_assoc($colResult)) {
            $columns[$row['Field']] = true;
        }
    }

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

if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = sanitize($conn, $_GET['action']);
    $itemId = intval($_GET['id']);

    if ($itemId > 0) {
        ensureTransactionsTable($conn);

        if ($action === 'close') {
            $highestBidResult = mysqli_query($conn, "SELECT buyer_id, bid_amount FROM bids WHERE item_id='$itemId' ORDER BY bid_amount DESC LIMIT 1");
            if ($highestBidResult && mysqli_num_rows($highestBidResult) > 0) {
                $row = mysqli_fetch_assoc($highestBidResult);
                $buyer_id = intval($row['buyer_id']);
                $price = floatval($row['bid_amount']);
                $due_at = date('Y-m-d H:i:s', strtotime('+24 hours'));

                $insertSuccess = true;
                $checkTx = mysqli_query($conn, "SELECT transaction_id FROM transactions WHERE item_id='$itemId' AND buyer_id='$buyer_id' AND payment_status='pending' LIMIT 1");
                if (!$checkTx || mysqli_num_rows($checkTx) === 0) {
                    $insertSuccess = mysqli_query($conn, "INSERT INTO transactions (item_id, buyer_id, amount, due_at) VALUES ('$itemId', '$buyer_id', '$price', '$due_at')");
                }

                if ($insertSuccess) {
                    mysqli_query($conn, "UPDATE items SET status='pending_payment' WHERE item_id='$itemId'");
                    audit_log($conn, $adminId, "Closed auction {$itemId} and created pending payment for buyer {$buyer_id}");
                    $message = 'Auction closed. Pending payment from the winning bidder.';
                } else {
                    $message = 'Auction close failed: unable to create pending payment transaction.';
                }
            } else {
                mysqli_query($conn, "UPDATE items SET status='closed' WHERE item_id='$itemId'");
                audit_log($conn, $adminId, "Closed auction {$itemId} without winning bid");
                $message = 'Auction closed without bids.';
            }
        } elseif (in_array($action, ['open', 'active', 'closed', 'sold'], true)) {
            mysqli_query($conn, "UPDATE items SET status='$action' WHERE item_id='$itemId'");
            audit_log($conn, $adminId, "Updated auction {$itemId} status to {$action}");
            $message = 'Auction status updated to ' . ucfirst($action) . '.';
        }
    }
}

$sql = "SELECT i.item_id, i.title, i.description, i.starting_price, i.status, i.deadline, i.seller_id, u.name AS seller_name, COALESCE(MAX(b.bid_amount), i.starting_price) AS current_price, COUNT(b.bid_id) AS total_bids
        FROM items i
        LEFT JOIN users u ON i.seller_id = u.id
        LEFT JOIN bids b ON i.item_id = b.item_id
        GROUP BY i.item_id
        ORDER BY i.item_id DESC";
$result = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Auctions</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .auction-summary-card { border-radius: 1.2rem; box-shadow: 0 18px 30px rgba(0,0,0,0.05); }
    .auction-actions a { margin: 2px 4px 2px 0; }
  </style>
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
    <div class="card-header bg-secondary text-white">Manage Auctions</div>
    <div class="card-body">
      <?php if ($message): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
      <?php endif; ?>
      <div class="row g-3 mb-4">
        <div class="col-md-2">
          <div class="card text-center">
            <div class="card-body">
              <h6 class="card-title">Total</h6>
              <p class="fs-3 mb-0"><?php echo intval($summaryCounts['total_auctions']); ?></p>
            </div>
          </div>
        </div>
        <div class="col-md-2">
          <div class="card text-center">
            <div class="card-body">
              <h6 class="card-title">Active</h6>
              <p class="fs-3 mb-0"><?php echo intval($summaryCounts['active_auctions']); ?></p>
            </div>
          </div>
        </div>
        <div class="col-md-2">
          <div class="card text-center">
            <div class="card-body">
              <h6 class="card-title">Pending Pay</h6>
              <p class="fs-3 mb-0"><?php echo intval($summaryCounts['pending_payment_auctions']); ?></p>
            </div>
          </div>
        </div>
        <div class="col-md-2">
          <div class="card text-center">
            <div class="card-body">
              <h6 class="card-title">Sold</h6>
              <p class="fs-3 mb-0"><?php echo intval($summaryCounts['sold_auctions']); ?></p>
            </div>
          </div>
        </div>
        <div class="col-md-2">
          <div class="card text-center">
            <div class="card-body">
              <h6 class="card-title">Closed</h6>
              <p class="fs-3 mb-0"><?php echo intval($summaryCounts['closed_auctions']); ?></p>
            </div>
          </div>
        </div>
      </div>
      <table class="table table-striped table-bordered">
        <thead>
          <tr>
            <th>Item ID</th>
            <th>Title</th>
            <th>Description</th>
            <th>Seller</th>
            <th>Starting Price</th>
            <th>Current Price</th>
            <th>Total Bids</th>
            <th>Status</th>
            <th>Deadline</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($item = mysqli_fetch_assoc($result)): ?>
            <tr>
              <td><?php echo $item['item_id']; ?></td>
              <td><?php echo htmlspecialchars($item['title']); ?></td>
              <td><?php echo htmlspecialchars(substr($item['description'], 0, 50)); ?></td>
              <td><?php echo htmlspecialchars($item['seller_name'] ?: $item['seller_id']); ?></td>
              <td><?php echo number_format($item['starting_price'], 2); ?></td>
              <td><?php echo number_format($item['current_price'], 2); ?></td>
              <td><?php echo $item['total_bids']; ?></td>
              <td><?php echo auctionStatusBadge($item['status']); ?></td>
              <td><?php echo htmlspecialchars($item['deadline']); ?></td>
              <td class="auction-actions">
                <a href="manage_auctions.php?action=open&id=<?php echo $item['item_id']; ?>" class="btn btn-sm btn-outline-primary">Open</a>
                <a href="manage_auctions.php?action=active&id=<?php echo $item['item_id']; ?>" class="btn btn-sm btn-outline-success">Active</a>
                <a href="manage_auctions.php?action=close&id=<?php echo $item['item_id']; ?>" class="btn btn-sm btn-outline-warning">Close</a>
                <a href="manage_auctions.php?action=sold&id=<?php echo $item['item_id']; ?>" class="btn btn-sm btn-outline-dark">Sold</a>
              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
