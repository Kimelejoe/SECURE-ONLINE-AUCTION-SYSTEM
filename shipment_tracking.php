<?php
session_start();
include 'db_connector.php';
include 'api/config.php';
include 'api/shipment_helper.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = intval($_SESSION['user_id']);
$role = $_SESSION['role'] ?? '';

$shipment_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$shipment_id) {
    header('Location: buyer_dashboard.php');
    exit();
}

$pdo = get_db();
$shipment = get_shipment($pdo, $shipment_id);
if (!$shipment) {
    header('HTTP/1.1 404 Not Found');
    echo 'Shipment not found';
    exit();
}

// Authorization: buyer, seller or admin
if ($role !== 'admin' && $shipment['buyer_id'] != $user_id && $shipment['seller_id'] != $user_id) {
    header('HTTP/1.1 403 Forbidden');
    echo 'Access denied';
    exit();
}

$events = get_shipment_events($pdo, $shipment_id);

?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Shipment Tracking #<?php echo intval($shipment['id']); ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-4">
  <h3>Shipment #<?php echo intval($shipment['id']); ?> Tracking</h3>
  <div class="card mb-3">
    <div class="card-body">
      <p><strong>Order/Item ID:</strong> <?php echo htmlspecialchars($shipment['order_id']); ?></p>
      <p><strong>Seller ID:</strong> <?php echo intval($shipment['seller_id']); ?></p>
      <p><strong>Buyer ID:</strong> <?php echo intval($shipment['buyer_id']); ?></p>
      <p><strong>Delivery Address:</strong> <?php echo nl2br(htmlspecialchars($shipment['delivery_address'])); ?></p>
      <p><strong>Carrier:</strong> <?php echo htmlspecialchars($shipment['carrier_name'] ?: 'N/A'); ?></p>
      <p><strong>Tracking Number:</strong> <?php echo htmlspecialchars($shipment['tracking_number'] ?: 'N/A'); ?></p>
      <p><strong>Current Status:</strong> <span class="badge bg-primary"><?php echo htmlspecialchars($shipment['status']); ?></span></p>
      <p><strong>Created:</strong> <?php echo htmlspecialchars($shipment['created_at']); ?></p>
    </div>
  </div>

  <div class="card mb-4">
    <div class="card-header">Shipment Events</div>
    <div class="card-body">
      <?php if (!empty($events)): ?>
        <ul class="list-group">
          <?php foreach ($events as $ev): ?>
            <li class="list-group-item">
              <strong><?php echo htmlspecialchars($ev['status']); ?></strong>
              <div class="small text-muted"><?php echo htmlspecialchars($ev['created_at']); ?></div>
              <?php if (!empty($ev['location'])): ?><div>Location: <?php echo htmlspecialchars($ev['location']); ?></div><?php endif; ?>
              <?php if (!empty($ev['note'])): ?><div>Note: <?php echo htmlspecialchars($ev['note']); ?></div><?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <div class="alert alert-info">No events recorded for this shipment yet.</div>
      <?php endif; ?>
    </div>
  </div>

  <a href="javascript:history.back()" class="btn btn-secondary">Back</a>
</div>
</body>
</html>