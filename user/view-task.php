<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Redirect if not logged in or not a user
if (!isLoggedIn() || $_SESSION['user_type'] !== 'user') {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$user_data = getUserData($user_id);

// Get task ID from URL
$task_id = $_GET['id'] ?? 0;

if (!$task_id) {
    $_SESSION['error'] = 'Task ID not provided!';
    redirect('my-tasks.php');
}

// Get task details
$query = "SELECT t.*, c.platform, c.engagement_type, c.link, c.description as content_description,
                 u.full_name as creator_name, u.email as creator_email
          FROM tasks t 
          JOIN content c ON t.content_id = c.id 
          JOIN users u ON c.creator_id = u.id
          WHERE t.id = ? AND t.user_id = ?";
          
$stmt = $pdo->prepare($query);
$stmt->execute([$task_id, $user_id]);
$task = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$task) {
    $_SESSION['error'] = 'Task not found or you do not have permission to view this task!';
    redirect('my-tasks.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Task Details - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .task-status {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 500;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-completed { background: #d1edff; color: #0c5460; }
        .status-approved { background: #d1f0e1; color: #155724; }
        .status-declined { background: #f8d7da; color: #721c24; }
        
        .platform-badge {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 500;
            color: white;
        }
        
        .youtube-badge { background: #ff0000; }
        .facebook-badge { background: #1877f2; }
        .tiktok-badge { background: #000000; }
        
        .proof-image {
            max-width: 100%;
            max-height: 400px;
            border-radius: 8px;
            border: 1px solid #dee2e6;
        }
        
        .info-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            border-left: 4px solid #4361ee;
        }
        
        .timeline {
            border-left: 2px solid #4361ee;
            padding-left: 20px;
            margin-left: 10px;
        }
        
        .timeline-item {
            position: relative;
            margin-bottom: 20px;
        }
        
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -26px;
            top: 5px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #4361ee;
        }
        
        .action-btn {
            transition: all 0.3s ease;
        }
        
        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar" style="background: #4361ee; color: white; min-height: 100vh; padding: 0;">
                <div class="p-3">
                    <h5><i class="fas fa-cube me-2"></i>Creators Family</h5>
                    <p class="text-light mb-0 small">User Portal</p>
                </div>
                
                <nav class="nav flex-column">
                    <a class="nav-link text-light" href="dashboard.php">
                        <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                    </a>
                    <a class="nav-link text-light" href="tasks.php">
                        <i class="fas fa-tasks me-2"></i> Available Tasks
                    </a>
                    <a class="nav-link text-light active" href="my-tasks.php">
                        <i class="fas fa-list-check me-2"></i> My Tasks
                    </a>
                    <a class="nav-link text-light" href="earnings.php">
                        <i class="fas fa-money-bill-wave me-2"></i> Earnings
                    </a>
                    <a class="nav-link text-light" href="points.php">
                        <i class="fas fa-star me-2"></i>Fire Points
                    </a>
                    <a class="nav-link text-light" href="profile.php">
                        <i class="fas fa-user me-2"></i> Profile
                    </a>
                    <a class="nav-link text-light" href="withdraw.php">
                        <i class="fas fa-wallet me-2"></i> Withdraw
                    </a>
                    <a class="nav-link text-light" href="../logout.php">
                        <i class="fas fa-sign-out-alt me-2"></i> Logout
                    </a>
                </nav>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 ml-sm-auto p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2>Task Details</h2>
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb">
                                <li class="breadcrumb-item"><a href="my-tasks.php">My Tasks</a></li>
                                <li class="breadcrumb-item active">Task #<?php echo $task['id']; ?></li>
                            </ol>
                        </nav>
                    </div>
                    <div class="d-flex align-items-center">
                        <a href="my-tasks.php" class="btn btn-outline-secondary me-2">
                            <i class="fas fa-arrow-left me-2"></i>Back to Tasks
                        </a>
                        <?php if ($task['status'] === 'pending'): ?>
                            <a href="complete-task.php?id=<?php echo $task['id']; ?>" class="btn btn-primary">
                                <i class="fas fa-play me-2"></i>Start Task
                            </a>
                        <?php endif; ?>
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
                
                <div class="row">
                    <!-- Task Information -->
                    <div class="col-md-8">
                        <div class="card mb-4">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Task Information</h5>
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
                                <div class="row">
                                    <div class="col-md-6">
                                        <p><strong>Task ID:</strong> #<?php echo $task['id']; ?></p>
                                        <p><strong>Task Type:</strong> <?php echo ucfirst($task['task_type']); ?></p>
                                        <p><strong>Platform:</strong> 
                                            <span class="platform-badge <?php echo $task['platform']; ?>-badge">
                                                <i class="fab fa-<?php echo $task['platform']; ?> me-1"></i>
                                                <?php echo ucfirst($task['platform']); ?>
                                            </span>
                                        </p>
                                    </div>
                                    <div class="col-md-6">
                                        <p><strong>Engagement Type:</strong> <?php echo ucfirst($task['engagement_type']); ?></p>
                                        <p><strong>Fire Points:</strong> 
                                            <span class="badge bg-warning text-dark fs-6">
                                                <i class="fas fa-coins me-1"></i>
                                                +<?php echo $task['points_earned']; ?>
                                            </span>
                                        </p>
                                        <p><strong>Estimated Earnings:</strong> 
                                            <span class="badge bg-success fs-6">
                                                $<?php echo number_format($task['points_earned'] * 0.1, 2); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                
                                <?php if (!empty($task['content_description'])): ?>
                                    <div class="mt-3">
                                        <h6>Content Description</h6>
                                        <p class="text-muted"><?php echo nl2br(htmlspecialchars($task['content_description'])); ?></p>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="mt-3">
                                    <h6>Content Link</h6>
                                    <a href="<?php echo $task['link']; ?>" target="_blank" class="text-break btn btn-outline-primary btn-sm">
                                        <i class="fas fa-external-link-alt me-1"></i>
                                        Visit Content
                                    </a>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Proof Submission -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">Your Submission</h5>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($task['proof_data'])): ?>
                                    <h6>Proof Data</h6>
                                    <div class="p-3 bg-light rounded mb-3">
                                        <?php echo nl2br(htmlspecialchars($task['proof_data'])); ?>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($task['proof_image'])): ?>
                                    <h6>Proof Image</h6>
                                    <img src="../uploads/proofs/<?php echo $task['proof_image']; ?>" 
                                         class="proof-image" 
                                         alt="Task Proof Image"
                                         onerror="this.style.display='none'">
                                <?php endif; ?>
                                
                                <?php if (empty($task['proof_data']) && empty($task['proof_image'])): ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-file-upload fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">No proof submitted for this task.</p>
                                        <?php if ($task['status'] === 'pending'): ?>
                                            <a href="complete-task.php?id=<?php echo $task['id']; ?>" class="btn btn-primary">
                                                <i class="fas fa-play me-2"></i>Submit Proof
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Admin Feedback (Only show if declined) -->
                        <?php if ($task['status'] === 'declined' && !empty($task['admin_feedback'])): ?>
                            <div class="card mb-4 border-danger">
                                <div class="card-header bg-danger text-white">
                                    <h5 class="mb-0"><i class="fas fa-exclamation-triangle me-2"></i>Admin Feedback</h5>
                                </div>
                                <div class="card-body">
                                    <div class="alert alert-warning">
                                        <h6><i class="fas fa-info-circle me-2"></i>Why was this task declined?</h6>
                                        <p class="mb-2">The admin has provided the following feedback:</p>
                                    </div>
                                    <div class="p-3 bg-light rounded">
                                        <p class="mb-0"><?php echo nl2br(htmlspecialchars($task['admin_feedback'])); ?></p>
                                    </div>
                                    
                                    <div class="mt-4">
                                        <h6>What to do next?</h6>
                                        <ul class="list-group">
                                            <li class="list-group-item">
                                                <i class="fas fa-check text-success me-2"></i>
                                                Review the feedback above carefully
                                            </li>
                                            <li class="list-group-item">
                                                <i class="fas fa-check text-success me-2"></i>
                                                Make sure to follow task requirements exactly
                                            </li>
                                            <li class="list-group-item">
                                                <i class="fas fa-check text-success me-2"></i>
                                                You can find new tasks to complete
                                            </li>
                                            <li class="list-group-item">
                                                <i class="fas fa-check text-success me-2"></i>
                                                Contact support if you have questions
                                            </li>
                                        </ul>
                                    </div>
                                    
                                    <div class="mt-3 text-center">
                                        <a href="tasks.php" class="btn btn-primary action-btn">
                                            <i class="fas fa-tasks me-2"></i>Find New Tasks
                                        </a>
                                        <a href="support.php" class="btn btn-outline-secondary action-btn">
                                            <i class="fas fa-headset me-2"></i>Contact Support
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Sidebar - Additional Info & Actions -->
                    <div class="col-md-4">
                        <!-- Creator Information -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">Creator Information</h5>
                            </div>
                            <div class="card-body">
                                <p><strong>Name:</strong> <?php echo htmlspecialchars($task['creator_name']); ?></p>
                                <p><strong>Contact:</strong> <?php echo $task['creator_email']; ?></p>
                                <div class="d-grid">
                                    <button class="btn btn-outline-primary btn-sm" data-bs-toggle="tooltip" title="Contact the creator for questions">
                                        <i class="fas fa-envelope me-1"></i>Contact Creator
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Task Actions -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">Quick Actions</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <?php if ($task['status'] === 'pending'): ?>
                                        <a href="complete-task.php?id=<?php echo $task['id']; ?>" class="btn btn-primary action-btn">
                                            <i class="fas fa-play me-2"></i>Start & Complete Task
                                        </a>
                                    <?php elseif ($task['status'] === 'completed'): ?>
                                        <button class="btn btn-info action-btn" disabled>
                                            <i class="fas fa-clock me-2"></i>Waiting for Approval
                                        </button>
                                    <?php elseif ($task['status'] === 'approved'): ?>
                                        <button class="btn btn-success action-btn" disabled>
                                            <i class="fas fa-check-circle me-2"></i>Task Approved
                                        </button>
                                        <div class="text-center mt-2">
                                            <small class="text-success">
                                                <i class="fas fa-coins me-1"></i>
                                                +<?php echo $task['points_earned']; ?>Fire points added to your account!
                                            </small>
                                        </div>
                                    <?php elseif ($task['status'] === 'declined'): ?>
                                        <a href="tasks.php" class="btn btn-primary action-btn">
                                            <i class="fas fa-tasks me-2"></i>Find New Tasks
                                        </a>
                                        <a href="support.php" class="btn btn-outline-danger action-btn">
                                            <i class="fas fa-question-circle me-2"></i>Get Help
                                        </a>
                                    <?php endif; ?>
                                    
                                    <a href="my-tasks.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-list me-2"></i>Back to My Tasks
                                    </a>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Task Actions -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0">Quick Actions</h5>
    </div>
    <div class="card-body">
        <div class="d-grid gap-2">
            <?php 
            // Handle NULL status by defaulting to 'pending'
            $current_status = $task['status'] ?? 'pending';
            
            // If status is still NULL, force it to 'pending'
            if ($current_status === null) {
                $current_status = 'pending';
            }
            ?>
            
            <?php if ($current_status === 'pending'): ?>
                <a href="complete-task.php?id=<?php echo $task['id']; ?>" class="btn btn-primary action-btn">
                    <i class="fas fa-play me-2"></i>Start & Complete Task
                </a>
                <div class="text-center mt-2">
                    <small class="text-info">
                        <i class="fas fa-info-circle me-1"></i>
                        Ready to be completed
                    </small>
                </div>
                
            <?php elseif ($current_status === 'completed'): ?>
                <button class="btn btn-info action-btn" disabled>
                    <i class="fas fa-clock me-2"></i>Waiting for Approval
                </button>
                <div class="text-center mt-2">
                    <small class="text-info">
                        <i class="fas fa-info-circle me-1"></i>
                        Your task is under review by admin
                    </small>
                </div>
                
            <?php elseif ($current_status === 'approved'): ?>
                <button class="btn btn-success action-btn" disabled>
                    <i class="fas fa-check-circle me-2"></i>Task Approved
                </button>
                <div class="text-center mt-2">
                    <small class="text-success">
                        <i class="fas fa-coins me-1"></i>
                        +<?php echo $task['points_earned']; ?>Fire points added to your account!
                    </small>
                </div>
                
            <?php elseif ($current_status === 'declined'): ?>
                <a href="tasks.php" class="btn btn-primary action-btn">
                    <i class="fas fa-tasks me-2"></i>Find New Tasks
                </a>
                <a href="support.php" class="btn btn-outline-danger action-btn">
                    <i class="fas fa-question-circle me-2"></i>Get Help
                </a>
                <div class="text-center mt-2">
                    <small class="text-danger">
                        <i class="fas fa-exclamation-triangle me-1"></i>
                        Check admin feedback above for details
                    </small>
                </div>
                
            <?php else: ?>
                <!-- Emergency fallback - treat as pending -->
                <div class="alert alert-warning">
                    <small>This task needs to be started.</small>
                </div>
                <a href="complete-task.php?id=<?php echo $task['id']; ?>" class="btn btn-primary action-btn">
                    <i class="fas fa-play me-2"></i>Start & Complete Task
                </a>
                <div class="text-center mt-2">
                    <small class="text-info">
                        <i class="fas fa-info-circle me-1"></i>
                        Ready to be completed
                    </small>
                </div>
            <?php endif; ?>
            
            <a href="my-tasks.php" class="btn btn-outline-secondary mt-2">
                <i class="fas fa-list me-2"></i>Back to My Tasks
            </a>
        </div>
        
        <!-- Status Info -->
        <div class="mt-2 text-center">
            <small class="text-muted">Status: <strong><?php echo ucfirst($current_status); ?></strong></small>
        </div>
    </div>
</div>
                        </div>
                        
                        <!-- Status Information -->
                        <div class="card mt-4">
                            <div class="card-header">
                                <h6 class="mb-0">Status Guide</h6>
                            </div>
                            <div class="card-body">
                                <div class="small">
                                    <p><span class="badge bg-warning me-2">Pending</span> - Task is waiting for you to complete</p>
                                    <p><span class="badge bg-info me-2">Completed</span> - Waiting for admin approval</p>
                                    <p><span class="badge bg-success me-2">Approved</span> - Task approved, Fire points awarded</p>
                                    <p><span class="badge bg-danger me-2">Declined</span> - Check feedback for details</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        });
    </script>
</body>
</html>