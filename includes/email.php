<?php
require_once 'config.php';
require_once __DIR__ . '/../vendor/autoload.php'; // Use Composer autoload

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;


// ----------------------------
// SMTP Settings
// ----------------------------
define('SMTP_HOST', 'mail.creatorsfamily.cfd');   // Outgoing server
define('SMTP_PORT', 465);                        // SSL port
define('SMTP_USER', 'noreply@creatorsfamily.cfd'); // Full email address
define('SMTP_PASS', 'PELVINnero12@@');     // Email account password
define('SMTP_SECURE', 'ssl');                   // Use 'ssl' because port 465
define('FROM_EMAIL', 'noreply@creatorsfamily.cfd');
define('FROM_NAME', 'Creators Family');


// ----------------------------
// Send Verification Email
// ----------------------------
function sendVerificationEmail($email, $name, $verification_token) {
    $verification_url = SITE_URL . "/verify-email.php?token=" . $verification_token;
    
    $subject = "Verify Your Creators Family Account 🔐";
    
    $html_content = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='utf-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Verify Your Email - Creators Family</title>
        <style>
            @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
            
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }
            
            body {
                font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                margin: 0;
                padding: 20px;
                min-height: 100vh;
            }
            
            .email-container {
                max-width: 600px;
                margin: 0 auto;
                background: white;
                border-radius: 20px;
                overflow: hidden;
                box-shadow: 0 20px 60px rgba(0,0,0,0.1);
            }
            
            .email-header {
                background: linear-gradient(135deg, #4361ee 0%, #3a0ca3 100%);
                color: white;
                padding: 40px 30px;
                text-align: center;
                position: relative;
                overflow: hidden;
            }
            
            .email-header::before {
                content: '';
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: url('data:image/svg+xml,<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 1000 100\" preserveAspectRatio=\"none\"><path d=\"M0,0 Q500,80 1000,0 L1000,100 L0,100 Z\" fill=\"rgba(255,255,255,0.1)\"/></svg>');
                background-size: cover;
                opacity: 0.3;
            }
            
            .logo {
                font-size: 2.5rem;
                margin-bottom: 15px;
            }
            
            .email-header h1 {
                font-size: 2.2rem;
                font-weight: 700;
                margin-bottom: 10px;
                position: relative;
                z-index: 2;
            }
            
            .email-header p {
                font-size: 1.1rem;
                opacity: 0.9;
                position: relative;
                z-index: 2;
            }
            
            .email-content {
                padding: 40px 30px;
                background: white;
            }
            
            .welcome-section {
                text-align: center;
                margin-bottom: 30px;
            }
            
            .welcome-icon {
                font-size: 4rem;
                color: #4361ee;
                margin-bottom: 20px;
            }
            
            .welcome-section h2 {
                color: #1d3557;
                font-size: 1.8rem;
                font-weight: 600;
                margin-bottom: 15px;
            }
            
            .welcome-section p {
                color: #6c757d;
                font-size: 1.1rem;
                line-height: 1.6;
            }
            
            .verification-section {
                background: #f8f9fa;
                border-radius: 15px;
                padding: 30px;
                text-align: center;
                margin: 30px 0;
                border: 1px solid #e9ecef;
            }
            
            .verification-icon {
                font-size: 3rem;
                color: #4cc9f0;
                margin-bottom: 20px;
            }
            
            .verification-section h3 {
                color: #1d3557;
                font-size: 1.4rem;
                margin-bottom: 15px;
                font-weight: 600;
            }
            
            .verification-section p {
                color: #6c757d;
                margin-bottom: 25px;
                line-height: 1.6;
            }
            
            .verify-button {
                display: inline-block;
                background: linear-gradient(135deg, #4361ee 0%, #3a0ca3 100%);
                color: white;
                padding: 16px 40px;
                text-decoration: none;
                border-radius: 50px;
                font-weight: 600;
                font-size: 1.1rem;
                transition: all 0.3s ease;
                box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
                margin: 15px 0;
            }
            
            .verify-button:hover {
                transform: translateY(-2px);
                box-shadow: 0 8px 25px rgba(67, 97, 238, 0.4);
            }
            
            .link-backup {
                background: white;
                padding: 15px;
                border-radius: 10px;
                border: 1px solid #e9ecef;
                margin: 20px 0;
                word-break: break-all;
            }
            
            .link-backup a {
                color: #4361ee;
                text-decoration: none;
                font-size: 0.9rem;
            }
            
            .expiry-notice {
                background: #fff3cd;
                border: 1px solid #ffeaa7;
                border-radius: 10px;
                padding: 15px;
                text-align: center;
                margin: 20px 0;
            }
            
            .expiry-notice i {
                color: #f39c12;
                margin-right: 8px;
            }
            
            .features-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 20px;
                margin: 40px 0;
            }
            
            .feature-item {
                text-align: center;
                padding: 20px;
                background: #f8f9fa;
                border-radius: 10px;
                transition: transform 0.3s ease;
            }
            
            .feature-item:hover {
                transform: translateY(-5px);
            }
            
            .feature-icon {
                font-size: 2.5rem;
                color: #4361ee;
                margin-bottom: 15px;
            }
            
            .feature-item h4 {
                color: #1d3557;
                font-size: 1.1rem;
                margin-bottom: 10px;
                font-weight: 600;
            }
            
            .feature-item p {
                color: #6c757d;
                font-size: 0.9rem;
            }
            
            .email-footer {
                background: #1d3557;
                color: white;
                padding: 40px 30px;
                text-align: center;
            }
            
            .footer-logo {
                font-size: 2rem;
                margin-bottom: 20px;
            }
            
            .social-links {
                margin: 25px 0;
            }
            
            .social-links a {
                display: inline-block;
                width: 40px;
                height: 40px;
                background: rgba(255,255,255,0.1);
                border-radius: 50%;
                margin: 0 8px;
                text-align: center;
                line-height: 40px;
                color: white;
                text-decoration: none;
                transition: all 0.3s ease;
            }
            
            .social-links a:hover {
                background: #4361ee;
                transform: translateY(-3px);
            }
            
            .footer-links {
                margin: 20px 0;
            }
            
            .footer-links a {
                color: rgba(255,255,255,0.7);
                text-decoration: none;
                margin: 0 15px;
                font-size: 0.9rem;
                transition: color 0.3s ease;
            }
            
            .footer-links a:hover {
                color: white;
            }
            
            .copyright {
                color: rgba(255,255,255,0.5);
                font-size: 0.8rem;
                margin-top: 20px;
            }
            
            @media (max-width: 600px) {
                .email-content {
                    padding: 30px 20px;
                }
                
                .email-header {
                    padding: 30px 20px;
                }
                
                .features-grid {
                    grid-template-columns: 1fr;
                }
                
                .verify-button {
                    padding: 14px 30px;
                    font-size: 1rem;
                }
            }
        </style>
    </head>
    <body>
        <div class='email-container'>
            <!-- Header -->
            <div class='email-header'>
                <div class='logo'>👥</div>
                <h1>Creators Family</h1>
                <p>Verify Your Email Address</p>
            </div>
            
            <!-- Content -->
            <div class='email-content'>
                <!-- Welcome Section -->
                <div class='welcome-section'>
                    <div class='welcome-icon'>👋</div>
                    <h2>Hello, $name!</h2>
                    <p>Welcome to Creators Family! We're excited to have you on board. To get started, please verify your email address.</p>
                </div>
                
                <!-- Verification Section -->
                <div class='verification-section'>
                    <div class='verification-icon'>🔐</div>
                    <h3>Verify Your Email Address</h3>
                    <p>Click the button below to verify your email and activate your account. This helps us ensure the security of your account.</p>
                    
                    <a href='$verification_url' class='verify-button'>
                        <i class='fas fa-shield-alt'></i> Verify Email Address
                    </a>
                    
                    <div class='link-backup'>
                        <p><strong>Or copy this link:</strong><br>
                        <a href='$verification_url'>$verification_url</a></p>
                    </div>
                    
                    <div class='expiry-notice'>
                        <i class='fas fa-clock'></i> This verification link will expire in 24 hours
                    </div>
                </div>
                
                <!-- Features Grid -->
                <div class='features-grid'>
                    <div class='feature-item'>
                        <div class='feature-icon'>🚀</div>
                        <h4>Grow Your Audience</h4>
                        <p>Reach more followers across all social platforms</p>
                    </div>
                    <div class='feature-item'>
                        <div class='feature-icon'>💰</div>
                        <h4>Earn Money</h4>
                        <p>Monetize your content and complete tasks</p>
                    </div>
                    <div class='feature-item'>
                        <div class='feature-icon'>📊</div>
                        <h4>Track Performance</h4>
                        <p>Monitor your growth with detailed analytics</p>
                    </div>
                </div>
            </div>
            
            <!-- Footer -->
            <div class='email-footer'>
                <div class='footer-logo'>👥 Creators Family</div>
                <p>Connecting creators and users to build amazing communities</p>
                
                <div class='social-links'>
                    <a href='#'>📘</a>
                    <a href='#'>🐦</a>
                    <a href='#'>📷</a>
                    <a href='#'>💼</a>
                </div>
                
                <div class='footer-links'>
                    <a href='".SITE_URL."'>Website</a>
                    <a href='".SITE_URL."/our-privacy.php'>Privacy Policy</a>
                    <a href='".SITE_URL."/our-terms.php'>Terms of Service</a>
                    <a href='".SITE_URL."/contact.php'>Contact Us</a>
                </div>
                
                <div class='copyright'>
                    &copy; ".date('Y')." Creators Family. All rights reserved.<br>
                    Building the future of creator economy
                </div>
            </div>
        </div>
    </body>
    </html>
    ";
    
    return sendSMTPEmail($email, $name, $subject, $html_content);
}

