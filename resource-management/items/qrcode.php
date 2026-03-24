<?php
/**
 * QR Code Generation for Assets
 * Uses unified products & product_items tables
 */
include '../../includes/initial.php';
require_once '../../vendor/phpqrcode/qrlib.php';

$asset_id = $_GET['id'] ?? 0;

if (!$asset_id) {
    $_SESSION['error_message'] = 'Invalid asset ID';
    header('Location: index.php');
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Get asset details from product_items
    $asset_stmt = $pdo->prepare("
        SELECT pi.*, 
               p.name as product_name,
               p.brand,
               p.model
        FROM product_items pi
        LEFT JOIN products p ON pi.product_id = p.id
        WHERE pi.id = ? AND pi.deleted_at IS NULL
    ");
    $asset_stmt->execute([$asset_id]);
    $asset = $asset_stmt->fetch();
    
    if (!$asset) {
        $_SESSION['error_message'] = 'Asset not found';
        header('Location: index.php');
        exit;
    }
    
    // Get department name
    $department_name = 'N/A';
    if (!empty($asset['department_id'])) {
        $dept_stmt = $pdo->prepare("SELECT name FROM departments WHERE id = ?");
        $dept_stmt->execute([$asset['department_id']]);
        $department = $dept_stmt->fetch();
        if ($department) {
            $department_name = $department['name'];
        }
    }
    
    // Create QR code data - use item_code
    $qr_data = $asset['item_code'];
    
    // Public URL for scanning
    $public_url = url('public_view/asset-view.php?code=' . urlencode($asset['item_code']));
    
    // Get QR label settings
    $qr_settings_keys = ['qr_managed_by', 'qr_phone', 'qr_call_to_action_1', 'qr_call_to_action_2', 'qr_powered_by_url'];
    $placeholders = implode(',', array_fill(0, count($qr_settings_keys), '?'));
    $settings_stmt = $pdo->prepare("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ($placeholders)");
    $settings_stmt->execute($qr_settings_keys);
    $qr_settings = array_column($settings_stmt->fetchAll(PDO::FETCH_ASSOC), 'setting_value', 'setting_key');

    // Generate basic QR code for display
    $basic_qr_code_url = '';
    try {
        ob_start();
        QRcode::png($qr_data, null, QR_ECLEVEL_L, 4);
        $imageData = ob_get_contents();
        ob_end_clean();
        $basic_qr_code_url = 'data:image/png;base64,' . base64_encode($imageData);
    } catch (Exception $e) {
        $error_message = 'Failed to generate basic QR code: ' . $e->getMessage();
    }

    // Generate high-quality QR label for printing
    $final_image_url = '';
    try {
        ob_start();
        $back_color = 0xFFFFFF;
        $fore_color = 0x000000;
        QRcode::png($qr_data, null, QR_ECLEVEL_M, 8, 2, false, $back_color, $fore_color);
        $qr_image_data = ob_get_contents();
        ob_end_clean();
        
        if (empty($qr_image_data)) {
            throw new Exception('QR code generation returned empty data.');
        }

        $qr_image = imagecreatefromstring($qr_image_data);
        if ($qr_image === false) {
            throw new Exception('Failed to create image from QR code data.');
        }
        
        // Create the 4x2 label
        $final_image = create4x2QRLabel($qr_image, $asset, $department_name);
        imagedestroy($qr_image);

        ob_start();
        imagepng($final_image);
        $final_image_data = ob_get_contents();
        ob_end_clean();
        imagedestroy($final_image);

        if (empty($final_image_data)) {
            throw new Exception('Final label generation returned empty data.');
        }

        $final_image_url = 'data:image/png;base64,' . base64_encode($final_image_data);

    } catch (Exception $e) {
        $error_message_hq = "Failed to generate high-quality QR label: " . $e->getMessage();
    }
    
} catch (Exception $e) {
    $_SESSION['error_message'] = 'Error loading asset: ' . $e->getMessage();
    header('Location: index.php');
    exit;
}

function create4x2QRLabel($qr_image, $asset, $department_name) {
    $label_width = 1200;
    $label_height = 600;

    $final_image = imagecreatetruecolor($label_width, $label_height);
    imagesavealpha($final_image, true);
    $transparent_bg = imagecolorallocatealpha($final_image, 255, 255, 255, 127);
    imagefill($final_image, 0, 0, $transparent_bg);

    $white = imagecolorallocate($final_image, 255, 255, 255);
    $black = imagecolorallocate($final_image, 0, 0, 0);

    // Rounded rectangle background
    $radius = 40;
    imagefilledarc($final_image, $radius, $radius, $radius * 2, $radius * 2, 180, 270, $white, IMG_ARC_PIE);
    imagefilledarc($final_image, $label_width - $radius, $radius, $radius * 2, $radius * 2, 270, 360, $white, IMG_ARC_PIE);
    imagefilledarc($final_image, $label_width - $radius, $label_height - $radius, $radius * 2, $radius * 2, 0, 90, $white, IMG_ARC_PIE);
    imagefilledarc($final_image, $radius, $label_height - $radius, $radius * 2, $radius * 2, 90, 180, $white, IMG_ARC_PIE);
    imagefilledrectangle($final_image, $radius, 0, $label_width - $radius, $label_height, $white);
    imagefilledrectangle($final_image, 0, $radius, $label_width, $label_height - $radius, $white);

    $font_dir_roboto = ROOT_PATH . '/assets/fonts/roboto/static/';
    $font_path_regular = $font_dir_roboto . 'Roboto-Regular.ttf';
    $font_path_bold = $font_dir_roboto . 'Roboto-Bold.ttf';

    $gray = imagecolorallocate($final_image, 180, 180, 180);
    
    $margin = 30;
    $qr_original_size = imagesx($qr_image);
    $qr_size = $label_height - (2 * $margin);
    $qr_x = $margin;
    $qr_y = $margin;
    imagecopyresampled($final_image, $qr_image, $qr_x, $qr_y, 0, 0, $qr_size, $qr_size, $qr_original_size, $qr_original_size);

    $text_start_x = $qr_x + $qr_size + 50;
    $title_font = file_exists($font_path_bold) ? $font_path_bold : false;

    // Get display name
    $display_name = $asset['name'] ?: $asset['product_name'] ?? 'N/A';

    if ($title_font && file_exists($font_path_regular)) {
        imagettftext($final_image, 30, 0, $text_start_x, $margin + 48, $black, $title_font, wordwrap($display_name, 28, "\n", true));

        $line_y = $margin + 100;
        imageline($final_image, $text_start_x, $line_y, $label_width - $margin, $line_y, $gray);

        $details_y = $line_y + 50;
        $line_height = 45;

        $draw_detail = function($y, $key, $value) use ($final_image, $text_start_x, $black, $font_path_bold, $font_path_regular) {
            imagettftext($final_image, 20, 0, $text_start_x, $y, $black, $font_path_bold, $key);
            imagettftext($final_image, 20, 0, $text_start_x + 250, $y, $black, $font_path_regular, $value);
        };

        // Use item_code as tag
        $draw_detail($details_y, "Code:", $asset['item_code'] ?? 'N/A');
        $details_y += $line_height;
        $draw_detail($details_y, "Brand:", $asset['brand'] ?? 'N/A');
        $details_y += $line_height;
        $draw_detail($details_y, "Model:", $asset['model'] ?? 'N/A');
        $details_y += $line_height;
        $draw_detail($details_y, "S/N:", $asset['serial_number'] ?? 'N/A');
        $details_y += $line_height;
        
        // Asset type indicator
        $type_text = 'General';
        if ($asset['is_medical']) $type_text = 'Medical';
        elseif ($asset['is_it']) $type_text = 'IT';
        $draw_detail($details_y, "Type:", $type_text);
        $details_y += $line_height;

        // Department
        imagettftext($final_image, 20, 0, $text_start_x, $details_y, $black, $font_path_bold, "Dept:");
        imagettftext($final_image, 20, 0, $text_start_x + 250, $details_y, $black, $font_path_regular, $department_name);
        
        // Location if available
        if (!empty($asset['location'])) {
            $details_y += $line_height;
            imagettftext($final_image, 20, 0, $text_start_x + 250, $details_y, $black, $font_path_regular, $asset['location']);
        }
    }

    return $final_image;
}
?>

<style>
    .qr-container {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 15px;
        padding: 2rem;
        margin-bottom: 2rem;
    }
    .qr-image-box {
        background: white;
        padding: 1rem;
        border-radius: 10px;
        display: inline-block;
    }
    .label-preview {
        background: white;
        padding: 1rem;
        border-radius: 10px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    }
    .asset-details-card {
        background: white;
        border-radius: 10px;
        padding: 1.5rem;
    }
    .type-badge {
        padding: 0.25rem 0.75rem;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 600;
    }
    .type-badge.medical { background: #dc3545; color: white; }
    .type-badge.it { background: #17a2b8; color: white; }
    .type-badge.general { background: #6c757d; color: white; }
</style>

<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-qrcode me-2 text-primary"></i>Asset QR Code
        </h3>
        <h6 class="op-7 mb-2">
            <?= htmlspecialchars($asset['item_code']) ?>
            <?php if ($asset['is_medical']): ?>
            <span class="type-badge medical">Medical</span>
            <?php elseif ($asset['is_it']): ?>
            <span class="type-badge it">IT</span>
            <?php else: ?>
            <span class="type-badge general">General</span>
            <?php endif; ?>
        </h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="view.php?id=<?= $asset['id'] ?>" class="btn btn-info btn-round me-2">
            <i class="fas fa-eye me-2"></i>View Asset
        </a>
        <a href="index.php" class="btn btn-secondary btn-round">
            <i class="fas fa-arrow-left me-2"></i>Back to Assets
        </a>
    </div>
</div>

<?php if (isset($error_message)): ?>
<div class="alert alert-danger"><?= $error_message ?></div>
<?php endif; ?>

<?php if (isset($error_message_hq)): ?>
<div class="alert alert-warning"><?= $error_message_hq ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-md-4">
        <!-- QR Code Display -->
        <div class="card mb-4">
            <div class="card-header">
                <div class="card-title"><i class="fas fa-qrcode me-2"></i>QR Code</div>
            </div>
            <div class="card-body text-center">
                <?php if ($basic_qr_code_url): ?>
                <div class="qr-image-box mb-3">
                    <img src="<?= $basic_qr_code_url ?>" alt="QR Code" style="max-width: 200px;">
                </div>
                <p class="text-muted mb-3">
                    <small>Scan to view asset details</small>
                </p>
                <a href="<?= $basic_qr_code_url ?>" download="<?= $asset['item_code'] ?>_qr.png" class="btn btn-primary">
                    <i class="fas fa-download me-2"></i>Download QR
                </a>
                <?php else: ?>
                <p class="text-danger">QR code generation failed</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Asset Details -->
        <div class="card">
            <div class="card-header">
                <div class="card-title"><i class="fas fa-info-circle me-2"></i>Asset Details</div>
            </div>
            <div class="card-body">
                <table class="table table-borderless mb-0">
                    <tr><td><strong>Item Code:</strong></td><td><?= htmlspecialchars($asset['item_code']) ?></td></tr>
                    <tr><td><strong>Name:</strong></td><td><?= htmlspecialchars($asset['name'] ?: $asset['product_name']) ?></td></tr>
                    <tr><td><strong>Brand:</strong></td><td><?= htmlspecialchars($asset['brand'] ?? 'N/A') ?></td></tr>
                    <tr><td><strong>Model:</strong></td><td><?= htmlspecialchars($asset['model'] ?? 'N/A') ?></td></tr>
                    <tr><td><strong>Serial:</strong></td><td><?= htmlspecialchars($asset['serial_number'] ?? 'N/A') ?></td></tr>
                    <tr><td><strong>Department:</strong></td><td><?= htmlspecialchars($department_name) ?></td></tr>
                    <?php if ($asset['location']): ?>
                    <tr><td><strong>Location:</strong></td><td><?= htmlspecialchars($asset['location']) ?></td></tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <!-- Printable Label Preview -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="card-title mb-0"><i class="fas fa-print me-2"></i>Printable Label (4x2 inches)</div>
                <?php if ($final_image_url): ?>
                <a href="<?= $final_image_url ?>" download="<?= $asset['item_code'] ?>_label.png" class="btn btn-success btn-sm">
                    <i class="fas fa-download me-2"></i>Download Label
                </a>
                <?php endif; ?>
            </div>
            <div class="card-body text-center">
                <?php if ($final_image_url): ?>
                <div class="label-preview">
                    <img src="<?= $final_image_url ?>" alt="Asset Label" style="max-width: 100%; height: auto;">
                </div>
                <div class="mt-3">
                    <button onclick="printLabel()" class="btn btn-primary me-2">
                        <i class="fas fa-print me-2"></i>Print Label
                    </button>
                </div>
                <?php else: ?>
                <p class="text-danger">Label generation failed</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Print Instructions -->
        <div class="card mt-4">
            <div class="card-header">
                <div class="card-title"><i class="fas fa-info me-2"></i>Printing Instructions</div>
            </div>
            <div class="card-body">
                <ul class="mb-0">
                    <li>Label size is optimized for <strong>4x2 inch</strong> thermal labels</li>
                    <li>For best results, print at <strong>300 DPI</strong></li>
                    <li>Use a <strong>thermal label printer</strong> for professional results</li>
                    <li>The QR code contains: <code><?= htmlspecialchars($qr_data) ?></code></li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
function printLabel() {
    var printWindow = window.open('', '_blank');
    printWindow.document.write('<html><head><title>Print Label</title>');
    printWindow.document.write('<style>@media print { body { margin: 0; } img { max-width: 4in; max-height: 2in; } }</style>');
    printWindow.document.write('</head><body>');
    printWindow.document.write('<img src="<?= $final_image_url ?>" style="width: 4in; height: 2in;">');
    printWindow.document.write('</body></html>');
    printWindow.document.close();
    printWindow.focus();
    setTimeout(function() { printWindow.print(); }, 250);
}
</script>
