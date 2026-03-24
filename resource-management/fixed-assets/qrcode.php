<?php
/**
 * QR Code Print Page
 * /resource-management/fixed-assets/qrcode.php
 */
include '../../includes/initial.php';

try {
    $pdo = getDatabaseConnection();
} catch (PDOException $e) {
    die("Database connection failed");
}

$id = $_GET['id'] ?? null;

if (!$id) {
    header("Location: " . url('resource-management/fixed-assets/'));
    exit;
}

// Fetch item
$stmt = $pdo->prepare("
    SELECT pi.*, 
           p.name as product_name,
           d.name as department_name
    FROM product_items pi
    LEFT JOIN products p ON pi.product_id = p.id
    LEFT JOIN departments d ON pi.department_id = d.id
    WHERE pi.id = ? AND pi.deleted_at IS NULL
");
$stmt->execute([$id]);
$item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$item) {
    $_SESSION['error_message'] = "Asset not found";
    header("Location: " . url('resource-management/fixed-assets/'));
    exit;
}

// Generate QR Code URL (using free QR API or local library)
$qr_data = json_encode([
    'code' => $item['item_code'],
    'name' => $item['name'],
    'serial' => $item['serial_number']
]);
$qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($item['item_code']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Code - <?= htmlspecialchars($item['item_code']) ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }
        .no-print {
            margin-bottom: 20px;
            text-align: center;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            margin: 5px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
        }
        .btn-primary {
            background: #206bc4;
            color: white;
        }
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        .labels-container {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            justify-content: center;
        }
        .label {
            width: 280px;
            padding: 15px;
            border: 2px solid #000;
            background: white;
            text-align: center;
            page-break-inside: avoid;
        }
        .label-header {
            font-weight: bold;
            font-size: 16px;
            border-bottom: 1px solid #ccc;
            padding-bottom: 5px;
            margin-bottom: 10px;
        }
        .qr-code {
            margin: 10px 0;
        }
        .qr-code img {
            max-width: 150px;
            height: auto;
        }
        .item-code {
            font-family: monospace;
            font-size: 18px;
            font-weight: bold;
            letter-spacing: 1px;
            margin: 10px 0;
        }
        .item-name {
            font-size: 12px;
            color: #333;
            margin-bottom: 5px;
        }
        .item-details {
            font-size: 10px;
            color: #666;
        }
        
        @media print {
            body {
                background: white;
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
            .label {
                margin: 0;
                page-break-inside: avoid;
            }
            .labels-container {
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button class="btn btn-primary" onclick="window.print()">
            🖨️ Print Label
        </button>
        <a class="btn btn-secondary" href="<?= url('resource-management/fixed-assets/view.php?id=' . $id) ?>">
            ← Back to Asset
        </a>
        <a class="btn btn-secondary" href="<?= url('resource-management/fixed-assets/') ?>">
            Back to List
        </a>
    </div>

    <div class="labels-container">
        <!-- Single Label -->
        <div class="label">
            <div class="label-header">
                BMC Teaching Hospital
            </div>
            
            <div class="qr-code">
                <img src="<?= $qr_url ?>" alt="QR Code">
            </div>
            
            <div class="item-code">
                <?= htmlspecialchars($item['item_code']) ?>
            </div>
            
            <div class="item-name">
                <?= htmlspecialchars($item['name']) ?>
            </div>
            
            <div class="item-details">
                <?php if ($item['serial_number']): ?>
                S/N: <?= htmlspecialchars($item['serial_number']) ?><br>
                <?php endif; ?>
                <?php if ($item['department_name']): ?>
                Dept: <?= htmlspecialchars($item['department_name']) ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Optional: Multiple copies (duplicate the label div as needed) -->
    </div>
</body>
</html>
