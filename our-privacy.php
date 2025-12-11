<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome@6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a56d4;
            --secondary: #3f37c9;
            --success: #4CAF50;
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
        
        .policy-container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .policy-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-top: 30px;
        }
        
        .policy-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            padding: 60px 40px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .policy-header::before {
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
        
        .policy-icon {
            font-size: 4rem;
            margin-bottom: 20px;
            display: block;
        }
        
        .policy-header h1 {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 15px;
        }
        
        .policy-header p {
            font-size: 1.2rem;
            opacity: 0.9;
            margin-bottom: 0;
        }
        
        .policy-body {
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
        
        .highlight-box {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-left: 4px solid var(--primary);
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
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
            .policy-header {
                padding: 40px 30px;
            }
            
            .policy-body {
                padding: 40px 30px;
            }
            
            .policy-header h1 {
                font-size: 2.5rem;
            }
            
            .section-title {
                font-size: 1.6rem;
            }
        }
        
        @media (max-width: 576px) {
            .policy-header {
                padding: 30px 20px;
            }
            
            .policy-body {
                padding: 30px 20px;
            }
            
            .policy-header h1 {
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

    <div class="policy-container">
        <div class="policy-card">
            <div class="policy-header">
                <div class="header-content">
                    <i class="fas fa-shield-alt policy-icon"></i>
                    <h1>Privacy Policy</h1>
                    <p>How we protect and use your information at Creators Family</p>
                </div>
            </div>
            
            <div class="policy-body">
                <div class="last-updated">
                    <strong>Last Updated:</strong> <?php echo date('F j, Y'); ?>
                </div>
                
                <div class="section">
                    <h2 class="section-title">
                        <i class="fas fa-info-circle"></i>Introduction
                    </h2>
                    <div class="section-content">
                        <p>Welcome to Creators Family! We are committed to protecting your privacy and ensuring the security of your personal information. This Privacy Policy explains how we collect, use, disclose, and safeguard your information when you use our platform.</p>
                        
                        <p>By using Creators Family, you consent to the data practices described in this policy. If you do not agree with the terms of this policy, please do not access the platform.</p>
                    </div>
                </div>
                
                <div class="section">
                    <h2 class="section-title">
                        <i class="fas fa-database"></i>Information We Collect
                    </h2>
                    <div class="section-content">
                        <h4>Personal Information</h4>
                        <ul>
                            <li><strong>Account Information:</strong> Name, email address, phone number, country</li>
                            <li><strong>Profile Data:</strong> User type (creator/user), social media connections</li>
                            <li><strong>Payment Information:</strong> Billing details for premium services</li>
                            <li><strong>Communication Data:</strong> Messages, support tickets, and feedback</li>
                        </ul>
                        
                        <h4>Automatically Collected Information</h4>
                        <ul>
                            <li><strong>Usage Data:</strong> IP address, browser type, device information</li>
                            <li><strong>Platform Activity:</strong> Tasks completed, engagement metrics, earnings</li>
                            <li><strong>Cookies and Tracking:</strong> Session data, preferences, analytics</li>
                        </ul>
                        
                        <div class="highlight-box">
                            <strong>Note:</strong> We only collect information necessary to provide and improve our services. You can control what information you share through your account settings.
                        </div>
                    </div>
                </div>
                
                <div class="section">
                    <h2 class="section-title">
                        <i class="fas fa-cog"></i>How We Use Your Information
                    </h2>
                    <div class="section-content">
                        <p>We use the information we collect for the following purposes:</p>
                        
                        <ul>
                            <li><strong>Service Delivery:</strong> To create and manage your account, process payments, and provide platform features</li>
                            <li><strong>Communication:</strong> To send verification emails, platform updates, and support responses</li>
                            <li><strong>Platform Improvement:</strong> To analyze usage patterns and enhance user experience</li>
                            <li><strong>Security:</strong> To protect against fraud, abuse, and unauthorized access</li>
                            <li><strong>Legal Compliance:</strong> To meet regulatory requirements and enforce our terms</li>
                        </ul>
                    </div>
                </div>
                
                <div class="section">
                    <h2 class="section-title">
                        <i class="fas fa-share-alt"></i>Information Sharing
                    </h2>
                    <div class="section-content">
                        <p>We do not sell your personal information to third parties. We may share information in the following circumstances:</p>
                        
                        <ul>
                            <li><strong>Service Providers:</strong> With trusted partners who help us operate our platform (payment processors, hosting services)</li>
                            <li><strong>Legal Requirements:</strong> When required by law, court order, or government request</li>
                            <li><strong>Business Transfers:</strong> In connection with a merger, acquisition, or sale of assets</li>
                            <li><strong>With Your Consent:</strong> When you explicitly agree to share specific information</li>
                        </ul>
                        
                        <div class="highlight-box">
                            <strong>Creator-User Interaction:</strong> Basic profile information may be visible to other users to facilitate platform interactions, but contact details are never shared without explicit consent.
                        </div>
                    </div>
                </div>
                
                <div class="section">
                    <h2 class="section-title">
                        <i class="fas fa-lock"></i>Data Security
                    </h2>
                    <div class="section-content">
                        <p>We implement appropriate security measures to protect your personal information:</p>
                        
                        <ul>
                            <li>Encryption of sensitive data in transit and at rest</li>
                            <li>Regular security assessments and monitoring</li>
                            <li>Access controls and authentication protocols</li>
                            <li>Secure payment processing through certified providers</li>
                        </ul>
                        
                        <p>While we strive to protect your information, no method of transmission over the Internet is 100% secure. We cannot guarantee absolute security but we work hard to protect your data.</p>
                    </div>
                </div>
                
                <div class="section">
                    <h2 class="section-title">
                        <i class="fas fa-cookie"></i>Cookies and Tracking
                    </h2>
                    <div class="section-content">
                        <p>We use cookies and similar technologies to:</p>
                        
                        <ul>
                            <li>Remember your preferences and login sessions</li>
                            <li>Analyze platform usage and performance</li>
                            <li>Provide personalized content and recommendations</li>
                            <li>Enable social media features and integrations</li>
                        </ul>
                        
                        <p>You can control cookie settings through your browser, but disabling cookies may affect platform functionality.</p>
                    </div>
                </div>
                
                <div class="section">
                    <h2 class="section-title">
                        <i class="fas fa-user-cog"></i>Your Rights
                    </h2>
                    <div class="section-content">
                        <p>You have the following rights regarding your personal information:</p>
                        
                        <ul>
                            <li><strong>Access:</strong> Request a copy of your personal data</li>
                            <li><strong>Correction:</strong> Update or correct inaccurate information</li>
                            <li><strong>Deletion:</strong> Request deletion of your personal data</li>
                            <li><strong>Portability:</strong> Receive your data in a machine-readable format</li>
                            <li><strong>Objection:</strong> Object to certain data processing activities</li>
                            <li><strong>Withdraw Consent:</strong> Withdraw previously given consent</li>
                        </ul>
                        
                        <p>To exercise these rights, contact us at <strong>privacy@creatorsfamily.com</strong></p>
                    </div>
                </div>
                
                <div class="section">
                    <h2 class="section-title">
                        <i class="fas fa-child"></i>Children's Privacy
                    </h2>
                    <div class="section-content">
                        <p>Creators Family is not intended for users under the age of 18. We do not knowingly collect personal information from children. If we become aware that we have collected personal information from a child under 18, we will take steps to delete such information.</p>
                    </div>
                </div>
                
                <div class="section">
                    <h2 class="section-title">
                        <i class="fas fa-globe"></i>International Transfers
                    </h2>
                    <div class="section-content">
                        <p>Your information may be transferred to and processed in countries other than your own. We ensure appropriate safeguards are in place to protect your data during international transfers.</p>
                    </div>
                </div>
                
                <div class="section">
                    <h2 class="section-title">
                        <i class="fas fa-edit"></i>Policy Changes
                    </h2>
                    <div class="section-content">
                        <p>We may update this Privacy Policy from time to time. We will notify you of any changes by posting the new policy on this page and updating the "Last Updated" date. Continued use of the platform after changes constitutes acceptance of the updated policy.</p>
                    </div>
                </div>
                
                <div class="contact-info">
                    <h3>Contact Us</h3>
                    <p>If you have any questions about this Privacy Policy or our data practices, please contact us:</p>
                    <p>
                        <strong>Email:</strong> <a href="mailto:privacy@creatorsfamily.com">privacy@creatorsfamily.com</a><br>
                        <strong>Address:</strong> Creators Family Privacy Team, [Your Company Address]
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