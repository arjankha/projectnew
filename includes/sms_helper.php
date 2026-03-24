<?php
/**
 * SMS Helper Functions
 * Handles SMS sending via various gateways
 */

/**
 * Get SMS settings from database
 */
function getSMSSettings() {
    static $settings = null;
    
    if ($settings === null) {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key LIKE 'sms_%'");
        $settings = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $key = str_replace('sms_', '', $row['setting_key']);
            $settings[$key] = $row['setting_value'];
        }
    }
    
    return $settings;
}

/**
 * Check if SMS is enabled
 */
function isSMSEnabled() {
    $settings = getSMSSettings();
    return isset($settings['enabled']) && $settings['enabled'] == '1';
}

/**
 * Check SMS balance (for supported providers like Sociair)
 * @return array ['success' => bool, 'balance' => string, 'rates' => array]
 */
function checkSMSBalance() {
    $settings = getSMSSettings();
    
    if (empty($settings['api_key'])) {
        return ['success' => false, 'message' => 'API key not configured'];
    }
    
    $provider = $settings['provider'] ?? 'custom';
    
    // Currently only Sociair SMS supports balance check
    if ($provider === 'sociair') {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://sms.sociair.com/api/balance');
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $settings['api_key'],
            'Content-Type: application/json',
            'Accept: application/json'
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            return ['success' => false, 'message' => 'Connection error: ' . $error];
        }
        
        $data = json_decode($response, true);
        
        if ($httpCode === 200 && isset($data['balance'])) {
            return [
                'success' => true,
                'balance' => $data['balance'],
                'rates' => [
                    'NTC' => $data['ntc_rate'] ?? null,
                    'Ncell' => $data['ncell_rate'] ?? null,
                    'SmartCell' => $data['smartcell_rate'] ?? null
                ]
            ];
        }
        
        return ['success' => false, 'message' => $data['message'] ?? 'Failed to get balance'];
    }
    
    return ['success' => false, 'message' => 'Balance check not supported for this provider'];
}

/**
 * Check if SMS type should be sent directly (not queued)
 * Direct types: OTP, verification, emergency (need immediate delivery)
 */
function isDirectSMSType($type) {
    $settings = getSMSSettings();
    $directTypes = $settings['direct_types'] ?? 'otp,verification,emergency';
    $directTypesArray = array_map('trim', explode(',', strtolower($directTypes)));
    return in_array(strtolower($type), $directTypesArray);
}

/**
 * Send SMS message - Hybrid approach
 * Direct for OTP/urgent, Queue for bulk/appointments/notifications
 * 
 * @param string $phone Phone number (with or without country code)
 * @param string $message Message content
 * @param string $type Type of SMS (otp, appointment, notification, etc.)
 * @param array $options Additional options: force_direct, force_queue, scheduled_at, reference_type, reference_id, priority
 * @return array ['success' => bool, 'message' => string, 'queued' => bool, 'queue_id' => int|null]
 */
function sendSMS($phone, $message, $type = 'notification', $options = []) {
    $settings = getSMSSettings();
    
    // Check if SMS is enabled
    if (!isset($settings['enabled']) || $settings['enabled'] != '1') {
        return ['success' => false, 'message' => 'SMS service is disabled'];
    }
    
    // Validate settings
    if (empty($settings['api_url']) || empty($settings['api_key'])) {
        return ['success' => false, 'message' => 'SMS API not configured'];
    }
    
    // Clean and format phone number
    $phone = formatPhoneNumber($phone, $settings['country_code'] ?? '+977');
    
    // Determine if we should queue or send directly
    $queueEnabled = ($settings['queue_enabled'] ?? '0') == '1';
    $forceQueue = $options['force_queue'] ?? false;
    $forceDirect = $options['force_direct'] ?? false;
    
    // Decision logic:
    // 1. If force_direct is set, send immediately
    // 2. If force_queue is set, add to queue
    // 3. If type is direct type (OTP, verification, emergency), send immediately
    // 4. If queue is enabled and not a direct type, add to queue
    // 5. Otherwise, send immediately
    
    $shouldQueue = false;
    
    if ($forceDirect) {
        $shouldQueue = false;
    } elseif ($forceQueue) {
        $shouldQueue = true;
    } elseif (isDirectSMSType($type)) {
        $shouldQueue = false;
    } elseif ($queueEnabled) {
        $shouldQueue = true;
    }
    
    if ($shouldQueue) {
        return queueSMS($phone, $message, $type, $options);
    }
    
    // Send directly
    return sendSMSDirect($phone, $message, $type, $settings);
}

