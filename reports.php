<?php
session_start();
include 'db_connector.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// User counts by role
$userCounts = [];
$result = mysqli_query($conn, "SELECT role, COUNT(*) AS total FROM users GROUP BY role");
while ($row = mysqli_fetch_assoc($result)) {
    $userCounts[$row['role']] = $row['total'];
}

// Auction counts by status
$auctionCounts = [];
$result = mysqli_query($conn, "SELECT status, COUNT(*) AS total FROM items GROUP BY status");
while ($row = mysqli_fetch_assoc($result)) {
    $auctionCounts[$row['status']] = $row['total'];
}

// Total bids and highest bid list
$totalBids = 0;
$result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM bids");
if ($row = mysqli_fetch_assoc($result)) {
    $totalBids = intval($row['total']);
}

$transactionCounts = [
    'pending' => 0,
    'completed' => 0,
    'failed' => 0,
];
$totalRevenue = 0;
$transactionsTableCheck = mysqli_query($conn, "SHOW TABLES LIKE 'transactions'");
if ($transactionsTableCheck && mysqli_num_rows($transactionsTableCheck) > 0) {
    $paymentStatusResult = mysqli_query($conn, "SELECT payment_status, COUNT(*) AS total, SUM(amount) AS revenue FROM transactions GROUP BY payment_status");
    while ($paymentStatusResult && $row = mysqli_fetch_assoc($paymentStatusResult)) {
        $transactionCounts[$row['payment_status']] = intval($row['total']);
        if ($row['payment_status'] === 'completed') {
            $totalRevenue = floatval($row['revenue']);
        }
    }
}

