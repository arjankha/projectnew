<?php
/**
 * Upload Splash Screen
 * Handles splash screen upload for Android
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
    // Accept both 'splash' and 'splash_image' field names
    $splashField = isset($_FILES['splash']) ? 'splash' : 'splash_image';
    
    if (!isset($_FILES[$splashField]) || $_FILES[$splashField]['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('No splash screen file uploaded or upload error');
    }
    
    $file = $_FILES[$splashField];
    $tmpPath = $file['tmp_name'];
    
    // Validate file type
    $imageInfo = getimagesize($tmpPath);
    if (!$imageInfo || $imageInfo[2] !== IMAGETYPE_PNG) {
        throw new Exception('Splash screen must be a PNG file (ideally transparent)');
    }
    
    // Load image
    $srcImage = imagecreatefrompng($tmpPath);
    if (!$srcImage) {
        throw new Exception('Failed to load image');
    }
    
    $srcWidth = imagesx($srcImage);
    $srcHeight = imagesy($srcImage);
    
    // Splash screen sizes for different densities
    // These are for the logo/icon that appears on splash, not full screen
    $splashSizes = [
        'drawable-mdpi' => 48,
        'drawable-hdpi' => 72,
        'drawable-xhdpi' => 96,
        'drawable-xxhdpi' => 144,
        'drawable-xxxhdpi' => 192,
        'drawable' => 192 // default
    ];
    
    $androidResPath = __DIR__ . '/../../../app/android/app/src/main/res';
    
    if (!is_dir($androidResPath)) {
        throw new Exception('Android project not found. Please sync project first.');
    }
    
    foreach ($splashSizes as $folder => $size) {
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
        
        // Resize maintaining aspect ratio
        $scale = min($size / $srcWidth, $size / $srcHeight);
        $newWidth = (int)($srcWidth * $scale);
        $newHeight = (int)($srcHeight * $scale);
        $x = (int)(($size - $newWidth) / 2);
        $y = (int)(($size - $newHeight) / 2);
        
        imagecopyresampled(
            $dstImage, $srcImage,
            $x, $y, 0, 0,
            $newWidth, $newHeight, $srcWidth, $srcHeight
        );
        
        // Save splash.png
        imagepng($dstImage, $folderPath . '/splash.png', 9);
        
        imagedestroy($dstImage);
    }
    
    imagedestroy($srcImage);
    
    // Also create splash screen XML layout if it doesn't exist
    $drawablePath = $androidResPath . '/drawable';
    if (!is_dir($drawablePath)) {
        mkdir($drawablePath, 0755, true);
    }
    
    // Create splash background XML (layer-list)
    $splashXml = <<<XML
<?xml version="1.0" encoding="utf-8"?>
<layer-list xmlns:android="http://schemas.android.com/apk/res/android">
    <item android:drawable="@color/splash_background"/>
    <item>
        <bitmap
            android:gravity="center"
            android:src="@drawable/splash"/>
    </item>
</layer-list>
XML;
    
    file_put_contents($drawablePath . '/launch_splash.xml', $splashXml);
    
    echo json_encode([
        'success' => true, 
        'message' => 'Splash screen uploaded and all sizes generated',
        'sizes' => array_values($splashSizes)
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