/**
 * Send SMS directly via API (immediate delivery)
 */
function sendSMSDirect($phone, $message, $type, $settings = null) {
    if ($settings === null) {
        $settings = getSMSSettings();
    }
    
    try {
        $result = sendSMSRequest($phone, $message, $settings);
        
        // Log SMS attempt
        logSMSAttempt($phone, $message, $type, $result);
        
        $result['queued'] = false;
        return $result;
        
    } catch (Exception $e) {
        $error = ['success' => false, 'message' => 'SMS Error: ' . $e->getMessage(), 'queued' => false];
        logSMSAttempt($phone, $message, $type, $error);
        return $error;
    }
}

/**
 * Add SMS to queue for later processing
 * 
 * @param string $phone Phone number
 * @param string $message Message content
 * @param string $type SMS type
 * @param array $options Queue options: scheduled_at, reference_type, reference_id, priority
 * @return array ['success' => bool, 'queued' => bool, 'queue_id' => int]
 */
function queueSMS($phone, $message, $type = 'notification', $options = []) {
    try {
        $pdo = getDatabaseConnection();
        
        $scheduledAt = $options['scheduled_at'] ?? null;
        $referenceType = $options['reference_type'] ?? null;
        $referenceId = $options['reference_id'] ?? null;
        $priority = $options['priority'] ?? 5; // 1=highest, 10=lowest
        $createdBy = $options['created_by'] ?? ($_SESSION['user_id'] ?? null);
        
        // Priority mapping by type
        $typePriorities = [
            'otp' => 1,
            'verification' => 1,
            'emergency' => 1,
            'appointment' => 3,
            'billing' => 4,
            'reminder' => 5,
            'notification' => 5,
            'hr' => 6,
            'marketing' => 8,
            'promotional' => 9
        ];
        
        if (!isset($options['priority']) && isset($typePriorities[$type])) {
            $priority = $typePriorities[$type];
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO sms_queue (phone, message, type, priority, scheduled_at, reference_type, reference_id, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $phone,
            $message,
            $type,
            $priority,
            $scheduledAt,
            $referenceType,
            $referenceId,
            $createdBy
        ]);
        
        $queueId = $pdo->lastInsertId();
        
        return [
            'success' => true,
            'message' => 'SMS added to queue',
            'queued' => true,
            'queue_id' => $queueId
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'message' => 'Failed to queue SMS: ' . $e->getMessage(),
            'queued' => false
        ];
    }
}

/**
 * Queue multiple SMS messages at once (for bulk sending)
 * 
 * @param array $messages Array of ['phone' => '', 'message' => '', 'type' => '']
 * @param array $options Common options for all messages
 * @return array ['success' => bool, 'queued_count' => int, 'failed_count' => int]
 */
