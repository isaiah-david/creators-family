<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms of Service - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome@6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a56d4;
            --secondary: #3f37c9;
            --success: #4CAF50;
            --warning: #f39c12;
            --danger: #e63946;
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
        
        .terms-container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .terms-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-top: 30px;
        }
        
        .terms-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            padding: 60px 40px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .terms-header::before {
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
        
        .terms-icon {
            font-size: 4rem;
            margin-bottom: 20px;
            display: block;
        }
        
        .terms-header h1 {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 15px;
        }
        
        .terms-header p {
            font-size: 1.2rem;
            opacity: 0.9;
            margin-bottom: 0;
        }
        
        .terms-body {
            padding: 50px 40px;
        }
        
        .last-updated {
            background: #f8f9fa;
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            border-left: 4px solid var(--primary);
        }
        
        .last-updated strong {
            color: var(--primary);
        }
        
        .section {
            margin-bottom: 40px;
            animation: fadeInUp 0.6s ease-out;
        }
        
        .section-title {
            color: var(--dark);
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e9ecef;
            display: flex;
            align-items: center;
        }
        
        .section-title i {
            margin-right: 15px;
            color: var(--primary);
        }
        
        .section-content {
            color: #555;
            font-size: 1.1rem;
            line-height: 1.7;
        }
        
        .section-content h4 {
            color: var(--dark);
            margin: 25px 0 15px 0;
            font-weight: 600;
        }
        
        .section-content ul, .section-content ol {
            margin: 15px 0;
            padding-left: 25px;
        }
        
        .section-content li {
            margin-bottom: 10px;
        }
        
        .warning-box {
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
            border-left: 4px solid var(--warning);
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        
        .info-box {
            background: linear-gradient(135deg, #d1ecf1 0%, #bee5eb 100%);
            border-left: 4px solid var(--primary);
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        
        .prohibited-list {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 25px;
            margin: 20px 0;
        }
        
        .prohibited-list h4 {
            color: var(--danger);
            margin-bottom: 15px;
        }
        
        .user-types {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin: 25px 0;
        }
        
        .user-type-card {
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 15px;
            padding: 25px;
            transition: all 0.3s ease;
        }
        
        .user-type-card:hover {
            transform: translateY(-5px);
            border-color: var(--primary);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .user-type-card.creator {
            border-top: 4px solid var(--primary);
        }
        
        .user-type-card.user {
            border-top: 4px solid var(--success);
        }
        
        .user-type-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
            display: block;
        }
        
        .creator .user-type-icon {
            color: var(--primary);
        }
        
        .user .user-type-icon {
            color: var(--success);
        }
        
        .contact-info {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            text-align: center;
            margin-top: 40px;
        }
        
        .contact-info h3 {
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        .contact-info a {
            color: white;
            text-decoration: none;
            font-weight: 600;
        }
        
        .contact-info a:hover {
            text-decoration: underline;
        }
        
        .back-to-home {
            text-align: center;
            margin-top: 40px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            border: none;
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(67, 97, 238, 0.4);
        }
        
        /* Animations */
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
        @media (max-width: 768px) {
            .terms-header {
                padding: 40px 30px;
            }
            
            .terms-body {
                padding: 40px 30px;
            }
            
            .terms-header h1 {
                font-size: 2.5rem;
            }
            
            .section-title {
                font-size: 1.6rem;
            }
            
            .user-types {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 576px) {
            .terms-header {
                padding: 30px 20px;
            }
            
            .terms-body {
                padding: 30px 20px;
            }
            
            .terms-header h1 {
                font-size: 2rem;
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

    <div class="terms-container">
        <div class="terms-card">
            <div class="terms-header">
                <div class="header-content">
                    <i class="fas fa-file-contract terms-icon"></i>
                    <h1>Terms of Service</h1>
                    <p>Rules and guidelines for using Creators Family</p>
                </div>
            </div>
            
            <div class="terms-body">
                <div class="last-updated">
                    <strong>Last Updated:</strong> <?php echo date('F j, Y'); ?>
                </div>
                
                <div class="warning-box">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Important:</strong> By accessing or using Creators Family, you agree to be bound by these Terms of Service. Please read them carefully.
                </div>
                
                <div class="section">
                    <h2 class="section-title">
                        <i class="fas fa-gavel"></i>Acceptance of Terms
                    </h2>
                    <div class="section-content">
                        <p>Welcome to Creators Family! These Terms of Service ("Terms") govern your access to and use of our platform, services, and applications (collectively, the "Services").</p>
                        
                        <p>By creating an account or using our Services, you agree to be bound by these Terms and our Privacy Policy. If you do not agree to these Terms, you may not access or use our Services.</p>
                    </div>
                </div>
                
                <div class="section">
                    <h2 class="section-title">
                        <i class="fas fa-user-check"></i>Account Registration
                    </h2>
                    <div class="section-content">
                        <h4>Eligibility</h4>
                        <p>To use Creators Family, you must:</p>
                        <ul>
                            <li>Be at least 18 years old</li>
                            <li>Provide accurate and complete registration information</li>
                            <li>Maintain the security of your account credentials</li>
                            <li>Accept full responsibility for all activities under your account</li>
                        </ul>
                        
                        <h4>Account Types</h4>
                        <div class="user-types">
                            <div class="user-type-card creator">
                                <i class="fas fa-user-tie user-type-icon"></i>
                                <h4>Creator Accounts</h4>
                                <p>For content creators looking to grow their social media presence:</p>
                                <ul>
                                    <li>Must provide valid social media profiles</li>
                                    <li>Agree to content guidelines and approval process</li>
                                    <li>May require payment for premium features</li>
                                </ul>
                            </div>
                            <div class="user-type-card user">
                                <i class="fas fa-users user-type-icon"></i>
                                <h4>User Accounts</h4>
                                <p>For individuals completing tasks and earning money:</p>
                                <ul>
                                    <li>Must have active social media accounts</li>
                                    <li>Agree to task completion guidelines</li>
                                    <li>Must follow platform earning rules</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="section">
                    <h2 class="section-title">
                        <i class="fas fa-tasks"></i>Platform Services
                    </h2>
                    <div class="section-content">
                        <p>Creators Family provides a platform connecting content creators with users for social media engagement. Our services include:</p>
                        
                        <ul>
                            <li><strong>Content Promotion:</strong> Creators can submit content for engagement</li>
                            <li><strong>Task Completion:</strong> Users can complete social media tasks</li>
                            <li><strong>Payment Processing:</strong> Secure earnings and payment distribution</li>
                            <li><strong>Analytics:</strong> Performance tracking and reporting</li>
                        </ul>
                        
                        <div class="info-box">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Note:</strong> We are a platform service provider and do not guarantee specific results or earnings. Individual results may vary based on multiple factors.
                        </div>
                    </div>
                </div>
                
                <div class="section">
                    <h2 class="section-title">
                        <i class="fas fa-ban"></i>Prohibited Activities
                    </h2>
                    <div class="section-content">
                        <p>You agree not to engage in the following prohibited activities:</p>
                        
                        <div class="prohibited-list">
                            <h4><i class="fas fa-exclamation-triangle me-2"></i>Strictly Prohibited</h4>
                            <ul>
                                <li>Creating fake or multiple accounts</li>
                                <li>Using automated bots or scripts</li>
                                <li>Submitting fraudulent engagement</li>
                                <li>Harassing other users</li>
                                <li>Violating social media platform terms</li>
                                <li>Sharing inappropriate or illegal content</li>
                                <li>Attempting to hack or disrupt the platform</li>
                                <li>Money laundering or fraudulent activities</li>
                            </ul>
                        </div>
                        
                        <p>Violation of these rules may result in immediate account suspension or termination without refund.</p>
                    </div>
                </div>
                
                <div class="section">
                    <h2 class="section-title">
                        <i class="fas fa-money-bill-wave"></i>Payments and Earnings
                    </h2>
                    <div class="section-content">
                        <h4>For Creators</h4>
                        <ul>
                            <li>Payment is required for certain premium features</li>
                            <li>All payments are processed through secure providers</li>
                            <li>Refunds are subject to our refund policy</li>
                            <li>Subscription fees are billed according to your chosen plan</li>
                        </ul>
                        
                        <h4>For Users</h4>
                        <ul>
                            <li>Earnings are based on completed tasks</li>
                            <li>Minimum withdrawal amounts apply</li>
                            <li>Payments are processed within specified timeframes</li>
                            <li>Tax responsibilities are the user's obligation</li>
                        </ul>
                        
                        <div class="warning-box">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Important:</strong> We reserve the right to modify pricing and payment terms with 30 days' notice. Continued use after changes constitutes acceptance.
                        </div>
                    </div>
                </div>
                
                <div class="section">
                    <h2 class="section-title">
                        <i class="fas fa-user-shield"></i>Content Guidelines
                    </h2>
                    <div class="section-content">
                        <p>All content submitted to Creators Family must comply with our guidelines:</p>
                        
                        <ul>
                            <li>Must not violate copyright or intellectual property rights</li>
                            <li>Must comply with all applicable laws and regulations</li>
                            <li>Must not contain hate speech, harassment, or illegal material</li>
                            <li>Must be appropriate for general audiences</li>
                            <li>Must not promote violence, self-harm, or dangerous activities</li>
                        </ul>
                        
                        <p>We reserve the right to reject or remove any content that violates these guidelines.</p>
                    </div>
                </div>
                
                <div class="section">
                    <h2 class="section-title">
                        <i class="fas fa-gem"></i>Intellectual Property
                    </h2>
                    <div class="section-content">
                        <p><strong>Your Content:</strong> You retain ownership of the content you create and submit to the platform. By submitting content, you grant Creators Family a license to display and distribute that content through our Services.</p>
                        
                        <p><strong>Our Platform:</strong> All platform software, design, trademarks, and content are owned by Creators Family and are protected by intellectual property laws.</p>
                        
                        <p><strong>Third-Party Rights:</strong> You must have the necessary rights to any content you submit and must not infringe on third-party rights.</p>
                    </div>
                </div>
                
                <div class="section">
                    <h2 class="section-title">
                        <i class="fas fa-handshake"></i>Termination
                    </h2>
                    <div class="section-content">
                        <p>We may suspend or terminate your account at our sole discretion for violations of these Terms. You may also terminate your account at any time through your account settings.</p>
                        
                        <p>Upon termination:</p>
                        <ul>
                            <li>Your right to use the Services immediately ceases</li>
                            <li>You must cease all use of the platform</li>
                            <li>Outstanding payments may be processed according to our policies</li>
                            <li>Some data may be retained as required by law</li>
                        </ul>
                    </div>
                </div>
                
                <div class="section">
                    <h2 class="section-title">
                        <i class="fas fa-balance-scale"></i>Limitation of Liability
                    </h2>
                    <div class="section-content">
                        <p>To the maximum extent permitted by law, Creators Family shall not be liable for:</p>
                        
                        <ul>
                            <li>Any indirect, incidental, or consequential damages</li>
                            <li>Loss of profits, data, or business opportunities</li>
                            <li>User interactions and content</li>
                            <li>Third-party actions or services</li>
                            <li>Platform downtime or technical issues</li>
                        </ul>
                        
                        <p>Our total liability shall not exceed the amount you paid to us in the past 12 months.</p>
                    </div>
                </div>
                
                <div class="section">
                    <h2 class="section-title">
                        <i class="fas fa-edit"></i>Changes to Terms
                    </h2>
                    <div class="section-content">
                        <p>We may modify these Terms at any time. We will provide notice of significant changes through the platform or via email. Continued use after changes constitutes acceptance of the modified Terms.</p>
                    </div>
                </div>
                
                <div class="section">
                    <h2 class="section-title">
                        <i class="fas fa-balance-scale"></i>Governing Law
                    </h2>
                    <div class="section-content">
                        <p>These Terms shall be governed by the laws of [Your Country/State], without regard to its conflict of law provisions. Any disputes shall be resolved in the courts of [Your Jurisdiction].</p>
                    </div>
                </div>
                
                <div class="contact-info">
                    <h3>Questions?</h3>
                    <p>If you have any questions about these Terms of Service, please contact us:</p>
                    <p>
                        <strong>Email:</strong> <a href="mailto:legal@creatorsfamily.com">legal@creatorsfamily.com</a><br>
                        <strong>Address:</strong> Creators Family Legal Department, [Your Company Address]
                    </p>
                </div>
                
                <div class="back-to-home">
                    <a href="index.php" class="btn btn-primary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Homepage
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>