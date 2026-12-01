<?php
session_start();
include 'db_connector.php';
$featuredItems = [];
$trendingItems = [];
$itemImageColumn = false;
$columnCheck = mysqli_query($conn, "SHOW COLUMNS FROM items LIKE 'item_image'");
if ($columnCheck && mysqli_num_rows($columnCheck) > 0) {
    $itemImageColumn = true;
} else {
    mysqli_query($conn, "ALTER TABLE items ADD COLUMN item_image VARCHAR(255) NULL");
    $itemImageColumn = true;
}
$selectFields = "item_id, title, description, starting_price, status";
if ($itemImageColumn) {
    $selectFields .= ", item_image";
}

// Featured items - highest starting price
$featuredResult = mysqli_query($conn, "SELECT $selectFields FROM items WHERE status IN ('open', 'active') OR (status='closed' AND deadline > NOW()) ORDER BY starting_price DESC LIMIT 8");
if ($featuredResult) {
    while ($row = mysqli_fetch_assoc($featuredResult)) {
        $featuredItems[] = $row;
    }
}

// Trending items - latest additions
$trendingResult = mysqli_query($conn, "SELECT $selectFields FROM items WHERE status IN ('open', 'active') ORDER BY item_id DESC LIMIT 6");
if ($trendingResult) {
    while ($row = mysqli_fetch_assoc($trendingResult)) {
        $trendingItems[] = $row;
    }
}

$activeAuctionCount = 0;
$activeSellerCount = 0;
$registeredUserCount = 0;
$successfulSalesCount = 0;

