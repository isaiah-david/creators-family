<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Redirect if not logged in or not a user
if (!isLoggedIn() || $_SESSION['user_type'] !== 'user') {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$user_data = getUserData($user_id);
$points_data = getUserPoints($user_id);

// Get earnings history
$stmt = $pdo->prepare("
    SELECT t.*, c.platform, c.engagement_type, u.full_name as creator_name
    FROM tasks t 
    JOIN content c ON t.content_id = c.id 
    JOIN users u ON c.creator_id = u.id
    WHERE t.user_id = ? AND t.status = 'approved'
    ORDER BY t.completed_at DESC
");
$stmt->execute([$user_id]);
$earnings_history = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate monthly earnings
$stmt = $pdo->prepare("
    SELECT 
        DATE_FORMAT(t.completed_at, '%Y-%m') as month,
        COUNT(*) as tasks_completed,
        SUM(t.points_earned) as points_earned,
        SUM(t.points_earned * 0.1) as earnings
    FROM tasks t 
    WHERE t.user_id = ? AND t.status = 'approved'
    GROUP BY DATE_FORMAT(t.completed_at, '%Y-%m')
    ORDER BY month DESC
    LIMIT 6
");
$stmt->execute([$user_id]);
$monthly_earnings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate total stats
$total_earnings = array_sum(array_column($earnings_history, 'points_earned')) * 0.1;
$total_tasks = count($earnings_history);
$avg_earning_per_task = $total_tasks > 0 ? $total_earnings / $total_tasks : 0;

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
            --success: #4cc9f0;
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
        
        .earning-item {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 10px;
            border-left: 4px solid #28a745;
        }
        
        .platform-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }
        
        .youtube { background: #ff0000; }
        .facebook { background: #1877f2; }
        .tiktok { background: #000000; }
        .instagram { background: #E4405F; }
        .twitter { background: #1DA1F2; }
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
            <img src="../assets/images/logo.png" alt=" Creators Family">
            <h5>Creators Family</h5>
            <small>User Portal</small>
        </div>

        <nav class="nav flex-column mt-4">
            <a class="nav-link <?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>" 
               href="dashboard.php">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>

            <a class="nav-link <?php echo ($current_page == 'tasks.php') ? 'active' : ''; ?>" 
               href="tasks.php">
                <i class="fas fa-tasks"></i> Available Tasks
            </a>

            <a class="nav-link <?php echo ($current_page == 'my-tasks.php') ? 'active' : ''; ?>" 
               href="my-tasks.php">
                <i class="fas fa-list-check"></i> My Tasks
            </a>

            <a class="nav-link <?php echo ($current_page == 'earnings.php') ? 'active' : ''; ?>" 
               href="earnings.php">
                <i class="fas fa-money-bill-wave"></i> Earnings
            </a>

            <a class="nav-link <?php echo ($current_page == 'points.php') ? 'active' : ''; ?>" 
               href="points.php">
                <i class="fas fa-star"></i>Fire Points
            </a>

            <a class="nav-link <?php echo ($current_page == 'profile.php') ? 'active' : ''; ?>" 
               href="profile.php">
                <i class="fas fa-user"></i> Profile
            </a>

            <a class="nav-link <?php echo ($current_page == 'withdraw.php') ? 'active' : ''; ?>" 
               href="withdraw.php">
                <i class="fas fa-wallet"></i> Withdraw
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
                <p class="text-muted mb-0">Track your earnings and financial progress</p>
            </div>
            <a href="withdraw.php" class="btn btn-success">
                <i class="fas fa-wallet me-2"></i>Withdraw Funds
            </a>
        </div>
        
        <!-- Balance Overview -->
        <div class="balance-display">
            <div class="balance-amount">$<?php echo number_format($points_data['earnings'], 2); ?></div>
            <p class="mb-0">Available Balance</p>
            <small>Total earned: $<?php echo number_format($total_earnings, 2); ?></small>
        </div>
        
        <div class="row">
            <!-- Earnings Stats -->
            <div class="col-md-8">
                <div class="earnings-card">
                    <h4 class="mb-4">Earnings History</h4>
                    
                    <?php if (empty($earnings_history)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-money-bill-wave fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Earnings Yet</h5>
                            <p class="text-muted">Complete tasks to start earning money</p>
                            <a href="tasks.php" class="btn btn-primary">
                                <i class="fas fa-tasks me-2"></i>Browse Tasks
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Task</th>
                                        <th>Platform</th>
                                        <th>Creator</th>
                                        <th>Fire Points</th>
                                        <th>Earnings</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($earnings_history as $earning): ?>
                                        <tr>
                                            <td>
                                                <div>
                                                    <strong><?php echo ucfirst($earning['task_type']); ?></strong>
                                                    <div class="small text-muted"><?php echo ucfirst($earning['engagement_type']); ?></div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="platform-icon <?php echo $earning['platform']; ?>">
                                                    <i class="fab fa-<?php echo $earning['platform']; ?>"></i>
                                                </div>
                                            </td>
                                            <td><?php echo htmlspecialchars($earning['creator_name']); ?></td>
                                            <td>
                                                <span class="badge bg-warning text-dark">
                                                    +<?php echo $earning['points_earned']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="text-success fw-bold">
                                                    $<?php echo number_format($earning['points_earned'] * 0.1, 2); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php echo date('M j, Y', strtotime($earning['completed_at'])); ?>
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
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span>Total Tasks Completed:</span>
                            <strong><?php echo $total_tasks; ?></strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span>Average per Task:</span>
                            <strong>$<?php echo number_format($avg_earning_per_task, 2); ?></strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span>Total Fire Points Earned:</span>
                            <strong><?php echo array_sum(array_column($earnings_history, 'points_earned')); ?></strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span>Total Earnings:</span>
                            <strong class="text-success">$<?php echo number_format($total_earnings, 2); ?></strong>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <h6 class="mb-3">Monthly Breakdown</h6>
                    <?php if (empty($monthly_earnings)): ?>
                        <p class="text-muted small">No monthly data available</p>
                    <?php else: ?>
                        <?php foreach ($monthly_earnings as $month): ?>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span><?php echo date('M Y', strtotime($month['month'] . '-01')); ?>:</span>
                                <span class="fw-bold">$<?php echo number_format($month['earnings'], 2); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <!-- Quick Actions -->
                <div class="earnings-card">
                    <h6 class="mb-3">Quick Actions</h6>
                    <div class="d-grid gap-2">
                        <a href="tasks.php" class="btn btn-outline-primary">
                            <i class="fas fa-tasks me-2"></i>Find Tasks
                        </a>
                        <a href="withdraw.php" class="btn btn-outline-success">
                            <i class="fas fa-wallet me-2"></i>Withdraw
                        </a>
                        <a href="points.php" class="btn btn-outline-warning">
                            <i class="fas fa-star me-2"></i>View Fire Points
                        </a>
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