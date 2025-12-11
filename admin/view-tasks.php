<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Redirect if not admin
if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// Get task ID from URL
$task_id = $_GET['id'] ?? 0;

if (!$task_id) {
    $_SESSION['error'] = 'Task ID not provided!';
    redirect('tasks.php');
}

// Handle task actions
if (isset($_POST['action'])) {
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
    
    redirect('view-tasks.php?id=' . $task_id);
}

// Get task details
$query = "SELECT t.*, u.full_name as user_name, u.email as user_email, u.phone as user_phone,
                 c.platform, c.engagement_type, c.link, c.description as content_description,
                 cr.full_name as creator_name, cr.email as creator_email
          FROM tasks t 
          JOIN users u ON t.user_id = u.id
          JOIN content c ON t.content_id = c.id
          JOIN users cr ON c.creator_id = cr.id
          WHERE t.id = ?";
          
$stmt = $pdo->prepare($query);
$stmt->execute([$task_id]);
$task = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$task) {
    $_SESSION['error'] = 'Task not found!';
    redirect('tasks.php');
}

// Fetch admin data for sidebar
$admin_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT full_name, email FROM users WHERE id = ?");
$stmt->execute([$admin_id]);
$admin_data = $stmt->fetch(PDO::FETCH_ASSOC);

