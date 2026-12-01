<?php
session_start();
include 'db_connector.php';
include 'audit_helper.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$userId = intval($_SESSION['user_id']);
$message = '';
$success = false;

$userResult = mysqli_query($conn, "SELECT id, name, email, role, profile_picture FROM users WHERE id='$userId' LIMIT 1");
if (!$userResult || mysqli_num_rows($userResult) === 0) {
    header('Location: login.php');
    exit();
}
$user = mysqli_fetch_assoc($userResult);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = mysqli_real_escape_string($conn, trim($_POST['name'] ?? ''));
    $email = mysqli_real_escape_string($conn, trim($_POST['email'] ?? ''));
    $password = trim($_POST['password'] ?? '');
    $confirmPassword = trim($_POST['confirm_password'] ?? '');

    if ($name === '') {
        $message = 'Please enter your full name.';
    } elseif ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
    } elseif ($password !== '' && strlen($password) < 6) {
        $message = 'New password must be at least 6 characters long.';
    } elseif ($password !== '' && $password !== $confirmPassword) {
        $message = 'Password and confirmation do not match.';
    } else {
        $existingEmail = mysqli_query($conn, "SELECT id FROM users WHERE email='$email' AND id != '$userId' LIMIT 1");
        if ($existingEmail && mysqli_num_rows($existingEmail) > 0) {
            $message = 'This email address is already in use by another account.';
        }
    }

    $profilePicturePath = $user['profile_picture'];
    if (empty($message) && !empty($_FILES['profile_picture']['name'])) {
        if ($_FILES['profile_picture']['error'] !== UPLOAD_ERR_OK) {
            $message = 'There was a problem uploading your profile picture. Please try again.';
        } else {
            $tmpName = $_FILES['profile_picture']['tmp_name'];
            $origName = $_FILES['profile_picture']['name'];
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            $allowedExts = ['jpg', 'jpeg', 'png', 'gif'];

            if (!in_array($ext, $allowedExts)) {
                $message = 'Profile picture must be JPG, JPEG, PNG, or GIF.';
            } elseif (!getimagesize($tmpName)) {
                $message = 'Please upload a valid image file.';
            } else {
                $uploadDir = 'uploads/profiles';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $newFileName = "user_{$userId}.{$ext}";
                $newPath = "$uploadDir/$newFileName";

                if (move_uploaded_file($tmpName, $newPath)) {
                    if (!empty($user['profile_picture']) && $user['profile_picture'] !== $newPath && file_exists($user['profile_picture'])) {
                        @unlink($user['profile_picture']);
                    }
                    $profilePicturePath = mysqli_real_escape_string($conn, $newPath);
                } else {
                    $message = 'Unable to save the uploaded profile picture. Please try again.';
                }
            }
        }
    }

    if (empty($message)) {
        $updateFields = [];
        $updateFields[] = "name='$name'";
        $updateFields[] = "email='$email'";
        if ($password !== '') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $updateFields[] = "password='$hash'";
        }
        if ($profilePicturePath !== $user['profile_picture']) {
            $updateFields[] = "profile_picture='$profilePicturePath'";
        }

        $sql = "UPDATE users SET " . implode(', ', $updateFields) . " WHERE id='$userId'";
        if (mysqli_query($conn, $sql)) {
            $_SESSION['user_name'] = $name;
            $_SESSION['profile_picture'] = $profilePicturePath;
            audit_log($conn, $userId, 'Updated profile');
            $message = 'Profile updated successfully.';
            $success = true;
            $user['name'] = $name;
            $user['email'] = $email;
            $user['profile_picture'] = $profilePicturePath;
        } else {
            $message = 'Unable to update profile: ' . mysqli_error($conn);
        }
    }
}

$profileImageUrl = 'images/profile_placeholder.svg';
if (!empty($user['profile_picture'])) {
    $filename = basename($user['profile_picture']);
    $candidate = 'uploads/profiles/' . $filename;
    if (file_exists($candidate) || file_exists($user['profile_picture'])) {
        $profileImageUrl = 'serve_upload.php?type=profiles&file=' . urlencode($filename);
    }
}

$dashboardLink = 'login.php';
switch (strtolower($user['role'])) {
    case 'buyer': $dashboardLink = 'buyer_dashboard.php'; break;
    case 'seller': $dashboardLink = 'seller_dashboard.php'; break;
    case 'admin': $dashboardLink = 'admin_dashboard.php'; break;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Profile</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container-fluid">
    <a class="navbar-brand" href="<?php echo htmlspecialchars($dashboardLink); ?>">Back to Dashboard</a>
    <div>
      <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
    </div>
  </div>
</nav>

<div class="container mt-5">
  <div class="row justify-content-center">
    <div class="col-lg-8">
      <div class="card shadow-sm">
        <div class="card-header bg-white border-bottom-0">
          <h3 class="mb-0">Edit Profile</h3>
          <p class="text-muted mb-0">Update your name, email, password, and profile picture.</p>
        </div>
        <div class="card-body">
          <?php if ($message): ?>
            <div class="alert <?php echo $success ? 'alert-success' : 'alert-warning'; ?>">
              <?php echo htmlspecialchars($message); ?>
            </div>
          <?php endif; ?>

          <form method="POST" action="edit_profile.php" enctype="multipart/form-data">
            <div class="row g-3">
              <div class="col-md-4 text-center">
                <img src="<?php echo htmlspecialchars($profileImageUrl); ?>" class="rounded-circle img-fluid mb-3" alt="Profile Picture" style="max-width: 180px; height: auto; object-fit: cover;">
                <p class="small text-muted mb-1">Current Role</p>
                <span class="badge bg-secondary text-uppercase"><?php echo htmlspecialchars($user['role']); ?></span>
              </div>
              <div class="col-md-8">
                <div class="mb-3">
                  <label class="form-label">Full Name</label>
                  <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                </div>
                <div class="mb-3">
                  <label class="form-label">Email</label>
                  <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>
                <div class="mb-3">
                  <label class="form-label">New Password <small class="text-muted">(leave blank to keep current)</small></label>
                  <input type="password" name="password" class="form-control" placeholder="New password">
                </div>
                <div class="mb-3">
                  <label class="form-label">Confirm New Password</label>
                  <input type="password" name="confirm_password" class="form-control" placeholder="Confirm new password">
                </div>
                <div class="mb-3">
                  <label class="form-label">Upload Profile Picture</label>
                  <input type="file" name="profile_picture" accept="image/jpeg,image/png,image/gif" class="form-control">
                  <div class="form-text">Choose a new profile picture to update your dashboard avatar.</div>
                </div>
              </div>
            </div>
            <div class="mt-4 d-flex justify-content-between align-items-center">
              <a href="<?php echo htmlspecialchars($dashboardLink); ?>" class="btn btn-outline-secondary">Cancel</a>
              <button type="submit" class="btn btn-primary">Save Profile</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
