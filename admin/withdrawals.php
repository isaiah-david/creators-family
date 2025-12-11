<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Redirect if not admin
if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// Handle withdrawal actions
if (isset($_POST['action']) && isset($_POST['withdrawal_id'])) {
    $withdrawal_id = $_POST['withdrawal_id'];
    $action = $_POST['action'];
    
    if ($action === 'approve') {
        $stmt = $pdo->prepare("UPDATE withdrawals SET status = 'completed' WHERE id = ?");
        $stmt->execute([$withdrawal_id]);
        $_SESSION['success'] = 'Withdrawal approved and marked as completed!';
    } elseif ($action === 'reject') {
        $feedback = $_POST['feedback'] ?? '';
        $stmt = $pdo->prepare("UPDATE withdrawals SET status = 'failed', admin_feedback = ? WHERE id = ?");
        $stmt->execute([$feedback, $withdrawal_id]);
        
        // Return funds to user
        $withdrawal = $pdo->prepare("SELECT user_id, amount FROM withdrawals WHERE id = ?");
        $withdrawal->execute([$withdrawal_id]);
        $withdrawal_data = $withdrawal->fetch(PDO::FETCH_ASSOC);
        
        if ($withdrawal_data) {
            $stmt = $pdo->prepare("UPDATE user_points SET earnings = earnings + ? WHERE user_id = ?");
            $stmt->execute([$withdrawal_data['amount'], $withdrawal_data['user_id']]);
        }
        
        $_SESSION['success'] = 'Withdrawal rejected and funds returned!';
    } elseif ($action === 'process') {
        $stmt = $pdo->prepare("UPDATE withdrawals SET status = 'processing' WHERE id = ?");
        $stmt->execute([$withdrawal_id]);
        $_SESSION['success'] = 'Withdrawal marked as processing!';
    }
    
    redirect('withdrawals.php');
}

// Get filter parameters
$filter = $_GET['filter'] ?? 'all';

// Build query
$query = "SELECT w.*, u.full_name, u.email, u.phone, up.earnings as user_balance
          FROM withdrawals w 
          JOIN users u ON w.user_id = u.id
          JOIN user_points up ON w.user_id = up.user_id
          WHERE 1=1";
$params = [];

if ($filter !== 'all') {
    $query .= " AND w.status = ?";
    $params[] = $filter;
}

$query .= " ORDER BY w.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$withdrawals = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get withdrawal stats
$total_withdrawals = $pdo->query("SELECT COUNT(*) FROM withdrawals")->fetchColumn();
$pending_withdrawals = $pdo->query("SELECT COUNT(*) FROM withdrawals WHERE status = 'pending'")->fetchColumn();
$processing_withdrawals = $pdo->query("SELECT COUNT(*) FROM withdrawals WHERE status = 'processing'")->fetchColumn();
$completed_withdrawals = $pdo->query("SELECT COUNT(*) FROM withdrawals WHERE status = 'completed'")->fetchColumn();
$failed_withdrawals = $pdo->query("SELECT COUNT(*) FROM withdrawals WHERE status = 'failed'")->fetchColumn();

