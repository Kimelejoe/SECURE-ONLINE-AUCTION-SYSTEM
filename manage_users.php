<?php
session_start();
include 'db_connector.php';
include 'audit_helper.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$adminId = intval($_SESSION['user_id']);

function sanitize($conn, $value) {
    return mysqli_real_escape_string($conn, trim($value));
}

function ensureStatusColumn($conn) {
    $statusCheck = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'status'");
    if ($statusCheck && mysqli_num_rows($statusCheck) === 0) {
        mysqli_query($conn, "ALTER TABLE users ADD COLUMN status ENUM('pending','active','suspended') NOT NULL DEFAULT 'pending'");
    }
}

ensureStatusColumn($conn);

$message = '';
$editUser = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update' && isset($_POST['id'])) {
    $userId = intval($_POST['id']);
    $name = sanitize($conn, $_POST['name']);
    $email = sanitize($conn, $_POST['email']);
    $role = sanitize($conn, $_POST['role']);
    $status = sanitize($conn, $_POST['status']);

    if ($userId > 0) {
        $allowedRoles = ['buyer', 'seller', 'admin'];
        if (!in_array($role, $allowedRoles, true)) {
            $role = 'buyer';
        }

        $allowedStatus = ['pending', 'active', 'suspended'];
        if (!in_array($status, $allowedStatus, true)) {
            $status = 'pending';
        }

        $existing = mysqli_query($conn, "SELECT id FROM users WHERE email='$email' AND id != '$userId'");
        if ($existing && mysqli_num_rows($existing) > 0) {
            $message = 'Email is already used by another account.';
        } else {
            mysqli_query($conn, "UPDATE users SET name='$name', email='$email', role='$role', status='$status' WHERE id='$userId'");
            audit_log($conn, $adminId, "Updated user {$userId} details");
            $message = 'User details updated successfully.';
        }
    }
}

