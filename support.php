<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
require_once 'includes/support-functions.php';

// Check if user is logged in
if (!isLoggedIn() && !isset($_SESSION['temp_user_id'])) {
    redirect('login.php?redirect=support.php');
}

// Get user info
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : (isset($_SESSION['temp_user_id']) ? $_SESSION['temp_user_id'] : null);
$user_info = null;
$user_email = '';

if ($user_id) {
    $stmt = $pdo->prepare("SELECT full_name, email, account_type FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_info = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user_info) {
        $user_email = $user_info['email'];
        $user_name = $user_info['full_name'];
    }
}

// Initialize support system
$supportSystem = new SupportSystem($pdo);

// Process form submission
$form_submitted = false;
$form_error = '';
$form_success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $subject = isset($_POST['subject']) ? trim($_POST['subject']) : '';
    $category = isset($_POST['category']) ? trim($_POST['category']) : '';
    $priority = isset($_POST['priority']) ? trim($_POST['priority']) : 'medium';
    $message = isset($_POST['message']) ? trim($_POST['message']) : '';
    $attachment = isset($_FILES['attachment']) ? $_FILES['attachment'] : null;
    
    // Validation
    if (empty($name) || empty($email) || empty($subject) || empty($category) || empty($message)) {
        $form_error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $form_error = 'Please enter a valid email address.';
    } elseif (strlen($message) < 10) {
        $form_error = 'Please provide a detailed message (at least 10 characters).';
    } else {
        // Prepare form data
        $form_data = [
            'name' => $name,
            'email' => $email,
            'subject' => $subject,
            'category' => $category,
            'priority' => $priority,
            'message' => $message,
            'user_id' => $user_id,
            'account_type' => $user_info ? $user_info['account_type'] : 'guest',
            'timestamp' => date('Y-m-d H:i:s'),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'],
            'ip_address' => $_SERVER['REMOTE_ADDR']
        ];
        
        try {
            // Log to database first
            $ticket_id = $supportSystem->logSupportTicket($form_data);
            
            if ($ticket_id) {
                // Add attachment to form data if present
                if ($attachment && $attachment['error'] === UPLOAD_ERR_OK) {
                    $form_data['attachment'] = $attachment;
                }
                
                // Add ticket ID to form data for Formspree
                $form_data['ticket_id'] = $ticket_id;
                
                // Send to Formspree
                $formspree_result = $supportSystem->sendToFormspree($form_data, $attachment);
                
                if ($formspree_result) {
                    $form_success = 'Your support request has been submitted successfully! Ticket ID: <strong>' . $ticket_id . '</strong>';
                    $form_submitted = true;
                    
                    // Clear form
                    $name = $email = $subject = $category = $message = '';
                } else {
                    // Formspree failed but ticket was logged
                    $form_success = 'Your support request has been logged (Ticket ID: <strong>' . $ticket_id . '</strong>) but there was an issue sending the email notification. Our team will still review your request.';
                    $form_submitted = true;
                    
                    // Clear form
                    $name = $email = $subject = $category = $message = '';
                }
            } else {
                $form_error = 'Failed to create support ticket. Please try again.';
            }
        } catch (Exception $e) {
            error_log("Support form submission error: " . $e->getMessage());
            $form_error = 'An unexpected error occurred. Please try again or contact us directly. Error: ' . $e->getMessage();
        }
    }
}

