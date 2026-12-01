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
$error = '';
$validToken = false;
$tokenUser = null;

// Check if reset token is provided
if (empty($_GET['token']) && empty($_POST['manual_token'])) {
    $error = 'Invalid or missing reset token.';
} else {
    // Get token from URL or manual input
    $resetToken = !empty($_GET['token']) ? $_GET['token'] : ($_POST['manual_token'] ?? '');
    $resetToken = mysqli_real_escape_string($conn, $resetToken);
    
    // Verify token exists and is not expired
    $sql = "SELECT id, name, email FROM users WHERE reset_token='" . $resetToken . "' AND (reset_expires IS NULL OR reset_expires > NOW()) LIMIT 1";
    $result = mysqli_query($conn, $sql);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $validToken = true;
        $tokenUser = mysqli_fetch_assoc($result);
    } else {
        $error = 'Reset token is invalid or has expired. Please request a new one.';
    }
}

// Handle password reset form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && $validToken) {
    $newPassword = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if (empty($newPassword)) {
        $error = 'Password cannot be empty.';
    } elseif (strlen($newPassword) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        // Hash and update password, clear reset token
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $userId = intval($tokenUser['id']);
        $hashedEscaped = mysqli_real_escape_string($conn, $hashedPassword);
        $updateSql = "UPDATE users SET password='" . $hashedEscaped . "', reset_token=NULL, reset_expires=NULL WHERE id=" . $userId;
        
        if (mysqli_query($conn, $updateSql)) {
            audit_log($conn, $userId, 'Password reset successfully');
            $message = '✓ Your password has been reset successfully! Redirecting to login...';
            header('refresh: 2; url=login.php');
        } else {
            $error = 'Error updating password: ' . mysqli_error($conn);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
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
        .error {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            background: #fff1f0;
            color: #842029;
            border: 1px solid #f5c2c7;
        }
        .reset-form input {
            width: 100%;
            padding: 12px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 1rem;
            box-sizing: border-box;
        }
        .reset-form input:focus {
            border-color: #007bff;
            outline: none;
            box-shadow: 0 0 5px rgba(0,123,255,0.25);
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
        .token-info {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 6px;
            font-size: 0.9rem;
            color: #6c757d;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class="reset-container">
        <h2>Reset Your Password</h2>
        
        <?php if (!empty($message)): ?>
            <div class="message"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php if (!$validToken): ?>
                <div class="back-link">
                    <a href="forgot_password.php">Request New Reset Link</a> | 
                    <a href="login.php">Back to Login</a>
                </div>
            <?php endif; ?>
        <?php endif; ?>
        
        <?php if ($validToken && empty($message)): ?>
            <div class="token-info">
                Resetting password for: <strong><?php echo htmlspecialchars($tokenUser['email']); ?></strong>
            </div>
            
            <form method="POST" action="reset_password.php?token=<?php echo htmlspecialchars($_GET['token']); ?>" class="reset-form">
                <input type="password" name="password" placeholder="New Password" required minlength="6" autofocus>
                <input type="password" name="confirm_password" placeholder="Confirm Password" required minlength="6">
                <button type="submit">Reset Password</button>
            </form>
            
            <div class="back-link">
                <a href="login.php">Back to Login</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
