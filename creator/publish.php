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

// Check if user can submit content
if (!canSubmitContent($user_id)) {
    $_SESSION['error'] = 'You cannot submit campaigns at this time. Please complete your tasks or check your account status.';
    redirect('dashboard.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $platform = $_POST['platform'];
    $link = trim($_POST['link']);
    $engagement_type = $_POST['engagement_type'];
    $reach_target = intval($_POST['reach_target']);
    $engagement_target = intval($_POST['engagement_target']);
    $campaign_title = trim($_POST['campaign_title']);
    $description = trim($_POST['description']);
    
    // Basic validation
    if (empty($platform) || empty($link) || empty($engagement_type) || empty($campaign_title)) {
        $error = 'Please fill in all required fields';
    } elseif (!filter_var($link, FILTER_VALIDATE_URL)) {
        $error = 'Please enter a valid URL';
    } else {
        // Generate preview data (in real app, fetch from API)
        $preview_data = json_encode([
            'title' => $campaign_title,
            'description' => $description,
            'image' => 'https://via.placeholder.com/300x200',
            'type' => 'video'
        ]);
        
        $content_type = 'video';
        
        // Insert campaign
        $stmt = $pdo->prepare("INSERT INTO content (creator_id, platform, link, content_type, engagement_type, reach_target, engagement_target, preview_data, campaign_title, description) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        if ($stmt->execute([$user_id, $platform, $link, $content_type, $engagement_type, $reach_target, $engagement_target, $preview_data, $campaign_title, $description])) {
            $success = 'Campaign submitted successfully! It is now pending admin approval.';
        } else {
            $error = 'Failed to submit campaign. Please try again.';
        }
    }
}

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Campaign - <?php echo SITE_NAME; ?></title>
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

        .campaign-form {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .preview-card {
            border: 2px dashed #dee2e6;
            border-radius: 10px;
            padding: 20px;
            min-height: 300px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
        }
        
        .preview-card.has-preview {
            border: 1px solid #dee2e6;
            text-align: left;
        }
        
        .preview-image {
            max-width: 100%;
            border-radius: 8px;
            margin-bottom: 15px;
        }
        
        .platform-option {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .platform-option.active {
            border-color: #4361ee;
            background: rgba(67, 97, 238, 0.1);
        }
        
        .platform-option i {
            font-size: 2rem;
            margin-bottom: 10px;
        }

        /* Platform-specific colors */
        .text-instagram { color: #E4405F; }
        .text-youtube { color: #FF0000; }
        .text-tiktok { color: #000000; }
        .text-twitter { color: #1DA1F2; }
        .text-facebook { color: #1877F2; }

        .bg-instagram { background-color: #E4405F; }
        .bg-youtube { background-color: #FF0000; }
        .bg-tiktok { background-color: #000000; }
        .bg-twitter { background-color: #1DA1F2; }
        .bg-facebook { background-color: #1877F2; }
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
                <h2>Create New Campaign</h2>
                <p class="text-muted mb-0">Launch your advertising campaign across multiple platforms</p>
            </div>
            <a href="content.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>My Campaigns
            </a>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST" class="campaign-form">
            <div class="row">
                <div class="col-md-8">
                    <!-- Campaign Details -->
                    <div class="mb-4">
                        <h4 class="mb-3">Campaign Details</h4>
                        
                        <div class="mb-3">
                            <label for="campaign_title" class="form-label">Campaign Title *</label>
                            <input type="text" class="form-control" id="campaign_title" name="campaign_title" placeholder="Enter a descriptive title for your campaign" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Campaign Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3" placeholder="Describe your campaign goals and target audience"></textarea>
                        </div>
                    </div>
                    
                    <!-- Platform Selection -->
                    <div class="mb-4">
                        <h4 class="mb-3">Platform Selection</h4>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <div class="platform-option" data-platform="youtube">
                                    <i class="fab fa-youtube text-danger"></i>
                                    <div>YouTube</div>
                                    <small class="text-muted">Video content</small>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="platform-option" data-platform="facebook">
                                    <i class="fab fa-facebook text-primary"></i>
                                    <div>Facebook</div>
                                    <small class="text-muted">Posts & pages</small>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="platform-option" data-platform="tiktok">
                                    <i class="fab fa-tiktok text-dark"></i>
                                    <div>TikTok</div>
                                    <small class="text-muted">Short videos</small>
                                </div>
                            </div>
                        </div>
                        <input type="hidden" name="platform" id="selectedPlatform" required>
                    </div>
                    
                    <!-- Content Details -->
                    <div class="mb-4">
                        <h4 class="mb-3">Content Details</h4>
                        
                        <div class="mb-3">
                            <label for="link" class="form-label">Content URL *</label>
                            <input type="url" class="form-control" id="link" name="link" placeholder="https://..." required>
                            <div class="form-text">Enter the full URL to your content</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="engagement_type" class="form-label">Engagement Type *</label>
                            <select class="form-select" id="engagement_type" name="engagement_type" required>
                                <option value="">Select engagement type</option>
                                <option value="likes">Likes</option>
                                <option value="comments">Comments</option>
                                <option value="shares">Shares</option>
                                <option value="follows">Follows/Subscribers</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Campaign Goals -->
                    <div class="mb-4">
                        <h4 class="mb-3">Campaign Goals</h4>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="reach_target" class="form-label">Reach Target</label>
                                    <input type="number" class="form-control" id="reach_target" name="reach_target" min="1" value="1000">
                                    <div class="form-text">Estimated number of people to reach</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="engagement_target" class="form-label">Engagement Target</label>
                                    <input type="number" class="form-control" id="engagement_target" name="engagement_target" min="1" value="100">
                                    <div class="form-text">Number of engagements needed</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Preview Section -->
                <div class="col-md-4">
                    <div class="sticky-top" style="top: 20px;">
                        <h4 class="mb-3">Content Preview</h4>
                        <div class="preview-card" id="previewCard">
                            <div id="previewPlaceholder">
                                <i class="fas fa-link fa-3x text-muted mb-3"></i>
                                <p class="text-muted text-center">Preview will appear here after entering campaign details</p>
                            </div>
                            <div id="previewContent" style="display: none;">
                                <img src="" class="preview-image" id="previewImage">
                                <h5 id="previewTitle"></h5>
                                <p id="previewDescription" class="text-muted small"></p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="badge bg-secondary" id="previewPlatform"></span>
                                    <span class="badge bg-primary" id="previewEngagement"></span>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Campaign Summary -->
                        <div class="mt-4 p-3 bg-light rounded">
                            <h6>Campaign Summary</h6>
                            <div class="small">
                                <div class="d-flex justify-content-between">
                                    <span>Platform:</span>
                                    <span id="summaryPlatform" class="fw-bold">-</span>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span>Engagement:</span>
                                    <span id="summaryEngagement" class="fw-bold">-</span>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span>Reach Target:</span>
                                    <span id="summaryReach" class="fw-bold">-</span>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span>Engagement Target:</span>
                                    <span id="summaryEngagementTarget" class="fw-bold">-</span>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Submit Button -->
                        <button type="submit" class="btn btn-primary btn-lg w-100 mt-3">
                            <i class="fas fa-rocket me-2"></i>Launch Campaign
                        </button>
                        
                        <div class="text-center mt-2">
                            <small class="text-muted">
                                <i class="fas fa-info-circle me-1"></i>
                                Campaigns require admin approval
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Platform selection
        document.querySelectorAll('.platform-option').forEach(option => {
            option.addEventListener('click', function() {
                document.querySelectorAll('.platform-option').forEach(opt => opt.classList.remove('active'));
                this.classList.add('active');
                document.getElementById('selectedPlatform').value = this.getAttribute('data-platform');
                updatePreview();
                updateSummary();
            });
        });
        
        // Update preview and summary when form changes
        document.getElementById('campaign_title').addEventListener('input', updatePreview);
        document.getElementById('description').addEventListener('input', updatePreview);
        document.getElementById('engagement_type').addEventListener('change', updatePreview);
        document.getElementById('reach_target').addEventListener('input', updateSummary);
        document.getElementById('engagement_target').addEventListener('input', updateSummary);
        
        function updatePreview() {
            const title = document.getElementById('campaign_title').value;
            const description = document.getElementById('description').value;
            const engagement = document.getElementById('engagement_type').value;
            const platform = document.getElementById('selectedPlatform').value;
            
            if (title) {
                document.getElementById('previewTitle').textContent = title;
                document.getElementById('previewDescription').textContent = description || 'No description provided';
                document.getElementById('previewPlatform').textContent = platform ? platform.charAt(0).toUpperCase() + platform.slice(1) : 'Platform';
                document.getElementById('previewEngagement').textContent = engagement ? engagement.charAt(0).toUpperCase() + engagement.slice(1) : 'Engagement';
                
                document.getElementById('previewPlaceholder').style.display = 'none';
                document.getElementById('previewContent').style.display = 'block';
                document.getElementById('previewCard').classList.add('has-preview');
            } else {
                document.getElementById('previewPlaceholder').style.display = 'flex';
                document.getElementById('previewContent').style.display = 'none';
                document.getElementById('previewCard').classList.remove('has-preview');
            }
        }
        
        function updateSummary() {
            const platform = document.getElementById('selectedPlatform').value;
            const engagement = document.getElementById('engagement_type').value;
            const reach = document.getElementById('reach_target').value;
            const engagementTarget = document.getElementById('engagement_target').value;
            
            document.getElementById('summaryPlatform').textContent = platform || '-';
            document.getElementById('summaryEngagement').textContent = engagement ? engagement.charAt(0).toUpperCase() + engagement.slice(1) : '-';
            document.getElementById('summaryReach').textContent = reach || '0';
            document.getElementById('summaryEngagementTarget').textContent = engagementTarget || '0';
        }
        
        // Initialize
        updateSummary();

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