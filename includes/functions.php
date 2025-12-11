<?php
require_once 'config.php';

// Function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Function to redirect users
function redirect($url) {
    header("Location: $url");
    exit();
}

// Function to get user data
function getUserData($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Function to check if user is admin
function isAdmin() {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
}

// Function to get user points
function getUserPoints($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT points, earnings FROM user_points WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result ? $result : ['points' => 0, 'earnings' => 0.00];
}

// Function to update user points
function updateUserPoints($user_id, $points, $earnings = 0) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO user_points (user_id, points, earnings) VALUES (?, ?, ?) 
                           ON DUPLICATE KEY UPDATE points = points + ?, earnings = earnings + ?");
    $stmt->execute([$user_id, $points, $earnings, $points, $earnings]);
}

// Function to get platform icon
function getPlatformIcon($platform) {
    switch($platform) {
        case 'youtube': return 'fab fa-youtube';
        case 'facebook': return 'fab fa-facebook';
        case 'tiktok': return 'fab fa-tiktok';
        default: return 'fas fa-link';
    }
}

// Function to check if trial has expired
function isTrialExpired($user_id) {
    global $pdo;
    $user = getUserData($user_id);
    
    if ($user['account_type'] !== 'trial') {
        return false;
    }
    
    if (!$user['trial_expires']) {
        return true;
    }
    
    return strtotime($user['trial_expires']) < time();
}

// Function to check if user can submit content
function canSubmitContent($user_id) {
    $user = getUserData($user_id);
    
    // VIP users can always submit
    if ($user['account_type'] === 'vip') {
        return true;
    }
    
    // Check if trial expired
    if (isTrialExpired($user_id)) {
        return false;
    }
    
    // Check if user is active
    if (!$user['is_active']) {
        return false;
    }
    
    // For creators, check if they're approved
    if ($user['user_type'] === 'creator' && !$user['is_approved']) {
        return false;
    }
    
    // For regular members, check if they completed tasks
    // This would need more complex logic based on your requirements
    return true;
}

// Admin-specific functions
function requireAdmin() {
    if (!isLoggedIn() || !isAdmin()) {
        redirect('../login.php');
    }
}

function getAdminStats() {
    global $pdo;
    
    $stats = [];
    
    // User stats
    $stats['total_users'] = $pdo->query("SELECT COUNT(*) FROM users WHERE user_type = 'user'")->fetchColumn();
    $stats['active_users'] = $pdo->query("SELECT COUNT(*) FROM users WHERE user_type = 'user' AND is_active = TRUE")->fetchColumn();
    
    // Creator stats
    $stats['total_creators'] = $pdo->query("SELECT COUNT(*) FROM users WHERE user_type = 'creator'")->fetchColumn();
    $stats['approved_creators'] = $pdo->query("SELECT COUNT(*) FROM users WHERE user_type = 'creator' AND is_approved = TRUE")->fetchColumn();
    
    // Content stats
    $stats['total_content'] = $pdo->query("SELECT COUNT(*) FROM content")->fetchColumn();
    $stats['pending_content'] = $pdo->query("SELECT COUNT(*) FROM content WHERE status = 'pending'")->fetchColumn();
    
    // Task stats
    $stats['total_tasks'] = $pdo->query("SELECT COUNT(*) FROM tasks")->fetchColumn();
    $stats['pending_tasks'] = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status = 'pending'")->fetchColumn();
    
    // Payment stats
    $stats['total_revenue'] = $pdo->query("SELECT SUM(amount) FROM payments WHERE status = 'success'")->fetchColumn() / 100;
    
    return $stats;
}
?>