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

// Get engagement tasks for the creator's campaigns
$stmt = $pdo->prepare("
    SELECT 
        t.*,
        c.campaign_title,
        c.platform,
        c.engagement_type,
        c.link,
        u.full_name as creator_name
    FROM tasks t
    JOIN content c ON t.content_id = c.id
    JOIN users u ON c.creator_id = u.id
    WHERE c.creator_id = ?
    ORDER BY t.created_at DESC
");
$stmt->execute([$user_id]);
$tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate task statistics
$task_stats = [
    'total' => count($tasks),
    'pending' => 0,
    'completed' => 0,
    'approved' => 0,
    'declined' => 0
];

foreach ($tasks as $task) {
    $task_stats[$task['status']]++;
}

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Engagement Tasks - <?php echo SITE_NAME; ?></title>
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

        .tasks-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 25px;
        }
        
        .task-item {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            border-left: 4px solid #4361ee;
            transition: all 0.3s ease;
        }
        
        .task-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        .task-status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-completed { background: #d1edff; color: #0c5460; }
        .status-approved { background: #d1f7d1; color: #155724; }
        .status-declined { background: #f8d7da; color: #721c24; }
        
        .stats-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .platform-badge {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 20px;
            padding: 4px 12px;
            font-size: 0.8rem;
            display: inline-flex;
            align-items: center;
            gap: 5px;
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
                <h2>Engagement Tasks</h2>
                <p class="text-muted mb-0">Monitor engagement activities on your campaigns</p>
            </div>
            <div class="badge bg-primary fs-6">
                <i class="fas fa-tasks me-1"></i>Task Dashboard
            </div>
        </div>
        
        <!-- Task Stats -->
        <div class="row mb-4">
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="h4 text-primary"><?php echo $task_stats['total']; ?></div>
                    <div class="text-muted">Total Tasks</div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="h4 text-warning"><?php echo $task_stats['pending']; ?></div>
                    <div class="text-muted">Pending</div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="h4 text-info"><?php echo $task_stats['completed']; ?></div>
                    <div class="text-muted">Completed</div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="h4 text-success"><?php echo $task_stats['approved']; ?></div>
                    <div class="text-muted">Approved</div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="h4 text-danger"><?php echo $task_stats['declined']; ?></div>
                    <div class="text-muted">Declined</div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <!-- Tasks List -->
            <div class="col-md-8">
                <div class="tasks-card">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h4 class="mb-0">Recent Engagement Tasks</h4>
                        <div class="dropdown">
                            <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                <i class="fas fa-filter me-1"></i>Filter
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="#">All Tasks</a></li>
                                <li><a class="dropdown-item" href="#">Pending</a></li>
                                <li><a class="dropdown-item" href="#">Completed</a></li>
                                <li><a class="dropdown-item" href="#">Approved</a></li>
                            </ul>
                        </div>
                    </div>
                    
                    <?php if (empty($tasks)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-tasks fa-3x text-muted mb-3"></i>
                            <h4 class="text-muted">No Engagement Tasks</h4>
                            <p class="text-muted">Tasks will appear here when users engage with your campaigns</p>
                            <a href="publish.php" class="btn btn-primary">
                                <i class="fas fa-rocket me-2"></i>Create Campaign
                            </a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($tasks as $task): ?>
                            <div class="task-item">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <span class="task-status status-<?php echo $task['status']; ?>">
                                            <?php echo ucfirst($task['status']); ?>
                                        </span>
                                        <?php if ($task['points_earned'] > 0): ?>
                                            <span class="badge bg-success ms-2">
                                                +<?php echo $task['points_earned']; ?> pts
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="platform-badge">
                                        <i class="fab fa-<?php echo $task['platform']; ?> text-<?php echo $task['platform']; ?>"></i>
                                        <?php echo ucfirst($task['platform']); ?>
                                    </span>
                                </div>
                                
                                <h6 class="mb-2"><?php echo htmlspecialchars($task['campaign_title']); ?></h6>
                                <p class="text-muted small mb-3">
                                    Engagement Type: <strong><?php echo ucfirst($task['engagement_type']); ?></strong>
                                </p>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-2">
                                            <small class="text-muted">Task ID</small>
                                            <div class="fw-bold">#<?php echo $task['id']; ?></div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-2">
                                            <small class="text-muted">Completed Date</small>
                                            <div class="fw-bold">
                                                <?php echo $task['completed_at'] ? date('M j, Y', strtotime($task['completed_at'])) : 'Not completed'; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                
                                
                                <?php if ($task['admin_feedback']): ?>
                                    <div class="mt-3 p-3 bg-light rounded">
                                        <small class="text-muted">Admin Feedback:</small>
                                        <p class="mb-0 small"><?php echo htmlspecialchars($task['admin_feedback']); ?></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Task Insights -->
            <div class="col-md-4">
                <div class="tasks-card">
                    <h5 class="mb-4">Task Insights</h5>
                    
                    <div class="mb-4">
                        <h6>Performance Overview</h6>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span>Approval Rate:</span>
                            <strong class="text-success">
                                <?php echo $task_stats['total'] > 0 ? number_format(($task_stats['approved'] / $task_stats['total'] * 100), 1) : 0; ?>%
                            </strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span>Completion Rate:</span>
                            <strong class="text-info">
                                <?php echo $task_stats['total'] > 0 ? number_format((($task_stats['completed'] + $task_stats['approved'] + $task_stats['declined']) / $task_stats['total'] * 100), 1) : 0; ?>%
                            </strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span>Avg Fire Points/Task:</span>
                            <strong class="text-warning">
                                <?php
                                $total_points = array_sum(array_column($tasks, 'points_earned'));
                                echo $task_stats['approved'] > 0 ? number_format($total_points / $task_stats['approved'], 1) : 0;
                                ?>
                            </strong>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <h6 class="mb-3">Platform Distribution</h6>
                    <?php
                    $platform_stats = [];
                    foreach ($tasks as $task) {
                        $platform = $task['platform'];
                        if (!isset($platform_stats[$platform])) {
                            $platform_stats[$platform] = 0;
                        }
                        $platform_stats[$platform]++;
                    }
                    ?>
                    
                    <?php foreach ($platform_stats as $platform => $count): ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span>
                                    <i class="fab fa-<?php echo $platform; ?> text-<?php echo $platform; ?> me-2"></i>
                                    <?php echo ucfirst($platform); ?>
                                </span>
                                <span class="fw-bold"><?php echo $count; ?></span>
                            </div>
                            <div class="progress" style="height: 6px;">
                                <div class="progress-bar bg-<?php echo $platform; ?>" 
                                     style="width: <?php echo ($task_stats['total'] > 0 ? ($count / $task_stats['total'] * 100) : 0); ?>%">
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Quick Actions -->
                <div class="tasks-card">
                    <h6 class="mb-3">Quick Actions</h6>
                    <div class="d-grid gap-2">
                        <a href="publish.php" class="btn btn-outline-primary">
                            <i class="fas fa-plus-circle me-2"></i>New Campaign
                        </a>
                        <a href="content.php" class="btn btn-outline-success">
                            <i class="fas fa-bullhorn me-2"></i>My Campaigns
                        </a>
                        <a href="analytics.php" class="btn btn-outline-info">
                            <i class="fas fa-chart-bar me-2"></i>View Analytics
                        </a>
                    </div>
                </div>
                
                <!-- Task Tips -->
                <div class="tasks-card">
                    <h6 class="mb-3">Task Tips</h6>
                    <ul class="list-unstyled small">
                        <li class="mb-2">
                            <i class="fas fa-lightbulb text-warning me-2"></i>
                            Clear instructions improve completion rates
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-lightbulb text-warning me-2"></i>
                            Monitor task status regularly
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-lightbulb text-warning me-2"></i>
                            Provide feedback for better engagement
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-lightbulb text-warning me-2"></i>
                            Review proofs promptly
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