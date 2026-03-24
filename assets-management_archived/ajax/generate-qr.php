<?php
/**
 * Generate QR Code via AJAX
 * Uses local phpqrcode library
 * Returns QR image and asset details for sticker
 */

// Prevent any HTML output
ob_start();
require_once '../../config/database.php';
ob_end_clean();

require_once '../../vendor/phpqrcode/qrlib.php';

header('Content-Type: application/json');

$item_code = $_POST['item_code'] ?? '';
$asset_id = $_POST['asset_id'] ?? '';

if (empty($item_code) && empty($asset_id)) {
    echo json_encode(['success' => false, 'error' => 'Item code or asset ID is required']);
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Get asset details
    if ($asset_id) {
        $stmt = $pdo->prepare("
            SELECT pi.*, 
                   p.name as product_name,
                   d.name as department_name, d.short_name as dept_short
            FROM product_items pi
            LEFT JOIN products p ON pi.product_id = p.id
            LEFT JOIN departments d ON pi.department_id = d.id
            WHERE pi.id = ? AND pi.deleted_at IS NULL
        ");
        $stmt->execute([$asset_id]);
    } else {
        $stmt = $pdo->prepare("
            SELECT pi.*, 
                   p.name as product_name,
                   d.name as department_name, d.short_name as dept_short
            FROM product_items pi
            LEFT JOIN products p ON pi.product_id = p.id
            LEFT JOIN departments d ON pi.department_id = d.id
            WHERE pi.item_code = ? AND pi.deleted_at IS NULL
        ");
        $stmt->execute([$item_code]);
    }
    
    $asset = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$asset) {
        throw new Exception('Asset not found');
    }
    
    $item_code = $asset['item_code'];
    
    // Generate QR code using local phpqrcode library
    ob_start();
    QRcode::png($item_code, null, QR_ECLEVEL_L, 6, 2);
    $imageData = ob_get_contents();
    ob_end_clean();
    
    if (empty($imageData)) {
        throw new Exception('Failed to generate QR code');
    }
    
    $base64Image = 'data:image/png;base64,' . base64_encode($imageData);
    
    // Determine asset type
    $asset_type = 'General';
    $type_class = 'secondary';
    if ($asset['is_medical']) {
        $asset_type = 'Medical';
        $type_class = 'danger';
    } elseif ($asset['is_it']) {
        $asset_type = 'IT';
        $type_class = 'info';
    }
    
    echo json_encode([
        'success' => true,
        'qr_image' => $base64Image,
        'item_code' => $item_code,
        'asset' => [
            'id' => $asset['id'],
            'name' => $asset['name'] ?: $asset['product_name'],
            'brand' => $asset['brand'] ?? '',
            'model' => $asset['model'] ?? '',
            'serial_number' => $asset['serial_number'] ?? '',
            'department' => $asset['department_name'] ?? 'N/A',
            'dept_short' => $asset['dept_short'] ?? '',
            'room_no' => $asset['room_no'] ?? '',
            'type' => $asset_type,
            'type_class' => $type_class,
            'is_medical' => $asset['is_medical'],
            'is_it' => $asset['is_it']
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
