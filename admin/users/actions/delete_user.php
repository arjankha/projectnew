<?php
session_start();
require_once '../../../config/config.php';

// Set content type to JSON
header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = getDatabaseConnection();
        $input = json_decode(file_get_contents('php://input'), true);
        $user_id = (int)($input['id'] ?? 0);
        
        if (!$user_id) {
            throw new Exception('User ID is required');
        }
        
        // Don't allow deleting admin user
        if ($user_id == 1) {
            throw new Exception('Cannot delete the admin user');
        }
        
        // Don't allow users to delete themselves
        if ($user_id == ($_SESSION['user_id'] ?? 0)) {
            throw new Exception('You cannot delete your own account');
        }
        
        // Get user data before deletion for logging
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user_data = $stmt->fetch();
        
        if (!$user_data) {
            throw new Exception('User not found');
        }
        
        // Check if user has any associated records that would prevent deletion
        // You can add more checks here based on your business rules
        
        // Delete user
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $result = $stmt->execute([$user_id]);
        
        if (!$result) {
            throw new Exception('Failed to delete user');
        }
        
        // Log the action
        $log_stmt = $pdo->prepare("
            INSERT INTO audit_logs (user_id, action, table_name, record_id, old_values, ip_address, user_agent, created_at) 
            VALUES (?, 'DELETE', 'users', ?, ?, ?, ?, NOW())
        ");
        
        $log_stmt->execute([
            $_SESSION['user_id'] ?? 1,
            $user_id,
            json_encode($user_data),
            $_SERVER['REMOTE_ADDR'] ?? '',
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
        
        echo json_encode(['success' => true, 'message' => 'User deleted successfully']);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>