$topBids = mysqli_query($conn, "SELECT b.bid_id, b.bid_amount, i.title AS item_title, u.name AS buyer_name, i.status
                               FROM bids b
                               JOIN items i ON b.item_id = i.item_id
                               JOIN users u ON b.buyer_id = u.id
                               ORDER BY b.bid_amount DESC
                               LIMIT 10");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reports</title>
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
  <div class="row g-4 mb-4">
    <div class="col-md-3">
      <div class="card border-primary shadow-sm">
        <div class="card-body">
          <h5 class="card-title">Total Users</h5>
          <p class="card-text display-6 mb-0"><?php echo array_sum($userCounts); ?></p>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card border-success shadow-sm">
        <div class="card-body">
          <h5 class="card-title">Total Auctions</h5>
          <p class="card-text display-6 mb-0"><?php echo array_sum($auctionCounts); ?></p>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card border-warning shadow-sm">
        <div class="card-body">
          <h5 class="card-title">Total Bids</h5>
          <p class="card-text display-6 mb-0"><?php echo $totalBids; ?></p>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card border-info shadow-sm">
        <div class="card-body">
          <h5 class="card-title">Revenue</h5>
          <p class="card-text display-6 mb-0">TZS <?php echo number_format($totalRevenue, 2); ?></p>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-4 mb-4">
    <div class="col-md-4">
      <div class="card shadow-sm">
        <div class="card-header bg-secondary text-white">Users by Role</div>
        <div class="card-body p-0">
          <ul class="list-group list-group-flush">
            <?php foreach ($userCounts as $role => $count): ?>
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
      <div class="card shadow-sm">
        <div class="card-header bg-secondary text-white">Auctions by Status</div>
        <div class="card-body p-0">
          <ul class="list-group list-group-flush">
            <?php foreach ($auctionCounts as $status => $count): ?>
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
      <div class="card shadow-sm">
        <div class="card-header bg-secondary text-white">Payments by Status</div>
        <div class="card-body p-0">
          <ul class="list-group list-group-flush">
            <?php foreach ($transactionCounts as $status => $count): ?>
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

  <div class="row g-4 mb-4">
    <div class="col-md-6">
      <div class="card shadow-sm">
        <div class="card-header bg-dark text-white">Auction Status Breakdown</div>
        <div class="card-body">
          <?php foreach ($auctionCounts as $status => $count): ?>
            <div class="mb-3">
              <div class="d-flex justify-content-between">
                <span><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $status))); ?></span>
                <strong><?php echo $count; ?></strong>
              </div>
              <div class="progress mt-2" style="height: 8px;">
                <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo array_sum($auctionCounts) ? round(($count / array_sum($auctionCounts)) * 100, 1) : 0; ?>%;" aria-valuenow="<?php echo $count; ?>" aria-valuemin="0" aria-valuemax="<?php echo array_sum($auctionCounts); ?>"></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
    <div class="col-md-6">
      <div class="card shadow-sm">
        <div class="card-header bg-dark text-white">Payment Status Breakdown</div>
        <div class="card-body">
          <?php foreach ($transactionCounts as $status => $count): ?>
            <div class="mb-3">
              <div class="d-flex justify-content-between">
                <span><?php echo htmlspecialchars(ucfirst($status)); ?></span>
                <strong><?php echo $count; ?></strong>
              </div>
              <div class="progress mt-2" style="height: 8px;">
                <div class="progress-bar bg-warning" role="progressbar" style="width: <?php echo array_sum($transactionCounts) ? round(($count / array_sum($transactionCounts)) * 100, 1) : 0; ?>%;" aria-valuenow="<?php echo $count; ?>" aria-valuemin="0" aria-valuemax="<?php echo array_sum($transactionCounts); ?>"></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="card mb-4">
    <div class="card-header bg-info text-white">Top 10 Highest Bids</div>
    <div class="card-body">
      <table class="table table-hover table-bordered">
        <thead>
          <tr>
            <th>Bid ID</th>
            <th>Item</th>
            <th>Buyer</th>
            <th>Amount</th>
            <th>Item Status</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($row = mysqli_fetch_assoc($topBids)): ?>
            <tr>
              <td><?php echo $row['bid_id']; ?></td>
              <td><?php echo htmlspecialchars($row['item_title']); ?></td>
              <td><?php echo htmlspecialchars($row['buyer_name']); ?></td>
              <td><?php echo number_format($row['bid_amount'], 2); ?></td>
              <td><?php echo htmlspecialchars(ucfirst($row['status'])); ?></td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
  const usersRoleData = <?php echo json_encode(array_values($userCounts)); ?>;
  const usersRoleLabels = <?php echo json_encode(array_map('ucfirst', array_keys($userCounts))); ?>;
  const auctionStatusData = <?php echo json_encode(array_values($auctionCounts)); ?>;
  const auctionStatusLabels = <?php echo json_encode(array_map(function($status) { return ucfirst(str_replace('_', ' ', $status)); }, array_keys($auctionCounts))); ?>;
  const paymentStatusData = <?php echo json_encode(array_values($transactionCounts)); ?>;
  const paymentStatusLabels = <?php echo json_encode(array_map('ucfirst', array_keys($transactionCounts))); ?>;
  const topBids = <?php
      $bidLabels = [];
      $bidAmounts = [];
      mysqli_data_seek($topBids, 0);
      while ($row = mysqli_fetch_assoc($topBids)) {
          $bidLabels[] = htmlspecialchars($row['item_title'] . ' (' . $row['bid_id'] . ')');
          $bidAmounts[] = floatval($row['bid_amount']);
      }
      echo json_encode(['labels' => $bidLabels, 'amounts' => $bidAmounts]);
  ?>;

  new Chart(document.getElementById('usersRoleChart'), {
    type: 'doughnut',
    data: {
      labels: usersRoleLabels,
      datasets: [{
        data: usersRoleData,
        backgroundColor: ['#0d6efd', '#198754', '#ffc107', '#dc3545'],
        borderWidth: 1
      }]
    },
    options: {
      plugins: {
        legend: { position: 'bottom' },
        tooltip: { callbacks: { label: ctx => ctx.label + ': ' + ctx.formattedValue }}
      }
    }
  });

  new Chart(document.getElementById('auctionStatusChart'), {
    type: 'pie',
    data: {
      labels: auctionStatusLabels,
      datasets: [{
        data: auctionStatusData,
        backgroundColor: ['#0d6efd', '#198754', '#ffc107', '#6c757d', '#dc3545'],
        borderWidth: 1
      }]
    },
    options: {
      plugins: {
        legend: { position: 'bottom' },
        tooltip: { callbacks: { label: ctx => ctx.label + ': ' + ctx.formattedValue }}
      }
    }
  });

  new Chart(document.getElementById('paymentStatusChart'), {
    type: 'doughnut',
    data: {
      labels: paymentStatusLabels,
      datasets: [{
        data: paymentStatusData,
        backgroundColor: ['#ffc107', '#198754', '#dc3545'],
        borderWidth: 1
      }]
    },
    options: {
      plugins: {
        legend: { position: 'bottom' },
        tooltip: { callbacks: { label: ctx => ctx.label + ': ' + ctx.formattedValue }}
      }
    }
  });

  new Chart(document.getElementById('topBidsChart'), {
    type: 'bar',
    data: {
      labels: topBids.labels,
      datasets: [{
        label: 'Bid Amount',
        data: topBids.amounts,
        backgroundColor: 'rgba(13, 110, 253, 0.7)',
        borderColor: 'rgba(13, 110, 253, 1)',
        borderWidth: 1
      }]
    },
    options: {
      scales: {
        x: { ticks: { maxRotation: 45, minRotation: 0 }, title: { display: true, text: 'Item (Bid ID)' } },
        y: { beginAtZero: true, title: { display: true, text: 'Amount (TZS)' } }
      },
      plugins: {
        legend: { display: false },
        tooltip: { callbacks: { label: ctx => 'TZS ' + ctx.formattedValue }}
      }
    }
  });
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
