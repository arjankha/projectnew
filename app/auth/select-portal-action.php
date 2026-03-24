<?php
/**
 * App Portal Selection Action
 * Handles the portal selection within app folder
 */
require_once __DIR__ . "/../includes/session-init.php";
require_once '../../config/database.php';

if (!isset($_SESSION['dual_role_user']) || !isset($_GET['portal'])) {
    header('Location: login.php');
    exit;
}

$user = $_SESSION['dual_role_user'];
$portal = $_GET['portal'];

if ($portal === 'patient') {
    // Set patient session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['patient_id'] = $user['patient_db_id'];
    $_SESSION['patient_code'] = $user['patient_code'];
    
    // Get patient name
    $patientName = $user['patient_name'];
    if (empty($patientName) && !empty($user['first_name'])) {
        $patientName = trim($user['first_name'] . ' ' . ($user['last_name'] ?? ''));
    }
    $_SESSION['patient_name'] = $patientName ?: $user['full_name'] ?: 'Patient';
    $_SESSION['patient_phone'] = $user['patient_phone'] ?? $user['phone'];
    $_SESSION['user_role'] = 'patient';
    $_SESSION['role_id'] = $user['role_id'];
    
    // Clear dual role session
    unset($_SESSION['dual_role_user']);
    
    // Redirect to patient dashboard
    header('Location: ../patient/dashboard.php');
    exit;
    
} elseif ($portal === 'staff') {
    // Set staff session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['role_name'] = $user['role_name'];
    $_SESSION['user_role'] = 'staff';
    
    // Clear dual role session
    unset($_SESSION['dual_role_user']);
    
    // Check if staff dashboard exists, otherwise redirect to admin
    if (file_exists(__DIR__ . '/../staff/dashboard.php')) {
        header('Location: ../staff/dashboard.php');
    } else {
        // Fallback to admin portal if staff portal doesn't exist
        header('Location: ../../admin/dashboard.php');
    }
    exit;
    
} elseif ($portal === 'doctor') {
    // Set doctor session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['doctor_id'] = $user['doctor_id'] ?? null;
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['user_role'] = 'doctor';
    
    // Clear dual role session
    unset($_SESSION['dual_role_user']);
    
    // Check if doctor dashboard exists
    if (file_exists(__DIR__ . '/../doctor/dashboard.php')) {
        header('Location: ../doctor/dashboard.php');
    } else {
        // Fallback to admin portal
        header('Location: ../../admin/dashboard.php');
    }
    exit;
    
} else {
    header('Location: login.php');
    exit;
}