function queueBulkSMS($messages, $options = []) {
    $pdo = getDatabaseConnection();
    $queuedCount = 0;
    $failedCount = 0;
    
    $referenceType = $options['reference_type'] ?? null;
    $referenceId = $options['reference_id'] ?? null;
    $priority = $options['priority'] ?? 5;
    $scheduledAt = $options['scheduled_at'] ?? null;
    $createdBy = $options['created_by'] ?? ($_SESSION['user_id'] ?? null);
    
    $stmt = $pdo->prepare("
        INSERT INTO sms_queue (phone, message, type, priority, scheduled_at, reference_type, reference_id, created_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    foreach ($messages as $msg) {
        try {
            $phone = formatPhoneNumber($msg['phone']);
            $stmt->execute([
                $phone,
                $msg['message'],
                $msg['type'] ?? 'notification',
                $msg['priority'] ?? $priority,
                $msg['scheduled_at'] ?? $scheduledAt,
                $msg['reference_type'] ?? $referenceType,
                $msg['reference_id'] ?? $referenceId,
                $createdBy
            ]);
            $queuedCount++;
        } catch (Exception $e) {
            $failedCount++;
        }
    }
    
    return [
        'success' => $queuedCount > 0,
        'queued_count' => $queuedCount,
        'failed_count' => $failedCount,
        'message' => "Queued $queuedCount SMS, $failedCount failed"
    ];
}

/**
 * Process SMS queue (called by cron job)
 * 
 * @param int $limit Maximum number of messages to process
 * @return array Processing results
 */
function processSMSQueue($limit = 50) {
    $pdo = getDatabaseConnection();
    $settings = getSMSSettings();
    
    if (!isset($settings['enabled']) || $settings['enabled'] != '1') {
        return ['success' => false, 'message' => 'SMS service is disabled'];
    }
    
    // Sanitize limit as integer
    $limit = (int)$limit;
    
    // Get pending messages (ordered by priority and age)
    $stmt = $pdo->query("
        SELECT * FROM sms_queue 
        WHERE status = 'pending' 
          AND (scheduled_at IS NULL OR scheduled_at <= NOW())
          AND attempts < max_attempts
        ORDER BY priority ASC, created_at ASC 
        LIMIT $limit
    ");
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $processed = 0;
    $sent = 0;
    $failed = 0;
    
    foreach ($messages as $msg) {
        // Mark as processing
        $pdo->prepare("UPDATE sms_queue SET status = 'processing', attempts = attempts + 1 WHERE id = ?")->execute([$msg['id']]);
        
        // Send SMS
        $result = sendSMSDirect($msg['phone'], $msg['message'], $msg['type'], $settings);
        
        if ($result['success']) {
            $pdo->prepare("UPDATE sms_queue SET status = 'sent', sent_at = NOW(), error_message = NULL WHERE id = ?")->execute([$msg['id']]);
            $sent++;
        } else {
            $attempts = $msg['attempts'] + 1;
            $newStatus = ($attempts >= $msg['max_attempts']) ? 'failed' : 'pending';
            
            $pdo->prepare("UPDATE sms_queue SET status = ?, error_message = ? WHERE id = ?")->execute([
                $newStatus,
                $result['message'] ?? 'Unknown error',
                $msg['id']
            ]);
            $failed++;
        }
        
        $processed++;
        
        // Small delay to avoid rate limiting
        usleep(100000); // 100ms
    }
    
    return [
        'success' => true,
        'processed' => $processed,
        'sent' => $sent,
        'failed' => $failed,
        'message' => "Processed $processed, sent $sent, failed $failed"
    ];
}

/**
 * Get SMS queue statistics
 */
function getSMSQueueStats() {
    $pdo = getDatabaseConnection();
    
    $stats = $pdo->query("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing,
            SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent,
            SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed,
            SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled
        FROM sms_queue
    ")->fetch(PDO::FETCH_ASSOC);
    
    // Today's stats
    $today = $pdo->query("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent
        FROM sms_queue 
        WHERE DATE(created_at) = CURDATE()
    ")->fetch(PDO::FETCH_ASSOC);
    
    return [
        'queue' => $stats,
        'today' => $today
    ];
}

/**
 * Cancel queued SMS
 */
function cancelQueuedSMS($queueId) {
    $pdo = getDatabaseConnection();
    $stmt = $pdo->prepare("UPDATE sms_queue SET status = 'cancelled' WHERE id = ? AND status = 'pending'");
    $stmt->execute([$queueId]);
    return $stmt->rowCount() > 0;
}

/**
 * Retry failed SMS
 */
function retryFailedSMS($queueId) {
    $pdo = getDatabaseConnection();
    $stmt = $pdo->prepare("UPDATE sms_queue SET status = 'pending', attempts = 0, error_message = NULL WHERE id = ? AND status = 'failed'");
    $stmt->execute([$queueId]);
    return $stmt->rowCount() > 0;
}

/**
 * Format phone number with country code
 */
function formatPhoneNumber($phone, $countryCode = '+977') {
    // Remove all non-numeric characters
    $phone = preg_replace('/[^0-9]/', '', $phone);
    
    // Remove leading zeros
    $phone = ltrim($phone, '0');
    
    // If phone doesn't start with country code digits, add it
    $countryDigits = preg_replace('/[^0-9]/', '', $countryCode);
    
    if (strlen($phone) <= 10) {
        // Assume it's a local number, add country code
        return $countryCode . $phone;
    } elseif (strpos($phone, $countryDigits) === 0) {
        // Already has country code digits
        return '+' . $phone;
    }
    
    return $countryCode . $phone;
}

/**
 * Send SMS via API
 */
function sendSMSRequest($phone, $message, $settings) {
    $url = $settings['api_url'];
    $method = strtoupper($settings['request_method'] ?? 'POST');
    $contentType = $settings['content_type'] ?? 'application/json';
    
    // Build request body
    $body = buildSMSRequestBody($phone, $message, $settings);
    
    // Initialize cURL
    $ch = curl_init();
    
    // Set URL and method
    if ($method === 'GET') {
        $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($body);
        curl_setopt($ch, CURLOPT_URL, $url);
    } else {
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        
        if ($contentType === 'application/json') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        } else {
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($body));
        }
    }
    
    // Set headers
    $headers = [
        'Content-Type: ' . $contentType,
        'Accept: application/json',
    ];
    
    // Add authorization header based on provider
    $provider = $settings['provider'] ?? 'custom';
    if ($provider === 'sociair') {
        // Sociair SMS uses Bearer token authentication
        $headers[] = 'Authorization: Bearer ' . $settings['api_key'];
    } elseif ($provider === 'twilio') {
        // Twilio uses Basic auth with Account SID and Auth Token
        curl_setopt($ch, CURLOPT_USERPWD, $settings['api_key'] . ':' . $settings['api_secret']);
    } elseif (!empty($settings['api_secret'])) {
        // Generic Bearer token if secret is provided
        $headers[] = 'Authorization: Bearer ' . $settings['api_key'];
    }
    
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // For development
    
    // Execute request
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error) {
        return ['success' => false, 'message' => 'cURL Error: ' . $error];
    }
    
    // Parse response
    $responseData = json_decode($response, true);
    
    // Check success based on settings
    $successKey = $settings['success_key'] ?? 'success';
    $successValue = $settings['success_value'] ?? 'true';
    $provider = $settings['provider'] ?? 'custom';
    
    // Handle different response formats
    if ($httpCode >= 200 && $httpCode < 300) {
        // Check if response indicates success
        if ($responseData) {
            // Special handling for Sociair SMS
            if ($provider === 'sociair') {
                if (isset($responseData['message']) && strpos($responseData['message'], 'Success') !== false) {
                    return [
                        'success' => true,
                        'message' => $responseData['message'],
                        'response' => $responseData
                    ];
                } elseif (isset($responseData['message'])) {
                    return [
                        'success' => false,
                        'message' => $responseData['message'],
                        'response' => $responseData
                    ];
                }
            }
            
            // Navigate nested keys (e.g., "response.status")
            $value = getNestedValue($responseData, $successKey);
            
            if ($value !== null) {
                $isSuccess = ($value == $successValue || $value === true || $value === 1 || $value === '1');
                
                if ($isSuccess) {
                    return [
                        'success' => true,
                        'message' => 'SMS sent successfully',
                        'response' => $responseData
                    ];
                }
            }
        }
        
        // Assume success if HTTP 200 and no clear failure
        return [
            'success' => true,
            'message' => 'SMS request completed (HTTP ' . $httpCode . ')',
            'response' => $responseData
        ];
    }
    
    return [
        'success' => false,
        'message' => 'SMS API Error (HTTP ' . $httpCode . '): ' . ($responseData['message'] ?? $response),
        'response' => $responseData
    ];
}

/**
 * Get nested value from array using dot notation
 */
function getNestedValue($array, $key) {
    $keys = explode('.', $key);
    $value = $array;
    
    foreach ($keys as $k) {
        if (!isset($value[$k])) {
            return null;
        }
        $value = $value[$k];
    }
    
    return $value;
}

/**
 * Build SMS request body
 */
function buildSMSRequestBody($phone, $message, $settings) {
    // Check for custom template
    if (!empty($settings['request_body_template'])) {
        $template = $settings['request_body_template'];
        
        // Replace placeholders
        $template = str_replace([
            '{{phone}}',
            '{{message}}',
            '{{api_key}}',
            '{{api_secret}}',
            '{{sender_id}}',
        ], [
            $phone,
            $message,
            $settings['api_key'] ?? '',
            $settings['api_secret'] ?? '',
            $settings['sender_id'] ?? '',
        ], $template);
        
        return json_decode($template, true) ?: [];
    }
    
    // Default body based on provider
    $provider = $settings['provider'] ?? 'custom';
    
    switch ($provider) {
        case 'sparrow':
            return [
                'token' => $settings['api_key'],
                'from' => $settings['sender_id'] ?? 'Demo',
                'to' => $phone,
                'text' => $message
            ];
            
        case 'aakash':
            return [
                'auth_token' => $settings['api_key'],
                'to' => $phone,
                'text' => $message
            ];
        
        case 'sociair':
            return [
                'mobile' => $phone,
                'message' => $message
            ];
            
        case 'twilio':
            return [
                'From' => $settings['sender_id'],
                'To' => $phone,
                'Body' => $message
            ];
            
        default:
            // Generic format
            $phoneParam = $settings['phone_param'] ?? 'phone';
            $messageParam = $settings['message_param'] ?? 'message';
            
            $body = [
                $phoneParam => $phone,
                $messageParam => $message,
            ];
            
            if (!empty($settings['api_key'])) {
                $body['token'] = $settings['api_key'];
                $body['api_key'] = $settings['api_key'];
            }
            
            if (!empty($settings['sender_id'])) {
                $body['from'] = $settings['sender_id'];
                $body['sender'] = $settings['sender_id'];
            }
            
            return $body;
    }
}

/**
 * Send OTP SMS
 */
function sendOTP($phone, $otp, $minutes = 5) {
    $settings = getSMSSettings();
    $hospital = getHospitalSettingsForSMS();
    
    $template = $settings['otp_template'] ?? 'Your OTP code is: {{otp}}. Valid for {{minutes}} minutes. - {{hospital}}';
    
    $message = processSMSTemplate($template, [
        'otp' => $otp,
        'minutes' => $minutes
    ]);
    
    return sendSMS($phone, $message, 'otp');
}

/**
 * Send Appointment Reminder
 */
function sendAppointmentSMS($phone, $patientName, $date, $time, $doctorName, $department = '') {
    $settings = getSMSSettings();
    $hospital = getHospitalSettingsForSMS();
    
    $template = $settings['appointment_template'] ?? 'Dear {{patient_name}}, your appointment is scheduled for {{date}} at {{time}} with Dr. {{doctor_name}}. - {{hospital}}';
    
    $message = processSMSTemplate($template, [
        'patient_name' => $patientName,
        'date' => $date,
        'time' => $time,
        'doctor_name' => $doctorName,
        'doctor' => $doctorName,
        'department' => $department
    ]);
    
    return sendSMS($phone, $message, 'appointment');
}

/**
 * Send Emergency SOS Alert
 */
function sendSOSAlert($phone, $message) {
    return sendSMS($phone, $message, 'sos');
}

/**
 * Send Test SMS
 */
function sendTestSMS($phone, $settings = null) {
    if ($settings === null) {
        $settings = getSMSSettings();
    } else {
        // Convert from sms_ prefixed keys
        $converted = [];
        foreach ($settings as $key => $value) {
            $converted[str_replace('sms_', '', $key)] = $value;
        }
        $settings = $converted;
    }
    
    if (empty($settings['api_url'])) {
        return ['success' => false, 'message' => 'SMS API URL not configured'];
    }
    
    // Use hospital display name from database
    $hospital = getHospitalSettingsForSMS();
    $hospitalName = $hospital['hospital_name'];
    $message = "Test SMS from {$hospitalName} HMIS. If you received this, SMS integration is working correctly!";
    
    try {
        $phone = formatPhoneNumber($phone, $settings['country_code'] ?? '+977');
        $result = sendSMSRequest($phone, $message, $settings);
        
        // Log the test
        logSMSAttempt($phone, $message, 'test', $result);
        
        return $result;
        
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
    }
}

/**
 * Log SMS attempt to database
 */
function logSMSAttempt($phone, $message, $type, $result) {
    try {
        $pdo = getDatabaseConnection();
        
        // Check if sms_logs table exists
        $tableExists = $pdo->query("SHOW TABLES LIKE 'sms_logs'")->rowCount() > 0;
        
        if (!$tableExists) {
            // Create table
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS sms_logs (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    phone VARCHAR(20) NOT NULL,
                    message TEXT,
                    type VARCHAR(50) DEFAULT 'notification',
                    status ENUM('sent', 'failed', 'pending') DEFAULT 'pending',
                    response TEXT,
                    error_message TEXT,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_phone (phone),
                    INDEX idx_type (type),
                    INDEX idx_status (status),
                    INDEX idx_created (created_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO sms_logs (phone, message, type, status, response, error_message)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $phone,
            substr($message, 0, 500), // Limit message length
            $type,
            $result['success'] ? 'sent' : 'failed',
            json_encode($result['response'] ?? null),
            $result['success'] ? null : $result['message']
        ]);
        
    } catch (Exception $e) {
        error_log('SMS Log Error: ' . $e->getMessage());
    }
}

/**
 * Get SMS statistics
 */
function getSMSStats($days = 30) {
    try {
        $pdo = getDatabaseConnection();
        
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent,
                SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed,
                type
            FROM sms_logs
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
            GROUP BY type
        ");
        $stmt->execute([$days]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (Exception $e) {
        return [];
    }
}

/**
 * Get hospital settings for SMS templates (database-driven)
 * @return array Hospital settings with display name, phones, etc.
 */
function getHospitalSettingsForSMS() {
    static $hospitalSettings = null;
    
    if ($hospitalSettings === null) {
        $hospitalSettings = [
            'hospital_name' => getSetting('hospital_display_name', getSetting('hospital_name', 'Hospital')),
            'hospital_short' => getSetting('hospital_name', 'Hospital'),
            'hospital_phone' => getSetting('hospital_phone', ''),
            'hospital_emergency_phone' => getSetting('hospital_emergency_phone', getSetting('hospital_phone', '')),
            'hospital_appointment_phone' => getSetting('hospital_appointment_phone', getSetting('hospital_phone', '')),
            'hospital_email' => getSetting('hospital_email', ''),
            'hospital_website' => getSetting('hospital_website', ''),
            'hospital_address' => getSetting('hospital_address', ''),
            'hospital_tagline' => getSetting('hospital_tagline', ''),
        ];
    }
    
    return $hospitalSettings;
}

/**
 * Process SMS template with variables (database-driven)
 * Replaces placeholders like {hospital}, {patient_name}, etc.
 * 
 * @param string $template Template message with placeholders
 * @param array $data Variable data to replace
 * @return string Processed message
 */
function processSMSTemplate($template, $data = []) {
    // Get hospital settings from database
    $hospital = getHospitalSettingsForSMS();
    
    // Default system variables (database-driven)
    $systemVars = [
        // Hospital variables - using display name by default
        '{hospital}' => $hospital['hospital_name'],
        '{hospital_name}' => $hospital['hospital_name'],
        '{hospital_display_name}' => $hospital['hospital_name'],
        '{hospital_short}' => $hospital['hospital_short'],
        '{hospital_phone}' => $hospital['hospital_phone'],
        '{hospital_emergency_phone}' => $hospital['hospital_emergency_phone'],
        '{hospital_appointment_phone}' => $hospital['hospital_appointment_phone'],
        '{hospital_email}' => $hospital['hospital_email'],
        '{hospital_website}' => $hospital['hospital_website'],
        '{hospital_address}' => $hospital['hospital_address'],
        '{hospital_tagline}' => $hospital['hospital_tagline'],
        
        // Also support {{double_brace}} format
        '{{hospital}}' => $hospital['hospital_name'],
        '{{hospital_name}}' => $hospital['hospital_name'],
        '{{hospital_display_name}}' => $hospital['hospital_name'],
        '{{hospital_short}}' => $hospital['hospital_short'],
        '{{hospital_phone}}' => $hospital['hospital_phone'],
        '{{hospital_emergency_phone}}' => $hospital['hospital_emergency_phone'],
        '{{hospital_appointment_phone}}' => $hospital['hospital_appointment_phone'],
        '{{hospital_email}}' => $hospital['hospital_email'],
        '{{hospital_website}}' => $hospital['hospital_website'],
        '{{hospital_address}}' => $hospital['hospital_address'],
        '{{hospital_tagline}}' => $hospital['hospital_tagline'],
        
        // Date/time variables
        '{date}' => date('Y-m-d'),
        '{time}' => date('H:i'),
        '{datetime}' => date('Y-m-d H:i'),
        '{today}' => date('d M, Y'),
        '{{date}}' => date('Y-m-d'),
        '{{time}}' => date('H:i'),
        '{{datetime}}' => date('Y-m-d H:i'),
        '{{today}}' => date('d M, Y'),
    ];
    
    // Merge with provided data (convert to both formats)
    $allVars = $systemVars;
    foreach ($data as $key => $value) {
        // Support both formats: patient_name, {patient_name}, {{patient_name}}
        $cleanKey = trim($key, '{}');
        $allVars['{' . $cleanKey . '}'] = $value;
        $allVars['{{' . $cleanKey . '}}'] = $value;
    }
    
    // Replace all variables
    return str_replace(array_keys($allVars), array_values($allVars), $template);
}

/**
 * Get SMS template from database by slug and process it
 * 
 * @param string $slug Template slug (e.g., 'appointment_confirmation')
 * @param array $data Variables to replace
 * @return string|null Processed message or null if not found
 */
function getSMSTemplateMessage($slug, $data = []) {
    try {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->prepare("SELECT message FROM sms_templates WHERE slug = ? AND is_active = 1");
        $stmt->execute([$slug]);
        $template = $stmt->fetchColumn();
        
        if ($template) {
            return processSMSTemplate($template, $data);
        }
        
        return null;
    } catch (Exception $e) {
        return null;
    }
}

/**
 * Send SMS using a database template
 * 
 * @param string $phone Phone number
 * @param string $templateSlug Template slug from sms_templates table
 * @param array $data Variables to replace in template
 * @param string $type SMS type (for queue priority)
 * @param array $options Additional sendSMS options
 * @return array Result array
 */
function sendSMSFromTemplate($phone, $templateSlug, $data = [], $type = null, $options = []) {
    try {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->prepare("SELECT message, type, use_queue FROM sms_templates WHERE slug = ? AND is_active = 1");
        $stmt->execute([$templateSlug]);
        $template = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$template) {
            return ['success' => false, 'message' => 'Template not found: ' . $templateSlug];
        }
        
        // Process template with variables
        $message = processSMSTemplate($template['message'], $data);
        
        // Use template type if not specified
        $smsType = $type ?? $template['type'] ?? 'notification';
        
        // Check if template uses queue
        $useQueue = (bool)($template['use_queue'] ?? true);
        
        if ($useQueue && !isset($options['force_direct'])) {
            // Queue the message
            return queueSMS($phone, $message, $smsType, [
                'template_slug' => $templateSlug
            ]);
        } else {
            // Send directly
            return sendSMS($phone, $message, $smsType, $options);
        }
        
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Template error: ' . $e->getMessage()];
    }
}
