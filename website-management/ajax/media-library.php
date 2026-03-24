<?php
/**
 * Media Library Browser
 * Browse and upload images for website content
 */

session_start();
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit('Not authenticated');
}

$folder = $_GET['folder'] ?? '';

// Base uploads directory
$baseUploadDir = __DIR__ . '/../../uploads/';

// If no folder specified, get all folders
if (empty($folder)) {
    $folders = [];
    if (is_dir($baseUploadDir)) {
        $items = array_diff(scandir($baseUploadDir), ['.', '..', '.DS_Store']);
        foreach ($items as $item) {
            if (is_dir($baseUploadDir . $item)) {
                // Count images in folder
                $count = 0;
                $files = @scandir($baseUploadDir . $item);
                if ($files) {
                    foreach ($files as $file) {
                        if (preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $file)) {
                            $count++;
                        }
                    }
                }
                $folders[] = [
                    'name' => $item,
                    'path' => $item,
                    'count' => $count
                ];
            }
        }
    }
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'folders' => $folders]);
    exit;
}

// Get images from specific folder
$uploadDir = $baseUploadDir . $folder . '/';
$images = [];

if (is_dir($uploadDir)) {
    $files = array_diff(scandir($uploadDir), ['.', '..', '.DS_Store']);
    foreach ($files as $file) {
        $filePath = $uploadDir . $file;
        if (is_file($filePath) && preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $file)) {
            $images[] = [
                'name' => $file,
                'url' => '/mymediqhmis/uploads/' . $folder . '/' . $file,
                'size' => filesize($filePath),
                'modified' => filemtime($filePath)
            ];
        }
    }
}

// Sort by modified date descending
usort($images, fn($a, $b) => $b['modified'] - $a['modified']);

header('Content-Type: application/json');
echo json_encode(['success' => true, 'images' => $images, 'folder' => $folder]);

