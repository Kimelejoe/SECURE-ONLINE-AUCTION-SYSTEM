<?php
include 'db_connector.php';
session_start();

// Security: Only admins or for testing purposes
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Ensure reset token columns exist
$checkReset = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'reset_token'");
if ($checkReset && mysqli_num_rows($checkReset) === 0) {
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN reset_token VARCHAR(255) NULL");
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN reset_expires DATETIME NULL");
}

$result = mysqli_query($conn, "SELECT id, name, email, reset_token, reset_expires FROM users WHERE reset_token IS NOT NULL ORDER BY reset_expires DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Reset Tokens - Debug</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { background: #f4f7fb; padding: 20px; }
        .debug-container { max-width: 900px; margin: 0 auto; background: white; padding: 20px; border-radius: 12px; }
        h1 { color: #2c3e50; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 12px; border: 1px solid #ddd; text-align: left; }
        th { background: #007bff; color: white; }
        tr:nth-child(even) { background: #f9f9f9; }
        .token { font-family: monospace; font-size: 0.85rem; word-break: break-all; }
        .reset-link { color: #007bff; text-decoration: none; }
        .expired { color: #dc3545; }
        .valid { color: #28a745; }
    </style>
</head>
<body>
    <div class="debug-container">
        <h1>🔍 Password Reset Tokens (Debug)</h1>
        <p>Tokens zipo wapi wanasotohifadhiwa kwenye database:</p>
        
        <?php if ($result && mysqli_num_rows($result) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Email</th>
                        <th>Token (Click to Reset)</th>
                        <th>Expires</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($result)): 
                        $isExpired = strtotime($row['reset_expires']) < time();
                        $status = $isExpired ? 'EXPIRED' : 'VALID';
                        $statusClass = $isExpired ? 'expired' : 'valid';
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['email']); ?></td>
                        <td class="token">
                            <a href="reset_password.php?token=<?php echo urlencode($row['reset_token']); ?>" class="reset-link">
                                <?php echo htmlspecialchars($row['reset_token']); ?>
                            </a>
                        </td>
                        <td><?php echo htmlspecialchars($row['reset_expires']); ?></td>
                        <td class="<?php echo $statusClass; ?>"><?php echo $status; ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="color: #666;">Hakuna reset tokens kwenye database sasa.</p>
        <?php endif; ?>
        
        <div style="margin-top: 20px; padding: 15px; background: #f0f0f0; border-radius: 8px;">
            <h3>Jinsi Inavyofanya Kazi:</h3>
            <ol>
                <li>Jinga <a href="forgot_password.php">forgot_password.php</a> na ingia email yako</li>
                <li>Token itahifadhiwa kwenye database + expiry time</li>
                <li>Token itaonyeshwa na reset link itaonyeshwa</li>
                <li>Kauka link au manually piga <a href="reset_password.php">reset_password.php</a></li>
                <li>Ingia password mpya na confirm</li>
            </ol>
        </div>
    </div>
</body>
</html>
