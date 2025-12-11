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

// Get earnings data (in a real system, you'd have proper earnings tracking)
$stmt = $pdo->prepare("
    SELECT 
        c.platform,
        COUNT(c.id) as campaigns,
        SUM(c.engagement_target) as engagement_goal,
        SUM(t.completed_tasks) as engagements_achieved,
        SUM(t.completed_tasks * 0.05) as earnings
    FROM content c
    LEFT JOIN (
        SELECT content_id, COUNT(*) as completed_tasks 
        FROM tasks 
        WHERE status = 'approved' 
        GROUP BY content_id
    ) t ON c.id = t.content_id
    WHERE c.creator_id = ? AND c.status = 'approved'
    GROUP BY c.platform
");
$stmt->execute([$user_id]);
$earnings_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate totals
$total_earnings = array_sum(array_column($earnings_data, 'earnings'));
$total_engagements = array_sum(array_column($earnings_data, 'engagements_achieved'));
$total_campaigns = array_sum(array_column($earnings_data, 'campaigns'));

// Get monthly earnings
$stmt = $pdo->prepare("
    SELECT 
        DATE_FORMAT(c.created_at, '%Y-%m') as month,
        COUNT(c.id) as campaigns,
        SUM(t.completed_tasks) as engagements,
        SUM(t.completed_tasks * 0.05) as earnings
    FROM content c
    LEFT JOIN (
        SELECT content_id, COUNT(*) as completed_tasks 
        FROM tasks 
        WHERE status = 'approved' 
        GROUP BY content_id
    ) t ON c.id = t.content_id
    WHERE c.creator_id = ?
    GROUP BY DATE_FORMAT(c.created_at, '%Y-%m')
    ORDER BY month DESC
    LIMIT 6
");
$stmt->execute([$user_id]);
$monthly_earnings = $stmt->fetchAll(PDO::FETCH_ASSOC);

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Earnings - <?php echo SITE_NAME; ?></title>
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

        .earnings-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 25px;
        }
        
        .balance-display {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            margin-bottom: 25px;
        }
        
        .balance-amount {
            font-size: 3rem;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .platform-earnings {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 10px;
        }
        
        .earning-item {
            border-left: 4px solid #28a745;
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
        }

        /* Platform-specific colors */
        .text-instagram { color: #E4405F; }
        .text-youtube { color: #FF0000; }
        .text-tiktok { color: #000000; }
        .text-twitter { color: #1DA1F2; }
        .text-facebook { color: #1877F2; }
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
            <h5>Creators Family</h5>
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
                <h2>Earnings</h2>
                <p class="text-muted mb-0">Track your campaign earnings and revenue</p>
            </div>
            <div class="badge bg-success fs-6">
                <i class="fas fa-money-bill-wave me-1"></i>Revenue Dashboard
            </div>
        </div>
        
        <!-- Balance Overview -->
        <div class="balance-display">
            <div class="balance-amount">$<?php echo number_format($points_data['earnings'], 2); ?></div>
            <p class="mb-0">Available Balance</p>
            <small>Total earned: $<?php echo number_format($total_earnings, 2); ?></small>
        </div>
        
        <div class="row">
            <!-- Earnings Breakdown -->
            <div class="col-md-8">
                <div class="earnings-card">
                    <h4 class="mb-4">Earnings Breakdown</h4>
                    
                    <?php if (empty($earnings_data)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-money-bill-wave fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Earnings Yet</h5>
                            <p class="text-muted">Launch campaigns to start earning revenue</p>
                            <a href="publish.php" class="btn btn-primary">
                                <i class="fas fa-rocket me-2"></i>Create Campaign
                            </a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($earnings_data as $earning): ?>
                            <div class="platform-earnings">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="fw-bold">
                                        <i class="fab fa-<?php echo $earning['platform']; ?> me-2 text-<?php echo $earning['platform']; ?>"></i>
                                        <?php echo ucfirst($earning['platform']); ?>
                                    </span>
                                    <span class="text-success fw-bold">
                                        $<?php echo number_format($earning['earnings'], 2); ?>
                                    </span>
                                </div>
                                
                                <div class="d-flex justify-content-between align-items-center text-muted small">
                                    <span><?php echo $earning['campaigns']; ?> campaigns</span>
                                    <span><?php echo $earning['engagements_achieved']; ?>/<?php echo $earning['engagement_goal']; ?> engagements</span>
                                </div>
                                
                                <div class="progress mt-2" style="height: 6px;">
                                    <div class="progress-bar bg-success" 
                                         style="width: <?php echo $earning['engagement_goal'] > 0 ? min(($earning['engagements_achieved'] / $earning['engagement_goal'] * 100), 100) : 0; ?>%">
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <!-- Monthly Earnings -->
                <div class="earnings-card">
                    <h4 class="mb-4">Monthly Earnings</h4>
                    
                    <?php if (empty($monthly_earnings)): ?>
                        <p class="text-muted text-center py-3">No monthly earnings data available</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Month</th>
                                        <th>Campaigns</th>
                                        <th>Engagements</th>
                                        <th>Earnings</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($monthly_earnings as $month): ?>
                                        <tr>
                                            <td><?php echo date('F Y', strtotime($month['month'] . '-01')); ?></td>
                                            <td><?php echo $month['campaigns']; ?></td>
                                            <td><?php echo $month['engagements']; ?></td>
                                            <td class="text-success fw-bold">
                                                $<?php echo number_format($month['earnings'], 2); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Earnings Summary -->
            <div class="col-md-4">
                <div class="earnings-card">
                    <h5 class="mb-4">Earnings Summary</h5>
                    
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span>Total Campaigns:</span>
                            <strong><?php echo $total_campaigns; ?></strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span>Total Engagements:</span>
                            <strong><?php echo number_format($total_engagements); ?></strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span>Total Earnings:</span>
                            <strong class="text-success">$<?php echo number_format($total_earnings, 2); ?></strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span>Available Balance:</span>
                            <strong class="text-primary">$<?php echo number_format($points_data['earnings'], 2); ?></strong>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <h6 class="mb-3">Earnings Rate</h6>
                    <div class="mb-2">
                        <small class="text-muted">Per Engagement</small>
                        <div class="fw-bold text-success">$0.05</div>
                    </div>
                    <div class="mb-2">
                        <small class="text-muted">Estimated CPM</small>
                        <div class="fw-bold text-info">$5.00</div>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="earnings-card">
                    <h6 class="mb-3">Quick Actions</h6>
                    <div class="d-grid gap-2">
                        <a href="publish.php" class="btn btn-outline-primary">
                            <i class="fas fa-plus-circle me-2"></i>New Campaign
                        </a>
                        <a href="content.php" class="btn btn-outline-success">
                            <i class="fas fa-bullhorn me-2"></i>My Campaigns
                        </a>
                        <a href="../withdraw.php" class="btn btn-outline-warning">
                            <i class="fas fa-wallet me-2"></i>Withdraw Funds
                        </a>
                    </div>
                </div>
                
                <!-- Earnings Tips -->
                <div class="earnings-card">
                    <h6 class="mb-3">Maximize Earnings</h6>
                    <ul class="list-unstyled small">
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Create engaging content
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Use multiple platforms
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Set realistic targets
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Monitor performance
                        </li>
                    </ul>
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