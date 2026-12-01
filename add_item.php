<?php
session_start();
include 'db_connector.php';
include 'audit_helper.php';

if ($_SESSION['role'] != 'seller') { header("Location: login.php"); exit(); }

$columnCheck = mysqli_query($conn, "SHOW COLUMNS FROM items LIKE 'item_image'");
if (!$columnCheck || mysqli_num_rows($columnCheck) == 0) {
    mysqli_query($conn, "ALTER TABLE items ADD COLUMN item_image VARCHAR(255) NULL");
}
$categoryCheck = mysqli_query($conn, "SHOW COLUMNS FROM items LIKE 'category'");
if (!$categoryCheck || mysqli_num_rows($categoryCheck) == 0) {
    mysqli_query($conn, "ALTER TABLE items ADD COLUMN category VARCHAR(100) NULL");
}

$message = '';
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = mysqli_real_escape_string($conn, trim($_POST['title']));
    $description = mysqli_real_escape_string($conn, trim($_POST['description']));
    $category = mysqli_real_escape_string($conn, trim($_POST['category']));
    $starting_price = floatval($_POST['starting_price']);
    $durationMinutes = intval($_POST['duration_minutes'] ?? 0);
    $seller_id = intval($_SESSION['user_id']);
    $allowedCategories = ['Electronics','Fashion','Home & Garden','Vehicles','Sports','Gaming','Books','Collectibles'];

    if (empty($title) || empty($description) || $starting_price <= 0) {
        $message = 'Please complete all required fields and enter a valid starting price.';
    } elseif ($durationMinutes <= 0) {
        $message = 'Please enter auction duration in minutes (e.g. 5).';
    } elseif (!in_array($category, $allowedCategories)) {
        $message = 'Please select a valid category.';
    } else {
        $deadline = date('Y-m-d H:i:s', time() + ($durationMinutes * 60));
    }

    $itemImagePath = null;
    if (empty($message)) {
        if (empty($_FILES['item_image']['name'])) {
            $message = 'Please select an item image to upload.';
        } elseif ($_FILES['item_image']['error'] !== UPLOAD_ERR_OK) {
            $message = 'There was a problem uploading the image. Please try again.';
        } else {
            $fileTmp = $_FILES['item_image']['tmp_name'];
            $fileName = basename($_FILES['item_image']['name']);
            $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            if (!in_array($ext, $allowed) || !getimagesize($fileTmp)) {
                $message = 'Please upload a valid image file (jpg, jpeg, png, webp, gif).';
            } else {
                if (!is_dir('uploads/items')) {
                    mkdir('uploads/items', 0755, true);
                }
                $itemImagePath = 'uploads/items/item_' . $seller_id . '_' . time() . '.' . $ext;
                if (move_uploaded_file($fileTmp, $itemImagePath)) {
                    $itemImagePath = mysqli_real_escape_string($conn, $itemImagePath);
                } else {
                    $message = 'Unable to save the uploaded image. Please try again.';
                }
            }
        }
    }

    if (empty($message)) {
        $itemImageSql = $itemImagePath ? "'$itemImagePath'" : 'NULL';
        $sql = "INSERT INTO items (title, description, starting_price, seller_id, category, status, deadline, item_image) VALUES ('$title','$description','$starting_price','$seller_id','$category','active','$deadline', $itemImageSql)";
        if (mysqli_query($conn, $sql)) {
            audit_log($conn, $seller_id, "Added auction item: {$title}");
            header("Location: seller_dashboard.php");
            exit();
        }
        $message = 'Unable to save item: ' . mysqli_error($conn);
    }
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>Add Auction Item</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
  <div class="card p-4">
    <h3>Add New Auction Item</h3>
    <form method="POST" enctype="multipart/form-data">
      <?php if (!empty($message)): ?>
        <div class="alert alert-warning"><?php echo htmlspecialchars($message); ?></div>
      <?php endif; ?>
      <div class="mb-3">
        <label class="form-label">Title</label>
        <input type="text" name="title" class="form-control" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Upload Item Image</label>
        <input type="file" name="item_image" accept="image/jpeg,image/png,image/webp,image/gif" class="form-control" required>
        <div class="form-text">Select an image file to display with this item.</div>
      </div>
      <div class="mb-3">
        <label class="form-label">Description</label>
        <textarea name="description" class="form-control" required></textarea>
      </div>
      <div class="mb-3">
        <label class="form-label">Category</label>
        <select name="category" class="form-select" required>
          <option value="">Choose a category</option>
          <option value="Electronics">Electronics</option>
          <option value="Fashion">Fashion</option>
          <option value="Home & Garden">Home & Garden</option>
          <option value="Vehicles">Vehicles</option>
          <option value="Sports">Sports</option>
          <option value="Gaming">Gaming</option>
          <option value="Books">Books</option>
          <option value="Collectibles">Collectibles</option>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label">Starting Price (TZS)</label>
        <input type="number" name="starting_price" class="form-control" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Auction Duration (minutes)</label>
        <input type="number" name="duration_minutes" class="form-control" min="1" value="5" required>
        <div class="form-text">Enter how many minutes this auction should stay open. For example, 5 means it ends in 5 minutes.</div>
      </div>
      <button type="submit" class="btn btn-success">Add Item</button>
    </form>
  </div>
</div>
</body>
</html>
