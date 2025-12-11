<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('dashboard.php');
}

$user_type = isset($_GET['type']) && in_array($_GET['type'], ['creator', 'user']) ? $_GET['type'] : 'user';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $user_type = $_POST['user_type'];
    $country = trim($_POST['country']);

    // Basic validation
    if (empty($full_name) || empty($email) || empty($password)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } else {

        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $error = 'Email already registered. If you did not receive your verification email, check Spam or request a new one.';
        } else {

            // Generate verification token
            $verification_token = bin2hex(random_bytes(32));

            // Calculate trial expiration
            $trial_expires = date('Y-m-d', strtotime('+' . TRIAL_DAYS . ' days'));

            // Insert user record
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("INSERT INTO users 
                (full_name, email, phone, password, user_type, country, trial_expires, verification_token, email_verified)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

            if ($stmt->execute([
                $full_name, 
                $email, 
                $phone, 
                $hashed_password, 
                $user_type, 
                $country, 
                $trial_expires, 
                $verification_token, 
                0
            ])) {

                $user_id = $pdo->lastInsertId();

                // Initialize user points
                $stmt = $pdo->prepare("INSERT INTO user_points (user_id) VALUES (?)");
                $stmt->execute([$user_id]);

                // Send verification email
                require_once 'includes/email.php';
                $email_sent = sendVerificationEmail($email, $full_name, $verification_token, $user_type);

                if ($email_sent) {
                    $success = '
                        Registration successful! 🎉<br>
                        A verification email has been sent to <strong>' . htmlspecialchars($email) . '</strong>.<br><br>
                        <strong>Make sure to check your Inbox AND Spam/Junk folder.</strong><br>
                        Email delivery may take 1–5 minutes.<br><br>
                        If you do not receive it soon, you can request a new verification email.
                    ';

                    // Temp session for redirection
                    $_SESSION['temp_user_id'] = $user_id;
                    $_SESSION['temp_user_type'] = $user_type;
                    $_SESSION['temp_user_email'] = $email;

                } else {
                    $error = '
                        Registration completed, but we could not send your verification email.<br>
                        Please check your email spelling or contact support for manual activation.
                    ';
                }

            } else {
                $error = 'Registration failed. Please try again later.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a56d4;
            --secondary: #3f37c9;
            --success: #4cc9f0;
            --info: #4895ef;
            --warning: #f72585;
            --dark: #1d3557;
            --light: #f8f9fa;
            --gray: #6c757d;
            --light-gray: #e9ecef;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 20px 0;
        }
        
        .register-container {
            max-width: 1000px;
            width: 100%;
        }
        
        .register-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.1);
            overflow: hidden;
            display: flex;
            min-height: 650px;
        }
        
        .register-hero {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            padding: 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            width: 40%;
            position: relative;
            overflow: hidden;
        }
        
        .register-hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 100" preserveAspectRatio="none"><path d="M0,0 Q500,80 1000,0 L1000,100 L0,100 Z" fill="rgba(255,255,255,0.1)"/></svg>');
            background-size: cover;
            opacity: 0.3;
        }
        
        .register-hero-content {
            position: relative;
            z-index: 2;
        }
        
        .register-hero h2 {
            font-weight: 800;
            margin-bottom: 20px;
            font-size: 2.2rem;
        }
        
        .register-hero p {
            opacity: 0.9;
            margin-bottom: 30px;
            font-size: 1.1rem;
        }
        
        .feature-list {
            list-style: none;
            padding: 0;
        }
        
        .feature-list li {
            margin-bottom: 15px;
            display: flex;
            align-items: center;
        }
        
        .feature-list i {
            margin-right: 10px;
            background: rgba(255,255,255,0.2);
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .register-form-section {
            padding: 40px;
            width: 60%;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .form-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .form-header h3 {
            color: var(--dark);
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .form-header p {
            color: var(--gray);
        }
        
        .user-type-selector {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .user-type-card {
            flex: 1;
            border: 2px solid var(--light-gray);
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .user-type-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }
        
        .user-type-card.active {
            border-color: var(--primary);
            background: rgba(67, 97, 238, 0.05);
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(67, 97, 238, 0.1);
        }
        
        .user-type-card.active::before {
            transform: scaleX(1);
        }
        
        .user-type-card i {
            font-size: 2.5rem;
            margin-bottom: 15px;
            display: block;
            color: var(--primary);
        }
        
        .user-type-card h5 {
            margin-bottom: 10px;
            font-weight: 600;
        }
        
        .user-type-card p {
            font-size: 0.85rem;
            color: var(--gray);
            margin-bottom: 0;
        }
        
        .form-floating {
            margin-bottom: 20px;
        }
        
        .form-floating > .form-control {
            height: calc(3.5rem + 2px);
            line-height: 1.25;
            padding: 1rem 0.75rem;
        }
        
        .form-floating > label {
            padding: 1rem 0.75rem;
        }
        
        .password-strength {
            height: 5px;
            background: var(--light-gray);
            border-radius: 5px;
            margin-top: 5px;
            overflow: hidden;
        }
        
        .password-strength-bar {
            height: 100%;
            width: 0;
            border-radius: 5px;
            transition: all 0.3s ease;
        }
        
        .password-strength-weak {
            background: #dc3545;
            width: 25%;
        }
        
        .password-strength-fair {
            background: #fd7e14;
            width: 50%;
        }
        
        .password-strength-good {
            background: #ffc107;
            width: 75%;
        }
        
        .password-strength-strong {
            background: #198754;
            width: 100%;
        }
        
        .password-requirements {
            font-size: 0.8rem;
            color: var(--gray);
            margin-top: 5px;
        }
        
        .password-requirements ul {
            padding-left: 20px;
            margin-bottom: 0;
        }
        
        .password-requirements li {
            margin-bottom: 3px;
        }
        
        .password-requirements li.valid {
            color: #198754;
        }
        
        .password-requirements li.valid::before {
            content: '✓ ';
        }
        
        .form-check {
            margin-bottom: 25px;
        }
        
        .btn-register {
            background: var(--primary);
            border: none;
            padding: 15px;
            font-weight: 600;
            border-radius: 10px;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
        }
        
        .btn-register:hover {
            background: var(--primary-dark);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(67, 97, 238, 0.4);
        }
        
        .login-link {
            text-align: center;
            margin-top: 20px;
            color: var(--gray);
        }
        
        .login-link a {
            color: var(--primary);
            font-weight: 600;
            text-decoration: none;
        }
        
        .alert {
            border-radius: 10px;
            border: none;
            padding: 15px 20px;
        }
        
        .alert-danger {
            background: rgba(220, 53, 69, 0.1);
            color: #dc3545;
        }
        
        .alert-success {
            background: rgba(25, 135, 84, 0.1);
            color: #198754;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .register-card {
                flex-direction: column;
            }
            
            .register-hero, .register-form-section {
                width: 100%;
            }
            
            .register-hero {
                padding: 30px 20px;
            }
            
            .user-type-selector {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container register-container">
        <div class="register-card">
            <!-- Hero Section -->
            <div class="register-hero">
                <div class="register-hero-content">
                    <h2>Join BitPi Creators</h2>
                    <p>Start your journey to grow your social media presence or earn money by completing tasks.</p>
                    
                    <ul class="feature-list">
                        <li><i class="fas fa-check"></i> Grow your YouTube, Facebook & TikTok</li>
                        <li><i class="fas fa-check"></i> Earn money completing simple tasks</li>
                        <li><i class="fas fa-check"></i> Secure payment system</li>
                        <li><i class="fas fa-check"></i> Real-time analytics & tracking</li>
                        <li><i class="fas fa-check"></i> <?php echo TRIAL_DAYS; ?>-day free trial for creators</li>
                    </ul>
                    
                    <div class="mt-4">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <i class="fas fa-shield-alt fa-2x text-success"></i>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h5 class="mb-1">Secure & Trusted</h5>
                                <p class="mb-0">Your data is protected with industry-standard security</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Registration Form -->
            <div class="register-form-section">
                <div class="form-header">
                    <h3>Create Your Account</h3>
                    <p>Join thousands of creators and users today</p>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        <div class="mt-2">
                            <small>Didn't receive the email? <a href="#" id="resendVerification">Resend verification email</a></small>
                        </div>
                    </div>
                <?php endif; ?>
                
                <form method="POST" id="registerForm">
                    <!-- User Type Selection -->
                    <div class="user-type-selector">
                        <div class="user-type-card <?php echo $user_type === 'creator' ? 'active' : ''; ?>" data-type="creator">
                            <i class="fas fa-user-tie"></i>
                            <h5>Creator</h5>
                            <p>I want to grow my social media channels</p>
                        </div>
                        <div class="user-type-card <?php echo $user_type === 'user' ? 'active' : ''; ?>" data-type="user">
                            <i class="fas fa-users"></i>
                            <h5>User</h5>
                            <p>I want to earn money completing tasks</p>
                        </div>
                    </div>
                    <input type="hidden" name="user_type" id="userType" value="<?php echo $user_type; ?>">
                    
                    <!-- Personal Information -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-floating">
                                <input type="text" class="form-control" id="full_name" name="full_name" placeholder="John Doe" required value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>">
                                <label for="full_name"><i class="fas fa-user me-2"></i>Full Name</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating">
                                <select class="form-select" id="country" name="country" required>
                                    <option value="">Select Country</option>
                                    <option value="Nigeria" <?php echo (isset($_POST['country']) && $_POST['country'] === 'Nigeria') ? 'selected' : ''; ?>>Nigeria</option>
                                    <option value="Ghana" <?php echo (isset($_POST['country']) && $_POST['country'] === 'Ghana') ? 'selected' : ''; ?>>Ghana</option>
                                    <option value="Kenya" <?php echo (isset($_POST['country']) && $_POST['country'] === 'Kenya') ? 'selected' : ''; ?>>Kenya</option>
                                    <option value="South Africa" <?php echo (isset($_POST['country']) && $_POST['country'] === 'South Africa') ? 'selected' : ''; ?>>South Africa</option>
                                    <option value="United States" <?php echo (isset($_POST['country']) && $_POST['country'] === 'United States') ? 'selected' : ''; ?>>United States</option>
                                    <option value="United Kingdom" <?php echo (isset($_POST['country']) && $_POST['country'] === 'United Kingdom') ? 'selected' : ''; ?>>United Kingdom</option>
                                    <option value="Canada" <?php echo (isset($_POST['country']) && $_POST['country'] === 'Canada') ? 'selected' : ''; ?>>Canada</option>
                                </select>
                                <label for="country"><i class="fas fa-globe me-2"></i>Country</label>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Contact Information -->
                    <div class="form-floating">
                        <input type="email" class="form-control" id="email" name="email" placeholder="name@example.com" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                        <label for="email"><i class="fas fa-envelope me-2"></i>Email Address</label>
                    </div>
                    
                    <div class="form-floating">
                        <input type="tel" class="form-control" id="phone" name="phone" placeholder="+1234567890" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                        <label for="phone"><i class="fas fa-phone me-2"></i>Phone Number (Optional)</label>
                    </div>
                    
                    <!-- Password -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-floating position-relative">
                                <input type="password" class="form-control" id="password" name="password" placeholder="Password" required>
                                <label for="password"><i class="fas fa-lock me-2"></i>Password</label>
                                <span class="position-absolute top-50 end-0 translate-middle-y me-3" style="cursor: pointer;" id="togglePassword">
                                    <i class="fas fa-eye"></i>
                                </span>
                            </div>
                            <div class="password-strength">
                                <div class="password-strength-bar" id="passwordStrengthBar"></div>
                            </div>
                            <div class="password-requirements">
                                <ul>
                                    <li id="lengthReq">At least 6 characters</li>
                                    <li id="uppercaseReq">One uppercase letter</li>
                                    <li id="lowercaseReq">One lowercase letter</li>
                                    <li id="numberReq">One number</li>
                                </ul>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating position-relative">
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Confirm Password" required>
                                <label for="confirm_password"><i class="fas fa-lock me-2"></i>Confirm Password</label>
                                <span class="position-absolute top-50 end-0 translate-middle-y me-3" style="cursor: pointer;" id="toggleConfirmPassword">
                                    <i class="fas fa-eye"></i>
                                </span>
                            </div>
                            <div id="passwordMatch" class="mt-2 small"></div>
                        </div>
                    </div>
                    
                    <!-- Terms Agreement -->
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="terms" required>
                        <label class="form-check-label" for="terms">
                            I agree to the <a href="our-terms.php" class="text-primary">Terms of Service</a> and <a href="our-privacy.php" class="text-primary">Privacy Policy</a>
                        </label>
                    </div>
                    
                    <!-- Submit Button -->
                    <button type="submit" class="btn btn-primary btn-register w-100">
                        <i class="fas fa-user-plus me-2"></i>Create Account
                    </button>
                </form>
                
                <div class="login-link">
                    Already have an account? <a href="login.php">Login here</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // User type selection
        document.querySelectorAll('.user-type-card').forEach(card => {
            card.addEventListener('click', function() {
                document.querySelectorAll('.user-type-card').forEach(c => c.classList.remove('active'));
                this.classList.add('active');
                document.getElementById('userType').value = this.getAttribute('data-type');
            });
        });
        
        // Password visibility toggle
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const icon = this.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
        
        document.getElementById('toggleConfirmPassword').addEventListener('click', function() {
            const confirmPasswordInput = document.getElementById('confirm_password');
            const icon = this.querySelector('i');
            
            if (confirmPasswordInput.type === 'password') {
                confirmPasswordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                confirmPasswordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
        
        // Password strength indicator
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strengthBar = document.getElementById('passwordStrengthBar');
            const requirements = {
                length: document.getElementById('lengthReq'),
                uppercase: document.getElementById('uppercaseReq'),
                lowercase: document.getElementById('lowercaseReq'),
                number: document.getElementById('numberReq')
            };
            
            // Reset classes
            strengthBar.className = 'password-strength-bar';
            Object.values(requirements).forEach(req => {
                req.classList.remove('valid');
            });
            
            let strength = 0;
            
            // Check length
            if (password.length >= 6) {
                strength += 25;
                requirements.length.classList.add('valid');
            }
            
            // Check uppercase
            if (/[A-Z]/.test(password)) {
                strength += 25;
                requirements.uppercase.classList.add('valid');
            }
            
            // Check lowercase
            if (/[a-z]/.test(password)) {
                strength += 25;
                requirements.lowercase.classList.add('valid');
            }
            
            // Check number
            if (/[0-9]/.test(password)) {
                strength += 25;
                requirements.number.classList.add('valid');
            }
            
            // Update strength bar
            strengthBar.style.width = strength + '%';
            
            if (strength < 25) {
                strengthBar.classList.add('password-strength-weak');
            } else if (strength < 50) {
                strengthBar.classList.add('password-strength-fair');
            } else if (strength < 75) {
                strengthBar.classList.add('password-strength-good');
            } else {
                strengthBar.classList.add('password-strength-strong');
            }
            
            // Check password match
            checkPasswordMatch();
        });
        
        // Password match checker
        document.getElementById('confirm_password').addEventListener('input', checkPasswordMatch);
        
        function checkPasswordMatch() {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const matchIndicator = document.getElementById('passwordMatch');
            
            if (confirmPassword === '') {
                matchIndicator.innerHTML = '';
                return;
            }
            
            if (password === confirmPassword) {
                matchIndicator.innerHTML = '<i class="fas fa-check-circle text-success me-1"></i> Passwords match';
                matchIndicator.className = 'mt-2 small text-success';
            } else {
                matchIndicator.innerHTML = '<i class="fas fa-times-circle text-danger me-1"></i> Passwords do not match';
                matchIndicator.className = 'mt-2 small text-danger';
            }
        }
        
        // Form submission enhancement
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Please make sure your passwords match.');
                return;
            }
            
            if (password.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long.');
                return;
            }
            
            // Show loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Creating Account...';
            submitBtn.disabled = true;
        });
        
        // Resend verification email
        document.getElementById('resendVerification')?.addEventListener('click', function(e) {
            e.preventDefault();
            // In a real implementation, you would make an AJAX call to resend the verification email
            alert('Verification email has been resent. Please check your inbox.');
        });
    </script>
</body>
</html>