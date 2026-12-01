<?php
$message = '';
$messageClass = '';
$name = '';
$email = '';
$subject = '';
$messageText = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $messageText = trim($_POST['message'] ?? '');

    if ($name === '' || $email === '' || $subject === '' || $messageText === '') {
        $message = 'Please fill all fields before sending.';
        $messageClass = 'alert-danger';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
        $messageClass = 'alert-danger';
    } else {
        $logDir = __DIR__;
        $logFile = $logDir . DIRECTORY_SEPARATOR . 'contact_messages.txt';
        $entry = "Date: " . date('Y-m-d H:i:s') . "\n" .
                 "Name: " . str_replace(["\r", "\n"], [' ', ' '], $name) . "\n" .
                 "Email: " . str_replace(["\r", "\n"], [' ', ' '], $email) . "\n" .
                 "Subject: " . str_replace(["\r", "\n"], [' ', ' '], $subject) . "\n" .
                 "Message: " . str_replace(["\r", "\n"], [' ', ' '], $messageText) . "\n" .
                 str_repeat('-', 80) . "\n";

        if (@file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX) !== false) {
            $message = 'Your message has been successfully received. We will get back to you shortly.';
            $messageClass = 'alert-success';
            $name = '';
            $email = '';
            $subject = '';
            $messageText = '';
        } else {
            $message = 'There was an error sending your message. Please try again later.';
            $messageClass = 'alert-danger';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Contact Us - Online Auction System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="style.css" rel="stylesheet">
  <style>
    .page-header { margin-bottom: 1.5rem; }
    .contact-card { border-radius: 24px; background: #ffffff; box-shadow: 0 24px 60px rgba(13, 110, 253, 0.12); }
    .contact-list li { margin-bottom: 0.75rem; }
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
  <div class="text-center page-header">
    <h1 class="display-5">Contact Us</h1>
    <p class="lead text-muted">We are here to help. Reach out and we’ll respond as soon as possible.</p>
  </div>
  <?php if ($message !== ''): ?>
    <div class="alert <?php echo $messageClass; ?> alert-dismissible fade show" role="alert">
      <?php echo htmlspecialchars($message); ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  <?php endif; ?>
  <div class="row g-4">
    <div class="col-lg-5">
      <div class="contact-card p-4">
        <h3>Get in touch</h3>
        <p class="text-muted">Whether you have questions about bidding, selling, payments, or support, our team is ready to assist.</p>
        <ul class="list-unstyled contact-list">
          <li><strong>Phone:</strong> +255 679 813 498</li>
          <li><strong>Email:</strong> <a href="mailto:josephategalibondoka@gmail.com">josephategalibondoka@gmail.com</a></li>
          <!--li><strong>Hours:</strong> Mon - Fri, 08:00 - 18:00</li>-->
          <li><strong>Address:</strong> Dar es Salaam, Tanzania</li>
        </ul>
        <div class="mt-3">
          <h6>Fast help topics</h6>
          <p class="small text-muted mb-1">- Account support and login issues</p>
          <p class="small text-muted mb-1">- Auction disputes and payment questions</p>
          <p class="small text-muted mb-1">- Seller onboarding and item listings</p>
        </div>
      </div>
    </div>
    <div class="col-lg-7">
      <div class="contact-card p-4">
        <h3>Send us a message</h3>
        <form method="post" action="contact.php">
          <div class="mb-3">
            <label for="name" class="form-label"> Full name</label>
            <input type="text" class="form-control" id="name" name="name" placeholder=" Your name" value="<?php echo htmlspecialchars($name); ?>">
          </div>
          <div class="mb-3">
            <label for="email" class="form-label">Email </label>
            <input type="email" class="form-control" id="email" name="email" placeholder="you@example.com" value="<?php echo htmlspecialchars($email); ?>">
          </div>
          <div class="mb-3">
            <label for="subject" class="form-label"> Subject</label>
            <input type="text" class="form-control" id="subject" name="subject" placeholder="How do we help you?" value="<?php echo htmlspecialchars($subject); ?>">
          </div>
          <div class="mb-3">
            <label for="message" class="form-label">Message</label>
            <textarea class="form-control" id="message" name="message" rows="6" placeholder="Write your message here..."><?php echo htmlspecialchars($messageText); ?></textarea>
          </div>
          <button type="submit" class="btn btn-primary btn-finish">Send Message</button>
        </form>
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
        <p class="mb-1"><strong>Email:</strong> josephategalibondoka@gmail.com</p>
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
