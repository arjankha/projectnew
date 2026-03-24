<?php
/**
 * Push Notification API
 * Handles push subscription registration and sending notifications
 */
header('Content-Type: application/json');
session_start();

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/settings_helper.php';

$pdo = getDatabaseConnection();
$response = ['success' => false, 'message' => ''];

// Get VAPID keys from settings (you'll need to generate these)
$vapidPublicKey = getSetting('vapid_public_key', '');
$vapidPrivateKey = getSetting('vapid_private_key', '');

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'get_public_key':
        // Return public key for client-side subscription
        $response = [
            'success' => true,
            'publicKey' => $vapidPublicKey
        ];
        break;
        
    case 'subscribe':
        // Save push subscription
        if (!isset($_SESSION['patient_id'])) {
            $response['message'] = 'Not authenticated';
            break;
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        $subscription = $input['subscription'] ?? null;
        
        if (!$subscription) {
            $response['message'] = 'Invalid subscription data';
            break;
        }
        
        try {
            // Check if subscription already exists
            $stmt = $pdo->prepare("
                SELECT id FROM push_subscriptions 
                WHERE endpoint = ?
            ");
            $stmt->execute([$subscription['endpoint']]);
            
            if ($stmt->fetch()) {
                // Update existing
                $stmt = $pdo->prepare("
                    UPDATE push_subscriptions 
                    SET p256dh = ?, auth = ?, patient_id = ?, updated_at = NOW()
                    WHERE endpoint = ?
                ");
                $stmt->execute([
                    $subscription['keys']['p256dh'],
                    $subscription['keys']['auth'],
                    $_SESSION['patient_id'],
                    $subscription['endpoint']
                ]);
            } else {
                // Insert new
                $stmt = $pdo->prepare("
                    INSERT INTO push_subscriptions (patient_id, endpoint, p256dh, auth, created_at)
                    VALUES (?, ?, ?, ?, NOW())
                ");
                $stmt->execute([
                    $_SESSION['patient_id'],
                    $subscription['endpoint'],
                    $subscription['keys']['p256dh'],
                    $subscription['keys']['auth']
                ]);
            }
            
            $response = ['success' => true, 'message' => 'Subscription saved'];
        } catch (Exception $e) {
            $response['message'] = 'Failed to save subscription';
            error_log("Push subscription error: " . $e->getMessage());
        }
        break;
        
    case 'unsubscribe':
        // Remove push subscription
        $input = json_decode(file_get_contents('php://input'), true);
        $endpoint = $input['endpoint'] ?? '';
        
        if ($endpoint) {
            try {
                $stmt = $pdo->prepare("DELETE FROM push_subscriptions WHERE endpoint = ?");
                $stmt->execute([$endpoint]);
                $response = ['success' => true, 'message' => 'Unsubscribed'];
            } catch (Exception $e) {
                $response['message'] = 'Failed to unsubscribe';
            }
        }
        break;
        
    default:
        $response['message'] = 'Invalid action';
}

echo json_encode($response);
