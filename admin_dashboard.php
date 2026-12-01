<?php
session_start();
include 'db_connector.php';

$statusColumnCheck = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'status'");
if ($statusColumnCheck && mysqli_num_rows($statusColumnCheck) === 0) {
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN status ENUM('pending','active','suspended') NOT NULL DEFAULT 'active'");
}

// Hakikisha ni admin pekee anaweza kufungua
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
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

$user_id = intval($_SESSION['user_id']);
$profileImage = getProfileImageUrl($user_id, $_SESSION['profile_picture'] ?? null);
$userName = !empty($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Admin';

$userCountResult = mysqli_query($conn, "SELECT COUNT(*) AS total_users, SUM(status='pending') AS pending_users, SUM(status='suspended') AS suspended_users FROM users");
$userCounts = mysqli_fetch_assoc($userCountResult);

$auctionCountResult = mysqli_query($conn, "SELECT
    COUNT(*) AS total_auctions,
    SUM(status IN ('open','active')) AS active_auctions,
    SUM(status='pending_payment') AS pending_payment_auctions,
    SUM(status='sold') AS sold_auctions,
    SUM(status='closed') AS closed_auctions
FROM items");
$auctionCounts = mysqli_fetch_assoc($auctionCountResult);

$paymentCounts = [
    'total_transactions' => 0,
    'pending_payment_transactions' => 0,
    'completed_payment_transactions' => 0,
    'failed_payment_transactions' => 0,
];
$transactionsTableCheck = mysqli_query($conn, "SHOW TABLES LIKE 'transactions'");
if ($transactionsTableCheck && mysqli_num_rows($transactionsTableCheck) > 0) {
    $paymentCountResult = mysqli_query($conn, "SELECT
        COUNT(*) AS total_transactions,
        SUM(payment_status='pending') AS pending_payment_transactions,
        SUM(payment_status='completed') AS completed_payment_transactions,
        SUM(payment_status='failed') AS failed_payment_transactions
    FROM transactions");
    if ($paymentCountResult) {
        $paymentCounts = mysqli_fetch_assoc($paymentCountResult);
    }
}

$userRoleCounts = [];
$roleResult = mysqli_query($conn, "SELECT role, COUNT(*) AS total FROM users GROUP BY role");
while ($roleResult && $row = mysqli_fetch_assoc($roleResult)) {
    $userRoleCounts[$row['role']] = intval($row['total']);
}

$auctionStatusCounts = [
    'active' => 0,
    'closed' => 0,
];
$statusResult = mysqli_query($conn, "SELECT status, COUNT(*) AS total FROM items GROUP BY status");
if ($statusResult) {
    while ($row = mysqli_fetch_assoc($statusResult)) {
        if (isset($auctionStatusCounts[$row['status']])) {
            $auctionStatusCounts[$row['status']] = intval($row['total']);
        }
    }
}

$transactionStatusCounts = [
    'pending' => 0,
    'completed' => 0,
    'failed' => 0,
];
$totalRevenue = 0;
$recentCompletedTransactions = [];
if ($transactionsTableCheck && mysqli_num_rows($transactionsTableCheck) > 0) {
    $paymentStatusResult = mysqli_query($conn, "SELECT payment_status, COUNT(*) AS total, SUM(amount) AS revenue FROM transactions GROUP BY payment_status");
    if ($paymentStatusResult) {
        while ($row = mysqli_fetch_assoc($paymentStatusResult)) {
            $status = $row['payment_status'];
            if ($status === 'successful' || $status === 'completed') {
                $transactionStatusCounts['completed'] = intval($row['total']);
                if (!empty($row['revenue'])) {
                    $totalRevenue = floatval($row['revenue']);
                }
            } elseif (isset($transactionStatusCounts[$status])) {
                $transactionStatusCounts[$status] = intval($row['total']);
            }
        }
    }
    $recentCompletedResult = mysqli_query($conn, "SELECT t.transaction_id, t.item_id, i.title, t.amount, t.payment_method, t.payment_time, u.name as buyer_name FROM transactions t JOIN items i ON t.item_id = i.item_id JOIN users u ON t.buyer_id = u.id WHERE t.payment_status IN ('successful','completed') ORDER BY t.payment_time DESC LIMIT 5");
    if ($recentCompletedResult) {
        while ($row = mysqli_fetch_assoc($recentCompletedResult)) {
            $recentCompletedTransactions[] = $row;
        }
    }
}

function renderStatusBadge($status) {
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
    } elseif ($status === 'pending') {
        $class = 'info text-dark';
    } elseif ($status === 'suspended') {
        $class = 'danger';
    }
    return "<span class='badge bg-" . $class . " text-uppercase'>" . htmlspecialchars(str_replace('_', ' ', $status)) . "</span>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard</title>
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
  <style>
    body.admin-dashboard {
      background: #f4f7fb;
      min-height: 100vh;
      color: #212529;
    }
    .navbar {
      background: #ffffff;
      border-bottom: 1px solid rgba(13, 110, 253, 0.12);
    }
    .admin-sidebar {
      background: linear-gradient(180deg, #0d6efd 0%, #6610f2 100%);
      color: #fff;
      min-height: 100vh;
      position: sticky;
      top: 0;
    }
    .admin-sidebar .p-4 {
      padding-top: 2rem;
    }
    .admin-sidebar .sidebar-heading {
      font-size: 0.78rem;
      letter-spacing: 0.15em;
      text-transform: uppercase;
      margin-bottom: 1.2rem;
      color: rgba(255, 255, 255, 0.92);
    }
    .admin-sidebar .nav-link {
      color: rgba(255, 255, 255, 0.94);
      border-radius: 0.95rem;
      padding: 0.9rem 1rem;
      transition: all 0.25s ease;
    }
    .admin-sidebar .nav-link:hover,
    .admin-sidebar .nav-link.active {
      background: rgba(255, 255, 255, 0.16);
      color: #fff;
      text-decoration: none;
    }
    .dashboard-main {
      background: transparent;
    }
    .dashboard-top-bar {
      background: #ffffff;
      border-radius: 1.5rem;
      box-shadow: 0 24px 60px rgba(15, 23, 42, 0.08);
      border: none;
      padding: 1.75rem;
    }
    .metric-card {
      border: none;
      border-radius: 1.4rem;
      box-shadow: 0 24px 45px rgba(15, 23, 42, 0.06);
      background: #fff;
      transition: transform 0.25s ease, box-shadow 0.25s ease;
    }
    .metric-card:hover {
      transform: translateY(-4px);
      box-shadow: 0 28px 55px rgba(15, 23, 42, 0.08);
    }
    .metric-icon {
      width: 56px;
      height: 56px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border-radius: 16px;
      background: rgba(13, 110, 253, 0.14);
      color: #0d6efd;
      font-size: 1.35rem;
    }
    .section-card {
      border: none;
      border-radius: 1.4rem;
      background: #ffffff;
      box-shadow: 0 20px 45px rgba(15, 23, 42, 0.05);
    }
    .section-card .card-header {
      background: transparent;
      border-bottom: none;
      color: #212529;
      font-weight: 700;
      padding-bottom: 0.75rem;
    }
    .section-card .table {
      border-collapse: separate;
      border-spacing: 0;
    }
    .section-card .table thead th {
      border-bottom: 1px solid rgba(13, 110, 253, 0.12);
      background: #f8f9ff;
    }
    .section-card .table tbody tr:hover {
      background: rgba(13, 110, 253, 0.05);
    }
    .budget-pill {
      border-radius: 999px;
      padding: 0.35rem 0.9rem;
      font-size: 0.86rem;
      letter-spacing: 0.04em;
    }
    .dashboard-actions a {
      margin-bottom: 0.5rem;
    }
    .overview-text {
      color: #6c757d;
    }
    .table-responsive {
      overflow-x: auto;
    }
    .list-group-item {
      border: none;
      padding: 1rem 1.15rem;
    }
    .card-header.bg-secondary {
      background: #eef2ff !important;
      color: #0d6efd !important;
    }
    .card-header.bg-primary {
      background: #e7f1ff !important;
      color: #0d6efd !important;
    }
    .card-header.bg-success {
      background: #defff1 !important;
      color: #198754 !important;
    }
    .card-header.bg-info {
      background: #e8f2ff !important;
      color: #0d6efd !important;
    }
    .btn-outline-secondary {
      color: #495057;
      border-color: #ced4da;
    }
    .btn-outline-secondary:hover {
      background: #eef2ff;
      color: #0d6efd;
      border-color: #0d6efd;
    }
    @media (max-width: 991px) {
      .admin-sidebar {
        min-height: auto;
      }
      .dashboard-main {
        padding-top: 1rem;
      }
      .dashboard-actions {
        display: flex;
        flex-wrap: wrap;
      }
    }
    @media (max-width: 767px) {
      .admin-sidebar {
        padding-bottom: 1rem;
      }
      .metric-card,
      .section-card {
        border-radius: 1.2rem;
      }
      .dashboard-top-bar {
        padding: 1.5rem;
      }
    }
  </style>
</head>
<body class="admin-dashboard">

  <!-- Navbar -->
  <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
    <div class="container-fluid">
      <a class="navbar-brand fw-semibold text-primary" href="#">Admin Dashboard</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarAdminContent" aria-controls="navbarAdminContent" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse justify-content-end" id="navbarAdminContent">
        <div class="d-flex align-items-center gap-3">
          <span class="text-muted small">Signed in as <?php echo htmlspecialchars($userName); ?></span>
          <a href="logout.php" class="btn btn-sm btn-outline-primary">Logout</a>
        </div>
      </div>
    </div>
  </nav>

  <div class="container-fluid">
    <div class="row">
      <!-- Sidebar -->
      <div class="col-lg-2 p-0 admin-sidebar">
        <div class="p-4">
          <div class="sidebar-heading">Admin Panel</div>
          <ul class="nav nav-pills flex-column gap-1">
            <li class="nav-item"><a class="nav-link active" href="admin_dashboard.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
            <li class="nav-item"><a class="nav-link" href="manage_users.php"><i class="bi bi-people-fill me-2"></i>Manage Users</a></li>
            <li class="nav-item"><a class="nav-link" href="manage_auctions.php"><i class="bi bi-box-seam me-2"></i>Manage Auctions</a></li>
            <li class="nav-item"><a class="nav-link" href="payments/admin_payments.php"><i class="bi bi-wallet2 me-2"></i>Manage Payments</a></li>
            <li class="nav-item"><a class="nav-link" href="reports.php"><i class="bi bi-file-earmark-text me-2"></i>Reports</a></li>
            <li class="nav-item"><a class="nav-link" href="check_payments.php"><i class="bi bi-graph-up me-2"></i>Payment Monitoring</a></li>
            <li class="nav-item"><a class="nav-link" href="audit_report.php"><i class="bi bi-journal-text me-2"></i>Audit Report</a></li>
          </ul>
        </div>
      </div>

      <!-- Main Content -->
      <div class="col-lg-10 p-4 dashboard-main">
        <div class="card mb-4 section-card dashboard-top-bar">
          <div class="card-body d-flex align-items-center gap-3 flex-column flex-md-row">
            <img src="<?php echo $profileImage; ?>" alt="Admin Profile" class="rounded-circle border border-3 border-primary" style="width:96px;height:96px;object-fit:cover;">
            <div>
              <h4 class="mb-1">Welcome back, <?php echo htmlspecialchars($userName); ?></h4>
              <p class="mb-0 overview-text">Here is the latest overview of users, auctions, and payments.</p>
            </div>
            <div class="ms-auto text-end dashboard-actions">
              <a href="edit_profile.php" class="btn btn-sm btn-outline-primary me-2">Edit Profile</a>
              <a href="manage_users.php" class="btn btn-sm btn-outline-secondary me-2">Manage Users</a>
              <a href="manage_auctions.php" class="btn btn-sm btn-outline-success">Manage Auctions</a>
            </div>
          </div>
        </div>

        <div class="row g-4 mb-4">
          <div class="col-sm-6 col-xl-3">
            <div class="card metric-card p-3 h-100">
              <div class="d-flex align-items-start gap-3">
                <span class="metric-icon bg-primary text-white"><i class="bi bi-people-fill"></i></span>
                <div>
                  <h6 class="text-uppercase text-muted mb-2">Users</h6>
                  <h3 class="mb-1"><?php echo intval($userCounts['total_users']); ?></h3>
                  <p class="mb-0 text-muted small">Pending: <?php echo intval($userCounts['pending_users']); ?> · Suspended: <?php echo intval($userCounts['suspended_users']); ?></p>
                </div>
              </div>
            </div>
          </div>
          <div class="col-sm-6 col-xl-3">
            <div class="card metric-card p-3 h-100">
              <div class="d-flex align-items-start gap-3">
                <span class="metric-icon bg-success text-white"><i class="bi bi-gem"></i></span>
                <div>
                  <h6 class="text-uppercase text-muted mb-2">Auctions</h6>
                  <h3 class="mb-1"><?php echo intval($auctionCounts['total_auctions']); ?></h3>
                  <p class="mb-0 text-muted small">Active: <?php echo intval($auctionCounts['active_auctions']); ?></p>
                </div>
              </div>
            </div>
          </div>
          <div class="col-sm-6 col-xl-3">
            <div class="card metric-card p-3 h-100">
              <div class="d-flex align-items-start gap-3">
                <span class="metric-icon bg-warning text-white"><i class="bi bi-clock-history"></i></span>
                <div>
                  <h6 class="text-uppercase text-muted mb-2">Pending Payment</h6>
                  <h3 class="mb-1"><?php echo intval($paymentCounts['pending_payment_transactions']); ?></h3>
                  <p class="mb-0 text-muted small">Awaiting buyer payment</p>
                </div>
              </div>
            </div>
          </div>
          <div class="col-sm-6 col-xl-3">
            <div class="card metric-card p-3 h-100">
              <div class="d-flex align-items-start gap-3">
                <span class="metric-icon bg-info text-white"><i class="bi bi-currency-dollar"></i></span>
                <div>
                  <h6 class="text-uppercase text-muted mb-2">Completed Payments</h6>
                  <h3 class="mb-1"><?php echo intval($paymentCounts['completed_payment_transactions']); ?></h3>
                  <p class="mb-0 text-muted small">Completed successfully</p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="row g-4 mb-4">
          <div class="col-md-4">
            <div class="card section-card p-3 h-100">
              <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                  <h5 class="fw-bold">Total Revenue</h5>
                  <p class="mb-0 text-muted">Completed payments only</p>
                </div>
                <span class="badge bg-success">TZS <?php echo number_format($totalRevenue, 2); ?></span>
              </div>
              <p class="mb-0">Completed payments: <?php echo intval($transactionStatusCounts['completed']); ?></p>
            </div>
          </div>
          <div class="col-md-4">
            <div class="card section-card p-3 h-100">
              <h5 class="fw-bold">Buyers</h5>
              <p class="display-6 mb-0"><?php echo intval($userRoleCounts['buyer'] ?? 0); ?></p>
              <p class="small text-muted mb-0">Active buyer accounts</p>
            </div>
          </div>
          <div class="col-md-4">
            <div class="card section-card p-3 h-100">
              <h5 class="fw-bold">Sellers</h5>
              <p class="display-6 mb-0"><?php echo intval($userRoleCounts['seller'] ?? 0); ?></p>
              <p class="small text-muted mb-0">Active seller accounts</p>
            </div>
          </div>
        </div>

        <div class="row g-3 mb-4">
          <div class="col-md-4">
            <div class="card section-card h-100">
              <div class="card-header bg-secondary text-white">Users by Role</div>
              <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                  <?php foreach ($userRoleCounts as $role => $count): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                      <?php echo htmlspecialchars(ucfirst($role)); ?>
                      <span class="badge bg-primary rounded-pill"><?php echo $count; ?></span>
                    </li>
                  <?php endforeach; ?>
                </ul>
              </div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="card section-card h-100">
              <div class="card-header bg-secondary text-white">Auctions by Status</div>
              <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                  <?php foreach ($auctionStatusCounts as $status => $count): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                      <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $status))); ?>
                      <span class="badge bg-success rounded-pill"><?php echo $count; ?></span>
                    </li>
                  <?php endforeach; ?>
                </ul>
              </div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="card section-card h-100">
              <div class="card-header bg-secondary text-white">Payments by Status</div>
              <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                  <?php foreach ($transactionStatusCounts as $status => $count): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                      <?php echo htmlspecialchars(ucfirst($status)); ?>
                      <span class="badge bg-warning rounded-pill"><?php echo $count; ?></span>
                    </li>
                  <?php endforeach; ?>
                </ul>
              </div>
            </div>
          </div>
        </div>

        <!-- Recent Completed Payments -->
        <div class="row g-4 mb-4">
          <div class="col-12">
            <div class="card section-card h-100">
              <div class="card-header bg-info text-white">Recent Completed Payments</div>
              <div class="card-body">
                <?php if (count($recentCompletedTransactions) > 0): ?>
                  <div class="table-responsive">
                    <table class="table table-hover table-sm align-middle mb-0">
                      <thead>
                        <tr>
                          <th>Transaction ID</th>
                          <th>Item</th>
                          <th>Buyer</th>
                          <th>Amount</th>
                          <th>Method</th>
                          <th>Date/Time</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ($recentCompletedTransactions as $tx): ?>
                          <tr>
                            <td><?php echo htmlspecialchars($tx['transaction_id']); ?></td>
                            <td><?php echo htmlspecialchars(substr($tx['title'], 0, 30)); ?></td>
                            <td><?php echo htmlspecialchars($tx['buyer_name']); ?></td>
                            <td><strong>TZS <?php echo number_format($tx['amount'], 2); ?></strong></td>
                            <td><?php echo htmlspecialchars($tx['payment_method'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($tx['payment_time']); ?></td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>
                <?php else: ?>
                  <p class="text-muted mb-0">No completed payments yet.</p>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>

        <!-- Registered Users -->
        <div class="card mb-4 section-card">
          <div class="card-header bg-primary text-white">Registered Users</div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="table table-striped table-bordered mb-0">
                <thead class="table-primary">
                  <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $sql = "SELECT id, name, email, role, status FROM users";
                  $result = mysqli_query($conn, $sql);
                  while ($row = mysqli_fetch_assoc($result)) {
                      $statusBadge = renderStatusBadge($row['status'] ?? 'active');
                      echo "<tr>
                              <td>{$row['id']}</td>
                              <td>{$row['name']}</td>
                              <td>{$row['email']}</td>
                              <td>{$row['role']}</td>
                              <td>$statusBadge</td>
                              <td><a href='manage_users.php?action=suspend&id={$row['id']}' class='btn btn-sm btn-outline-danger'>Suspend</a></td>
                            </tr>";
                  }
                  ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Auction Items -->
        <div class="card mb-4 section-card">
          <div class="card-header bg-success text-white">Auction Items</div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="table table-hover table-bordered mb-0">
                <thead class="table-success">
                  <tr>
                    <th>Item ID</th>
                    <th>Title</th>
                    <th>Seller ID</th>
                    <th>Starting Price</th>
                    <th>Status</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $sql = "SELECT item_id, title, seller_id, starting_price, status FROM items";
                  $result = mysqli_query($conn, $sql);
                  while ($row = mysqli_fetch_assoc($result)) {
                      $badgeHtml = renderStatusBadge($row['status'] ?? 'closed');
                      echo "<tr>
                              <td>{$row['item_id']}</td>
                              <td>{$row['title']}</td>
                              <td>{$row['seller_id']}</td>
                              <td>{$row['starting_price']}</td>
                              <td>$badgeHtml</td>
                              <td><a href='manage_auctions.php?action=close&id={$row['item_id']}' class='btn btn-sm btn-outline-warning'>Close</a></td>
                            </tr>";
                  }
                  ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Bootstrap JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
