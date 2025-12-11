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

// Get creator's campaigns
$stmt = $pdo->prepare("
    SELECT c.*, 
           COUNT(t.id) as total_tasks,
           SUM(CASE WHEN t.status = 'completed' THEN 1 ELSE 0 END) as completed_tasks,
           SUM(CASE WHEN t.status = 'approved' THEN 1 ELSE 0 END) as approved_tasks
    FROM content c 
    LEFT JOIN tasks t ON c.id = t.content_id
    WHERE c.creator_id = ?
    GROUP BY c.id
    ORDER BY c.created_at DESC
");
$stmt->execute([$user_id]);
$campaigns = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate campaign statistics
$campaign_stats = [
    'total' => count($campaigns),
    'pending' => 0,
    'approved' => 0,
    'declined' => 0,
    'active' => 0
];

foreach ($campaigns as $campaign) {
    $campaign_stats[$campaign['status']]++;
    if ($campaign['status'] === 'approved' && $campaign['completed_tasks'] < $campaign['engagement_target']) {
        $campaign_stats['active']++;
    }
}

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Campaigns - <?php echo SITE_NAME; ?></title>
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

        .campaign-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border-left: 4px solid #4361ee;
            transition: transform 0.3s;
        }
        
        .campaign-card:hover {
            transform: translateY(-5px);
        }
        
        .campaign-status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-approved { background: #d1edff; color: #0c5460; }
        .status-declined { background: #f8d7da; color: #721c24; }
        
        .progress-sm {
            height: 6px;
        }
        
        .stats-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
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
                <h2>My Campaigns</h2>
                <p class="text-muted mb-0">Manage and track your advertising campaigns</p>
            </div>
            <a href="publish.php" class="btn btn-primary">
                <i class="fas fa-plus-circle me-2"></i>New Campaign
            </a>
        </div>
        
        <!-- Campaign Stats -->
        <div class="row mb-4">
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="h4 text-primary"><?php echo $campaign_stats['total']; ?></div>
                    <div class="text-muted">Total</div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="h4 text-warning"><?php echo $campaign_stats['pending']; ?></div>
                    <div class="text-muted">Pending</div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="h4 text-success"><?php echo $campaign_stats['approved']; ?></div>
                    <div class="text-muted">Approved</div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="h4 text-info"><?php echo $campaign_stats['active']; ?></div>
                    <div class="text-muted">Active</div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="h4 text-danger"><?php echo $campaign_stats['declined']; ?></div>
                    <div class="text-muted">Declined</div>
                </div>
            </div>
        </div>
        
        <!-- Campaigns List -->
        <div class="row">
            <?php if (empty($campaigns)): ?>
                <div class="col-12">
                    <div class="text-center py-5">
                        <i class="fas fa-bullhorn fa-3x text-muted mb-3"></i>
                        <h4 class="text-muted">No Campaigns Yet</h4>
                        <p class="text-muted">Launch your first advertising campaign to get started</p>
                        <a href="publish.php" class="btn btn-primary">
                            <i class="fas fa-rocket me-2"></i>Create First Campaign
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($campaigns as $campaign): ?>
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="campaign-card">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <span class="campaign-status status-<?php echo $campaign['status']; ?>">
                                    <?php echo ucfirst($campaign['status']); ?>
                                </span>
                                <span class="badge bg-light text-dark">
                                    <i class="fab fa-<?php echo $campaign['platform']; ?> me-1 text-<?php echo $campaign['platform']; ?>"></i>
                                    <?php echo ucfirst($campaign['platform']); ?>
                                </span>
                            </div>
                            
                            <h5 class="mb-2"><?php echo htmlspecialchars($campaign['campaign_title'] ?? 'Untitled Campaign'); ?></h5>
                            <p class="text-muted small mb-3">
                                <?php echo htmlspecialchars($campaign['description'] ?? 'No description'); ?>
                            </p>
                            
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <small class="text-muted">Progress</small>
                                    <small class="text-muted">
                                        <?php echo $campaign['completed_tasks']; ?>/<?php echo $campaign['engagement_target']; ?>
                                    </small>
                                </div>
                                <div class="progress progress-sm">
                                    <div class="progress-bar bg-success" 
                                         style="width: <?php echo $campaign['engagement_target'] > 0 ? min(($campaign['completed_tasks'] / $campaign['engagement_target'] * 100), 100) : 0; ?>%">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <small class="text-muted">Engagement</small>
                                    <div class="fw-bold"><?php echo ucfirst($campaign['engagement_type']); ?></div>
                                </div>
                                <div class="text-end">
                                    <small class="text-muted">Reach</small>
                                    <div class="fw-bold"><?php echo number_format($campaign['reach_target']); ?></div>
                                </div>
                            </div>
                            
                            <div class="campaign-actions">
                                <div class="btn-group w-100">
                                    <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#campaignModal<?php echo $campaign['id']; ?>">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <?php if ($campaign['status'] === 'pending'): ?>
                                        <button class="btn btn-outline-warning btn-sm" disabled>
                                            <i class="fas fa-clock"></i>
                                        </button>
                                    <?php else: ?>
                                        <a href="campaign-analytics.php?id=<?php echo $campaign['id']; ?>" class="btn btn-outline-success btn-sm">
                                            <i class="fas fa-chart-bar"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Campaign Modal -->
                    <div class="modal fade" id="campaignModal<?php echo $campaign['id']; ?>" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Campaign Details</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <h6>Campaign Information</h6>
                                            <p><strong>Title:</strong> <?php echo htmlspecialchars($campaign['campaign_title'] ?? 'Untitled'); ?></p>
                                            <p><strong>Platform:</strong> <?php echo ucfirst($campaign['platform']); ?></p>
                                            <p><strong>Engagement Type:</strong> <?php echo ucfirst($campaign['engagement_type']); ?></p>
                                            <p><strong>Status:</strong> 
                                                <span class="campaign-status status-<?php echo $campaign['status']; ?>">
                                                    <?php echo ucfirst($campaign['status']); ?>
                                                </span>
                                            </p>
                                        </div>
                                        <div class="col-md-6">
                                            <h6>Performance</h6>
                                            <p><strong>Reach Target:</strong> <?php echo number_format($campaign['reach_target']); ?></p>
                                            <p><strong>Engagement Target:</strong> <?php echo number_format($campaign['engagement_target']); ?></p>
                                            <p><strong>Completed Tasks:</strong> <?php echo $campaign['completed_tasks']; ?></p>
                                            <p><strong>Approval Rate:</strong> <?php echo $campaign['total_tasks'] > 0 ? number_format(($campaign['approved_tasks'] / $campaign['total_tasks'] * 100), 1) : 0; ?>%</p>
                                        </div>
                                    </div>
                                    
                                    <?php if ($campaign['description']): ?>
                                        <div class="mt-3">
                                            <h6>Description</h6>
                                            <p class="text-muted"><?php echo htmlspecialchars($campaign['description']); ?></p>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="mt-3">
                                        <h6>Content Link</h6>
                                        <a href="<?php echo $campaign['link']; ?>" target="_blank" class="text-break">
                                            <?php echo $campaign['link']; ?>
                                        </a>
                                    </div>
                                    
                                    <?php if ($campaign['admin_feedback']): ?>
                                        <div class="mt-3 p-3 bg-light rounded">
                                            <h6>Admin Feedback</h6>
                                            <p class="mb-0"><?php echo htmlspecialchars($campaign['admin_feedback']); ?></p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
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