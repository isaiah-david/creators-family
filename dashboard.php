<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Redirect if not logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];
$user_data = getUserData($user_id);
$points_data = getUserPoints($user_id);

// Redirect to appropriate dashboard based on user type
if ($user_type === 'creator') {
    redirect('creator/dashboard.php');
} elseif ($user_type === 'user') {
    redirect('user/dashboard.php');
} else {
    // Admin or other types
    if (isAdmin()) {
        redirect('admin/index.php');
    }
}
?>