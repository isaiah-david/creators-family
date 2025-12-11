<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Check if user is admin, if not redirect to login
if (!isLoggedIn() || !isAdmin()) {
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    redirect('login.php');
}

// Get admin user data
$admin_id = $_SESSION['user_id'];
$admin_data = getUserData($admin_id);

// Log admin activity (optional)
function logAdminActivity($action) {
    global $pdo, $admin_id;
    $stmt = $pdo->prepare("INSERT INTO admin_logs (admin_id, action, ip_address, user_agent) VALUES (?, ?, ?, ?)");
    $stmt->execute([$admin_id, $action, $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']]);
}

// Check if admin is still active
if (!$admin_data['is_active'] || !$admin_data['is_admin']) {
    session_destroy();
    redirect('login.php');
}
?>