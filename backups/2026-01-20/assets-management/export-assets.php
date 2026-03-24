<?php
session_start();
require_once '../config/config.php';

// only accessible if logged in
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    die('Unauthorized');
}

// Get filters from query
$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';
$type_filter = $_GET['type'] ?? '';
$status_filter = $_GET['status'] ?? '';
$department_filter = $_GET['department'] ?? '';
$is_it_assets_filter = $_GET['is_it_assets'] ?? '';

try {
    $pdo = getDatabaseConnection();

    $where_conditions = ["a.deleted_at IS NULL"];
    $params = [];

    if (!empty($search)) {
        $where_conditions[] = "(a.asset_tag LIKE ? OR a.name LIKE ? OR a.brand LIKE ? OR a.model LIKE ?)";
        $like = '%' . $search . '%';
        $params = array_merge($params, [$like, $like, $like, $like]);
    }
    if (!empty($category_filter)) {
        $where_conditions[] = "a.category_id = ?";
        $params[] = $category_filter;
    }
    if (!empty($type_filter)) {
        $where_conditions[] = "a.type_id = ?";
        $params[] = $type_filter;
    }
    if (!empty($status_filter)) {
        $where_conditions[] = "a.status = ?";
        $params[] = $status_filter;
    }
    if (!empty($department_filter)) {
        $where_conditions[] = "a.department_id = ?";
        $params[] = $department_filter;
    }
    // Add filter for IT assets if requested
    if ($is_it_assets_filter !== '') {
        $where_conditions[] = "a.is_it_assets = ?";
        $params[] = (int)$is_it_assets_filter; // cast to int (0/1)
    }

    $where_clause = implode(' AND ', $where_conditions);

    // Check what columns exist in the users table to build the name field
    try {
        $user_columns = $pdo->query("DESCRIBE users")->fetchAll(PDO::FETCH_COLUMN);
        $user_name_field = in_array('name', $user_columns) ? 'u.name' : 
                          (in_array('full_name', $user_columns) ? 'u.full_name' : 
                          (in_array('username', $user_columns) ? 'u.username' : 
                          (in_array('first_name', $user_columns) ? "CONCAT(u.first_name, ' ', COALESCE(u.last_name, ''))" : "''")));
    } catch (Exception $e) {
        // Fallback if users table can't be described
        $user_name_field = "''";
    }

    $stmt = $pdo->prepare("SELECT a.asset_tag, a.name, a.brand, a.model, a.serial_number,
                                ac.name AS category, at.name AS type, a.status, a.condition_status,
                                d.name AS department_name, a.room_no, a.location,
                                $user_name_field AS assigned_to_name,
                                a.purchase_date, a.warranty_expiry, a.created_at
                           FROM assets a
                           LEFT JOIN asset_categories ac ON a.category_id = ac.id
                           LEFT JOIN asset_types at ON a.type_id = at.id
                           LEFT JOIN departments d ON a.department_id = d.id AND d.type='department'
                           LEFT JOIN users u ON a.assigned_to = u.id
                           WHERE $where_clause
                           ORDER BY a.created_at DESC");
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch(Exception $e) {
    die('Database error: '.$e->getMessage());
}

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="assets_'.date('Ymd_His').'.csv"');

$out = fopen('php://output', 'w');
// header row
fputcsv($out, ['Asset Tag', 'Name', 'Brand', 'Model', 'Serial', 'Category', 'Type', 'Status', 'Condition', 'Department', 'Room No', 'Location', 'Assigned To', 'Purchase Date', 'Warranty Expiry', 'Created At']);
foreach($rows as $r) {
    fputcsv($out, [
        $r['asset_tag'],
        $r['name'],
        $r['brand'],
        $r['model'],
        $r['serial_number'],
        $r['category'],
        $r['type'],
        $r['status'],
        $r['condition_status'],
        $r['department_name'],
        $r['room_no'],
        $r['location'],
        $r['assigned_to_name'],
        $r['purchase_date'],
        $r['warranty_expiry'],
        $r['created_at']
    ]);
}
fclose($out);
exit; 