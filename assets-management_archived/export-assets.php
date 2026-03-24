<?php
/**
 * Export Assets to CSV
 * Uses unified products & product_items tables
 */
session_start();
require_once '../config/config.php';

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    die('Unauthorized');
}

// Get filters from query
$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';
$type_filter = $_GET['type'] ?? ''; // medical, it, fixed_asset
$status_filter = $_GET['status'] ?? '';
$department_filter = $_GET['department'] ?? '';

try {
    $pdo = getDatabaseConnection();

    $where_conditions = ["pi.deleted_at IS NULL"];
    $params = [];

    if (!empty($search)) {
        $where_conditions[] = "(pi.item_code LIKE ? OR pi.name LIKE ? OR pi.serial_number LIKE ? OR p.name LIKE ?)";
        $like = '%' . $search . '%';
        $params = array_merge($params, [$like, $like, $like, $like]);
    }
    
    if (!empty($category_filter)) {
        $where_conditions[] = "p.category_id = ?";
        $params[] = $category_filter;
    }
    
    // Type filter (medical, it, fixed_asset)
    if ($type_filter === 'medical') {
        $where_conditions[] = "pi.is_medical = 1";
    } elseif ($type_filter === 'it') {
        $where_conditions[] = "pi.is_it = 1";
    } elseif ($type_filter === 'fixed_asset') {
        $where_conditions[] = "(pi.is_fixed_asset = 1 AND pi.is_medical = 0 AND pi.is_it = 0)";
    }
    
    if (!empty($status_filter)) {
        $where_conditions[] = "pi.status = ?";
        $params[] = $status_filter;
    }
    
    if (!empty($department_filter)) {
        $where_conditions[] = "pi.department_id = ?";
        $params[] = $department_filter;
    }

    $where_clause = implode(' AND ', $where_conditions);

    $stmt = $pdo->prepare("
        SELECT 
            pi.item_code,
            pi.name AS item_name,
            p.name AS product_name,
            pi.serial_number,
            pc.name AS category,
            CASE 
                WHEN pi.is_medical = 1 THEN 'Medical'
                WHEN pi.is_it = 1 THEN 'IT'
                ELSE 'General'
            END AS asset_type,
            pi.status,
            pi.condition_status,
            pi.working_status,
            d.name AS department_name,
            pi.location,
            pi.purchase_price,
            pi.purchase_date,
            pi.warranty_end_date,
            pi.calibration_due_date,
            pi.ip_address,
            pi.mac_address,
            pi.hostname,
            pi.amc_status,
            pi.amc_end_date,
            pi.created_at
        FROM product_items pi
        LEFT JOIN products p ON pi.product_id = p.id
        LEFT JOIN product_categories pc ON p.category_id = pc.id
        LEFT JOIN departments d ON pi.department_id = d.id
        WHERE $where_clause
        ORDER BY pi.created_at DESC
    ");
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch(Exception $e) {
    die('Database error: ' . $e->getMessage());
}

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="assets_' . date('Ymd_His') . '.csv"');

$out = fopen('php://output', 'w');

// Header row
fputcsv($out, [
    'Item Code', 
    'Item Name', 
    'Product Name', 
    'Serial Number', 
    'Category', 
    'Asset Type',
    'Status', 
    'Condition', 
    'Working Status',
    'Department', 
    'Location', 
    'Purchase Price',
    'Purchase Date', 
    'Warranty Expiry',
    'Calibration Due',
    'IP Address',
    'MAC Address',
    'Hostname',
    'AMC Status',
    'AMC End Date',
    'Created At'
]);

foreach($rows as $r) {
    fputcsv($out, [
        $r['item_code'],
        $r['item_name'],
        $r['product_name'],
        $r['serial_number'],
        $r['category'],
        $r['asset_type'],
        $r['status'],
        $r['condition_status'],
        $r['working_status'],
        $r['department_name'],
        $r['location'],
        $r['purchase_price'],
        $r['purchase_date'],
        $r['warranty_end_date'],
        $r['calibration_due_date'],
        $r['ip_address'],
        $r['mac_address'],
        $r['hostname'],
        $r['amc_status'],
        $r['amc_end_date'],
        $r['created_at']
    ]);
}

fclose($out);
exit;