$countResult = mysqli_query($conn, "SELECT COUNT(*) AS count FROM items WHERE status IN ('open', 'active')");
if ($countResult) {
    $countRow = mysqli_fetch_assoc($countResult);
    $activeAuctionCount = intval($countRow['count']);
}
$countResult = mysqli_query($conn, "SELECT COUNT(DISTINCT seller_id) AS count FROM items WHERE status IN ('open', 'active')");
if ($countResult) {
    $countRow = mysqli_fetch_assoc($countResult);
    $activeSellerCount = intval($countRow['count']);
}
$countResult = mysqli_query($conn, "SELECT COUNT(*) AS count FROM users");
if ($countResult) {
    $countRow = mysqli_fetch_assoc($countResult);
    $registeredUserCount = intval($countRow['count']);
}
$countResult = mysqli_query($conn, "SELECT COUNT(*) AS count FROM transactions WHERE payment_status IN ('completed', 'successful')");
if ($countResult) {
    $countRow = mysqli_fetch_assoc($countResult);
    $successfulSalesCount = intval($countRow['count']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AuctionBay - Buy & Sell Online Auctions</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
  <style>
    :root{
      --primary-color: #e53238;
      --secondary-color: #f5af02;
      --accent-color: #0064d2;
      --dark-color: #0d2140;
      --light-gray: #f7f9fc;
      --text-light: #6b7a90;
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
      color: var(--dark-color);
      font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Oxygen', 'Ubuntu', 'Cantarell', sans-serif;
      min-height: 100vh;
    }

    /* NAVBAR */
    .navbar {
      background: rgba(255,255,255,0.98) !important;
      backdrop-filter: blur(12px);
      box-shadow: 0 4px 20px rgba(0,0,0,0.08);
      padding: 1rem 0;
    }

    .navbar-brand {
      font-size: 1.8rem;
      font-weight: 800;
      background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      letter-spacing: -0.5px;
    }

    .nav-link {
      font-weight: 600;
      color: var(--dark-color) !important;
      transition: all 0.3s ease;
      position: relative;
      margin: 0 0.5rem;
    }

    .nav-link:hover {
      color: var(--primary-color) !important;
    }

    .nav-link::after {
      content: '';
      position: absolute;
      bottom: -4px;
      left: 50%;
      width: 0;
      height: 2px;
      background: var(--primary-color);
      transition: width 0.3s ease, left 0.3s ease;
    }

    .nav-link:hover::after {
      width: 100%;
      left: 0;
    }

    /* HERO SECTION */
    .hero-section {
      padding: 4rem 0 3rem;
      background: linear-gradient(135deg, rgba(255,255,255,0.95) 0%, rgba(240,245,255,0.95) 100%);
      position: relative;
      overflow: hidden;
    }

    .hero-section::before {
      content: '';
      position: absolute;
      top: -50%;
      right: -10%;
      width: 500px;
      height: 500px;
      background: radial-gradient(circle, rgba(229,50,56,0.08) 0%, transparent 70%);
      border-radius: 50%;
    }

    .hero-section::after {
      content: '';
      position: absolute;
      bottom: -30%;
      left: -5%;
      width: 400px;
      height: 400px;
      background: radial-gradient(circle, rgba(0,100,210,0.08) 0%, transparent 70%);
      border-radius: 50%;
    }

    .hero-content {
      position: relative;
      z-index: 1;
    }

    .hero-badge {
      display: inline-block;
      background: linear-gradient(135deg, var(--primary-color), #ff4444);
      color: white;
      padding: 0.6rem 1.2rem;
      border-radius: 50px;
      font-weight: 700;
      font-size: 0.85rem;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      margin-bottom: 1rem;
      box-shadow: 0 6px 20px rgba(229,50,56,0.25);
    }

    .hero-title {
      font-size: clamp(2.2rem, 5vw, 3.8rem);
      font-weight: 800;
      line-height: 1.1;
      color: var(--dark-color);
      margin-bottom: 1rem;
      letter-spacing: -0.5px;
    }

    .hero-subtitle {
      font-size: 1.15rem;
      color: var(--text-light);
      margin-bottom: 2.5rem;
      max-width: 600px;
      line-height: 1.6;
    }

    .search-wrapper {
      display: flex;
      gap: 1rem;
      margin-bottom: 2rem;
      flex-wrap: wrap;
    }

    .search-input-group {
      flex: 1;
      min-width: 280px;
      display: flex;
      background: white;
      border-radius: 50px;
      padding: 0.4rem;
      box-shadow: 0 12px 35px rgba(0,0,0,0.1);
    }

    .search-input-group input {
      border: none;
      padding: 0.8rem 1.5rem;
      flex: 1;
      font-size: 1rem;
      outline: none;
    }

    .search-input-group input::placeholder {
      color: #aaa;
    }

    .search-input-group .btn {
      border: none;
      background: linear-gradient(135deg, var(--accent-color), #0052a8);
      color: white;
      padding: 0.8rem 2rem;
      border-radius: 50px;
      font-weight: 700;
      transition: all 0.3s ease;
    }

    .search-input-group .btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(0,100,210,0.3);
    }

    .hero-stats {
      display: flex;
      gap: 2rem;
      margin-bottom: 2rem;
      flex-wrap: wrap;
    }

    .stat-item {
      display: flex;
      align-items: center;
      gap: 0.8rem;
    }

    .stat-number {
      font-size: 1.5rem;
      font-weight: 800;
      color: var(--primary-color);
    }

    .stat-label {
      font-size: 0.95rem;
      color: var(--text-light);
    }

    .hero-buttons {
      display: flex;
      gap: 1rem;
      flex-wrap: wrap;
    }

    .btn-hero {
      padding: 1rem 2.2rem;
      border-radius: 50px;
      font-weight: 700;
      font-size: 1rem;
      transition: all 0.3s ease;
      border: none;
      cursor: pointer;
    }

    .btn-hero-primary {
      background: linear-gradient(135deg, var(--primary-color), #ff4444);
      color: white;
      box-shadow: 0 10px 30px rgba(229,50,56,0.3);
    }

    .btn-hero-primary:hover {
      transform: translateY(-3px);
      box-shadow: 0 15px 40px rgba(229,50,56,0.4);
      color: white;
    }

    .btn-hero-secondary {
      background: white;
      color: var(--dark-color);
      border: 2px solid var(--dark-color);
    }

    .btn-hero-secondary:hover {
      background: var(--dark-color);
      color: white;
      transform: translateY(-3px);
    }

    /* CATEGORIES SECTION */
    .categories-section {
      padding: 4rem 0;
      background: white;
      margin-top: 3rem;
    }

    .section-title {
      font-size: 2rem;
      font-weight: 800;
      color: var(--dark-color);
      margin-bottom: 3rem;
      text-align: center;
      letter-spacing: -0.5px;
    }

    .categories-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
      gap: 1.5rem;
    }

    .category-card {
      background: linear-gradient(135deg, #fff 0%, #f9fbff 100%);
      border: 2px solid #e8eef5;
      border-radius: 16px;
      padding: 2rem 1.5rem;
      text-align: center;
      cursor: pointer;
      transition: all 0.3s ease;
      text-decoration: none;
      color: var(--dark-color);
    }

    .category-card:hover {
      transform: translateY(-6px);
      border-color: var(--primary-color);
      box-shadow: 0 12px 35px rgba(229,50,56,0.15);
    }

    .category-icon {
      font-size: 2.5rem;
      margin-bottom: 1rem;
      display: inline-block;
    }

    .category-name {
      font-weight: 700;
      font-size: 1rem;
    }

    /* FEATURED SECTION */
    .featured-section {
      padding: 4rem 0;
      background: linear-gradient(135deg, var(--light-gray) 0%, #e8f0f9 100%);
    }

    .featured-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
      gap: 2rem;
    }

    .item-card {
      background: white;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 4px 15px rgba(0,0,0,0.08);
      transition: all 0.3s ease;
      display: flex;
      flex-direction: column;
    }

    .item-card:hover {
      transform: translateY(-8px);
      box-shadow: 0 12px 35px rgba(0,0,0,0.15);
    }

    .item-image {
      width: 100%;
      height: 200px;
      object-fit: cover;
      position: relative;
    }

    .item-badge {
      position: absolute;
      top: 10px;
      right: 10px;
      background: linear-gradient(135deg, var(--primary-color), #ff4444);
      color: white;
      padding: 0.4rem 0.8rem;
      border-radius: 6px;
      font-size: 0.8rem;
      font-weight: 700;
      text-transform: uppercase;
    }

    .item-content {
      padding: 1.5rem;
      flex-grow: 1;
      display: flex;
      flex-direction: column;
    }

    .item-title {
      font-weight: 700;
      color: var(--dark-color);
      margin-bottom: 0.8rem;
      line-height: 1.3;
      min-height: 2.6rem;
    }

    .item-description {
      color: var(--text-light);
      font-size: 0.9rem;
      margin-bottom: 1rem;
      flex-grow: 1;
      line-height: 1.4;
    }

    .item-price {
      background: linear-gradient(135deg, var(--primary-color), #ff4444);
      color: white;
      padding: 0.8rem;
      border-radius: 8px;
      font-weight: 700;
      font-size: 1.1rem;
      margin-bottom: 1rem;
      text-align: center;
    }

    .item-link {
      display: block;
      background: var(--accent-color);
      color: white;
      text-align: center;
      padding: 0.8rem;
      border-radius: 8px;
      text-decoration: none;
      font-weight: 700;
      transition: all 0.3s ease;
    }

    .item-link:hover {
      background: #0052a8;
      color: white;
    }

    /* BENEFITS SECTION */
    .benefits-section {
      padding: 4rem 0;
      background: white;
    }

    .benefit-card {
      text-align: center;
      padding: 2rem;
    }

    .benefit-icon {
      font-size: 3rem;
      margin-bottom: 1rem;
      color: var(--primary-color);
    }

    .benefit-title {
      font-weight: 700;
      font-size: 1.2rem;
      margin-bottom: 0.8rem;
      color: var(--dark-color);
    }

    .benefit-text {
      color: var(--text-light);
      line-height: 1.6;
    }

    /* FOOTER */
    footer {
      background: linear-gradient(135deg, var(--dark-color) 0%, #051530 100%);
      color: rgba(255,255,255,0.9);
      padding: 4rem 0 1.5rem;
    }

    .footer-section h6 {
      font-weight: 700;
      margin-bottom: 1.5rem;
      color: white;
    }

    .footer-links {
      list-style: none;
      padding: 0;
    }

    .footer-links li {
      margin-bottom: 0.8rem;
    }

    .footer-links a {
      color: rgba(255,255,255,0.8);
      text-decoration: none;
      transition: all 0.3s ease;
    }

    .footer-links a:hover {
      color: var(--secondary-color);
    }

    .footer-bottom {
      border-top: 1px solid rgba(255,255,255,0.1);
      padding-top: 2rem;
      margin-top: 2rem;
      text-align: center;
      font-size: 0.95rem;
    }

    /* RESPONSIVE */
    @media (max-width: 768px) {
      .hero-stats {
        gap: 1rem;
      }

      .hero-buttons {
        flex-direction: column;
      }

      .btn-hero {
        width: 100%;
      }

      .search-input-group {
        flex-direction: column;
      }

      .categories-grid {
        grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
      }
    }
  </style>
</head>
<body>


<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg sticky-top">
  <div class="container-lg">
    <a class="navbar-brand" href="index.php">
      <i class="bi bi-hammer"></i> Online Auction system
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto align-items-center">
        <li class="nav-item"><a class="nav-link" href="auction_page.php">Browse Auctions</a></li>
        <li class="nav-item"><a class="nav-link" href="seller_dashboard.php">Sell</a></li>
        <li class="nav-item"><a class="nav-link" href="buyer_dashboard.php">Buy</a></li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" id="accountDropdown" role="button" data-bs-toggle="dropdown">
            <i class="bi bi-person-circle"></i> Account
          </a>
          <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="accountDropdown">
            <li><a class="dropdown-item" href="login.php">Sign In</a></li>
            <li><a class="dropdown-item" href="register.php">Register</a></li>
            <li><a class="dropdown-item" href="contact.php">Help</a></li>
          </ul>
        </li>
      </ul>
    </div>
  </div>
</nav>

<!-- HERO SECTION -->
<div class="hero-section">
  <div class="container-lg">
    <div class="row align-items-center">
      <div class="col-lg-6 hero-content">
        <div class="hero-badge">✨ Welcome to OnlineAuction system</div>
        <h1 class="hero-title">Find Your Next Great Deal</h1>
        <p class="hero-subtitle">Bid on thousands of items, sell with confidence. Experience the easiest online auction platform in East Africa.</p>
        
        <form action="auction_page.php" method="get" class="search-wrapper">
          <div class="search-input-group">
            <input type="text" name="q" placeholder="Search items, brands, or sellers..." required>
            <button type="submit" class="btn">Search</button>
          </div>
        </form>

        <div class="hero-stats">
          <div class="stat-item">
            <div>
              <div class="stat-number"><?php echo number_format($activeAuctionCount); ?></div>
              <div class="stat-label">Active Auctions</div>
            </div>
          </div>
          <div class="stat-item">
            <div>
              <div class="stat-number"><?php echo number_format($activeSellerCount); ?></div>
              <div class="stat-label">Sellers</div>
            </div>
          </div>
          <div class="stat-item">
            <div>
              <div class="stat-number"><?php echo number_format($successfulSalesCount); ?></div>
              <div class="stat-label">Sales</div>
            </div>
          </div>
        </div>

        <div class="hero-buttons">
          <a href="auction_page.php" class="btn-hero btn-hero-primary">
            <i class="bi bi-search"></i> Browse Auctions
          </a>
          <a href="seller_dashboard.php" class="btn-hero btn-hero-secondary">
            <i class="bi bi-plus-circle"></i> Start Selling
          </a>
        </div>
      </div>

      <div class="col-lg-6">
        <div style="text-align: center; padding: 2rem;">
          <div style="background: linear-gradient(135deg, #e53238, #0064d2); border-radius: 20px; padding: 4rem 2rem; color: white;">
            <i class="bi bi-shop" style="font-size: 4rem; margin-bottom: 1rem; display: block;"></i>
            <h3 style="margin-bottom: 1rem;">The Modern Auction Experience</h3>
            <p style="opacity: 0.9;">Safe, transparent, and lightning-fast</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- CATEGORIES SECTION -->
<div class="categories-section">
  <div class="container-lg">
    <h2 class="section-title">Shop by Category</h2>
    <div class="categories-grid">
      <a href="auction_page.php?category=Electronics" class="category-card">
        <div class="category-icon">📱</div>
        <div class="category-name">Electronics</div>
      </a>
      <a href="auction_page.php?category=Fashion" class="category-card">
        <div class="category-icon">👗</div>
        <div class="category-name">Fashion</div>
      </a>
      <a href="auction_page.php?category=Home+%26+Garden" class="category-card">
        <div class="category-icon">🏠</div>
        <div class="category-name">Home & Garden</div>
      </a>
      <a href="auction_page.php?category=Vehicles" class="category-card">
        <div class="category-icon">🚗</div>
        <div class="category-name">Vehicles</div>
      </a>
      <a href="auction_page.php?category=Sports" class="category-card">
        <div class="category-icon">⚽</div>
        <div class="category-name">Sports</div>
      </a>
      <a href="auction_page.php?category=Gaming" class="category-card">
        <div class="category-icon">🎮</div>
        <div class="category-name">Gaming</div>
      </a>
      <a href="auction_page.php?category=Books" class="category-card">
        <div class="category-icon">📚</div>
        <div class="category-name">Books</div>
      </a>
      <a href="auction_page.php?category=Collectibles" class="category-card">
        <div class="category-icon">✨</div>
        <div class="category-name">Collectibles</div>
      </a>
    </div>
  </div>
</div>

<!-- FEATURED SECTION -->
<div class="featured-section">
  <div class="container-lg">
    <h2 class="section-title" style="color: var(--dark-color);">Featured Auctions</h2>
    <p style="text-align: center; color: var(--text-light); margin-bottom: 3rem;">Premium items with great value and active bidding</p>
    
    <div class="featured-grid">
      <?php if (count($featuredItems) > 0): ?>
        <?php foreach ($featuredItems as $item): ?>
          <?php
            $itemImage = 'images/item_placeholder.jpg';
            if (!empty($item['item_image'])) {
                $filename = basename($item['item_image']);
                $candidate = 'uploads/items/' . $filename;
                if (file_exists($candidate) || file_exists($item['item_image'])) {
                    $itemImage = 'serve_upload.php?type=items&file=' . urlencode($filename);
                }
            }
          ?>
          <div class="item-card">
            <div style="position: relative;">
              <img src="<?php echo htmlspecialchars($itemImage); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>" class="item-image">
              <span class="item-badge"><?php echo htmlspecialchars(strtoupper($item['status'])); ?></span>
            </div>
            <div class="item-content">
              <h5 class="item-title"><?php echo htmlspecialchars($item['title']); ?></h5>
              <p class="item-description"><?php echo htmlspecialchars(strlen($item['description']) ? substr($item['description'], 0, 80) . '...' : 'Premium auction item'); ?></p>
              <div class="item-price">TZS <?php echo number_format($item['starting_price'], 2); ?></div>
              <a href="auction_detail.php?id=<?php echo $item['item_id']; ?>" class="item-link">
                <i class="bi bi-hammer"></i> Bid Now
              </a>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div style="grid-column: 1/-1; text-align: center; padding: 3rem;">
          <p style="color: var(--text-light); font-size: 1.1rem;">No auctions available yet. Check back soon!</p>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>


<!-- TRENDING SECTION -->
<?php if (count($trendingItems) > 0): ?>
<div style="padding: 4rem 0; background: white;">
  <div class="container-lg">
    <h2 class="section-title">🔥 Trending Now</h2>
    <p style="text-align: center; color: var(--text-light); margin-bottom: 3rem;">Hot items gaining attention</p>
    
    <div class="featured-grid">
      <?php foreach ($trendingItems as $item): ?>
        <?php
          $itemImage = 'images/item_placeholder.jpg';
          if (!empty($item['item_image'])) {
              $filename = basename($item['item_image']);
              $candidate = 'uploads/items/' . $filename;
              if (file_exists($candidate) || file_exists($item['item_image'])) {
                  $itemImage = 'serve_upload.php?type=items&file=' . urlencode($filename);
              }
          }
        ?>
        <div class="item-card">
          <div style="position: relative;">
            <img src="<?php echo htmlspecialchars($itemImage); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>" class="item-image">
            <span class="item-badge"><?php echo htmlspecialchars(strtoupper($item['status'])); ?></span>
          </div>
          <div class="item-content">
            <h5 class="item-title"><?php echo htmlspecialchars($item['title']); ?></h5>
            <p class="item-description"><?php echo htmlspecialchars(strlen($item['description']) ? substr($item['description'], 0, 80) . '...' : 'Premium auction item'); ?></p>
            <div class="item-price">TZS <?php echo number_format($item['starting_price'], 2); ?></div>
            <a href="auction_detail.php?id=<?php echo $item['item_id']; ?>" class="item-link">
              <i class="bi bi-hammer"></i> Bid Now
            </a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- BENEFITS SECTION -->
<div class="benefits-section">
  <div class="container-lg">
    <h2 class="section-title">Why Choose Online Auction system</h2>
    <div class="row">
      <div class="col-md-4">
        <div class="benefit-card">
          <div class="benefit-icon">🛡️</div>
          <h4 class="benefit-title">100% Safe & Secure</h4>
          <p class="benefit-text">All transactions are protected with advanced encryption and buyer protection policies.</p>
        </div>
      </div>
      <div class="col-md-4">
        <div class="benefit-card">
          <div class="benefit-icon">⚡</div>
          <h4 class="benefit-title">Lightning Fast</h4>
          <p class="benefit-text">Quick checkout, instant payment confirmation, and fast shipping options available.</p>
        </div>
      </div>
      <div class="col-md-4">
        <div class="benefit-card">
          <div class="benefit-icon">💰</div>
          <h4 class="benefit-title">Best Prices</h4>
          <p class="benefit-text">Transparent bidding with no hidden fees. Sellers and buyers get the best value.</p>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- FOOTER -->
<footer>
  <div class="container-lg">
    <div class="row mb-4">
      <div class="col-md-4 footer-section">
        <h6>About online Auction system</h6>
        <p>The leading online auction platform in East Africa. We connect buyers and sellers for transparent, secure transactions every day.</p>
        <div style="display: flex; gap: 1rem; margin-top: 1rem;">
          <a href="#" style="color: var(--secondary-color); font-size: 1.3rem;"><i class="bi bi-facebook"></i></a>
          <a href="#" style="color: var(--primary-color); font-size: 1.3rem;"><i class="bi bi-twitter"></i></a>
          <a href="#" style="color: #0a66c2; font-size: 1.3rem;"><i class="bi bi-linkedin"></i></a>
          <a href="#" style="color: var(--primary-color); font-size: 1.3rem;"><i class="bi bi-instagram"></i></a>
        </div>
      </div>

      <div class="col-md-2 footer-section">
        <h6>Browse</h6>
        <ul class="footer-links">
          <li><a href="auction_page.php">All Auctions</a></li>
          <li><a href="auction_page.php">Latest Items</a></li>
          <li><a href="faq.php">How It Works</a></li>
          <li><a href="terms.php">Rules & Policies</a></li>
        </ul>
      </div>

      <div class="col-md-3 footer-section">
        <h6>Seller Resources</h6>
        <ul class="footer-links">
          <li><a href="seller_dashboard.php">Become a Seller</a></li>
          <li><a href="seller_dashboard.php">Manage Listings</a></li>
          <li><a href="faq.php">Seller FAQ</a></li>
          <li><a href="contact.php">Seller Support</a></li>
        </ul>
      </div>

      <div class="col-md-3 footer-section">
        <h6>Get Help</h6>
        <ul class="footer-links">
          <li><a href="faq.php">Help Center</a></li>
          <li><a href="contact.php">Contact Us</a></li>
          <li><a href="terms.php">Terms of Service</a></li>
          <li><a href="register.php">Create Account</a></li>
        </ul>
      </div>
    </div>

    <div class="footer-bottom">
      <div style="margin-bottom: 1rem;">
        <p style="margin-bottom: 0.5rem;"><strong>📞 Phone:</strong> +255 679 813 498</p>
        <p style="margin-bottom: 0.5rem;"><strong>📧 Email:</strong> <a href="mailto:josephategalibondoka@gmail.com" style="color: var(--secondary-color);">josephategalibondoka@gmail.com</a></p>
        <!--p>Mon-Fri 8:00 AM – 6:00 PM (EAT)</p-->
      </div>
      <p>&copy; <?php echo date('Y'); ?> Online Auction system. All rights reserved. | 🔒 Secure Platform</p>
    </div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Add smooth animations on page load
  document.addEventListener('DOMContentLoaded', function() {
    const cards = document.querySelectorAll('.item-card, .category-card, .benefit-card');
    cards.forEach((card, index) => {
      card.style.opacity = '0';
      card.style.animation = `fadeInUp 0.6s ease ${index * 0.1}s forwards`;
    });
  });
</script>
<style>
  @keyframes fadeInUp {
    from {
      opacity: 0;
      transform: translateY(20px);
    }
    to {
      opacity: 1;
      transform: translateY(0);
    }
  }
</style>
</body>
</html>
