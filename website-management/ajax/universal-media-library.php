<?php
/**
 * Universal Media Library Browser
 * Recursively scans ALL upload folders and displays images
 * Can be included in any page for reusable media selection
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Not authenticated. Please log in.']);
    exit;
}

header('Content-Type: application/json');

$action = $_GET['action'] ?? 'browse';
$baseUploadPath = realpath(__DIR__ . '/../../uploads');

function scanImagesRecursive($dir, $baseDir) {
    $images = [];
    if (!is_dir($dir)) return $images;
    
    $items = array_diff(scandir($dir), ['.', '..', '.DS_Store']);
    
    foreach ($items as $item) {
        $path = $dir . '/' . $item;
        
        if (is_dir($path)) {
            // Recursively scan subdirectories
            $images = array_merge($images, scanImagesRecursive($path, $baseDir));
        } elseif (is_file($path) && preg_match('/\.(jpg|jpeg|png|gif|webp|svg)$/i', $item)) {
            $relativePath = str_replace($baseDir, '', $path);
            $relativePath = str_replace('\\', '/', $relativePath);
            $folderPath = dirname($relativePath);
            
            $images[] = [
                'name' => $item,
                'folder' => ltrim($folderPath, '/'),
                'url' => '/mymediqhmis/uploads' . $relativePath,
                'size' => filesize($path),
                'modified' => filemtime($path),
                'type' => strtoupper(pathinfo($item, PATHINFO_EXTENSION))
            ];
        }
    }
    
    return $images;
}

switch ($action) {
    case 'browse':
        $images = scanImagesRecursive($baseUploadPath, $baseUploadPath);
        
        // Sort by modified date descending
        usort($images, fn($a, $b) => $b['modified'] - $a['modified']);
        
        // Get unique folders
        $folders = array_unique(array_column($images, 'folder'));
        sort($folders);
        
        echo json_encode([
            'success' => true,
            'images' => $images,
            'folders' => $folders,
            'total' => count($images)
        ]);
        break;
        
    case 'folders':
        // Get all folder structure
        $folders = [];
        function getFolders($dir, $baseDir) {
            $result = [];
            if (!is_dir($dir)) return $result;
            
            $items = array_diff(scandir($dir), ['.', '..', '.DS_Store']);
            foreach ($items as $item) {
                $path = $dir . '/' . $item;
                if (is_dir($path)) {
                    $relativePath = str_replace($baseDir . '/', '', $path);
                    $relativePath = str_replace('\\', '/', $relativePath);
                    
                    // Count images in this folder
                    $count = count(glob($path . '/*.{jpg,jpeg,png,gif,webp,svg}', GLOB_BRACE));
                    
                    $result[] = [
                        'name' => $item,
                        'path' => $relativePath,
                        'count' => $count
                    ];
                    
                    // Recursively get subfolders
                    $result = array_merge($result, getFolders($path, $baseDir));
                }
            }
            return $result;
        }
        
        $folders = getFolders($baseUploadPath, $baseUploadPath);
        echo json_encode(['success' => true, 'folders' => $folders]);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
