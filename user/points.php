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

// Get points history
$stmt = $pdo->prepare("
    SELECT t.*, c.platform, c.engagement_type, u.full_name as creator_name
    FROM tasks t 
    JOIN content c ON t.content_id = c.id 
    JOIN users u ON c.creator_id = u.id
    WHERE t.user_id = ? AND t.status = 'approved'
    ORDER BY t.completed_at DESC
");
$stmt->execute([$user_id]);
$points_history = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate points statistics
$total_points = $points_data['points'];
$points_used = 0; // In a real system, you'd track points usage
$points_available = $total_points - $points_used;
$points_value = $points_available * 0.1; // Each point = $0.10

// Get points by platform
$platform_points = [];
foreach ($points_history as $point) {
    $platform = $point['platform'];
    if (!isset($platform_points[$platform])) {
        $platform_points[$platform] = 0;
    }
    $platform_points[$platform] += $point['points_earned'];
}

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fire Points - <?php echo SITE_NAME; ?></title>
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

        .points-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 25px;
        }
        
        .points-display {
            background: linear-gradient(135deg, #ff9a00, #ff6a00);
            color: white;
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            margin-bottom: 25px;
        }
        
        .points-amount {
            font-size: 3rem;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .points-value {
            font-size: 1.5rem;
            opacity: 0.9;
        }
        
        .platform-points {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 10px;
        }
        
        .points-progress {
            height: 8px;
            border-radius: 4px;
            background: #e9ecef;
            margin: 10px 0;
        }
        
        .points-progress-bar {
            height: 100%;
            border-radius: 4px;
            background: linear-gradient(135deg, #ff9a00, #ff6a00);
        }

        /* Platform-specific colors */
        .text-youtube { color: #FF0000; }
        .text-facebook { color: #1877F2; }
        .text-tiktok { color: #000000; }
        .text-instagram { color: #E4405F; }
        .text-twitter { color: #1DA1F2; }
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
                <h2>Fire Points & Rewards</h2>
                <p class="text-muted mb-0">Earn Fire points and unlock rewards</p>
            </div>
            <div class="badge bg-warning text-dark fs-6">
                <i class="fas fa-star me-1"></i>1 Fire Point = $0.10
            </div>
        </div>
        
        <!-- Points Overview -->
        <div class="points-display">
            <div class="points-amount"><?php echo number_format($points_available); ?></div>
            <div class="points-value">$<?php echo number_format($points_value, 2); ?> Value</div>
            <p class="mb-0">Available Fire Points</p>
        </div>
        
        <div class="row">
            <!-- Points History -->
            <div class="col-md-8">
                <div class="points-card">
                    <h4 class="mb-4">Fire Points History</h4>
                    
                    <?php if (empty($points_history)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-star fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Fire Points Yet</h5>
                            <p class="text-muted">Complete tasks to start earning Fire points</p>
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
                                        <th>Value</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($points_history as $point): ?>
                                        <tr>
                                            <td>
                                                <div>
                                                    <strong><?php echo ucfirst($point['task_type']); ?></strong>
                                                    <div class="small text-muted"><?php echo ucfirst($point['engagement_type']); ?></div>
                                                </div>
                                            </td>
                                            <td>
                                                <i class="fab fa-<?php echo $point['platform']; ?> text-<?php echo $point['platform']; ?>"></i>
                                                <?php echo ucfirst($point['platform']); ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($point['creator_name']); ?></td>
                                            <td>
                                                <span class="badge bg-warning text-dark">
                                                    +<?php echo $point['points_earned']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="text-success fw-bold">
                                                    $<?php echo number_format($point['points_earned'] * 0.1, 2); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php echo date('M j, Y', strtotime($point['completed_at'])); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Points Summary -->
            <div class="col-md-4">
                <div class="points-card">
                    <h5 class="mb-4">Fire Points Summary</h5>
                    
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span>Total Fire Points Earned:</span>
                            <strong><?php echo number_format($total_points); ?></strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span>Fire Points Available:</span>
                            <strong class="text-warning"><?php echo number_format($points_available); ?></strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span>Fire Points Used:</span>
                            <strong><?php echo number_format($points_used); ?></strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span>Current Value:</span>
                            <strong class="text-success">$<?php echo number_format($points_value, 2); ?></strong>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <h6 class="mb-3">Fire Points by Platform</h6>
                    <?php if (empty($platform_points)): ?>
                        <p class="text-muted small">No platform data available</p>
                    <?php else: ?>
                        <?php 
                        $max_points = max($platform_points);
                        foreach ($platform_points as $platform => $points): 
                            $percentage = $max_points > 0 ? ($points / $max_points * 100) : 0;
                        ?>
                            <div class="platform-points">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span>
                                        <i class="fab fa-<?php echo $platform; ?> me-2 text-<?php echo $platform; ?>"></i>
                                        <?php echo ucfirst($platform); ?>
                                    </span>
                                    <strong><?php echo $points; ?> pts</strong>
                                </div>
                                <div class="points-progress">
                                    <div class="points-progress-bar" style="width: <?php echo $percentage; ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <!-- Rewards Info -->
                <div class="points-card">
                    <h6 class="mb-3">Fire Points Benefits</h6>
                    <ul class="list-unstyled small">
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Convert Fire points to cash
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Unlock premium features
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Priority task access
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Exclusive rewards
                        </li>
                    </ul>
                    
                    <div class="d-grid gap-2 mt-3">
                        <a href="tasks.php" class="btn btn-outline-warning">
                            <i class="fas fa-tasks me-2"></i>Earn More Fire Points
                        </a>
                        <a href="earnings.php" class="btn btn-outline-success">
                            <i class="fas fa-money-bill-wave me-2"></i>View Earnings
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