// ----------------------------
// Send Welcome Email
// ----------------------------
function sendWelcomeEmail($email, $name, $user_type) {
    $dashboard_url = SITE_URL . "/dashboard.php";
    
    $subject = "Welcome to Creators Family! 🎉";
    
    $user_features = $user_type === 'creator' ? "
        <div class='feature-item'>
            <div class='feature-icon'>📈</div>
            <h4>Grow Your Channels</h4>
            <p>Boost your YouTube, TikTok, and Instagram presence</p>
        </div>
        <div class='feature-item'>
            <div class='feature-icon'>👥</div>
            <h4>Engage Audience</h4>
            <p>Connect with real users who love your content</p>
        </div>
        <div class='feature-item'>
            <div class='feature-icon'>💸</div>
            <h4>Monetize Content</h4>
            <p>Earn from your social media campaigns</p>
        </div>
    " : "
        <div class='feature-item'>
            <div class='feature-icon'>💰</div>
            <h4>Earn Money</h4>
            <p>Get paid for completing simple social tasks</p>
        </div>
        <div class='feature-item'>
            <div class='feature-icon'>⚡</div>
            <h4>Quick Tasks</h4>
            <p>Complete tasks in minutes from your phone</p>
        </div>
        <div class='feature-item'>
            <div class='feature-icon'>🔄</div>
            <h4>Flexible Work</h4>
            <p>Work whenever you want, wherever you are</p>
        </div>
    ";
    
    $html_content = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='utf-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Welcome to Creators Family</title>
        <style>
            @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
            
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }
            
            body {
                font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                margin: 0;
                padding: 20px;
                min-height: 100vh;
            }
            
            .email-container {
                max-width: 600px;
                margin: 0 auto;
                background: white;
                border-radius: 20px;
                overflow: hidden;
                box-shadow: 0 20px 60px rgba(0,0,0,0.1);
            }
            
            .email-header {
                background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%);
                color: white;
                padding: 50px 30px;
                text-align: center;
                position: relative;
                overflow: hidden;
            }
            
            .email-header::before {
                content: '';
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: url('data:image/svg+xml,<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 1000 100\" preserveAspectRatio=\"none\"><path d=\"M0,0 Q500,80 1000,0 L1000,100 L0,100 Z\" fill=\"rgba(255,255,255,0.1)\"/></svg>');
                background-size: cover;
                opacity: 0.3;
            }
            
            .success-icon {
                font-size: 4rem;
                margin-bottom: 20px;
            }
            
            .email-header h1 {
                font-size: 2.5rem;
                font-weight: 700;
                margin-bottom: 10px;
                position: relative;
                z-index: 2;
            }
            
            .email-header p {
                font-size: 1.2rem;
                opacity: 0.9;
                position: relative;
                z-index: 2;
            }
            
            .email-content {
                padding: 40px 30px;
                background: white;
            }
            
            .welcome-section {
                text-align: center;
                margin-bottom: 40px;
            }
            
            .welcome-section h2 {
                color: #1d3557;
                font-size: 2rem;
                font-weight: 600;
                margin-bottom: 20px;
            }
            
            .welcome-section p {
                color: #6c757d;
                font-size: 1.1rem;
                line-height: 1.6;
                margin-bottom: 15px;
            }
            
            .user-type-badge {
                display: inline-block;
                background: linear-gradient(135deg, #4361ee 0%, #3a0ca3 100%);
                color: white;
                padding: 8px 20px;
                border-radius: 20px;
                font-weight: 600;
                margin: 10px 0;
            }
            
            .dashboard-section {
                background: #f8f9fa;
                border-radius: 15px;
                padding: 30px;
                text-align: center;
                margin: 30px 0;
                border: 1px solid #e9ecef;
            }
            
            .dashboard-icon {
                font-size: 3rem;
                color: #4CAF50;
                margin-bottom: 20px;
            }
            
            .dashboard-button {
                display: inline-block;
                background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%);
                color: white;
                padding: 16px 40px;
                text-decoration: none;
                border-radius: 50px;
                font-weight: 600;
                font-size: 1.1rem;
                transition: all 0.3s ease;
                box-shadow: 0 5px 15px rgba(76, 175, 80, 0.3);
                margin: 15px 0;
            }
            
            .dashboard-button:hover {
                transform: translateY(-2px);
                box-shadow: 0 8px 25px rgba(76, 175, 80, 0.4);
            }
            
            .features-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 20px;
                margin: 40px 0;
            }
            
            .feature-item {
                text-align: center;
                padding: 25px 20px;
                background: white;
                border-radius: 15px;
                border: 1px solid #e9ecef;
                transition: all 0.3s ease;
            }
            
            .feature-item:hover {
                transform: translateY(-5px);
                box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            }
            
            .feature-icon {
                font-size: 2.5rem;
                color: #4CAF50;
                margin-bottom: 15px;
            }
            
            .feature-item h4 {
                color: #1d3557;
                font-size: 1.1rem;
                margin-bottom: 10px;
                font-weight: 600;
            }
            
            .feature-item p {
                color: #6c757d;
                font-size: 0.9rem;
                line-height: 1.5;
            }
            
            .support-section {
                background: #e3f2fd;
                border-radius: 15px;
                padding: 25px;
                text-align: center;
                margin: 30px 0;
                border: 1px solid #bbdefb;
            }
            
            .support-icon {
                font-size: 2.5rem;
                color: #2196F3;
                margin-bottom: 15px;
            }
            
            .email-footer {
                background: #1d3557;
                color: white;
                padding: 40px 30px;
                text-align: center;
            }
            
            .footer-logo {
                font-size: 2rem;
                margin-bottom: 20px;
            }
            
            .social-links {
                margin: 25px 0;
            }
            
            .social-links a {
                display: inline-block;
                width: 40px;
                height: 40px;
                background: rgba(255,255,255,0.1);
                border-radius: 50%;
                margin: 0 8px;
                text-align: center;
                line-height: 40px;
                color: white;
                text-decoration: none;
                transition: all 0.3s ease;
            }
            
            .social-links a:hover {
                background: #4CAF50;
                transform: translateY(-3px);
            }
            
            .footer-links {
                margin: 20px 0;
            }
            
            .footer-links a {
                color: rgba(255,255,255,0.7);
                text-decoration: none;
                margin: 0 15px;
                font-size: 0.9rem;
                transition: color 0.3s ease;
            }
            
            .footer-links a:hover {
                color: white;
            }
            
            .copyright {
                color: rgba(255,255,255,0.5);
                font-size: 0.8rem;
                margin-top: 20px;
            }
            
            @media (max-width: 600px) {
                .email-content {
                    padding: 30px 20px;
                }
                
                .email-header {
                    padding: 40px 20px;
                }
                
                .features-grid {
                    grid-template-columns: 1fr;
                }
                
                .dashboard-button {
                    padding: 14px 30px;
                    font-size: 1rem;
                }
            }
        </style>
    </head>
    <body>
        <div class='email-container'>
            <!-- Header -->
            <div class='email-header'>
                <div class='success-icon'>🎉</div>
                <h1>Welcome to Creators Family!</h1>
                <p>Your account is now active and ready to use</p>
            </div>
            
            <!-- Content -->
            <div class='email-content'>
                <!-- Welcome Section -->
                <div class='welcome-section'>
                    <h2>Hello, $name!</h2>
                    <p>Congratulations! Your email has been successfully verified and your Creators Family account is now active.</p>
                    
                    <div class='user-type-badge'>
                        " . ucfirst($user_type) . " Account
                    </div>
                    
                    <p>You're all set to start your journey with us. Get ready to explore amazing opportunities!</p>
                </div>
                
                <!-- Features Grid -->
                <div class='features-grid'>
                    $user_features
                </div>
                
                <!-- Dashboard Section -->
                <div class='dashboard-section'>
                    <div class='dashboard-icon'>🚀</div>
                    <h3>Ready to Get Started?</h3>
                    <p>Access your dashboard to begin your journey with Creators Family</p>
                    
                    <a href='$dashboard_url' class='dashboard-button'>
                        Go to Dashboard
                    </a>
                </div>
                
                <!-- Support Section -->
                <div class='support-section'>
                    <div class='support-icon'>💬</div>
                    <h3>Need Help?</h3>
                    <p>Our support team is here to help you succeed. Don't hesitate to reach out if you have any questions.</p>
                    <p><strong>Email:</strong> support@creatorsfamily.com</p>
                </div>
            </div>
            
            <!-- Footer -->
            <div class='email-footer'>
                <div class='footer-logo'>👥 Creators Family</div>
                <p>Empowering creators and users to build amazing communities together</p>
                
                <div class='social-links'>
                    <a href='#'>📘</a>
                    <a href='#'>🐦</a>
                    <a href='#'>📷</a>
                    <a href='#'>💼</a>
                </div>
                
                <div class='footer-links'>
                    <a href='".SITE_URL."'>Website</a>
                    <a href='".SITE_URL."/our-privacy.php'>Privacy Policy</a>
                    <a href='".SITE_URL."/our-terms.php'>Terms of Service</a>
                    <a href='".SITE_URL."/contact.php'>Contact Us</a>
                </div>
                
                <div class='copyright'>
                    &copy; ".date('Y')." Creators Family. All rights reserved.<br>
                    Building the future of creator economy, one connection at a time
                </div>
            </div>
        </div>
    </body>
    </html>
    ";
    
    return sendSMTPEmail($email, $name, $subject, $html_content);
}

// ----------------------------
// PHPMailer SMTP Function
// ----------------------------
function sendSMTPEmail($to_email, $to_name, $subject, $html_content) {
    $mail = new PHPMailer(true);

    try {
        //Server settings
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = SMTP_SECURE;
        $mail->Port       = SMTP_PORT;

        //Recipients
        $mail->setFrom(FROM_EMAIL, FROM_NAME);
        $mail->addAddress($to_email, $to_name);

        //Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $html_content;

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}
?>