<?php
session_start();
include 'db_connector.php';

// Check if user is a buyer
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'buyer'){
    header("Location: login.php");
    exit();
}

$user_id = intval($_SESSION['user_id']);

// Get won items (highest bidder for closed auctions)
$won_items = mysqli_query($conn, "
    SELECT 
        i.item_id,
        i.title,
        i.current_price as winning_price,
        i.seller_id,
        u.name as seller_name,
        i.status,
        i.deadline,
        (SELECT COUNT(*) FROM transactions WHERE item_id = i.item_id AND buyer_id = '$user_id' AND payment_status = 'completed') as completed_count,
        (SELECT COUNT(*) FROM transactions WHERE item_id = i.item_id AND buyer_id = '$user_id' AND payment_status = 'pending') as pending_count,
        (SELECT COUNT(*) FROM transactions WHERE item_id = i.item_id AND buyer_id = '$user_id' AND payment_status = 'failed') as failed_count,
        (SELECT transaction_id FROM transactions WHERE item_id = i.item_id AND buyer_id = '$user_id' AND payment_status = 'pending' ORDER BY created_at DESC LIMIT 1) as pending_transaction_id
    FROM items i
    JOIN users u ON i.seller_id = u.id
    WHERE i.status IN ('pending_payment', 'sold')
    AND i.item_id IN (
        SELECT item_id FROM bids 
        WHERE buyer_id = '$user_id' 
        AND bid_amount = (
            SELECT MAX(bid_amount) FROM bids AS b2 
            WHERE b2.item_id = bids.item_id
        )
    )
    ORDER BY i.item_id DESC
");
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Payments - Auction System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-success">
    <div class="container-fluid">
        <a class="navbar-brand" href="buyer_dashboard.php">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
        <a href="logout.php" class="btn btn-outline-light">Logout</a>
    </div>
</nav>

<div class="container mt-4">
    <h2><i class="fas fa-credit-card"></i> My Payments</h2>
    <p class="text-muted">Items you've won and need to pay for</p>
    
    <hr>

    <?php if(mysqli_num_rows($won_items) > 0): ?>
    
    <div class="row">
        <?php while($item = mysqli_fetch_assoc($won_items)): ?>
        
        <div class="col-md-6 col-lg-4 mb-3">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <h5 class="card-title"><?php echo htmlspecialchars($item['title']); ?></h5>
                    
                    <p class="mb-2">
                        <strong>Seller:</strong> 
                        <span class="text-muted"><?php echo htmlspecialchars($item['seller_name']); ?></span>
                    </p>
                    
                    <p class="mb-2">
                        <strong>Winning Amount:</strong> 
                        <span class="text-success fs-6">
                            TZS <?php echo number_format($item['winning_price'], 2); ?>
                        </span>
                    </p>
                    
                    <p class="mb-3">
                        <strong>Status:</strong>
                        <?php 
                        if($item['completed_count'] > 0){
                            echo '<span class="badge bg-success">Payment Completed</span>';
                        } elseif($item['pending_count'] > 0) {
                            echo '<span class="badge bg-warning">Payment Pending</span>';
                        } elseif($item['failed_count'] > 0) {
                            echo '<span class="badge bg-danger">Payment Failed</span>';
                        } else {
                            echo '<span class="badge bg-secondary">Awaiting Payment</span>';
                        }
                        ?>
                    </p>
                    
                    <?php if($item['completed_count'] > 0): ?>
                    <div class="alert alert-success mb-0">
                        <small><i class="fas fa-check-circle"></i> Payment completed successfully</small>
                    </div>
                    <?php elseif($item['pending_count'] > 0): ?>
                    <div class="alert alert-info mb-0">
                        <small><i class="fas fa-hourglass-half"></i> Payment submitted and pending verification</small>
                    </div>
                    <?php elseif($item['failed_count'] > 0): ?>
                    <a href="payments/payment.php?item_id=<?php echo $item['item_id']; ?>" class="btn btn-warning btn-sm w-100">
                        <i class="fas fa-redo"></i> Retry Payment
                    </a>
                    <?php else: ?>
                    <a href="payments/payment.php?item_id=<?php echo $item['item_id']; ?>" class="btn btn-success btn-sm w-100">
                        <i class="fas fa-money-bill-wave"></i> Pay Now
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <?php endwhile; ?>
    </div>

    <?php else: ?>
    
    <div class="alert alert-info">
        <i class="fas fa-info-circle"></i>
        You don't have any items pending payment. 
        <a href="auction_page.php" class="alert-link">Browse auctions</a>
    </div>

    <?php endif; ?>
    
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
