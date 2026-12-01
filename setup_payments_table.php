<?php
/**
 * Setup script to create payments table if it doesn't exist
 * Run once to initialize the payments table
 */

include 'db_connector.php';

$tableExists = false;
$result = mysqli_query($conn, "SHOW TABLES LIKE 'payments'");
if($result && mysqli_num_rows($result) > 0){
    $tableExists = true;
}

if($tableExists){
    echo "<div style='padding: 20px; background: #e6ffed; border: 1px solid #badbcc; border-radius: 8px; color: #0f5132; margin: 20px;'>";
    echo "<strong>✓ Payments table already exists.</strong>";
    echo "</div>";
} else {
    $createTableSQL = "
    CREATE TABLE payments (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        item_id INT NOT NULL,
        phone VARCHAR(20) NOT NULL,
        payment_method VARCHAR(50) NOT NULL,
        transaction_reference VARCHAR(100) NOT NULL UNIQUE,
        amount DECIMAL(10,2) NOT NULL,
        status VARCHAR(20) DEFAULT 'Pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
        INDEX idx_user_id (user_id),
        INDEX idx_item_id (item_id),
        INDEX idx_status (status),
        INDEX idx_reference (transaction_reference)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";

    if(mysqli_query($conn, $createTableSQL)){
        echo "<div style='padding: 20px; background: #e6ffed; border: 1px solid #badbcc; border-radius: 8px; color: #0f5132; margin: 20px;'>";
        echo "<strong>✓ Payments table created successfully!</strong><br>";
        echo "The payments table is now ready for use.";
        echo "</div>";
    } else {
        echo "<div style='padding: 20px; background: #fff1f0; border: 1px solid #f5c2c7; border-radius: 8px; color: #842029; margin: 20px;'>";
        echo "<strong>✗ Error creating payments table:</strong><br>";
        echo mysqli_error($conn);
        echo "</div>";
    }
}

// Verify table structure
$verifySQL = "DESCRIBE payments";
$verifyResult = mysqli_query($conn, $verifySQL);

if($verifyResult){
    echo "<div style='padding: 20px; margin: 20px;'>";
    echo "<h3>Table Structure:</h3>";
    echo "<table style='width: 100%; border-collapse: collapse;'>";
    echo "<tr style='background: #f0f0f0;'>";
    echo "<th style='border: 1px solid #ddd; padding: 8px; text-align: left;'>Field</th>";
    echo "<th style='border: 1px solid #ddd; padding: 8px; text-align: left;'>Type</th>";
    echo "<th style='border: 1px solid #ddd; padding: 8px; text-align: left;'>Null</th>";
    echo "<th style='border: 1px solid #ddd; padding: 8px; text-align: left;'>Key</th>";
    echo "<th style='border: 1px solid #ddd; padding: 8px; text-align: left;'>Default</th>";
    echo "</tr>";
    
    while($row = mysqli_fetch_assoc($verifyResult)){
        echo "<tr>";
        echo "<td style='border: 1px solid #ddd; padding: 8px;'>" . htmlspecialchars($row['Field']) . "</td>";
        echo "<td style='border: 1px solid #ddd; padding: 8px;'>" . htmlspecialchars($row['Type']) . "</td>";
        echo "<td style='border: 1px solid #ddd; padding: 8px;'>" . htmlspecialchars($row['Null']) . "</td>";
        echo "<td style='border: 1px solid #ddd; padding: 8px;'>" . htmlspecialchars($row['Key']) . "</td>";
        echo "<td style='border: 1px solid #ddd; padding: 8px;'>" . htmlspecialchars($row['Default'] ?? 'N/A') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    echo "</div>";
}

mysqli_close($conn);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Payments Table Setup</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        h1 { color: #0d6efd; }
    </style>
</head>
<body>
    <div class="container">
        <h1>💳 Payments Table Setup</h1>
        <?php // Results displayed above ?>
        <p style='margin-top: 20px; color: #666;'>
            <strong>Note:</strong> This setup script has completed. You can now safely delete this file or keep it for future reference.
        </p>
    </div>
</body>
</html>
