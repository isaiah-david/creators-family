<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Redirect if not logged in or not a creator
if (!isLoggedIn() || $_SESSION['user_type'] !== 'creator') {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$user_data = getUserData($user_id);
$points_data = getUserPoints($user_id);

// Handle account updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $full_name = trim($_POST['full_name']);
        $phone = trim($_POST['phone']);
        $country = trim($_POST['country']);
        
        $stmt = $pdo->prepare("UPDATE users SET full_name = ?, phone = ?, country = ? WHERE id = ?");
        if ($stmt->execute([$full_name, $phone, $country, $user_id])) {
            $_SESSION['success'] = 'Profile updated successfully!';
        } else {
            $_SESSION['error'] = 'Failed to update profile. Please try again.';
        }
    } elseif (isset($_POST['update_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (!password_verify($current_password, $user_data['password'])) {
            $_SESSION['error'] = 'Current password is incorrect.';
        } elseif ($new_password !== $confirm_password) {
            $_SESSION['error'] = 'New passwords do not match.';
        } elseif (strlen($new_password) < 6) {
            $_SESSION['error'] = 'New password must be at least 6 characters long.';
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            if ($stmt->execute([$hashed_password, $user_id])) {
                $_SESSION['success'] = 'Password updated successfully!';
            } else {
                $_SESSION['error'] = 'Failed to update password. Please try again.';
            }
        }
    }
    
    redirect('account.php');
}

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Settings - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome@6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3f37c9;
            --sidebar-width: 250px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background-color: #f5f7fb;
            color: #333;
            transition: all 0.3s ease;
        }

        /* SIDEBAR STYLES */
        .sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(180deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            padding-top: 20px;
            overflow-y: auto;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            z-index: 1000;
        }

        /* MOBILE OVERLAY AND CLOSED STATE */
        @media (max-width: 992px) {
            .sidebar {
                left: -260px;
            }
            .sidebar.open {
                left: 0;
            }
            
            /* Overlay when sidebar is open on mobile */
            .sidebar-overlay {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.5);
                z-index: 999;
                opacity: 0;
                visibility: hidden;
                transition: all 0.3s ease;
            }
            
            .sidebar-overlay.active {
                opacity: 1;
                visibility: visible;
            }
        }

        /* DESKTOP CONTENT PUSH */
        @media (min-width: 993px) {
            .main-content {
                margin-left: var(--sidebar-width);
                width: calc(100% - var(--sidebar-width));
                transition: margin-left 0.3s ease;
            }
            
            /* Hide mobile overlay on desktop */
            .sidebar-overlay {
                display: none;
            }
        }

        /* SIDEBAR HEADER */
        .sidebar .brand {
            text-align: center;
            padding: 10px 20px;
            margin-bottom: 10px;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }

        .sidebar .brand img {
            height: 40px;
            margin-bottom: 5px;
            max-width: 100%;
        }

        .sidebar .brand h5 {
            margin: 0;
            font-size: 1.1rem;
            font-weight: 600;
        }

        .sidebar .brand small {
            font-size: 0.8rem;
            opacity: 0.8;
        }

        /* NAV LINKS */
        .sidebar .nav-link {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: white;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            text-decoration: none;
            font-size: .95rem;
            transition: all 0.3s;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .sidebar .nav-link i {
            width: 20px;
            margin-right: 10px;
            font-size: 1.1rem;
            flex-shrink: 0;
        }

        .sidebar .nav-link:hover, 
        .sidebar .nav-link.active {
            background: rgba(255, 255, 255, 0.15);
            padding-left: 25px;
            border-left: 4px solid white;
        }

        /* MOBILE TOGGLE BUTTON */
        .mobile-toggle {
            position: fixed;
            top: 15px;
            left: 15px;
            width: 47px;
            height: 47px;
            background: #ffffff;
            border-radius: 14px;
            border: none;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            z-index: 1200;
            box-shadow: 0 4px 12px rgba(0,0,0,0.18);
            transition: all 0.3s ease;
        }

        .mobile-toggle span {
            width: 24px;
            height: 3px;
            background: var(--primary);
            border-radius: 4px;
            transition: 0.3s ease;
        }

        /* Hide on desktop */
        @media (min-width: 993px) {
            .mobile-toggle {
                display: none;
            }
        }

        /* ANIMATION WHEN OPEN */
        .mobile-toggle.open span:nth-child(1) {
            transform: translateY(9px) rotate(45deg);
        }

        .mobile-toggle.open span:nth-child(2) {
            opacity: 0;
        }

        .mobile-toggle.open span:nth-child(3) {
            transform: translateY(-9px) rotate(-45deg);
        }

        /* Ensure body doesn't scroll when sidebar is open on mobile */
        body.sidebar-open {
            overflow: hidden;
        }

        /* MAIN CONTENT STYLES */
        .main-content {
            padding: 20px;
            min-height: 100vh;
        }

        .account-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 25px;
        }
        
        .nav-pills .nav-link {
            border-radius: 10px;
            margin-bottom: 10px;
            padding: 12px 20px;
            border: none;
            text-align: left;
            color: #333;
            background: #f8f9fa;
        }
        
        .nav-pills .nav-link.active {
            background: #4361ee;
            color: white;
        }
        
        .nav-pills .nav-link:hover {
            background: #e9ecef;
        }
        
        .nav-pills .nav-link.active:hover {
            background: #3f37c9;
        }
        
        .account-section {
            display: none;
        }
        
        .account-section.active {
            display: block;
        }
    </style>
