<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Redirect if not logged in or not a creator
if (!isLoggedIn() || $_SESSION['user_type'] !== 'creator') {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$user_data = getUserData($user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Support - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
                .sidebar {
            background: var(--primary);
            color: white;
            min-height: 100vh;
            padding: 0;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }
        
        .sidebar .nav-link {
            color: white;
            padding: 12px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            transition: all 0.3s;
        }
        
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background: var(--secondary);
            padding-left: 25px;
        }
        
        .sidebar .nav-link i {
            width: 20px;
            margin-right: 10px;
        }
        .support-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 25px;
        }
        
        .info-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 25px;
        }
        
        .feature-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            height: 100%;
            transition: transform 0.3s ease;
        }
        
        .feature-card:hover {
            transform: translateY(-5px);
        }
        
        .feature-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
            color: #4361ee;
        }
        
        .chat-notification {
            position: fixed;
            bottom: 100px;
            right: 30px;
            background: #4361ee;
            color: white;
            padding: 15px 20px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(67, 97, 238, 0.3);
            z-index: 1000;
            max-width: 300px;
            animation: bounce 2s infinite;
        }
        
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% {
                transform: translateY(0);
            }
            40% {
                transform: translateY(-10px);
            }
            60% {
                transform: translateY(-5px);
            }
        }
        
        .close-notification {
            background: none;
            border: none;
            color: white;
            font-size: 1.2rem;
            position: absolute;
            top: 5px;
            right: 10px;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar" style="background: #4361ee; color: white; min-height: 100vh; padding: 0;">
                <div class="p-3 text-center">
                    <img src="../assets/images/logo.png" alt="Creators Family" height="40" class="mb-2">
                    <h5 class="mb-0">Creators Family</h5>
                    <small class="text-light">Creator Portal</small>
                </div>
<?php include 'sidebar.php'; ?>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 ml-sm-auto p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2>Support Center</h2>
                        <p class="text-muted mb-0">Get instant help from our support team</p>
                    </div>
                </div>

                <!-- Success/Error Messages -->
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Main Support Information -->
                <div class="info-card">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h3 class="mb-3">Need Help? We're Here For You!</h3>
                            <p class="mb-4">Our support team is available to assist you with any questions or issues you may have. Get instant help through our live chat system.</p>
                            <div class="d-flex align-items-center">
                                <div class="bg-white text-primary rounded-circle p-3 me-3">
                                    <i class="fas fa-comments fa-2x"></i>
                                </div>
                                <div>
                                    <h5 class="mb-1">Live Chat Support</h5>
                                    <p class="mb-0">Click the chat icon at the bottom right to start a conversation</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 text-center">
                            <i class="fas fa-headset fa-6x text-white opacity-75"></i>
                        </div>
                    </div>
                </div>

                <!-- Support Features -->
                <div class="row mb-5">
                    <div class="col-md-4 mb-4">
                        <div class="feature-card">
                            <div class="feature-icon">
                                <i class="fas fa-bolt"></i>
                            </div>
                            <h5>Instant Response</h5>
                            <p class="text-muted">Get immediate help from our support agents through live chat</p>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="feature-card">
                            <div class="feature-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <h5>24/7 Availability</h5>
                            <p class="text-muted">Our support team is available around the clock to assist you</p>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="feature-card">
                            <div class="feature-icon">
                                <i class="fas fa-expertise"></i>
                            </div>
                            <h5>Expert Assistance</h5>
                            <p class="text-muted">Get help from experienced professionals who understand your needs</p>
                        </div>
                    </div>
                </div>

                <!-- How to Get Support -->
                <div class="support-card">
                    <h4 class="mb-4">How to Get Support</h4>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="d-flex mb-4">
                                <div class="bg-primary text-white rounded-circle p-3 me-3" style="width: 60px; height: 60px;">
                                    <i class="fas fa-mouse-pointer fa-lg"></i>
                                </div>
                                <div>
                                    <h5>Step 1: Locate Chat Icon</h5>
                                    <p class="text-muted mb-0">Look for the chat icon at the bottom right corner of your screen</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex mb-4">
                                <div class="bg-success text-white rounded-circle p-3 me-3" style="width: 60px; height: 60px;">
                                    <i class="fas fa-comment-dots fa-lg"></i>
                                </div>
                                <div>
                                    <h5>Step 2: Click to Open</h5>
                                    <p class="text-muted mb-0">Click on the chat icon to open the support conversation window</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="d-flex mb-4">
                                <div class="bg-warning text-white rounded-circle p-3 me-3" style="width: 60px; height: 60px;">
                                    <i class="fas fa-user-headset fa-lg"></i>
                                </div>
                                <div>
                                    <h5>Step 3: Start Chatting</h5>
                                    <p class="text-muted mb-0">Type your message and our agent will respond immediately</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex mb-4">
                                <div class="bg-info text-white rounded-circle p-3 me-3" style="width: 60px; height: 60px;">
                                    <i class="fas fa-check-circle fa-lg"></i>
                                </div>
                                <div>
                                    <h5>Step 4: Get Solution</h5>
                                    <p class="text-muted mb-0">Receive instant help and solutions from our support team</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- FAQ Section -->
                <div class="support-card">
                    <h4 class="mb-4">Frequently Asked Questions</h4>
                    <div class="accordion" id="faqAccordion">
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                    How do I access the live chat?
                                </button>
                            </h2>
                            <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    Simply click on the chat icon located at the bottom right corner of your screen. This will open a chat window where you can connect with our support agents.
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                    What are the support hours?
                                </button>
                            </h2>
                            <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    Our live chat support is available 24/7. You can reach out to us anytime, and our agents will be ready to assist you.
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                    What kind of issues can I get help with?
                                </button>
                            </h2>
                            <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    Our support team can help you with account issues, campaign management, payment questions, technical problems, and any other platform-related inquiries.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Chat Notification -->
    <div class="chat-notification" id="chatNotification">
        <button class="close-notification" onclick="closeNotification()">&times;</button>
        <strong><i class="fas fa-comment-dots me-2"></i>Live Chat Available</strong>
        <p class="mb-0 small mt-1">Click the chat icon at the bottom right to talk with our support team!</p>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function closeNotification() {
            document.getElementById('chatNotification').style.display = 'none';
        }
        
        // Auto-hide notification after 10 seconds
        setTimeout(function() {
            const notification = document.getElementById('chatNotification');
            if (notification) {
                notification.style.opacity = '0';
                notification.style.transition = 'opacity 0.5s ease';
                setTimeout(() => notification.style.display = 'none', 500);
            }
        }, 10000);
    </script>
</body>
</html>