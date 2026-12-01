<?php
session_start();
include 'db_connector.php';
include 'api/config.php';
include 'api/shipment_helper.php';

// make sure is seller only can access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'seller') {
    header("Location: login.php");
    exit();
}

$seller_id = intval($_SESSION['user_id']);
$hasShipmentColumn = false;
$shipmentColumnCheck = mysqli_query($conn, "SHOW COLUMNS FROM transactions LIKE 'shipment_id'");
if ($shipmentColumnCheck && mysqli_num_rows($shipmentColumnCheck) > 0) {
    $hasShipmentColumn = true;
}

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

$profileImage = getProfileImageUrl($seller_id, $_SESSION['profile_picture'] ?? null);
$userName = !empty($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Seller';
$userEmail = '';
$userRole = 'seller';
$userStatus = 'active';

$userResult = mysqli_query($conn, "SELECT name, email, role, status FROM users WHERE id='$seller_id' LIMIT 1");
if ($userResult && mysqli_num_rows($userResult) > 0) {
    $userData = mysqli_fetch_assoc($userResult);
    if (!empty($userData['name'])) {
        $userName = $userData['name'];
    }
    $userEmail = $userData['email'];
    $userRole = $userData['role'];
    if (!empty($userData['status'])) {
        $userStatus = $userData['status'];
    }
}

// Seller items with current bid info
$sql_items = "SELECT i.item_id, i.title, i.description, i.starting_price, i.status, i.deadline,
                     COALESCE(MAX(b.bid_amount), i.starting_price) AS current_price,
                     COUNT(b.bid_id) AS total_bids
              FROM items i
              LEFT JOIN bids b ON i.item_id = b.item_id
              WHERE i.seller_id='$seller_id'
              GROUP BY i.item_id
              ORDER BY i.item_id DESC";
$itemResult = mysqli_query($conn, $sql_items);

// Seller bid activity (bids on seller's items)
$hasCreatedAt = false;
$createdAtCheck = mysqli_query($conn, "SHOW COLUMNS FROM bids LIKE 'created_at'");
if ($createdAtCheck && mysqli_num_rows($createdAtCheck) > 0) {
    $hasCreatedAt = true;
}

$bidFields = "b.bid_id, b.item_id, i.title AS item_title, b.bid_amount, u.name AS buyer_name, u.email AS buyer_email, i.status, i.deadline";
if ($hasCreatedAt) {
    $bidFields .= ", b.created_at";
}
$sql_bids = "SELECT $bidFields
             FROM bids b
             JOIN items i ON b.item_id = i.item_id
             JOIN users u ON b.buyer_id = u.id
             WHERE i.seller_id='$seller_id'
             ORDER BY " . ($hasCreatedAt ? "b.created_at DESC" : "b.bid_id DESC");
$bidResult = mysqli_query($conn, $sql_bids);

// Fetch payments received on seller's items
$shipmentSelect = $hasShipmentColumn ? 't.shipment_id,' : 'NULL AS shipment_id,';
$payments_received = mysqli_query($conn, "
  SELECT t.transaction_id, t.item_id, i.title, t.amount, t.payment_status, 
       t.payment_method, t.payment_reference, t.payment_time, t.created_at, $shipmentSelect
       u.name AS buyer_name, u.email AS buyer_email, u.id AS buyer_id
  FROM transactions t
  JOIN items i ON t.item_id = i.item_id
  JOIN users u ON t.buyer_id = u.id
  WHERE i.seller_id='$seller_id' AND t.payment_status IN ('completed','failed')
  ORDER BY t.created_at DESC
");

// Fetch pending shipments for this seller
$pending_shipments = [];
try {
    $pdo = get_db();
    $pending_shipments = get_seller_pending_shipments($pdo, $seller_id);
} catch (Exception $e) {
    $pending_shipments = [];
}
$item_count = $itemResult ? mysqli_num_rows($itemResult) : 0;
$payment_count = $payments_received ? mysqli_num_rows($payments_received) : 0;
$bid_count = $bidResult ? mysqli_num_rows($bidResult) : 0;
$shipment_count = count($pending_shipments);
if ($itemResult) mysqli_data_seek($itemResult, 0);
if ($payments_received) mysqli_data_seek($payments_received, 0);
if ($bidResult) mysqli_data_seek($bidResult, 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Seller Dashboard</title>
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

    .navbar .btn-outline-dark {
      background: rgba(255,255,255,0.1);
      border: 1px solid rgba(255,255,255,0.3);
      color: white;
      font-weight: 600;
      transition: all 0.3s ease;
    }

    .navbar .btn-outline-dark:hover {
      background: rgba(255,255,255,0.2);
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
    <a class="navbar-brand text-white" href="#">Seller Dashboard</a>
    <div>
      <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
        <a href="admin_dashboard.php" class="btn btn-warning btn-sm me-2">Admin</a>
      <?php endif; ?>
      <!--button type="button" class="btn btn-light btn-sm me-2" data-section="section-items">My Items</button-->
      <a href="logout.php" class="btn btn-outline-dark btn-sm">Logout</a>
    </div>
  </div>
</nav>

<div class="app-layout">
  <aside class="sidebar">
    <div class="sidebar-inner">
      <div class="sidebar-toggle" id="sidebarToggleSeller">
        <span class="fw-semibold">Menu</span>
        <i class="bi bi-list"></i>
      </div>
      <h4 class="sidebar-brand">Seller Panel</h4>
      <nav class="nav flex-column">
         <a class="nav-link" href="#" data-section="section-profile" title="Profile"><i class="bi bi-person-circle"></i><span class="text">Profile</span></a>
      <a class="nav-link active" href="#" data-section="section-dashboard" title="Dashboard"><i class="bi bi-speedometer2"></i><span class="text">Dashboard</span></a>
        <a class="nav-link" href="#" data-section="section-items" title="My Items"><i class="bi bi-box-seam"></i><span class="text">My Items</span></a>
        <a class="nav-link" href="#" data-section="section-payments" title="Payments"><i class="bi bi-wallet2"></i><span class="text">Payments</span></a>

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
          <div class="card-body d-flex align-items-center gap-3 p-4">
            <img src="<?php echo $profileImage; ?>" alt="Profile" class="rounded-circle" style="width:100px;height:100px;object-fit:cover;">
            <div class="flex-fill">
              <h4 class="mb-1" style="color: var(--text-primary);">Welcome, <?php echo htmlspecialchars($userName); ?>! 👋</h4>
              <p class="mb-2 text-muted">Track your auctions, manage payments, and monitor shipments all in one place.</p>
              <div class="mt-2 d-flex gap-2 flex-wrap">
                <button type="button" class="btn btn-primary btn-sm" data-section="section-profile">
                  <i class="bi bi-person-circle"></i> View Profile
                </button>
                <a href="add_item.php" class="btn btn-success btn-sm">
                  <i class="bi bi-plus-circle"></i> List New Item
                </a>
              </div>
            </div>
            <div class="ms-auto text-end d-none d-md-block">
              <div class="small text-muted">Seller ID</div>
              <strong style="color: var(--primary); font-size: 1.2rem;"><?php echo $seller_id; ?></strong>
            </div>
          </div>
        </div>

        <h5 class="section-heading mt-4 mb-3">📊 Quick Stats</h5>
        <div class="row g-3 mb-4">
          <div class="col-12 col-md-6 col-lg-3">
            <div class="summary-card">
              <div class="small text-muted summary-label">📦 Items Listed</div>
              <div class="summary-number"><?php echo $item_count; ?></div>
              <a href="#" class="btn btn-sm btn-outline-primary mt-3" data-section="section-items">View All</a>
            </div>
          </div>
          <div class="col-12 col-md-6 col-lg-3">
            <div class="summary-card">
              <div class="small text-muted summary-label">💳 Payments</div>
              <div class="summary-number"><?php echo $payment_count; ?></div>
              <a href="#" class="btn btn-sm btn-outline-primary mt-3" data-section="section-payments">View All</a>
            </div>
          </div>
          <div class="col-12 col-md-6 col-lg-3">
            <div class="summary-card">
              <div class="small text-muted summary-label">� Shipments</div>
              <div class="summary-number"><?php echo $shipment_count; ?></div>
              <a href="#" class="btn btn-sm btn-outline-primary mt-3" data-section="section-shipments">View All</a>
            </div>
          </div>
        </div>

        <h5 class="section-heading mt-5 mb-3">📈 Recent Bid Activity</h5>
        <div class="card mb-4 card-glow">
          <div class="card-header">
            <i class="bi bi-graph-up"></i> Bids Received on Your Items
          </div>
          <div class="card-body">
            <?php if ($bidResult && mysqli_num_rows($bidResult) > 0): ?>
              <div class="row g-3">
                <?php 
                  $bid_display_count = 0;
                  while ($row = mysqli_fetch_assoc($bidResult)):
                    if ($bid_display_count >= 6) break;
                    $bid_display_count++;
                ?>
                  <div class="col-12 col-md-6 col-lg-4">
                    <div class="p-3 summary-card" style="border-left: 3px solid var(--accent); transition: transform 0.25s ease;">
                      <div class="d-flex justify-content-between align-items-start mb-2">
                        <div class="small text-muted">Bid #<?php echo $row['bid_id']; ?></div>
                        <span class="badge bg-info">Item #<?php echo $row['item_id']; ?></span>
                      </div>
                      <div class="fw-bold text-truncate" title="<?php echo htmlspecialchars($row['item_title']); ?>"><?php echo htmlspecialchars(substr($row['item_title'], 0, 40)); ?></div>
                      <div class="text-muted small mt-2">From: <strong><?php echo htmlspecialchars($row['buyer_name']); ?></strong></div>
                      <div class="text-success fw-bold mt-2" style="font-size: 1.1rem;">TZS <?php echo number_format($row['bid_amount'], 2); ?></div>
                      <div class="small text-muted mt-1">Status: <?php echo ucfirst($row['status']); ?></div>
                      <a href="auction_detail.php?id=<?php echo $row['item_id']; ?>" class="btn btn-sm btn-outline-primary mt-2 w-100">View Item</a>
                    </div>
                  </div>
                <?php endwhile; ?>
              </div>
            <?php else: ?>
              <div class="alert alert-light mb-0">No bids have been placed on your items yet. When buyers bid, you'll see them here!</div>
            <?php endif; ?>
          </div>
        </div>
      </section>

      <section id="section-items" class="main-section d-none">
        <div class="card mb-4">
          <div class="card-header">
            <i class="bi bi-box-seam"></i> My Auction Items
          </div>
          <div class="card-body">
            <?php if ($itemResult && mysqli_num_rows($itemResult) > 0): ?>
              <div class="row g-3">
                <?php while ($row = mysqli_fetch_assoc($itemResult)): ?>
                  <div class="col-12 col-md-6 col-lg-4">
                    <div class="p-3 summary-card">
                      <div class="d-flex justify-content-between">
                        <div>
                          <div class="small text-muted">Item #<?php echo $row['item_id']; ?></div>
                          <h5 class="mb-1"><?php echo htmlspecialchars($row['title']); ?></h5>
                          <div class="small text-muted"><?php echo htmlspecialchars(substr($row['description'],0,100)); ?></div>
                          <div class="mt-2 small text-muted">Deadline: <?php echo htmlspecialchars($row['deadline']); ?></div>
                        </div>
                        <div class="text-end">
                          <div class="fw-bold">TZS <?php echo number_format($row['current_price'],2); ?></div>
                          <div class="small text-muted">Bids: <?php echo intval($row['total_bids']); ?></div>
                          <div class="mt-2"><a href="edit_item.php?id=<?php echo $row['item_id']; ?>" class="btn btn-sm btn-secondary">Edit</a></div>
                        </div>
                      </div>
                    </div>
                  </div>
                <?php endwhile; ?>
              </div>
            <?php else: ?>
              <div class="alert alert-light">You have not listed any items yet.</div>
            <?php endif; ?>
            <div class="mt-3"><a href="add_item.php" class="btn btn-success">Add New Item</a></div>
          </div>
        </div>
      </section>

      <section id="section-payments" class="main-section d-none">
        <div class="card mb-4">
          <div class="card-header">
            <i class="bi bi-wallet2"></i> Payments Received
          </div>
          <div class="card-body">
            <?php if ($payments_received && mysqli_num_rows($payments_received) > 0): ?>
              <?php 
              $completed_count = 0;
              $failed_count = 0;
              $total_amount = 0;
              
              mysqli_data_seek($payments_received, 0);
              while ($row = mysqli_fetch_assoc($payments_received)) {
                  if ($row['payment_status'] === 'completed') {
                      $completed_count++;
                      $total_amount += $row['amount'];
                  } elseif ($row['payment_status'] === 'failed') {
                      $failed_count++;
                  }
              }
              mysqli_data_seek($payments_received, 0);
              ?>

              <div class="row mb-3">
                <div class="col-md-4">
                  <div class="alert alert-success mb-0">
                    <strong><?php echo $completed_count; ?></strong> Completed Payments<br>
                    <span class="text-success">TZS <?php echo number_format($total_amount, 2); ?></span>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="alert alert-danger mb-0">
                    <strong><?php echo $failed_count; ?></strong> Failed Payments
                  </div>
                </div>
                <div class="col-md-4 text-end">
                  <a href="payments/export_payments.php?seller_id=1&all=1" class="btn btn-sm btn-outline-primary">Download All (CSV)</a>
                </div>
              </div>

              <div class="row g-3">
                <?php while ($row = mysqli_fetch_assoc($payments_received)): ?>
                  <div class="col-12 col-md-6 col-lg-4">
                    <div class="p-3 summary-card">
                      <div class="d-flex justify-content-between">
                        <div>
                          <div class="small text-muted">TX #<?php echo intval($row['transaction_id']); ?></div>
                          <div><strong><?php echo htmlspecialchars($row['buyer_name']); ?></strong></div>
                          <div class="small text-muted"><?php echo htmlspecialchars($row['buyer_email']); ?></div>
                          <div class="mt-1"><?php echo htmlspecialchars($row['title']); ?> (ID: <?php echo intval($row['item_id']); ?>)</div>
                          <div class="text-success fw-bold">TZS <?php echo number_format($row['amount'], 2); ?></div>
                        </div>
                        <div class="text-end">
                          <?php $s = strtolower($row['payment_status']);
                            if ($s === 'completed') echo '<span class="badge bg-success">Completed</span>';
                            elseif ($s === 'failed') echo '<span class="badge bg-danger">Failed</span>';
                            else echo '<span class="badge bg-secondary">'.htmlspecialchars(ucfirst($row['payment_status'])).'</span>';
                          ?>
                          <div class="small text-muted mt-2"><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></div>
                          <div class="mt-2">
                            <?php if (!empty($row['shipment_id'])): ?>
                              <a href="shipment_tracking.php?id=<?php echo intval($row['shipment_id']); ?>" class="btn btn-sm btn-outline-primary">Track</a>
                            <?php else: ?>
                              <a href="payments/export_payments.php?transaction_id=<?php echo intval($row['transaction_id']); ?>&seller_view=1" class="btn btn-sm btn-outline-success">Receipt</a>
                            <?php endif; ?>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                <?php endwhile; ?>
              </div>
            <?php else: ?>
              <div class="alert alert-info mb-0">
                <i class="fas fa-info-circle"></i> No payments have been received yet.
              </div>
            <?php endif; ?>
          </div>
        </div>
      </section>

      <section id="section-shipments" class="main-section d-none">
        <div class="card mb-4">
          <div class="card-header bg-danger text-white">Active Shipments In Progress</div>
          <div class="card-body">
            <?php if (!empty($pending_shipments)): ?>
              <div class="table-responsive">
                <table class="table table-hover align-middle">
                  <thead>
                    <tr>
                      <th>Shipment</th>
                      <th>Buyer</th>
                      <th>Carrier / Tracking</th>
                      <th>Driver</th>
                      <th>Transport</th>
                      <th>ETA</th>
                      <th>Status</th>
                      <th></th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($pending_shipments as $ship): ?>
                      <tr>
                        <td>
                          <div class="fw-semibold">#<?php echo $ship['id']; ?></div>
                          <div class="small text-muted">Item <?php echo htmlspecialchars($ship['order_id'] ?? $ship['order_id']); ?></div>
                        </td>
                        <td>
                          <div><?php echo htmlspecialchars($ship['buyer_name'] ?? 'Unknown'); ?></div>
                          <div class="small text-muted"><?php echo htmlspecialchars($ship['buyer_email'] ?? ''); ?></div>
                        </td>
                        <td>
                          <?php echo htmlspecialchars($ship['carrier_name'] ?: 'TBA'); ?><br>
                          <span class="small text-muted"><?php echo htmlspecialchars($ship['tracking_number'] ?: 'Pending'); ?></span>
                        </td>
                        <td><?php echo htmlspecialchars($ship['driver_name'] ?: 'Assign driver'); ?></td>
                        <td><?php echo htmlspecialchars($ship['transport_mode'] ?: 'Road'); ?></td>
                        <td><?php echo htmlspecialchars($ship['estimated_delivery_date'] ?: 'TBD'); ?></td>
                        <td><span class="badge <?php echo $ship['status'] === 'PICKED_UP' ? 'bg-warning' : ($ship['status'] === 'IN_TRANSIT' ? 'bg-info' : 'bg-secondary'); ?>"><?php echo $ship['status']; ?></span></td>
                        <td><a href="public/seller_shipments.php?id=<?php echo $ship['id']; ?>" class="btn btn-sm btn-outline-danger">Update</a></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php else: ?>
              <div class="alert alert-light">No pending shipments.</div>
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
                <p class="text-muted mb-3">Your seller profile details are shown below. Use Edit Profile to update your name, email, password, or avatar.</p>
              </div>
            </div>
            <div class="row mt-4">
              <div class="col-12 col-md-6">
                <div class="p-3 summary-card">
                  <div class="small text-muted">Full Name</div>
                  <div class="fw-bold"><?php echo htmlspecialchars($userName); ?></div>
                </div>
              </div>
              <div class="col-12 col-md-6 mt-3 mt-md-0">
                <div class="p-3 summary-card">
                  <div class="small text-muted">Email Address</div>
                  <div class="fw-bold"><?php echo htmlspecialchars($userEmail); ?></div>
                </div>
              </div>
              <div class="col-12 col-md-6 mt-3">
                <div class="p-3 summary-card">
                  <div class="small text-muted">Account Role</div>
                  <div class="fw-bold text-uppercase"><?php echo htmlspecialchars($userRole); ?></div>
                </div>
              </div>
              <div class="col-12 col-md-6 mt-3">
                <div class="p-3 summary-card">
                  <div class="small text-muted">Account Status</div>
                  <div class="fw-bold text-capitalize"><?php echo htmlspecialchars($userStatus); ?></div>
                </div>
              </div>
            </div>
            <div class="mt-4 d-flex flex-column flex-sm-row gap-2">
              <a href="edit_profile.php" class="btn btn-primary btn-sm"><i class="bi bi-pencil-square"></i> Edit Profile</a>
              <a href="add_item.php" class="btn btn-outline-success btn-sm"><i class="bi bi-plus-circle"></i> List New Item</a>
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
  document.getElementById('sidebarToggleSeller')?.addEventListener('click', function() {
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