// Get user tickets if logged in
$userTickets = [];
$ticketStats = [];
if (isLoggedIn() && $user_id) {
    try {
        $userTickets = $supportSystem->getUserTickets($user_id, 5);
        $ticketStats = $supportSystem->getTicketStats($user_id);
    } catch (Exception $e) {
        error_log("Error loading user tickets: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Support Center - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3a0ca3;
            --success-color: #4cc9f0;
            --warning-color: #f72585;
            --light-bg: #f8f9fa;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .support-container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 20px;
        }
        
        .support-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 40px 30px;
            border-radius: 20px 20px 0 0;
            text-align: center;
            margin-bottom: 0;
        }
        
        .support-card {
            background: white;
            border-radius: 0 0 20px 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .support-tabs {
            background: var(--light-bg);
            padding: 0;
            border-bottom: 1px solid #dee2e6;
        }
        
        .nav-tabs .nav-link {
            border: none;
            color: #6c757d;
            font-weight: 500;
            padding: 15px 25px;
            transition: all 0.3s;
        }
        
        .nav-tabs .nav-link.active {
            color: var(--primary-color);
            background: white;
            border-bottom: 3px solid var(--primary-color);
        }
        
        .nav-tabs .nav-link:hover {
            color: var(--primary-color);
            background: rgba(67, 97, 238, 0.1);
        }
        
        .tab-content {
            padding: 40px;
        }
        
        .form-section {
            margin-bottom: 30px;
            padding: 25px;
            background: var(--light-bg);
            border-radius: 15px;
            border-left: 4px solid var(--primary-color);
        }
        
        .form-label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 8px;
        }
        
        .required::after {
            content: " *";
            color: #dc3545;
        }
        
        .btn-submit {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            border: none;
            padding: 15px 40px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
        }
        
        .btn-submit:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(67, 97, 238, 0.3);
        }
        
        .btn-submit:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }
        
        .file-upload {
            border: 2px dashed #ced4da;
            border-radius: 10px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .file-upload:hover {
            border-color: var(--primary-color);
            background: rgba(67, 97, 238, 0.05);
        }
        
        .file-upload i {
            font-size: 3rem;
            color: #6c757d;
            margin-bottom: 15px;
        }
        
        .support-faq {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-top: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .faq-item {
            margin-bottom: 20px;
            border-bottom: 1px solid #e9ecef;
            padding-bottom: 20px;
        }
        
        .faq-question {
            font-weight: 600;
            color: var(--primary-color);
            cursor: pointer;
            padding: 10px 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .faq-answer {
            display: none;
            padding: 15px;
            background: var(--light-bg);
            border-radius: 10px;
            margin-top: 10px;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .status-low { background: #d1ecf1; color: #0c5460; }
        .status-medium { background: #fff3cd; color: #856404; }
        .status-high { background: #f8d7da; color: #721c24; }
        .status-urgent { background: #dc3545; color: white; }
        
        .ticket-status-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .status-new { background: #007bff; color: white; }
        .status-in_progress { background: #17a2b8; color: white; }
        .status-on_hold { background: #6c757d; color: white; }
        .status-resolved { background: #28a745; color: white; }
        .status-closed { background: #343a40; color: white; }
        
        .contact-method {
            text-align: center;
            padding: 20px;
            border-radius: 10px;
            background: white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: all 0.3s;
        }
        
        .contact-method:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        
        .contact-method i {
            font-size: 2.5rem;
            color: var(--primary-color);
            margin-bottom: 15px;
        }
        
        .live-chat-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: var(--primary-color);
            color: white;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.4);
            z-index: 1000;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .live-chat-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 8px 20px rgba(67, 97, 238, 0.6);
        }
        
        .ticket-status {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .progress-tracker {
            display: flex;
            justify-content: space-between;
            position: relative;
            margin: 30px 0;
        }
        
        .progress-tracker::before {
            content: '';
            position: absolute;
            top: 15px;
            left: 0;
            right: 0;
            height: 3px;
            background: #e9ecef;
            z-index: 1;
        }
        
        .tracker-step {
            position: relative;
            z-index: 2;
            text-align: center;
            width: 25%;
        }
        
        .tracker-circle {
            width: 35px;
            height: 35px;
            background: white;
            border: 3px solid #e9ecef;
            border-radius: 50%;
            margin: 0 auto 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: #6c757d;
        }
        
        .tracker-step.active .tracker-circle {
            background: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
        }
        
        .tracker-step.completed .tracker-circle {
            background: #28a745;
            border-color: #28a745;
            color: white;
        }
        
        @media (max-width: 768px) {
            .support-container {
                padding: 10px;
                margin: 20px auto;
            }
            
            .tab-content {
                padding: 20px;
            }
            
            .form-section {
                padding: 15px;
            }
        }
    </style>
</head>
<body>
    <!-- Live Chat Button -->
    <div class="live-chat-btn" onclick="openLiveChat()">
        <i class="fas fa-comment-dots fa-lg"></i>
    </div>

    <div class="support-container">
        <div class="support-header">
            <h1><i class="fas fa-headset me-2"></i>Support Center</h1>
            <p class="lead mb-0">We're here to help you 24/7</p>
            <?php if (!empty($ticketStats)): ?>
            <div class="mt-3">
                <span class="badge bg-light text-dark me-2">
                    <i class="fas fa-ticket-alt me-1"></i>Total: <?php echo $ticketStats['total']; ?>
                </span>
                <span class="badge bg-warning text-dark me-2">
                    <i class="fas fa-clock me-1"></i>Open: <?php echo $ticketStats['open']; ?>
                </span>
                <span class="badge bg-success me-2">
                    <i class="fas fa-check me-1"></i>Resolved: <?php echo $ticketStats['resolved']; ?>
                </span>
            </div>
            <?php endif; ?>
        </div>
        
        <div class="support-card">
            <!-- Support Tabs -->
            <ul class="nav nav-tabs support-tabs" id="supportTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="submit-tab" data-bs-toggle="tab" data-bs-target="#submit" type="button" role="tab">
                        <i class="fas fa-paper-plane me-2"></i>Submit Ticket
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="faq-tab" data-bs-toggle="tab" data-bs-target="#faq" type="button" role="tab">
                        <i class="fas fa-question-circle me-2"></i>FAQ
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="contact-tab" data-bs-toggle="tab" data-bs-target="#contact" type="button" role="tab">
                        <i class="fas fa-phone-alt me-2"></i>Contact Info
                    </button>
                </li>
                <?php if (isLoggedIn() && !empty($userTickets)): ?>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="mytickets-tab" data-bs-toggle="tab" data-bs-target="#mytickets" type="button" role="tab">
                        <i class="fas fa-history me-2"></i>My Tickets
                    </button>
                </li>
                <?php endif; ?>
            </ul>
            
            <!-- Tab Content -->
            <div class="tab-content" id="supportTabsContent">
                
                <!-- Submit Ticket Tab -->
                <div class="tab-pane fade show active" id="submit" role="tabpanel">
                    <?php if ($form_success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo $form_success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php elseif ($form_error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <?php echo htmlspecialchars($form_error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>
                    
                    <form id="supportForm" method="POST" enctype="multipart/form-data" action="support.php">
                        <!-- Contact Information -->
                        <div class="form-section">
                            <h4 class="mb-4"><i class="fas fa-user-circle me-2"></i>Contact Information</h4>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="name" class="form-label required">Full Name</label>
                                    <input type="text" class="form-control" id="name" name="name" 
                                           value="<?php echo isset($name) ? htmlspecialchars($name) : ($user_info ? htmlspecialchars($user_info['full_name']) : ''); ?>" 
                                           required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label required">Email Address</label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?php echo isset($email) ? htmlspecialchars($email) : htmlspecialchars($user_email); ?>" 
                                           required>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Issue Details -->
                        <div class="form-section">
                            <h4 class="mb-4"><i class="fas fa-exclamation-circle me-2"></i>Issue Details</h4>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="subject" class="form-label required">Subject</label>
                                    <input type="text" class="form-control" id="subject" name="subject" 
                                           value="<?php echo isset($subject) ? htmlspecialchars($subject) : ''; ?>" 
                                           placeholder="Brief description of your issue" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="category" class="form-label required">Category</label>
                                    <select class="form-select" id="category" name="category" required>
                                        <option value="">Select a category</option>
                                        <option value="payment" <?php echo (isset($category) && $category == 'payment') ? 'selected' : ''; ?>>Payment Issues</option>
                                        <option value="account" <?php echo (isset($category) && $category == 'account') ? 'selected' : ''; ?>>Account Issues</option>
                                        <option value="technical" <?php echo (isset($category) && $category == 'technical') ? 'selected' : ''; ?>>Technical Support</option>
                                        <option value="content" <?php echo (isset($category) && $category == 'content') ? 'selected' : ''; ?>>Content Submission</option>
                                        <option value="feature" <?php echo (isset($category) && $category == 'feature') ? 'selected' : ''; ?>>Feature Request</option>
                                        <option value="bug" <?php echo (isset($category) && $category == 'bug') ? 'selected' : ''; ?>>Bug Report</option>
                                        <option value="other" <?php echo (isset($category) && $category == 'other') ? 'selected' : ''; ?>>Other</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label required">Priority Level</label>
                                <div class="d-flex flex-wrap gap-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="priority" id="priority-low" value="low" 
                                               <?php echo (!isset($priority) || $priority == 'low') ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="priority-low">
                                            <span class="status-badge status-low">Low</span>
                                            <small class="d-block text-muted">General inquiry</small>
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="priority" id="priority-medium" value="medium" 
                                               <?php echo (isset($priority) && $priority == 'medium') ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="priority-medium">
                                            <span class="status-badge status-medium">Medium</span>
                                            <small class="d-block text-muted">Minor issue</small>
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="priority" id="priority-high" value="high" 
                                               <?php echo (isset($priority) && $priority == 'high') ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="priority-high">
                                            <span class="status-badge status-high">High</span>
                                            <small class="d-block text-muted">Critical issue</small>
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="priority" id="priority-urgent" value="urgent" 
                                               <?php echo (isset($priority) && $priority == 'urgent') ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="priority-urgent">
                                            <span class="status-badge status-urgent">Urgent</span>
                                            <small class="d-block text-muted">System down</small>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="message" class="form-label required">Detailed Description</label>
                                <textarea class="form-control" id="message" name="message" rows="6" 
                                          placeholder="Please provide as much detail as possible about your issue..." required><?php echo isset($message) ? htmlspecialchars($message) : ''; ?></textarea>
                                <div class="form-text">
                                    <span id="charCount">0</span> characters (Minimum 10 required)
                                </div>
                            </div>
                        </div>
                        
                        <!-- Attachment Section -->
                        <div class="form-section">
                            <h4 class="mb-4"><i class="fas fa-paperclip me-2"></i>Attachments (Optional)</h4>
                            <div class="file-upload" onclick="document.getElementById('attachment').click()">
                                <input type="file" id="attachment" name="attachment" class="d-none" 
                                       accept=".jpg,.jpeg,.png,.gif,.pdf,.doc,.docx,.txt,.mp4,.mov,.avi" 
                                       onchange="updateFileInfo()">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <h5>Click to upload files</h5>
                                <p class="text-muted mb-2">Supported formats: Images, PDF, Documents, Videos</p>
                                <p class="text-muted small">Max file size: 10MB</p>
                                <div id="fileInfo" class="mt-3"></div>
                            </div>
                        </div>
                        
                        <!-- Submit Button -->
                        <div class="text-center mt-4">
                            <button type="submit" class="btn btn-submit btn-lg" id="submitBtn">
                                <i class="fas fa-paper-plane me-2"></i>Submit Support Request
                            </button>
                            <p class="text-muted mt-3 small">
                                <i class="fas fa-clock me-1"></i>
                                Average response time: 2-4 hours during business hours
                            </p>
                        </div>
                    </form>
                </div>
                
                <!-- FAQ Tab -->
                <div class="tab-pane fade" id="faq" role="tabpanel">
                    <h3 class="mb-4">Frequently Asked Questions</h3>
                    
                    <div class="support-faq">
                        <!-- Payment FAQ -->
                        <h5 class="mb-3"><i class="fas fa-credit-card me-2"></i>Payment & Billing</h5>
                        <div class="faq-item">
                            <div class="faq-question" onclick="toggleFAQ(this)">
                                How do I make a payment?
                                <i class="fas fa-chevron-down"></i>
                            </div>
                            <div class="faq-answer">
                                You can make payments through Squadco (bank transfer, card, USSD) or USDT. Navigate to the payment page and select your preferred method.
                            </div>
                        </div>
                        
                        <div class="faq-item">
                            <div class="faq-question" onclick="toggleFAQ(this)">
                                My payment failed. What should I do?
                                <i class="fas fa-chevron-down"></i>
                            </div>
                            <div class="faq-answer">
                                If your payment fails, please wait 5-10 minutes and try again. If the issue persists, check your payment method details or try a different payment method.
                            </div>
                        </div>
                        
                        <!-- Account FAQ -->
                        <h5 class="mb-3 mt-4"><i class="fas fa-user me-2"></i>Account & Profile</h5>
                        <div class="faq-item">
                            <div class="faq-question" onclick="toggleFAQ(this)">
                                How do I reset my password?
                                <i class="fas fa-chevron-down"></i>
                            </div>
                            <div class="faq-answer">
                                Go to the login page and click "Forgot Password". Enter your email address and follow the instructions sent to your inbox.
                            </div>
                        </div>
                        
                        <div class="faq-item">
                            <div class="faq-question" onclick="toggleFAQ(this)">
                                Can I upgrade my account type?
                                <i class="fas fa-chevron-down"></i>
                            </div>
                            <div class="faq-answer">
                                Yes! Go to your dashboard and click "Upgrade Account" to access VIP features and benefits.
                            </div>
                        </div>
                        
                        <!-- Technical FAQ -->
                        <h5 class="mb-3 mt-4"><i class="fas fa-cogs me-2"></i>Technical Support</h5>
                        <div class="faq-item">
                            <div class="faq-question" onclick="toggleFAQ(this)">
                                The page isn't loading. What should I do?
                                <i class="fas fa-chevron-down"></i>
                            </div>
                            <div class="faq-answer">
                                Try clearing your browser cache, disabling extensions, or using a different browser. If the issue persists, submit a support ticket.
                            </div>
                        </div>
                        
                        <div class="faq-item">
                            <div class="faq-question" onclick="toggleFAQ(this)">
                                How do I submit content?
                                <i class="fas fa-chevron-down"></i>
                            </div>
                            <div class="faq-answer">
                                Navigate to the Content section in your dashboard, click "Submit New Content", fill in the details, and upload your files.
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Contact Info Tab -->
                <div class="tab-pane fade" id="contact" role="tabpanel">
                    <h3 class="mb-4">Contact Information</h3>
                    
                    <div class="row g-4">
                        <div class="col-md-4">
                            <div class="contact-method">
                                <i class="fas fa-envelope"></i>
                                <h5>Email Support</h5>
                                <p class="text-muted">support@creatorsfamily.cfd</p>
                                <a href="mailto:support@creatorsfamily.cfd" class="btn btn-outline-primary btn-sm">
                                    Send Email
                                </a>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="contact-method">
                                <i class="fas fa-comments"></i>
                                <h5>Live Chat</h5>
                                <p class="text-muted">Available 24/7</p>
                                <button class="btn btn-outline-success btn-sm" onclick="openLiveChat()">
                                    Start Chat
                                </button>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="contact-method">
                                <i class="fas fa-phone"></i>
                                <h5>Phone Support</h5>
                                <p class="text-muted">+234 123 456 7890</p>
                                <p class="small text-muted">Mon-Fri: 9AM-6PM WAT</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="support-faq mt-4">
                        <h5 class="mb-3"><i class="fas fa-clock me-2"></i>Response Times</h5>
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Urgent Issues</h6>
                                <p class="text-muted">Within 1 hour (24/7)</p>
                            </div>
                            <div class="col-md-6">
                                <h6>Normal Requests</h6>
                                <p class="text-muted">2-4 hours during business hours</p>
                            </div>
                            <div class="col-md-6">
                                <h6>Feature Requests</h6>
                                <p class="text-muted">24-48 hours</p>
                            </div>
                            <div class="col-md-6">
                                <h6>Bug Reports</h6>
                                <p class="text-muted">Response within 4 hours, fix within 72 hours</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- My Tickets Tab -->
                <?php if (isLoggedIn() && !empty($userTickets)): ?>
                <div class="tab-pane fade" id="mytickets" role="tabpanel">
                    <h3 class="mb-4">My Support Tickets</h3>
                    
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Ticket ID</th>
                                    <th>Subject</th>
                                    <th>Category</th>
                                    <th>Priority</th>
                                    <th>Status</th>
                                    <th>Created</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($userTickets as $ticket): ?>
                                <tr>
                                    <td><code><?php echo htmlspecialchars($ticket['ticket_id']); ?></code></td>
                                    <td><?php echo htmlspecialchars($ticket['subject']); ?></td>
                                    <td>
                                        <?php 
                                        $categories = [
                                            'payment' => 'Payment',
                                            'account' => 'Account',
                                            'technical' => 'Technical',
                                            'content' => 'Content',
                                            'feature' => 'Feature',
                                            'bug' => 'Bug',
                                            'other' => 'Other'
                                        ];
                                        echo isset($categories[$ticket['category']]) ? $categories[$ticket['category']] : $ticket['category'];
                                        ?>
                                    </td>
                                    <td>
                                        <?php 
                                        $priorityBadges = [
                                            'low' => 'status-low',
                                            'medium' => 'status-medium',
                                            'high' => 'status-high',
                                            'urgent' => 'status-urgent'
                                        ];
                                        $priorityText = ucfirst($ticket['priority']);
                                        $badgeClass = isset($priorityBadges[$ticket['priority']]) ? $priorityBadges[$ticket['priority']] : 'status-medium';
                                        ?>
                                        <span class="status-badge <?php echo $badgeClass; ?>">
                                            <?php echo $priorityText; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php 
                                        $statusBadges = [
                                            'new' => 'status-new',
                                            'in_progress' => 'status-in_progress',
                                            'on_hold' => 'status-on_hold',
                                            'resolved' => 'status-resolved',
                                            'closed' => 'status-closed'
                                        ];
                                        $statusText = str_replace('_', ' ', ucfirst($ticket['status']));
                                        $statusClass = isset($statusBadges[$ticket['status']]) ? $statusBadges[$ticket['status']] : 'status-new';
                                        ?>
                                        <span class="ticket-status-badge <?php echo $statusClass; ?>">
                                            <?php echo $statusText; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($ticket['created_at'])); ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary" onclick="viewTicket('<?php echo $ticket['ticket_id']; ?>')">
                                            <i class="fas fa-eye me-1"></i>View
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <?php if (count($userTickets) >= 5): ?>
                    <div class="text-center mt-3">
                        <a href="my-tickets.php" class="btn btn-outline-primary">
                            <i class="fas fa-list me-1"></i>View All Tickets
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        // Initialize Select2
        $(document).ready(function() {
            $('#category').select2({
                placeholder: "Select a category",
                allowClear: true,
                width: '100%'
            });
        });
        
        // Character count for message
        document.getElementById('message').addEventListener('input', function() {
            const charCount = this.value.length;
            document.getElementById('charCount').textContent = charCount;
            
            // Update color based on length
            const charCountElem = document.getElementById('charCount');
            if (charCount < 10) {
                charCountElem.style.color = '#dc3545';
            } else if (charCount < 50) {
                charCountElem.style.color = '#ffc107';
            } else {
                charCountElem.style.color = '#28a745';
            }
        });
        
        // File upload handling
        function updateFileInfo() {
            const fileInput = document.getElementById('attachment');
            const fileInfo = document.getElementById('fileInfo');
            
            if (fileInput.files.length > 0) {
                const file = fileInput.files[0];
                const fileSize = (file.size / (1024 * 1024)).toFixed(2); // MB
                
                if (fileSize > 10) {
                    Swal.fire({
                        icon: 'error',
                        title: 'File Too Large',
                        text: 'File size exceeds 10MB limit. Please choose a smaller file.'
                    });
                    fileInput.value = '';
                    fileInfo.innerHTML = '';
                    return;
                }
                
                // Check file type
                const allowedTypes = [
                    'image/jpeg', 'image/png', 'image/gif',
                    'application/pdf',
                    'application/msword',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'text/plain',
                    'video/mp4', 'video/quicktime', 'video/x-msvideo'
                ];
                
                if (!allowedTypes.includes(file.type)) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Invalid File Type',
                        text: 'Please upload only images, PDFs, documents, or videos.'
                    });
                    fileInput.value = '';
                    fileInfo.innerHTML = '';
                    return;
                }
                
                fileInfo.innerHTML = `
                    <div class="alert alert-success p-2">
                        <i class="fas fa-file me-2"></i>
                        <strong>${file.name}</strong> (${fileSize} MB)
                        <button type="button" class="btn btn-sm btn-outline-danger ms-2" 
                                onclick="clearFile()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                `;
            }
        }
        
        function clearFile() {
            document.getElementById('attachment').value = '';
            document.getElementById('fileInfo').innerHTML = '';
        }
        
        // FAQ toggle
        function toggleFAQ(element) {
            const answer = element.nextElementSibling;
            const icon = element.querySelector('i');
            
            if (answer.style.display === 'block') {
                answer.style.display = 'none';
                icon.className = 'fas fa-chevron-down';
            } else {
                answer.style.display = 'block';
                icon.className = 'fas fa-chevron-up';
            }
        }
        
        // Form submission handling
        document.getElementById('supportForm').addEventListener('submit', function(e) {
            const submitBtn = document.getElementById('submitBtn');
            const originalText = submitBtn.innerHTML;
            
            // Show loading state
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Submitting...';
            submitBtn.disabled = true;
            
            // Validate form
            const message = document.getElementById('message').value;
            if (message.length < 10) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Message Too Short',
                    text: 'Please provide a detailed message (at least 10 characters).'
                });
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
                return false;
            }
            
            // Continue with submission
            return true;
        });
        
        // View ticket details
        function viewTicket(ticketId) {
            Swal.fire({
                title: 'Ticket Details',
                html: `<div class="text-center">
                    <i class="fas fa-ticket-alt fa-3x text-primary mb-3"></i>
                    <h5>Ticket ID: ${ticketId}</h5>
                    <p class="text-muted">Ticket details page is under development.</p>
                    <p>For now, please contact support with your ticket ID for updates.</p>
                </div>`,
                showConfirmButton: true,
                confirmButtonText: 'OK',
                showCloseButton: true
            });
        }
        
        // Live chat function
        function openLiveChat() {
            Swal.fire({
                title: 'Live Chat Support',
                html: `
                    <div class="text-center">
                        <i class="fas fa-comments fa-4x text-primary mb-3"></i>
                        <p>Our live chat support is currently available during business hours.</p>
                        <p><strong>Hours:</strong> Mon-Fri, 9AM-6PM WAT</p>
                        <button class="btn btn-primary mt-3" onclick="startLiveChat()">
                            <i class="fas fa-comment-dots me-2"></i>Start Live Chat
                        </button>
                    </div>
                `,
                showConfirmButton: false,
                showCloseButton: true
            });
        }
        
        function startLiveChat() {
            Swal.fire({
                title: 'Connecting to agent...',
                html: '<div class="spinner-border text-primary" role="status"></div>',
                showConfirmButton: false,
                allowOutsideClick: false
            });
            
            // Simulate connection delay
            setTimeout(() => {
                Swal.fire({
                    title: 'Chat Connected!',
                    html: `
                        <div class="chat-container" style="max-height: 300px; overflow-y: auto;">
                            <div class="text-start mb-2">
                                <div class="bg-light p-3 rounded" style="max-width: 80%;">
                                    <strong>Support Agent:</strong> Hello! How can I help you today?
                                </div>
                            </div>
                        </div>
                        <div class="mt-3">
                            <input type="text" class="form-control" id="chatMessage" placeholder="Type your message...">
                            <button class="btn btn-primary w-100 mt-2" onclick="sendChatMessage()">Send</button>
                        </div>
                    `,
                    showConfirmButton: false,
                    showCloseButton: true
                });
            }, 2000);
        }
        
        // Send chat message
        function sendChatMessage() {
            const message = document.getElementById('chatMessage').value;
            if (message.trim()) {
                const chatContainer = document.querySelector('.chat-container');
                chatContainer.innerHTML += `
                    <div class="text-end mb-2">
                        <div class="bg-primary text-white p-3 rounded" style="max-width: 80%; margin-left: auto;">
                            <strong>You:</strong> ${message}
                        </div>
                    </div>
                `;
                document.getElementById('chatMessage').value = '';
                chatContainer.scrollTop = chatContainer.scrollHeight;
            }
        }
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Trigger character count on load
            const messageField = document.getElementById('message');
            if (messageField) {
                messageField.dispatchEvent(new Event('input'));
            }
        });
    </script>
</body>
</html>