if (isset($_GET['action']) && isset($_GET['id']) && !($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update')) {
    $action = sanitize($conn, $_GET['action']);
    $userId = intval($_GET['id']);

    if ($userId > 0) {
        if ($action === 'delete') {
            $itemIds = [];
            $itemsResult = mysqli_query($conn, "SELECT item_id FROM items WHERE seller_id='$userId'");
            if ($itemsResult) {
                while ($itemRow = mysqli_fetch_assoc($itemsResult)) {
                    $itemIds[] = intval($itemRow['item_id']);
                }
            }

            if (!empty($itemIds)) {
                $itemList = implode(',', $itemIds);
                mysqli_query($conn, "DELETE FROM bids WHERE item_id IN ($itemList)");
                mysqli_query($conn, "DELETE FROM transactions WHERE item_id IN ($itemList)");
                mysqli_query($conn, "DELETE FROM items WHERE item_id IN ($itemList)");
            }

            mysqli_query($conn, "DELETE FROM transactions WHERE buyer_id='$userId'");
            mysqli_query($conn, "DELETE FROM bids WHERE buyer_id='$userId'");
            mysqli_query($conn, "DELETE FROM audit_logs WHERE user_id='$userId'");

            if (mysqli_query($conn, "DELETE FROM users WHERE id='$userId'")) {
                audit_log($conn, $adminId, "Deleted user {$userId} and related data");
                $message = 'User and related auction data deleted successfully.';
            } else {
                $message = 'Unable to delete user: ' . mysqli_error($conn);
            }
        } elseif ($action === 'buyer' || $action === 'seller' || $action === 'admin') {
            mysqli_query($conn, "UPDATE users SET role='$action' WHERE id='$userId'");
            audit_log($conn, $adminId, "Changed user {$userId} role to {$action}");
            $message = 'User role updated successfully.';
        } elseif ($action === 'activate' || $action === 'confirm') {
            mysqli_query($conn, "UPDATE users SET status='active' WHERE id='$userId'");
            audit_log($conn, $adminId, "Activated user {$userId}");
            $message = 'User account activated successfully.';
        } elseif ($action === 'suspend') {
            mysqli_query($conn, "UPDATE users SET status='suspended' WHERE id='$userId'");
            audit_log($conn, $adminId, "Suspended user {$userId}");
            $message = 'User account suspended successfully.';
        } elseif ($action === 'edit') {
            $editResult = mysqli_query($conn, "SELECT id, name, email, role, status, profile_picture FROM users WHERE id='$userId' LIMIT 1");
            if ($editResult && mysqli_num_rows($editResult) > 0) {
                $editUser = mysqli_fetch_assoc($editResult);
            }
        }
    }
}

$profileColumnCheck = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'profile_picture'");
if ($profileColumnCheck && mysqli_num_rows($profileColumnCheck) === 0) {
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN profile_picture VARCHAR(255) NULL");
}

$result = mysqli_query($conn, 'SELECT id, name, email, role, status, profile_picture FROM users ORDER BY id DESC');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Users</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-primary mb-4">
  <div class="container-fluid">
    <a class="navbar-brand" href="admin_dashboard.php">Admin Panel</a>
    <div>
      <a href="admin_dashboard.php" class="btn btn-outline-light btn-sm me-2">Dashboard</a>
      <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
    </div>
  </div>
</nav>
<div class="container">
  <div class="card mb-4">
    <div class="card-header bg-secondary text-white">Manage Users</div>
    <div class="card-body">
      <?php if ($message): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
      <?php endif; ?>

      <?php if ($editUser): ?>
        <div class="card mb-4 border-warning">
          <div class="card-header bg-warning text-dark">Edit User Details</div>
          <div class="card-body">
            <form method="POST" action="manage_users.php">
              <input type="hidden" name="action" value="update">
              <input type="hidden" name="id" value="<?php echo intval($editUser['id']); ?>">
              <div class="row">
                <div class="col-md-4 mb-3">
                  <label class="form-label">Full Name</label>
                  <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($editUser['name']); ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                  <label class="form-label">Email</label>
                  <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($editUser['email']); ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                  <label class="form-label">Role</label>
                  <select name="role" class="form-select" required>
                    <option value="buyer" <?php echo $editUser['role'] === 'buyer' ? 'selected' : ''; ?>>Buyer</option>
                    <option value="seller" <?php echo $editUser['role'] === 'seller' ? 'selected' : ''; ?>>Seller</option>
                    <option value="admin" <?php echo $editUser['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                  </select>
                </div>
              </div>
              <div class="row">
                <div class="col-md-4 mb-3">
                  <label class="form-label">Status</label>
                  <select name="status" class="form-select" required>
                    <option value="pending" <?php echo $editUser['status'] === 'pending' ? 'selected' : ''; ?>>Pending Approval</option>
                    <option value="active" <?php echo $editUser['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="suspended" <?php echo $editUser['status'] === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                  </select>
                </div>
                <div class="col-md-8 mb-3 align-self-end">
                  <button type="submit" class="btn btn-primary">Save Changes</button>
                  <a href="manage_users.php" class="btn btn-outline-secondary">Cancel</a>
                </div>
              </div>
            </form>
          </div>
        </div>
      <?php endif; ?>

      <table class="table table-striped table-bordered">
        <thead>
          <tr>
            <th>ID</th>
            <th>Profile</th>
            <th>Name</th>
            <th>Email</th>
            <th>Role</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($user = mysqli_fetch_assoc($result)): ?>
            <tr>
              <td><?php echo $user['id']; ?></td>
              <td>
                <?php if (!empty($user['profile_picture'])):
                    $filename = basename($user['profile_picture']);
                    $candidate = 'uploads/profiles/' . $filename;
                    if (file_exists($candidate) || file_exists($user['profile_picture'])):
                        $profileUrl = 'serve_upload.php?type=profiles&file=' . urlencode($filename);
                    else:
                        $profileUrl = 'images/profile_placeholder.svg';
                    endif;
                else:
                    $profileUrl = 'images/profile_placeholder.svg';
                endif;
                ?>
                <img src="<?php echo htmlspecialchars($profileUrl); ?>" alt="Profile" width="40" height="40" class="rounded-circle">
              </td>
              <td><?php echo htmlspecialchars($user['name']); ?></td>
              <td><?php echo htmlspecialchars($user['email']); ?></td>
              <td><?php echo htmlspecialchars($user['role']); ?></td>
              <td><?php echo htmlspecialchars(ucfirst($user['status'])); ?></td>
              <td>
                <?php if ($user['status'] === 'pending'): ?>
                  <a href="manage_users.php?action=activate&id=<?php echo $user['id']; ?>" class="btn btn-sm btn-outline-success">Confirm</a>
                <?php elseif ($user['status'] === 'active'): ?>
                  <a href="manage_users.php?action=suspend&id=<?php echo $user['id']; ?>" class="btn btn-sm btn-outline-danger">Suspend</a>
                <?php else: ?>
                  <a href="manage_users.php?action=activate&id=<?php echo $user['id']; ?>" class="btn btn-sm btn-outline-success">Activate</a>
                <?php endif; ?>
                <a href="manage_users.php?action=edit&id=<?php echo $user['id']; ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                <a href="manage_users.php?action=delete&id=<?php echo $user['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this user?');">Delete</a>
                <div class="mt-2">
                  <a href="manage_users.php?action=buyer&id=<?php echo $user['id']; ?>" class="btn btn-sm btn-outline-secondary">Buyer</a>
                  <a href="manage_users.php?action=seller&id=<?php echo $user['id']; ?>" class="btn btn-sm btn-outline-secondary">Seller</a>
                  <a href="manage_users.php?action=admin&id=<?php echo $user['id']; ?>" class="btn btn-sm btn-outline-secondary">Admin</a>
                </div>
              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
