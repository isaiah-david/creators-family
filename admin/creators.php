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

// Handle creator actions
if (isset($_POST['action']) && isset($_POST['creator_id'])) {
    $creator_id = $_POST['creator_id'];
    $action = $_POST['action'];
    
    if ($action === 'activate') {
        $stmt = $pdo->prepare("UPDATE users SET is_active = TRUE WHERE id = ?");
        $stmt->execute([$creator_id]);
        $_SESSION['success'] = 'Creator activated successfully!';
    } elseif ($action === 'deactivate') {
        $stmt = $pdo->prepare("UPDATE users SET is_active = FALSE WHERE id = ?");
        $stmt->execute([$creator_id]);
        $_SESSION['success'] = 'Creator deactivated successfully!';
    } elseif ($action === 'make_vip') {
        $stmt = $pdo->prepare("UPDATE users SET account_type = 'vip' WHERE id = ?");
        $stmt->execute([$creator_id]);
        $_SESSION['success'] = 'Creator upgraded to VIP!';
    } elseif ($action === 'remove_vip') {
        $stmt = $pdo->prepare("UPDATE users SET account_type = 'member' WHERE id = ?");
        $stmt->execute([$creator_id]);
        $_SESSION['success'] = 'VIP status removed!';
    } elseif ($action === 'approve_creator') {
        $stmt = $pdo->prepare("UPDATE users SET is_approved = TRUE WHERE id = ?");
        $stmt->execute([$creator_id]);
        $_SESSION['success'] = 'Creator approved!';
    } elseif ($action === 'decline_creator') {
        $feedback = $_POST['feedback'] ?? '';
        $stmt = $pdo->prepare("UPDATE users SET is_approved = FALSE, admin_feedback = ? WHERE id = ?");
        $stmt->execute([$feedback, $creator_id]);
        $_SESSION['success'] = 'Creator declined!';
    }
    
    redirect('creators.php');
}

// Get filter parameters
$filter = $_GET['filter'] ?? 'all';

// Build query
$query = "SELECT u.*, up.points, up.earnings, 
                 COUNT(c.id) as total_campaigns,
                 SUM(CASE WHEN c.status = 'approved' THEN 1 ELSE 0 END) as approved_campaigns
          FROM users u 
          LEFT JOIN user_points up ON u.id = up.user_id 
          LEFT JOIN content c ON u.id = c.creator_id
          WHERE u.user_type = 'creator'";
$params = [];

if ($filter !== 'all') {
    if ($filter === 'active') {
        $query .= " AND u.is_active = TRUE";
    } elseif ($filter === 'inactive') {
        $query .= " AND u.is_active = FALSE";
    } elseif ($filter === 'vip') {
        $query .= " AND u.account_type = 'vip'";
    } elseif ($filter === 'pending_approval') {
        $query .= " AND u.is_approved = FALSE";
    } elseif ($filter === 'approved') {
        $query .= " AND u.is_approved = TRUE";
    }
}

