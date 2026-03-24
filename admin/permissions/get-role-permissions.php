<?php
// Load core files
include '../../includes/initial.php';

header('Content-Type: application/json');

$roleId = (int)($_GET['role_id'] ?? 0);

if (!$roleId) {
    echo json_encode([]);
    exit;
}

$pdo = getDatabaseConnection();

$stmt = $pdo->prepare("SELECT permission_id FROM role_permissions WHERE role_id = ?");
$stmt->execute([$roleId]);
$permIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

echo json_encode(array_map('intval', $permIds));
