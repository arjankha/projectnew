<?php
/**
 * Portal Selection Action
 * Handles the portal selection and sets appropriate session
 */
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['dual_role_user']) || !isset($_GET['portal'])) {
    header('Location: login.php');
    exit;
}

$user = $_SESSION['dual_role_user'];
$portal = $_GET['portal'];

if ($portal === 'staff') {
    // Set staff session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['role_id'] = $user['role_id'];
    $_SESSION['role_name'] = $user['role_name'];
    $_SESSION['department_id'] = $user['department_id'];
    $_SESSION['department_name'] = $user['department_name'];
    $_SESSION['logged_in'] = true;
    
    // Clear dual role session
    unset($_SESSION['dual_role_user']);
    
    // Redirect to admin dashboard
    header('Location: ../admin/dashboard.php');
    exit;
    
} elseif ($portal === 'patient') {
    // Set patient session
    $_SESSION['patient_id'] = $user['patient_db_id'];
    $_SESSION['patient_code'] = $user['patient_code'];
    $_SESSION['patient_name'] = $user['patient_name'];
    $_SESSION['patient_email'] = $user['email'];
    $_SESSION['patient_phone'] = $user['patient_phone'];
    $_SESSION['user_id'] = $user['id'];
    
    // Clear dual role session
    unset($_SESSION['dual_role_user']);
    
    // Redirect to patient dashboard
    header('Location: ../app/patient/dashboard.php');
    exit;
    
} else {
    header('Location: login.php');
    exit;
}
