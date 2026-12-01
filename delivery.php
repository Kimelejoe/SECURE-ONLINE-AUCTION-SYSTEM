<?php
include 'db_connector.php';
session_start();

include 'api/config.php';
include 'api/shipment_helper.php';

// Hakikisha user ni Buyer
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'buyer') {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['item_id']) || empty(trim($_GET['item_id']))) {
    $errorMessage = 'Invalid request: item not specified.';
    $delivery = null;
    $transaction = null;
} else {
    $item_id = intval($_GET['item_id']);
    $buyer_id = intval($_SESSION['user_id']);
    $delivery = null;
    $transaction = null;

    // Tafuta transaction ya item husika
    $sql = "SELECT * FROM transactions WHERE item_id='$item_id' AND buyer_id='$buyer_id'";
    $result = mysqli_query($conn, $sql);
    if ($result && mysqli_num_rows($result) > 0) {
      $transaction = mysqli_fetch_assoc($result);
      if ($transaction) {
        $transaction_id = $transaction['transaction_id'];

        // If shipment system is available, try to show the new shipment record first.
        $hasShipmentColumn = false;
        $colCheck = mysqli_query($conn, "SHOW COLUMNS FROM transactions LIKE 'shipment_id'");
        if ($colCheck && mysqli_num_rows($colCheck) > 0) {
          $hasShipmentColumn = true;
        }

        if ($hasShipmentColumn && !empty($transaction['shipment_id'])) {
          try {
            $pdo = get_db();
            $shipment = get_shipment($pdo, intval($transaction['shipment_id']));
            if ($shipment) {
              $delivery = [
                'is_shipment' => true,
                'shipment' => $shipment,
              ];
            }
          } catch (Exception $e) {
            // ignore and fall back to legacy delivery
          }
        }

        if (!$delivery) {
          $sql_delivery = "SELECT * FROM delivery WHERE transaction_id='$transaction_id'";
          $result_delivery = mysqli_query($conn, $sql_delivery);
          if ($result_delivery && mysqli_num_rows($result_delivery) > 0) {
            $delivery = mysqli_fetch_assoc($result_delivery);
          }
        }
      }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Delivery Status</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="container">
    <h2>Delivery Tracking</h2>
    <?php if ($delivery) { ?>
      <p>Item ID: <?php echo $item_id; ?></p>
      <p>Transaction ID: <?php echo $transaction_id; ?></p>
      <?php if (!empty($delivery['is_shipment']) && !empty($delivery['shipment'])): ?>
        <p>Status: <?php echo htmlspecialchars($delivery['shipment']['status']); ?></p>
        <p>Shipment ID: <?php echo htmlspecialchars($delivery['shipment']['id']); ?></p>
        <p>Delivery Address: <?php echo nl2br(htmlspecialchars($delivery['shipment']['delivery_address'])); ?></p>
        <p>Created At: <?php echo htmlspecialchars($delivery['shipment']['created_at']); ?></p>
      <?php else: ?>
        <p>Status: <?php echo htmlspecialchars($delivery['status']); ?></p>
        <p>Last Updated: <?php echo htmlspecialchars($delivery['updated_at']); ?></p>
      <?php endif; ?>
    <?php } else { ?>
      <p>No delivery record found yet. Please check back later.</p>
    <?php } ?>
  </div>
</body>
</html>
