<?php
/**
 * Temporary helper to create fake session for testing
 * DELETE THIS FILE after testing!
 */
session_start();

$_SESSION['user_id'] = 1;
$_SESSION['username'] = 'test_user';
$_SESSION['role'] = 'admin';

header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'message' => 'Fake session created',
    'user_id' => $_SESSION['user_id']
]);
?>
