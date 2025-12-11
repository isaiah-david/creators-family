<?php
require_once 'access-control.php';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        
        foreach ($_POST as $key => $value) {
            if (strpos($key, 'setting_') === 0) {
                $setting_key = str_replace('setting_', '', $key);
                $setting_value = trim($value);
                
                // Check if setting exists
                $stmt = $pdo->prepare("SELECT id FROM settings WHERE setting_key = ?");
                $stmt->execute([$setting_key]);
                $existing_setting = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($existing_setting) {
                    // Update existing setting
                    $stmt = $pdo->prepare("UPDATE settings SET setting_value = ?, updated_at = CURRENT_TIMESTAMP WHERE setting_key = ?");
                    $stmt->execute([$setting_value, $setting_key]);
                } else {
                    // Insert new setting
                    $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)");
                    $stmt->execute([$setting_key, $setting_value]);
                }
            }
        }
        
        $pdo->commit();
        
        // Set success message
        $_SESSION['success_message'] = "Settings saved and activated successfully!";
        
        // Redirect to prevent form resubmission
        header("Location: settings.php");
        exit();
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error_message'] = "Error saving settings: " . $e->getMessage();
    }
}

// Get all current settings
$settings = [];
$stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Default settings structure
$default_settings = [
    'site_name' => [
        'label' => 'Site Name',
        'type' => 'text',
        'value' => $settings['site_name'] ?? 'BitPi Creators',
        'description' => 'The name of your website'
    ],
    'site_email' => [
        'label' => 'Site Email',
        'type' => 'email',
        'value' => $settings['site_email'] ?? 'admin@bitpi.com',
        'description' => 'Default email for system communications'
    ],
    'currency' => [
        'label' => 'Currency',
        'type' => 'select',
        'value' => $settings['currency'] ?? 'NGN',
        'options' => ['NGN' => 'Naira (₦)', 'USD' => 'US Dollar ($)'],
        'description' => 'Default currency for the system'
    ],
    'conversion_rate' => [
        'label' => 'USD to Naira Rate',
        'type' => 'number',
        'value' => $settings['conversion_rate'] ?? '100',
        'description' => 'Conversion rate for USD to Naira (1 USD = X Naira)'
    ],
    'min_withdrawal' => [
        'label' => 'Minimum Withdrawal',
        'type' => 'number',
        'value' => $settings['min_withdrawal'] ?? '5000',
        'description' => 'Minimum amount users can withdraw'
    ],
    'max_withdrawal' => [
        'label' => 'Maximum Withdrawal',
        'type' => 'number',
        'value' => $settings['max_withdrawal'] ?? '50000',
        'description' => 'Maximum amount users can withdraw per transaction'
    ],
    'creator_commission' => [
        'label' => 'Creator Commission (%)',
        'type' => 'number',
        'value' => $settings['creator_commission'] ?? '70',
        'description' => 'Percentage commission for creators'
    ],
    'admin_commission' => [
        'label' => 'Admin Commission (%)',
        'type' => 'number',
        'value' => $settings['admin_commission'] ?? '30',
        'description' => 'Percentage commission for admin'
    ],
    'auto_approve_content' => [
        'label' => 'Auto Approve Content',
        'type' => 'select',
        'value' => $settings['auto_approve_content'] ?? 'no',
        'options' => ['yes' => 'Yes', 'no' => 'No'],
        'description' => 'Automatically approve content submissions'
    ],
    'auto_approve_tasks' => [
        'label' => 'Auto Approve Tasks',
        'type' => 'select',
        'value' => $settings['auto_approve_tasks'] ?? 'no',
        'options' => ['yes' => 'Yes', 'no' => 'No'],
        'description' => 'Automatically approve task submissions'
    ],
    'maintenance_mode' => [
        'label' => 'Maintenance Mode',
        'type' => 'select',
        'value' => $settings['maintenance_mode'] ?? 'no',
        'options' => ['yes' => 'Yes', 'no' => 'No'],
        'description' => 'Put the site in maintenance mode'
    ],
    'registration_enabled' => [
        'label' => 'User Registration',
        'type' => 'select',
        'value' => $settings['registration_enabled'] ?? 'yes',
        'options' => ['yes' => 'Enabled', 'no' => 'Disabled'],
        'description' => 'Allow new user registrations'
    ],
    'withdrawal_enabled' => [
        'label' => 'Withdrawals',
        'type' => 'select',
        'value' => $settings['withdrawal_enabled'] ?? 'yes',
        'options' => ['yes' => 'Enabled', 'no' => 'Disabled'],
        'description' => 'Allow withdrawal requests'
    ],
    'payment_enabled' => [
        'label' => 'Payments',
        'type' => 'select',
        'value' => $settings['payment_enabled'] ?? 'yes',
        'options' => ['yes' => 'Enabled', 'no' => 'Disabled'],
        'description' => 'Allow payment processing'
    ]
];

