<?php
include 'db_connector.php';
include 'audit_helper.php';
session_start();

// Ensure reset token columns exist
$checkReset = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'reset_token'");
if ($checkReset && mysqli_num_rows($checkReset) === 0) {
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN reset_token VARCHAR(255) NULL");
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN reset_expires DATETIME NULL");
}

$message = '';
$resetToken = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    
    // Check if user exists
    $sql = "SELECT id, name, email FROM users WHERE email='" . $email . "' LIMIT 1";
    $result = mysqli_query($conn, $sql);
    $user = mysqli_fetch_assoc($result);
    
    if ($user) {
        // Generate reset token (32 bytes = 64 hex characters)
        $resetToken = bin2hex(random_bytes(32));
        $resetExpires = date('Y-m-d H:i:s', strtotime('+1 hour'));
        $tokenEscaped = mysqli_real_escape_string($conn, $resetToken);
        $userId = intval($user['id']);
        
        // Update user with reset token
        $updateSql = "UPDATE users SET reset_token='" . $tokenEscaped . "', reset_expires='" . $resetExpires . "' WHERE id=" . $userId;
        
        if (mysqli_query($conn, $updateSql)) {
            // Log the password reset request
            audit_log($conn, $userId, 'Password reset requested');
            
            // In production, send email here. For now, show the reset link
            $resetLink = "http://" . htmlspecialchars($_SERVER['HTTP_HOST']) . "/reset_password.php?token=" . urlencode($resetToken);
            
            $message = "✓ Reset link sent! Use this link to reset your password:<br><br>";
            $message .= "Full Token: <code style='background:#f0f0f0; padding:5px; display:block; margin:5px 0; word-break:break-all;'>" . htmlspecialchars($resetToken) . "</code><br>";
            $message .= "Or click: <a href='" . htmlspecialchars($resetLink) . "' target='_blank' style='color:#007bff;'>Reset Password</a><br>";
            $message .= "<em style='font-size:0.9rem; color:#666;'>Link expires in 1 hour</em>";
        } else {
            $message = "Error: " . mysqli_error($conn);
        }
    } else {
        // Don't reveal if email exists (security best practice)
        $message = "✓ If an account exists with that email, you will receive a reset link.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .reset-container {
            max-width: 420px;
            margin: 80px auto;
            padding: 30px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        .reset-container h2 {
            text-align: center;
            margin-bottom: 10px;
            color: #2c3e50;
        }
        .reset-container p {
            text-align: center;
            color: #6c757d;
            font-size: 0.95rem;
            margin-bottom: 25px;
        }
        .message {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            background: #e6ffed;
            color: #0f5132;
            border: 1px solid #badbcc;
        }
        .reset-form input {
            width: 100%;
            padding: 12px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 1rem;
        }
        .reset-form button {
            width: 100%;
            padding: 12px;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 1rem;
        }
        .reset-form button:hover {
            background: #0b5ed7;
        }
        .back-link {
            text-align: center;
            margin-top: 15px;
        }
        .back-link a {
            color: #007bff;
            text-decoration: none;
        }
        .back-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="reset-container">
        <h2>Password Reset</h2>
        <p>Enter your email address and we'll send you a reset link.</p>
        
        <?php if (!empty($message)): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="forgot_password.php" class="reset-form">
            <input type="email" name="email" placeholder="Enter your email address" required autofocus>
            <button type="submit">Send Reset Link</button>
        </form>
        
        <div class="back-link">
            <a href="login.php">Back to Login</a>
        </div>
    </div>
</body>
</html>
