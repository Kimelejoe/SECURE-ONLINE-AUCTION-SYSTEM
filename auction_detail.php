<?php
session_start();
include 'db_connector.php';

$role = isset($_SESSION['role']) ? strtolower($_SESSION['role']) : '';

$item_id = 0;
if (isset($_GET['id'])) {
    $item_id = intval($_GET['id']);
} elseif (isset($_GET['item_id'])) {
    $item_id = intval($_GET['item_id']);
}
if (!$item_id) {
    echo "Invalid item.";
    exit();
}
$sql = "SELECT * FROM items WHERE item_id='$item_id'";
$result = mysqli_query($conn, $sql);
$item = mysqli_fetch_assoc($result);

$hasViewsColumn = false;
$viewsColumnCheck = mysqli_query($conn, "SHOW COLUMNS FROM items LIKE 'item_views'");
if ($viewsColumnCheck && mysqli_num_rows($viewsColumnCheck) > 0) {
    $hasViewsColumn = true;
} else {
    mysqli_query($conn, "ALTER TABLE items ADD COLUMN item_views INT UNSIGNED NOT NULL DEFAULT 0");
    $hasViewsColumn = true;
}
if ($hasViewsColumn) {
    if (!isset($_SESSION['viewed_items'])) {
        $_SESSION['viewed_items'] = [];
    }
    if (!isset($_SESSION['viewed_items'][$item_id])) {
        mysqli_query($conn, "UPDATE items SET item_views = item_views + 1 WHERE item_id='$item_id'");
        $_SESSION['viewed_items'][$item_id] = true;
        if (isset($item['item_views'])) {
            $item['item_views'] = intval($item['item_views']) + 1;
        } else {
            $item['item_views'] = 1;
        }
    }
}

$itemImage = 'hp.jpg';
if (!empty($item['item_image'])) {
    $filename = basename($item['item_image']);
    $candidate = 'uploads/items/' . $filename;
    if (file_exists($candidate) || file_exists($item['item_image'])) {
        $itemImage = 'serve_upload.php?type=items&file=' . urlencode($filename);
    }
}

$sellerName = 'Seller #' . ($item['seller_id'] ?? 'N/A');
$sellerEmail = '';
$sellerStatusText = 'Seller information not available.';
$sellerSince = '';
$sellerProfileImage = 'images/profile_placeholder.svg';
if (!empty($item['seller_id'])) {
    $sellerId = intval($item['seller_id']);
    $sellerResult = mysqli_query($conn, "SELECT name, email, profile_picture, status, created_at FROM users WHERE id='$sellerId' LIMIT 1");
    if ($sellerResult && mysqli_num_rows($sellerResult) > 0) {
        $sellerData = mysqli_fetch_assoc($sellerResult);
        $sellerName = !empty($sellerData['name']) ? $sellerData['name'] : 'Seller #' . $sellerId;
        $sellerEmail = !empty($sellerData['email']) ? $sellerData['email'] : '';
        $sellerStatusText = !empty($sellerData['status']) ? ucfirst($sellerData['status']) : 'Active seller';
        $sellerSince = !empty($sellerData['created_at']) ? date('M d, Y', strtotime($sellerData['created_at'])) : '';
        if (!empty($sellerData['profile_picture'])) {
            $profileFilename = basename($sellerData['profile_picture']);
            $profileCandidate = 'uploads/profiles/' . $profileFilename;
            if (file_exists($profileCandidate) || file_exists($sellerData['profile_picture'])) {
                $sellerProfileImage = 'serve_upload.php?type=profiles&file=' . urlencode($profileFilename);
            }
        }
    }
}

$deadlineTimestamp = false;
if (!empty($item['deadline'])) {
    $deadlineTimestamp = strtotime($item['deadline']);
}
$deadlinePassed = $deadlineTimestamp !== false && $deadlineTimestamp <= time();
$openStatus = in_array(strtolower($item['status']), ['open', 'active', ''], true);
if (!$openStatus && $deadlineTimestamp !== false && $deadlineTimestamp > time() && in_array(strtolower($item['status']), ['', 'closed'], true)) {
    // If the item was incorrectly marked closed or left blank but the deadline is still in the future,
    // keep it available for bidding until the actual deadline.
    $openStatus = true;
}
$closed = !$openStatus || $deadlinePassed;
$canBid = $role === 'buyer' && !$closed;

