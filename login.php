<?php
session_start();
$return_to = '';
if (!empty($_GET['return_to'])) {
    $return_to = $_GET['return_to'];
    $parsed = parse_url($return_to);
    if (isset($parsed['scheme']) || isset($parsed['host'])) {
        $return_to = '';
    }
}
include 'db_connector.php';
include 'audit_helper.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!empty($_POST['return_to'])) {
        $return_to = $_POST['return_to'];
        $parsed = parse_url($return_to);
        if (isset($parsed['scheme']) || isset($parsed['host'])) {
            $return_to = '';
        }
    }
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE email='$email'";
    $result = mysqli_query($conn, $sql);
    $user = mysqli_fetch_assoc($result);

    if ($user && password_verify($password, $user['password'])) {
        $status = isset($user['status']) ? $user['status'] : 'active';
        if ($status === 'pending') {
            $error = 'Your account is pending approval by admin.';
            audit_log($conn, $user['id'], 'Blocked login attempt for pending account');
        } elseif ($status === 'suspended') {
            $error = 'Your account has been suspended. Contact support.';
            audit_log($conn, $user['id'], 'Blocked login attempt for suspended account');
        } else {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['profile_picture'] = !empty($user['profile_picture']) ? $user['profile_picture'] : null;
            audit_log($conn, $user['id'], 'User logged in');

            if (!empty($return_to)) {
                header("Location: $return_to");
                exit();
            }

            if ($user['role'] == 'buyer') {
                header("Location: buyer_dashboard.php");
            } elseif ($user['role'] == 'seller') {
                header("Location: seller_dashboard.php");
            } elseif ($user['role'] == 'admin') {
                header("Location: admin_dashboard.php");
            }
            exit();
        }
    } else {
        if ($user) {
            audit_log($conn, $user['id'], 'Failed login attempt');
        }
        if (empty($error)) {
          $error = "Invalid email or password!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>User Login</title>
  <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">
  <div class="auth-card">
    <div class="auth-grid">
      <div class="auth-panel">
        <div class="auth-header">
          <h2>Welcome back</h2>
          <p>Log in to manage bids, check auctions, and access your account.</p>
        </div>

        <?php if (!empty($error)): ?>
          <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php">
          <input type="hidden" name="return_to" value="<?php echo htmlspecialchars($return_to); ?>">
          <div class="form-group">
            <label class="form-label" for="email">Email</label>
            <input id="email" type="email" name="email" class="form-input" placeholder="Email" required>
          </div>
          <div class="form-group">
            <label class="form-label" for="password">Password</label>
            <input id="password" type="password" name="password" class="form-input" placeholder="Password" required>
          </div>
          <button class="btn btn-primary" type="submit">Login</button>
        </form>

        <p class="auth-footer">Don't have an account? <a href="register.php">Register here</a></p>
        <p style="text-align:center; margin-top:15px;"><a href="forgot_password.php" style="color:#0d6efd; text-decoration:none;">Forgot your password?</a></p>
      </div>
      <div class="auth-panel" style="background: linear-gradient(180deg, rgba(13,110,253,0.08), rgba(255,255,255,0.95));">
        <h3>Secure access</h3>
        <p>Our login is protected and your account is ready as soon as you are.</p>
        <ul class="feature-list">
          <li>Fast, simple authentication</li>
          <!--li>Account recovery support</li-->
          <li>Role-aware dashboards</li>
          <!--li>Notifications for auction wins</li-->
        </ul>
      </div>
    </div>
  </div>
</body>
</html>
