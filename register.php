<?php
include 'db_connector.php';
include 'audit_helper.php';
session_start();

$message = '';
$show_captcha_modal = false;
$form_data = [];
$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest';

// Set your Google reCAPTCHA keys here
$recaptchaSiteKey = '6LepWhUtAAAAAACVnyRzL6uosE5muVHvoDwbiNUV';
$recaptchaSecretKey = '6LepWhUtAAAAAAJ4nEjv2o3Fa_wEqDmjJEzIdAuA';

$profileColumnExists = false;
$columnCheck = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'profile_picture'");
if ($columnCheck && mysqli_num_rows($columnCheck) > 0) {
    $profileColumnExists = true;
} elseif ($columnCheck) {
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN profile_picture VARCHAR(255) NULL");
    $profileColumnExists = true;
}
$statusCheck = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'status'");
if ($statusCheck && mysqli_num_rows($statusCheck) === 0) {
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN status ENUM('pending','active','suspended') NOT NULL DEFAULT 'pending'");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $step = $_POST['step'] ?? 'form';
    
    // STEP 1: Validate form data only (no registration yet)
    if ($step === 'form') {
        $name = mysqli_real_escape_string($conn, trim($_POST['name']));
        $email = mysqli_real_escape_string($conn, trim($_POST['email']));
        $password = $_POST['password'];
        $role = mysqli_real_escape_string($conn, trim($_POST['role']));

        // Validate required fields
        if (empty($name) || empty($email) || empty($password) || empty($role)) {
            $message = 'All fields are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = 'Please enter a valid email address.';
        } elseif (strlen($password) < 6) {
            $message = 'Password must be at least 6 characters long.';
        } else {
            $profilePictureFile = null;
            $profilePictureExt = null;
            
            // Handle profile picture if uploaded
            if (!empty($_FILES['profile_picture']['name']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
                $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
                $fileTmp = $_FILES['profile_picture']['tmp_name'];
                $fileName = $_FILES['profile_picture']['name'];
                $fileSize = $_FILES['profile_picture']['size'];
                $profilePictureExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

                if (!in_array($profilePictureExt, $allowedExtensions)) {
                    $message = 'Profile picture must be JPG, JPEG, PNG, or GIF.';
                } elseif ($fileSize > 2 * 1024 * 1024) {
                    $message = 'Profile picture must be under 2MB.';
                } elseif (!getimagesize($fileTmp)) {
                    $message = 'Please upload a valid image file.';
                } else {
                    // Valid file - store temp path
                    $profilePictureFile = $fileTmp;
                }
            }

            if (empty($message)) {
                // Check email uniqueness
                $check_email = "SELECT * FROM users WHERE email='$email'";
                $result = mysqli_query($conn, $check_email);

                if ($result && mysqli_num_rows($result) > 0) {
                    $message = 'Email already registered. Please use a different email.';
                } else {
                    // Store form data in session and show captcha modal
                    $_SESSION['registration_data'] = [
                        'name' => $name,
                        'email' => $email,
                        'password' => $password,
                        'role' => $role,
                        'profile_picture_file' => $profilePictureFile,
                        'profile_picture_ext' => $profilePictureExt,
                    ];
                    $show_captcha_modal = true;
                }
            }
        }
    }
    
    // STEP 2: Complete registration after reCAPTCHA verification
    elseif ($step === 'verify' && isset($_SESSION['registration_data'])) {
        $captchaResponse = $_POST['g-recaptcha-response'] ?? '';
        if (empty($captchaResponse)) {
            $message = 'Please complete the reCAPTCHA challenge.';
            $show_captcha_modal = true;
        } else {
            $verifyUrl = 'https://www.google.com/recaptcha/api/siteverify';
            $verifyResponse = file_get_contents($verifyUrl . '?secret=' . urlencode($recaptchaSecretKey) . '&response=' . urlencode($captchaResponse));
            $captchaData = json_decode($verifyResponse);

            if (!$captchaData || empty($captchaData->success)) {
                $message = 'reCAPTCHA verification failed. Please try again.';
                $show_captcha_modal = true;
            } else {
                // reCAPTCHA passed, now register the user
                $data = $_SESSION['registration_data'];
                $password_hash = password_hash($data['password'], PASSWORD_DEFAULT);
                $status = $data['role'] === 'admin' ? 'active' : 'pending';
                
                $sql = "INSERT INTO users (name, email, password, role, status) VALUES ('{$data['name']}', '{$data['email']}', '$password_hash', '{$data['role']}', '$status')";
                if (mysqli_query($conn, $sql)) {
                    $userId = mysqli_insert_id($conn);
                    audit_log($conn, $userId, 'User registered');
                    
                    // Handle profile picture
                    if ($data['profile_picture_file'] && $data['profile_picture_ext']) {
                        $uploadDir = 'uploads/profiles';
                        if (!is_dir($uploadDir)) {
                            mkdir($uploadDir, 0755, true);
                        }
                        $profilePath = "$uploadDir/user_{$userId}.{$data['profile_picture_ext']}";
                        if (move_uploaded_file($data['profile_picture_file'], $profilePath)) {
                            if ($profileColumnExists) {
                                $profilePathEscaped = mysqli_real_escape_string($conn, $profilePath);
                                mysqli_query($conn, "UPDATE users SET profile_picture='$profilePathEscaped' WHERE id='$userId'");
                            }
                        }
                    }

                    $success = true;
                    $is_pending = $status === 'pending';
                    $message = $is_pending
                        ? 'Your account is pending admin approval.'
                        : 'Welcome aboard!';
                    
                    // Clear session data
                    unset($_SESSION['registration_data']);
                } else {
                    $message = 'Error: ' . mysqli_error($conn);
                    $show_captcha_modal = true;
                }
            }
        }
    }
}

// Return JSON response for AJAX requests
if ($isAjax) {
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        if ($show_captcha_modal) {
            // Validation passed, ready for reCAPTCHA
            echo json_encode([
                'success' => true,
                'message' => 'Form validated successfully. Please complete reCAPTCHA.'
            ]);
        } elseif (!empty($message)) {
            // Validation failed
            echo json_encode([
                'success' => false,
                'message' => $message
            ]);
        } else {
            // Something else happened
            echo json_encode([
                'success' => false,
                'message' => 'An error occurred. Please try again.'
            ]);
        }
    }
    exit;
}
?>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .celebration-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            z-index: 9999;
            justify-content: center;
            align-items: center;
        }

        .celebration-modal.show {
            display: flex;
        }

        .celebration-content {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 20px;
            padding: 60px 40px;
            text-align: center;
            max-width: 600px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            animation: popIn 0.6s cubic-bezier(0.68, -0.55, 0.265, 1.55);
        }

        @keyframes popIn {
            0% {
                transform: scale(0) rotateY(-180deg);
                opacity: 0;
            }
            100% {
                transform: scale(1) rotateY(0);
                opacity: 1;
            }
        }

        .celebration-content h1 {
            color: white;
            font-size: 48px;
            margin-bottom: 20px;
            animation: bounce 1s ease-in-out infinite;
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-20px); }
        }

        .celebration-content p {
            color: rgba(255, 255, 255, 0.95);
            font-size: 20px;
            margin-bottom: 30px;
            line-height: 1.6;
        }

        .celebration-icons {
            font-size: 80px;
            margin: 30px 0;
            display: flex;
            justify-content: center;
            gap: 20px;
        }

        .celebration-icons span {
            animation: float 3s ease-in-out infinite;
        }

        .celebration-icons span:nth-child(1) { animation-delay: 0s; }
        .celebration-icons span:nth-child(2) { animation-delay: 0.2s; }
        .celebration-icons span:nth-child(3) { animation-delay: 0.4s; }

        @keyframes float {
            0%, 100% {
                transform: translateY(0px);
            }
            50% {
                transform: translateY(-30px);
            }
        }

        .celebration-button {
            background: white;
            color: #667eea;
            border: none;
            padding: 12px 30px;
            font-size: 18px;
            border-radius: 50px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s ease;
            margin-top: 20px;
        }

        .celebration-button:hover {
            transform: scale(1.05);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        .recaptcha-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            z-index: 9998;
            justify-content: center;
            align-items: center;
        }

        .recaptcha-modal.show {
            display: flex;
        }

        .recaptcha-content {
            background: white;
            border-radius: 15px;
            padding: 40px;
            max-width: 500px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            animation: slideUp 0.4s ease;
        }

        @keyframes slideUp {
            from {
                transform: translateY(100px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .recaptcha-content h3 {
            font-size: 24px;
            margin-bottom: 10px;
            color: #333;
        }

        .recaptcha-content p {
            color: #666;
            margin-bottom: 25px;
        }

        .g-recaptcha {
            margin-bottom: 20px;
            display: flex;
            justify-content: center;
        }

        .recaptcha-button {
            width: 100%;
            padding: 12px;
            font-size: 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            margin-top: 10px;
            transition: all 0.3s ease;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .recaptcha-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .recaptcha-button.cancel {
            background: #ddd;
            color: #333;
            margin-top: 10px;
        }

        .recaptcha-button.cancel:hover {
            background: #ccc;
        }
    </style>
</head>
<body class="auth-page">
    <div class="celebration-modal" id="celebrationModal">
        <div class="celebration-content">
            <h1>🎉 Congratulations! 🎉</h1>
            <p id="celebrationMessage">You've successfully registered!</p>
            <div class="celebration-icons">
                <span>🌸</span>
                <span>🎁</span>
                <span>🌺</span>
            </div>
            <p style="font-size: 16px; opacity: 0.9;">Welcome to our auction family!</p>
            <button class="celebration-button" onclick="redirectToLogin()">Go to Login</button>
        </div>
    </div>

    <div class="recaptcha-modal" id="recaptchaModal">
        <div class="recaptcha-content">
            <h3>Verify You're Human</h3>
            <p>Complete the reCAPTCHA to finish your registration</p>
            <form method="POST" action="register.php" id="captchaForm">
                <input type="hidden" name="step" value="verify">
                <script src="https://www.google.com/recaptcha/api.js" async defer></script>
                <div class="g-recaptcha" data-sitekey="<?php echo $recaptchaSiteKey; ?>"></div>
                <button type="submit" class="recaptcha-button">Verify & Complete Registration</button>
                <button type="button" class="recaptcha-button cancel" onclick="closeCaptchaModal()">Cancel</button>
            </form>
        </div>
    </div>

    <div class="auth-card">
        <div class="auth-grid">
            <div class="auth-panel">
                <div class="auth-header">
                    <h2>Create Account</h2>
                    <p>Register now to bid, sell, and manage your auction activity.</p>
                </div>
                <?php if ($message && !isset($success)): ?>
                    <div class="alert alert-error"><?php echo $message; ?></div>
                <?php endif; ?>
                <form method="POST" action="register.php" enctype="multipart/form-data" id="registrationForm">
                    <input type="hidden" name="step" value="form">
                    <div class="form-group">
                        <label class="form-label" for="name">Full Name</label>
                        <input type="text" name="name" id="name" class="form-input" placeholder="Enter your full name" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="email">Email</label>
                        <input type="email" name="email" id="email" class="form-input" placeholder="Enter your email" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="password">Password</label>
                        <input type="password" name="password" id="password" class="form-input" placeholder="Enter password" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="role">Role</label>
                        <select id="role" name="role" class="form-input" required>
                            <option value="">Select your role</option>
                            <option value="buyer">Buyer</option>
                            <option value="seller">Seller</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="profile_picture">Profile Picture (optional)</label>
                        <input type="file" id="profile_picture" name="profile_picture" accept="image/*" class="form-input">
                    </div>
                    <button class="btn btn-primary" type="submit" onclick="return validateAndShowCaptcha(event)">Register</button>
                </form>
                <p class="auth-footer">Already have an account? <a href="login.php">Login here</a></p>
            </div>
            <div class="auth-panel" style="background: linear-gradient(180deg, rgba(13,110,253,0.08), rgba(255,255,255,0.95));">
                <h3>Why join today?</h3>
                <ul class="feature-list">
                    <li>Fast registration and live bidding</li>
                    <li>Buyer/seller dashboards</li>
                    <!--<li>Secure payment tracking</li>-->
                    <li>Item alerts and auction updates</li>
                </ul>
            </div>
        </div>
    </div>

    <script>
        function validateAndShowCaptcha(event) {
            event.preventDefault();
            
            const name = document.getElementById('name').value.trim();
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value.trim();
            const role = document.getElementById('role').value.trim();
            const profilePicture = document.getElementById('profile_picture').files[0];
            
            // Client-side validation
            if (!name) {
                alert('Please enter your full name.');
                return false;
            }
            if (!email) {
                alert('Please enter your email.');
                return false;
            }
            if (!email.includes('@')) {
                alert('Please enter a valid email address.');
                return false;
            }
            if (!password) {
                alert('Please enter a password.');
                return false;
            }
            if (password.length < 6) {
                alert('Password must be at least 6 characters long.');
                return false;
            }
            if (!role) {
                alert('Please select a role.');
                return false;
            }
            
            // Build form data
            const formData = new FormData();
            formData.append('step', 'form');
            formData.append('name', name);
            formData.append('email', email);
            formData.append('password', password);
            formData.append('role', role);
            if (profilePicture) {
                formData.append('profile_picture', profilePicture);
            }
            
            // Show loading state
            const btn = event.target;
            const originalText = btn.textContent;
            btn.textContent = 'Validating...';
            btn.disabled = true;
            
            // Send validation request to server
            fetch('register.php', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                btn.textContent = originalText;
                btn.disabled = false;
                
                if (!data.success) {
                    // Show error message
                    alert(data.message || 'Validation failed');
                } else {
                    // No error, show captcha modal
                    showCaptchaModal();
                }
            })
            .catch(error => {
                btn.textContent = originalText;
                btn.disabled = false;
                alert('Error: ' + error.message);
            });
            
            return false;
        }

        function showCaptchaModal() {
            const modal = document.getElementById('recaptchaModal');
            modal.classList.add('show');
        }

        function closeCaptchaModal() {
            const modal = document.getElementById('recaptchaModal');
            modal.classList.remove('show');
        }

        // Close modal when clicking outside
        document.getElementById('recaptchaModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeCaptchaModal();
            }
        });

        <?php if (isset($show_captcha_modal) && $show_captcha_modal): ?>
        window.addEventListener('DOMContentLoaded', function() {
            showCaptchaModal();
        });
        <?php endif; ?>

        <?php if (isset($success) && $success): ?>
        window.addEventListener('DOMContentLoaded', function() {
            showCelebration();
        });

        function showCelebration() {
            const modal = document.getElementById('celebrationModal');
            const message = document.getElementById('celebrationMessage');
            
            <?php if ($is_pending): ?>
                message.textContent = 'Registration successful! Your account is pending admin approval.';
            <?php else: ?>
                message.textContent = 'Registration successful! You can now login to your account.';
            <?php endif; ?>
            
            modal.classList.add('show');
            createConfetti();
            
            // Auto-redirect after 4 seconds
            setTimeout(() => {
                redirectToLogin();
            }, 4000);
        }

        function redirectToLogin() {
            window.location.href = 'login.php';
        }

        function createConfetti() {
            const confettiPieces = 50;
            const colors = ['#FF6B6B', '#4ECDC4', '#45B7D1', '#FFA07A', '#98D8C8', '#F7DC6F', '#BB8FCE'];
            
            for (let i = 0; i < confettiPieces; i++) {
                const confetti = document.createElement('div');
                confetti.className = 'confetti';
                confetti.style.left = Math.random() * 100 + '%';
                confetti.style.backgroundColor = colors[Math.floor(Math.random() * colors.length)];
                confetti.style.animation = `fall ${2 + Math.random() * 2}s linear`;
                document.body.appendChild(confetti);
                
                setTimeout(() => {
                    confetti.remove();
                }, 4000);
            }
        }

        const style = document.createElement('style');
        style.textContent = `
            @keyframes fall {
                to {
                    transform: translateY(100vh) rotate(360deg);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);
        <?php endif; ?>
    </script>
</body>
</html>
