<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Redirect if not admin
if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// Fetch admin data
$admin_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT full_name, email FROM users WHERE id = ?");
$stmt->execute([$admin_id]);
$admin_data = $stmt->fetch(PDO::FETCH_ASSOC);


// Get filter parameters
$filter = $_GET['filter'] ?? 'all';
$type = $_GET['type'] ?? 'all';

// Build query
$query = "SELECT p.*, u.full_name, u.email, u.user_type
          FROM payments p 
          JOIN users u ON p.user_id = u.id
          WHERE 1=1";
$params = [];

if ($filter !== 'all') {
    $query .= " AND p.status = ?";
    $params[] = $filter;
}

if ($type !== 'all') {
    $query .= " AND p.payment_type = ?";
    $params[] = $type;
}

$query .= " ORDER BY p.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get payment stats
$total_payments = $pdo->query("SELECT COUNT(*) FROM payments")->fetchColumn();
$success_payments = $pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'success'")->fetchColumn();
$pending_payments = $pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'pending'")->fetchColumn();
$failed_payments = $pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'failed'")->fetchColumn();

// Calculate revenue
$total_revenue = $pdo->query("SELECT SUM(amount) FROM payments WHERE status = 'success'")->fetchColumn();
$membership_revenue = $pdo->query("SELECT SUM(amount) FROM payments WHERE status = 'success' AND payment_type = 'membership'")->fetchColumn();
$vip_revenue = $pdo->query("SELECT SUM(amount) FROM payments WHERE status = 'success' AND payment_type = 'vip'")->fetchColumn();
$punishment_revenue = $pdo->query("SELECT SUM(amount) FROM payments WHERE status = 'success' AND payment_type = 'punishment'")->fetchColumn();

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments Management - <?php echo SITE_NAME; ?></title>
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

        /* MAIN CONTENT STYLES */
        .main-content {
            padding: 20px;
            min-height: 100vh;
        }
        
        .payment-status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .status-success { background: #d1f0e1; color: #155724; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-failed { background: #f8d7da; color: #721c24; }
        
        .payment-type {
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 0.7rem;
            font-weight: 500;
        }
        
        .type-membership { background: #d1edff; color: #0c5460; }
        .type-vip { background: #fff3cd; color: #856404; }
        .type-punishment { background: #f8d7da; color: #721c24; }
        
        .stats-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .revenue-card {
            background: linear-gradient(135deg, #28a745, #20c997);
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
            <h2>Payments Management</h2>
            <div class="d-flex align-items-center">
                <span class="me-3">Admin Panel</span>
                <div class="badge bg-danger">ADMIN</div>
            </div>
        </div>
        
        <!-- Revenue Overview -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="revenue-card">
                    <div class="h3 mb-2">$<?php echo number_format($total_revenue / 100, 2); ?></div>
                    <div class="mb-0">Total Revenue</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="h4 text-primary"><?php echo $total_payments; ?></div>
                    <div class="text-muted">Total Payments</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="h4 text-success"><?php echo $success_payments; ?></div>
                    <div class="text-muted">Successful</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="h4 text-danger"><?php echo $failed_payments; ?></div>
                    <div class="text-muted">Failed</div>
                </div>
            </div>
        </div>
        
        <!-- Revenue Breakdown -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">Revenue by Type</h6>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span>Membership:</span>
                            <strong class="text-primary">$<?php echo number_format($membership_revenue / 100, 2); ?></strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span>VIP:</span>
                            <strong class="text-warning">$<?php echo number_format($vip_revenue / 100, 2); ?></strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span>Punishment:</span>
                            <strong class="text-danger">$<?php echo number_format($punishment_revenue / 100, 2); ?></strong>
                        </div>
                    </div>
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
                            <option value="success" <?php echo $filter === 'success' ? 'selected' : ''; ?>>Success</option>
                            <option value="pending" <?php echo $filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="failed" <?php echo $filter === 'failed' ? 'selected' : ''; ?>>Failed</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Payment Type</label>
                        <select name="type" class="form-select">
                            <option value="all" <?php echo $type === 'all' ? 'selected' : ''; ?>>All Types</option>
                            <option value="membership" <?php echo $type === 'membership' ? 'selected' : ''; ?>>Membership</option>
                            <option value="vip" <?php echo $type === 'vip' ? 'selected' : ''; ?>>VIP</option>
                            <option value="punishment" <?php echo $type === 'punishment' ? 'selected' : ''; ?>>Punishment</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">&nbsp;</label>
                        <div>
                            <button type="submit" class="btn btn-primary">Apply Filters</button>
                            <a href="payments.php" class="btn btn-outline-secondary">Reset</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Payments List -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Payments History</h5>
            </div>
            <div class="card-body">
                <?php if (empty($payments)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-money-bill-wave fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No Payments Found</h5>
                        <p class="text-muted">No payments match your current filters</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Reference</th>
                                    <th>User</th>
                                    <th>Type</th>
                                    <th>User Type</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($payments as $payment): ?>
                                    <tr>
                                        <td>
                                            <code><?php echo $payment['paystack_reference'] ?? 'N/A'; ?></code>
                                        </td>
                                        <td>
                                            <div>
                                                <div><?php echo htmlspecialchars($payment['full_name']); ?></div>
                                                <div class="small text-muted"><?php echo $payment['email']; ?></div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="payment-type type-<?php echo $payment['payment_type']; ?>">
                                                <?php echo ucfirst($payment['payment_type']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary">
                                                <?php echo ucfirst($payment['user_type']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <strong class="text-success">
                                                $<?php echo number_format($payment['amount'] / 100, 2); ?>
                                            </strong>
                                        </td>
                                        <td>
                                            <span class="payment-status status-<?php echo $payment['status']; ?>">
                                                <?php echo ucfirst($payment['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php echo date('M j, Y g:i A', strtotime($payment['created_at'])); ?>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#paymentModal<?php echo $payment['id']; ?>">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    
                                    <!-- Payment Modal -->
                                    <div class="modal fade" id="paymentModal<?php echo $payment['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Payment Details</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <strong>Reference:</strong>
                                                        <div class="text-muted"><?php echo $payment['paystack_reference'] ?? 'N/A'; ?></div>
                                                    </div>
                                                    <div class="mb-3">
                                                        <strong>User:</strong>
                                                        <div class="text-muted"><?php echo htmlspecialchars($payment['full_name']); ?> (<?php echo $payment['email']; ?>)</div>
                                                    </div>
                                                    <div class="mb-3">
                                                        <strong>Payment Type:</strong>
                                                        <span class="payment-type type-<?php echo $payment['payment_type']; ?>">
                                                            <?php echo ucfirst($payment['payment_type']); ?>
                                                        </span>
                                                    </div>
                                                    <div class="mb-3">
                                                        <strong>Amount:</strong>
                                                        <div class="text-success fw-bold">$<?php echo number_format($payment['amount'] / 100, 2); ?></div>
                                                    </div>
                                                    <div class="mb-3">
                                                        <strong>Status:</strong>
                                                        <span class="payment-status status-<?php echo $payment['status']; ?>">
                                                            <?php echo ucfirst($payment['status']); ?>
                                                        </span>
                                                    </div>
                                                    <div class="mb-3">
                                                        <strong>Date:</strong>
                                                        <div class="text-muted"><?php echo date('F j, Y g:i A', strtotime($payment['created_at'])); ?></div>
                                                    </div>
                                                    <div class="mb-3">
                                                        <strong>User Type:</strong>
                                                        <span class="badge bg-secondary">
                                                            <?php echo ucfirst($payment['user_type']); ?>
                                                        </span>
                                                    </div>
                                                </div>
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