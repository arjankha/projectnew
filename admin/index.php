<?php
/**
 * Admin Index - Redirect to login or dashboard
 */
session_start();
require_once '../config/config.php';

// If already logged in, redirect to dashboard
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']) {
    header('Location: ' . url('admin/dashboard.php'));
    exit;
}

// Not logged in, redirect to login page
header('Location: ' . url('auth/login.php'));
exit;
