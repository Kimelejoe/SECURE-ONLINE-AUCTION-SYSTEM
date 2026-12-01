<?php
include 'db_connector.php';
include 'audit_helper.php';
session_start();

// Accept either ?item_id= or ??id=
$item_id = isset($_GET['item_id']) ? intval($_GET['item_id']) : (isset($_GET['id']) ? intval($_GET['id']) : 0);
if (!$item_id) {
  echo "Invalid item.";
  exit();
}

// Hakikisha user ni Buyer
if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'buyer') {
    $return_to = 'place_bid.php?item_id=' . $item_id;
    header("Location: login.php?return_to=" . urlencode($return_to));
    exit();
}

// Fetch item details
$sql = "SELECT * FROM items WHERE item_id='$item_id'";
$result = mysqli_query($conn, $sql);
if (!$result || mysqli_num_rows($result) == 0) {
  echo "Item not found.";
  exit();
}
$item = mysqli_fetch_assoc($result);

// Check whether auction is still open
$now = date('Y-m-d H:i:s');
$status = strtolower($item['status']);
$openStatus = in_array($status, ['open', 'active', ''], true);
$deadlinePassed = !empty($item['deadline']) && strtotime($now) >= strtotime($item['deadline']);
if (!$openStatus && !empty($item['deadline']) && strtotime($item['deadline']) > strtotime($now) && in_array($status, ['', 'closed'], true)) {
    $openStatus = true;
}
$closed = !$openStatus || $deadlinePassed;

$highestBidResult = mysqli_query($conn, "SELECT b.bid_amount, b.buyer_id, u.name AS buyer_name FROM bids b JOIN users u ON b.buyer_id = u.id WHERE b.item_id='$item_id' ORDER BY b.bid_amount DESC LIMIT 1");
$highestBid = $highestBidResult ? mysqli_fetch_assoc($highestBidResult) : null;
$currentHighest = $highestBid['bid_amount'] ?? 0;
$currentHighestBidder = $highestBid['buyer_name'] ?? null;
$currentHighestBidderId = $highestBid['buyer_id'] ?? null;
$nextMinimumBid = max(floatval($item['starting_price']), floatval($currentHighest) + 1);

