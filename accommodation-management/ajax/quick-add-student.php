<?php
/**
 * Quick Add Student AJAX Handler
 * Used for adding students quickly from booking request page
 */

// Start session first
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

// Load only what we need (avoid initial.php which does HTML output and redirects)
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/core/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access. Please log in.']);
    exit;
}

// Check permission
if (!hasPermission('accommodation.create_bookings')) {
    echo json_encode(['success' => false, 'message' => 'You do not have permission to add students']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Validate required fields
    $first_name = trim($_POST['first_name'] ?? '');
    $middle_name = trim($_POST['middle_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $program_id = !empty($_POST['program_id']) ? (int)$_POST['program_id'] : null;
    $batch_id = !empty($_POST['batch_id']) ? (int)$_POST['batch_id'] : null;
    $gender = trim($_POST['gender'] ?? '');
    $enrollment_date = !empty($_POST['enrollment_date']) ? $_POST['enrollment_date'] : date('Y-m-d');
    
    if (empty($first_name) || empty($last_name) || empty($email) || empty($phone) || empty($program_id) || empty($gender)) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all required fields']);
        exit;
    }
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid email address']);
        exit;
    }
    
    // Check if email already exists
    $stmt = $pdo->prepare("SELECT id FROM academic_students WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Email address already exists']);
        exit;
    }
    
    // Generate student ID based on program
    $stmt = $pdo->prepare("SELECT program_code FROM academic_programs WHERE id = ?");
    $stmt->execute([$program_id]);
    $program_code = $stmt->fetchColumn() ?: 'STU';
    
    // Get batch year if batch_id provided, otherwise use current year
    $batch_year = date('Y');
    if ($batch_id) {
        $stmt = $pdo->prepare("SELECT batch_name FROM academic_batches WHERE id = ?");
        $stmt->execute([$batch_id]);
        $batch_name = $stmt->fetchColumn();
        if ($batch_name) {
            $batch_year = substr($batch_name, 0, 4);
        }
    }
    
    // Get next sequence number for this program/year combination
    $stmt = $pdo->prepare("
        SELECT MAX(CAST(SUBSTRING(student_id, -4) AS UNSIGNED)) as max_num 
        FROM academic_students 
        WHERE student_id LIKE ?
    ");
    $prefix = $program_code . '-' . $batch_year . '-';
    $stmt->execute([$prefix . '%']);
    $max_num = $stmt->fetchColumn();
    $next_num = ($max_num ? $max_num : 0) + 1;
    $student_id = $prefix . str_pad($next_num, 4, '0', STR_PAD_LEFT);
    
    // Build full name
    $full_name = $first_name . ($middle_name ? ' ' . $middle_name : '') . ' ' . $last_name;
    
    // Get program name
    $stmt = $pdo->prepare("SELECT program_name FROM academic_programs WHERE id = ?");
    $stmt->execute([$program_id]);
    $program_name = $stmt->fetchColumn();
    
    // Insert student
    $stmt = $pdo->prepare("
        INSERT INTO academic_students 
        (student_id, first_name, middle_name, last_name, email, phone, program_id, batch_id, gender, enrollment_date, status, is_active, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', 1, NOW())
    ");
    $stmt->execute([
        $student_id,
        $first_name,
        $middle_name ?: null,
        $last_name,
        $email,
        $phone,
        $program_id,
        $batch_id,
        $gender,
        $enrollment_date
    ]);
    
    $new_id = $pdo->lastInsertId();
    
    echo json_encode([
        'success' => true,
        'message' => 'Student added successfully',
        'id' => $new_id,
        'student_id' => $student_id,
        'full_name' => $full_name,
        'email' => $email,
        'program_name' => $program_name
    ]);
    
} catch (Exception $e) {
    error_log("Quick Add Student Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error adding student: ' . $e->getMessage()]);
}