$current_page = 'tasks.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Task - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3f37c9;
            --success: #4cc9f0;
            --danger: #e63946;
            --warning: #ff9e00;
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

        /* TASK VIEW STYLES */
        .task-status {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-pending { 
            background: linear-gradient(135deg, #fff3cd, #ffeaa7); 
            color: #856404; 
            border: 1px solid #ffeaa7;
        }
        .status-completed { 
            background: linear-gradient(135deg, #d1edff, #a5d8ff); 
            color: #0c5460; 
            border: 1px solid #a5d8ff;
        }
        .status-approved { 
            background: linear-gradient(135deg, #d1f0e1, #b2f2bb); 
            color: #155724; 
            border: 1px solid #b2f2bb;
        }
        .status-declined { 
            background: linear-gradient(135deg, #f8d7da, #ffc9c9); 
            color: #721c24; 
            border: 1px solid #ffc9c9;
        }
        
        .platform-badge {
            padding: 8px 16px;
            border-radius: 10px;
            font-size: 0.85rem;
            font-weight: 600;
            color: white;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .youtube-badge { 
            background: linear-gradient(135deg, #ff0000, #cc0000); 
            box-shadow: 0 2px 4px rgba(255, 0, 0, 0.3);
        }
        .facebook-badge { 
            background: linear-gradient(135deg, #1877f2, #0d6efd); 
            box-shadow: 0 2px 4px rgba(24, 119, 242, 0.3);
        }
        .tiktok-badge { 
            background: linear-gradient(135deg, #000000, #333333); 
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }
        
        .proof-image {
            max-width: 100%;
            max-height: 400px;
            border-radius: 12px;
            border: 2px solid #e9ecef;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        
        .proof-image:hover {
            transform: scale(1.02);
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .timeline {
            border-left: 3px solid var(--primary);
            padding-left: 25px;
            margin-left: 15px;
            position: relative;
        }
        
        .timeline-item {
            position: relative;
            margin-bottom: 25px;
            padding: 15px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            border-left: 4px solid var(--primary);
        }
        
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -32px;
            top: 20px;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: var(--primary);
            border: 3px solid white;
            box-shadow: 0 0 0 2px var(--primary);
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            margin-bottom: 20px;
        }
        
        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(0,0,0,0.1);
        }
        
        .card-header {
            background: white;
            border-bottom: 1px solid #e9ecef;
            padding: 20px 25px;
            border-radius: 15px 15px 0 0 !important;
            font-weight: 600;
        }
        
        .info-badge {
            background: linear-gradient(135deg, #4361ee, #3a0ca3);
            color: white;
            padding: 8px 15px;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 500;
        }
        
        .points-display {
            background: linear-gradient(135deg, #ffd166, #ff9e00);
            color: #333;
            padding: 12px 20px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 1.1rem;
            box-shadow: 0 4px 8px rgba(255, 158, 0, 0.2);
        }
        
        .earnings-display {
            background: linear-gradient(135deg, #06d6a0, #04a777);
            color: white;
            padding: 12px 20px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 1.1rem;
            box-shadow: 0 4px 8px rgba(6, 214, 160, 0.2);
        }
        
        .user-card, .creator-card {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-left: 4px solid var(--primary);
        }
        
        .breadcrumb {
            background: transparent;
            padding: 0;
        }
        
        .breadcrumb-item.active {
            color: var(--primary);
            font-weight: 500;
        }
        
        .btn-action {
            padding: 12px 20px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
        }
        
        .btn-approve {
            background: linear-gradient(135deg, #06d6a0, #04a777);
            color: white;
        }
        
        .btn-decline {
            background: linear-gradient(135deg, #ef476f, #d90429);
            color: white;
        }
        
        .btn-reopen {
            background: linear-gradient(135deg, #ffd166, #ff9e00);
            color: #333;
        }
        
        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        
        .content-link {
            display: inline-block;
            padding: 10px 15px;
            background: #f8f9fa;
            border-radius: 8px;
            border: 1px solid #e9ecef;
            transition: all 0.3s ease;
            text-decoration: none;
            color: #333;
        }
        
        .content-link:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-1px);
        }
        
        .proof-section {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 12px;
            padding: 20px;
            margin: 15px 0;
        }
        
        .admin-feedback {
            background: linear-gradient(135deg, #fff3cd, #ffeaa7);
            border: 2px solid #ffd166;
            border-radius: 12px;
            padding: 20px;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #6c757d;
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.5;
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
            <div>
                <h2 class="fw-bold text-dark">Task Details</h2>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="tasks.php" class="text-decoration-none">Tasks</a></li>
                        <li class="breadcrumb-item active">Task #<?php echo $task['id']; ?></li>
                    </ol>
                </nav>
            </div>
            <div class="d-flex align-items-center">
                <a href="tasks.php" class="btn btn-outline-secondary me-2">
                    <i class="fas fa-arrow-left me-2"></i>Back to Tasks
                </a>
                <span class="badge bg-danger fs-6">ADMIN</span>
            </div>
        </div>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <div class="d-flex align-items-center">
                    <i class="fas fa-check-circle me-2"></i>
                    <div><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <div class="d-flex align-items-center">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <div><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="row">
            <!-- Task Information -->
            <div class="col-lg-8">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0 fw-bold">Task Information</h5>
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
                    </div>
                    <div class="card-body">
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="d-flex align-items-center mb-3">
                                    <i class="fas fa-hashtag text-primary me-2"></i>
                                    <div>
                                        <small class="text-muted">Task ID</small>
                                        <div class="fw-bold">#<?php echo $task['id']; ?></div>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center mb-3">
                                    <i class="fas fa-tasks text-primary me-2"></i>
                                    <div>
                                        <small class="text-muted">Task Type</small>
                                        <div class="fw-bold"><?php echo ucfirst($task['task_type']); ?></div>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center mb-3">
                                    <i class="fas fa-tv text-primary me-2"></i>
                                    <div>
                                        <small class="text-muted">Platform</small>
                                        <div>
                                            <span class="platform-badge <?php echo $task['platform']; ?>-badge">
                                                <i class="fab fa-<?php echo $task['platform']; ?> me-1"></i>
                                                <?php echo ucfirst($task['platform']); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="d-flex align-items-center mb-3">
                                    <i class="fas fa-handshake text-primary me-2"></i>
                                    <div>
                                        <small class="text-muted">Engagement Type</small>
                                        <div class="fw-bold"><?php echo ucfirst($task['engagement_type']); ?></div>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center mb-3">
                                    <i class="fas fa-coins text-warning me-2"></i>
                                    <div>
                                        <small class="text-muted">Fire Points Reward</small>
                                        <div class="points-display">
                                            +<?php echo $task['points_earned']; ?>Fire Points
                                        </div>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center mb-3">
                                    <i class="fas fa-dollar-sign text-success me-2"></i>
                                    <div>
                                        <small class="text-muted">Estimated Earnings</small>
                                        <div class="earnings-display">
                                            $<?php echo number_format($task['points_earned'] * 0.1, 2); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <?php if (!empty($task['content_description'])): ?>
                            <div class="proof-section">
                                <h6 class="fw-bold mb-3"><i class="fas fa-align-left me-2"></i>Content Description</h6>
                                <p class="mb-0 text-dark"><?php echo nl2br(htmlspecialchars($task['content_description'])); ?></p>
                            </div>
                        <?php endif; ?>
                        
                        <div class="mt-4">
                            <h6 class="fw-bold mb-3"><i class="fas fa-link me-2"></i>Content Link</h6>
                            <a href="<?php echo $task['link']; ?>" target="_blank" class="content-link">
                                <i class="fas fa-external-link-alt me-2"></i>
                                <?php echo $task['link']; ?>
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Proof Submission -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0 fw-bold"><i class="fas fa-file-upload me-2"></i>Proof Submission</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($task['proof_data'])): ?>
                            <div class="proof-section">
                                <h6 class="fw-bold mb-3"><i class="fas fa-sticky-note me-2"></i>Proof Data</h6>
                                <div class="p-3 bg-white rounded border">
                                    <?php echo nl2br(htmlspecialchars($task['proof_data'])); ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($task['proof_image'])): ?>
                            <div class="proof-section">
                                <h6 class="fw-bold mb-3"><i class="fas fa-image me-2"></i>Proof Image</h6>
                                <div class="text-center">
                                    <img src="../uploads/proofs/<?php echo $task['proof_image']; ?>" 
                                         class="proof-image" 
                                         alt="Task Proof Image"
                                         onerror="this.style.display='none'">
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (empty($task['proof_data']) && empty($task['proof_image'])): ?>
                            <div class="empty-state">
                                <i class="fas fa-file-upload"></i>
                                <h6 class="text-muted">No Proof Submitted</h6>
                                <p class="text-muted mb-0">User hasn't submitted any proof for this task.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Admin Feedback -->
                <?php if (isset($task['admin_feedback']) && !empty($task['admin_feedback'])): ?>
                    <div class="card mb-4">
                        <div class="card-header bg-warning text-dark">
                            <h5 class="mb-0 fw-bold"><i class="fas fa-comment me-2"></i>Admin Feedback</h5>
                        </div>
                        <div class="card-body admin-feedback">
                            <p class="mb-0 fw-medium"><?php echo nl2br(htmlspecialchars($task['admin_feedback'])); ?></p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Sidebar - User Info & Actions -->
            <div class="col-lg-4">
                <!-- User Information -->
                <div class="card mb-4 user-card">
                    <div class="card-header">
                        <h5 class="mb-0 fw-bold"><i class="fas fa-user me-2"></i>User Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-user-circle text-primary me-2"></i>
                            <div>
                                <small class="text-muted">Name</small>
                                <div class="fw-bold"><?php echo htmlspecialchars($task['user_name']); ?></div>
                            </div>
                        </div>
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-envelope text-primary me-2"></i>
                            <div>
                                <small class="text-muted">Email</small>
                                <div class="fw-bold"><?php echo $task['user_email']; ?></div>
                            </div>
                        </div>
                        <?php if (!empty($task['user_phone'])): ?>
                            <div class="d-flex align-items-center mb-3">
                                <i class="fas fa-phone text-primary me-2"></i>
                                <div>
                                    <small class="text-muted">Phone</small>
                                    <div class="fw-bold"><?php echo $task['user_phone']; ?></div>
                                </div>
                            </div>
                        <?php endif; ?>
                        <div class="d-grid">
                            <a href="users.php?search=<?php echo urlencode($task['user_email']); ?>" class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-user me-1"></i>View User Profile
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Creator Information -->
                <div class="card mb-4 creator-card">
                    <div class="card-header">
                        <h5 class="mb-0 fw-bold"><i class="fas fa-user-tie me-2"></i>Creator Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-user-circle text-primary me-2"></i>
                            <div>
                                <small class="text-muted">Name</small>
                                <div class="fw-bold"><?php echo htmlspecialchars($task['creator_name']); ?></div>
                            </div>
                        </div>
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-envelope text-primary me-2"></i>
                            <div>
                                <small class="text-muted">Email</small>
                                <div class="fw-bold"><?php echo $task['creator_email']; ?></div>
                            </div>
                        </div>
                        <div class="d-grid">
                            <a href="creators.php?search=<?php echo urlencode($task['creator_email']); ?>" class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-user-tie me-1"></i>View Creator Profile
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Task Actions -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0 fw-bold"><i class="fas fa-cogs me-2"></i>Task Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="action-buttons">
                            <?php 
                            // Handle NULL status by defaulting to 'pending'
                            $current_status = $task['status'] ?? 'pending';
                            
                            // If status is still NULL, force it to 'pending'
                            if ($current_status === null) {
                                $current_status = 'pending';
                            }
                            ?>
                            
                            <?php if (in_array($current_status, ['pending', 'completed'])): ?>
                                <!-- Approve Button -->
                                <form method="POST" class="d-inline w-100 mb-2">
                                    <input type="hidden" name="action" value="approve">
                                    <button type="submit" class="btn btn-action btn-approve w-100" 
                                            onclick="return confirm('Approve this task and award <?php echo $task['points_earned']; ?> points?')">
                                        <i class="fas fa-check me-2"></i>Approve Task
                                    </button>
                                </form>

                                <!-- Decline Button -->
                                <button type="button" class="btn btn-action btn-decline w-100" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#declineModal">
                                    <i class="fas fa-times me-2"></i>Decline Task
                                </button>
                            
                            <?php elseif (in_array($current_status, ['approved', 'declined'])): ?>
                                <!-- Reopen Button -->
                                <form method="POST" class="d-inline w-100">
                                    <input type="hidden" name="action" value="reopen">
                                    <button type="submit" class="btn btn-action btn-reopen w-100" 
                                            onclick="return confirm('Reopen this task for review?')">
                                        <i class="fas fa-redo me-2"></i>Reopen for Review
                                    </button>
                                </form>
                            
                            <?php else: ?>
                                <!-- Emergency fallback - treat as pending -->
                                <div class="alert alert-warning mb-3">
                                    <small><i class="fas fa-exclamation-triangle me-1"></i>Note: This task is placed as done, kindly review before approve or decline.</small>
                                </div>
                                <form method="POST" class="d-inline w-100 mb-2">
                                    <input type="hidden" name="action" value="approve">
                                    <button type="submit" class="btn btn-action btn-approve w-100" 
                                            onclick="return confirm('Approve this task and award <?php echo $task['points_earned']; ?> points?')">
                                        <i class="fas fa-check me-2"></i>Approve Task
                                    </button>
                                </form>

                                <button type="button" class="btn btn-action btn-decline w-100" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#declineModal">
                                    <i class="fas fa-times me-2"></i>Decline Task
                                </button>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Status Info -->
                        <div class="mt-3 text-center p-3 bg-light rounded">
                            <small class="text-muted">Current Status</small>
                            <div class="fw-bold text-primary fs-5"><?php echo ucfirst($current_status); ?></div>
                        </div>
                    </div>
                </div>
                
                <!-- Task Timeline -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0 fw-bold"><i class="fas fa-history me-2"></i>Task Timeline</h5>
                    </div>
                    <div class="card-body">
                        <div class="timeline">
                            <div class="timeline-item">
                                <strong class="text-primary">Task Created</strong>
                                <div class="text-muted small">
                                    <?php echo date('F j, Y g:i A', strtotime($task['created_at'])); ?>
                                </div>
                            </div>
                            
                            <?php if (!empty($task['completed_at'])): ?>
                                <div class="timeline-item">
                                    <strong class="text-success">Task Completed</strong>
                                    <div class="text-muted small">
                                        <?php echo date('F j, Y g:i A', strtotime($task['completed_at'])); ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($task['approved_at'])): ?>
                                <div class="timeline-item">
                                    <strong class="text-success">Task Approved</strong>
                                    <div class="text-muted small">
                                        <?php echo date('F j, Y g:i A', strtotime($task['approved_at'])); ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($task['declined_at'])): ?>
                                <div class="timeline-item">
                                    <strong class="text-danger">Task Declined</strong>
                                    <div class="text-muted small">
                                        <?php echo date('F j, Y g:i A', strtotime($task['declined_at'])); ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Decline Modal -->
    <div class="modal fade" id="declineModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="fas fa-times-circle me-2 text-danger"></i>Decline Task</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="decline">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Reason for Decline *</label>
                            <textarea name="feedback" class="form-control" rows="4" 
                                      placeholder="Provide feedback to the user about why this task was declined..."
                                      required style="border-radius: 8px;"></textarea>
                            <div class="form-text text-muted mt-2">
                                <i class="fas fa-info-circle me-1"></i>This feedback will be visible to the user.
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-times me-1"></i>Decline Task
                        </button>
                    </div>
                </form>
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

        // Add hover effects to cards
        document.querySelectorAll('.card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-5px)';
                this.style.boxShadow = '0 8px 25px rgba(0,0,0,0.15)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
                this.style.boxShadow = '0 4px 6px rgba(0,0,0,0.05)';
            });
        });
    </script>
</body>
</html>