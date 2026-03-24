<?php
/**
 * AJAX Handler for Academics Data Management
 */

ob_start();
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/core/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/permission_check.php';
ob_clean();

header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit;
}

$pdo = getDatabaseConnection();
$action = $_GET['action'] ?? $_POST['action'] ?? '';
$type = $_GET['type'] ?? $_POST['type'] ?? '';

// Table mapping
$tables = [
    'testimonials' => 'college_testimonials',
    'facilities' => 'college_facilities',
    'affiliations' => 'college_affiliations',
    'faqs' => 'college_faqs',
    'notices' => 'college_notices',
    'downloads' => 'college_downloads',
    'news' => 'college_news',
    'events' => 'college_events'
];

if (!isset($tables[$type])) {
    echo json_encode(['success' => false, 'message' => 'Invalid type']);
    exit;
}

$table = $tables[$type];

try {
    switch ($action) {
        case 'list':
            $stmt = $pdo->query("SELECT * FROM $table ORDER BY display_order ASC, id DESC");
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'items' => $items]);
            break;

        case 'get':
            $id = $_GET['id'] ?? 0;
            $stmt = $pdo->prepare("SELECT * FROM $table WHERE id = ?");
            $stmt->execute([$id]);
            $item = $stmt->fetch(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'item' => $item]);
            break;

        case 'save':
            $data = json_decode(file_get_contents('php://input'), true);
            $id = $data['id'] ?? 0;
            
            // Remove id from data
            unset($data['id'], $data['action'], $data['type']);
            
            if ($id > 0) {
                // Update
                $sets = [];
                foreach ($data as $key => $val) {
                    $sets[] = "$key = :$key";
                }
                $sql = "UPDATE $table SET " . implode(', ', $sets) . " WHERE id = :id";
                $data['id'] = $id;
                $stmt = $pdo->prepare($sql);
                $stmt->execute($data);
            } else {
                // Insert
                $keys = array_keys($data);
                $sql = "INSERT INTO $table (" . implode(', ', $keys) . ") VALUES (:" . implode(', :', $keys) . ")";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($data);
            }
            
            echo json_encode(['success' => true, 'message' => 'Saved successfully']);
            break;

        case 'delete':
            $data = json_decode(file_get_contents('php://input'), true);
            $id = $data['id'] ?? 0;
            $stmt = $pdo->prepare("DELETE FROM $table WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true, 'message' => 'Deleted successfully']);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