$current_page = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome@6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3f37c9;
            --success: #4cc9f0;
            --danger: #e63946;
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

        @media (min-width: 993px) {
            .mobile-toggle {
                display: none;
            }
        }

        .mobile-toggle.open span:nth-child(1) {
            transform: translateY(9px) rotate(45deg);
        }

        .mobile-toggle.open span:nth-child(2) {
            opacity: 0;
        }

        .mobile-toggle.open span:nth-child(3) {
            transform: translateY(-9px) rotate(-45deg);
        }

        body.sidebar-open {
            overflow: hidden;
        }

        /* MAIN CONTENT STYLES */
        .main-content {
            padding: 20px;
            min-height: 100vh;
        }
        
        .setting-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .setting-group {
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }
        
        .setting-group:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }
        
        .form-label {
            font-weight: 600;
            color: #333;
        }
        
        .form-text {
            font-size: 0.875rem;
            color: #6c757d;
        }
        
        .section-title {
            color: var(--primary);
            border-bottom: 2px solid var(--primary);
            padding-bottom: 10px;
            margin-bottom: 20px;
            font-weight: 600;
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
            <img src="../assets/images/logo.png" alt="BitPi Creators">
            <h5>BitPi Admin</h5>
            <small>Admin Portal</small>
        </div>

        <nav class="nav flex-column mt-4">
            <a class="nav-link <?php echo ($current_page == 'index.php') ? 'active' : ''; ?>" 
               href="index.php">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>

            <a class="nav-link <?php echo ($current_page == 'users.php') ? 'active' : ''; ?>" 
               href="users.php">
                <i class="fas fa-users"></i> Users
            </a>

            <a class="nav-link <?php echo ($current_page == 'creators.php') ? 'active' : ''; ?>" 
               href="creators.php">
                <i class="fas fa-user-tie"></i> Creators
            </a>

            <a class="nav-link <?php echo ($current_page == 'content.php') ? 'active' : ''; ?>" 
               href="content.php">
                <i class="fas fa-file-alt"></i> Content
            </a>

            <a class="nav-link <?php echo ($current_page == 'tasks.php') ? 'active' : ''; ?>" 
               href="tasks.php">
                <i class="fas fa-tasks"></i> Tasks
            </a>

            <a class="nav-link <?php echo ($current_page == 'payments.php') ? 'active' : ''; ?>" 
               href="payments.php">
                <i class="fas fa-money-bill-wave"></i> Payments
            </a>

            <a class="nav-link <?php echo ($current_page == 'withdrawals.php') ? 'active' : ''; ?>" 
               href="withdrawals.php">
                <i class="fas fa-wallet"></i> Withdrawals
            </a>

            <a class="nav-link <?php echo ($current_page == 'settings.php') ? 'active' : ''; ?>" 
               href="settings.php">
                <i class="fas fa-cog"></i> Settings
            </a>

            <a class="nav-link <?php echo ($current_page == 'support.php') ? 'active' : ''; ?>" 
               href="support.php">
                <i class="fas fa-headset"></i> Support Tickets
            </a>

            <a class="nav-link" href="../logout.php">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </nav>
        
        <!-- Admin Info -->
        <div class="p-3 mt-4" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
            <small class="text-light">Logged in as</small>
            <div class="fw-bold"><?php echo htmlspecialchars($admin_data['full_name']); ?></div>
            <small class="text-light"><?php echo $admin_data['email']; ?></small>
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>System Settings</h2>
            <div class="d-flex align-items-center">
                <span class="me-3">Welcome, <?php echo htmlspecialchars($admin_data['full_name']); ?></span>
                <div class="badge bg-danger">ADMIN</div>
            </div>
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['success_message']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['error_message']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="row">
                <div class="col-12">
                    <div class="setting-card">
                        <h4 class="section-title">General Settings</h4>
                        
                        <div class="row">
                            <?php foreach (['site_name', 'site_email', 'currency', 'conversion_rate'] as $key): ?>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label"><?php echo $default_settings[$key]['label']; ?></label>
                                    <?php if ($default_settings[$key]['type'] === 'select'): ?>
                                        <select name="setting_<?php echo $key; ?>" class="form-select">
                                            <?php foreach ($default_settings[$key]['options'] as $option_value => $option_label): ?>
                                                <option value="<?php echo $option_value; ?>" <?php echo ($default_settings[$key]['value'] == $option_value) ? 'selected' : ''; ?>>
                                                    <?php echo $option_label; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php else: ?>
                                        <input type="<?php echo $default_settings[$key]['type']; ?>" 
                                               name="setting_<?php echo $key; ?>" 
                                               class="form-control" 
                                               value="<?php echo htmlspecialchars($default_settings[$key]['value']); ?>"
                                               <?php echo ($default_settings[$key]['type'] === 'number') ? 'step="0.01"' : ''; ?>>
                                    <?php endif; ?>
                                    <div class="form-text"><?php echo $default_settings[$key]['description']; ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="setting-card">
                        <h4 class="section-title">Financial Settings</h4>
                        
                        <div class="row">
                            <?php foreach (['min_withdrawal', 'max_withdrawal', 'creator_commission', 'admin_commission'] as $key): ?>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label"><?php echo $default_settings[$key]['label']; ?></label>
                                    <input type="<?php echo $default_settings[$key]['type']; ?>" 
                                           name="setting_<?php echo $key; ?>" 
                                           class="form-control" 
                                           value="<?php echo htmlspecialchars($default_settings[$key]['value']); ?>"
                                           <?php echo ($default_settings[$key]['type'] === 'number') ? 'step="0.01"' : ''; ?>>
                                    <div class="form-text"><?php echo $default_settings[$key]['description']; ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="setting-card">
                        <h4 class="section-title">System Features</h4>
                        
                        <div class="row">
                            <?php foreach (['auto_approve_content', 'auto_approve_tasks', 'maintenance_mode', 'registration_enabled', 'withdrawal_enabled', 'payment_enabled'] as $key): ?>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label"><?php echo $default_settings[$key]['label']; ?></label>
                                    <select name="setting_<?php echo $key; ?>" class="form-select">
                                        <?php foreach ($default_settings[$key]['options'] as $option_value => $option_label): ?>
                                            <option value="<?php echo $option_value; ?>" <?php echo ($default_settings[$key]['value'] == $option_value) ? 'selected' : ''; ?>>
                                                <?php echo $option_label; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="form-text"><?php echo $default_settings[$key]['description']; ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="text-center mt-4">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-save me-2"></i>Save & Activate All Settings
                        </button>
                        <p class="text-muted mt-2">All settings are saved and activated immediately upon submission</p>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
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
                    document.getElementById("sidebar").classList.add("open");
                    document.body.classList.remove("sidebar-open");
                } else {
                    closeSidebar();
                }
            });
        });

        // Real-time validation for commission percentages
        document.addEventListener('DOMContentLoaded', function() {
            const creatorCommission = document.querySelector('input[name="setting_creator_commission"]');
            const adminCommission = document.querySelector('input[name="setting_admin_commission"]');
            
            function validateCommissions() {
                const creatorValue = parseFloat(creatorCommission.value) || 0;
                const adminValue = parseFloat(adminCommission.value) || 0;
                const total = creatorValue + adminValue;
                
                if (total !== 100) {
                    creatorCommission.style.borderColor = 'red';
                    adminCommission.style.borderColor = 'red';
                } else {
                    creatorCommission.style.borderColor = '';
                    adminCommission.style.borderColor = '';
                }
            }
            
            if (creatorCommission && adminCommission) {
                creatorCommission.addEventListener('input', validateCommissions);
                adminCommission.addEventListener('input', validateCommissions);
                validateCommissions(); // Initial validation
            }
        });
    </script>
</body>
</html>