$isCurrentLeader = isset($_SESSION['user_id']) && intval($_SESSION['user_id']) === intval($currentHighestBidderId);
$error = '';
$success = '';
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  if ($closed) {
    $error = 'Auction is closed. You cannot place a bid.';
  } else {
    $bid_amount = floatval($_POST['bid_amount']);
    $buyer_id = $_SESSION['user_id'];

    // Ensure bid is at least starting price and greater than current highest bid
    $sql_max = "SELECT MAX(bid_amount) AS maxbid FROM bids WHERE item_id='$item_id'";
    $resb = mysqli_query($conn, $sql_max);
    $rowb = mysqli_fetch_assoc($resb);
    $maxbid = $rowb['maxbid'] ?? 0;
    $min_allowed = max(floatval($item['starting_price']), $maxbid + 1);
    if ($bid_amount < $min_allowed) {
      $error = 'Your bid must be at least ' . number_format($min_allowed, 2) . ' TZS';
    } else {
      $sql_bid = "INSERT INTO bids (item_id, buyer_id, bid_amount) 
            VALUES ('$item_id', '$buyer_id', '$bid_amount')";
      if (mysqli_query($conn, $sql_bid)) {
        audit_log($conn, $buyer_id, "Placed bid of {$bid_amount} on item {$item_id}");
        $success = 'Bid placed successfully!';
        // refresh item data
        $result = mysqli_query($conn, $sql);
        $item = mysqli_fetch_assoc($result);
      } else {
        $error = 'Error: ' . mysqli_error($conn);
      }
    }
  }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Place Bid - <?php echo htmlspecialchars($item['title']); ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="style.css">
  <style>
    body {
      background: linear-gradient(-45deg, #007bff, #00c6ff, #007bff, #00c6ff);
      background-size: 400% 400%;
      animation: gradientMove 10s ease infinite;
      min-height: 100vh;
    }

    @keyframes gradientMove {
      0% { background-position: 0% 50%; }
      50% { background-position: 100% 50%; }
      100% { background-position: 0% 50%; }
    }

    .bid-card {
      background: rgba(255, 255, 255, 0.98);
      border-radius: 28px;
      max-width: 700px;
      margin: 60px auto;
      padding: 40px;
      box-shadow: 0 28px 90px rgba(13, 110, 253, 0.12);
      border: 1px solid rgba(13, 110, 253, 0.08);
    }

    .bid-header {
      text-align: center;
      margin-bottom: 32px;
    }

    .bid-header h2 {
      font-size: 2rem;
      color: #0d6efd;
      margin-bottom: 8px;
      letter-spacing: -0.02em;
    }

    .bid-header p {
      color: #6c757d;
      font-size: 1.05rem;
    }

    .item-summary {
      background: rgba(13, 110, 253, 0.04);
      border-left: 4px solid #0d6efd;
      padding: 18px;
      border-radius: 12px;
      margin-bottom: 28px;
    }

    .summary-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 10px 0;
      border-bottom: 1px solid rgba(0, 0, 0, 0.05);
    }

    .summary-row:last-child {
      border-bottom: none;
    }

    .summary-row strong {
      color: #495057;
      font-weight: 600;
    }

    .summary-row .value {
      color: #0d6efd;
      font-weight: 700;
      font-size: 1.1rem;
    }

    .status-badge {
      display: inline-block;
      padding: 6px 14px;
      border-radius: 20px;
      font-size: 0.85rem;
      font-weight: 600;
      margin-top: 8px;
    }

    .status-leader {
      background: #d1e7dd;
      color: #0f5132;
    }

    .bid-form {
      background: #f8fafc;
      padding: 24px;
      border-radius: 16px;
      margin-bottom: 24px;
    }

    .bid-form h5 {
      color: #0d6efd;
      margin-bottom: 18px;
      font-weight: 700;
    }

    .form-group {
      margin-bottom: 18px;
    }

    .form-label {
      display: block;
      margin-bottom: 8px;
      color: #495057;
      font-weight: 600;
      font-size: 0.95rem;
    }

    .form-input {
      width: 100%;
      padding: 14px 16px;
      border-radius: 14px;
      border: 1px solid rgba(13, 110, 253, 0.18);
      background: #ffffff;
      color: #212529;
      font-size: 1rem;
      outline: none;
      box-sizing: border-box;
      transition: border-color 0.25s ease, box-shadow 0.25s ease;
    }

    .form-input:focus {
      border-color: #0d6efd;
      box-shadow: 0 0 0 4px rgba(13, 110, 253, 0.08);
    }

    .form-input::placeholder {
      color: #adb5bd;
    }

    .btn {
      width: 100%;
      padding: 14px 18px;
      border-radius: 14px;
      border: none;
      font-size: 1rem;
      font-weight: 700;
      cursor: pointer;
      transition: transform 0.25s ease, box-shadow 0.25s ease, background 0.25s ease;
    }

    .btn:hover {
      transform: translateY(-1px);
      box-shadow: 0 14px 40px rgba(13, 110, 253, 0.18);
    }

    .btn-primary {
      background: linear-gradient(135deg, #0d6efd 0%, #6610f2 100%) !important;
      color: #fff !important;
    }

    .btn-secondary {
      background: #6c757d !important;
      color: #fff !important;
    }

    .btn:disabled {
      opacity: 0.6;
      cursor: not-allowed;
      transform: none;
    }

    .back-link {
      text-align: center;
      margin-top: 24px;
    }

    .back-link a {
      color: #0d6efd;
      text-decoration: none;
      font-weight: 600;
      transition: color 0.25s ease;
    }

    .back-link a:hover {
      color: #0b5ed7;
      text-decoration: underline;
    }

    nav {
      background: rgba(13, 110, 253, 0.95) !important;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }

    @media (max-width: 699px) {
      .bid-card {
        margin: 30px 15px;
        padding: 24px;
      }

      .bid-header h2 {
        font-size: 1.5rem;
      }

      .summary-row {
        flex-direction: column;
        align-items: flex-start;
      }

      .summary-row strong {
        margin-bottom: 4px;
      }
    }
  </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4">
  <div class="container-fluid">
    <a class="navbar-brand" href="auction_page.php">
      <i class="fas fa-gavel"></i> Auction Marketplace
    </a>
    <a href="buyer_dashboard.php" class="btn btn-outline-light btn-sm">
      <i class="fas fa-arrow-left"></i> Back to Dashboard
    </a>
  </div>
</nav>

<div class="bid-card">
  <div class="bid-header">
    <h2><i class="fas fa-gavel"></i> Place Your Bid</h2>
    <p><?php echo htmlspecialchars($item['title']); ?></p>
  </div>

  <?php if ($error): ?>
    <div class="alert alert-danger" role="alert">
      <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
    </div>
  <?php endif; ?>

  <?php if ($success): ?>
    <div class="alert alert-success" role="alert">
      <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
      <div style="margin-top: 12px;">
        <a href="auction_detail.php?id=<?php echo $item_id; ?>" class="btn btn-sm btn-outline-success">
          <i class="fas fa-arrow-right"></i> View Item
        </a>
      </div>
    </div>
  <?php endif; ?>

  <!-- Item Summary -->
  <div class="item-summary">
    <div class="summary-row">
      <strong>Item:</strong>
      <span><?php echo htmlspecialchars($item['title']); ?></span>
    </div>
    <div class="summary-row">
      <strong>Starting Price:</strong>
      <span class="value">TZS <?php echo number_format($item['starting_price'], 2); ?></span>
    </div>
    <div class="summary-row">
      <strong>Current Highest:</strong>
      <span class="value">
        <?php echo $currentHighest > 0 ? 'TZS ' . number_format($currentHighest, 2) : 'No bids yet'; ?>
      </span>
    </div>
    <?php if ($currentHighestBidder): ?>
      <div class="summary-row">
        <strong>Highest Bidder:</strong>
        <span><?php echo htmlspecialchars($currentHighestBidder); ?></span>
        <?php if ($isCurrentLeader): ?>
          <span class="status-badge status-leader">👑 You're Leading!</span>
        <?php endif; ?>
      </div>
    <?php endif; ?>
    <div class="summary-row">
      <strong>Minimum Next Bid:</strong>
      <span class="value">TZS <?php echo number_format($nextMinimumBid, 2); ?></span>
    </div>
    <div class="summary-row">
      <strong>Deadline:</strong>
      <span><?php echo !empty($item['deadline']) ? date('d/m/Y H:i', strtotime($item['deadline'])) : 'N/A'; ?></span>
    </div>
  </div>

  <?php if ($closed): ?>
    <div class="alert alert-warning" role="alert">
      <i class="fas fa-clock"></i> <strong>Auction Closed</strong><br>
      Bidding is no longer available for this item.
    </div>
    <a href="auction_detail.php?id=<?php echo $item_id; ?>" class="btn btn-secondary">
      <i class="fas fa-arrow-left"></i> Back to Item
    </a>
  <?php else: ?>
    <div class="bid-form">
      <h5><i class="fas fa-credit-card"></i> Enter Your Bid</h5>
      <form method="POST" action="">
        <div class="form-group">
          <label class="form-label" for="bid_amount">Bid Amount (TZS)</label>
          <input 
            type="number" 
            step="0.01" 
            id="bid_amount"
            name="bid_amount" 
            class="form-input" 
            placeholder="<?php echo number_format($nextMinimumBid, 2); ?>"
            min="<?php echo number_format($nextMinimumBid, 2); ?>"
            required>
          <small class="text-muted d-block mt-2">
            Minimum bid: TZS <?php echo number_format($nextMinimumBid, 2); ?>
          </small>
        </div>
        <button type="submit" class="btn btn-primary">
          <i class="fas fa-gavel"></i> Place Bid Now
        </button>
      </form>
    </div>
  <?php endif; ?>

  <div class="back-link">
    <a href="auction_detail.php?id=<?php echo $item_id; ?>">
      <i class="fas fa-arrow-left"></i> Back to Item Details
    </a>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
