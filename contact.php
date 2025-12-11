<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);
    $user_type = $_POST['user_type'];
    
    // Basic validation
    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($message) < 10) {
        $error = 'Please provide a more detailed message (at least 10 characters).';
    } else {
        // In a real application, you would:
        // 1. Save to database
        // 2. Send email notification
        // 3. Possibly send auto-response
        
        // For now, we'll just show success message
        $success = 'Thank you for your message! We\'ll get back to you within 24 hours.';
        
        // Log the contact form submission (for debugging)
        error_log("Contact form submitted: $name ($email) - $subject");
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome@6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a56d4;
            --secondary: #3f37c9;
            --success: #4CAF50;
            --warning: #f39c12;
            --info: #17a2b8;
            --dark: #1d3557;
            --light: #f8f9fa;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
        }
        
        .navbar {
            background: rgba(29, 53, 87, 0.95) !important;
            backdrop-filter: blur(10px);
        }
        
        .contact-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .contact-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-top: 30px;
        }
        
        .contact-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            padding: 60px 40px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .contact-header::before {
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
        
        .header-content {
            position: relative;
            z-index: 2;
        }
        
        .contact-icon {
            font-size: 4rem;
            margin-bottom: 20px;
            display: block;
            animation: float 3s ease-in-out infinite;
        }
        
        .contact-header h1 {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 15px;
        }
        
        .contact-header p {
            font-size: 1.2rem;
            opacity: 0.9;
            margin-bottom: 0;
        }
        
        .contact-body {
            padding: 50px 40px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 50px;
        }
        
        .contact-form-section {
            animation: fadeInLeft 0.8s ease-out;
        }
        
        .contact-info-section {
            animation: fadeInRight 0.8s ease-out;
        }
        
        .section-title {
            color: var(--dark);
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
        }
        
        .section-title i {
            margin-right: 15px;
            color: var(--primary);
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-label {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 8px;
        }
        
        .form-control {
            padding: 15px;
            border: 2px solid #e9ecef;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.2rem rgba(67, 97, 238, 0.25);
        }
        
        textarea.form-control {
            min-height: 150px;
            resize: vertical;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            border: none;
            padding: 15px 40px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
            width: 100%;
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(67, 97, 238, 0.4);
        }
        
        .btn-primary:disabled {
            opacity: 0.7;
            transform: none;
            box-shadow: none;
        }
        
        .contact-methods {
            display: flex;
            flex-direction: column;
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .contact-method {
            display: flex;
            align-items: flex-start;
            padding: 25px;
            background: #f8f9fa;
            border-radius: 15px;
            transition: all 0.3s ease;
            border-left: 4px solid var(--primary);
        }
        
        .contact-method:hover {
            transform: translateX(10px);
            background: white;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .method-icon {
            font-size: 2rem;
            color: var(--primary);
            margin-right: 20px;
            min-width: 50px;
            text-align: center;
        }
        
        .method-content h4 {
            color: var(--dark);
            margin-bottom: 8px;
            font-weight: 600;
        }
        
        .method-content p {
            color: #6c757d;
            margin-bottom: 5px;
        }
        
        .method-content a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }
        
        .method-content a:hover {
            text-decoration: underline;
        }
        
        .faq-section {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 30px;
            border-radius: 15px;
            border-left: 4px solid var(--info);
        }
        
        .faq-section h3 {
            color: var(--dark);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
        }
        
        .faq-section h3 i {
            margin-right: 10px;
            color: var(--info);
        }
        
        .faq-item {
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #dee2e6;
        }
        
        .faq-item:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }
        
        .faq-question {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 5px;
        }
        
        .faq-answer {
            color: #6c757d;
            font-size: 0.95rem;
        }
        
        .social-links {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            justify-content: center;
        }
        
        .social-link {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 50px;
            height: 50px;
            background: var(--primary);
            color: white;
            border-radius: 50%;
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 1.2rem;
        }
        
        .social-link:hover {
            transform: translateY(-5px);
            background: var(--primary-dark);
            color: white;
        }
        
        .alert {
            border-radius: 12px;
            border: none;
            padding: 20px;
            margin-bottom: 30px;
            animation: fadeInUp 0.6s ease-out;
        }
        
        .alert-success {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            color: #155724;
            border-left: 4px solid var(--success);
        }
        
        .alert-danger {
            background: linear-gradient(135deg, #f8d7da 0%, #f1b0b7 100%);
            color: #721c24;
            border-left: 4px solid var(--danger);
        }
        
        .response-time {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            margin-top: 20px;
        }
        
        .response-time i {
            color: var(--warning);
            margin-right: 8px;
        }
        
        /* Animations */
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        
        @keyframes fadeInLeft {
            from {
                opacity: 0;
                transform: translateX(-30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        @keyframes fadeInRight {
            from {
                opacity: 0;
                transform: translateX(30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Responsive */
        @media (max-width: 992px) {
            .contact-body {
                grid-template-columns: 1fr;
                gap: 40px;
            }
            
            .contact-form-section,
            .contact-info-section {
                animation: fadeInUp 0.8s ease-out;
            }
        }
        
        @media (max-width: 768px) {
            .contact-header {
                padding: 40px 30px;
            }
            
            .contact-body {
                padding: 40px 30px;
            }
            
            .contact-header h1 {
                font-size: 2.5rem;
            }
            
            .section-title {
                font-size: 1.6rem;
            }
        }
        
        @media (max-width: 576px) {
            .contact-header {
                padding: 30px 20px;
            }
            
            .contact-body {
                padding: 30px 20px;
            }
            
            .contact-header h1 {
                font-size: 2rem;
            }
            
            .contact-method {
                flex-direction: column;
                text-align: center;
            }
            
            .method-icon {
                margin-right: 0;
                margin-bottom: 15px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-users me-2"></i>Creators Family
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="fas fa-home me-1"></i>Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="register.php">
                            <i class="fas fa-user-plus me-1"></i>Register
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="login.php">
                            <i class="fas fa-sign-in-alt me-1"></i>Login
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="contact-container">
        <div class="contact-card">
            <div class="contact-header">
                <div class="header-content">
                    <i class="fas fa-headset contact-icon"></i>
                    <h1>Contact Us</h1>
                    <p>We're here to help you succeed on Creators Family</p>
                </div>
            </div>
            
            <div class="contact-body">
                <!-- Contact Form -->
                <div class="contact-form-section">
                    <h2 class="section-title">
                        <i class="fas fa-paper-plane"></i>Send us a Message
                    </h2>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" id="contactForm">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="name" class="form-label">Full Name *</label>
                                    <input type="text" class="form-control" id="name" name="name" required 
                                           value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="email" class="form-label">Email Address *</label>
                                    <input type="email" class="form-control" id="email" name="email" required
                                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="user_type" class="form-label">I am a *</label>
                            <select class="form-control" id="user_type" name="user_type" required>
                                <option value="">Select Account Type</option>
                                <option value="creator" <?php echo (isset($_POST['user_type']) && $_POST['user_type'] === 'creator') ? 'selected' : ''; ?>>Creator</option>
                                <option value="user" <?php echo (isset($_POST['user_type']) && $_POST['user_type'] === 'user') ? 'selected' : ''; ?>>User</option>
                                <option value="potential" <?php echo (isset($_POST['user_type']) && $_POST['user_type'] === 'potential') ? 'selected' : ''; ?>>Potential Member</option>
                                <option value="other" <?php echo (isset($_POST['user_type']) && $_POST['user_type'] === 'other') ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="subject" class="form-label">Subject *</label>
                            <select class="form-control" id="subject" name="subject" required>
                                <option value="">Select a subject</option>
                                <option value="account" <?php echo (isset($_POST['subject']) && $_POST['subject'] === 'account') ? 'selected' : ''; ?>>Account Issues</option>
                                <option value="payment" <?php echo (isset($_POST['subject']) && $_POST['subject'] === 'payment') ? 'selected' : ''; ?>>Payment & Earnings</option>
                                <option value="technical" <?php echo (isset($_POST['subject']) && $_POST['subject'] === 'technical') ? 'selected' : ''; ?>>Technical Support</option>
                                <option value="feature" <?php echo (isset($_POST['subject']) && $_POST['subject'] === 'feature') ? 'selected' : ''; ?>>Feature Request</option>
                                <option value="partnership" <?php echo (isset($_POST['subject']) && $_POST['subject'] === 'partnership') ? 'selected' : ''; ?>>Partnership Inquiry</option>
                                <option value="other" <?php echo (isset($_POST['subject']) && $_POST['subject'] === 'other') ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="message" class="form-label">Message *</label>
                            <textarea class="form-control" id="message" name="message" required 
                                      placeholder="Please describe your issue or inquiry in detail..."><?php echo isset($_POST['message']) ? htmlspecialchars($_POST['message']) : ''; ?></textarea>
                            <small class="form-text text-muted">Minimum 10 characters</small>
                        </div>
                        
                        <button type="submit" class="btn btn-primary" id="submitBtn">
                            <i class="fas fa-paper-plane me-2"></i>Send Message
                        </button>
                        
                        <div class="response-time">
                            <i class="fas fa-clock"></i>
                            <strong>Typical Response Time:</strong> Within 24 hours during business days
                        </div>
                    </form>
                </div>
                
                <!-- Contact Information -->
                <div class="contact-info-section">
                    <h2 class="section-title">
                        <i class="fas fa-info-circle"></i>Get in Touch
                    </h2>
                    
                    <div class="contact-methods">
                        <div class="contact-method">
                            <div class="method-icon">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <div class="method-content">
                                <h4>Email Support</h4>
                                <p>For general inquiries and support</p>
                                <a href="mailto:support@creatorsfamily.com">support@creatorsfamily.com</a>
                            </div>
                        </div>
                        
                        <div class="contact-method">
                            <div class="method-icon">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="method-content">
                                <h4>Creator Partnerships</h4>
                                <p>For brand collaborations and partnerships</p>
                                <a href="mailto:partnerships@creatorsfamily.com">partnerships@creatorsfamily.com</a>
                            </div>
                        </div>
                        
                        <div class="contact-method">
                            <div class="method-icon">
                                <i class="fas fa-shield-alt"></i>
                            </div>
                            <div class="method-content">
                                <h4>Privacy & Legal</h4>
                                <p>For privacy concerns and legal matters</p>
                                <a href="mailto:legal@creatorsfamily.com">legal@creatorsfamily.com</a>
                            </div>
                        </div>
                        
                        <div class="contact-method">
                            <div class="method-icon">
                                <i class="fas fa-bug"></i>
                            </div>
                            <div class="method-content">
                                <h4>Technical Support</h4>
                                <p>For technical issues and bug reports</p>
                                <a href="mailto:tech@creatorsfamily.com">tech@creatorsfamily.com</a>
                            </div>
                        </div>
                    </div>
                    
                    <!-- FAQ Section -->
                    <div class="faq-section">
                        <h3><i class="fas fa-question-circle"></i>Quick Help</h3>
                        
                        <div class="faq-item">
                            <div class="faq-question">How do I reset my password?</div>
                            <div class="faq-answer">Use the "Forgot Password" link on the login page to reset your password via email.</div>
                        </div>
                        
                        <div class="faq-item">
                            <div class="faq-question">When will I receive my earnings?</div>
                            <div class="faq-answer">Earnings are processed within 3-5 business days after task completion and approval.</div>
                        </div>
                        
                        <div class="faq-item">
                            <div class="faq-question">How can I become a verified creator?</div>
                            <div class="faq-answer">Complete your profile, verify your social media accounts, and maintain good platform standing.</div>
                        </div>
                        
                        <div class="faq-item">
                            <div class="faq-question">What's the minimum withdrawal amount?</div>
                            <div class="faq-answer">The minimum withdrawal amount is $10 for all payment methods.</div>
                        </div>
                    </div>
                    
                    <!-- Social Links -->
                    <div class="social-links">
                        <a href="#" class="social-link" title="Facebook">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" class="social-link" title="Twitter">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="#" class="social-link" title="Instagram">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="#" class="social-link" title="LinkedIn">
                            <i class="fab fa-linkedin-in"></i>
                        </a>
                        <a href="#" class="social-link" title="YouTube">
                            <i class="fab fa-youtube"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Form validation and enhancement
        document.getElementById('contactForm').addEventListener('submit', function(e) {
            const submitBtn = document.getElementById('submitBtn');
            const message = document.getElementById('message').value;
            
            // Basic message length validation
            if (message.length < 10) {
                e.preventDefault();
                alert('Please provide a more detailed message (at least 10 characters).');
                return;
            }
            
            // Show loading state
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Sending...';
            submitBtn.disabled = true;
        });
        
        // Character counter for message
        const messageInput = document.getElementById('message');
        const charCounter = document.createElement('small');
        charCounter.className = 'form-text text-muted d-block mt-1';
        charCounter.innerHTML = '<span id="charCount">0</span> characters (minimum 10)';
        messageInput.parentNode.appendChild(charCounter);
        
        messageInput.addEventListener('input', function() {
            const charCount = this.value.length;
            document.getElementById('charCount').textContent = charCount;
            
            if (charCount < 10) {
                charCounter.style.color = '#dc3545';
            } else {
                charCounter.style.color = '#28a745';
            }
        });
        
        // Trigger initial count
        messageInput.dispatchEvent(new Event('input'));
        
        // Add smooth animations to contact methods
        document.querySelectorAll('.contact-method').forEach((method, index) => {
            method.style.animationDelay = (index * 0.1) + 's';
        });
    </script>
</body>
</html>