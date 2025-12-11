<?php
require_once 'access-control.php';

// Get admin stats
$stats = getAdminStats();

// Get recent activities
$recent_content = $pdo->query("SELECT c.*, u.full_name as creator_name FROM content c JOIN users u ON c.creator_id = u.id WHERE c.status = 'pending' ORDER BY c.created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
$recent_payments = $pdo->query("SELECT p.*, u.full_name FROM payments p JOIN users u ON p.user_id = u.id ORDER BY p.created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
$recent_withdrawals = $pdo->query("SELECT w.*, u.full_name FROM withdrawals w JOIN users u ON w.user_id = u.id ORDER BY w.created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

// Currency conversion function
function usdToNaira($usdAmount) {
    return $usdAmount * 1000;
}

function formatNaira($amount) {
    return '₦' . number_format($amount, 0);
}

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo SITE_NAME; ?></title>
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
        
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .stat-card i {
            font-size: 2rem;
            margin-bottom: 15px;
        }
        
        .users-card i { color: var(--primary); }
        .creators-card i { color: var(--success); }
        .content-card i { color: #ff9e00; }
        .tasks-card i { color: var(--danger); }
        .revenue-card i { color: #28a745; }
        
        .activity-item {
            border-left: 3px solid var(--primary);
            padding-left: 15px;
            margin-bottom: 15px;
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
            <h2>Admin Dashboard</h2>
            <div class="d-flex align-items-center">
                <span class="me-3">Welcome, <?php echo htmlspecialchars($admin_data['full_name']); ?></span>
                <div class="badge bg-danger">ADMIN</div>
            </div>
        </div>
        
        <!-- Stats Cards -->
        <div class="row mb-4">
            <div class="col-md-2">
                <div class="stat-card users-card">
                    <i class="fas fa-users"></i>
                    <h3><?php echo $stats['total_users']; ?></h3>
                    <p class="text-muted mb-0">Total Users</p>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stat-card creators-card">
                    <i class="fas fa-user-tie"></i>
                    <h3><?php echo $stats['total_creators']; ?></h3>
                    <p class="text-muted mb-0">Creators</p>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stat-card content-card">
                    <i class="fas fa-file-alt"></i>
                    <h3><?php echo $stats['total_content']; ?></h3>
                    <p class="text-muted mb-0">Content</p>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stat-card tasks-card">
                    <i class="fas fa-tasks"></i>
                    <h3><?php echo $stats['total_tasks']; ?></h3>
                    <p class="text-muted mb-0">Tasks</p>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stat-card revenue-card">
                    <i class="fas fa-money-bill-wave"></i>
                    <h3><?php echo formatNaira(usdToNaira($stats['total_revenue'])); ?></h3>
                    <p class="text-muted mb-0">Revenue</p>
                </div>
            </div>
        </div>
        
        <!-- Recent Activities -->
        <div class="row">
            <!-- Pending Content -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Pending Content</h5>
                        <span class="badge bg-warning"><?php echo $stats['pending_content']; ?> pending</span>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_content)): ?>
                            <p class="text-muted text-center py-3">No pending content</p>
                        <?php else: ?>
                            <?php foreach ($recent_content as $content): ?>
                                <div class="activity-item">
                                    <strong><?php echo htmlspecialchars($content['creator_name']); ?></strong>
                                    <div class="small text-muted">
                                        <?php echo ucfirst($content['platform']); ?> - <?php echo ucfirst($content['engagement_type']); ?>
                                    </div>
                                    <div class="small">
                                        <a href="content.php" class="text-primary">Review →</a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Recent Payments -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Recent Payments</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_payments)): ?>
                            <p class="text-muted text-center py-3">No recent payments</p>
                        <?php else: ?>
                            <?php foreach ($recent_payments as $payment): ?>
                                <div class="activity-item">
                                    <strong><?php echo htmlspecialchars($payment['full_name']); ?></strong>
                                    <div class="small text-muted">
                                        <?php echo formatNaira(usdToNaira($payment['amount'] / 100)); ?> - <?php echo ucfirst($payment['payment_type']); ?>
                                    </div>
                                    <div class="small text-success">
                                        <?php echo ucfirst($payment['status']); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Recent Withdrawals -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Recent Withdrawals</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_withdrawals)): ?>
                            <p class="text-muted text-center py-3">No recent withdrawals</p>
                        <?php else: ?>
                            <?php foreach ($recent_withdrawals as $withdrawal): ?>
                                <div class="activity-item">
                                    <strong><?php echo htmlspecialchars($withdrawal['full_name']); ?></strong>
                                    <div class="small text-muted">
                                        <?php echo formatNaira(usdToNaira($withdrawal['amount'])); ?>
                                    </div>
                                    <div class="small">
                                        <span class="badge bg-<?php echo $withdrawal['status'] === 'pending' ? 'warning' : ($withdrawal['status'] === 'completed' ? 'success' : 'secondary'); ?>">
                                            <?php echo ucfirst($withdrawal['status']); ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <a href="users.php" class="btn btn-outline-primary w-100">
                                    <i class="fas fa-users me-2"></i>Manage Users
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="content.php" class="btn btn-outline-primary w-100">
                                    <i class="fas fa-file-alt me-2"></i>Review Content
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="tasks.php" class="btn btn-outline-primary w-100">
                                    <i class="fas fa-tasks me-2"></i>Approve Tasks
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="settings.php" class="btn btn-outline-primary w-100">
                                    <i class="fas fa-cog me-2"></i>System Settings
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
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