// Calculate totals
$total_amount = $pdo->query("SELECT SUM(amount) FROM withdrawals WHERE status = 'completed'")->fetchColumn();
$pending_amount = $pdo->query("SELECT SUM(amount) FROM withdrawals WHERE status = 'pending'")->fetchColumn();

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
    <title>Withdrawals Management - <?php echo SITE_NAME; ?></title>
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

        /* WITHDRAWAL MANAGEMENT STYLES */
        .withdrawal-status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-processing { background: #d1edff; color: #0c5460; }
        .status-completed { background: #d1f0e1; color: #155724; }
        .status-failed { background: #f8d7da; color: #721c24; }
        
        .stats-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .amount-card {
            background: linear-gradient(135deg, #ff6b6b, #ee5a24);
            color: white;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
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
            <h2>Withdrawals Management</h2>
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
        
        <!-- Withdrawal Stats -->
        <div class="row mb-4">
            <div class="col-md-2">
                <div class="amount-card">
                    <div class="h3 mb-2">$<?php echo number_format($total_amount ?? 0, 2); ?></div>
                    <div class="mb-0">Total Paid Out</div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="h4 text-primary"><?php echo $total_withdrawals; ?></div>
                    <div class="text-muted">Total Requests</div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="h4 text-warning"><?php echo $pending_withdrawals; ?></div>
                    <div class="text-muted">Pending</div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="h4 text-info"><?php echo $processing_withdrawals; ?></div>
                    <div class="text-muted">Processing</div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="h4 text-success"><?php echo $completed_withdrawals; ?></div>
                    <div class="text-muted">Completed</div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="h4 text-danger"><?php echo $failed_withdrawals; ?></div>
                    <div class="text-muted">Failed</div>
                </div>
            </div>
        </div>
        
        <!-- Pending Amount -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body">
                        <h6>Pending Withdrawals Amount</h6>
                        <div class="h3 text-warning">$<?php echo number_format($pending_amount ?? 0, 2); ?></div>
                        <small class="text-muted">Total amount awaiting processing</small>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Filters -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Status Filter</label>
                        <select name="filter" class="form-select">
                            <option value="all" <?php echo $filter === 'all' ? 'selected' : ''; ?>>All Status</option>
                            <option value="pending" <?php echo $filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="processing" <?php echo $filter === 'processing' ? 'selected' : ''; ?>>Processing</option>
                            <option value="completed" <?php echo $filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="failed" <?php echo $filter === 'failed' ? 'selected' : ''; ?>>Failed</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">&nbsp;</label>
                        <div>
                            <button type="submit" class="btn btn-primary">Apply Filters</button>
                            <a href="withdrawals.php" class="btn btn-outline-secondary">Reset</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Withdrawals List -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Withdrawal Requests</h5>
            </div>
            <div class="card-body">
                <?php if (empty($withdrawals)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-wallet fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No Withdrawals Found</h5>
                        <p class="text-muted">No withdrawals match your current filters</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Reference</th>
                                    <th>User</th>
                                    <th>Amount</th>
                                    <th>User Balance</th>
                                    <th>Status</th>
                                    <th>Requested</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($withdrawals as $withdrawal): ?>
                                    <tr>
                                        <td>
                                            <code>BITPI<?php echo str_pad($withdrawal['id'], 6, '0', STR_PAD_LEFT); ?></code>
                                        </td>
                                        <td>
                                            <div>
                                                <div><?php echo htmlspecialchars($withdrawal['full_name']); ?></div>
                                                <div class="small text-muted"><?php echo $withdrawal['email']; ?></div>
                                                <div class="small text-muted"><?php echo $withdrawal['phone'] ?? 'No phone'; ?></div>
                                            </div>
                                        </td>
                                        <td>
                                            <strong class="text-success">
                                                $<?php echo number_format($withdrawal['amount'], 2); ?>
                                            </strong>
                                        </td>
                                        <td>
                                            <span class="text-muted">
                                                $<?php echo number_format($withdrawal['user_balance'], 2); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="withdrawal-status status-<?php echo $withdrawal['status']; ?>">
                                                <?php echo ucfirst($withdrawal['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php echo date('M j, Y g:i A', strtotime($withdrawal['created_at'])); ?>
                                        </td>
                                        <td>
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#withdrawalModal<?php echo $withdrawal['id']; ?>">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <?php if ($withdrawal['status'] === 'pending'): ?>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="withdrawal_id" value="<?php echo $withdrawal['id']; ?>">
                                                        <input type="hidden" name="action" value="process">
                                                        <button type="submit" class="btn btn-sm btn-info">
                                                            <i class="fas fa-cog"></i>
                                                        </button>
                                                    </form>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="withdrawal_id" value="<?php echo $withdrawal['id']; ?>">
                                                        <input type="hidden" name="action" value="approve">
                                                        <button type="submit" class="btn btn-sm btn-success">
                                                            <i class="fas fa-check"></i>
                                                        </button>
                                                    </form>
                                                    <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#rejectModal<?php echo $withdrawal['id']; ?>">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                <?php elseif ($withdrawal['status'] === 'processing'): ?>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="withdrawal_id" value="<?php echo $withdrawal['id']; ?>">
                                                        <input type="hidden" name="action" value="approve">
                                                        <button type="submit" class="btn btn-sm btn-success">
                                                            <i class="fas fa-check"></i>
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    
                                    <!-- Withdrawal Modal -->
                                    <div class="modal fade" id="withdrawalModal<?php echo $withdrawal['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Withdrawal Details</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <strong>Reference:</strong>
                                                        <div class="text-muted">BITPI<?php echo str_pad($withdrawal['id'], 6, '0', STR_PAD_LEFT); ?></div>
                                                    </div>
                                                    <div class="mb-3">
                                                        <strong>User:</strong>
                                                        <div class="text-muted"><?php echo htmlspecialchars($withdrawal['full_name']); ?> (<?php echo $withdrawal['email']; ?>)</div>
                                                    </div>
                                                    <div class="mb-3">
                                                        <strong>Phone:</strong>
                                                        <div class="text-muted"><?php echo $withdrawal['phone'] ?? 'Not provided'; ?></div>
                                                    </div>
                                                    <div class="mb-3">
                                                        <strong>Amount:</strong>
                                                        <div class="text-success fw-bold">$<?php echo number_format($withdrawal['amount'], 2); ?></div>
                                                    </div>
                                                    <div class="mb-3">
                                                        <strong>User Balance:</strong>
                                                        <div class="text-muted">$<?php echo number_format($withdrawal['user_balance'], 2); ?></div>
                                                    </div>
                                                    <div class="mb-3">
                                                        <strong>Status:</strong>
                                                        <span class="withdrawal-status status-<?php echo $withdrawal['status']; ?>">
                                                            <?php echo ucfirst($withdrawal['status']); ?>
                                                        </span>
                                                    </div>
                                                    <div class="mb-3">
                                                        <strong>Requested:</strong>
                                                        <div class="text-muted"><?php echo date('F j, Y g:i A', strtotime($withdrawal['created_at'])); ?></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Reject Modal -->
                                    <div class="modal fade" id="rejectModal<?php echo $withdrawal['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Reject Withdrawal</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="withdrawal_id" value="<?php echo $withdrawal['id']; ?>">
                                                        <input type="hidden" name="action" value="reject">
                                                        <div class="mb-3">
                                                            <label class="form-label">Reason for Rejection</label>
                                                            <textarea name="feedback" class="form-control" rows="4" placeholder="Provide reason for rejection..." required></textarea>
                                                        </div>
                                                        <div class="alert alert-info">
                                                            <i class="fas fa-info-circle me-2"></i>
                                                            Funds will be returned to user's balance
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" class="btn btn-danger">Reject Withdrawal</button>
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