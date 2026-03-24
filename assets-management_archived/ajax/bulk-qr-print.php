<?php
require_once '../../config/database.php';

$ids = isset($_GET['ids']) ? array_filter(array_map('intval', explode(',', $_GET['ids']))) : [];

if (empty($ids)) {
    die('No items selected');
}

$placeholders = implode(',', array_fill(0, count($ids), '?'));
$stmt = $conn->prepare("
    SELECT pi.id, pi.item_code, pi.model, pi.serial_number, pi.barcode_printed,
           p.name as product_name, pb.name as brand_name
    FROM product_items pi
    LEFT JOIN products p ON pi.product_id = p.id
    LEFT JOIN product_brands pb ON pi.brand_id = pb.id
    WHERE pi.id IN ($placeholders)
    ORDER BY pi.item_code
");
$stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
$stmt->execute();
$result = $stmt->get_result();
$assets = $result->fetch_all(MYSQLI_ASSOC);

// Include QR library
require_once '../../vendor/phpqrcode/qrlib.php';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Print QR Stickers</title>
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f5f5f5; padding: 20px; }
        .sticker-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; max-width: 800px; margin: 0 auto; }
        .sticker { background: white; border: 1px solid #ccc; border-radius: 8px; padding: 15px; display: flex; align-items: flex-start; page-break-inside: avoid; }
        .sticker img { width: 90px; height: 90px; margin-right: 15px; }
        .sticker-info h6 { margin: 0 0 8px 0; font-size: 14px; font-weight: bold; }
        .sticker-info table { font-size: 12px; }
        .sticker-info td { padding: 2px 8px 2px 0; }
        .sticker-info .label { font-weight: bold; width: 50px; }
        .printed-badge { position: absolute; top: 5px; right: 10px; font-size: 10px; }
        .sticker-wrapper { position: relative; }
        @media print {
            body { padding: 0; background: white; }
            .no-print { display: none !important; }
            .sticker-grid { display: block; }
            .sticker { margin-bottom: 15px; border: 1px dashed #ccc; }
            @page { margin: 0.5in; }
        }
    </style>
</head>
<body>
    <div class="no-print text-center mb-4">
        <h4><i class="fas fa-qrcode me-2"></i>Bulk QR Print - <?= count($assets) ?> Items</h4>
        <button onclick="window.print()" class="btn btn-primary me-2"><i class="fas fa-print me-1"></i>Print All</button>
        <button onclick="markAsPrinted()" class="btn btn-success me-2"><i class="fas fa-check me-1"></i>Mark as Printed</button>
        <button onclick="window.close()" class="btn btn-secondary"><i class="fas fa-times me-1"></i>Close</button>
    </div>
    
    <div class="sticker-grid">
        <?php foreach ($assets as $asset): 
            $qrData = $asset['item_code'];
            ob_start();
            QRcode::png($qrData, null, QR_ECLEVEL_M, 4, 1);
            $qrImage = 'data:image/png;base64,' . base64_encode(ob_get_clean());
        ?>
        <div class="sticker-wrapper">
            <?php if ($asset['barcode_printed']): ?>
                <span class="badge bg-success printed-badge no-print">Printed</span>
            <?php endif; ?>
            <div class="sticker">
                <img src="<?= $qrImage ?>" alt="QR">
                <div class="sticker-info">
                    <h6><?= htmlspecialchars($asset['product_name']) ?></h6>
                    <hr style="margin: 5px 0; border-color: #ddd;">
                    <table>
                        <tr><td class="label">Code:</td><td><?= htmlspecialchars($asset['item_code']) ?></td></tr>
                        <tr><td class="label">Brand:</td><td><?= htmlspecialchars($asset['brand_name'] ?: '-') ?></td></tr>
                        <tr><td class="label">Model:</td><td><?= htmlspecialchars($asset['model'] ?: '-') ?></td></tr>
                        <tr><td class="label">S/N:</td><td><?= htmlspecialchars($asset['serial_number'] ?: '-') ?></td></tr>
                    </table>
                </div>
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
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    alert('Marked ' + data.count + ' items as printed');
                    location.reload();
                }
            });
        }
    </script>
</body>
</html>
