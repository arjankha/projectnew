<?php
session_start();
require_once '../../config/config.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

$id = $_GET['id'] ?? null;
if (!$id || !is_numeric($id)) {
    header('Location: index.php?error=' . urlencode('Invalid patient type ID.'));
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Check if patient type exists
    $stmt = $pdo->prepare('SELECT name FROM patient_types WHERE id = ?');
    $stmt->execute([$id]);
    $patient_type = $stmt->fetch();
    
    if (!$patient_type) {
        header('Location: index.php?error=' . urlencode('Patient type not found.'));
        exit;
    }
    
    // Check if patient type is being used
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM patients WHERE patient_type_id = ?');
    $stmt->execute([$id]);
    $usage_count = $stmt->fetchColumn();
    
    if ($usage_count > 0) {
        header('Location: index.php?error=' . urlencode('Cannot delete patient type. It is being used by ' . $usage_count . ' patient(s).'));
        exit;
    }
    
    // Delete the patient type
    $stmt = $pdo->prepare('DELETE FROM patient_types WHERE id = ?');
    $stmt->execute([$id]);
    
    $success_message = 'Patient type "' . $patient_type['name'] . '" deleted successfully!';
    header('Location: index.php?success=' . urlencode($success_message));
    exit;
    
} catch (Exception $e) {
    $error_message = 'Database error: ' . $e->getMessage();
    header('Location: index.php?error=' . urlencode($error_message));
    exit;
}
?>