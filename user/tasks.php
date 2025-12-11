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

// Get available tasks
$stmt = $pdo->prepare("
    SELECT t.*, c.platform, c.link, c.engagement_type, c.creator_id, u.full_name as creator_name
    FROM tasks t 
    JOIN content c ON t.content_id = c.id 
    JOIN users u ON c.creator_id = u.id
    WHERE t.user_id = ? AND t.status = 'pending' 
    ORDER BY t.created_at DESC
");
$stmt->execute([$user_id]);
$available_tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get task categories count
$categories = [
    'all' => count($available_tasks),
    'youtube' => 0,
    'facebook' => 0,
    'tiktok' => 0
];

foreach ($available_tasks as $task) {
    if (isset($categories[$task['platform']])) {
        $categories[$task['platform']]++;
    }
}

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Available Tasks - <?php echo SITE_NAME; ?></title>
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

        .task-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border-left: 4px solid #4361ee;
            transition: transform 0.3s;
        }
        
        .task-card:hover {
            transform: translateY(-5px);
        }
        
        .platform-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .youtube-badge { background: #ff0000; color: white; }
        .facebook-badge { background: #1877f2; color: white; }
        .tiktok-badge { background: #000000; color: white; }
        
        .engagement-badge {
            background: #f8f9fa;
            color: #6c757d;
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 0.7rem;
        }
        
        .points-reward {
            background: linear-gradient(135deg, #ff9a00, #ff6a00);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: bold;
        }
        
        .category-filter {
            background: white;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .filter-btn {
            border: 2px solid #e9ecef;
            background: white;
            padding: 8px 15px;
            border-radius: 20px;
            margin-right: 10px;
            margin-bottom: 10px;
            transition: all 0.3s;
        }
        
        .filter-btn.active {
            border-color: #4361ee;
            background: #4361ee;
            color: white;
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
                <h2>Available Tasks</h2>
                <p class="text-muted mb-0">Complete tasks to earn money and Fire points</p>
            </div>
            <div class="text-end">
                <div class="badge bg-success fs-6"><?php echo count($available_tasks); ?> Tasks Available</div>
            </div>
        </div>
        
        <!-- Category Filters -->
        <div class="category-filter">
            <h5 class="mb-3">Filter Tasks</h5>
            <div>
                <button class="filter-btn active" data-filter="all">
                    All Tasks <span class="badge bg-secondary"><?php echo $categories['all']; ?></span>
                </button>
                <button class="filter-btn" data-filter="youtube">
                    <i class="fab fa-youtube me-1"></i> YouTube <span class="badge bg-secondary"><?php echo $categories['youtube']; ?></span>
                </button>
                <button class="filter-btn" data-filter="facebook">
                    <i class="fab fa-facebook me-1"></i> Facebook <span class="badge bg-secondary"><?php echo $categories['facebook']; ?></span>
                </button>
                <button class="filter-btn" data-filter="tiktok">
                    <i class="fab fa-tiktok me-1"></i> TikTok <span class="badge bg-secondary"><?php echo $categories['tiktok']; ?></span>
                </button>
            </div>
        </div>
        
        <!-- Tasks Grid -->
        <div class="row" id="tasksContainer">
            <?php if (empty($available_tasks)): ?>
                <div class="col-12">
                    <div class="text-center py-5">
                        <i class="fas fa-tasks fa-3x text-muted mb-3"></i>
                        <h4 class="text-muted">No Tasks Available</h4>
                        <p class="text-muted">Check back later for new tasks or complete your pending tasks first.</p>
                        <a href="my-tasks.php" class="btn btn-primary">
                            <i class="fas fa-list-check me-2"></i>View My Tasks
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($available_tasks as $task): ?>
                    <div class="col-md-6 col-lg-4 mb-4 task-item" data-platform="<?php echo $task['platform']; ?>">
                        <div class="task-card">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <span class="platform-badge <?php echo $task['platform']; ?>-badge">
                                    <i class="fab fa-<?php echo $task['platform']; ?> me-1"></i>
                                    <?php echo ucfirst($task['platform']); ?>
                                </span>
                                <span class="points-reward">
                                    +<?php echo $task['points_earned']; ?> pts
                                </span>
                            </div>
                            
                            <h6 class="mb-2"><?php echo ucfirst($task['task_type']); ?> Task</h6>
                            <p class="text-muted small mb-3">
                                From: <strong><?php echo htmlspecialchars($task['creator_name']); ?></strong>
                            </p>
                            
                            <div class="mb-3">
                                <span class="engagement-badge">
                                    <i class="fas fa-bullseye me-1"></i>
                                    <?php echo ucfirst($task['engagement_type']); ?>
                                </span>
                            </div>
                            
                            <div class="task-actions">
                                <a href="<?php echo $task['link']; ?>" target="_blank" class="btn btn-outline-primary btn-sm w-100 mb-2">
                                    <i class="fas fa-external-link-alt me-1"></i>View Content
                                </a>
                                <button class="btn btn-primary btn-sm w-100" data-bs-toggle="modal" data-bs-target="#taskModal<?php echo $task['id']; ?>">
                                    <i class="fas fa-play me-1"></i>Start Task
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Task Modal -->
                    <div class="modal fade" id="taskModal<?php echo $task['id']; ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Start Task</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="text-center mb-4">
                                        <span class="platform-badge <?php echo $task['platform']; ?>-badge fs-6">
                                            <i class="fab fa-<?php echo $task['platform']; ?> me-1"></i>
                                            <?php echo ucfirst($task['platform']); ?>
                                        </span>
                                        <div class="points-reward mt-2">+<?php echo $task['points_earned']; ?>Fire Points</div>
                                    </div>
                                    
                                    <h6>Task Instructions:</h6>
                                    <ul class="small">
                                        <li>Visit the content link provided</li>
                                        <li>Perform the required engagement: <strong><?php echo ucfirst($task['engagement_type']); ?></strong></li>
                                        <li>Take a screenshot as proof</li>
                                        <li>Submit your completion proof</li>
                                    </ul>
                                    
                                    <div class="alert alert-info small">
                                        <i class="fas fa-info-circle me-1"></i>
                                        Make sure your engagement is genuine and follows platform guidelines.
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <a href="<?php echo $task['link']; ?>" target="_blank" class="btn btn-outline-primary">
                                        <i class="fas fa-external-link-alt me-1"></i>Open Content
                                    </a>
                                    <a href="complete-task.php?id=<?php echo $task['id']; ?>" class="btn btn-primary">
                                        <i class="fas fa-check me-1"></i>I Completed This
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <!-- Quick Stats -->
        <div class="row mt-5">
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-clock fa-2x text-warning mb-3"></i>
                        <h4><?php echo $categories['all']; ?></h4>
                        <p class="text-muted mb-0">Total Available</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-youtube fa-2x text-danger mb-3"></i>
                        <h4><?php echo $categories['youtube']; ?></h4>
                        <p class="text-muted mb-0">YouTube Tasks</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-star fa-2x text-primary mb-3"></i>
                        <h4><?php echo array_sum(array_column($available_tasks, 'points_earned')); ?></h4>
                        <p class="text-muted mb-0">Total Fire Points Available</p>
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

        // Filter tasks by platform
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                // Update active state
                document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                const filter = this.getAttribute('data-filter');
                const tasks = document.querySelectorAll('.task-item');
                
                tasks.forEach(task => {
                    if (filter === 'all' || task.getAttribute('data-platform') === filter) {
                        task.style.display = 'block';
                    } else {
                        task.style.display = 'none';
                    }
                });
            });
        });
    </script>
</body>
</html>