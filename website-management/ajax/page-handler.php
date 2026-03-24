<?php
/**
 * AJAX Handler for Page Management
 * This file handles all AJAX requests for page management operations
 * It's separate from the main page to prevent HTML contamination
 */

// Start output buffering and prevent any accidental output
ob_start();

// Load only essential files without HTML output
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/core/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/permission_check.php';

// Clear any output that might have been generated
ob_clean();

// Set JSON header
header('Content-Type: application/json');

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Handle AJAX requests
if (!isset($_GET['action'])) {
    echo json_encode(['success' => false, 'message' => 'No action specified']);
    exit;
}

// Check authentication
if (!hasPermission('website.access')) {
    echo json_encode(['success' => false, 'message' => 'Permission denied']);
    exit;
}

$action = $_GET['action'];

try {
    $pdo = getDatabaseConnection();
    
    if (!$pdo) {
        echo json_encode(['success' => false, 'message' => 'Database connection failed']);
        exit;
    }

    if ($action === 'get_page' && isset($_GET['id'])) {
        $page_id = (int)$_GET['id'];
        
        if ($page_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid page ID']);
            exit;
        }
        
        $stmt = $pdo->prepare("SELECT id, title, slug, page_type, content, status, parent_id, static FROM website_pages WHERE id = ?");
        $stmt->execute([$page_id]);
        $page = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($page) {
            echo json_encode(['success' => true, 'page' => $page]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Page not found']);
        }
        
    } elseif ($action === 'get_all_pages') {
        $stmt = $pdo->prepare("SELECT id, title, slug FROM website_pages WHERE status = 'active' ORDER BY title");
        $stmt->execute();
        $pages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'pages' => $pages]);
        
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }

} catch (Exception $e) {
    error_log("Page management AJAX error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
} catch (Error $e) {
    error_log("Page management AJAX fatal error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Fatal error occurred']);
}
?>