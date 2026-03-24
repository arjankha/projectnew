<?php
session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/permission_check.php';

// Function to adjust color brightness for gradients
function adjustBrightness($hex, $steps) {
    // Steps should be between -255 and 255. Negative = darker, positive = lighter
    $steps = max(-255, min(255, $steps));

    // Normalize into a six character long hex string
    $hex = str_replace('#', '', $hex);
    if (strlen($hex) == 3) {
        $hex = str_repeat(substr($hex,0,1), 2).str_repeat(substr($hex,1,1), 2).str_repeat(substr($hex,2,1), 2);
    }

    // Split into three parts: R, G and B
    $color_parts = str_split($hex, 2);
    $return = '#';

    foreach ($color_parts as $color) {
        $color   = hexdec($color); // Convert to decimal
        $color   = max(0,min(255,$color + $steps)); // Adjust color
        $return .= str_pad(dechex($color), 2, '0', STR_PAD_LEFT); // Make two char hex code
    }

    return $return;
}

// Get database connection
$pdo = getDatabaseConnection();

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ../auth/login.php');
    exit();
}

$errors = [];
$success_message = '';
$selected_service = null;
$selected_counter = null;
$current_serving_token = null;
$step = 1; // 1: Select Service, 2: Select Counter, 3: Token Management

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Step 1: Service Selection
    if (isset($_POST['select_service'])) {
        $service_id = intval($_POST['service_id']);
        
        // Get service details
        $service_stmt = $pdo->prepare("
            SELECT qs.*, sg.name as service_group_name,
                   COUNT(DISTINCT sc.id) as counter_count,
                   COUNT(DISTINCT qt.id) as waiting_tokens
            FROM queue_services qs
            LEFT JOIN service_groups sg ON qs.service_group_id = sg.id
            LEFT JOIN service_counters sc ON qs.id = sc.service_id AND sc.status = 'active'
            LEFT JOIN queue_tokens qt ON qs.id = qt.service_id 
                AND qt.status = 'waiting' 
                AND DATE(qt.issued_at) = CURDATE()
            WHERE qs.id = ? AND qs.status = 'active'
            GROUP BY qs.id
        ");
        $service_stmt->execute([$service_id]);
        $selected_service = $service_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($selected_service) {
            $step = 2;
        } else {
            $errors[] = "Selected service not found or inactive.";
        }
    }
    
    // Step 2: Counter Selection
    elseif (isset($_POST['select_counter'])) {
        $service_id = intval($_POST['service_id']);
        $counter_id = intval($_POST['counter_id']);
        
        // Verify service and counter
        $verify_stmt = $pdo->prepare("
            SELECT qs.*, sc.counter_name, sc.location, sg.name as service_group_name
            FROM queue_services qs
            LEFT JOIN service_groups sg ON qs.service_group_id = sg.id
            JOIN service_counters sc ON qs.id = sc.service_id AND sc.status = 'active'
            WHERE qs.id = ? AND sc.id = ? AND qs.status = 'active'
        ");
        $verify_stmt->execute([$service_id, $counter_id]);
        $verification = $verify_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($verification) {
            $selected_service = $verification;
            $selected_counter = [
                'id' => $counter_id,
                'counter_name' => $verification['counter_name'],
                'location' => $verification['location']
            ];
            
            // Check if there's already a token being served at this counter
            $serving_stmt = $pdo->prepare("
                SELECT qt.*, qs.name as service_name, qs.token_prefix
                FROM queue_tokens qt
                JOIN queue_services qs ON qt.service_id = qs.id
                WHERE qt.counter_id = ? AND qt.status = 'serving' AND DATE(qt.issued_at) = CURDATE()
                ORDER BY qt.called_at DESC
                LIMIT 1
            ");
            $serving_stmt->execute([$counter_id]);
            $current_serving_token = $serving_stmt->fetch(PDO::FETCH_ASSOC);
            
            $step = 3;
        } else {
            $errors[] = "Invalid service or counter selection.";
            $step = 1;
        }
    }
    
    // Token Actions
    elseif (isset($_POST['action'])) {
        $action = $_POST['action'];
        $service_id = isset($_POST['service_id']) ? intval($_POST['service_id']) : 0;
        $counter_id = isset($_POST['counter_id']) ? intval($_POST['counter_id']) : 0;
        
        // Validate required parameters
        if (!$service_id || !$counter_id) {
            $errors[] = "Missing service or counter information.";
            error_log("Missing required parameters: service_id=$service_id, counter_id=$counter_id");
            header("HTTP/1.1 400 Bad Request");
            exit();
        }
        
        // Debug output
        error_log("Processing action: $action, Service: $service_id, Counter: $counter_id");
        
        try {
            // Start transaction only if not already in one
            if (!$pdo->inTransaction()) {
                $pdo->beginTransaction();
            }
            
            // Debug: Log the action being performed
            error_log("Action: $action, Service ID: $service_id, Counter ID: $counter_id");
            
            switch ($action) {
                case 'next':
                    // Check if there's a current serving token
                    $current_serving_stmt = $pdo->prepare("
                        SELECT id, called_at FROM queue_tokens 
                        WHERE service_id = ? AND status = 'serving' AND DATE(issued_at) = CURDATE()
                    ");
                    $current_serving_stmt->execute([$service_id]);
                    $current_serving = $current_serving_stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($current_serving) {
                        // Calculate service time for the current serving token
                        $service_time = 0;
                        if ($current_serving['called_at']) {
                            $called_time = new DateTime($current_serving['called_at']);
                            $current_time = new DateTime();
                            $service_time = round(($current_time->getTimestamp() - $called_time->getTimestamp()) / 60); // in minutes
                        }
                        
                        // Complete the current serving token with service time
                        $complete_stmt = $pdo->prepare("
                            UPDATE queue_tokens 
                            SET status = 'completed', 
                                completed_at = NOW(),
                                service_time = ?
                            WHERE id = ?
                        ");
                        $complete_stmt->execute([$service_time, $current_serving['id']]);
                        error_log("Completed token: " . $current_serving['id'] . " with service time: $service_time minutes");
                    }
                    
                    // Get next waiting token based on priority with row locking
                    $next_token_stmt = $pdo->prepare("
                        SELECT qt.id, qt.issued_at, qt.status, qt.token_number, qs.token_prefix 
                        FROM queue_tokens qt
                        JOIN queue_services qs ON qt.service_id = qs.id
                        WHERE qt.service_id = ? 
                        AND qt.status = 'waiting' 
                        AND qt.counter_id IS NULL
                        AND DATE(qt.issued_at) = CURDATE()
                        ORDER BY 
                            CASE qt.priority 
                                WHEN 'emergency' THEN 1 
                                WHEN 'urgent' THEN 2 
                                ELSE 3 
                            END,
                            qt.issued_at ASC 
                        LIMIT 1
                        FOR UPDATE"); // Add row-level locking
                    $next_token_stmt->execute([$service_id]);
                    $next_token = $next_token_stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($next_token) {
                        // Verify token is still in waiting status
                        if ($next_token['status'] !== 'waiting') {
                            throw new Exception("Token status changed while processing. Please try again.");
                        }

                        // Calculate waiting time
                        $issued_time = new DateTime($next_token['issued_at']);
                        $current_time = new DateTime();
                        $waiting_time = round(($current_time->getTimestamp() - $issued_time->getTimestamp()) / 60); // in minutes
                        
                        // Add a timestamp check to prevent concurrent updates
                        $verify_stmt = $pdo->prepare("
                            SELECT id FROM queue_tokens 
                            WHERE id = ? AND status = 'waiting' 
                            AND (updated_at IS NULL OR updated_at = updated_at)
                            FOR UPDATE
                        ");
                        $verify_stmt->execute([$next_token['id']]);
                        if (!$verify_stmt->fetch()) {
                            throw new Exception("Token was modified by another user. Please try again.");
                        }
                        
                        // Update next token to serving with timestamps and user info
                        $call_stmt = $pdo->prepare("
                            UPDATE queue_tokens 
                            SET status = 'serving', 
                                called_at = NOW(), 
                                counter_id = ?,
                                served_by = ?,
                                waiting_time = ?,
                                updated_at = NOW()
                            WHERE id = ? AND status = 'waiting'
                        ");
                        if (!$call_stmt->execute([$counter_id, $_SESSION['user_id'], $waiting_time, $next_token['id']])) {
                            throw new Exception("Failed to update token status. Please try again.");
                        }
                        
                        // Verify the update was successful
                        if ($call_stmt->rowCount() === 0) {
                            throw new Exception("Token status was changed by another user. Please try again.");
                        }
                        
                        $success_message = "Next token called successfully!";
                        error_log("Called next token: " . $next_token['id'] . " with waiting time: $waiting_time minutes");
                    } else {
                        $success_message = "No more waiting tokens available.";
                        error_log("No waiting tokens available");
                    }
                    break;
                    
                case 'reannounce':
                    try {
                        // Begin debugging
                        error_log("Entering reannounce case");
                        
                        // Check all required parameters
                        if (!isset($_POST['token_id'])) {
                            throw new Exception("Token ID is missing");
                        }
                        if (!isset($_POST['service_id'])) {
                            throw new Exception("Service ID is missing");
                        }
                        if (!isset($_POST['counter_id'])) {
                            throw new Exception("Counter ID is missing");
                        }

                        $token_id = intval($_POST['token_id']);
                        $service_id = intval($_POST['service_id']);
                        $counter_id = intval($_POST['counter_id']);
                        error_log("Processing reannounce - Token ID: $token_id, Service ID: $service_id, Counter ID: $counter_id");

                        // First check if the token exists and get its current status
                        $check_token = $pdo->prepare("
                            SELECT qt.id, qt.service_id, qt.status, qt.counter_id, 
                                   qt.token_number, qs.token_prefix
                            FROM queue_tokens qt
                            JOIN queue_services qs ON qt.service_id = qs.id
                            WHERE qt.id = ?
                        ");
                        $check_token->execute([$token_id]);
                        $token_data = $check_token->fetch(PDO::FETCH_ASSOC);
                        
                        error_log("Token data found: " . json_encode($token_data));
                        
                        // Detailed validation with specific error messages
                        if (!$token_data) {
                            throw new Exception("Token not found");
                        }
                        
                        if ($token_data['status'] !== 'serving') {
                            error_log("Current token status: " . $token_data['status']);
                            throw new Exception("Token is not currently in serving status");
                        }
                        
                        if ($token_data['counter_id'] != $counter_id) {
                            error_log("Token counter ID: " . $token_data['counter_id'] . ", Requested counter ID: " . $counter_id);
                            throw new Exception("This token is assigned to a different counter");
                        }

                        if (!$token_data) {
                            error_log("Token not found or not currently being served at this counter");
                            throw new Exception("This token is not currently being served at your counter");
                        }

                        // Prepare the update statement
                        $reannounce_stmt = $pdo->prepare("
                            UPDATE queue_tokens 
                            SET called_at = NOW(),
                                updated_at = NOW()
                            WHERE id = ? 
                            AND status = 'serving' 
                            AND counter_id = ?
                        ");
                        
                        error_log("Prepared update statement for token reannouncement");

                        error_log("Executing reannounce update for token: $token_id, counter: $counter_id");
                        
                        try {
                            // Execute the update
                            $reannounce_result = $reannounce_stmt->execute([$token_id, $counter_id]);
                            error_log("Update execution completed with result: " . ($reannounce_result ? 'true' : 'false'));
                            
                            if (!$reannounce_result) {
                                $error_info = $reannounce_stmt->errorInfo();
                                error_log("Update failed with error: " . json_encode($error_info));
                                throw new Exception("Failed to update token: " . $error_info[2]);
                            }

                            $rows_affected = $reannounce_stmt->rowCount();
                            error_log("Rows affected by update: $rows_affected");
                            
                            if ($rows_affected === 0) {
                                throw new Exception("Token state has changed. Please refresh and try again.");
                            }

                            error_log("Update successful");
                            
                        } catch (PDOException $e) {
                            error_log("Database error during reannouncement: " . $e->getMessage());
                            error_log("Stack trace: " . $e->getTraceAsString());
                            throw new Exception("Database error: " . $e->getMessage());
                        }

                        // If we reach here, the update was successful
                        if ($pdo->inTransaction()) {
                            error_log("Committing transaction");
                            $pdo->commit();
                            error_log("Transaction committed successfully");
                        }
                        
                        $success_message = "Token reannounced successfully";
                        error_log("Reannouncement completed successfully for token: $token_id");
                        
                        // Send success response
                        header("HTTP/1.1 200 OK");
                        echo json_encode(['success' => true, 'message' => $success_message]);
                        error_log("Sent success response");
                        return;
                    
                    } catch (Exception $e) {
                        error_log("Exception caught in reannounce: " . $e->getMessage());
                        error_log("Stack trace: " . $e->getTraceAsString());
                        
                        if ($pdo->inTransaction()) {
                            error_log("Rolling back transaction");
                            try {
                                $pdo->rollBack();
                                error_log("Transaction rolled back successfully");
                            } catch (Exception $rollbackError) {
                                error_log("Rollback failed: " . $rollbackError->getMessage());
                            }
                        }
                        
                        $errors[] = $e->getMessage();
                        
                        // Send error response
                        header("HTTP/1.1 500 Internal Server Error");
                        header('Content-Type: application/json');
                        echo json_encode([
                            'error' => true,
                            'message' => $e->getMessage()
                        ]);
                        error_log("Sent error response");
                        exit();
                    }
                    break;
                    
                case 'skip':
                    $token_id = intval($_POST['token_id']);
                    
                    // Get and lock the token info
                    $token_info_stmt = $pdo->prepare("
                        SELECT id, status, counter_id, called_at 
                        FROM queue_tokens 
                        WHERE id = ? FOR UPDATE
                    ");
                    $token_info_stmt->execute([$token_id]);
                    $token_info = $token_info_stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if (!$token_info) {
                        throw new Exception("Token not found.");
                    }
                    
                    if ($token_info['status'] !== 'serving') {
                        throw new Exception("Token is not currently being served.");
                    }
                    
                    if ($token_info['counter_id'] != $counter_id) {
                        throw new Exception("Token is assigned to a different counter.");
                    }
                    
                    $service_time = 0;
                    if ($token_info['called_at']) {
                        $called_time = new DateTime($token_info['called_at']);
                        $current_time = new DateTime();
                        $service_time = round(($current_time->getTimestamp() - $called_time->getTimestamp()) / 60); // in minutes
                    }
                    
                    $skip_stmt = $pdo->prepare("
                        UPDATE queue_tokens 
                        SET status = 'no_show',
                            skipped_at = NOW(),
                            service_time = ?,
                            updated_at = NOW()
                        WHERE id = ? AND status = 'serving' AND counter_id = ?
                    ");
                    if (!$skip_stmt->execute([$service_time, $token_id, $counter_id])) {
                        throw new Exception("Failed to skip token.");
                    }
                    
                    if ($skip_stmt->rowCount() === 0) {
                        throw new Exception("Token status was changed. Please refresh and try again.");
                    }
                    
                    $success_message = "Token skipped successfully!";
                    error_log("Skipped token: $token_id with service time: $service_time minutes");
                    break;
                    
                case 'recall_skipped':
                    $token_id = intval($_POST['token_id']);
                    
                    // First check if there's already a serving token
                    $current_serving_check = $pdo->prepare("
                        SELECT qt.id, qs.token_prefix, qt.token_number 
                        FROM queue_tokens qt
                        JOIN queue_services qs ON qt.service_id = qs.id
                        WHERE qt.service_id = ? AND qt.status = 'serving' AND DATE(qt.issued_at) = CURDATE()
                    ");
                    $current_serving_check->execute([$service_id]);
                    $existing_serving = $current_serving_check->fetch(PDO::FETCH_ASSOC);
                    
                    if ($existing_serving) {
                        $current_token = $existing_serving['token_prefix'] . $existing_serving['token_number'];
                        $errors[] = "Cannot recall skipped token - Token $current_token is currently being served. Please complete or skip the current token first.";
                    } else {
                        // Get the token's original issued time to calculate total waiting time
                        $token_info_stmt = $pdo->prepare("
                            SELECT issued_at FROM queue_tokens 
                            WHERE id = ? AND status = 'no_show'
                        ");
                        $token_info_stmt->execute([$token_id]);
                        $token_info = $token_info_stmt->fetch(PDO::FETCH_ASSOC);
                        
                        $total_waiting_time = 0;
                        if ($token_info && $token_info['issued_at']) {
                            $issued_time = new DateTime($token_info['issued_at']);
                            $current_time = new DateTime();
                            $total_waiting_time = round(($current_time->getTimestamp() - $issued_time->getTimestamp()) / 60); // in minutes
                        }
                        
                        // Recall the skipped token by setting it to serving
                        $recall_stmt = $pdo->prepare("
                            UPDATE queue_tokens 
                            SET status = 'serving', 
                                called_at = NOW(), 
                                counter_id = ?,
                                served_by = ?,
                                waiting_time = ?,
                                recalled_at = NOW()
                            WHERE id = ? AND status = 'no_show'
                        ");
                        $recall_stmt->execute([$counter_id, $_SESSION['user_id'], $total_waiting_time, $token_id]);
                        $success_message = "Skipped token recalled successfully!";
                        error_log("Recalled skipped token: $token_id with total waiting time: $total_waiting_time minutes");
                    }
                    break;
            }
            
            $pdo->commit();
            
            // After action processing, restore service and counter selection
            $restore_stmt = $pdo->prepare("
                SELECT qs.*, sc.counter_name, sc.location, sc.id as counter_id
                FROM queue_services qs
                JOIN service_counters sc ON qs.id = sc.service_id
                WHERE qs.id = ? AND sc.id = ? AND qs.status = 'active' AND sc.status = 'active'
            ");
            $restore_stmt->execute([$service_id, $counter_id]);
            $restoration = $restore_stmt->fetch(PDO::FETCH_ASSOC);
            
            error_log("Restoration query executed, found: " . ($restoration ? 'yes' : 'no'));
            
            if ($restoration) {
                $selected_service = $restoration;
                $selected_counter = [
                    'id' => $restoration['counter_id'],
                    'counter_name' => $restoration['counter_name'],
                    'location' => $restoration['location']
                ];
                $step = 3;
                
                // Refresh current serving token after actions
                $serving_stmt = $pdo->prepare("
                    SELECT qt.*, qs.name as service_name, qs.token_prefix
                    FROM queue_tokens qt
                    JOIN queue_services qs ON qt.service_id = qs.id
                    WHERE qt.counter_id = ? AND qt.status = 'serving' AND DATE(qt.issued_at) = CURDATE()
                    ORDER BY qt.called_at DESC
                    LIMIT 1
                ");
                $serving_stmt->execute([$counter_id]);
                $current_serving_token = $serving_stmt->fetch(PDO::FETCH_ASSOC);
                
                error_log("Step set to: $step, Current serving token: " . ($current_serving_token ? 'found' : 'none'));
            } else {
                error_log("Failed to restore service and counter selection");
                $errors[] = "Failed to restore selection after action";
                $step = 1; // Fallback to step 1
            }
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = "Error processing action: " . $e->getMessage();
            error_log("Database error: " . $e->getMessage());
        }
    }
    
    // Reset to start
    elseif (isset($_POST['reset'])) {
        $selected_service = null;
        $selected_counter = null;
        $current_serving_token = null;
        $step = 1;
    }
}

// Get all active services for step 1
if ($step == 1) {
    $services_stmt = $pdo->prepare("
        SELECT qs.*, sg.name as service_group_name,
               COUNT(DISTINCT sc.id) as counter_count,
               COUNT(DISTINCT qt_waiting.id) as waiting_tokens,
               COUNT(DISTINCT qt_serving.id) as serving_tokens
        FROM queue_services qs
        LEFT JOIN service_groups sg ON qs.service_group_id = sg.id
        LEFT JOIN service_counters sc ON qs.id = sc.service_id AND sc.status = 'active'
        LEFT JOIN queue_tokens qt_waiting ON qs.id = qt_waiting.service_id 
            AND qt_waiting.status = 'waiting' 
            AND DATE(qt_waiting.issued_at) = CURDATE()
        LEFT JOIN queue_tokens qt_serving ON qs.id = qt_serving.service_id 
            AND qt_serving.status = 'serving' 
            AND DATE(qt_serving.issued_at) = CURDATE()
        WHERE qs.status = 'active'
        GROUP BY qs.id, sg.name
        HAVING counter_count > 0
        ORDER BY sg.name, qs.name
    ");
    $services_stmt->execute();
    $all_services = $services_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Group services by service group
    $grouped_services = [];
    foreach ($all_services as $service) {
        $group_name = $service['service_group_name'] ?? 'Other Services';
        if (!isset($grouped_services[$group_name])) {
            $grouped_services[$group_name] = [];
        }
        $grouped_services[$group_name][] = $service;
    }
}

// Get counters for selected service in step 2
if ($step == 2 && $selected_service) {
    $counters_stmt = $pdo->prepare("
        SELECT sc.*, 
               COUNT(DISTINCT qt_serving.id) as current_serving,
               uc.user_id,
               u.full_name as operator_name
        FROM service_counters sc
        LEFT JOIN queue_tokens qt_serving ON sc.id = qt_serving.counter_id 
            AND qt_serving.status = 'serving' 
            AND DATE(qt_serving.issued_at) = CURDATE()
        LEFT JOIN user_counters uc ON sc.id = uc.counter_id AND uc.is_active = 1
        LEFT JOIN users u ON uc.user_id = u.id
        WHERE sc.service_id = ? AND sc.status = 'active'
        GROUP BY sc.id
        ORDER BY sc.counter_name
    ");
    $counters_stmt->execute([$selected_service['id']]);
    $counters = $counters_stmt->fetchAll(PDO::FETCH_ASSOC);
}

$pageTitle = "Call Token";
require_once __DIR__ . '/../includes/header.php';
?>

<style>
    body {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        min-height: 100vh;
    }

    .service-card, .counter-card {
        transition: all 0.3s ease;
        cursor: pointer;
        height: 100%;
        border: 2px solid transparent;
        border-radius: 15px;
        overflow: hidden;
    }
    
    .service-card:hover, .counter-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        border-color: var(--service-color, #1572e8);
    }

    /* Service Group Styles */
    .service-group {
        background: rgba(255, 255, 255, 0.9);
        border-radius: 15px;
        margin-bottom: 30px;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        overflow: hidden;
        border: 1px solid #e9ecef;
    }

    .service-group-header {
        background: linear-gradient(135deg, #1572e8, #0d47a1);
        color: white;
        padding: 20px 25px;
        font-weight: 600;
        font-size: 1.2rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .service-group-header i {
        margin-right: 10px;
    }

    .service-colors-preview {
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .color-dot {
        width: 12px;
        height: 12px;
        border-radius: 50%;
        border: 2px solid rgba(255, 255, 255, 0.8);
        display: inline-block;
    }

    .color-more {
        font-size: 0.8rem;
        color: rgba(255, 255, 255, 0.9);
        font-weight: 500;
    }

    .service-group-content {
        padding: 25px;
    }
    
    .service-icon {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 15px;
        color: white;
        font-size: 1.5rem;
        background: linear-gradient(135deg, var(--service-color, #1572e8), var(--service-color-dark, #0d47a1));
    }
    
    .token-display {
        font-size: 3rem;
        font-weight: bold;
        color: var(--bs-primary);
    }
    
    .stat-number {
        font-size: 1.8rem;
        font-weight: bold;
    }

    .step-indicator {
        text-align: center;
        padding: 15px;
        border-radius: 10px;
        background: #f8f9fa;
        position: relative;
    }

    .step-indicator.active {
        background: linear-gradient(135deg, #1572e8, #0d47a1);
        color: white;
    }

    .step-number {
        display: inline-block;
        width: 30px;
        height: 30px;
        line-height: 30px;
        border-radius: 50%;
        background: #dee2e6;
        color: #6c757d;
        font-weight: bold;
        margin-bottom: 5px;
    }

    .step-indicator.active .step-number {
        background: rgba(255, 255, 255, 0.2);
        color: white;
    }

    .step-title {
        display: block;
        font-size: 0.9rem;
        font-weight: 500;
    }
    
    /* Beautiful Calling Station Animations */
    @keyframes pulse {
        0% {
            box-shadow: 0 0 0 0 rgba(0, 255, 136, 0.7);
        }
        70% {
            box-shadow: 0 0 0 10px rgba(0, 255, 136, 0);
        }
        100% {
            box-shadow: 0 0 0 0 rgba(0, 255, 136, 0);
        }
    }
    
    @keyframes float {
        0%, 100% { transform: translateY(0px); }
        50% { transform: translateY(-10px); }
    }
    
    @keyframes shimmer {
        0% { background-position: -200px 0; }
        100% { background-position: calc(200px + 100%) 0; }
    }
    
    .pulse-animation {
        animation: pulse 2s infinite;
    }
    
    .float-animation {
        animation: float 3s ease-in-out infinite;
    }
    
    .shimmer-text {
        background: linear-gradient(90deg, #f0f0f0 25%, #ffffff 50%, #f0f0f0 75%);
        background-size: 200px 100%;
        background-repeat: no-repeat;
        animation: shimmer 2s infinite;
        -webkit-background-clip: text;
        background-clip: text;
    }
    
    .glass-effect {
        backdrop-filter: blur(20px);
        background: rgba(255, 255, 255, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.2);
    }
    
    .gradient-border {
        background: linear-gradient(45deg, #667eea, #764ba2, #f093fb, #f5576c);
        background-size: 300% 300%;
        animation: gradient-shift 3s ease infinite;
        padding: 3px;
        border-radius: 15px;
    }
    
    @keyframes gradient-shift {
        0% { background-position: 0% 50%; }
        50% { background-position: 100% 50%; }
        100% { background-position: 0% 50%; }
    }
    
    .station-icon-wrapper {
        background: linear-gradient(45deg, #667eea, #764ba2);
        box-shadow: 0 8px 32px rgba(102, 126, 234, 0.3);
        transition: all 0.3s ease;
    }
    
    .station-icon-wrapper:hover {
        transform: scale(1.1);
        box-shadow: 0 12px 40px rgba(102, 126, 234, 0.5);
    }
    
    .text-white-75 {
        color: rgba(255, 255, 255, 0.75) !important;
    }
    
    .text-white-50 {
        color: rgba(255, 255, 255, 0.5) !important;
    }
    
    /* Mobile-first responsive enhancements */
    @media (max-width: 767.98px) {
        .display-2 {
            font-size: 3.5rem !important;
        }
        
        .card {
            margin-bottom: 1rem;
        }
        
        .btn-lg {
            padding: 0.75rem 1.5rem;
            font-size: 1.1rem;
        }
        
        .card-body {
            padding: 1rem;
        }
        
        .mobile-action-btn {
            min-height: 60px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .service-group-header {
            padding: 15px 20px;
            font-size: 1.1rem;
            flex-direction: column;
            gap: 10px;
            text-align: center;
        }

        .service-group-content {
            padding: 15px;
        }

        .service-icon {
            width: 50px;
            height: 50px;
            font-size: 1.2rem;
        }
        
        /* Enhanced mobile spacing */
        .order-1 {
            margin-bottom: 1rem;
        }
        
        .order-2 {
            margin-bottom: 1rem;
        }
        
        /* Mobile-optimized gradients */
        .card.border-success {
            background: linear-gradient(145deg, #d4edda 0%, #c3e6cb 100%);
        }
        
        .card.border-primary {
            background: linear-gradient(145deg, #cce7ff 0%, #b8d4ff 100%);
        }
        
        /* Touch-friendly button sizing */
        .btn-lg.w-100 {
            min-height: 60px;
            font-weight: 600;
        }
    }
    
    /* Large mobile devices and tablets */
    @media (max-width: 991.98px) {
        .gradient-border {
            margin-bottom: 1.5rem;
        }
        
        .station-icon-wrapper {
            width: 70px !important;
            height: 70px !important;
        }
        
        .float-animation {
            animation-duration: 2s;
        }
    }
    
    .btn-action {
        min-width: 120px;
        padding: 0.75rem 1.5rem;
        font-size: 1rem;
        font-weight: 500;
    }
    
    .card {
        border: 1px solid var(--bs-border-color);
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    
    .priority-badge {
        font-size: 0.85rem;
        padding: 0.4rem 0.8rem;
    }
</style>

<body>
    <div class="wrapper">
        <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
        <div class="main-panel">
            <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

            <div class="container">
                <div class="page-inner">
                    <!-- Beautiful Page Header -->
                    <div class="gradient-border mb-4">
                        <div class="p-4" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 12px; color: white;">
                            <div class="d-flex align-items-center justify-content-between flex-column flex-md-row">
                                <div class="d-flex align-items-center">
                                    <div class="float-animation me-4">
                                        <div class="station-icon-wrapper rounded-circle p-3" style="width: 80px; height: 80px; display: flex; align-items: center; justify-content: center;">
                                            <i class="fas fa-bullhorn text-white" style="font-size: 2rem;"></i>
                                        </div>
                                    </div>
                                    <div>
                                        <h2 class="fw-bold mb-2 text-white shimmer-text">🏥 Token Calling Station</h2>
                                        <p class="mb-0 text-white-75">
                                            <i class="fas fa-microphone me-2"></i>
                                            Queue Management System
                                        </p>
                                        <small class="text-white-50">
                                            <i class="fas fa-user me-1"></i>
                                            Operator: <strong><?php echo htmlspecialchars($_SESSION['username'] ?? 'Staff'); ?></strong>
                                            <span class="ms-3">
                                                <i class="fas fa-clock me-1"></i>
                                                <?php echo date('l, F j, Y - g:i A'); ?>
                                            </span>
                                        </small>
                                    </div>
                                </div>
                                <div class="py-2 py-md-0">
                                    <a href="index.php" class="btn btn-light btn-lg shadow">
                                        <i class="fas fa-tachometer-alt me-2"></i>
                                        Dashboard
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Error Messages -->
                    <?php if (!empty($errors)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <h5><i class="icon fas fa-ban"></i> Error!</h5>
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Success Messages -->
            <?php if ($success_message): ?>
                <script>
                document.addEventListener('DOMContentLoaded', function() {
                    // Create and show success popup
                    showSuccessPopup('<?php echo addslashes($success_message); ?>');
                });
                </script>
            <?php endif; ?>

            <!-- Progress Steps -->
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="step-indicator <?php echo $step >= 1 ? 'active' : ''; ?>">
                                <span class="step-number">1</span>
                                <span class="step-title">Select Service</span>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="step-indicator <?php echo $step >= 2 ? 'active' : ''; ?>">
                                <span class="step-number">2</span>
                                <span class="step-title">Select Counter</span>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="step-indicator <?php echo $step >= 3 ? 'active' : ''; ?>">
                                <span class="step-number">3</span>
                                <span class="step-title">Call Token</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($step == 1): ?>
                <!-- Step 1: Service Selection -->
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h3 class="card-title"><i class="fas fa-list"></i> Step 1: Select Queue Service</h3>
                    </div>
                    <div class="card-body">
                        <?php if (empty($grouped_services)): ?>
                            <div class="alert alert-warning">
                                <h4><i class="icon fas fa-exclamation-triangle"></i> No Services Available</h4>
                                <p>No active queue services with assigned counters found.</p>
                                <a href="index.php" class="btn btn-primary">Back to Dashboard</a>
                            </div>
                        <?php else: ?>
                            <?php foreach ($grouped_services as $group_name => $services): ?>
                                <div class="service-group">
                                    <div class="service-group-header">
                                        <div>
                                            <i class="fas fa-layer-group"></i> <?php echo htmlspecialchars($group_name); ?>
                                        </div>
                                        <div class="service-colors-preview">
                                            <?php foreach (array_slice($services, 0, 4) as $service): ?>
                                                <span class="color-dot" style="background-color: <?php echo $service['service_color'] ?? '#1572e8'; ?>"></span>
                                            <?php endforeach; ?>
                                            <?php if (count($services) > 4): ?>
                                                <span class="color-more">+<?php echo count($services) - 4; ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="service-group-content">
                                        <div class="row g-3">
                                            <?php foreach ($services as $service): ?>
                                                <div class="col-md-6 col-lg-4">
                                                    <div class="service-card" 
                                                         style="--service-color: <?php echo $service['service_color'] ?? '#1572e8'; ?>; --service-color-dark: <?php echo adjustBrightness($service['service_color'] ?? '#1572e8', -20); ?>;">
                                                        <div class="card h-100">
                                                            <div class="card-body">
                                                                <div class="service-icon">
                                                                    <i class="fas fa-stethoscope"></i>
                                                                </div>
                                                                
                                                                <h5 class="card-title"><?php echo htmlspecialchars($service['name']); ?></h5>
                                                                <p class="card-text text-muted"><?php echo htmlspecialchars($service['description'] ?? 'No description available'); ?></p>
                                                                
                                                                <div class="service-stats mb-3">
                                                                    <div class="row text-center">
                                                                        <div class="col-4">
                                                                            <div class="stat-item">
                                                                                <div class="stat-number" style="color: <?php echo $service['service_color'] ?? '#1572e8'; ?>;"><?php echo $service['counter_count']; ?></div>
                                                                                <div class="stat-label">Counters</div>
                                                                            </div>
                                                                        </div>
                                                                        <div class="col-4">
                                                                            <div class="stat-item">
                                                                                <div class="stat-number text-warning"><?php echo $service['waiting_tokens']; ?></div>
                                                                                <div class="stat-label">Waiting</div>
                                                                            </div>
                                                                        </div>
                                                                        <div class="col-4">
                                                                            <div class="stat-item">
                                                                                <div class="stat-number text-success"><?php echo $service['serving_tokens']; ?></div>
                                                                                <div class="stat-label">Serving</div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                
                                                                <form method="POST">
                                                                    <input type="hidden" name="service_id" value="<?php echo $service['id']; ?>">
                                                                    <button type="submit" name="select_service" class="btn w-100" 
                                                                            style="background: linear-gradient(135deg, <?php echo $service['service_color'] ?? '#1572e8'; ?>, <?php echo adjustBrightness($service['service_color'] ?? '#1572e8', -20); ?>); color: white; border: none;">
                                                                        <i class="fas fa-arrow-right"></i> Select Service
                                                                    </button>
                                                                </form>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

            <?php elseif ($step == 2): ?>
                <!-- Step 2: Counter Selection -->
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h3 class="card-title"><i class="fas fa-desktop"></i> Step 2: Select Counter for <?php echo htmlspecialchars($selected_service['name']); ?></h3>
                        <div class="card-tools">
                            <form method="POST" style="display: inline;">
                                <button type="submit" name="reset" class="btn btn-tool">
                                    <i class="fas fa-arrow-left"></i> Back to Services
                                </button>
                            </form>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (empty($counters)): ?>
                            <div class="alert alert-warning">
                                <h4><i class="icon fas fa-exclamation-triangle"></i> No Counters Available</h4>
                                <p>No active counters are assigned to this service.</p>
                                <form method="POST">
                                    <button type="submit" name="reset" class="btn btn-primary">Back to Services</button>
                                </form>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach ($counters as $counter): ?>
                                    <div class="col-md-6 col-lg-4 mb-3">
                                        <div class="counter-selection-card">
                                            <div class="card h-100">
                                                <div class="card-body">
                                                    <h5 class="card-title"><?php echo htmlspecialchars($counter['counter_name']); ?></h5>
                                                    <p class="card-text">
                                                        <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($counter['location'] ?? 'No location specified'); ?>
                                                    </p>
                                                    
                                                    <?php if ($counter['operator_name']): ?>
                                                        <p class="card-text">
                                                            <i class="fas fa-user"></i> <?php echo htmlspecialchars($counter['operator_name']); ?>
                                                        </p>
                                                    <?php endif; ?>
                                                    
                                                    <div class="mb-3">
                                                        <span class="badge bg-<?php echo $counter['current_serving'] > 0 ? 'success' : 'secondary'; ?>">
                                                            <?php echo $counter['current_serving'] > 0 ? 'Currently Serving' : 'Available'; ?>
                                                        </span>
                                                    </div>
                                                    
                                                    <form method="POST">
                                                        <input type="hidden" name="service_id" value="<?php echo $selected_service['id']; ?>">
                                                        <input type="hidden" name="counter_id" value="<?php echo $counter['id']; ?>">
                                                        <button type="submit" name="select_counter" class="btn btn-info w-100">
                                                            <i class="fas fa-arrow-right"></i> Select Counter
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            <?php elseif ($step == 3): ?>
                <!-- Step 3: Token Management -->
                <div class="row">
                    <!-- Enhanced Current Selection Info - Order 3 on mobile, 1 on desktop -->
                    <div class="col-md-4 order-3 order-md-1">
                        <!-- Beautiful Service & Counter Card -->
                        <div class="card border-0 shadow-lg" style="background: linear-gradient(135deg, <?php echo $selected_service['service_color'] ?? '#667eea'; ?> 0%, <?php echo adjustBrightness($selected_service['service_color'] ?? '#667eea', -30); ?> 100%); color: white;">
                            <div class="card-header border-0" style="background: rgba(255,255,255,0.1); backdrop-filter: blur(10px);">
                                <h3 class="card-title text-white mb-0">
                                    <i class="fas fa-bullhorn"></i> Active Calling Station
                                </h3>
                                <div class="card-tools">
                                    <form method="POST" style="display: inline;">
                                        <button type="submit" name="reset" class="btn btn-sm btn-light">
                                            <i class="fas fa-arrow-left"></i> Change Setup
                                        </button>
                                    </form>
                                </div>
                            </div>
                            <div class="card-body text-center py-4">
                                <!-- Service Display -->
                                <div class="mb-4">
                                    <div class="d-flex align-items-center justify-content-center mb-2">
                                        <div class="bg-white rounded-circle p-3 me-3" style="width: 60px; height: 60px; display: flex; align-items: center; justify-content: center;">
                                            <i class="fas fa-medical-kit" style="font-size: 1.5rem; color: <?php echo $selected_service['service_color'] ?? '#1572e8'; ?>;"></i>
                                        </div>
                                        <div class="text-start">
                                            <small class="text-white-50 text-uppercase fw-bold">Service</small>
                                            <h4 class="text-white mb-0 fw-bold"><?php echo htmlspecialchars($selected_service['name']); ?></h4>
                                            <?php if (isset($selected_service['service_group_name'])): ?>
                                                <small class="text-white-75">
                                                    <i class="fas fa-layer-group me-1"></i>
                                                    <?php echo htmlspecialchars($selected_service['service_group_name']); ?>
                                                </small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <!-- Counter Display -->
                                <div class="mb-3">
                                    <div class="d-flex align-items-center justify-content-center">
                                        <div class="bg-white rounded-circle p-3 me-3" style="width: 60px; height: 60px; display: flex; align-items: center; justify-content: center;">
                                            <i class="fas fa-desktop text-success" style="font-size: 1.5rem;"></i>
                                        </div>
                                        <div class="text-start">
                                            <small class="text-white-50 text-uppercase fw-bold">Counter</small>
                                            <h4 class="text-white mb-0 fw-bold"><?php echo htmlspecialchars($selected_counter['counter_name']); ?></h4>
                                            <small class="text-white-75">
                                                <i class="fas fa-map-marker-alt"></i> 
                                                <?php echo htmlspecialchars($selected_counter['location'] ?? 'Location not specified'); ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>

                                <!-- Status Indicator -->
                                <div class="mt-4">
                                    <div class="d-flex align-items-center justify-content-center">
                                        <div class="pulse-animation me-2" style="width: 12px; height: 12px; background: #00ff88; border-radius: 50%; animation: pulse 2s infinite;"></div>
                                        <span class="text-white fw-bold">READY TO SERVE</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Queue Statistics -->
                        <?php
                        // Get queue statistics for this service
                        $stats_stmt = $pdo->prepare("
                            SELECT 
                                COUNT(CASE WHEN status = 'waiting' THEN 1 END) as waiting_count,
                                COUNT(CASE WHEN status = 'serving' THEN 1 END) as serving_count,
                                COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_count,
                                COUNT(CASE WHEN status = 'no_show' THEN 1 END) as skipped_count
                            FROM queue_tokens 
                            WHERE service_id = ? AND DATE(issued_at) = CURDATE()
                        ");
                        $stats_stmt->execute([$selected_service['id']]);
                        $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
                        ?>
                        
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title"><i class="fas fa-chart-bar"></i> Today's Queue</h3>
                            </div>
                            <div class="card-body">
                                <div class="row text-center">
                                    <div class="col-6 mb-3">
                                        <div class="stat-box">
                                            <h3 class="text-warning"><?php echo $stats['waiting_count']; ?></h3>
                                            <small>Waiting</small>
                                        </div>
                                    </div>
                                    <div class="col-6 mb-3">
                                        <div class="stat-box">
                                            <h3 class="text-primary"><?php echo $stats['serving_count']; ?></h3>
                                            <small>Serving</small>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="stat-box">
                                            <h3 class="text-success"><?php echo $stats['completed_count']; ?></h3>
                                            <small>Completed</small>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="stat-number text-danger"><?php echo $stats['skipped_count']; ?></div>
                                        <small class="text-muted">No Show</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Current Serving Token - Order 1 on mobile, 2 on desktop -->
                    <div class="col-md-4 order-1 order-md-2">
                        <?php if ($current_serving_token): ?>
                            <div class="card shadow-lg" style="border: 3px solid <?php echo $selected_service['service_color'] ?? '#28a745'; ?>;">
                                <div class="card-header text-white" style="background: linear-gradient(135deg, <?php echo $selected_service['service_color'] ?? '#28a745'; ?>, <?php echo adjustBrightness($selected_service['service_color'] ?? '#28a745', -20); ?>);">
                                    <h3 class="card-title mb-0">
                                        <i class="fas fa-ticket-alt"></i> Currently Serving
                                        <span class="badge bg-light ms-2 pulse-animation" style="color: <?php echo $selected_service['service_color'] ?? '#28a745'; ?>;">ACTIVE</span>
                                    </h3>
                                </div>
                                <div class="card-body text-center" style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);">
                                    <h1 class="display-2 mb-3 fw-bold" style="color: <?php echo $selected_service['service_color'] ?? '#28a745'; ?>; text-shadow: 2px 2px 4px rgba(0,0,0,0.1);">
                                        <?php echo htmlspecialchars($current_serving_token['token_prefix'] . $current_serving_token['token_number']); ?>
                                    </h1>
                                    <h4 class="text-dark mb-3"><?php echo htmlspecialchars($current_serving_token['service_name']); ?></h4>
                                    <p class="mt-3">
                                        <span class="badge p-2 fs-6" style="background: <?php echo $selected_service['service_color'] ?? '#28a745'; ?>; color: white;">
                                            <?php echo ucfirst($current_serving_token['priority']); ?> Priority
                                        </span>
                                    </p>
                                    <p class="text-muted mb-0">
                                        <i class="fas fa-clock"></i> Called at: 
                                        <strong><?php echo date('g:i A', strtotime($current_serving_token['called_at'])); ?></strong>
                                    </p>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="card shadow-lg" style="border: 3px solid <?php echo $selected_service['service_color'] ?? '#17a2b8'; ?>;">
                                <div class="card-header text-white" style="background: linear-gradient(135deg, <?php echo $selected_service['service_color'] ?? '#17a2b8'; ?>, <?php echo adjustBrightness($selected_service['service_color'] ?? '#17a2b8', -20); ?>);">
                                    <h3 class="card-title mb-0">
                                        <i class="fas fa-ticket-alt"></i> No Token Serving
                                    </h3>
                                </div>
                                <div class="card-body text-center py-5" style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);">
                                    <div class="float-animation">
                                        <i class="fas fa-ticket-alt fa-4x mb-4" style="color: <?php echo $selected_service['service_color'] ?? '#17a2b8'; ?>; opacity: 0.5;"></i>
                                    </div>
                                    <h5 class="text-muted mb-4">Ready to serve the next customer</h5>
                                    
                                    <!-- Call Next Token Button -->
                                    <form method="POST">
                                        <input type="hidden" name="service_id" value="<?php echo $selected_service['id']; ?>">
                                        <input type="hidden" name="counter_id" value="<?php echo $selected_counter['id']; ?>">
                                        <input type="hidden" name="action" value="next">
                                        <button type="submit" class="btn btn-lg px-4 py-3 shadow" 
                                                style="background: linear-gradient(135deg, <?php echo $selected_service['service_color'] ?? '#28a745'; ?>, <?php echo adjustBrightness($selected_service['service_color'] ?? '#28a745', -20); ?>); color: white; border: none;">
                                            <i class="fas fa-bullhorn me-2"></i> Call Next Token
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Action Buttons - Order 2 on mobile, 3 on desktop -->
                    <div class="col-md-4 order-2 order-md-3">
                        <div class="card shadow-lg" style="border: 3px solid <?php echo $selected_service['service_color'] ?? '#1572e8'; ?>;">
                            <div class="card-header text-white" style="background: linear-gradient(135deg, <?php echo $selected_service['service_color'] ?? '#1572e8'; ?>, <?php echo adjustBrightness($selected_service['service_color'] ?? '#1572e8', -20); ?>);">
                                <h3 class="card-title mb-0">
                                    <i class="fas fa-cogs"></i> Quick Actions
                                </h3>
                            </div>
                            <div class="card-body" style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);">
                                <!-- Mobile-optimized action buttons -->
                                <div class="d-grid gap-3">
                                    <!-- Next Button -->
                                    <form method="POST">
                                        <input type="hidden" name="service_id" value="<?php echo $selected_service['id']; ?>">
                                        <input type="hidden" name="counter_id" value="<?php echo $selected_counter['id']; ?>">
                                        <input type="hidden" name="action" value="next">
                                        <button type="submit" class="btn btn-lg w-100 py-3 shadow" style="background: linear-gradient(135deg, <?php echo $selected_service['service_color'] ?? '#1572e8'; ?>, <?php echo adjustBrightness($selected_service['service_color'] ?? '#1572e8', -20); ?>); color: white; border: none; font-size: 1.2rem;">
                                            <i class="fas fa-forward me-2"></i> 
                                            <span class="d-block d-sm-inline">Call Next Token</span>
                                        </button>
                                    </form>
                                    
                                    <?php if ($current_serving_token): ?>
                                        <!-- Mobile-optimized action row for serving token -->
                                        <div class="row g-2">
                                            <!-- Reannounce Button -->
                                            <div class="col-6">
                                                <button type="button" onclick="reannounceToken(<?php echo $selected_service['id']; ?>, <?php echo $selected_counter['id']; ?>, <?php echo $current_serving_token['id']; ?>)" class="btn w-100 py-3 shadow" style="background: linear-gradient(135deg, #17a2b8, #117a8b); color: white; border: none;">
                                                    <i class="fas fa-bullhorn d-block mb-1"></i>
                                                    <small>Reannounce</small>
                                                </button>
                                            </div>

                                            <!-- Skip Button -->
                                            <div class="col-6">
                                                <form method="POST">
                                                    <input type="hidden" name="service_id" value="<?php echo $selected_service['id']; ?>">
                                                    <input type="hidden" name="counter_id" value="<?php echo $selected_counter['id']; ?>">
                                                    <input type="hidden" name="token_id" value="<?php echo $current_serving_token['id']; ?>">
                                                    <input type="hidden" name="action" value="skip">
                                                    <button type="submit" class="btn w-100 py-3 shadow" style="background: linear-gradient(135deg, #ffc107, #e0a800); color: white; border: none;">
                                                        <i class="fas fa-step-forward d-block mb-1"></i>
                                                        <small>Skip Token</small>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-center py-3">
                                            <i class="fas fa-info-circle text-muted me-2"></i>
                                            <span class="text-muted">Call next token to enable more actions</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Skipped Tokens Section -->
                <?php
                // Get skipped tokens for this service today
                $skipped_tokens_stmt = $pdo->prepare("
                    SELECT qt.*, qs.name as service_name, qs.token_prefix
                    FROM queue_tokens qt
                    JOIN queue_services qs ON qt.service_id = qs.id
                    WHERE qt.service_id = ? AND qt.status = 'no_show' AND DATE(qt.issued_at) = CURDATE()
                    ORDER BY qt.issued_at ASC
                ");
                $skipped_tokens_stmt->execute([$selected_service['id']]);
                $skipped_tokens = $skipped_tokens_stmt->fetchAll(PDO::FETCH_ASSOC);
                ?>
                
                <?php if (!empty($skipped_tokens)): ?>
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title"><i class="fas fa-undo"></i> Skipped Tokens (No Show) - Available for Recall</h3>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <?php foreach ($skipped_tokens as $token): ?>
                                            <div class="col-md-3 mb-3">
                                                <div class="card border-warning">
                                                    <div class="card-body text-center">
                                                        <h4 class="text-warning mb-2">
                                                            <?php echo htmlspecialchars($token['token_prefix'] . $token['token_number']); ?>
                                                        </h4>
                                                        <p class="mb-2">
                                                            <small class="text-muted">
                                                                Priority: <?php echo ucfirst($token['priority']); ?><br>
                                                                Issued: <?php echo date('g:i A', strtotime($token['issued_at'])); ?>
                                                            </small>
                                                        </p>
                                                        
                                                        <!-- Recall Button -->
                                                        <form method="POST">
                                                            <input type="hidden" name="service_id" value="<?php echo $selected_service['id']; ?>">
                                                            <input type="hidden" name="counter_id" value="<?php echo $selected_counter['id']; ?>">
                                                            <input type="hidden" name="token_id" value="<?php echo $token['id']; ?>">
                                                            <input type="hidden" name="action" value="recall_skipped">
                                                            <button type="submit" class="btn btn-warning btn-sm" 
                                                                    <?php echo $current_serving_token ? 'disabled title="Complete current token first"' : ''; ?>>
                                                                <i class="fas fa-undo"></i> Recall
                                                            </button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    
                                    <div class="mt-3">
                                        <?php if ($current_serving_token): ?>
                                            <div class="alert alert-warning">
                                                <i class="fas fa-exclamation-triangle"></i> 
                                                <strong>Cannot recall skipped tokens:</strong> 
                                                Token <strong><?php echo htmlspecialchars($current_serving_token['token_prefix'] . $current_serving_token['token_number']); ?></strong> is currently being served. 
                                                Please complete or skip the current token first.
                                                
                                                <div class="mt-2">
                                                    <form method="POST" style="display: inline;">
                                                        <input type="hidden" name="service_id" value="<?php echo $service_id; ?>">
                                                        <input type="hidden" name="counter_id" value="<?php echo $counter_id; ?>">
                                                        <input type="hidden" name="action" value="complete">
                                                        <button type="submit" class="btn btn-success btn-sm">
                                                            <i class="fas fa-check"></i> Complete Current Token
                                                        </button>
                                                    </form>
                                                    
                                                    <form method="POST" style="display: inline; margin-left: 10px;">
                                                        <input type="hidden" name="service_id" value="<?php echo $service_id; ?>">
                                                        <input type="hidden" name="counter_id" value="<?php echo $counter_id; ?>">
                                                        <input type="hidden" name="action" value="skip">
                                                        <button type="submit" class="btn btn-warning btn-sm">
                                                            <i class="fas fa-step-forward"></i> Skip Current Token
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <p class="text-success mb-0">
                                                <i class="fas fa-check-circle"></i> 
                                                No token is currently being served. You can recall any skipped token below.
                                            </p>
                                        <?php endif; ?>
                                        
                                        <p class="text-muted mb-0 mt-2">
                                            <i class="fas fa-info-circle"></i> 
                                            Total skipped tokens: <strong><?php echo count($skipped_tokens); ?></strong>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Modals for Token Actions -->
                <!-- Complete Token Modal -->
                </div>
            <?php endif; ?>

        </div>
    </div>
    
    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
</div>

<!-- Success Popup Modal -->
<div class="modal fade" id="successModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="false" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-success">
            <div class="modal-body text-center py-4">
                <i class="fas fa-check-circle text-success" style="font-size: 3rem;"></i>
                <h4 class="mt-3 mb-0 text-success" id="successMessage"></h4>
            </div>
        </div>
    </div>
</div>

<!-- Error Popup Modal -->
<div class="modal fade" id="errorModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="false" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-danger">
            <div class="modal-body text-center py-4">
                <i class="fas fa-exclamation-triangle text-danger" style="font-size: 3rem;"></i>
                <h4 class="mt-3 mb-0 text-danger" id="errorMessage"></h4>
            </div>
        </div>
    </div>
</div>

<script>
function showSuccessPopup(message) {
    document.getElementById('successMessage').textContent = message;
    var successModal = new bootstrap.Modal(document.getElementById('successModal'));
    successModal.show();
    
    // Auto close after 2 seconds
    setTimeout(function() {
        successModal.hide();
    }, 2000);
    
    // Add sound effect (optional)
    playNotificationSound('success');
}

function showErrorPopup(message) {
    document.getElementById('errorMessage').textContent = message;
    var errorModal = new bootstrap.Modal(document.getElementById('errorModal'));
    errorModal.show();
    
    // Auto close after 3 seconds
    setTimeout(function() {
        errorModal.hide();
    }, 3000);
    
    // Add sound effect (optional)
    playNotificationSound('error');
}

function playNotificationSound(type) {
    // Create audio context for notification sound
    try {
        const audioContext = new (window.AudioContext || window.webkitAudioContext)();
        const oscillator = audioContext.createOscillator();
        const gainNode = audioContext.createGain();
        
        oscillator.connect(gainNode);
        gainNode.connect(audioContext.destination);
        
        if (type === 'success') {
            // Success sound: pleasant chime
            oscillator.frequency.setValueAtTime(523.25, audioContext.currentTime); // C5
            oscillator.frequency.setValueAtTime(659.25, audioContext.currentTime + 0.1); // E5
            oscillator.frequency.setValueAtTime(783.99, audioContext.currentTime + 0.2); // G5
        } else {
            // Error sound: alert tone
            oscillator.frequency.setValueAtTime(220, audioContext.currentTime); // A3
            oscillator.frequency.setValueAtTime(196, audioContext.currentTime + 0.2); // G3
        }
        
        gainNode.gain.setValueAtTime(0.1, audioContext.currentTime);
        gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.3);
        
        oscillator.start(audioContext.currentTime);
        oscillator.stop(audioContext.currentTime + 0.3);
    } catch (e) {
        // Fallback: browser notification sound not supported
        console.log('Audio notification not supported');
    }
}

// Function to handle token reannouncement
function reannounceToken(serviceId, counterId, tokenId) {
    const formData = new FormData();
    formData.append('action', 'reannounce');
    formData.append('service_id', serviceId);
    formData.append('counter_id', counterId);
    formData.append('token_id', tokenId);

    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json().then(data => ({status: response.status, body: data})))
    .then(({status, body}) => {
        console.log('Response:', status, body); // Debug log
        if (status === 200 && body.success) {
            showSuccessPopup(body.message);
        } else {
            showErrorPopup(body.message || 'Failed to reannounce token');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showErrorPopup('An error occurred while reannouncing the token');
    });
}

// Add keyboard shortcut for quick actions
document.addEventListener('keydown', function(e) {
    // Alt + N for Next
    if (e.altKey && e.key === 'n') {
        e.preventDefault();
        const nextButton = document.querySelector('button[onclick*="next"]') || 
                          document.querySelector('input[value="next"]').closest('form').querySelector('button[type="submit"]');
        if (nextButton && !nextButton.disabled) {
            nextButton.click();
        }
    }
    
    // Alt + R for Reannounce
    if (e.altKey && e.key === 'r') {
        e.preventDefault();
        const reannounceButton = document.querySelector('input[value="reannounce"]');
        if (reannounceButton) {
            reannounceButton.closest('form').querySelector('button[type="submit"]').click();
        }
    }
    
    // Alt + S for Skip
    if (e.altKey && e.key === 's') {
        e.preventDefault();
        const skipButton = document.querySelector('input[value="skip"]');
        if (skipButton) {
            skipButton.closest('form').querySelector('button[type="submit"]').click();
        }
    }
});
</script>

</body>
</html>
