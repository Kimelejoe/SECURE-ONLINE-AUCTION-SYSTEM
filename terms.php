<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Terms of Service - Online Auction System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="style.css" rel="stylesheet">
  <style>
    .terms-header { margin-bottom: 1.5rem; }
    .terms-card { background: #ffffff; border-radius: 24px; box-shadow: 0 24px 60px rgba(13, 110, 253, 0.08); }
    .terms-card p { margin-bottom: 1rem; }
  </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold text-warning" href="index.php">Auction Marketplace</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link" href="auction_page.php">Auctions</a></li>
        <li class="nav-item"><a class="nav-link" href="seller_dashboard.php">Seller</a></li>
        <li class="nav-item"><a class="nav-link" href="buyer_dashboard.php">Buyer</a></li>
        <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
        <li class="nav-item"><a class="nav-link" href="register.php">Register</a></li>
      </ul>
    </div>
  </div>
</nav>
<div class="container py-5">
  <div class="text-center terms-header">
    <h1 class="display-5">Terms of Service</h1>
    <p class="lead text-muted">Please read these terms carefully before using our auction marketplace.</p>
  </div>
  <div class="terms-card p-4">
    <!--<h3>1. Acceptance of Terms</h3>
    <p>By using this auction platform, you agree to follow these terms and any posted policies. The service is available to individuals who can form legally binding contracts.</p>-->
    <h3>1. Account Responsibility</h3>
    <p>You are responsible for maintaining the confidentiality of your login credentials and for all activity on your account. Notify us immediately if you suspect unauthorized access.</p>
    <h3>2. Buying and Selling</h3>
    <p>Buyers must pay for won auctions within the stated timeframe. Sellers must provide accurate item descriptions and honor completed sales.</p>
    <h3>3. Payments </h3>
    <p>Payments must follow the methods displayed during checkout. which will be disclosed before you confirm a transaction.</p>
    <h3>4. Prohibited Conduct</h3>
    <p>Users may not post fraudulent listings, manipulate bids, or misuse the marketplace. Violations may result in account suspension or removal.</p>
    <h3>5. Privacy and Data</h3>
    <p>Your personal information is handled according to our privacy practices. We use collected data to provide the platform and communicate with you about your account and purchases.</p>
    <h3>6. Liability</h3>
    <p>We strive to provide a reliable auction experience, but we are not liable for indirect losses or damages resulting from use of the service. Our total liability is limited to the amount paid for the affected transaction.</p>
    <h3>7. Changes to Terms</h3>
    <p>We may update these terms from time to time. Continued use of the platform after changes means you accept the new terms.</p>
    <p class="small text-muted mb-0">If you have any questions about these terms, please contact josephategalibondoka@gmail.com.</p>
  </div>
</div>
<footer class="footer py-5 bg-dark text-white">
  <div class="container">
    <div class="row gy-4">
      <div class="col-md-4">
        <h5 class="fw-bold">Auction Marketplace</h5>
        <p>Your trusted auction partner for buyers and sellers. We make every transaction clear, secure, and optimized for success.</p>
      </div>
      <div class="col-md-2">
        <h6 class="fw-bold">Quick Links</h6>
        <ul class="list-unstyled footer-links">
          <li><a href="auction_page.php">Auctions</a></li>
          <li><a href="seller_dashboard.php">Seller</a></li>
          <li><a href="buyer_dashboard.php">Buyer</a></li>
          <li><a href="login.php">Login</a></li>
        </ul>
      </div>
      <div class="col-md-3">
        <h6 class="fw-bold">Support</h6>
        <ul class="list-unstyled footer-links">
          <li><a href="register.php">Create account</a></li>
          <li><a href="contact.php">Contact us</a></li>
          <li><a href="faq.php">Help center</a></li>
          <li><a href="terms.php">Terms of service</a></li>
        </ul>
      </div>
      <div class="col-md-3">
        <h6 class="fw-bold">Contact</h6>
        <p class="mb-1"><strong>Phone:</strong> +255 679 813 498</p>
       <li><strong>Email:</strong> <a href="mailto:josephategalibondoka@gmail.com">josephategalibondoka@gmail.com</a></li>
        <!--p class="mb-0">Mon-Fri 8:00–18:00</p>-->
      </div>
    </div>
    <hr class="border-light opacity-25 mt-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
      <p class="mb-0 text-white-50">&copy; <?php echo date('Y'); ?> Secure Online Auction System. All rights reserved.</p>
      <p class="mb-0 text-white-50">Built for buyers, sellers, and reliable marketplace growth.</p>
    </div>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
