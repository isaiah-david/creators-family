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

// Get user stats
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_tasks,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_tasks,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_tasks
    FROM tasks 
    WHERE user_id = ?
");
$stmt->execute([$user_id]);
$task_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get available tasks
$stmt = $pdo->prepare("
    SELECT t.*, c.platform, c.link, c.engagement_type 
    FROM tasks t 
    JOIN content c ON t.content_id = c.id 
    WHERE t.user_id = ? AND t.status = 'pending' 
    ORDER BY t.created_at DESC 
    LIMIT 5
");
$stmt->execute([$user_id]);
$available_tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - <?php echo SITE_NAME; ?></title>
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

        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            border-left: 4px solid var(--primary);
        }
        
        .stat-card i {
            font-size: 2rem;
            color: var(--primary);
        }
        
        .task-card {
            border: 1px solid #e9ecef;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            transition: all 0.3s;
        }
        
        .task-card:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .platform-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
        }
        
        .youtube-badge { background: #ff0000; color: white; }
        .facebook-badge { background: #1877f2; color: white; }
        .tiktok-badge { background: #000000; color: white; }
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
            <h2>User Dashboard</h2>
            <div class="d-flex align-items-center">
                <span class="me-3">Welcome, <?php echo htmlspecialchars($user_data['full_name']); ?></span>
                <div class="badge bg-<?php echo $user_data['account_type'] === 'vip' ? 'warning' : ($user_data['account_type'] === 'member' ? 'success' : 'info'); ?>">
                    <?php echo strtoupper($user_data['account_type']); ?>
                </div>
            </div>
        </div>
        
        <!-- Stats Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h3><?php echo $points_data['points']; ?></h3>
                            <p class="text-muted mb-0">Fire Points</p>
                        </div>
                        <i class="fas fa-star"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h3>$<?php echo number_format($points_data['earnings'], 2); ?></h3>
                            <p class="text-muted mb-0">Earnings</p>
                        </div>
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h3><?php echo $task_stats['completed_tasks'] ?? 0; ?></h3>
                            <p class="text-muted mb-0">Completed Tasks</p>
                        </div>
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h3><?php echo $task_stats['pending_tasks'] ?? 0; ?></h3>
                            <p class="text-muted mb-0">Pending Tasks</p>
                        </div>
                        <i class="fas fa-clock"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Available Tasks -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Available Tasks</h5>
                        <a href="tasks.php" class="btn btn-primary btn-sm">View All Tasks</a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($available_tasks)): ?>
                            <p class="text-muted text-center py-4">No available tasks at the moment. Check back later!</p>
                        <?php else: ?>
                            <?php foreach ($available_tasks as $task): ?>
                                <div class="task-card">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <div class="d-flex align-items-center mb-2">
                                                <span class="platform-badge <?php echo $task['platform']; ?>-badge me-2">
                                                    <i class="fab fa-<?php echo $task['platform']; ?> me-1"></i>
                                                    <?php echo ucfirst($task['platform']); ?>
                                                </span>
                                                <span class="badge bg-secondary"><?php echo ucfirst($task['engagement_type']); ?></span>
                                            </div>
                                            <h6 class="mb-1"><?php echo ucfirst($task['task_type']); ?> Task</h6>
                                            <p class="text-muted mb-2">Earn <?php echo $task['points_earned']; ?>Fire points</p>
                                            <a href="<?php echo $task['link']; ?>" target="_blank" class="btn btn-outline-primary btn-sm">
                                                <i class="fas fa-external-link-alt me-1"></i>View Content
                                            </a>
                                        </div>
                                        <a href="tasks.php" class="btn btn-primary">
                                            <i class="fas fa-play me-1"></i>Start Task
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Account Status -->
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Account Status</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between">
                                <span>Account Type:</span>
                                <strong class="text-<?php echo $user_data['account_type'] === 'vip' ? 'warning' : ($user_data['account_type'] === 'member' ? 'success' : 'info'); ?>">
                                    <?php echo strtoupper($user_data['account_type']); ?>
                                </strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span>Trial Expires:</span>
                                <strong>
                                    <?php 
                                    if ($user_data['account_type'] === 'trial' && $user_data['trial_expires']) {
                                        echo date('M j, Y', strtotime($user_data['trial_expires']));
                                    } else {
                                        echo 'N/A';
                                    }
                                    ?>
                                </strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span>Fire Points Balance:</span>
                                <strong><?php echo $points_data['points']; ?></strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span>Earnings:</span>
                                <strong>$<?php echo number_format($points_data['earnings'], 2); ?></strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span>Account Status:</span>
                                <strong class="text-<?php echo $user_data['is_active'] ? 'success' : 'danger'; ?>">
                                    <?php echo $user_data['is_active'] ? 'Active' : 'Inactive'; ?>
                                </strong>
                            </li>
                        </ul>
                        
                        <?php if ($user_data['account_type'] !== 'vip'): ?>
                            <div class="mt-3">
                                <a href="../payment.php?type=vip" class="btn btn-warning w-100">
                                    <i class="fas fa-crown me-2"></i>Upgrade to VIP
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="tasks.php" class="btn btn-primary">
                                <i class="fas fa-tasks me-2"></i>Browse Available Tasks
                            </a>
                            <a href="my-tasks.php" class="btn btn-outline-primary">
                                <i class="fas fa-list-check me-2"></i>View My Tasks
                            </a>
                            <a href="earnings.php" class="btn btn-outline-primary">
                                <i class="fas fa-money-bill-wave me-2"></i>View Earnings
                            </a>
                            <a href="withdraw.php" class="btn btn-outline-primary">
                                <i class="fas fa-wallet me-2"></i>Withdraw Earnings
                            </a>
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
</html><?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Redirect if not logged in or not a user
if (!isLoggedIn() || $_SESSION['user_type'] !== 'user') {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$user_data = getUserData($user_id);
$points_data = getUserPoints($user_id);

// Get user stats
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_tasks,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_tasks,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_tasks
    FROM tasks 
    WHERE user_id = ?
");
$stmt->execute([$user_id]);
$task_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get available tasks
$stmt = $pdo->prepare("
    SELECT t.*, c.platform, c.link, c.engagement_type 
    FROM tasks t 
    JOIN content c ON t.content_id = c.id 
    WHERE t.user_id = ? AND t.status = 'pending' 
    ORDER BY t.created_at DESC 
    LIMIT 5
");
$stmt->execute([$user_id]);
$available_tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - <?php echo SITE_NAME; ?></title>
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

        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            border-left: 4px solid var(--primary);
        }
        
        .stat-card i {
            font-size: 2rem;
            color: var(--primary);
        }
        
        .task-card {
            border: 1px solid #e9ecef;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            transition: all 0.3s;
        }
        
        .task-card:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .platform-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
        }
        
        .youtube-badge { background: #ff0000; color: white; }
        .facebook-badge { background: #1877f2; color: white; }
        .tiktok-badge { background: #000000; color: white; }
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
                <i class="fas fa-star"></i> Fire Points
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
            <h2>User Dashboard</h2>
            <div class="d-flex align-items-center">
                <span class="me-3">Welcome, <?php echo htmlspecialchars($user_data['full_name']); ?></span>
                <div class="badge bg-<?php echo $user_data['account_type'] === 'vip' ? 'warning' : ($user_data['account_type'] === 'member' ? 'success' : 'info'); ?>">
                    <?php echo strtoupper($user_data['account_type']); ?>
                </div>
            </div>
        </div>
        
        <!-- Stats Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h3><?php echo $points_data['points']; ?></h3>
                            <p class="text-muted mb-0">Fire Points</p>
                        </div>
                        <i class="fas fa-star"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h3>$<?php echo number_format($points_data['earnings'], 2); ?></h3>
                            <p class="text-muted mb-0">Earnings</p>
                        </div>
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h3><?php echo $task_stats['completed_tasks'] ?? 0; ?></h3>
                            <p class="text-muted mb-0">Completed Tasks</p>
                        </div>
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h3><?php echo $task_stats['pending_tasks'] ?? 0; ?></h3>
                            <p class="text-muted mb-0">Pending Tasks</p>
                        </div>
                        <i class="fas fa-clock"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Available Tasks -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Available Tasks</h5>
                        <a href="tasks.php" class="btn btn-primary btn-sm">View All Tasks</a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($available_tasks)): ?>
                            <p class="text-muted text-center py-4">No available tasks at the moment. Check back later!</p>
                        <?php else: ?>
                            <?php foreach ($available_tasks as $task): ?>
                                <div class="task-card">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <div class="d-flex align-items-center mb-2">
                                                <span class="platform-badge <?php echo $task['platform']; ?>-badge me-2">
                                                    <i class="fab fa-<?php echo $task['platform']; ?> me-1"></i>
                                                    <?php echo ucfirst($task['platform']); ?>
                                                </span>
                                                <span class="badge bg-secondary"><?php echo ucfirst($task['engagement_type']); ?></span>
                                            </div>
                                            <h6 class="mb-1"><?php echo ucfirst($task['task_type']); ?> Task</h6>
                                            <p class="text-muted mb-2">Earn <?php echo $task['points_earned']; ?> Fire points</p>
                                            <a href="<?php echo $task['link']; ?>" target="_blank" class="btn btn-outline-primary btn-sm">
                                                <i class="fas fa-external-link-alt me-1"></i>View Content
                                            </a>
                                        </div>
                                        <a href="tasks.php" class="btn btn-primary">
                                            <i class="fas fa-play me-1"></i>Start Task
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Account Status -->
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Account Status</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between">
                                <span>Account Type:</span>
                                <strong class="text-<?php echo $user_data['account_type'] === 'vip' ? 'warning' : ($user_data['account_type'] === 'member' ? 'success' : 'info'); ?>">
                                    <?php echo strtoupper($user_data['account_type']); ?>
                                </strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span>Trial Expires:</span>
                                <strong>
                                    <?php 
                                    if ($user_data['account_type'] === 'trial' && $user_data['trial_expires']) {
                                        echo date('M j, Y', strtotime($user_data['trial_expires']));
                                    } else {
                                        echo 'N/A';
                                    }
                                    ?>
                                </strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span>Fire Points Balance:</span>
                                <strong><?php echo $points_data['points']; ?></strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span>Earnings:</span>
                                <strong>$<?php echo number_format($points_data['earnings'], 2); ?></strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span>Account Status:</span>
                                <strong class="text-<?php echo $user_data['is_active'] ? 'success' : 'danger'; ?>">
                                    <?php echo $user_data['is_active'] ? 'Active' : 'Inactive'; ?>
                                </strong>
                            </li>
                        </ul>
                        
                        <?php if ($user_data['account_type'] !== 'vip'): ?>
                            <div class="mt-3">
                                <a href="../payment.php?type=vip" class="btn btn-warning w-100">
                                    <i class="fas fa-crown me-2"></i>Upgrade to VIP
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="tasks.php" class="btn btn-primary">
                                <i class="fas fa-tasks me-2"></i>Browse Available Tasks
                            </a>
                            <a href="my-tasks.php" class="btn btn-outline-primary">
                                <i class="fas fa-list-check me-2"></i>View My Tasks
                            </a>
                            <a href="earnings.php" class="btn btn-outline-primary">
                                <i class="fas fa-money-bill-wave me-2"></i>View Earnings
                            </a>
                            <a href="withdraw.php" class="btn btn-outline-primary">
                                <i class="fas fa-wallet me-2"></i>Withdraw Earnings
                            </a>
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