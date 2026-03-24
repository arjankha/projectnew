<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../includes/initial.php';
require_once '../vendor/phpqrcode/qrlib.php'; // Include the local QR library

$asset_id = $_GET['id'] ?? 0;

if (!$asset_id) {
    $_SESSION['error_message'] = 'Invalid asset ID';
    header('Location: index.php');
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Get asset details first
    $asset_stmt = $pdo->prepare("SELECT * FROM assets WHERE id = ? AND deleted_at IS NULL");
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
    
    // Get room name if room_id exists
    $room_name = null;
    if (!empty($asset['room_id'])) {
        $room_stmt = $pdo->prepare("SELECT name FROM rooms WHERE id = ?");
        $room_stmt->execute([$asset['room_id']]);
        $room = $room_stmt->fetch();
        if ($room) {
            $room_name = $room['name'];
        }
    }
    
    // Create QR code data with public URL
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $script_path = $_SERVER['SCRIPT_NAME'];
    $path_parts = explode('/', trim($script_path, '/'));
    $app_name = $path_parts[0];
    
    // Use just the asset tag for the QR code data
    $qr_data = $asset['asset_tag'];
    
    // --- For display purposes, create the full public URL if needed elsewhere on page ---
    $public_url = url('public_view/asset-view.php?tag=' . urlencode($asset['asset_tag']));
    
    // Get QR label settings from the database
    $qr_settings_keys = ['qr_managed_by', 'qr_phone', 'qr_call_to_action_1', 'qr_call_to_action_2', 'qr_powered_by_url'];
    $placeholders = implode(',', array_fill(0, count($qr_settings_keys), '?'));
    $settings_stmt = $pdo->prepare("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ($placeholders)");
    $settings_stmt->execute($qr_settings_keys);
    $qr_settings = array_column($settings_stmt->fetchAll(PDO::FETCH_ASSOC), 'setting_value', 'setting_key');

    // --- Basic QR Code Generation (for display) ---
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

    // --- High-Quality QR Label Generation (for printing) ---
    $final_image_url = '';
    try {
        // Generate high-quality QR code in memory
        ob_start();
        $back_color = 0xFFFFFF; // White
        $fore_color = 0x000000; // Black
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
        $final_image = create4x2QRLabel($qr_image, $asset, $department_name, $room_name);
        imagedestroy($qr_image);

        // Capture final image to a variable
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

function create4x2QRLabel($qr_image, $asset, $department_name, $room_name) {
    // Label dimensions for 4x2 inches at 300 DPI
    $label_width = 1200;
    $label_height = 600;

    // Create the final image with a transparent background to support rounded corners
    $final_image = imagecreatetruecolor($label_width, $label_height);
    imagesavealpha($final_image, true);
    $transparent_bg = imagecolorallocatealpha($final_image, 255, 255, 255, 127);
    imagefill($final_image, 0, 0, $transparent_bg);

    // Colors for the label content
    $white = imagecolorallocate($final_image, 255, 255, 255);
    $black = imagecolorallocate($final_image, 0, 0, 0);

    // Draw the rounded rectangle background
    $radius = 40;
    imagefilledarc($final_image, $radius, $radius, $radius * 2, $radius * 2, 180, 270, $white, IMG_ARC_PIE);
    imagefilledarc($final_image, $label_width - $radius, $radius, $radius * 2, $radius * 2, 270, 360, $white, IMG_ARC_PIE);
    imagefilledarc($final_image, $label_width - $radius, $label_height - $radius, $radius * 2, $radius * 2, 0, 90, $white, IMG_ARC_PIE);
    imagefilledarc($final_image, $radius, $label_height - $radius, $radius * 2, $radius * 2, 90, 180, $white, IMG_ARC_PIE);
    imagefilledrectangle($final_image, $radius, 0, $label_width - $radius, $label_height, $white);
    imagefilledrectangle($final_image, 0, $radius, $label_width, $label_height - $radius, $white);

    // Use the absolute ROOT_PATH for a reliable font path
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
    imagedestroy($qr_image);

    $text_start_x = $qr_x + $qr_size + 50;
    $title_font = file_exists($font_path_bold) ? $font_path_bold : false;

    if ($title_font && file_exists($font_path_regular)) {
        // Adjust vertical alignment to match QR code height
        imagettftext($final_image, 30, 0, $text_start_x, $margin + 48, $black, $title_font, wordwrap($asset['name'] ?? 'N/A', 28, "\n", true));

        $line_y = $margin + 100;
        imageline($final_image, $text_start_x, $line_y, $label_width - $margin, $line_y, $gray);

        $details_y = $line_y + 50;
        $line_height = 45; // Adjust line height for even spacing

        $draw_detail = function($y, $key, $value) use ($final_image, $text_start_x, $black, $font_path_bold, $font_path_regular) {
            imagettftext($final_image, 20, 0, $text_start_x, $y, $black, $font_path_bold, $key);
            imagettftext($final_image, 20, 0, $text_start_x + 250, $y, $black, $font_path_regular, $value);
        };

        $draw_detail($details_y, "Tag:", $asset['asset_tag'] ?? 'N/A');
        $details_y += $line_height;
        $draw_detail($details_y, "Brand:", $asset['brand'] ?? 'N/A');
        $details_y += $line_height;
        $draw_detail($details_y, "Model:", $asset['model'] ?? 'N/A');
        $details_y += $line_height;
        $draw_detail($details_y, "S/N:", $asset['serial_number'] ?? 'N/A');
        $details_y += $line_height;

        // Location - now on two lines
        imagettftext($final_image, 20, 0, $text_start_x, $details_y, $black, $font_path_bold, "Location:");
        $department_text = $department_name ?? 'N/A';
        imagettftext($final_image, 20, 0, $text_start_x + 250, $details_y, $black, $font_path_regular, $department_text);
        if (!empty($room_name)) {
            $details_y += $line_height; // Move down for the room number
            imagettftext($final_image, 20, 0, $text_start_x + 250, $details_y, $black, $font_path_regular, $room_name);
        }
        $details_y += ($line_height * 1.5);

        $purchase_date = !empty($asset['purchase_date']) ? date('M d, Y', strtotime($asset['purchase_date'])) : 'N/A';
        $draw_detail($details_y, "Purchased:", $purchase_date);
        $details_y += $line_height;
        
        $warranty_date = !empty($asset['warranty_expiry']) ? date('M d, Y', strtotime($asset['warranty_expiry'])) : 'N/A';
        $draw_detail($details_y, "Warranty:", $warranty_date);

    } else {
        // Fallback if fonts still somehow not found
        $font = 4;
        imagestring($final_image, $font, $text_start_x, $margin + 20, wordwrap($asset['name'], 40, "\n", true), $black);
    }
    
    return $final_image;
}

?>

<style>
        @media print {
            .no-print { display: none; }
            body { margin: 0; padding: 0; }
            .print-label { 
                width: 4in; 
                height: 2in; 
                margin: 0; 
                page-break-after: always;
            }
        }
        
        .label-preview {
            border: 2px solid #333;
            background: white;
            display: inline-block;
            margin: 20px auto;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
</style>

<!-- Page Header -->
<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4 no-print">
                        <div>
                            <h3 class="fw-bold mb-3">
                                <i class="fas fa-qrcode me-2 text-info"></i>Asset QR Label
                            </h3>
                            <h6 class="op-7 mb-2">Asset Tag: <?php echo htmlspecialchars($asset['asset_tag']); ?></h6>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <a href="view-asset.php?id=<?php echo $asset['id']; ?>" class="btn btn-info btn-round me-2">
                                <i class="fas fa-eye me-2"></i>View Asset
                            </a>
                            <a href="index.php" class="btn btn-secondary btn-round">
                                <i class="fas fa-arrow-left me-2"></i>Back to Assets
                            </a>
                        </div>
                    </div>

                    <!-- Status Messages -->
                    <?php if (!empty($error_message)): ?>
                    <div class="alert alert-warning no-print">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?php echo htmlspecialchars($error_message); ?>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($error_message_hq)): ?>
                    <div class="alert alert-warning no-print">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?php echo htmlspecialchars($error_message_hq); ?>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($final_image_url)): ?>
                    
                    <?php endif; ?>

                    <!-- Display the generated public URL for testing -->
                    <div class="alert alert-info no-print">
                        <small>
                            <i class="fas fa-link me-2"></i>
                            <strong>QR Code Data:</strong> <?php echo htmlspecialchars($qr_data); ?>
                        </small>
                    </div>

                    <!-- QR Label Preview -->
                    <div class="row justify-content-center">
                        <div class="col-md-8">
                            <div class="card">
                                <div class="card-header no-print">
                                    <div class="card-title">
                                        <i class="fas fa-tag me-2"></i>High-Quality Asset QR Label (4" x 2" - 300 DPI)
                                    </div>
                                </div>
                                <div class="card-body text-center">
                                    <!-- Generated Label Image -->
                                    <div class="label-preview">
                                        <?php if (!empty($final_image_url)): ?>
                                            <img src="<?php echo $final_image_url; ?>" alt="Asset QR Label" class="print-label" style="max-width: 100%; height: auto;">
                                        <?php else: ?>
                                            <div class="alert alert-warning">
                                                Could not display the high-quality QR label.
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- Action Buttons -->
                                    <div class="mt-4 no-print">
                                        <div class="btn-group mb-3" role="group">
                                            <?php if (!empty($final_image_url)): ?>
                                            <a href="<?php echo $final_image_url; ?>" download="<?php echo $asset['asset_tag']; ?>-label.png" class="btn btn-primary">
                                                <i class="fas fa-download me-2"></i>Download HD Label
                                            </a>
                                            <?php endif; ?>
                                            <button onclick="printLabel()" class="btn btn-success">
                                                <i class="fas fa-print me-2"></i>Print Label
                                            </button>
                                        </div>
                                        
                                        <div class="alert alert-info">
                                            <small>
                                                <i class="fas fa-info-circle me-2"></i>
                                                <strong>Print Quality:</strong> Generated at 300 DPI for professional print quality. Set printer to actual size (100%) with minimal margins.
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

<script>
        function printLabel() {
            const labelImage = document.querySelector('img[alt="Asset QR Label"]');
            if (labelImage) {
                const printWindow = window.open('', '_blank');
                printWindow.document.write('<html><head><title>Print QR Label</title>');
                printWindow.document.write('<style>@media print { @page { size: 4in 2in; margin: 0; } body { margin: 0; } img { width: 100%; height: 100%; object-fit: contain; } }</style>');
                printWindow.document.write('</head><body>');
                printWindow.document.write('<img src="' + labelImage.src + '" />');
                printWindow.document.write('</body></html>');
                printWindow.document.close();
                printWindow.focus();
                setTimeout(() => {
                    printWindow.print();
                    printWindow.close();
                }, 250);
            }
        }
    </script>