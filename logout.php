<?php
/**
 * OMNHS Form 137 System - Admin Logout
 */

require_once 'config.php';
require_once 'functions.php';

// Log the admin action before destroying session
if (isAdminLoggedIn()) {
    logAdminAction($_SESSION['admin_id'], 'logout', 'User logged out');
}

// Destroy session
session_destroy();

// Redirect to login page
redirect('login.php');
?>