</head>
<body>
    <!-- MOBILE TOGGLE BUTTON -->
    <button class="mobile-toggle" onclick="toggleSidebar()">
        <span></span>
        <span></span>
        <span></span>
    </button>

    <!-- OVERLAY FOR MOBILE -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

    <!-- SIDEBAR -->
    <div class="sidebar" id="sidebar">
        <div class="brand">
            <img src="../assets/images/logo.png" alt="Creators Family">
            <h5> Creators Family</h5>
            <small>Creator Portal</small>
        </div>

        <nav class="nav flex-column mt-4">
            <a class="nav-link <?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>" 
               href="dashboard.php">
                <i class="fas fa-home"></i> Dashboard
            </a>

            <a class="nav-link <?php echo ($current_page == 'publish.php') ? 'active' : ''; ?>" 
               href="publish.php">
                <i class="fas fa-plus-circle"></i> Publish Content
            </a>

            <a class="nav-link <?php echo ($current_page == 'content.php') ? 'active' : ''; ?>" 
               href="content.php">
                <i class="fas fa-bullhorn"></i> My Campaigns
            </a>

            <a class="nav-link <?php echo ($current_page == 'analytics.php') ? 'active' : ''; ?>" 
               href="analytics.php">
                <i class="fas fa-chart-bar"></i> Analytics
            </a>

            <a class="nav-link <?php echo ($current_page == 'tasks.php') ? 'active' : ''; ?>" 
               href="tasks.php">
                <i class="fas fa-tasks"></i> Engagement Tasks
            </a>

            <a class="nav-link <?php echo ($current_page == 'earnings.php') ? 'active' : ''; ?>" 
               href="earnings.php">
                <i class="fas fa-wallet"></i> Earnings
            </a>

            <a class="nav-link <?php echo ($current_page == 'withdraw.php') ? 'active' : ''; ?>" 
               href="withdraw.php">
                <i class="fas fa-money-bill-wave"></i> Withdraw
            </a>

            <a class="nav-link <?php echo ($current_page == 'profile.php') ? 'active' : ''; ?>" 
               href="profile.php">
                <i class="fas fa-user"></i> Profile
            </a>

            <a class="nav-link <?php echo ($current_page == 'account.php') ? 'active' : ''; ?>" 
               href="account.php">
                <i class="fas fa-cog"></i> Settings
            </a>

            <a class="nav-link" href="../logout.php">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </nav>
        
        <!-- Account Status -->
        <div class="p-3 mt-4" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
            <small class="text-light">Account Status</small>
            <div class="d-flex justify-content-between align-items-center mt-2">
                <span class="badge bg-<?php echo $user_data['account_type'] === 'vip' ? 'warning' : ($user_data['account_type'] === 'member' ? 'success' : 'info'); ?>">
                    <?php echo strtoupper($user_data['account_type']); ?>
                </span>
                <small class="text-light">
                    <?php echo $points_data['points']; ?> pts
                </small>
            </div>
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2>Account Settings</h2>
                <p class="text-muted mb-0">Manage your account preferences and security</p>
            </div>
            <div class="badge bg-<?php echo $user_data['account_type'] === 'vip' ? 'warning' : 'success'; ?> fs-6">
                <?php echo strtoupper($user_data['account_type']); ?> CREATOR
            </div>
        </div>
        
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
        
        <div class="row">
            <!-- Navigation -->
            <div class="col-md-3">
                <div class="account-card">
                    <div class="nav flex-column nav-pills">
                        <button class="nav-link active" data-section="profile">
                            <i class="fas fa-user me-2"></i>Profile
                        </button>
                        <button class="nav-link" data-section="security">
                            <i class="fas fa-lock me-2"></i>Security
                        </button>
                        <button class="nav-link" data-section="notifications">
                            <i class="fas fa-bell me-2"></i>Notifications
                        </button>
                        <button class="nav-link" data-section="billing">
                            <i class="fas fa-credit-card me-2"></i>Billing
                        </button>
                        <button class="nav-link" data-section="preferences">
                            <i class="fas fa-cog me-2"></i>Preferences
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Content -->
            <div class="col-md-9">
                <!-- Profile Section -->
                <div class="account-section active" id="profileSection">
                    <div class="account-card">
                        <h4 class="mb-4">Profile Information</h4>
                        <form method="POST">
                            <input type="hidden" name="update_profile" value="1">
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Full Name</label>
                                        <input type="text" class="form-control" name="full_name" value="<?php echo htmlspecialchars($user_data['full_name']); ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Email Address</label>
                                        <input type="email" class="form-control" value="<?php echo htmlspecialchars($user_data['email']); ?>" disabled>
                                        <small class="form-text text-muted">Email cannot be changed</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Phone Number</label>
                                        <input type="tel" class="form-control" name="phone" value="<?php echo htmlspecialchars($user_data['phone'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Country</label>
                                        <select class="form-select" name="country">
                                            <option value="">Select Country</option>
                                            <option value="Nigeria" <?php echo ($user_data['country'] ?? '') === 'Nigeria' ? 'selected' : ''; ?>>Nigeria</option>
                                            <option value="Ghana" <?php echo ($user_data['country'] ?? '') === 'Ghana' ? 'selected' : ''; ?>>Ghana</option>
                                            <option value="Kenya" <?php echo ($user_data['country'] ?? '') === 'Kenya' ? 'selected' : ''; ?>>Kenya</option>
                                            <option value="South Africa" <?php echo ($user_data['country'] ?? '') === 'South Africa' ? 'selected' : ''; ?>>South Africa</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Account Type</label>
                                <input type="text" class="form-control" value="<?php echo strtoupper($user_data['account_type']); ?>" disabled>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Member Since</label>
                                <input type="text" class="form-control" value="<?php echo date('F j, Y', strtotime($user_data['created_at'])); ?>" disabled>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Update Profile
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Security Section -->
                <div class="account-section" id="securitySection">
                    <div class="account-card">
                        <h4 class="mb-4">Security Settings</h4>
                        <form method="POST">
                            <input type="hidden" name="update_password" value="1">
                            
                            <div class="mb-3">
                                <label class="form-label">Current Password</label>
                                <input type="password" class="form-control" name="current_password" required>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">New Password</label>
                                        <input type="password" class="form-control" name="new_password" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Confirm New Password</label>
                                        <input type="password" class="form-control" name="confirm_password" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                Password must be at least 6 characters long
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-lock me-2"></i>Update Password
                            </button>
                        </form>
                        
                        <hr class="my-4">
                        
                        <h5 class="mb-3">Two-Factor Authentication</h5>
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <strong>2FA Status:</strong>
                                <span class="badge bg-warning text-dark ms-2">Not Enabled</span>
                            </div>
                            <button class="btn btn-outline-primary btn-sm" disabled>
                                Enable 2FA
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Notifications Section -->
                <div class="account-section" id="notificationsSection">
                    <div class="account-card">
                        <h4 class="mb-4">Notification Preferences</h4>
                        
                        <div class="mb-4">
                            <h6>Email Notifications</h6>
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" id="campaignUpdates" checked>
                                <label class="form-check-label" for="campaignUpdates">
                                    Campaign updates and approvals
                                </label>
                            </div>
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" id="performanceReports" checked>
                                <label class="form-check-label" for="performanceReports">
                                    Weekly performance reports
                                </label>
                            </div>
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" id="promotionalEmails">
                                <label class="form-check-label" for="promotionalEmails">
                                    Promotional emails and offers
                                </label>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <h6>Push Notifications</h6>
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" id="taskCompletions" checked>
                                <label class="form-check-label" for="taskCompletions">
                                    Task completion alerts
                                </label>
                            </div>
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" id="newFeatures">
                                <label class="form-check-label" for="newFeatures">
                                    New feature announcements
                                </label>
                            </div>
                        </div>
                        
                        <button class="btn btn-primary" disabled>
                            <i class="fas fa-save me-2"></i>Save Preferences
                        </button>
                    </div>
                </div>
                
                <!-- Billing Section -->
                <div class="account-section" id="billingSection">
                    <div class="account-card">
                        <h4 class="mb-4">Billing Information</h4>
                        
                        <div class="mb-4">
                            <h6>Current Plan</h6>
                            <div class="p-3 bg-light rounded">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong class="text-<?php echo $user_data['account_type'] === 'vip' ? 'warning' : 'success'; ?>">
                                            <?php echo strtoupper($user_data['account_type']); ?> Plan
                                        </strong>
                                        <div class="text-muted small">
                                            <?php echo $user_data['account_type'] === 'vip' ? 'Premium features included' : 'Basic creator features'; ?>
                                        </div>
                                    </div>
                                    <?php if ($user_data['account_type'] !== 'vip'): ?>
                                        <a href="../payment.php?type=vip" class="btn btn-warning btn-sm">
                                            Upgrade to VIP
                                        </a>
                                    <?php else: ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <h6>Payment History</h6>
                            <p class="text-muted">No payment history available.</p>
                        </div>
                        
                        <div class="mb-4">
                            <h6>Billing Details</h6>
                            <p class="text-muted">No billing details saved.</p>
                        </div>
                    </div>
                </div>
                
                <!-- Preferences Section -->
                <div class="account-section" id="preferencesSection">
                    <div class="account-card">
                        <h4 class="mb-4">Account Preferences</h4>
                        
                        <div class="mb-4">
                            <h6>Language & Region</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Language</label>
                                        <select class="form-select" disabled>
                                            <option>English</option>
                                            <option>French</option>
                                            <option>Spanish</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Time Zone</label>
                                        <select class="form-select" disabled>
                                            <option>UTC</option>
                                            <option>EST</option>
                                            <option>PST</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <h6>Privacy Settings</h6>
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" id="profileVisibility" checked>
                                <label class="form-check-label" for="profileVisibility">
                                    Make profile visible to other users
                                </label>
                            </div>
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" id="dataAnalytics" checked>
                                <label class="form-check-label" for="dataAnalytics">
                                    Allow data collection for analytics
                                </label>
                            </div>
                        </div>
                        
                        <button class="btn btn-primary" disabled>
                            <i class="fas fa-save me-2"></i>Save Preferences
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Tab navigation
        document.querySelectorAll('.nav-pills .nav-link').forEach(tab => {
            tab.addEventListener('click', function(e) {
                e.preventDefault();
                
                // Update active tab
                document.querySelectorAll('.nav-pills .nav-link').forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                
                // Show corresponding section
                const section = this.getAttribute('data-section');
                document.querySelectorAll('.account-section').forEach(s => s.classList.remove('active'));
                document.getElementById(section + 'Section').classList.add('active');
            });
        });

        // Sidebar functions
        function toggleSidebar() {
            const sidebar = document.getElementById("sidebar");
            const overlay = document.getElementById("sidebarOverlay");
            const toggleBtn = document.querySelector(".mobile-toggle");
            const body = document.body;

            sidebar.classList.toggle("open");
            overlay.classList.toggle("active");
            toggleBtn.classList.toggle("open");
            body.classList.toggle("sidebar-open");
        }

        function closeSidebar() {
            const sidebar = document.getElementById("sidebar");
            const overlay = document.getElementById("sidebarOverlay");
            const toggleBtn = document.querySelector(".mobile-toggle");
            const body = document.body;

            sidebar.classList.remove("open");
            overlay.classList.remove("active");
            toggleBtn.classList.remove("open");
            body.classList.remove("sidebar-open");
        }

        // Close sidebar when clicking on a link (mobile only)
        document.addEventListener('DOMContentLoaded', function() {
            const navLinks = document.querySelectorAll('.sidebar .nav-link');
            const isMobile = window.innerWidth <= 992;
            
            if (isMobile) {
                navLinks.forEach(link => {
                    link.addEventListener('click', closeSidebar);
                });
            }
            
            // Update on window resize
            window.addEventListener('resize', function() {
                const isMobileNow = window.innerWidth <= 992;
                
                if (!isMobileNow) {
                    // On desktop, ensure sidebar is always open
                    document.getElementById("sidebar").classList.add("open");
                    document.body.classList.remove("sidebar-open");
                } else {
                    // On mobile, close sidebar by default
                    closeSidebar();
                }
            });
        });
    </script>
</body>
</html>