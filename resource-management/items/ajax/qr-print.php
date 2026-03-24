<?php
/**
 * QR Print Page - Simple standalone page to view/print asset QR sticker
 */
require_once '../../../config/database.php';
require_once '../../../vendor/phpqrcode/qrlib.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$ids = isset($_GET['ids']) ? array_filter(array_map('intval', explode(',', $_GET['ids']))) : [];

// If single ID
if ($id > 0) {
    $ids = [$id];
}

if (empty($ids)) {
    die('No asset ID provided');
}

$pdo = getDatabaseConnection();
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$stmt = $pdo->prepare("
    SELECT pi.id, pi.item_code, pi.serial_number, pi.barcode_printed,
           p.name as product_name, p.model, pb.name as brand_name
    FROM product_items pi
    LEFT JOIN products p ON pi.product_id = p.id
    LEFT JOIN product_brands pb ON COALESCE(pi.brand_id, p.brand_id) = pb.id
    WHERE pi.id IN ($placeholders)
    ORDER BY pi.item_code
");
$stmt->execute($ids);
$assets = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($assets)) {
    die('Asset not found');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print QR Sticker</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; padding: 20px; }
        .toolbar { text-align: center; margin-bottom: 20px; }
        .toolbar button { padding: 10px 20px; margin: 0 5px; cursor: pointer; border: none; border-radius: 5px; font-size: 14px; }
        .btn-print { background: #007bff; color: white; }
        .btn-mark { background: #28a745; color: white; }
        .btn-close { background: #6c757d; color: white; }
        .sticker-container { max-width: 800px; margin: 0 auto; }
        .sticker { background: white; border: 1px solid #ccc; border-radius: 8px; padding: 15px; margin-bottom: 15px; display: flex; align-items: flex-start; }
        .sticker img { width: 100px; height: 100px; margin-right: 15px; border: 1px solid #eee; }
        .sticker-info { flex: 1; }
        .sticker-info h3 { margin: 0 0 10px 0; font-size: 16px; border-bottom: 1px solid #ddd; padding-bottom: 8px; }
        .sticker-info table { width: 100%; font-size: 13px; }
        .sticker-info td { padding: 3px 0; }
        .sticker-info td:first-child { font-weight: bold; width: 60px; }
        .printed-badge { background: #28a745; color: white; font-size: 10px; padding: 2px 6px; border-radius: 3px; margin-left: 10px; }
        @media print {
            body { background: white; padding: 0; }
            .toolbar { display: none; }
            .sticker { border: 1px dashed #ccc; page-break-inside: avoid; margin-bottom: 10px; }
            @page { margin: 0.5in; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button class="btn-print" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
        <button class="btn-mark" onclick="markAsPrinted()"><i class="fas fa-check"></i> Mark as Printed</button>
        <button class="btn-close" onclick="window.close()"><i class="fas fa-times"></i> Close</button>
    </div>
    
    <div class="sticker-container">
        <?php foreach ($assets as $asset): 
            // Generate QR
            ob_start();
            QRcode::png($asset['item_code'], null, QR_ECLEVEL_M, 4, 1);
            $qrImage = 'data:image/png;base64,' . base64_encode(ob_get_clean());
        ?>
        <div class="sticker">
            <img src="<?= $qrImage ?>" alt="QR Code">
            <div class="sticker-info">
                <h3>
                    <?= htmlspecialchars($asset['product_name']) ?>
                    <?php if ($asset['barcode_printed']): ?>
                    <span class="printed-badge">Printed</span>
                    <?php endif; ?>
                </h3>
                <table>
                    <tr><td>Code:</td><td><?= htmlspecialchars($asset['item_code']) ?></td></tr>
                    <tr><td>Brand:</td><td><?= htmlspecialchars($asset['brand_name'] ?: '-') ?></td></tr>
                    <tr><td>Model:</td><td><?= htmlspecialchars($asset['model'] ?: '-') ?></td></tr>
                    <tr><td>S/N:</td><td><?= htmlspecialchars($asset['serial_number'] ?: '-') ?></td></tr>
                </table>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    
    <script>
        var assetIds = <?= json_encode(array_column($assets, 'id')) ?>;
        
        function markAsPrinted() {
            fetch('mark-printed.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ ids: assetIds })
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.success) {
                    alert('Marked ' + data.count + ' item(s) as printed');
                    location.reload();
                } else {
                    alert('Error: ' + (data.error || 'Unknown'));
                }
            })
            .catch(function(e) {
                alert('Error: ' + e);
            });
        }
    </script>
</body>
</html>
