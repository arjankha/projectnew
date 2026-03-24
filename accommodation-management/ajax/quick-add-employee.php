<?php
/**
 * Quick Add Employee AJAX Handler
 * Used for adding employees quickly from booking request page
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
    echo json_encode(['success' => false, 'message' => 'You do not have permission to add employees']);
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
    $position_id = !empty($_POST['position_id']) ? (int)$_POST['position_id'] : null;
    $department_id = !empty($_POST['department_id']) ? (int)$_POST['department_id'] : null;
    $hire_date = !empty($_POST['hire_date']) ? $_POST['hire_date'] : date('Y-m-d');
    
    // Build full name for display
    $full_name = trim($first_name . ' ' . $middle_name . ' ' . $last_name);
    $full_name = preg_replace('/\s+/', ' ', $full_name); // Remove extra spaces
    
    // Get position name if position_id is provided
    $position_name = '';
    if ($position_id) {
        $stmt = $pdo->prepare("SELECT position_name FROM positions WHERE id = ?");
        $stmt->execute([$position_id]);
        $position_name = $stmt->fetchColumn() ?: '';
    }
    
    // Fallback for department_id if not selected (required column)
    if (!$department_id) {
        $stmt = $pdo->query("SELECT MIN(id) FROM departments WHERE status='active'");
        $department_id = $stmt->fetchColumn();
    }
    
    if (empty($first_name) || empty($last_name) || empty($email) || empty($phone)) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all required fields (First Name, Last Name, Email, Phone)']);
        exit;
    }
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid email address']);
        exit;
    }
    
    // Check if email already exists
    $stmt = $pdo->prepare("SELECT id FROM employees WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Email address already exists']);
        exit;
    }
    
    // Generate employee ID
    $stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING(employee_id, 4) AS UNSIGNED)) as max_num FROM employees WHERE employee_id LIKE 'EMP%'");
    $max_num = $stmt->fetchColumn();
    $next_id = ($max_num ? $max_num : 0) + 1;
    $employee_id = 'EMP' . str_pad($next_id, 4, '0', STR_PAD_LEFT);
    
    // Get default role ID - use first available role since 'employee' role doesn't exist
    $stmt = $pdo->query("SELECT id FROM roles ORDER BY id LIMIT 1");
    $role_id = $stmt->fetchColumn();
    if (!$role_id) {
        echo json_encode(['success' => false, 'message' => 'No roles found in the system. Please add roles first.']);
        exit;
    }
    
    // Insert employee (date_of_birth is required, using placeholder)
    $stmt = $pdo->prepare("
        INSERT INTO employees (employee_id, first_name, middle_name, last_name, email, phone, position, position_id, department_id, hire_date, role_id, date_of_birth, gender, status, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '1990-01-01', 'other', 'active', NOW())
    ");
    $stmt->execute([
        $employee_id,
        $first_name,
        $middle_name ?: null,
        $last_name,
        $email,
        $phone,
        $position_name,
        $position_id,
        $department_id,
        $hire_date,
        $role_id
    ]);
    
    $new_id = $pdo->lastInsertId();
    
    echo json_encode([
        'success' => true,
        'message' => 'Employee added successfully',
        'id' => $new_id,
        'employee_id' => $employee_id,
        'full_name' => $full_name,
        'email' => $email,
        'position' => $position_name
    ]);
    
} catch (Exception $e) {
    error_log("Quick Add Employee Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error adding employee: ' . $e->getMessage()]);
}
