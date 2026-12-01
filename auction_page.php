<?php
session_start();
include 'db_connector.php';
$role = isset($_SESSION['role']) ? strtolower($_SESSION['role']) : '';
$searchQuery = isset($_GET['q']) ? trim($_GET['q']) : '';
$categoryQuery = isset($_GET['category']) ? trim($_GET['category']) : '';
$searchTerm = '';
$selectedCategory = '';
if ($searchQuery !== '') {
    $searchTerm = mysqli_real_escape_string($conn, $searchQuery);
}
if ($categoryQuery !== '') {
    $selectedCategory = mysqli_real_escape_string($conn, $categoryQuery);
}
$itemImageColumn = false;
$columnCheck = mysqli_query($conn, "SHOW COLUMNS FROM items LIKE 'item_image'");
if ($columnCheck && mysqli_num_rows($columnCheck) > 0) {
    $itemImageColumn = true;
} else {
    mysqli_query($conn, "ALTER TABLE items ADD COLUMN item_image VARCHAR(255) NULL");
    $itemImageColumn = true;
}
$categoryColumnCheck = mysqli_query($conn, "SHOW COLUMNS FROM items LIKE 'category'");
if (!$categoryColumnCheck || mysqli_num_rows($categoryColumnCheck) == 0) {
    mysqli_query($conn, "ALTER TABLE items ADD COLUMN category VARCHAR(100) NULL");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Explore Auctions</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="style.css" rel="stylesheet">
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg sticky-top">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold" href="index.php">AuctionBay</a>
    <div class="collapse navbar-collapse">
      <ul class="navbar-nav ms-auto">
        <?php if (!empty($role)): ?>
          <?php if ($role === 'buyer'): ?>
            <li class="nav-item"><a class="nav-link" href="buyer_dashboard.php">Buyer Dashboard</a></li>
          <?php elseif ($role === 'seller'): ?>
            <li class="nav-item"><a class="nav-link" href="seller_dashboard.php">Seller Dashboard</a></li>
          <?php endif; ?>
          <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
          <li class="nav-item"><a class="nav-link" href="register.php">Register</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<!-- Hero Banner -->
<div class="container my-4">
  <div class="hero-card mx-auto" style="max-width:1100px;">
    <div class="d-flex align-items-center justify-content-between flex-column flex-md-row gap-3">
      <div>
        <h1 class="section-title mb-1">Explore Auctions</h1>
        <p class="text-muted mb-0">Browse items and place your bids securely.</p>
      </div>
      <div class="w-100 w-md-50 hero-search">
        <form action="auction_page.php" method="get">
          <div class="input-group">
            <input type="text" name="q" class="form-control" value="<?php echo htmlspecialchars($searchQuery); ?>" placeholder="Search items, brands, or sellers..." aria-label="Search items"><br><br>
            <button class="btn btn-primary" type="submit">Search</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- Auction Items Grid -->
<div class="container my-5">
  <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-xl-4 g-4 justify-content-center">
    <?php
    $role = isset($_SESSION['role']) ? strtolower($_SESSION['role']) : '';
    $selectFields = "items.item_id, items.title, items.description, items.starting_price, items.status";
    if ($itemImageColumn) {
        $selectFields .= ", items.item_image";
    }
    $selectFields .= ", items.category, u.name AS seller_name";
    $whereClauses = ["(items.status IN ('open', 'active') OR (items.status='closed' AND items.deadline > NOW()))"];
    if ($searchTerm !== '') {
        $whereClauses[] = "(items.title LIKE '%$searchTerm%' OR items.description LIKE '%$searchTerm%' OR u.name LIKE '%$searchTerm%')";
    }
    if ($selectedCategory !== '') {
        $whereClauses[] = "items.category = '$selectedCategory'";
    }
    $sql = "SELECT $selectFields FROM items LEFT JOIN users u ON items.seller_id = u.id WHERE " . implode(' AND ', $whereClauses);
    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $buttonText = $role === 'buyer' ? 'View & Bid' : 'View Item';
            $buttonClass = $role === 'buyer' ? 'btn-primary' : 'btn-secondary';
            $imageSrc = 'images/item_placeholder.jpg';
            if (!empty($row['item_image'])) {
                $filename = basename($row['item_image']);
                $candidate = 'uploads/items/' . $filename;
                if (file_exists($candidate) || file_exists($row['item_image'])) {
                    $imageSrc = 'serve_upload.php?type=items&file=' . urlencode($filename);
                }
            }
            $sellerDisplay = !empty($row['seller_name']) ? htmlspecialchars($row['seller_name']) : 'Seller #' . htmlspecialchars($row['seller_id'] ?? 'N/A');
            $priceDisplay = number_format($row['starting_price'], 2) . ' TZS';
            $categoryDisplay = !empty($row['category']) ? htmlspecialchars($row['category']) : 'Uncategorized';
            echo "
            <div class='col'>
              <div class='card listing-card shadow-sm h-100 position-relative'>
                <div class='position-relative'>
                  <img src='{$imageSrc}' class='listing-image' alt='Item Image'>
                  <div class='price-badge'>{$priceDisplay}</div>
                </div>
                <div class='card-body d-flex flex-column'>
                  <div class='d-flex justify-content-between align-items-center mb-2'>
                    <h5 class='card-title text-truncate mb-0' title='" . htmlspecialchars($row['title']) . "'>" . htmlspecialchars($row['title']) . "</h5>
                    <span class='badge bg-secondary text-white ms-2'>{$categoryDisplay}</span>
                  </div>
                  <p class='card-text text-muted small mb-3 line-clamp-3'>" . (strlen($row['description'])? htmlspecialchars(substr($row['description'],0,90)) . "..." : 'No description') . "</p>
                  <div class='mt-auto d-flex justify-content-between align-items-center gap-2'>
                    <span class='seller-badge'>Seller: {$sellerDisplay}</span>
                    <a href='auction_detail.php?id={$row['item_id']}' class='btn btn-sm {$buttonClass} w-100'>{$buttonText}</a>
                  </div>
                </div>
              </div>
            </div>
            ";
        }
    } else {
        echo "<p class='text-center text-muted'>There are no active auctions available at the moment.</p>";
    }
    ?>
  </div>
</div>

<!-- Footer -->
<footer class="bg-dark text-white text-center py-3 mt-4">
  <p>&copy; <?php echo date('Y'); ?> Secure Online Auction System | Explore Auctions</p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
