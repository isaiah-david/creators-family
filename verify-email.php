<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$success = '';
$error = '';

if (isset($_GET['token'])) {
    $token = $_GET['token'];
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE verification_token = ? AND email_verified = FALSE");
    $stmt->execute([$token]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        // Verify email
        $stmt = $pdo->prepare("UPDATE users SET email_verified = TRUE, verification_token = NULL WHERE id = ?");
        if ($stmt->execute([$user['id']])) {
            // Send welcome email
            require_once 'includes/email.php';
            sendWelcomeEmail($user['email'], $user['full_name'], $user['user_type']);
            
            $success = 'Email verified successfully! You can now login to your account.';
            
            // If this is a creator, they need to complete payment
            if ($user['user_type'] === 'creator') {
                $_SESSION['temp_user_id'] = $user['id'];
            }
        } else {
            $error = 'Verification failed. Please try again.';
        }
    } else {
        $error = 'Invalid or expired verification token.';
    }
} else {
    $error = 'No verification token provided.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome@6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a56d4;
            --secondary: #3f37c9;
            --success: #4CAF50;
            --success-light: #4ade80;
            --danger: #e63946;
            --warning: #f39c12;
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
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }
        
        body::before {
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
        
        .verification-container {
            max-width: 500px;
            width: 100%;
            position: relative;
            z-index: 2;
        }
        
        .verification-card {
            background: white;
            border-radius: 24px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.15);
            overflow: hidden;
            text-align: center;
            transform: translateY(0);
            transition: all 0.4s ease;
            border: 1px solid rgba(255,255,255,0.2);
            backdrop-filter: blur(10px);
        }
        
        .verification-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 35px 70px rgba(0,0,0,0.2);
        }
        
        .verification-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            padding: 50px 40px;
            position: relative;
            overflow: hidden;
        }
        
        .verification-header::before {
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
        
        .logo-icon {
            font-size: 4rem;
            margin-bottom: 20px;
            display: block;
            animation: float 3s ease-in-out infinite;
        }
        
        .verification-header h1 {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 10px;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .verification-header p {
            font-size: 1.2rem;
            opacity: 0.9;
            margin-bottom: 0;
        }
        
        .verification-body {
            padding: 50px 40px;
            background: white;
        }
        
        .verification-icon {
            font-size: 5rem;
            margin-bottom: 30px;
            display: block;
            animation: scaleIn 0.6s ease-out;
        }
        
        .status-title {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 20px;
            animation: fadeInUp 0.8s ease-out;
        }
        
        .status-message {
            font-size: 1.1rem;
            line-height: 1.6;
            margin-bottom: 35px;
            color: #6c757d;
            animation: fadeInUp 1s ease-out;
        }
        
        .success { 
            color: var(--success); 
        }
        
        .error { 
            color: var(--danger); 
        }
        
        .btn-group-vertical {
            gap: 15px;
            animation: fadeInUp 1.2s ease-out;
        }
        
        .btn {
            padding: 15px 30px;
            font-weight: 600;
            border-radius: 12px;
            border: none;
            transition: all 0.3s ease;
            font-size: 1.1rem;
            position: relative;
            overflow: hidden;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(67, 97, 238, 0.4);
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--secondary) 100%);
        }
        
        .btn-success {
            background: linear-gradient(135deg, var(--success) 0%, var(--success-light) 100%);
            box-shadow: 0 5px 15px rgba(76, 175, 80, 0.3);
        }
        
        .btn-success:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(76, 175, 80, 0.4);
        }
        
        .btn-outline-secondary {
            border: 2px solid #e9ecef;
            color: #6c757d;
            background: transparent;
        }
        
        .btn-outline-secondary:hover {
            background: #f8f9fa;
            border-color: #dee2e6;
            transform: translateY(-3px);
            color: var(--dark);
        }
        
        .user-type-badge {
            display: inline-block;
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%);
            color: white;
            padding: 8px 20px;
            border-radius: 20px;
            font-weight: 600;
            margin: 15px 0;
            font-size: 0.9rem;
            box-shadow: 0 3px 10px rgba(255, 107, 107, 0.3);
        }
        
        .confetti {
            position: absolute;
            width: 10px;
            height: 10px;
            background: var(--success);
            border-radius: 50%;
            animation: confetti-fall 5s linear infinite;
        }
        
        .pulse {
            animation: pulse 2s infinite;
        }
        
        /* Animations */
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        
        @keyframes scaleIn {
            0% { transform: scale(0); opacity: 0; }
            70% { transform: scale(1.1); }
            100% { transform: scale(1); opacity: 1; }
        }
        
        @keyframes fadeInUp {
            0% { 
                opacity: 0;
                transform: translateY(30px);
            }
            100% { 
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        @keyframes confetti-fall {
            0% { 
                transform: translateY(-100px) rotate(0deg);
                opacity: 1;
            }
            100% { 
                transform: translateY(1000px) rotate(720deg);
                opacity: 0;
            }
        }
        
        /* Success specific styles */
        .success-card .verification-header {
            background: linear-gradient(135deg, var(--success) 0%, #45a049 100%);
        }
        
        .success-card .btn-primary {
            background: linear-gradient(135deg, var(--success) 0%, #45a049 100%);
            box-shadow: 0 5px 15px rgba(76, 175, 80, 0.3);
        }
        
        .success-card .btn-primary:hover {
            background: linear-gradient(135deg, #45a049 0%, #388e3c 100%);
            box-shadow: 0 8px 25px rgba(76, 175, 80, 0.4);
        }
        
        /* Error specific styles */
        .error-card .verification-header {
            background: linear-gradient(135deg, #e63946 0%, #d00000 100%);
        }
        
        /* Feature highlights */
        .feature-highlights {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 15px;
            margin: 30px 0;
        }
        
        .feature-item {
            text-align: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 12px;
            transition: all 0.3s ease;
        }
        
        .feature-item:hover {
            transform: translateY(-5px);
            background: white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .feature-icon {
            font-size: 1.8rem;
            margin-bottom: 8px;
            color: var(--primary);
        }
        
        .feature-text {
            font-size: 0.8rem;
            color: #6c757d;
            font-weight: 500;
        }
        
        /* Responsive */
        @media (max-width: 576px) {
            .verification-header {
                padding: 40px 30px;
            }
            
            .verification-body {
                padding: 40px 30px;
            }
            
            .verification-header h1 {
                font-size: 2rem;
            }
            
            .status-title {
                font-size: 1.7rem;
            }
            
            .logo-icon {
                font-size: 3.5rem;
            }
            
            .verification-icon {
                font-size: 4rem;
            }
        }
        
        @media (max-width: 400px) {
            .verification-header {
                padding: 30px 20px;
            }
            
            .verification-body {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>
    <?php if ($success): ?>
        <!-- Confetti effect for success -->
        <div id="confetti-container"></div>
    <?php endif; ?>
    
    <div class="verification-container">
        <div class="verification-card <?php echo $success ? 'success-card' : 'error-card'; ?>">
            <div class="verification-header">
                <div class="header-content">
                    <i class="fas fa-envelope-open-text logo-icon"></i>
                    <h1>Email Verification</h1>
                    <p>Creators Family</p>
                </div>
            </div>
            
            <div class="verification-body">
                <?php if ($success): ?>
                    <!-- Success State -->
                    <i class="fas fa-check-circle verification-icon success pulse"></i>
                    <h2 class="status-title text-success">Verification Successful!</h2>
                    <p class="status-message"><?php echo $success; ?></p>
                    
                    <?php if (isset($user) && $user['user_type'] === 'creator'): ?>
                        <div class="user-type-badge">
                            <i class="fas fa-crown me-2"></i>Creator Account
                        </div>
                    <?php endif; ?>
                    
                    <!-- Feature Highlights -->
                    <div class="feature-highlights">
                        <div class="feature-item">
                            <div class="feature-icon">🚀</div>
                            <div class="feature-text">Get Started</div>
                        </div>
                        <div class="feature-item">
                            <div class="feature-icon">💰</div>
                            <div class="feature-text">Earn Money</div>
                        </div>
                        <div class="feature-item">
                            <div class="feature-icon">👥</div>
                            <div class="feature-text">Join Community</div>
                        </div>
                    </div>
                    
                    <div class="btn-group-vertical">
                        <?php if (isset($user) && $user['user_type'] === 'creator'): ?>
                            <a href="payment.php?type=membership" class="btn btn-success">
                                <i class="fas fa-credit-card me-2"></i>Complete Payment & Get Started
                            </a>
                        <?php else: ?>
                            <a href="login.php" class="btn btn-success">
                                <i class="fas fa-sign-in-alt me-2"></i>Login to Your Account
                            </a>
                        <?php endif; ?>
                        <a href="index.php" class="btn btn-outline-secondary">
                            <i class="fas fa-home me-2"></i>Explore Homepage
                        </a>
                    </div>
                    
                <?php else: ?>
                    <!-- Error State -->
                    <i class="fas fa-times-circle verification-icon error"></i>
                    <h2 class="status-title text-danger">Verification Failed</h2>
                    <p class="status-message"><?php echo $error; ?></p>
                    
                    <div class="btn-group-vertical">
                        <a href="register.php" class="btn btn-primary">
                            <i class="fas fa-user-plus me-2"></i>Create New Account
                        </a>
                        <a href="index.php" class="btn btn-outline-secondary">
                            <i class="fas fa-home me-2"></i>Return to Homepage
                        </a>
                        <a href="contact.php" class="btn btn-outline-secondary">
                            <i class="fas fa-headset me-2"></i>Contact Support
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <?php if ($success): ?>
    <script>
        // Confetti effect
        function createConfetti() {
            const container = document.getElementById('confetti-container');
            const colors = ['#4361ee', '#4CAF50', '#ff6b6b', '#ffd166', '#06d6a0'];
            
            for (let i = 0; i < 50; i++) {
                const confetti = document.createElement('div');
                confetti.className = 'confetti';
                confetti.style.left = Math.random() * 100 + 'vw';
                confetti.style.background = colors[Math.floor(Math.random() * colors.length)];
                confetti.style.width = Math.random() * 10 + 5 + 'px';
                confetti.style.height = confetti.style.width;
                confetti.style.animationDelay = Math.random() * 5 + 's';
                confetti.style.animationDuration = Math.random() * 3 + 3 + 's';
                container.appendChild(confetti);
            }
        }
        
        // Create confetti on page load
        document.addEventListener('DOMContentLoaded', createConfetti);
        
        // Add subtle hover effect to card
        const card = document.querySelector('.verification-card');
        card.addEventListener('mouseenter', () => {
            card.style.transform = 'translateY(-10px) scale(1.02)';
        });
        
        card.addEventListener('mouseleave', () => {
            card.style.transform = 'translateY(-10px) scale(1)';
        });
    </script>
    <?php endif; ?>
</body>
</html>