$query .= " GROUP BY u.id ORDER BY u.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$creators = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get creator stats
$total_creators = $pdo->query("SELECT COUNT(*) FROM users WHERE user_type = 'creator'")->fetchColumn();
$active_creators = $pdo->query("SELECT COUNT(*) FROM users WHERE user_type = 'creator' AND is_active = TRUE")->fetchColumn();
$vip_creators = $pdo->query("SELECT COUNT(*) FROM users WHERE user_type = 'creator' AND account_type = 'vip'")->fetchColumn();
$pending_approval = $pdo->query("SELECT COUNT(*) FROM users WHERE user_type = 'creator' AND is_approved = FALSE")->fetchColumn();
$approved_creators = $pdo->query("SELECT COUNT(*) FROM users WHERE user_type = 'creator' AND is_approved = TRUE")->fetchColumn();

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Creators Management - <?php echo SITE_NAME; ?></title>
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
        
        .creator-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .creator-status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .status-active { background: #d1f0e1; color: #155724; }
        .status-inactive { background: #f8d7da; color: #721c24; }
        .status-pending { background: #fff3cd; color: #856404; }
        
        .account-type {
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 0.7rem;
            font-weight: 500;
        }
        
        .type-vip { background: #fff3cd; color: #856404; }
        .type-member { background: #d1edff; color: #0c5460; }
        .type-trial { background: #e2e3e5; color: #383d41; }
        
        .stats-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .campaign-badge {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 4px 8px;
            font-size: 0.7rem;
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
            <h2>Creators Management</h2>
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
        
        <!-- Creator Stats -->
        <div class="row mb-4">
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="h4 text-primary"><?php echo $total_creators; ?></div>
                    <div class="text-muted">Total Creators</div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="h4 text-success"><?php echo $active_creators; ?></div>
                    <div class="text-muted">Active</div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="h4 text-warning"><?php echo $vip_creators; ?></div>
                    <div class="text-muted">VIP Creators</div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="h4 text-info"><?php echo $approved_creators; ?></div>
                    <div class="text-muted">Approved</div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="h4 text-danger"><?php echo $pending_approval; ?></div>
                    <div class="text-muted">Pending Approval</div>
                </div>
            </div>
        </div>
        
        <!-- Filters -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Filter Creators</label>
                        <select name="filter" class="form-select">
                            <option value="all" <?php echo $filter === 'all' ? 'selected' : ''; ?>>All Creators</option>
                            <option value="active" <?php echo $filter === 'active' ? 'selected' : ''; ?>>Active Only</option>
                            <option value="inactive" <?php echo $filter === 'inactive' ? 'selected' : ''; ?>>Inactive Only</option>
                            <option value="vip" <?php echo $filter === 'vip' ? 'selected' : ''; ?>>VIP Creators</option>
                            <option value="approved" <?php echo $filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                            <option value="pending_approval" <?php echo $filter === 'pending_approval' ? 'selected' : ''; ?>>Pending Approval</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">&nbsp;</label>
                        <div>
                            <button type="submit" class="btn btn-primary">Apply Filters</button>
                            <a href="creators.php" class="btn btn-outline-secondary">Reset</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Creators List -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Creators List</h5>
            </div>
            <div class="card-body">
                <?php if (empty($creators)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-user-tie fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No Creators Found</h5>
                        <p class="text-muted">No creators match your current filters</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Creator</th>
                                    <th>Contact</th>
                                    <th>Account Type</th>
                                    <th>Status</th>
                                    <th>Campaigns</th>
                                    <th>Fire Points</th>
                                    <th>Earnings</th>
                                    <th>Joined</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($creators as $creator): ?>
                                    <tr>
                                        <td>
                                            <div>
                                                <strong><?php echo htmlspecialchars($creator['full_name']); ?></strong>
                                                <div class="small text-muted">ID: <?php echo $creator['id']; ?></div>
                                            </div>
                                        </td>
                                        <td>
                                            <div>
                                                <div><?php echo htmlspecialchars($creator['email']); ?></div>
                                                <div class="small text-muted"><?php echo htmlspecialchars($creator['phone'] ?? 'No phone'); ?></div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="account-type type-<?php echo $creator['account_type']; ?>">
                                                <?php echo strtoupper($creator['account_type']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if (!$creator['is_approved']): ?>
                                                <span class="creator-status status-pending">
                                                    Pending Approval
                                                </span>
                                            <?php else: ?>
                                                <span class="creator-status status-<?php echo $creator['is_active'] ? 'active' : 'inactive'; ?>">
                                                    <?php echo $creator['is_active'] ? 'Active' : 'Inactive'; ?>
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="campaign-badge">
                                                <?php echo $creator['approved_campaigns']; ?>/<?php echo $creator['total_campaigns']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-warning text-dark">
                                                <?php echo $creator['points'] ?? 0; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="text-success fw-bold">
                                                $<?php echo number_format($creator['earnings'] ?? 0, 2); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php echo date('M j, Y', strtotime($creator['created_at'])); ?>
                                        </td>
                                        <td>
                                            <div class="btn-group">
                                                <!-- View Button -->
                                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#creatorModal<?php echo $creator['id']; ?>">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                
                                                <?php if (!$creator['is_approved']): ?>
                                                    <!-- Approve Button for Pending Creators -->
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="creator_id" value="<?php echo $creator['id']; ?>">
                                                        <input type="hidden" name="action" value="approve_creator">
                                                        <button type="submit" class="btn btn-sm btn-success" 
                                                                onclick="return confirm('Approve this creator?')">
                                                            <i class="fas fa-check"></i>
                                                        </button>
                                                    </form>
                                                    
                                                    <!-- Decline Button for Pending Creators -->
                                                    <button type="button" class="btn btn-sm btn-danger" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#declineModal<?php echo $creator['id']; ?>">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <!-- Activate/Deactivate for Approved Creators -->
                                                    <?php if ($creator['is_active']): ?>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="creator_id" value="<?php echo $creator['id']; ?>">
                                                            <input type="hidden" name="action" value="deactivate">
                                                            <button type="submit" class="btn btn-sm btn-warning" 
                                                                    onclick="return confirm('Deactivate this creator?')">
                                                                <i class="fas fa-pause"></i>
                                                            </button>
                                                        </form>
                                                    <?php else: ?>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="creator_id" value="<?php echo $creator['id']; ?>">
                                                            <input type="hidden" name="action" value="activate">
                                                            <button type="submit" class="btn btn-sm btn-success" 
                                                                    onclick="return confirm('Activate this creator?')">
                                                                <i class="fas fa-play"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                    
                                                    <!-- VIP Management -->
                                                    <?php if ($creator['account_type'] === 'vip'): ?>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="creator_id" value="<?php echo $creator['id']; ?>">
                                                            <input type="hidden" name="action" value="remove_vip">
                                                            <button type="submit" class="btn btn-sm btn-outline-warning" 
                                                                    onclick="return confirm('Remove VIP status from this creator?')">
                                                                <i class="fas fa-crown"></i>
                                                            </button>
                                                        </form>
                                                    <?php else: ?>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="creator_id" value="<?php echo $creator['id']; ?>">
                                                            <input type="hidden" name="action" value="make_vip">
                                                            <button type="submit" class="btn btn-sm btn-warning" 
                                                                    onclick="return confirm('Upgrade this creator to VIP?')">
                                                                <i class="fas fa-crown"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    
                                    <!-- Creator Details Modal -->
                                    <div class="modal fade" id="creatorModal<?php echo $creator['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Creator Details</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <h6>Personal Information</h6>
                                                            <p><strong>Name:</strong> <?php echo htmlspecialchars($creator['full_name']); ?></p>
                                                            <p><strong>Email:</strong> <?php echo htmlspecialchars($creator['email']); ?></p>
                                                            <p><strong>Phone:</strong> <?php echo htmlspecialchars($creator['phone'] ?? 'Not provided'); ?></p>
                                                            <p><strong>Country:</strong> <?php echo htmlspecialchars($creator['country'] ?? 'Not set'); ?></p>
                                                            <p><strong>Bio:</strong> <?php echo htmlspecialchars($creator['bio'] ?? 'No bio'); ?></p>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <h6>Account Information</h6>
                                                            <p><strong>Account Type:</strong> 
                                                                <span class="account-type type-<?php echo $creator['account_type']; ?>">
                                                                    <?php echo strtoupper($creator['account_type']); ?>
                                                                </span>
                                                            </p>
                                                            <p><strong>Status:</strong> 
                                                                <?php if (!$creator['is_approved']): ?>
                                                                    <span class="creator-status status-pending">Pending Approval</span>
                                                                <?php else: ?>
                                                                    <span class="creator-status status-<?php echo $creator['is_active'] ? 'active' : 'inactive'; ?>">
                                                                        <?php echo $creator['is_active'] ? 'Active' : 'Inactive'; ?>
                                                                    </span>
                                                                <?php endif; ?>
                                                            </p>
                                                            <p><strong>Email Verified:</strong> 
                                                                <span class="badge bg-<?php echo $creator['email_verified'] ? 'success' : 'warning'; ?>">
                                                                    <?php echo $creator['email_verified'] ? 'Yes' : 'No'; ?>
                                                                </span>
                                                            </p>
                                                            <p><strong>Joined:</strong> <?php echo date('F j, Y', strtotime($creator['created_at'])); ?></p>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="row mt-3">
                                                        <div class="col-md-6">
                                                            <h6>Campaign Statistics</h6>
                                                            <p><strong>Total Campaigns:</strong> <?php echo $creator['total_campaigns']; ?></p>
                                                            <p><strong>Approved Campaigns:</strong> <?php echo $creator['approved_campaigns']; ?></p>
                                                            <p><strong>Approval Rate:</strong> 
                                                                <?php echo $creator['total_campaigns'] > 0 ? number_format(($creator['approved_campaigns'] / $creator['total_campaigns'] * 100), 1) : 0; ?>%
                                                            </p>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <h6>Financial Information</h6>
                                                            <p><strong>Fire Points:</strong> <?php echo $creator['points'] ?? 0; ?></p>
                                                            <p><strong>Earnings:</strong> $<?php echo number_format($creator['earnings'] ?? 0, 2); ?></p>
                                                            <?php if ($creator['account_type'] === 'trial' && $creator['trial_expires']): ?>
                                                                <p><strong>Trial Expires:</strong> <?php echo date('F j, Y', strtotime($creator['trial_expires'])); ?></p>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Decline Creator Modal -->
                                    <div class="modal fade" id="declineModal<?php echo $creator['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Decline Creator</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="creator_id" value="<?php echo $creator['id']; ?>">
                                                        <input type="hidden" name="action" value="decline_creator">
                                                        <div class="mb-3">
                                                            <label class="form-label">Reason for Decline</label>
                                                            <textarea name="feedback" class="form-control" rows="4" 
                                                                      placeholder="Provide reason for declining this creator..."
                                                                      required></textarea>
                                                        </div>
                                                        <div class="alert alert-warning">
                                                            <i class="fas fa-exclamation-triangle me-2"></i>
                                                            This action cannot be undone. The creator will need to reapply.
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" class="btn btn-danger">
                                                            <i class="fas fa-times me-1"></i>Decline Creator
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