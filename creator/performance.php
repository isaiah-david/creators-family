<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Redirect if not logged in or not a creator
if (!isLoggedIn() || $_SESSION['user_type'] !== 'creator') {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$user_data = getUserData($user_id);

// Get performance data
$stmt = $pdo->prepare("
    SELECT 
        c.platform,
        COUNT(c.id) as total_campaigns,
        SUM(c.engagement_target) as total_engagement_target,
        SUM(t.completed_tasks) as total_completed_tasks,
        AVG(CASE WHEN t.completed_tasks > 0 THEN (t.completed_tasks / c.engagement_target) * 100 ELSE 0 END) as avg_completion_rate
    FROM content c
    LEFT JOIN (
        SELECT content_id, COUNT(*) as completed_tasks 
        FROM tasks 
        WHERE status = 'approved' 
        GROUP BY content_id
    ) t ON c.id = t.content_id
    WHERE c.creator_id = ? AND c.status = 'approved'
    GROUP BY c.platform
");
$stmt->execute([$user_id]);
$platform_performance = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent campaign performance - FIXED: Using platform and content_type to generate a title
$stmt = $pdo->prepare("
    SELECT 
        c.id,
        c.platform,
        c.content_type,
        c.engagement_type,
        c.engagement_target,
        c.link,
        COUNT(t.id) as completed_tasks,
        (COUNT(t.id) / c.engagement_target * 100) as completion_rate
    FROM content c
    LEFT JOIN tasks t ON c.id = t.content_id AND t.status = 'approved'
    WHERE c.creator_id = ? AND c.status = 'approved'
    GROUP BY c.id
    ORDER BY c.created_at DESC
    LIMIT 10
");
$stmt->execute([$user_id]);
$campaign_performance = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Function to generate campaign title from available data
function generateCampaignTitle($campaign) {
    $platform = ucfirst($campaign['platform']);
    $contentType = ucfirst($campaign['content_type']);
    $engagementType = ucfirst($campaign['engagement_type']);
    
    return "{$platform} {$contentType} - {$engagementType}";
}

// Function to get domain from URL for display
function getDomainFromUrl($url) {
    $parsed = parse_url($url);
    if (isset($parsed['host'])) {
        return $parsed['host'];
    }
    return 'External Link';
}

// Calculate overall metrics
$total_campaigns = count($campaign_performance);
$total_engagement = array_sum(array_column($platform_performance, 'total_completed_tasks'));
$avg_completion_rate = $total_campaigns > 0 ? array_sum(array_column($campaign_performance, 'completion_rate')) / $total_campaigns : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Performance - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
                .sidebar {
            background: var(--primary);
            color: white;
            min-height: 100vh;
            padding: 0;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }
        
        .sidebar .nav-link {
            color: white;
            padding: 12px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            transition: all 0.3s;
        }
        
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background: var(--secondary);
            padding-left: 25px;
        }
        
        .sidebar .nav-link i {
            width: 20px;
            margin-right: 10px;
        }
        .performance-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 25px;
        }
        
        .metric-large {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .platform-performance {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
        }
        
        .performance-bar {
            height: 8px;
            border-radius: 4px;
            background: #e9ecef;
            margin: 10px 0;
        }
        
        .performance-fill {
            height: 100%;
            border-radius: 4px;
        }
        
        .youtube-fill { background: #ff0000; }
        .facebook-fill { background: #1877f2; }
        .tiktok-fill { background: #000000; }
        .instagram-fill { background: #e4405f; }
        .twitter-fill { background: #1da1f2; }
        
        .campaign-link {
            font-size: 0.8rem;
            color: #6c757d;
            max-width: 150px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar" style="background: #4361ee; color: white; min-height: 100vh; padding: 0;">
                <div class="p-3 text-center">
                    <img src="../assets/images/logo.png" alt="Creators Family" height="40" class="mb-2">
                    <h5 class="mb-0">Creators Family</h5>
                    <small class="text-light">Creator Portal</small>
                </div>
<?php include 'sidebar.php'; ?>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 ml-sm-auto p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2>Campaign Performance</h2>
                        <p class="text-muted mb-0">Track and analyze your campaign performance metrics</p>
                    </div>
                    <div class="badge bg-success fs-6">
                        <i class="fas fa-chart-line me-1"></i>Performance Insights
                    </div>
                </div>
                
                <!-- Performance Overview -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="performance-card text-center">
                            <div class="metric-large text-primary"><?php echo $total_campaigns; ?></div>
                            <div class="text-muted">Active Campaigns</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="performance-card text-center">
                            <div class="metric-large text-success"><?php echo number_format($total_engagement); ?></div>
                            <div class="text-muted">Total Engagements</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="performance-card text-center">
                            <div class="metric-large text-warning"><?php echo number_format($avg_completion_rate, 1); ?>%</div>
                            <div class="text-muted">Avg Completion Rate</div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <!-- Platform Performance -->
                    <div class="col-md-6">
                        <div class="performance-card">
                            <h4 class="mb-4">Platform Performance</h4>
                            
                            <?php if (empty($platform_performance)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-chart-pie fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">No Performance Data</h5>
                                    <p class="text-muted">Launch campaigns to see performance metrics</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($platform_performance as $platform): ?>
                                    <div class="platform-performance">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="fw-bold">
                                                <i class="fab fa-<?php echo $platform['platform']; ?> me-2 text-<?php echo $platform['platform']; ?>"></i>
                                                <?php echo ucfirst($platform['platform']); ?>
                                            </span>
                                            <span class="text-muted">
                                                <?php echo $platform['total_completed_tasks'] ?? 0; ?>/<?php echo $platform['total_engagement_target'] ?? 0; ?>
                                            </span>
                                        </div>
                                        
                                        <div class="performance-bar">
                                            <div class="performance-fill <?php echo $platform['platform']; ?>-fill" 
                                                 style="width: <?php echo $platform['total_engagement_target'] > 0 ? min(($platform['total_completed_tasks'] / $platform['total_engagement_target'] * 100), 100) : 0; ?>%">
                                            </div>
                                        </div>
                                        
                                        <div class="d-flex justify-content-between align-items-center">
                                            <small class="text-muted">
                                                <?php echo $platform['total_campaigns']; ?> campaigns
                                            </small>
                                            <small class="fw-bold">
                                                <?php echo number_format($platform['avg_completion_rate'] ?? 0, 1); ?>% completion
                                            </small>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Campaign Performance -->
                    <div class="col-md-6">
                        <div class="performance-card">
                            <h4 class="mb-4">Recent Campaign Performance</h4>
                            
                            <?php if (empty($campaign_performance)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-bullhorn fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">No campaign performance data available</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Campaign</th>
                                                <th>Platform</th>
                                                <th>Progress</th>
                                                <th>Rate</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($campaign_performance as $campaign): ?>
                                                <tr>
                                                    <td>
                                                        <div>
                                                            <strong class="small"><?php echo htmlspecialchars(generateCampaignTitle($campaign)); ?></strong>
                                                            <div class="text-muted campaign-link" title="<?php echo htmlspecialchars($campaign['link']); ?>">
                                                                <i class="fas fa-link me-1"></i><?php echo htmlspecialchars(getDomainFromUrl($campaign['link'])); ?>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <i class="fab fa-<?php echo $campaign['platform']; ?> text-<?php echo $campaign['platform']; ?>"></i>
                                                    </td>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="progress flex-grow-1 me-2" style="height: 6px;">
                                                                <div class="progress-bar bg-success" 
                                                                     style="width: <?php echo min($campaign['completion_rate'], 100); ?>%">
                                                                </div>
                                                            </div>
                                                            <small class="text-muted" style="font-size: 0.7rem;">
                                                                <?php echo number_format($campaign['completion_rate'], 0); ?>%
                                                            </small>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-<?php echo $campaign['completion_rate'] >= 80 ? 'success' : ($campaign['completion_rate'] >= 50 ? 'warning' : 'danger'); ?>">
                                                            <?php echo $campaign['completed_tasks']; ?>/<?php echo $campaign['engagement_target']; ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Performance Tips -->
                        <div class="performance-card">
                            <h5 class="mb-3">Performance Tips</h5>
                            <div class="mb-3">
                                <h6><i class="fas fa-lightbulb text-warning me-2"></i>Optimize Posting Times</h6>
                                <p class="small text-muted">Post during peak engagement hours for better results</p>
                            </div>
                            <div class="mb-3">
                                <h6><i class="fas fa-video text-primary me-2"></i>Use Video Content</h6>
                                <p class="small text-muted">Video content typically gets 3x more engagement</p>
                            </div>
                            <div class="mb-3">
                                <h6><i class="fas fa-hashtag text-info me-2"></i>Strategic Hashtags</h6>
                                <p class="small text-muted">Use relevant hashtags to increase discoverability</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>