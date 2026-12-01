<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Help Center - Online Auction System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="style.css" rel="stylesheet">
  <style>
    .faq-header { margin-bottom: 1.5rem; }
    .faq-item { background: #ffffff; border-radius: 24px; box-shadow: 0 24px 60px rgba(13, 110, 253, 0.08); }
    .faq-item button { text-align: left; font-size: 1rem; }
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
  <div class="text-center faq-header">
    <h1 class="display-5">Help Center</h1>
    <p class="lead text-muted">Find quick answers for bidding, selling, payments, and account support.</p>
  </div>
  <div class="accordion" id="faqAccordion">
    <div class="accordion-item faq-item">
      <h2 class="accordion-header" id="faqHeadingOne">
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqOne" aria-expanded="false" aria-controls="faqOne">
          How do I place a bid?
        </button>
      </h2>
      <div id="faqOne" class="accordion-collapse collapse" aria-labelledby="faqHeadingOne" data-bs-parent="#faqAccordion">
        <div class="accordion-body">
          Browse available auctions, choose the item you want, enter your bid amount, and confirm. Keep an eye on the auction timer and raise your bid before the listing closes.
        </div>
      </div>
    </div>
    <div class="accordion-item faq-item">
      <h2 class="accordion-header" id="faqHeadingTwo">
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqTwo" aria-expanded="false" aria-controls="faqTwo">
          How can I list an item for sale?
        </button>
      </h2>
      <div id="faqTwo" class="accordion-collapse collapse" aria-labelledby="faqHeadingTwo" data-bs-parent="#faqAccordion">
        <div class="accordion-body">
          Register as a seller, then go to the seller dashboard and create a new listing. Provide clear item details, upload images, and set a starting price and auction duration.
        </div>
      </div>
    </div>
    <div class="accordion-item faq-item">
      <h2 class="accordion-header" id="faqHeadingThree">
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqThree" aria-expanded="false" aria-controls="faqThree">
          What payment methods do you accept?
        </button>
      </h2>
      <div id="faqThree" class="accordion-collapse collapse" aria-labelledby="faqHeadingThree" data-bs-parent="#faqAccordion">
        <div class="accordion-body">
          We support local mobile money and bank transfer options. After winning an auction, follow the payment instructions in your buyer dashboard to complete your order.
        </div>
      </div>
    </div>
    <div class="accordion-item faq-item">
      <h2 class="accordion-header" id="faqHeadingFour">
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqFour" aria-expanded="false" aria-controls="faqFour">
          What happens after I win an auction?
        </button>
      </h2>
      <div id="faqFour" class="accordion-collapse collapse" aria-labelledby="faqHeadingFour" data-bs-parent="#faqAccordion">
        <div class="accordion-body">
          Once you win, a payment request is created. You must complete payment within the specified timeframe. After payment clears, we will arrange shipment or pickup based on the item details.
        </div>
      </div>
    </div>
    <div class="accordion-item faq-item">
      <h2 class="accordion-header" id="faqHeadingFive">
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqFive" aria-expanded="false" aria-controls="faqFive">
          How do I reset my password?
        </button>
      </h2>
      <div id="faqFive" class="accordion-collapse collapse" aria-labelledby="faqHeadingFive" data-bs-parent="#faqAccordion">
        <div class="accordion-body">
          Use the "Forgot Password" link on the login page and enter your email. We will send a password reset link so you can securely choose a new password.
        </div>
      </div>
    </div>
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
