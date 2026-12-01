<?php
session_start();
include 'db_connector.php';
include 'api/config.php';
include 'api/shipment_helper.php';

//ensure the user is logged in and is a buyer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'buyer') {
    header("Location: login.php");
    exit();
}

$user_id = intval($_SESSION['user_id']);

function getProfileImageUrl($userId, $sessionPicture = null) {
    if (!empty($sessionPicture) && file_exists($sessionPicture)) {
        return "serve_upload.php?type=profiles&file=" . urlencode(basename($sessionPicture));
    }
    foreach (['jpg', 'jpeg', 'png', 'gif'] as $ext) {
        $path = "uploads/profiles/user_{$userId}.{$ext}";
        if (file_exists($path)) {
            return "serve_upload.php?type=profiles&file=" . urlencode(basename($path));
        }
    }
    return 'images/profile_placeholder.svg';
} 

$profileImage = getProfileImageUrl($user_id, $_SESSION['profile_picture'] ?? null);
$userName = !empty($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Buyer';
$userEmail = $_SESSION['user_email'] ?? '';
$userRole = $_SESSION['role'] ?? 'buyer';
$userStatus = 'active';

$userResult = mysqli_query($conn, "SELECT name, email, role FROM users WHERE id='$user_id' LIMIT 1");
if ($userResult && mysqli_num_rows($userResult) > 0) {
    $userData = mysqli_fetch_assoc($userResult);
    if (!empty($userData['name'])) {
        $userName = $userData['name'];
    }
    $userEmail = $userData['email'];
    $userRole = $userData['role'];
}

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS transactions (
    transaction_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    item_id INT NOT NULL,
    buyer_id INT NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    payment_method VARCHAR(50) DEFAULT NULL,
    payment_reference VARCHAR(100) DEFAULT NULL,
    payment_status ENUM('pending','completed','failed') NOT NULL DEFAULT 'pending',
    due_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

$sql = "SELECT item_id, title, seller_id, starting_price FROM items WHERE status IN ('open', 'active')";
$availableResult = mysqli_query($conn, $sql);

$paymentResult = mysqli_query($conn, "SELECT t.transaction_id, t.item_id, i.title, t.amount, t.payment_method, t.payment_status, t.due_at
    FROM transactions t
    JOIN items i ON t.item_id = i.item_id
    WHERE t.buyer_id='$user_id' AND t.payment_status='pending'
    ORDER BY t.due_at ASC");

$winnerItemsQuery = "SELECT i.item_id, i.title, i.deadline, hi.max_bid, latest.transaction_id, latest.payment_status
    FROM items i
    JOIN (SELECT item_id, MAX(bid_amount) AS max_bid FROM bids GROUP BY item_id) hi ON hi.item_id = i.item_id
    JOIN bids b ON b.item_id = hi.item_id AND b.bid_amount = hi.max_bid AND b.buyer_id = '$user_id'
    LEFT JOIN (
        SELECT t1.item_id, t1.transaction_id, t1.payment_status
        FROM transactions t1
        JOIN (
            SELECT item_id, MAX(transaction_id) AS latest_tx
            FROM transactions
            WHERE buyer_id = '$user_id'
            GROUP BY item_id
        ) latest_tx ON latest_tx.latest_tx = t1.transaction_id AND latest_tx.item_id = t1.item_id
        WHERE t1.buyer_id = '$user_id'
    ) latest ON latest.item_id = i.item_id
    WHERE (i.deadline <= NOW() OR i.status IN ('closed', 'sold', 'pending_payment'))
      AND (latest.payment_status IS NULL OR latest.payment_status != 'completed')
    ORDER BY i.deadline DESC";
$winnerItemsResult = mysqli_query($conn, $winnerItemsQuery);

$hasShipmentColumn = false;
$shipmentColumnCheck = mysqli_query($conn, "SHOW COLUMNS FROM transactions LIKE 'shipment_id'");
if ($shipmentColumnCheck && mysqli_num_rows($shipmentColumnCheck) > 0) {
    $hasShipmentColumn = true;
}

$hasCreatedAt = false;
$createdAtCheck = mysqli_query($conn, "SHOW COLUMNS FROM bids LIKE 'created_at'");
if ($createdAtCheck && mysqli_num_rows($createdAtCheck) > 0) {
    $hasCreatedAt = true;
}

$selectFields = "b.bid_id, b.item_id, i.title, i.seller_id, b.bid_amount, i.status, i.deadline";
$orderBy = "b.bid_id DESC";
if ($hasCreatedAt) {
    $selectFields .= ", b.created_at";
    $orderBy = "b.created_at DESC";
}

$sql_bids = "SELECT $selectFields FROM bids b JOIN items i ON b.item_id = i.item_id WHERE b.buyer_id='$user_id' ORDER BY $orderBy";
$historyResult = mysqli_query($conn, $sql_bids);

// Fetch shipments for this buyer
$shipments = [];
try {
    $pdo = get_db();
    $shipments = get_buyer_shipments($pdo, $user_id);
} catch (Exception $e) {
    $shipments = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Buyer Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    /* ========================================
       UNIFIED COLOR SYSTEM FOR DASHBOARDS
       ======================================== */
    :root {
      --primary: #1d4ed8;        /* AuctionBay Blue */
      --primary-dark: #1e40af;
      --primary-light: #dbeafe;
      --accent: #ef4444;         /* Accent Red */
      --accent-dark: #b91c1c;
      --accent-light: #fecaca;
      --success: #10b981;
      --warning: #f59e0b;
      --danger: #dc2626;
      --info: #0ea5e9;
      --gray-100: #f8fafc;
      --gray-200: #e2e8f0;
      --gray-300: #cbd5e1;
      --gray-400: #94a3b8;
      --gray-600: #475569;
      --gray-800: #0f172a;
      --text-primary: #0f172a;
      --text-secondary: #475569;
      --border-radius: 14px;
      --shadow-sm: 0 2px 12px rgba(15,23,42,0.06);
      --shadow-md: 0 8px 24px rgba(15,23,42,0.08);
      --shadow-lg: 0 16px 42px rgba(15,23,42,0.12);
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
      color: var(--text-primary);
      min-height: 100vh;
      font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
      font-size: 14px;
      line-height: 1.6;
    }

    /* NAVBAR */
    .navbar {
      background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
      box-shadow: var(--shadow-md);
      border-bottom: 1px solid rgba(255,255,255,0.1);
      padding: 1rem 0;
    }

    .navbar-brand {
      font-weight: 800;
      font-size: 1.3rem;
      color: white !important;
      letter-spacing: -0.5px;
    }

    .navbar .btn-light {
      background: rgba(255,255,255,0.2);
      border: 1px solid rgba(255,255,255,0.3);
      color: white;
      font-weight: 600;
      transition: all 0.3s ease;
    }

    .navbar .btn-light:hover {
      background: rgba(255,255,255,0.3);
      border-color: rgba(255,255,255,0.5);
    }

    /* CARD SYSTEM */
    .card {
      border: none;
      border-radius: var(--border-radius);
      box-shadow: var(--shadow-md);
      background: white;
      transition: all 0.3s ease;
      overflow: hidden;
    }

    .card-glow:hover {
      transform: translateY(-4px);
      box-shadow: var(--shadow-lg);
    }

    .card-header {
      background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
      color: white;
      border: none;
      padding: 1rem 1.5rem;
      font-weight: 700;
      letter-spacing: 0.5px;
    }

    .card-body {
      padding: 1.5rem;
    }

    /* HERO CARD */
    .hero-card {
      background: linear-gradient(135deg, rgba(29,78,216,0.08) 0%, rgba(14,165,233,0.06) 100%);
      border: 1px solid rgba(29,78,216,0.12);
    }

    .hero-card .card-body {
      align-items: center;
    }

    .hero-card img {
      border: 3px solid var(--primary);
      width: 100px;
      height: 100px;
      object-fit: cover;
      box-shadow: var(--shadow-md);
    }

    /* SUMMARY CARDS */
    .summary-card {
      background: white;
      border: 1px solid var(--gray-200);
      border-radius: var(--border-radius);
      padding: 1.5rem;
      transition: all 0.3s ease;
      position: relative;
      overflow: hidden;
    }

    .summary-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 3px;
      background: linear-gradient(90deg, var(--primary), var(--accent));
      opacity: 0;
      transition: opacity 0.3s ease;
    }

    .summary-card:hover {
      border-color: var(--primary);
      box-shadow: var(--shadow-lg);
      transform: translateY(-2px);
    }

    .summary-card:hover::before {
      opacity: 1;
    }

    .summary-number {
      font-size: 2rem;
      font-weight: 800;
      background: linear-gradient(135deg, var(--primary), var(--accent));
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      margin: 0.5rem 0;
    }

    .summary-label {
      font-size: 0.85rem;
      color: var(--text-secondary);
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    /* SIDEBAR */
    .app-layout {
      display: flex;
      gap: 2rem;
      max-width: 1400px;
      margin: 0 auto;
      padding: 2rem;
      align-items: flex-start;
    }

    .sidebar {
      width: 240px;
      flex: 0 0 240px;
    }

    .sidebar-inner {
      position: sticky;
      top: 1rem;
    }

    .sidebar-brand {
      font-weight: 800;
      color: var(--text-primary);
      font-size: 1.1rem;
      margin-bottom: 1.5rem;
      padding: 0.5rem 0;
      letter-spacing: -0.3px;
    }

    .sidebar .nav-link {
      color: var(--text-secondary);
      padding: 0.9rem 1.2rem;
      border-radius: var(--border-radius);
      margin-bottom: 0.5rem;
      display: flex;
      align-items: center;
      gap: 0.8rem;
      font-weight: 600;
      transition: all 0.3s ease;
      border: 1px solid transparent;
      background: white;
      box-shadow: var(--shadow-sm);
    }

    .sidebar .nav-link .bi {
      font-size: 1.3rem;
      color: var(--primary);
      transition: all 0.3s ease;
    }

    .sidebar .nav-link:hover,
    .sidebar .nav-link.active {
      background: linear-gradient(135deg, rgba(29,78,216,0.12) 0%, rgba(14,165,233,0.1) 100%);
      color: var(--primary);
      border-color: var(--primary);
      transform: translateX(4px);
    }

    .sidebar .nav-link.text-danger {
      color: var(--danger);
    }

    .sidebar .nav-link.text-danger .bi {
      color: var(--danger);
    }

    .sidebar .nav-link.text-danger:hover {
      background: rgba(239,68,68,0.08);
      border-color: var(--danger);
      color: var(--danger);
    }

    /* MAIN CONTENT */
    .main-content {
      flex: 1 1 auto;
      overflow: visible;
    }

    .main-section {
      animation: fadeIn 0.3s ease;
      display: none;
    }

    .main-section:not(.d-none) {
      display: block !important;
    }

    .main-section.d-none {
      display: none !important;
      visibility: hidden !important;
      height: 0 !important;
      overflow: hidden !important;
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(10px); }
      to { opacity: 1; transform: translateY(0); }
    }

    /* SECTIONS */
    .section-heading {
      font-size: 0.8rem;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 1px;
      color: var(--text-secondary);
      margin-bottom: 1rem;
    }

    /* BADGES */
    .badge {
      border-radius: 999px;
      padding: 0.5rem 0.9rem;
      font-weight: 600;
      font-size: 0.75rem;
      letter-spacing: 0.5px;
    }

    .badge-success { background: rgba(16,185,129,0.2); color: var(--success); }
    .badge-danger { background: rgba(239,68,68,0.2); color: var(--danger); }
    .badge-warning { background: rgba(245,158,11,0.2); color: var(--warning); }
    .badge-info { background: rgba(59,130,246,0.2); color: var(--info); }
    .badge-primary { background: rgba(229,50,56,0.2); color: var(--primary); }

    /* TABLES */
    .table {
      background: white;
      border-radius: var(--border-radius);
      overflow: hidden;
    }

    .table thead th {
      background: linear-gradient(135deg, rgba(29,78,216,0.08) 0%, rgba(14,165,233,0.08) 100%);
      border: none;
      color: var(--text-primary);
      font-weight: 700;
      padding: 1rem 1.2rem;
    }

    .table tbody tr:hover {
      background: var(--gray-100);
    }

    .table tbody td {
      padding: 1rem 1.2rem;
      border-color: var(--gray-200);
    }

    /* BUTTONS */
    .btn-primary {
      background: linear-gradient(135deg, var(--primary), var(--primary-dark));
      border: none;
      color: white;
      font-weight: 700;
    }

    .btn-primary:hover {
      background: linear-gradient(135deg, var(--primary-dark), #153e7a);
      transform: translateY(-2px);
      box-shadow: var(--shadow-md);
    }

    .btn-success {
      background: linear-gradient(135deg, var(--success), #059669);
      border: none;
      color: white;
      font-weight: 700;
    }

    .btn-success:hover {
      background: linear-gradient(135deg, #059669, #047857);
      transform: translateY(-2px);
      box-shadow: var(--shadow-md);
    }

    .btn-secondary {
      background: var(--gray-600);
      border: none;
      color: white;
      font-weight: 600;
    }

    .btn-secondary:hover {
      background: var(--gray-800);
      transform: translateY(-2px);
    }

    .btn-outline-primary {
      border: 2px solid var(--primary);
      color: var(--primary);
      font-weight: 600;
    }

    .btn-outline-primary:hover {
      background: var(--primary);
      color: white;
    }

    .btn-outline-success {
      border: 2px solid var(--success);
      color: var(--success);
      font-weight: 600;
    }

    .btn-outline-success:hover {
      background: var(--success);
      color: white;
    }

    /* ALERTS */
    .alert {
      border: none;
      border-radius: var(--border-radius);
      font-weight: 500;
    }

    .alert-success {
      background: rgba(16,185,129,0.1);
      border-left: 4px solid var(--success);
      color: var(--success);
    }

    .alert-danger {
      background: rgba(239,68,68,0.1);
      border-left: 4px solid var(--danger);
      color: var(--danger);
    }

    .alert-info {
      background: rgba(59,130,246,0.1);
      border-left: 4px solid var(--info);
      color: var(--info);
    }

    .alert-light {
      background: var(--gray-100);
      border-left: 4px solid var(--gray-300);
      color: var(--text-secondary);
    }

    .alert-warning {
      background: rgba(245,158,11,0.1);
      border-left: 4px solid var(--warning);
      color: #92400e;
    }

    /* RESPONSIVE */
    @media (max-width: 991px) {
      .app-layout {
        flex-direction: column;
        padding: 1rem;
        gap: 1rem;
      }

      .sidebar {
        width: 100%;
        flex: 1 1 auto;
      }

      .sidebar-inner {
        display: flex;
        gap: 0.5rem;
        overflow-x: auto;
        padding-bottom: 1rem;
        position: relative;
        top: auto;
      }

      .sidebar-brand {
        display: none;
      }

      .sidebar .nav-link {
        white-space: nowrap;
      }
    }
  </style>

</head>
<body class="bg-light">

<nav class="navbar navbar-dark">
  <div class="container-fluid">
    <a class="navbar-brand text-white" href="#">Buyer Dashboard</a>
    <div>
      <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
        <a href="admin_dashboard.php" class="btn btn-warning btn-sm me-2">Admin</a>
      <?php endif; ?>
      <!--button type="button" class="btn btn-outline-light btn-sm me-2" data-section="section-payments">Payments</button-->
      <a href="logout.php" class="btn btn-light btn-sm">Logout</a>
    </div>
  </div>
</nav>

<div class="app-layout">
  <aside class="sidebar">
    <div class="sidebar-inner">
      <div class="sidebar-toggle" id="sidebarToggle">
        <span class="fw-semibold">Menu</span>
        <i class="bi bi-list"></i>
      </div>
      <h4 class="sidebar-brand">Marketplace</h4>
      <nav class="nav flex-column">
        <a class="nav-link" href="#" data-section="section-profile" title="Profile"><i class="bi bi-person-circle"></i><span class="text">Profile</span></a>
      <a class="nav-link active" href="#" data-section="section-dashboard" title="Dashboard"><i class="bi bi-speedometer2"></i><span class="text">Dashboard</span></a>
        <a class="nav-link" href="#" data-section="section-auctions" title="Auctions"><i class="bi bi-kanban"></i><span class="text">Auctions</span></a>

        <a class="nav-link" href="#" data-section="section-shipments" title="Shipments"><i class="bi bi-truck"></i><span class="text">Shipments</span></a>
        <!--a class="nav-link" href="#" data-section="section-profile" title="Profile"><i class="bi bi-person-circle"></i><span class="text">Profile</span></a-->
        <a class="nav-link text-danger" href="logout.php" title="Logout"><i class="bi bi-box-arrow-right"></i><span class="text">Logout</span></a>
      </nav>
    </div>
  </aside>

  <main class="main-content">
    <div class="container mt-4">
      <section id="section-dashboard" class="main-section">
        <div class="card mb-4 card-glow hero-card">
          <div class="card-body d-flex flex-column flex-md-row align-items-center gap-3 p-4">
            <img src="<?php echo $profileImage; ?>" alt="Profile" class="rounded-circle" style="width:100px;height:100px;object-fit:cover;">
            <div class="flex-fill">
              <h4 class="mb-1" style="color: var(--text-primary);">Welcome, <?php echo htmlspecialchars($userName); ?>! 🎯</h4>
              <p class="mb-2 text-muted">Manage your auctions, track payments, and monitor shipments all in one place.</p>
              <div class="d-flex gap-2 flex-wrap">
                <a href="auction_page.php" class="btn btn-primary btn-sm">
                  <i class="bi bi-search"></i> Browse Auctions
                </a>
                <button type="button" class="btn btn-outline-primary btn-sm" data-section="section-profile">
                  <i class="bi bi-person-circle"></i> Profile
                </button>
              </div>
            </div>
            <div class="text-end d-none d-md-block">
              <div class="small text-muted">Account</div>
              <strong style="color: var(--primary); font-size: 1.2rem;"><?php echo htmlspecialchars($userName); ?></strong>
            </div>
          </div>
        </div>

        <h5 class="section-heading mt-4 mb-3">⭐ Your Winning Auctions</h5>
        <div class="card mb-4 card-glow">
          <div class="card-header">
            <i class="bi bi-hammer"></i> Auction Wins Awaiting Payment
          </div>
          <div class="card-body">
            <?php if ($winnerItemsResult && mysqli_num_rows($winnerItemsResult) > 0): ?>
              <div class="row g-3">
                <?php while ($win = mysqli_fetch_assoc($winnerItemsResult)): ?>
                  <div class="col-12 col-md-6 col-lg-4">
                    <div class="p-3 summary-card">
                      <div class="d-flex justify-content-between align-items-start">
                        <div>
                          <div class="small text-muted">Item #<?php echo intval($win['item_id']); ?></div>
                          <h5 class="mb-1"><?php echo htmlspecialchars($win['title']); ?></h5>
                          <div class="text-success fw-bold">TZS <?php echo number_format($win['max_bid'], 2); ?></div>
                          <div class="small text-muted">Ended: <?php echo date('d/m/Y H:i', strtotime($win['deadline'])); ?></div>
                        </div>
                        <div class="text-end">
                          <?php
                            $statusLabel = 'Unpaid';
                            $badgeClass = 'bg-secondary';
                            if (!empty($win['payment_status'])) {
                              if ($win['payment_status'] === 'pending') {
                                $statusLabel = 'Pending';
                                $badgeClass = 'bg-warning text-dark';
                              } elseif ($win['payment_status'] === 'failed') {
                                $statusLabel = 'Failed';
                                $badgeClass = 'bg-danger';
                              }
                            }
                            echo '<div class="mb-2"><span class="badge ' . $badgeClass . '">' . htmlspecialchars($statusLabel) . '</span></div>';
                          ?>
                          <?php $payLink = !empty($win['transaction_id']) ? 'payments/payment.php?transaction_id=' . intval($win['transaction_id']) : 'payments/payment.php?item_id=' . intval($win['item_id']); ?>
                          <a href="<?php echo $payLink; ?>" class="btn btn-sm btn-primary">Pay Now</a>
                        </div>
                      </div>
                    </div>
                  </div>
                <?php endwhile; ?>
              </div>
            <?php else: ?>
              <div class="alert alert-light mb-0">No winning auctions are waiting for payment at the moment.</div>
            <?php endif; ?>
          </div>
        </div>

        <h5 class="section-heading mt-5 mb-3">📈 Your Recent Bid Activity</h5>
        <div class="card mb-4 card-glow">
          <div class="card-header">
            <i class="bi bi-graph-up"></i> Your Bid History
          </div>
          <div class="card-body">
            <?php if ($historyResult && mysqli_num_rows($historyResult) > 0): ?>
              <div class="row g-3">
                <?php 
                  $history_display_count = 0;
                  mysqli_data_seek($historyResult, 0);
                  while ($row = mysqli_fetch_assoc($historyResult)): 
                    if ($history_display_count >= 6) break;
                    $history_display_count++;
                ?>
                  <div class="col-12 col-md-6 col-lg-4">
                    <div class="p-3 summary-card" style="border-left: 3px solid var(--primary); transition: transform 0.25s ease;">
                      <div class="d-flex justify-content-between align-items-start mb-2">
                        <div class="small text-muted">Bid #<?php echo $row['bid_id']; ?></div>
                        <span class="badge bg-primary">Item #<?php echo $row['item_id']; ?></span>
                      </div>
                      <div class="fw-bold text-truncate" title="<?php echo htmlspecialchars($row['title']); ?>"><?php echo htmlspecialchars(substr($row['title'], 0, 40)); ?></div>
                      <div class="text-primary fw-bold mt-2" style="font-size: 1.1rem;">TZS <?php echo number_format($row['bid_amount'], 2); ?></div>
                      <div class="small text-muted mt-2">Status: <?php echo ucfirst($row['status']); ?></div>
                      <div class="small text-muted">Ends: <?php echo date('d/m/Y', strtotime($row['deadline'])); ?></div>
                      <a href="auction_detail.php?id=<?php echo $row['item_id']; ?>" class="btn btn-sm btn-outline-primary mt-2 w-100">View Auction</a>
                    </div>
                  </div>
                <?php endwhile; ?>
              </div>
            <?php else: ?>
              <div class="alert alert-light mb-0">You have not placed any bids yet. Browse auctions and place a bid to see them here!</div>
            <?php endif; ?>
          </div>
        </div>

        <h5 class="section-heading mt-5 mb-3">💳 Recent Payment History</h5>
        <div class="card mb-4 card-glow">
          <div class="card-header">
            <i class="bi bi-wallet2"></i> Your Payment Transactions
          </div>
          <div class="card-body">
            <?php
            if ($hasShipmentColumn) {
                $historyQueryDash = "SELECT t.transaction_id, t.item_id, i.title, t.amount, t.payment_status, t.payment_time, t.payment_method, t.payment_reference, t.created_at, t.shipment_id FROM transactions t JOIN items i ON t.item_id = i.item_id WHERE t.buyer_id='$user_id' AND t.payment_status IN ('completed','failed') ORDER BY t.created_at DESC LIMIT 6";
            } else {
                $historyQueryDash = "SELECT t.transaction_id, t.item_id, i.title, t.amount, t.payment_status, t.payment_time, t.payment_method, t.payment_reference, t.created_at, NULL AS shipment_id FROM transactions t JOIN items i ON t.item_id = i.item_id WHERE t.buyer_id='$user_id' AND t.payment_status IN ('completed','failed') ORDER BY t.created_at DESC LIMIT 6";
            }
            $historyPaymentsDash = mysqli_query($conn, $historyQueryDash);
            ?>
            <?php if ($historyPaymentsDash && mysqli_num_rows($historyPaymentsDash) > 0): ?>
              <div class="row g-3">
                <?php while ($row = mysqli_fetch_assoc($historyPaymentsDash)): ?>
                  <div class="col-12 col-md-6 col-lg-4">
                    <div class="p-3 summary-card" style="border-left: 3px solid var(--success); transition: transform 0.25s ease;">
                      <div class="d-flex justify-content-between align-items-start mb-2">
                        <div class="small text-muted">TX #<?php echo intval($row['transaction_id']); ?></div>
                        <span class="badge bg-success">Item #<?php echo intval($row['item_id']); ?></span>
                      </div>
                      <div class="fw-bold text-truncate" title="<?php echo htmlspecialchars($row['title']); ?>"><?php echo htmlspecialchars(substr($row['title'], 0, 40)); ?></div>
                      <div class="text-success fw-bold mt-2" style="font-size: 1.1rem;">TZS <?php echo number_format($row['amount'], 2); ?></div>
                      <div class="small text-muted mt-2">Method: <?php echo htmlspecialchars($row['payment_method'] ?: '-'); ?></div>
                      <div class="small text-muted">Date: <?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></div>
                      <?php $s = strtolower($row['payment_status']);
                        if ($s === 'completed') echo '<span class="badge bg-success mt-2">Completed</span>';
                        elseif ($s === 'failed') echo '<span class="badge bg-danger mt-2">Failed</span>';
                      ?>
                      <div class="mt-2">
                        <?php if (!empty($row['shipment_id'])): ?>
                          <a href="shipment_tracking.php?id=<?php echo intval($row['shipment_id']); ?>" class="btn btn-sm btn-outline-primary w-100">Track Shipment</a>
                        <?php else: ?>
                          <a href="payments/export_payments.php?transaction_id=<?php echo intval($row['transaction_id']); ?>" class="btn btn-sm btn-outline-success w-100">Get Receipt</a>
                        <?php endif; ?>
                      </div>
                    </div>
                  </div>
                <?php endwhile; ?>
              </div>
            <?php else: ?>
              <div class="alert alert-light mb-0">No completed payments yet. When you pay for an item, it will appear here!</div>
            <?php endif; ?>
          </div>
        </div>
      </section>

      <section id="section-auctions" class="main-section d-none">
        <div class="card mb-4 card-glow">
          <div class="card-header">
            <i class="bi bi-kanban"></i> Available Auctions
          </div>
          <div class="card-body">
            <?php if ($availableResult && mysqli_num_rows($availableResult) > 0): ?>
              <div class="row g-3">
                <?php while ($row = mysqli_fetch_assoc($availableResult)): ?>
                  <div class="col-12 col-md-6 col-lg-4">
                    <div class="p-3 summary-card">
                      <div class="d-flex justify-content-between">
                        <div>
                          <div class="small text-muted">Item #<?php echo $row['item_id']; ?></div>
                          <h5 class="mb-1"><?php echo htmlspecialchars($row['title']); ?></h5>
                          <div class="small text-muted">Seller: <?php echo intval($row['seller_id']); ?></div>
                        </div>
                        <div class="text-end">
                          <div class="fw-bold">TZS <?php echo number_format($row['starting_price'],2); ?></div>
                          <a href="auction_detail.php?id=<?php echo $row['item_id']; ?>" class="btn btn-sm btn-primary mt-2">View & Bid</a>
                        </div>
                      </div>
                    </div>
                  </div>
                <?php endwhile; ?>
              </div>
            <?php else: ?>
              <div class="alert alert-light mb-0">No auctions available right now.</div>
            <?php endif; ?>
          </div>
        </div>
      </section>





      <section id="section-shipments" class="main-section d-none">
        <div class="card mb-4">
          <div class="card-header">
            <i class="bi bi-truck"></i> My Shipments & Deliveries
          </div>
          <div class="card-body">
            <?php if (!empty($shipments)): ?>
              <div class="table-responsive">
                <table class="table table-hover align-middle">
                  <thead class="table-primary">
                    <tr>
                      <th>Shipment</th>
                      <th>Carrier / Tracking</th>
                      <th>Driver</th>
                      <th>Route</th>
                      <th>ETA</th>
                      <th>Status</th>
                      <th>Action</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($shipments as $ship): ?>
                      <tr>
                        <td>
                          <div class="fw-semibold">#<?php echo $ship['id']; ?></div>
                          <div class="small text-muted"><?php echo htmlspecialchars($ship['seller_name'] ?? 'Unknown'); ?></div>
                        </td>
                        <td>
                          <?php echo htmlspecialchars($ship['carrier_name'] ?: 'TBA'); ?><br>
                          <span class="small text-muted"><?php echo htmlspecialchars($ship['tracking_number'] ?: 'Pending'); ?></span>
                        </td>
                        <td><?php echo htmlspecialchars($ship['driver_name'] ?: 'Unassigned'); ?></td>
                        <td>
                          <div class="small text-muted"><?php echo htmlspecialchars(substr($ship['route_details'] ?? 'Seller → Buyer', 0, 80)); ?></div>
                          <div class="small text-muted">Pickup: <?php echo htmlspecialchars($ship['pickup_point'] ?: 'Seller'); ?></div>
                        </td>
                        <td><?php echo htmlspecialchars($ship['estimated_delivery_date'] ?: 'TBD'); ?><br>
                          <span class="small text-muted"><?php echo !empty($ship['distance_km']) ? htmlspecialchars($ship['distance_km']) . ' km' : ''; ?></span>
                        </td>
                        <td>
                          <span class="badge <?php echo $ship['status'] === 'DELIVERED' ? 'bg-success' : ($ship['status'] === 'IN_TRANSIT' ? 'bg-info' : ($ship['status'] === 'PICKED_UP' ? 'bg-warning' : 'bg-secondary')); ?>"><?php echo $ship['status']; ?></span>
                        </td>
                        <td><a href="public/shipments_ui.php?id=<?php echo $ship['id']; ?>" class="btn btn-sm btn-outline-primary">Track</a></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php else: ?>
              <div class="alert alert-light">No shipments yet. Complete a payment to create a shipment.</div>
            <?php endif; ?>
          </div>
        </div>
      </section>

      <section id="section-profile" class="main-section d-none">
        <div class="card mb-4 card-glow">
          <div class="card-header">
            <i class="bi bi-person-circle"></i> Profile Overview
          </div>
          <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row align-items-center gap-4">
              <img src="<?php echo $profileImage; ?>" alt="Profile" class="rounded-circle" style="width:110px;height:110px;object-fit:cover;">
              <div class="flex-fill">
                <h5 class="mb-2"><?php echo htmlspecialchars($userName); ?></h5>
                <p class="text-muted mb-3">Here are your buyer profile details. Use Edit Profile to update your name, email, password, or avatar.</p>
                <div class="d-flex gap-2 flex-wrap">
                  <a href="edit_profile.php" class="btn btn-primary btn-sm"><i class="bi bi-pencil-square"></i> Edit Profile</a>
                  <a href="auction_page.php" class="btn btn-outline-primary btn-sm"><i class="bi bi-search"></i> Browse Auctions</a>
                </div>
              </div>
            </div>
            <div class="row mt-4 g-3">
              <div class="col-12 col-md-6">
                <div class="p-3 summary-card">
                  <div class="small text-muted">Full Name</div>
                  <div class="fw-bold"><?php echo htmlspecialchars($userName); ?></div>
                </div>
              </div>
              <div class="col-12 col-md-6">
                <div class="p-3 summary-card">
                  <div class="small text-muted">Email Address</div>
                  <div class="fw-bold"><?php echo htmlspecialchars($userEmail); ?></div>
                </div>
              </div>
              <div class="col-12 col-md-6">
                <div class="p-3 summary-card">
                  <div class="small text-muted">Account Role</div>
                  <div class="fw-bold text-uppercase"><?php echo htmlspecialchars($userRole); ?></div>
                </div>
              </div>
              <div class="col-12 col-md-6">
                <div class="p-3 summary-card">
                  <div class="small text-muted">Account Status</div>
                  <div class="fw-bold text-capitalize"><?php echo htmlspecialchars($userStatus); ?></div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
    </div>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Global section state management
  let currentSection = 'section-dashboard';

  function showSection(sectionId) {
    // Hide all sections completely
    document.querySelectorAll('.main-section').forEach(function(section) {
      section.style.display = 'none';
      section.classList.add('d-none');
    });

    // Show only the selected section
    var section = document.getElementById(sectionId);
    if (section) {
      section.style.display = 'block';
      section.classList.remove('d-none');
    }

    // Update sidebar active state
    document.querySelectorAll('.sidebar .nav-link').forEach(function(link) {
      if (link.dataset.section === sectionId) {
        link.classList.add('active');
      } else {
        link.classList.remove('active');
      }
    });

    // Update current section
    currentSection = sectionId;

    // Scroll to top
    document.querySelector('.main-content').scrollTop = 0;
    window.scrollTo(0, 0);

    // Close any open dropdowns/modals
    var openDropdowns = document.querySelectorAll('.dropdown-menu.show');
    openDropdowns.forEach(function(dropdown) {
      dropdown.classList.remove('show');
    });
  }

  // Event listeners
  document.getElementById('sidebarToggle')?.addEventListener('click', function() {
    document.querySelector('.app-layout')?.classList.toggle('sidebar-collapsed');
  });

  // Sidebar navigation
  document.querySelectorAll('.sidebar .nav-link[data-section]').forEach(function(link) {
    link.addEventListener('click', function(event) {
      event.preventDefault();
      showSection(this.dataset.section);
    });
  });

  // Button actions with data-section
  document.querySelectorAll('[data-section]:not(.nav-link)').forEach(function(button) {
    button.addEventListener('click', function(event) {
      event.preventDefault();
      showSection(this.dataset.section);
    });
  });

  // Initialize with dashboard section
  document.addEventListener('DOMContentLoaded', function() {
    showSection('section-dashboard');

    // Set initial active state
    var dashboardLink = document.querySelector('.sidebar .nav-link[data-section="section-dashboard"]');
    if (dashboardLink) {
      dashboardLink.classList.add('active');
    }
  });

  // Ensure no section is visible on page load except dashboard
  window.addEventListener('load', function() {
    showSection(currentSection);
  });

  var tooltipTriggerList = [].slice.call(document.querySelectorAll('.sidebar .nav-link'));
  tooltipTriggerList.forEach(function (el) {
    new bootstrap.Tooltip(el);
  });
</script>
</body>
</html>
