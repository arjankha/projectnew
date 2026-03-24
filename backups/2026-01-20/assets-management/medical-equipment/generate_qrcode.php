<?php
session_start();
require_once '../../config/config.php';
require_once '../../vendor/phpqrcode/qrlib.php'; // Include the QR code library

// Set proper headers for JSON response
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

// Check if equipment_id is provided
if (!isset($_GET['equipment_id']) || empty($_GET['equipment_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Equipment ID is required']);
    exit;
}

$equipment_unique_id = $_GET['equipment_id'];

try {
    $pdo = getDatabaseConnection();
    
    // Fetch all necessary equipment details for the label from the equipment table
    $stmt = $pdo->prepare("
        SELECT *
        FROM equipments
        WHERE unique_id = ? AND deleted_at IS NULL
    ");
    $stmt->execute([$equipment_unique_id]);
    $equipment = $stmt->fetch();
    
    if (!$equipment) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Equipment not found']);
        exit;
    }
    
    // Fetch department name in a separate query
    $equipment['department_name'] = 'N/A';
    if (!empty($equipment['department'])) {
        $dept_stmt = $pdo->prepare("SELECT name FROM departments WHERE id = ?");
        $dept_stmt->execute([$equipment['department']]);
        $department = $dept_stmt->fetch();
        if ($department) {
            $equipment['department_name'] = $department['name'];
        }
    }
    
    // --- Generate QR code in memory ---
    ob_start();
    QRcode::png($equipment['unique_id'], null, QR_ECLEVEL_M, 8, 2, false, 0xFFFFFF, 0x000000);
    $qr_image_data = ob_get_contents();
    ob_end_clean();
    
    if (empty($qr_image_data)) {
        throw new Exception('QR code generation returned empty data.');
    }
    $qr_image = imagecreatefromstring($qr_image_data);
    if ($qr_image === false) {
        throw new Exception('Failed to create image from QR code data.');
    }

    // --- Create the final label image using the design function ---
    $final_label_image = create4x2QREquipmentLabel($qr_image, $equipment);
    imagedestroy($qr_image);

    // --- Save final label to a file ---
    $upload_dir = ROOT_PATH . '/uploads/qrcodes/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0775, true);
    }
    $safe_filename_id = str_replace('/', '_', $equipment['unique_id']);
    $filename = 'label_equip_' . $safe_filename_id . '.png';
    $filepath = $upload_dir . $filename;
    
    imagepng($final_label_image, $filepath);
    imagedestroy($final_label_image);
    
    // --- Return the web path to the new label ---
    $web_url = url('uploads/qrcodes/' . $filename);
    
    echo json_encode([
        'success' => true,
        'qr_image' => $web_url,
        'equipment_name' => $equipment['name'],
        'equipment_id' => $equipment['unique_id']
    ]);
    
} catch (Exception $e) {
    error_log('QR Label Generation Error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to generate QR label due to a server error.'
    ]);
}

/**
 * Creates a 4x2 inch styled QR label for medical equipment.
 */
function create4x2QREquipmentLabel($qr_image, $equipment) {
    $label_width = 1200;
    $label_height = 600;

    $final_image = imagecreatetruecolor($label_width, $label_height);
    imagesavealpha($final_image, true);
    $transparent_bg = imagecolorallocatealpha($final_image, 255, 255, 255, 127);
    imagefill($final_image, 0, 0, $transparent_bg);

    $white = imagecolorallocate($final_image, 255, 255, 255);
    $black = imagecolorallocate($final_image, 0, 0, 0);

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
    
    $text_start_x = $qr_x + $qr_size + 50;
    $title_font = file_exists($font_path_bold) ? $font_path_bold : false;

    if ($title_font && file_exists($font_path_regular)) {
        // Adjust vertical alignment to match QR code height
        imagettftext($final_image, 25, 0, $text_start_x, $margin + 48, $black, $title_font, wordwrap($equipment['name'] ?? 'N/A', 28, "\n", true));

        $line_y = $margin + 100;
        imageline($final_image, $text_start_x, $line_y, $label_width - $margin, $line_y, $gray);

        $details_y = $line_y + 50;
        $line_height = 45; // Adjust line height for even spacing

        $draw_detail = function($y, $key, $value) use ($final_image, $text_start_x, $black, $font_path_bold, $font_path_regular) {
            imagettftext($final_image, 20, 0, $text_start_x, $y, $black, $font_path_bold, $key);
            imagettftext($final_image, 20, 0, $text_start_x + 250, $y, $black, $font_path_regular, $value);
        };

        $draw_detail($details_y, "ID:", $equipment['unique_id'] ?? 'N/A');
        $details_y += $line_height;
        $draw_detail($details_y, "Company:", $equipment['company'] ?? 'N/A');
        $details_y += $line_height;
        $draw_detail($details_y, "Model:", $equipment['model'] ?? 'N/A');
        $details_y += $line_height;
        $draw_detail($details_y, "S/N:", $equipment['sr_no'] ?? 'N/A');
        $details_y += $line_height;

        // Location - now on two lines
        imagettftext($final_image, 20, 0, $text_start_x, $details_y, $black, $font_path_bold, "Location:");
        $department_text = $equipment['department_name'] ?? 'N/A';
        imagettftext($final_image, 20, 0, $text_start_x + 250, $details_y, $black, $font_path_regular, $department_text);
        if (!empty($equipment['Room_No'])) {
            $details_y += $line_height; // Move down for the room number
            imagettftext($final_image, 20, 0, $text_start_x + 250, $details_y, $black, $font_path_regular, $equipment['Room_No']);
        }
        $details_y += ($line_height * 1.5);

        $purchase_date = !empty($equipment['date_of_purchase']) ? date('M d, Y', strtotime($equipment['date_of_purchase'])) : 'N/A';
        $draw_detail($details_y, "Purchased:", $purchase_date);
        $details_y += $line_height;
        
        $warranty_date = !empty($equipment['warranty_due_date']) ? date('M d, Y', strtotime($equipment['warranty_due_date'])) : 'N/A';
        $draw_detail($details_y, "Warranty:", $warranty_date);

    } else {
        // Fallback if fonts still somehow not found
        $font = 4;
        imagestring($final_image, $font, $text_start_x, $margin + 20, wordwrap($equipment['name'], 40, "\n", true), $black);
    }
    
    return $final_image;
}
?>