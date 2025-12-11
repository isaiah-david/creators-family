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

// Get all user tasks
$stmt = $pdo->prepare("
    SELECT t.*, c.platform, c.link, c.engagement_type, u.full_name as creator_name
    FROM tasks t 
    JOIN content c ON t.content_id = c.id 
    JOIN users u ON c.creator_id = u.id
    WHERE t.user_id = ?
    ORDER BY 
        CASE 
            WHEN t.status = 'pending' THEN 1
            WHEN t.status = 'completed' THEN 2
            WHEN t.status = 'approved' THEN 3
            ELSE 4
        END,
        t.created_at DESC
");
$stmt->execute([$user_id]);
$user_tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate stats
$task_stats = [
    'total' => count($user_tasks),
    'pending' => 0,
    'completed' => 0,
    'approved' => 0,
    'declined' => 0
];

foreach ($user_tasks as $task) {
    if (isset($task_stats[$task['status']])) {
        $task_stats[$task['status']]++;
    }
}

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Tasks - <?php echo SITE_NAME; ?></title>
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

        .task-status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-completed { background: #d1edff; color: #0c5460; }
        .status-approved { background: #d1f0e1; color: #155724; }
        .status-declined { background: #f8d7da; color: #721c24; }
        
        .stats-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .task-details-modal .proof-image {
            max-width: 100%;
            max-height: 300px;
            border-radius: 8px;
            border: 1px solid #dee2e6;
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
                <h2>My Tasks</h2>
                <p class="text-muted mb-0">Track your task progress and earnings</p>
            </div>
            <a href="tasks.php" class="btn btn-primary">
                <i class="fas fa-tasks me-2"></i>Find More Tasks
            </a>
        </div>
        
        <!-- Task Stats -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="h3 text-primary"><?php echo $task_stats['total']; ?></div>
                    <div class="text-muted">Total Tasks</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="h3 text-warning"><?php echo $task_stats['pending']; ?></div>
                    <div class="text-muted">In Review</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="h3 text-info"><?php echo $task_stats['completed']; ?></div>
                    <div class="text-muted">Completed</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="h3 text-success"><?php echo $task_stats['approved']; ?></div>
                    <div class="text-muted">Approved</div>
                </div>
            </div>
        </div>
        
        <!-- Tasks List -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Task History</h5>
            </div>
            <div class="card-body">
                <?php if (empty($user_tasks)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-list-check fa-3x text-muted mb-3"></i>
                        <h4 class="text-muted">No Tasks Yet</h4>
                        <p class="text-muted">Start by completing available tasks to earn money and Fire points.</p>
                        <a href="tasks.php" class="btn btn-primary">
                            <i class="fas fa-tasks me-2"></i>Browse Available Tasks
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
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($user_tasks as $task): ?>
                                    <tr>
                                        <td>
                                            <div>
                                                <strong><?php echo ucfirst($task['task_type']); ?></strong>
                                                <div class="small text-muted"><?php echo ucfirst($task['engagement_type']); ?></div>
                                            </div>
                                        </td>
                                        <td>
                                            <i class="fab fa-<?php echo $task['platform']; ?> text-<?php echo $task['platform']; ?>"></i>
                                            <?php echo ucfirst($task['platform']); ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($task['creator_name']); ?></td>
                                        <td>
                                            <span class="badge bg-warning text-dark">
                                                +<?php echo $task['points_earned']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="task-status status-<?php echo $task['status']; ?>">
                                                <?php 
                                                if ($task['status'] === 'pending') {
                                                    echo 'Not Started';
                                                } elseif ($task['status'] === 'completed') {
                                                    echo 'Submitted';
                                                } elseif ($task['status'] === 'approved') {
                                                    echo 'Approved';
                                                } elseif ($task['status'] === 'declined') {
                                                    echo 'Declined';
                                                } else {
                                                    echo ucfirst($task['status']);
                                                }
                                                ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php 
                                            // Show different dates based on status
                                            if ($task['status'] === 'pending') {
                                                echo date('M j, Y', strtotime($task['created_at']));
                                            } elseif ($task['status'] === 'completed') {
                                                echo !empty($task['completed_at']) ? date('M j, Y', strtotime($task['completed_at'])) : date('M j, Y', strtotime($task['created_at']));
                                            } elseif ($task['status'] === 'approved') {
                                                echo !empty($task['approved_at']) ? date('M j, Y', strtotime($task['approved_at'])) : date('M j, Y', strtotime($task['created_at']));
                                            } elseif ($task['status'] === 'declined') {
                                                echo !empty($task['declined_at']) ? date('M j, Y', strtotime($task['declined_at'])) : date('M j, Y', strtotime($task['created_at']));
                                            } else {
                                                echo date('M j, Y', strtotime($task['created_at']));
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <?php 
                                            $status = $task['status'] ?? 'pending';
                                            if ($status === 'pending'): ?>
                                                <a href="complete-task.php?id=<?php echo $task['id']; ?>" class="btn btn-sm btn-primary">
                                                    <i class="fas fa-play me-1"></i>Start
                                                </a>
                                            <?php elseif ($status === 'completed'): ?>
                                                <span class="text-info small">
                                                    <i class="fas fa-clock me-1"></i>Under Review
                                                </span>
                                            <?php elseif ($status === 'approved'): ?>
                                                <span class="text-success small">
                                                    <i class="fas fa-check me-1"></i>Approved
                                                </span>
                                                <br>
                                                <small class="text-success">
                                                    +<?php echo $task['points_earned']; ?> pts
                                                </small>
                                            <?php else: ?>
                                                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#declineDetails<?php echo $task['id']; ?>">
                                                    <i class="fas fa-info-circle me-1"></i> Details
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    
                                    <!-- Decline Details Modal -->
                                    <?php if ($task['status'] === 'declined'): ?>
                                    <div class="modal fade task-details-modal" id="declineDetails<?php echo $task['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Task Declined - ID: <?php echo $task['id']; ?></h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="alert alert-danger">
                                                        <h6><i class="fas fa-exclamation-triangle me-2"></i>Task Declined</h6>
                                                        <p class="mb-0">This task was declined by the admin. Please review the feedback below.</p>
                                                    </div>
                                                    
                                                    <h6>Task Information</h6>
                                                    <p><strong>Task Type:</strong> <?php echo ucfirst($task['task_type']); ?></p>
                                                    <p><strong>Platform:</strong> <?php echo ucfirst($task['platform']); ?></p>
                                                    <p><strong>Engagement Type:</strong> <?php echo ucfirst($task['engagement_type']); ?></p>
                                                    <p><strong>Fire Points:</strong> <?php echo $task['points_earned']; ?></p>
                                                    
                                                    <h6 class="mt-3">Admin Feedback</h6>
                                                    <?php if (!empty($task['admin_feedback'])): ?>
                                                        <div class="p-3 bg-light rounded">
                                                            <p class="mb-0"><?php echo nl2br(htmlspecialchars($task['admin_feedback'])); ?></p>
                                                        </div>
                                                    <?php else: ?>
                                                        <p class="text-muted">No specific feedback provided.</p>
                                                    <?php endif; ?>
                                                    
                                                    <div class="mt-3">
                                                        <h6>What to do next?</h6>
                                                        <ul class="small">
                                                            <li>Review the admin feedback above</li>
                                                            <li>Make sure you follow task requirements carefully</li>
                                                            <li>You can find new tasks to complete</li>
                                                            <li>Contact support if you have questions</li>
                                                        </ul>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                    <a href="tasks.php" class="btn btn-primary">Find New Tasks</a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>                
        
        <!-- Progress Summary -->
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">Task Completion Rate</h6>
                    </div>
                    <div class="card-body">
                        <?php
                        $completion_rate = $task_stats['total'] > 0 ? (($task_stats['approved'] + $task_stats['completed']) / $task_stats['total'] * 100) : 0;
                        ?>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span>Overall Progress</span>
                            <span class="fw-bold"><?php echo number_format($completion_rate, 1); ?>%</span>
                        </div>
                        <div class="progress" style="height: 10px;">
                            <div class="progress-bar bg-success" style="width: <?php echo $completion_rate; ?>%"></div>
                        </div>
                        <div class="small text-muted mt-2">
                            <?php echo $task_stats['approved']; ?> approved tasks of <?php echo $task_stats['total']; ?> total
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">Quick Actions</h6>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="tasks.php" class="btn btn-outline-primary">
                                <i class="fas fa-search me-2"></i>Find New Tasks
                            </a>
                            <a href="earnings.php" class="btn btn-outline-success">
                                <i class="fas fa-chart-line me-2"></i>View Earnings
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

        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        });
    </script>
</body>
</html>