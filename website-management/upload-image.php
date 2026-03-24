<?php
// Minimal upload handler - only include what's needed to avoid HTML output

// Start session if not already started
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

// Basic authentication check
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Not authenticated. Please log in first.']);
    exit;
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

try {
    if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('No file uploaded or upload error');
    }

    $file = $_FILES['image'];
    
    // Validate file type
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($file['type'], $allowedTypes)) {
        throw new Exception('Invalid file type. Only JPEG, PNG, GIF, and WebP are allowed.');
    }
    
    // Validate file size (20MB max)
    $maxSize = 20 * 1024 * 1024;
    if ($file['size'] > $maxSize) {
        throw new Exception('File too large. Maximum size is 20MB.');
    }
    
    // Create upload directory based on folder parameter
    $folder = $_POST['folder'] ?? 'pages';
    // Correct path from website-management directory to uploads
    $uploadDir = __DIR__ . '/../uploads/' . $folder . '/';
    if (!file_exists($uploadDir)) {
        if (!mkdir($uploadDir, 0777, true)) {
            throw new Exception('Failed to create upload directory');
        }
    }
    
    // Generate unique filename with folder prefix
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $prefix = $folder === 'departments' ? 'dept' : 'page';
    $filename = $prefix . '_' . time() . '_' . uniqid() . '.' . $extension;
    $uploadPath = $uploadDir . $filename;
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
        throw new Exception('Failed to save uploaded file');
    }
    
    // Return path relative to document root with /mymediqhmis/ prefix
    $relativePath = '/mymediqhmis/uploads/' . $folder . '/' . $filename;
    
    echo json_encode([
        'success' => true,
        'url' => $relativePath,
        'path' => $relativePath,
        'filename' => $filename,
        'size' => $file['size'],
        'type' => $file['type']
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>