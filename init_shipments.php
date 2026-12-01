<?php
/**
 * Shipment System Initialization
 * Run this once to set up the shipment tables
 */

if (!isset($_SESSION)) session_start();

require_once __DIR__ . '/db_connector.php';

$init_log = [];

// Create shipments table
$sql1 = "CREATE TABLE IF NOT EXISTS `shipments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` BIGINT UNSIGNED NOT NULL,
  `seller_id` BIGINT UNSIGNED NOT NULL,
  `buyer_id` BIGINT UNSIGNED NOT NULL,
  `pickup_address` TEXT,
  `delivery_address` TEXT,
  `carrier_name` VARCHAR(191) DEFAULT NULL,
  `tracking_number` VARCHAR(191) DEFAULT NULL,
  `shipping_option` VARCHAR(50) NOT NULL DEFAULT 'seller_arranged',
  `cost` DECIMAL(10,2) DEFAULT 0.00,
  `estimated_delivery_date` DATE DEFAULT NULL,
  `status` VARCHAR(30) NOT NULL DEFAULT 'CREATED',
  `meta` JSON DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX (`order_id`),
  INDEX (`buyer_id`),
  INDEX (`seller_id`),
  INDEX (`status`)
)";

if (mysqli_query($conn, $sql1)) {
    $init_log[] = '✓ Created shipments table';
} else {
    $init_log[] = '! Shipments table exists or error: ' . mysqli_error($conn);
}

// Create shipment_events table
$sql2 = "CREATE TABLE IF NOT EXISTS `shipment_events` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `shipment_id` BIGINT UNSIGNED NOT NULL,
  `status` VARCHAR(30) NOT NULL,
  `note` TEXT DEFAULT NULL,
  `location` VARCHAR(255) DEFAULT NULL,
  `actor_id` BIGINT UNSIGNED DEFAULT NULL,
  `actor_type` VARCHAR(50) DEFAULT NULL,
  `meta` JSON DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX (`shipment_id`),
  CONSTRAINT `fk_shipment_events_shipment` FOREIGN KEY (`shipment_id`) REFERENCES `shipments` (`id`) ON DELETE CASCADE
)";

if (mysqli_query($conn, $sql2)) {
    $init_log[] = '✓ Created shipment_events table';
} else {
    $init_log[] = '! Shipment_events table exists or error: ' . mysqli_error($conn);
}

// Create pickup_points table
$sql3 = "CREATE TABLE IF NOT EXISTS `pickup_points` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(191) NOT NULL,
  `address` TEXT,
  `contact` VARCHAR(100) DEFAULT NULL,
  `open_hours` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
)";

if (mysqli_query($conn, $sql3)) {
    $init_log[] = '✓ Created pickup_points table';
} else {
    $init_log[] = '! Pickup_points table exists or error: ' . mysqli_error($conn);
}

// Create proof_of_delivery table
$sql4 = "CREATE TABLE IF NOT EXISTS `proof_of_delivery` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `shipment_id` BIGINT UNSIGNED NOT NULL,
  `photo_path` VARCHAR(255) DEFAULT NULL,
  `signature` TEXT DEFAULT NULL,
  `received_by` VARCHAR(191) DEFAULT NULL,
  `received_at` TIMESTAMP DEFAULT NULL,
  PRIMARY KEY (`id`),
  INDEX (`shipment_id`),
  CONSTRAINT `fk_pod_shipment` FOREIGN KEY (`shipment_id`) REFERENCES `shipments` (`id`) ON DELETE CASCADE
)";

if (mysqli_query($conn, $sql1)) {
    $init_log[] = '✓ Created proof_of_delivery table';
} else {
    $init_log[] = '! Proof_of_delivery table exists or error: ' . mysqli_error($conn);
}

// Add shipment_id to transactions table if not exists
$check_col = mysqli_query($conn, "SHOW COLUMNS FROM transactions LIKE 'shipment_id'");
if (!$check_col || mysqli_num_rows($check_col) === 0) {
    $sql5 = "ALTER TABLE transactions ADD COLUMN shipment_id BIGINT UNSIGNED DEFAULT NULL";
    if (mysqli_query($conn, $sql5)) {
        $init_log[] = '✓ Added shipment_id column to transactions table';
    } else {
        $init_log[] = '! Failed to add shipment_id column: ' . mysqli_error($conn);
    }
} else {
    $init_log[] = '✓ shipment_id column already exists in transactions table';
}

// Create uploads/pod directory if needed
if (!is_dir(__DIR__ . '/uploads/pod')) {
    mkdir(__DIR__ . '/uploads/pod', 0755, true);
    $init_log[] = '✓ Created uploads/pod directory';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Shipment System Initialization</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
  <div class="card">
    <div class="card-header bg-primary text-white">
      <h5 class="mb-0">Shipment System Initialization</h5>
    </div>
    <div class="card-body">
      <h6>Setup Complete!</h6>
      <div class="alert alert-success">
        <?php foreach ($init_log as $msg): ?>
          <div><?php echo htmlspecialchars($msg); ?></div>
        <?php endforeach; ?>
      </div>
      
      <p class="mt-4">Your shipment system is now ready. Here's what's been set up:</p>
      <ul>
        <li><strong>shipments</strong> table - Stores shipment information</li>
        <li><strong>shipment_events</strong> table - Tracks shipment status updates</li>
        <li><strong>pickup_points</strong> table - Manages pickup locations</li>
        <li><strong>proof_of_delivery</strong> table - Stores delivery confirmation</li>
        <li><strong>shipment_id</strong> column in transactions table</li>
        <li><strong>uploads/pod</strong> directory for proof of delivery files</li>
      </ul>
      
      <hr>
      
      <h6>Next Steps:</h6>
      <ol>
        <li>Buyers can now place payments and automatically generate shipments</li>
        <li>Sellers will see pending shipments in their dashboard</li>
        <li>Sellers can update shipment status as it moves</li>
        <li>Buyers can track their shipments in real-time</li>
      </ol>
      
      <div class="mt-4">
        <a href="buyer_dashboard.php" class="btn btn-primary me-2">Go to Buyer Dashboard</a>
        <a href="seller_dashboard.php" class="btn btn-warning me-2">Go to Seller Dashboard</a>
        <a href="index.php" class="btn btn-outline-primary">Back to Home</a>
      </div>
    </div>
  </div>
</div>
</body>
</html>
