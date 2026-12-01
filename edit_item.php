<?php
session_start();
include 'db_connector.php';
include 'audit_helper.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'seller') {
    header('Location: login.php');
    exit();
}

$seller_id = intval($_SESSION['user_id']);
$message = '';

$columnCheck = mysqli_query($conn, "SHOW COLUMNS FROM items LIKE 'item_image'");
if (!$columnCheck || mysqli_num_rows($columnCheck) == 0) {
    mysqli_query($conn, "ALTER TABLE items ADD COLUMN item_image VARCHAR(255) NULL");
}

$categoryCheck = mysqli_query($conn, "SHOW COLUMNS FROM items LIKE 'category'");
if (!$categoryCheck || mysqli_num_rows($categoryCheck) == 0) {
    mysqli_query($conn, "ALTER TABLE items ADD COLUMN category VARCHAR(100) NULL");
}

$updatedAtCheck = mysqli_query($conn, "SHOW COLUMNS FROM items LIKE 'updated_at'");
if (!$updatedAtCheck || mysqli_num_rows($updatedAtCheck) == 0) {
    mysqli_query($conn, "ALTER TABLE items ADD COLUMN updated_at DATETIME NULL");
}

$item_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$item_id) {
    echo 'Invalid item ID.';
    exit();
}

$itemQuery = mysqli_query($conn, "SELECT * FROM items WHERE item_id='$item_id' AND seller_id='$seller_id'");
if (!$itemQuery || mysqli_num_rows($itemQuery) == 0) {
    echo 'Item not found or you do not have permission to edit it.';
    exit();
}
$item = mysqli_fetch_assoc($itemQuery);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = mysqli_real_escape_string($conn, trim($_POST['title']));
    $description = mysqli_real_escape_string($conn, trim($_POST['description']));
    $category = mysqli_real_escape_string($conn, trim($_POST['category']));
    $starting_price = floatval($_POST['starting_price']);
    $deadline = date('Y-m-d H:i:s', strtotime($_POST['deadline']));
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $allowedStatuses = ['open', 'active', 'closed', 'sold'];
    $allowedCategories = ['Electronics','Fashion','Home & Garden','Vehicles','Sports','Gaming','Books','Collectibles'];
    if (!in_array($status, $allowedStatuses)) {
        $status = $item['status'];
    }
    if (!in_array($category, $allowedCategories)) {
        $category = $item['category'];
    }

    $itemImagePath = $item['item_image'];
    if (!empty($_FILES['item_image']['name']) && $_FILES['item_image']['error'] === UPLOAD_ERR_OK) {
        $fileTmp = $_FILES['item_image']['tmp_name'];
        $fileName = basename($_FILES['item_image']['name']);
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        if (in_array($ext, $allowed) && getimagesize($fileTmp)) {
            if (!is_dir('uploads/items')) {
                mkdir('uploads/items', 0755, true);
            }
            $uploadPath = 'uploads/items/item_' . $seller_id . '_' . time() . '.' . $ext;
            if (move_uploaded_file($fileTmp, $uploadPath)) {
                $itemImagePath = mysqli_real_escape_string($conn, $uploadPath);
            } else {
                $message = 'Unable to save the new image. Please try again.';
            }
        } else {
            $message = 'Please upload a valid image file (jpg, jpeg, png, webp, gif).';
        }
    }

    if (empty($message)) {
        $itemImageSql = $itemImagePath ? "item_image='$itemImagePath'," : '';
        $updateSql = "UPDATE items SET title='$title', description='$description', category='$category', starting_price='$starting_price', deadline='$deadline', status='$status', $itemImageSql updated_at=NOW() WHERE item_id='$item_id' AND seller_id='$seller_id'";
        if (mysqli_query($conn, $updateSql)) {
            audit_log($conn, $seller_id, "Edited item: {$title} (ID {$item_id})");
            header('Location: seller_dashboard.php');
            exit();
        }
        $message = 'Unable to update item: ' . mysqli_error($conn);
    }
}

$itemImageUrl = 'images/item_placeholder.jpg';
if (!empty($item['item_image'])) {
    $filename = basename($item['item_image']);
    $candidate = 'uploads/items/' . $filename;
    if (file_exists($candidate) || file_exists($item['item_image'])) {
        $itemImageUrl = 'serve_upload.php?type=items&file=' . urlencode($filename);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Edit Item</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container-fluid">
    <a class="navbar-brand" href="seller_dashboard.php">Seller Dashboard</a>
    <a href="logout.php" class="btn btn-outline-light">Logout</a>
  </div>
</nav>
<div class="container mt-4">
  <div class="card shadow-sm">
    <div class="card-body">
      <h3 class="mb-3">Edit Auction Item</h3>
      <?php if (!empty($message)): ?>
        <div class="alert alert-warning"><?php echo htmlspecialchars($message); ?></div>
      <?php endif; ?>
      <form method="POST" enctype="multipart/form-data">
        <div class="row gy-3">
          <div class="col-md-6">
            <label class="form-label">Title</label>
            <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($item['title']); ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Category</label>
            <select name="category" class="form-select" required>
              <?php foreach (['Electronics','Fashion','Home & Garden','Vehicles','Sports','Gaming','Books','Collectibles'] as $cat): ?>
                <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $item['category'] === $cat ? 'selected' : ''; ?>><?php echo htmlspecialchars($cat); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Starting Price (TZS)</label>
            <input type="number" name="starting_price" class="form-control" value="<?php echo htmlspecialchars($item['starting_price']); ?>" required>
          </div>
          <div class="col-12">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="5" required><?php echo htmlspecialchars($item['description']); ?></textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label">Deadline</label>
            <input type="datetime-local" name="deadline" class="form-control" value="<?php echo date('Y-m-d\TH:i', strtotime($item['deadline'])); ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
              <?php foreach (['open', 'active', 'closed', 'sold'] as $state): ?>
                <option value="<?php echo $state; ?>" <?php echo $item['status'] === $state ? 'selected' : ''; ?>><?php echo ucfirst($state); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Current Image</label>
            <div class="border rounded overflow-hidden" style="max-height:240px;">
              <img src="<?php echo htmlspecialchars($itemImageUrl); ?>" class="img-fluid" alt="Item Image">
            </div>
          </div>
          <div class="col-md-6">
            <label class="form-label">Upload New Image</label>
            <input type="file" name="item_image" accept="image/*" class="form-control">
            <div class="form-text">Leave blank to keep the current image.</div>
          </div>
        </div>
        <div class="mt-4 d-flex gap-2">
          <button type="submit" class="btn btn-primary">Save Changes</button>
          <a href="seller_dashboard.php" class="btn btn-secondary">Cancel</a>
        </div>
      </form>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
