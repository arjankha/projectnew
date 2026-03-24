<?php
/**
 * Upload App Icon
 * Handles icon upload and creates all required sizes
 */
session_start();
require_once __DIR__ . '/../../../config/database.php';

header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

try {
    // Accept both 'icon' and 'app_icon' field names
    $iconField = isset($_FILES['icon']) ? 'icon' : 'app_icon';
    
    if (!isset($_FILES[$iconField]) || $_FILES[$iconField]['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('No icon file uploaded or upload error');
    }
    
    $file = $_FILES[$iconField];
    $tmpPath = $file['tmp_name'];
    
    // Validate file type
    $imageInfo = getimagesize($tmpPath);
    if (!$imageInfo || !in_array($imageInfo[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG])) {
        throw new Exception('Invalid image format. Use PNG or JPEG.');
    }
    
    // Load image
    if ($imageInfo[2] === IMAGETYPE_PNG) {
        $srcImage = imagecreatefrompng($tmpPath);
    } else {
        $srcImage = imagecreatefromjpeg($tmpPath);
    }
    
    if (!$srcImage) {
        throw new Exception('Failed to load image');
    }
    
    // Icon sizes for Android (mdpi=1x, hdpi=1.5x, xhdpi=2x, xxhdpi=3x, xxxhdpi=4x)
    $iconSizes = [
        'mipmap-mdpi' => 48,
        'mipmap-hdpi' => 72,
        'mipmap-xhdpi' => 96,
        'mipmap-xxhdpi' => 144,
        'mipmap-xxxhdpi' => 192
    ];
    
    $androidResPath = __DIR__ . '/../../../app/android/app/src/main/res';
    
    if (!is_dir($androidResPath)) {
        throw new Exception('Android project not found. Please sync project first.');
    }
    
    $srcWidth = imagesx($srcImage);
    $srcHeight = imagesy($srcImage);
    
    foreach ($iconSizes as $folder => $size) {
        $folderPath = $androidResPath . '/' . $folder;
        if (!is_dir($folderPath)) {
            mkdir($folderPath, 0755, true);
        }
        
        // Create resized image
        $dstImage = imagecreatetruecolor($size, $size);
        
        // Preserve transparency for PNG
        imagealphablending($dstImage, false);
        imagesavealpha($dstImage, true);
        $transparent = imagecolorallocatealpha($dstImage, 0, 0, 0, 127);
        imagefill($dstImage, 0, 0, $transparent);
        
        // Resize
        imagecopyresampled(
            $dstImage, $srcImage,
            0, 0, 0, 0,
            $size, $size, $srcWidth, $srcHeight
        );
        
        // Save ic_launcher.png (regular icon)
        imagepng($dstImage, $folderPath . '/ic_launcher.png', 9);
        
        // Create round icon (circular crop)
        $roundImage = createRoundIcon($dstImage, $size);
        imagepng($roundImage, $folderPath . '/ic_launcher_round.png', 9);
        
        imagedestroy($dstImage);
        imagedestroy($roundImage);
    }
    
    imagedestroy($srcImage);
    
    // Also save a copy for web/PWA
    $webIconPath = __DIR__ . '/../../../app/img/icon';
    if (!is_dir($webIconPath)) {
        mkdir($webIconPath, 0755, true);
    }
    
    // Create 192x192 for PWA
    $srcImage = ($imageInfo[2] === IMAGETYPE_PNG) 
        ? imagecreatefrompng($tmpPath) 
        : imagecreatefromjpeg($tmpPath);
    
    $pwaIcon = imagecreatetruecolor(192, 192);
    imagealphablending($pwaIcon, false);
    imagesavealpha($pwaIcon, true);
    $transparent = imagecolorallocatealpha($pwaIcon, 0, 0, 0, 127);
    imagefill($pwaIcon, 0, 0, $transparent);
    imagecopyresampled($pwaIcon, $srcImage, 0, 0, 0, 0, 192, 192, $srcWidth, $srcHeight);
    imagepng($pwaIcon, $webIconPath . '/icon-192x192.png', 9);
    
    // Create 512x512 for PWA
    $pwaIcon512 = imagecreatetruecolor(512, 512);
    imagealphablending($pwaIcon512, false);
    imagesavealpha($pwaIcon512, true);
    $transparent = imagecolorallocatealpha($pwaIcon512, 0, 0, 0, 127);
    imagefill($pwaIcon512, 0, 0, $transparent);
    imagecopyresampled($pwaIcon512, $srcImage, 0, 0, 0, 0, 512, 512, $srcWidth, $srcHeight);
    imagepng($pwaIcon512, $webIconPath . '/icon-512x512.png', 9);
    
    imagedestroy($srcImage);
    imagedestroy($pwaIcon);
    imagedestroy($pwaIcon512);
    
    echo json_encode([
        'success' => true, 
        'message' => 'Icon uploaded and all sizes generated',
        'sizes' => array_values($iconSizes)
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

/**
 * Create circular icon for Android round launcher icon
 */
function createRoundIcon($srcImage, $size) {
    $roundImage = imagecreatetruecolor($size, $size);
    
    // Make background transparent
    imagealphablending($roundImage, false);
    imagesavealpha($roundImage, true);
    $transparent = imagecolorallocatealpha($roundImage, 0, 0, 0, 127);
    imagefill($roundImage, 0, 0, $transparent);
    
    // Create circular mask
    $mask = imagecreatetruecolor($size, $size);
    $black = imagecolorallocate($mask, 0, 0, 0);
    $white = imagecolorallocate($mask, 255, 255, 255);
    imagefill($mask, 0, 0, $black);
    imagefilledellipse($mask, $size/2, $size/2, $size, $size, $white);
    
    // Apply mask
    for ($x = 0; $x < $size; $x++) {
        for ($y = 0; $y < $size; $y++) {
            $maskColor = imagecolorat($mask, $x, $y) & 0xFF;
            if ($maskColor > 0) {
                $srcColor = imagecolorat($srcImage, $x, $y);
                imagesetpixel($roundImage, $x, $y, $srcColor);
            }
        }
    }
    
    imagedestroy($mask);
    
    return $roundImage;
}
