<?php
// This file contains additional authentication helpers
// You can extend this based on your needs

function requireLogin() {
    if (!isLoggedIn()) {
        redirect('login.php');
    }
}

function requireCreator() {
    requireLogin();
    if ($_SESSION['user_type'] !== 'creator') {
        redirect('dashboard.php');
    }
}

function requireUser() {
    requireLogin();
    if ($_SESSION['user_type'] !== 'user') {
        redirect('dashboard.php');
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        redirect('dashboard.php');
    }
}
?>