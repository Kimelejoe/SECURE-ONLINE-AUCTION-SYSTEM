<?php
// Direct table creation script
header('Content-Type: text/plain');

include 'db_connector.php';

// Create payments table
$createSQL = "
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    item_id INT NOT NULL,
    phone VARCHAR(20) NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    transaction_reference VARCHAR(100) NOT NULL UNIQUE,
    amount DECIMAL(10,2) NOT NULL,
    status VARCHAR(20) DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (item_id) REFERENCES items(id),
    INDEX idx_user_id (user_id),
    INDEX idx_item_id (item_id),
    INDEX idx_status (status)
)";

if(mysqli_query($conn, $createSQL)){
    echo "SUCCESS: Payments table created or already exists.\n\n";
} else {
    echo "ERROR: " . mysqli_error($conn) . "\n";
    exit(1);
}

// Verify table exists
$checkSQL = "SHOW TABLES LIKE 'payments'";
$result = mysqli_query($conn, $checkSQL);

if($result && mysqli_num_rows($result) > 0){
    echo "VERIFIED: payments table exists in database.\n\n";
    
    // Show table structure
    $descSQL = "DESCRIBE payments";
    $descResult = mysqli_query($conn, $descSQL);
    
    echo "Table Structure:\n";
    echo str_repeat("-", 80) . "\n";
    
    while($row = mysqli_fetch_assoc($descResult)){
        printf("%-25s %-30s %s\n", 
            $row['Field'], 
            $row['Type'], 
            ($row['Null'] === 'NO' ? 'NOT NULL' : 'NULLABLE')
        );
    }
    echo str_repeat("-", 80) . "\n\n";
    echo "✓ Payments table is ready to use!\n";
} else {
    echo "ERROR: Table verification failed.\n";
    exit(1);
}

mysqli_close($conn);
?>
