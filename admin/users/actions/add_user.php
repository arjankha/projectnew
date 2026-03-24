<?php
session_start();
require_once '../../../config/config.php';
require_once '../../../includes/core/auth.php';

// Check permission
if (!hasPermission('admin.access')) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

header('Content-Type: application/json');

try {
    $pdo = getDatabaseConnection();
    
    // Validate required fields
    if (empty($_POST['username'])) {
        throw new Exception('Username is required');
    }
    
    if (empty($_POST['email'])) {
        throw new Exception('Email is required');
    }
    
    if (empty($_POST['password'])) {
        throw new Exception('Password is required');
    }
    
    // Check if username already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$_POST['username']]);
    if ($stmt->fetch()) {
        throw new Exception('Username already exists');
    }
    
    // Check if email already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$_POST['email']]);
    if ($stmt->fetch()) {
        throw new Exception('Email already exists');
    }
    
    // Hash the password
    $hashedPassword = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    // Prepare user data
    $userData = [
        'username' => $_POST['username'],
        'email' => $_POST['email'],
        'password' => $hashedPassword,
        'full_name' => $_POST['full_name'] ?? null,
        'position' => $_POST['position'] ?? null,
        'department_id' => !empty($_POST['department_id']) ? $_POST['department_id'] : null,
        'is_biomedical' => isset($_POST['is_biomedical']) ? 1 : 0,
        'is_it' => isset($_POST['is_it']) ? 1 : 0,
        'is_active' => $_POST['is_active'] ?? 1
    ];
    
    // Insert user
    $stmt = $pdo->prepare("
        INSERT INTO users (username, email, password, full_name, position, department_id, is_biomedical, is_it, is_active, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $stmt->execute([
        $userData['username'],
        $userData['email'],
        $userData['password'],
        $userData['full_name'],
        $userData['position'],
        $userData['department_id'],
        $userData['is_biomedical'],
        $userData['is_it'],
        $userData['is_active']
    ]);
    
    $userId = $pdo->lastInsertId();
    
    // Assign roles if provided
    if (!empty($_POST['roles']) && is_array($_POST['roles'])) {
        $stmt = $pdo->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)");
        foreach ($_POST['roles'] as $roleId) {
            if (!empty($roleId)) {
                $stmt->execute([$userId, $roleId]);
            }
        }
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'User added successfully'
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>