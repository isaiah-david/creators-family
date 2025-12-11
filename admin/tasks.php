<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Redirect if not admin
if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// Handle task actions
if (isset($_POST['action']) && isset($_POST['task_id'])) {
    $task_id = $_POST['task_id'];
    $action = $_POST['action'];
    
    if ($action === 'approve') {
        // First get the task data BEFORE updating
        $task_stmt = $pdo->prepare("SELECT user_id, points_earned FROM tasks WHERE id = ?");
        $task_stmt->execute([$task_id]);
        $task_data = $task_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($task_data) {
            // Update task status
            $stmt = $pdo->prepare("UPDATE tasks SET status = 'approved', approved_at = NOW() WHERE id = ?");
            $stmt->execute([$task_id]);
            
            // Calculate earnings (10% of points)
            $earnings = $task_data['points_earned'] * 0.1;
            
            // Check if user_points record exists
            $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM user_points WHERE user_id = ?");
            $check_stmt->execute([$task_data['user_id']]);
            $exists = $check_stmt->fetchColumn();
            
            if ($exists) {
                // Update existing record
                $update_stmt = $pdo->prepare("UPDATE user_points 
                                           SET points = points + ?, earnings = earnings + ? 
                                           WHERE user_id = ?");
                $update_stmt->execute([$task_data['points_earned'], $earnings, $task_data['user_id']]);
            } else {
                // Create new record
                $insert_stmt = $pdo->prepare("INSERT INTO user_points (user_id, points, earnings) 
                                            VALUES (?, ?, ?)");
                $insert_stmt->execute([$task_data['user_id'], $task_data['points_earned'], $earnings]);
            }
            
            $_SESSION['success'] = 'Task approved and ' . $task_data['points_earned'] . ' points awarded!';
        } else {
            $_SESSION['error'] = 'Task not found!';
        }
        
    } elseif ($action === 'decline') {
        $feedback = $_POST['feedback'] ?? '';
        $stmt = $pdo->prepare("UPDATE tasks SET status = 'declined', admin_feedback = ?, declined_at = NOW() WHERE id = ?");
        $stmt->execute([$feedback, $task_id]);
        $_SESSION['success'] = 'Task declined!';
        
    } elseif ($action === 'reopen') {
        $stmt = $pdo->prepare("UPDATE tasks SET status = 'pending', admin_feedback = NULL WHERE id = ?");
        $stmt->execute([$task_id]);
        $_SESSION['success'] = 'Task reopened for review!';
    }
    
    redirect('tasks.php');
}

// Get filter parameters
$filter = $_GET['filter'] ?? 'all';
$platform = $_GET['platform'] ?? 'all';

// Build query
$query = "SELECT t.*, u.full_name as user_name, u.email as user_email,
                 c.platform, c.engagement_type, c.link, cr.full_name as creator_name
          FROM tasks t 
          JOIN users u ON t.user_id = u.id
          JOIN content c ON t.content_id = c.id
          JOIN users cr ON c.creator_id = cr.id
          WHERE 1=1";
$params = [];

if ($filter !== 'all') {
    $query .= " AND t.status = ?";
    $params[] = $filter;
}

if ($platform !== 'all') {
    $query .= " AND c.platform = ?";
    $params[] = $platform;
}

$query .= " ORDER BY 
    CASE 
        WHEN t.status = 'pending' THEN 1
        WHEN t.status = 'completed' THEN 2
        WHEN t.status = 'approved' THEN 3
        ELSE 4
    END,
    t.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get task stats
$total_tasks = $pdo->query("SELECT COUNT(*) FROM tasks")->fetchColumn();
$pending_tasks = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status = 'pending'")->fetchColumn();
$completed_tasks = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status = 'completed'")->fetchColumn();
$approved_tasks = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status = 'approved'")->fetchColumn();
$declined_tasks = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status = 'declined'")->fetchColumn();

// Fetch admin data for sidebar
$admin_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT full_name, email FROM users WHERE id = ?");
$stmt->execute([$admin_id]);
$admin_data = $stmt->fetch(PDO::FETCH_ASSOC);

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tasks Management - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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

        /* TASK MANAGEMENT STYLES */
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
            padding: 15px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            border-left: 4px solid #4361ee;
        }
        
        .platform-badge {
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 0.7rem;
            font-weight: 500;
            color: white;
        }
        
        .youtube-badge { background: #ff0000; }
        .facebook-badge { background: #1877f2; }
        .tiktok-badge { background: #000000; }
        
        .action-buttons {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }
        
        .proof-image {
            max-width: 100%;
            max-height: 300px;
            border-radius: 8px;
            border: 1px solid #dee2e6;
        }
        
        .modal-footer-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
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
            <h2>Tasks Management</h2>
            <div class="d-flex align-items-center">
                <span class="me-3">Admin Panel</span>
                <div class="badge bg-danger">ADMIN</div>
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
        
        <!-- Task Stats -->
        <div class="row mb-4">
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="h4 text-primary"><?php echo $total_tasks; ?></div>
                    <div class="text-muted">Total Tasks</div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="h4 text-warning"><?php echo $pending_tasks; ?></div>
                    <div class="text-muted">In Review</div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="h4 text-info"><?php echo $completed_tasks; ?></div>
                    <div class="text-muted">Completed</div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="h4 text-success"><?php echo $approved_tasks; ?></div>
                    <div class="text-muted">Approved</div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="h4 text-danger"><?php echo $declined_tasks; ?></div>
                    <div class="text-muted">Declined</div>
                </div>
            </div>
        </div>
        
        <!-- Filters -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Status Filter</label>
                        <select name="filter" class="form-select">
                            <option value="all" <?php echo $filter === 'all' ? 'selected' : ''; ?>>All Status</option>
                            <option value="pending" <?php echo $filter === 'pending' ? 'selected' : ''; ?>>In Review</option>
                            <option value="completed" <?php echo $filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="approved" <?php echo $filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                            <option value="declined" <?php echo $filter === 'declined' ? 'selected' : ''; ?>>Declined</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Platform</label>
                        <select name="platform" class="form-select">
                            <option value="all" <?php echo $platform === 'all' ? 'selected' : ''; ?>>All Platforms</option>
                            <option value="youtube" <?php echo $platform === 'youtube' ? 'selected' : ''; ?>>YouTube</option>
                            <option value="facebook" <?php echo $platform === 'facebook' ? 'selected' : ''; ?>>Facebook</option>
                            <option value="tiktok" <?php echo $platform === 'tiktok' ? 'selected' : ''; ?>>TikTok</option>
                        </select>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter me-2"></i>Apply Filters
                            </button>
                            <a href="tasks.php" class="btn btn-outline-secondary">
                                <i class="fas fa-redo me-2"></i>Reset
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Tasks List -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Tasks List</h5>
                <span class="badge bg-primary"><?php echo count($tasks); ?> tasks</span>
            </div>
            <div class="card-body">
                <?php if (empty($tasks)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-tasks fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No Tasks Found</h5>
                        <p class="text-muted">No tasks match your current filters</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Task</th>
                                    <th>User</th>
                                    <th>Creator</th>
                                    <th>Platform</th>
                                    <th>Fire Points</th>
                                    <th>Status</th>
                                    <th>Submitted</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($tasks as $task): ?>
                                    <tr>
                                        <td>
                                            <div>
                                                <strong><?php echo ucfirst($task['task_type']); ?></strong>
                                                <div class="small text-muted">
                                                    <?php echo ucfirst($task['engagement_type']); ?>
                                                </div>
                                                <div class="small text-muted">ID: <?php echo $task['id']; ?></div>
                                            </div>
                                        </td>
                                        <td>
                                            <div>
                                                <div><?php echo htmlspecialchars($task['user_name']); ?></div>
                                                <div class="small text-muted"><?php echo $task['user_email']; ?></div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($task['creator_name']); ?>
                                        </td>
                                        <td>
                                            <span class="platform-badge <?php echo $task['platform']; ?>-badge">
                                                <i class="fab fa-<?php echo $task['platform']; ?> me-1"></i>
                                                <?php echo ucfirst($task['platform']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-warning text-dark">
                                                <i class="fas fa-coins me-1"></i>
                                                +<?php echo $task['points_earned']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="task-status status-<?php echo $task['status']; ?>">
                                                <i class="fas 
                                                    <?php echo $task['status'] === 'approved' ? 'fa-check' : ''; ?>
                                                    <?php echo $task['status'] === 'declined' ? 'fa-times' : ''; ?>
                                                    <?php echo $task['status'] === 'pending' ? 'fa-clock' : ''; ?>
                                                    <?php echo $task['status'] === 'completed' ? 'fa-check-circle' : ''; ?>
                                                    me-1">
                                                </i>
                                                <?php 
                                                if ($task['status'] === 'pending') {
                                                    echo 'In Review';
                                                } else {
                                                    echo ucfirst($task['status']);
                                                }
                                                ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php echo date('M j, Y', strtotime($task['created_at'])); ?>
                                            <br>
                                            <small class="text-muted">
                                                <?php echo date('g:i A', strtotime($task['created_at'])); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <!-- View Details Button - Now links to view-task.php -->
                                                <a href="view-tasks.php?id=<?php echo $task['id']; ?>" class="btn btn-sm btn-outline-primary" 
                                                   title="Review Task">
                                                    <i class="fas fa-eye"></i> View
                                                </a>

                                                <?php if (in_array($task['status'], ['approved', 'declined'])): ?>
                                                    <!-- Reopen Button -->
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                                        <input type="hidden" name="action" value="reopen">
                                                        <button type="submit" class="btn btn-sm btn-warning" 
                                                                title="Reopen Task"
                                                                onclick="return confirm('Reopen this task for review?')">
                                                            <i class="fas fa-redo"></i>
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    
                                    <!-- Task Details Modal -->
                                    <div class="modal fade" id="taskModal<?php echo $task['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Review Task - ID: <?php echo $task['id']; ?></h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <h6>Task Information</h6>
                                                            <p><strong>Task Type:</strong> <?php echo ucfirst($task['task_type']); ?></p>
                                                            <p><strong>Platform:</strong> 
                                                                <span class="platform-badge <?php echo $task['platform']; ?>-badge">
                                                                    <?php echo ucfirst($task['platform']); ?>
                                                                </span>
                                                            </p>
                                                            <p><strong>Engagement Type:</strong> <?php echo ucfirst($task['engagement_type']); ?></p>
                                                            <p><strong>Fire Points:</strong> 
                                                                <span class="badge bg-warning text-dark">+<?php echo $task['points_earned']; ?></span>
                                                            </p>
                                                            <p><strong>Status:</strong> 
                                                                <span class="task-status status-<?php echo $task['status']; ?>">
                                                                    <?php 
                                                                    if ($task['status'] === 'pending') {
                                                                        echo 'In Review';
                                                                    } else {
                                                                        echo ucfirst($task['status']);
                                                                    }
                                                                    ?>
                                                                </span>
                                                            </p>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <h6>User Information</h6>
                                                            <p><strong>User:</strong> <?php echo htmlspecialchars($task['user_name']); ?></p>
                                                            <p><strong>Email:</strong> <?php echo $task['user_email']; ?></p>
                                                            <p><strong>Creator:</strong> <?php echo htmlspecialchars($task['creator_name']); ?></p>
                                                            <p><strong>Submitted:</strong> <?php echo date('F j, Y g:i A', strtotime($task['created_at'])); ?></p>
                                                            <?php if (!empty($task['completed_at'])): ?>
                                                                <p><strong>Completed:</strong> <?php echo date('F j, Y g:i A', strtotime($task['completed_at'])); ?></p>
                                                            <?php endif; ?>
                                                            <?php if (isset($task['approved_at']) && !empty($task['approved_at'])): ?>
                                                                <p><strong>Approved:</strong> <?php echo date('F j, Y g:i A', strtotime($task['approved_at'])); ?></p>
                                                            <?php endif; ?>
                                                            <?php if (isset($task['declined_at']) && !empty($task['declined_at'])): ?>
                                                                <p><strong>Declined:</strong> <?php echo date('F j, Y g:i A', strtotime($task['declined_at'])); ?></p>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                    
                                                    <hr>
                                                    
                                                    <h6>Content Link</h6>
                                                    <a href="<?php echo $task['link']; ?>" target="_blank" class="text-break">
                                                        <i class="fas fa-external-link-alt me-1"></i>
                                                        <?php echo $task['link']; ?>
                                                    </a>
                                                    
                                                    <?php if (!empty($task['proof_data'])): ?>
                                                        <div class="mt-3">
                                                            <h6>Proof Data</h6>
                                                            <div class="p-3 bg-light rounded">
                                                                <?php echo nl2br(htmlspecialchars($task['proof_data'])); ?>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>
                                                    
                                                    <?php if (!empty($task['proof_image'])): ?>
                                                        <div class="mt-3">
                                                            <h6>Proof Image</h6>
                                                            <img src="../uploads/proofs/<?php echo $task['proof_image']; ?>" 
                                                                 class="proof-image" 
                                                                 alt="Task Proof Image"
                                                                 onerror="this.style.display='none'">
                                                        </div>
                                                    <?php endif; ?>
                                                    
                                                    <?php if (isset($task['admin_feedback']) && !empty($task['admin_feedback'])): ?>
                                                        <div class="mt-3 p-3 bg-light rounded">
                                                            <h6>Admin Feedback</h6>
                                                            <p class="mb-0"><?php echo nl2br(htmlspecialchars($task['admin_feedback'])); ?></p>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                               <div class="modal-footer">
    <div class="modal-footer-actions">
        <div>
            <?php if (in_array($task['status'], ['approved', 'declined'])): ?>
                <form method="POST" class="d-inline">
                    <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                    <input type="hidden" name="action" value="reopen">
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-redo me-1"></i>Reopen for Review
                    </button>
                </form>
            <?php else: ?>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-1"></i>Close
                </button>
            <?php endif; ?>
        </div>
        <div>
            <?php if (in_array($task['status'], ['pending', 'completed'])): ?>
                <!-- Approve Button -->
                <form method="POST" class="d-inline">
                    <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                    <input type="hidden" name="action" value="approve">
                    <button type="submit" class="btn btn-success" 
                            onclick="return confirm('Approve this task and award <?php echo $task['points_earned']; ?> points?')">
                        <i class="fas fa-check me-1"></i>Approve
                    </button>
                </form>

                <!-- Decline Button -->
                <button type="button" class="btn btn-danger" 
                        data-bs-toggle="modal" 
                        data-bs-target="#declineModal<?php echo $task['id']; ?>">
                    <i class="fas fa-times me-1"></i>Decline
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Decline Modal -->
                                    <div class="modal fade" id="declineModal<?php echo $task['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Decline Task</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                                        <input type="hidden" name="action" value="decline">
                                                        <div class="mb-3">
                                                            <label class="form-label">Reason for Decline *</label>
                                                            <textarea name="feedback" class="form-control" rows="4" 
                                                                      placeholder="Provide feedback to the user about why this task was declined..."
                                                                      required></textarea>
                                                            <div class="form-text">This feedback will be visible to the user.</div>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" class="btn btn-danger">
                                                            <i class="fas fa-times me-1"></i>Decline Task
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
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