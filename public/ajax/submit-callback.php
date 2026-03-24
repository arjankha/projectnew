<?php
/**
 * AJAX Handler for Contact Enquiry Form
 * Saves to contact_enquiries table (Support Centre module)
 */
header('Content-Type: application/json');

// Include initial setup
include_once '../includes/initial.php';

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method';
    echo json_encode($response);
    exit;
}

// Get POST data
$name = trim($_POST['name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$email = trim($_POST['email'] ?? '');
$department_id = null; // Department field removed from contact form
$preferred_time = trim($_POST['preferred_time'] ?? '');
$message = trim($_POST['message'] ?? '');

// Validate required fields
if (empty($name)) {
    $response['message'] = 'Please enter your name.';
    echo json_encode($response);
    exit;
}

if (empty($phone)) {
    $response['message'] = 'Please enter your phone number.';
    echo json_encode($response);
    exit;
}

// Validate phone format (basic)
if (!preg_match('/^[\d\s\+\-\(\)]{7,20}$/', $phone)) {
    $response['message'] = 'Please enter a valid phone number.';
    echo json_encode($response);
    exit;
}

// Validate email if provided
if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $response['message'] = 'Please enter a valid email address.';
    echo json_encode($response);
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    $stmt = $pdo->prepare("
        INSERT INTO contact_enquiries (name, phone, email, department_id, preferred_time, message, status, created_at)
        VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())
    ");
    
    $stmt->execute([
        $name,
        $phone,
        $email ?: null,
        $department_id,
        $preferred_time ?: null,
        $message ?: null
    ]);
    
    $response['success'] = true;
    $response['message'] = 'Thank you! Your enquiry has been submitted. Our support team will contact you shortly.';
    
} catch (PDOException $e) {
    error_log('Contact enquiry error: ' . $e->getMessage());
    $response['message'] = 'An error occurred. Please try again later.';
}

echo json_encode($response);
