<?php
/**
 * AJAX Handler for Resume Submission
 * Returns JSON response for the careers page
 */

// Set JSON header
header('Content-Type: application/json');

// Include initial setup
include_once '../includes/initial.php';
require_once __DIR__ . '/../../includes/email_helper.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$response = ['success' => false, 'message' => ''];

try {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $department = trim($_POST['department_id'] ?? '');
    $cover_message = trim($_POST['cover_message'] ?? '');
    
    // Validate required fields
    if (empty($full_name) || empty($email) || empty($phone) || empty($department)) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
        exit;
    }
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
        exit;
    }
    
    $pdo = getDatabaseConnection();
    
    // Handle CV upload
    $cv_path = null;
    if (isset($_FILES['cv_file']) && $_FILES['cv_file']['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        $file_type = $_FILES['cv_file']['type'];
        $file_size = $_FILES['cv_file']['size'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (!in_array($file_type, $allowed_types)) {
            echo json_encode(['success' => false, 'message' => 'Invalid CV file type. Please upload PDF, DOC, or DOCX files only.']);
            exit;
        }
        
        if ($file_size > $max_size) {
            echo json_encode(['success' => false, 'message' => 'CV file is too large. Maximum size is 5MB.']);
            exit;
        }
        
        $upload_dir = '../../uploads/resumes/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        $file_ext = pathinfo($_FILES['cv_file']['name'], PATHINFO_EXTENSION);
        $cv_filename = 'cv_' . time() . '_' . uniqid() . '.' . $file_ext;
        if (move_uploaded_file($_FILES['cv_file']['tmp_name'], $upload_dir . $cv_filename)) {
            $cv_path = 'uploads/resumes/' . $cv_filename;
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Please upload your CV/Resume.']);
        exit;
    }
    
    // Handle Cover Letter upload (optional)
    $cover_letter_path = null;
    if (isset($_FILES['cover_letter']) && $_FILES['cover_letter']['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        $file_type = $_FILES['cover_letter']['type'];
        $file_size = $_FILES['cover_letter']['size'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (in_array($file_type, $allowed_types) && $file_size <= $max_size) {
            $upload_dir = '../../uploads/resumes/';
            $file_ext = pathinfo($_FILES['cover_letter']['name'], PATHINFO_EXTENSION);
            $cl_filename = 'cl_' . time() . '_' . uniqid() . '.' . $file_ext;
            if (move_uploaded_file($_FILES['cover_letter']['tmp_name'], $upload_dir . $cl_filename)) {
                $cover_letter_path = 'uploads/resumes/' . $cl_filename;
            }
        }
    }
    
    // Get department ID from name
    $dept_id = null;
    if ($department !== 'other') {
        $deptStmt = $pdo->prepare("SELECT id FROM departments WHERE name = ?");
        $deptStmt->execute([$department]);
        $dept_id = $deptStmt->fetchColumn();
    }
    
    // Insert into job_applications
    $stmt = $pdo->prepare("
        INSERT INTO job_applications (vacancy_id, department_id, full_name, email, phone, cv_path, cover_letter_path, cover_message, status, created_at)
        VALUES (NULL, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
    ");
    $stmt->execute([$dept_id, $full_name, $email, $phone, $cv_path, $cover_letter_path, $cover_message]);
    
    // Get the new application ID
    $applicationId = $pdo->lastInsertId();
    
    // Get department name for email
    $deptName = $department;
    if ($dept_id) {
        $deptStmt = $pdo->prepare("SELECT name FROM departments WHERE id = ?");
        $deptStmt->execute([$dept_id]);
        $deptName = $deptStmt->fetchColumn() ?: $department;
    }
    
    // Send confirmation email to applicant
    $emailResult = sendResumeSubmissionConfirmation([
        'full_name' => $full_name,
        'email' => $email,
        'department' => $deptName,
        'application_id' => $applicationId
    ]);
    
    // Log email result but don't fail if email fails
    if (!$emailResult['success']) {
        error_log("Failed to send resume confirmation email: " . $emailResult['message']);
    }
    
    $successMessage = 'Thank you! Your resume has been submitted successfully. We will contact you if there is a suitable opportunity.';
    
    // Add email confirmation note if email was sent
    if ($emailResult['success']) {
        $successMessage .= ' A confirmation email has been sent to your email address.';
    }
    
    echo json_encode([
        'success' => true, 
        'message' => $successMessage,
        'application_id' => $applicationId
    ]);
    
} catch (Exception $e) {
    error_log('Resume submission error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while submitting your resume. Please try again.']);
}