$highestBidResult = mysqli_query($conn, "SELECT b.bid_amount, b.buyer_id, u.name AS buyer_name FROM bids b JOIN users u ON b.buyer_id = u.id WHERE b.item_id='$item_id' ORDER BY b.bid_amount DESC LIMIT 1");
$highestBid = $highestBidResult ? mysqli_fetch_assoc($highestBidResult) : null;
$currentHighest = $highestBid['bid_amount'] ?? 0;
$currentHighestBidder = $highestBid['buyer_name'] ?? null;
$currentHighestBidderId = $highestBid['buyer_id'] ?? null;
$nextMinimumBid = max(floatval($item['starting_price']), floatval($currentHighest) + 1);

$pendingTransactionId = null;
$pendingPaymentStatus = null;
if ($role === 'buyer' && $closed && $currentHighestBidderId === $_SESSION['user_id']) {
    $pendingTxResult = mysqli_query($conn, "SELECT transaction_id, payment_status FROM transactions WHERE item_id='$item_id' AND buyer_id='$_SESSION[user_id]' ORDER BY created_at DESC LIMIT 1");
    if ($pendingTxResult && mysqli_num_rows($pendingTxResult) > 0) {
        $pendingTx = mysqli_fetch_assoc($pendingTxResult);
        $pendingTransactionId = $pendingTx['transaction_id'];
        $pendingPaymentStatus = strtolower($pendingTx['payment_status']);
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title><?php echo $item['title']; ?> - Auction Detail</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="style.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
  <div class="container-fluid">
    <a class="navbar-brand" href="auction_page.php">AuctionBay</a>
    <div class="collapse navbar-collapse justify-content-end">
      <?php if (!empty($role)): ?>
        <div class="d-flex gap-2">
          <a href="logout.php" class="btn btn-outline-light">Logout</a>
        </div>
      <?php else: ?>
        <div class="d-flex gap-2">
          <a href="login.php" class="btn btn-outline-light">Login</a>
          <a href="register.php" class="btn btn-light text-primary">Register</a>
        </div>
      <?php endif; ?>
    </div>
  </div>
</nav>

<div class="container mt-4">
  <div class="card shadow-lg">
    <div class="row g-0">
      <div class="col-md-6">
        <div class="detail-image-wrapper">
          <img src="<?php echo htmlspecialchars($itemImage); ?>" class="auction-detail-image" alt="Item Image">
        </div>
      </div>
      <div class="col-md-6 p-4">
        <div class="d-flex justify-content-between align-items-start mb-3 gap-3">
          <div class="flex-grow-1">
            <h3><?php echo $item['title']; ?></h3>
            <p><?php echo $item['description']; ?></p>
          </div>
          <div class="card shadow-sm p-2" style="max-width: 220px; min-width: 180px;">
            <div class="d-flex align-items-center gap-2">
              <img src="<?php echo htmlspecialchars($sellerProfileImage); ?>" alt="Seller profile" class="rounded-circle" style="width:48px;height:48px;object-fit:cover;">
              <div>
                <h6 class="mb-1"><?php echo htmlspecialchars($sellerName); ?></h6>
                <p class="mb-0 text-muted small"><?php echo htmlspecialchars($sellerStatusText); ?></p>
              </div>
            </div>
            <p class="mb-1 mt-2 small text-muted">ID: <?php echo htmlspecialchars($item['seller_id']); ?></p>
            <?php if (!empty($sellerSince)): ?>
              <p class="mb-0 small text-muted">Seller since <?php echo htmlspecialchars($sellerSince); ?></p>
            <?php endif; ?>
          </div>
        </div>
        <p><strong>Seller:</strong> <?php echo htmlspecialchars($sellerName); ?></p>
        <p><strong>Starting Price:</strong> <?php echo number_format($item['starting_price'], 2); ?> TZS</p>
        <p><strong>Current Highest Bid:</strong> <?php echo $currentHighest > 0 ? number_format($currentHighest, 2) . ' TZS' : 'No bids yet'; ?></p>
        <p><strong>Views:</strong> <span style="font-size:1.1rem;">👁️</span> <?php echo intval($item['item_views'] ?? 0); ?> visitor<?php echo intval($item['item_views'] ?? 0) === 1 ? '' : 's'; ?></p>
        <?php if ($currentHighestBidder): ?>
          <p><strong>Highest Bidder:</strong> <?php echo htmlspecialchars($currentHighestBidder); ?></p>
        <?php endif; ?>
        <?php if (in_array(strtolower($item['status']), ['pending_payment', 'sold']) || $deadlinePassed): ?>
          <p><strong>Winner:</strong> <?php echo $currentHighestBidder ? htmlspecialchars($currentHighestBidder) : 'No winner yet'; ?></p>
        <?php endif; ?>
        <p><strong>Next Minimum Bid:</strong> <?php echo number_format($nextMinimumBid, 2); ?> TZS</p>
        <p><strong>Status:</strong> <?php echo $item['status']; ?></p>
        <p class="mt-3"><strong>Time Left:</strong> <span id="countdown"></span></p>
        
        <!-- Action Buttons -->
        <?php if ($canBid): ?>
          <!-- Auction Still Open - Show Place Bid Button -->
          <a id="placeBidBtn" href="place_bid.php?item_id=<?php echo $item['item_id']; ?>" class="btn btn-primary btn-lg">
            <i class="fas fa-gavel"></i> Place Bid
          </a>
        <?php elseif ($role === 'buyer' && $closed && $currentHighestBidderId == $_SESSION['user_id']): ?>
          <!-- Auction Closed & User is Winner - Show Payment Button -->
          <div class="alert alert-success mb-3">
            <i class="fas fa-crown"></i> <strong>Congratulations!</strong> You won this auction!
          </div>
          <!--a href="payments/payment.php?item_id=<?php echo $item['item_id']; ?>" class="btn btn-success btn-lg">
            <i class="fas fa-credit-card"></i> Complete Payment
          </a>
        <?php elseif ($role === 'buyer'): ?>
          <!-- Auction Closed - Not Winner -->
          <div class="alert alert-secondary p-2">
            <i class="fas fa-clock"></i> Auction is closed. Bidding is no longer available.
          </div>
        <?php else: ?>
          <!-- Not Logged In -->
          <a href="login.php?return_to=<?php echo urlencode('auction_detail.php?id=' . $item['item_id']); ?>" class="btn btn-warning btn-lg">
            <i class="fas fa-sign-in-alt"></i> Login to Bid
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<script>
  <?php if ($deadlineTimestamp !== false): ?>
  var endTime = <?php echo $deadlineTimestamp * 1000; ?>;
  var x = setInterval(function() {
    var now = new Date().getTime();
    var distance = endTime - now;
    if (distance <= 0) {
      clearInterval(x);
      document.getElementById("countdown").innerHTML = "Auction Ended";
      // disable bidding link
      var btn = document.getElementById('placeBidBtn');
      if (btn) btn.style.pointerEvents = 'none';
      if (btn) btn.classList.remove('btn-primary');
      if (btn) btn.classList.add('btn-secondary');

      // notify server to close auction and determine winner
      fetch('close_auction.php?id=<?php echo $item['item_id']; ?>')
        .then(response => response.json())
        .then(data => {
          if (data.status === 'sold') {
            document.getElementById('countdown').innerHTML = 'Sold for ' + data.price + ' (Winner ID: ' + data.buyer_id + ')';
          } else if (data.status === 'closed') {
            document.getElementById('countdown').innerHTML = 'Auction closed — No bids';
          }
        }).catch(err => console.error(err));
      return;
    }
    var days = Math.floor(distance / (1000 * 60 * 60 * 24));
    var hours = Math.floor((distance % (1000*60*60*24))/(1000*60*60));
    var minutes = Math.floor((distance % (1000*60*60))/(1000*60));
    var seconds = Math.floor((distance % (1000*60))/1000);
    var parts = [];
    if (days>0) parts.push(days + 'd');
    parts.push(hours + 'h');
    parts.push(minutes + 'm');
    parts.push(seconds + 's');
    document.getElementById("countdown").innerHTML = parts.join(' ');
  }, 1000);
  <?php else: ?>
    document.getElementById("countdown").innerHTML = 'No deadline set';
  <?php endif; ?>
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
