<?php
require_once '../../config/database.php';
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$ids = isset($input['ids']) ? array_filter(array_map('intval', $input['ids'])) : [];

if (empty($ids)) {
    echo json_encode(['success' => false, 'error' => 'No IDs provided']);
    exit;
}

$placeholders = implode(',', array_fill(0, count($ids), '?'));
$stmt = $conn->prepare("UPDATE product_items SET barcode_printed = 1 WHERE id IN ($placeholders)");
$stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
$stmt->execute();

echo json_encode([
    'success' => true,
    'count' => $stmt->affected_rows
]);
