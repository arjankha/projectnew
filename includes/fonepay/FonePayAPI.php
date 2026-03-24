<?php
/**
 * FonePay API Integration Class
 * 
 * Complete implementation based on FonePay API documentation
 * Supports QR generation, WebSocket connections, and payment verification
 */

class FonePayAPI {
    
    private $config;
    private $pdo;
    private $dev_base_url = 'https://dev-merchantapi.fonepay.com/api';
    private $live_base_url = 'https://merchantapi.fonepay.com/api';
    private $dev_websocket_url = 'wss://dev-ws.fonepay.com/convergent-webSocket-web/merchantEndPoint';
    private $live_websocket_url = 'wss://ws.fonepay.com/convergent-webSocket-web/merchantEndPoint';
    
    public function __construct() {
        $this->pdo = getDatabaseConnection();
        $this->loadConfig();
    }
    
    /**
     * Load FonePay configuration from database
     */
    private function loadConfig() {
        try {
            $stmt = $this->pdo->query("SELECT * FROM fonepay_config WHERE is_active = 1 LIMIT 1");
            $this->config = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("FonePay Config Error: " . $e->getMessage());
            $this->config = null;
        }
    }
    
    /**
     * Check if FonePay is properly configured
     */
    public function isConfigured() {
        return $this->config && 
               !empty($this->config['merchant_code']) && 
               !empty($this->config['api_key']) && 
               !empty($this->config['secret_key']);
    }
    
    /**
     * Get base URL based on sandbox mode
     */
    private function getBaseUrl() {
        return $this->config['is_sandbox'] ? $this->dev_base_url : $this->live_base_url;
    }
    
    /**
     * Get WebSocket URL based on sandbox mode
     */
    private function getWebSocketBaseUrl() {
        return $this->config['is_sandbox'] ? $this->dev_websocket_url : $this->live_websocket_url;
    }
    
    /**
     * Generate HMAC SHA512 signature for request validation
     */
    private function generateHMAC($message, $secret_key = null) {
        $key = $secret_key ?: $this->config['secret_key'];
        return strtoupper(hash_hmac('sha512', $message, $key));
    }
    
    /**
     * Generate QR code for payment
     * 
     * @param array $payment_data Payment information
     * @return array QR generation response
     */
    public function generateQR($payment_data) {
        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'message' => 'FonePay not configured properly'
            ];
        }
        
        try {
            // Use existing transaction ID if provided, otherwise get existing transaction for this appointment
            $prn = null;
            if (isset($payment_data['transaction_id']) && $payment_data['transaction_id']) {
                $prn = $payment_data['transaction_id'];
            } elseif (isset($payment_data['appointment_id'])) {
                // Get existing transaction ID for this appointment
                $existing_stmt = $this->pdo->prepare("SELECT transaction_id FROM fonepay_transactions WHERE appointment_id = ? ORDER BY created_at DESC LIMIT 1");
                $existing_stmt->execute([$payment_data['appointment_id']]);
                $prn = $existing_stmt->fetchColumn();
            }
            
            // Generate new PRN only if no existing transaction found
            if (!$prn) {
                $prn = 'PRN_' . time() . '_' . rand(1000, 9999);
            }
            
            // Prepare HMAC message
            $hmac_fields = [
                $payment_data['amount'],
                $prn,
                $this->config['merchant_code'],
                $payment_data['remarks1'],
                $payment_data['remarks2']
            ];
            
            // Add tax fields if present
            if (isset($payment_data['tax_amount']) && isset($payment_data['tax_refund'])) {
                $hmac_fields[] = $payment_data['tax_amount'];
                $hmac_fields[] = $payment_data['tax_refund'];
            }
            
            $hmac_message = implode(',', $hmac_fields);
            $data_validation = $this->generateHMAC($hmac_message);
            
            // Prepare request data
            $request_data = [
                'amount' => $payment_data['amount'],
                'remarks1' => $payment_data['remarks1'],
                'remarks2' => $payment_data['remarks2'],
                'prn' => $prn,
                'merchantCode' => $this->config['merchant_code'],
                'dataValidation' => $data_validation,
                'username' => $this->config['username'],
                'password' => $this->config['password']
            ];
            
            // Add PAN number if available
            if (isset($this->config['pan_number']) && !empty($this->config['pan_number'])) {
                $request_data['panNumber'] = $this->config['pan_number'];
            }
            
            // Add tax fields if present
            if (isset($payment_data['tax_amount'])) {
                $request_data['taxAmount'] = $payment_data['tax_amount'];
            }
            if (isset($payment_data['tax_refund'])) {
                $request_data['taxRefund'] = $payment_data['tax_refund'];
            }
            
            // Make API call
            $endpoint = '/merchant/merchantDetailsForThirdParty/thirdPartyDynamicQrDownload';
            $response = $this->makeAPICall($endpoint, $request_data);
            
            if ($response && isset($response['success']) && $response['success'] === true) {
                // Update existing transaction record with QR data (but NOT status - payment not yet confirmed)
                $this->updateTransactionWithQRResponse([
                    'transaction_id' => $prn,
                    'appointment_id' => $payment_data['appointment_id'] ?? null,
                    'amount' => $payment_data['amount'],
                    'fonepay_response' => json_encode($response)
                ]);
                
                // NOTE: Do NOT confirm appointment here! 
                // Appointment should only be confirmed after FonePay callback confirms actual payment
                // The slot is already locked when appointment was created
                
                return [
                    'success' => true,
                    'prn' => $prn,
                    'qr_message' => $response['qrMessage'],
                    'websocket_url' => $response['thirdpartyQrWebSocketUrl'],
                    'message' => 'QR generated successfully'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => $response['message'] ?? 'QR generation failed'
                ];
            }
            
        } catch (Exception $e) {
            error_log("FonePay QR Generation Error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'QR generation failed: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Check QR payment status
     * 
     * @param string $prn Product Reference Number
     * @return array Status check response
     */
    public function checkQRStatus($prn) {
        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'message' => 'FonePay not configured properly'
            ];
        }
        
        try {
            // Prepare HMAC message
            $hmac_message = $prn . ',' . $this->config['merchant_code'];
            $data_validation = $this->generateHMAC($hmac_message);
            
            // Prepare request data
            $request_data = [
                'prn' => $prn,
                'merchantCode' => $this->config['merchant_code'],
                'dataValidation' => $data_validation,
                'username' => $this->config['username'],
                'password' => $this->config['password']
            ];
            
            // Make API call
            $endpoint = '/merchant/merchantDetailsForThirdParty/thirdPartyDynamicQrGetStatus';
            $response = $this->makeAPICall($endpoint, $request_data);
            
            if ($response && isset($response['paymentStatus'])) {
                // Update transaction status
                $this->updateTransactionStatus($prn, $response['paymentStatus'], json_encode($response));
                
                // Map FonePay status to our standard status
                $payment_status = strtolower(trim($response['paymentStatus']));
                
                // Check for various success statuses that FonePay might return
                $success_statuses = ['success', 'completed', 'paid', 'successful', 'complete', 'verified'];
                if (in_array($payment_status, $success_statuses)) {
                    $payment_status = 'paid';
                }
                
                // Log the status for debugging
                error_log("FonePay Status Check - PRN: $prn, Original Status: " . $response['paymentStatus'] . ", Mapped Status: $payment_status");
                
                return [
                    'success' => true,
                    'payment_status' => $payment_status,
                    'fonepay_trace_id' => $response['fonepayTraceId'] ?? '',
                    'merchant_code' => $response['merchantCode'],
                    'prn' => $response['prn'],
                    'original_status' => $response['paymentStatus'] // Keep original for debugging
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Status check failed'
                ];
            }
            
        } catch (Exception $e) {
            error_log("FonePay Status Check Error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Status check failed: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Submit tax refund information to IRD
     * 
     * @param array $refund_data Tax refund information
     * @return array Tax refund response
     */
    public function submitTaxRefund($refund_data) {
        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'message' => 'FonePay not configured properly'
            ];
        }
        
        try {
            // Prepare HMAC message
            $hmac_message = implode(',', [
                $refund_data['fonepay_trace_id'],
                $refund_data['merchant_prn'],
                $refund_data['invoice_number'],
                $refund_data['invoice_date'],
                $refund_data['transaction_amount'],
                $this->config['merchant_code']
            ]);
            
            $data_validation = $this->generateHMAC($hmac_message);
            
            // Prepare request data
            $request_data = [
                'fonepayTraceId' => $refund_data['fonepay_trace_id'],
                'merchantPRN' => $refund_data['merchant_prn'],
                'invoiceNumber' => $refund_data['invoice_number'],
                'invoiceDate' => $refund_data['invoice_date'], // Format: YYYY.MM.DD
                'transactionAmount' => $refund_data['transaction_amount'],
                'merchantCode' => $this->config['merchant_code'],
                'dataValidation' => $data_validation,
                'username' => $this->config['username'],
                'password' => $this->config['password']
            ];
            
            // Make API call
            $endpoint = '/merchant/merchantDetailsForThirdParty/thirdPartyPostTaxRefund';
            $response = $this->makeAPICall($endpoint, $request_data);
            
            if ($response && isset($response['success']) && $response['success']) {
                return [
                    'success' => true,
                    'fonepay_trace_id' => $response['fonepayTraceId'],
                    'message' => $response['message']
                ];
            } else {
                return [
                    'success' => false,
                    'message' => $response['message'] ?? 'Tax refund submission failed'
                ];
            }
            
        } catch (Exception $e) {
            error_log("FonePay Tax Refund Error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Tax refund submission failed: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Handle webhook from FonePay WebSocket
     * 
     * @param array $webhook_data Webhook payload from FonePay
     * @return array Processing response
     */
    public function handleWebhook($webhook_data) {
        try {
            if (!isset($webhook_data['transactionStatus'])) {
                return [
                    'success' => false,
                    'message' => 'Invalid webhook data'
                ];
            }
            
            $transaction_status = json_decode($webhook_data['transactionStatus'], true);
            
            if (isset($transaction_status['productNumber'])) {
                $prn = $transaction_status['productNumber'];
                
                // Determine status based on response
                if (isset($transaction_status['paymentSuccess'])) {
                    $status = $transaction_status['paymentSuccess'] ? 'success' : 'failed';
                } elseif (isset($transaction_status['qrVerified']) && $transaction_status['qrVerified']) {
                    // QR scanned but NOT paid yet - don't mark as verified/success
                    $status = 'qr_scanned';
                } else {
                    $status = 'pending';
                }
                
                // Update transaction status
                $this->updateTransactionStatus($prn, $status, json_encode($webhook_data));
                
                return [
                    'success' => true,
                    'message' => 'Webhook processed successfully',
                    'prn' => $prn,
                    'status' => $status
                ];
            }
            
            return [
                'success' => false,
                'message' => 'Invalid transaction data'
            ];
            
        } catch (Exception $e) {
            error_log("FonePay Webhook Error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Webhook processing failed: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Make API call to FonePay
     */
    private function makeAPICall($endpoint, $data) {
        $url = $this->getBaseUrl() . $endpoint;
        
        // Log the request for debugging
        error_log("FonePay API Request: " . $url);
        error_log("FonePay API Data: " . json_encode($data));
        
        $headers = [
            'Content-Type: application/json',
            'Accept: application/json'
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, !$this->config['is_sandbox']);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);
        
        // Log the response for debugging
        error_log("FonePay API Response Code: " . $http_code);
        error_log("FonePay API Response: " . $response);
        
        if ($response === false) {
            throw new Exception('cURL Error: ' . $curl_error);
        }
        
        $decoded_response = json_decode($response, true);
        
        if ($http_code !== 200 && $http_code !== 201) {
            $error_message = $decoded_response['message'] ?? 'Unknown API error';
            throw new Exception("API Error: HTTP {$http_code} - {$error_message}");
        }
        
        return $decoded_response;
    }
    
    /**
     * Store transaction in database
     */
    private function storeTransaction($transaction_data) {
        // Parse fonepay_response to extract available fields from QR generation
        $response_data = null;
        $qr_message = null;
        $websocket_url = null;
        // Note: bank_code, paid_amount, trace_id only available from payment completion callbacks
        
        if (isset($transaction_data['fonepay_response'])) {
            $response_data = json_decode($transaction_data['fonepay_response'], true);
            if ($response_data) {
                $qr_message = $response_data['qrMessage'] ?? null;
                $websocket_url = $response_data['merchantWebSocketUrl'] ?? $response_data['thirdpartyQrWebSocketUrl'] ?? null;
                // Don't try to extract BC, UID, INI from QR response - they don't exist
            }
        }
        
        $stmt = $this->pdo->prepare("
            INSERT INTO fonepay_transactions 
            (transaction_id, patient_id, bill_id, appointment_id, amount, currency, status, 
             fonepay_response, qr_message, websocket_url, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([
            $transaction_data['transaction_id'],
            $transaction_data['patient_id'],
            $transaction_data['bill_id'],
            $transaction_data['appointment_id'] ?? null,
            $transaction_data['amount'],
            $transaction_data['currency'],
            $transaction_data['status'],
            $transaction_data['fonepay_response'] ?? null,
            $qr_message,
            $websocket_url
        ]);
    }
    
    /**
     * Update transaction status in database
     * NOTE: Don't immediately mark as 'failed' from status check - keep as pending for callback verification
     */
    private function updateTransactionStatus($transaction_id, $status, $response_data = null) {
        // Extract additional information from response
        $bank_code = null;
        $paid_amount = null;
        $fonepay_trace_id = null;
        $initiator = null;
        
        if ($response_data) {
            $response_json = json_decode($response_data, true);
            if ($response_json) {
                $bank_code = $response_json['BC'] ?? $response_json['bankCode'] ?? null;
                $paid_amount = $response_json['P_AMT'] ?? $response_json['R_AMT'] ?? $response_json['amount'] ?? null;
                $fonepay_trace_id = $response_json['UID'] ?? $response_json['fonepay_trace_id'] ?? $response_json['fonepayTraceId'] ?? null;
                $initiator = $response_json['INI'] ?? $response_json['initiator'] ?? null;
            }
        }
        
        // Map status - don't immediately mark as failed from QR status check
        // Only mark as 'success' if confirmed, otherwise keep as 'pending' for callback verification
        $db_status = $status;
        if ($status === 'failed' || $status === 'pending' || $status === 'initiated' || $status === 'qr_scanned') {
            // Don't change to failed/success - keep as pending until callback confirms actual payment
            $db_status = 'pending';
        } elseif (in_array(strtolower($status), ['success', 'completed', 'paid', 'successful'])) {
            // Removed 'verified' - only actual payment confirmations should be success
            $db_status = 'success';
        }
        
        $stmt = $this->pdo->prepare("
            UPDATE fonepay_transactions 
            SET status = ?, fonepay_response = ?, bank_code = ?, paid_amount = ?, 
                fonepay_trace_id = ?, initiator = ?, payment_completed_at = CASE WHEN ? = 'success' THEN NOW() ELSE payment_completed_at END, 
                updated_at = NOW() 
            WHERE transaction_id = ?
        ");
        
        $stmt->execute([
            $db_status, 
            $response_data, 
            $bank_code, 
            $paid_amount, 
            $fonepay_trace_id, 
            $initiator, 
            $db_status, 
            $transaction_id
        ]);
        
        // If payment successful, also update bills table
        if ($status === 'success') {
            // Get appointment_id from transaction
            $trans_stmt = $this->pdo->prepare("SELECT appointment_id FROM fonepay_transactions WHERE transaction_id = ?");
            $trans_stmt->execute([$transaction_id]);
            $trans = $trans_stmt->fetch(\PDO::FETCH_ASSOC);
            
            if ($trans && $trans['appointment_id']) {
                $bill_stmt = $this->pdo->prepare("
                    UPDATE bills 
                    SET payment_status = 'paid',
                        status = 'paid',
                        paid_amount = total_amount,
                        balance_amount = 0.00,
                        payment_reference = ?,
                        updated_at = NOW()
                    WHERE appointment_id = ?
                ");
                $bill_stmt->execute([$transaction_id, $trans['appointment_id']]);
            }
        }
    }

    /**
     * Update existing transaction with QR response instead of creating duplicate
     * NOTE: Does NOT update status - status should only change after payment callback
     */
    private function updateTransactionWithQRResponse($transaction_data) {
        // Parse fonepay_response to extract QR generation fields only
        $response_data = json_decode($transaction_data['fonepay_response'], true);
        $qr_message = $response_data['qrMessage'] ?? null;
        $websocket_url = $response_data['merchantWebSocketUrl'] ?? $response_data['thirdpartyQrWebSocketUrl'] ?? null;
        // Note: bank_code, fonepay_trace_id, initiator only come from actual payment completion
        
        // Update existing transaction record with QR data only - keep status as 'pending'
        $stmt = $this->pdo->prepare("
            UPDATE fonepay_transactions 
            SET fonepay_response = ?,
                qr_message = ?,
                websocket_url = ?,
                updated_at = NOW()
            WHERE transaction_id = ?
        ");
        
        $stmt->execute([
            $transaction_data['fonepay_response'],
            $qr_message,
            $websocket_url,
            $transaction_data['transaction_id']
        ]);
    }

    /**
     * Get transaction by ID
     */
    public function getTransaction($transaction_id) {
        $stmt = $this->pdo->prepare("
            SELECT ft.*, 
                   p.full_name as patient_name,
                   b.bill_number
            FROM fonepay_transactions ft 
            LEFT JOIN patients p ON ft.patient_id = p.id
            LEFT JOIN bills b ON ft.bill_id = b.id
            WHERE ft.transaction_id = ?
        ");
        
        $stmt->execute([$transaction_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get transaction statistics
     */
    public function getStatistics($date_from = null, $date_to = null) {
        $where_clause = '';
        $params = [];
        
        if ($date_from) {
            $where_clause .= " AND DATE(created_at) >= ?";
            $params[] = $date_from;
        }
        
        if ($date_to) {
            $where_clause .= " AND DATE(created_at) <= ?";
            $params[] = $date_to;
        }
        
        $stmt = $this->pdo->prepare("
            SELECT 
                COUNT(*) as total_transactions,
                SUM(CASE WHEN status = 'success' THEN amount ELSE 0 END) as total_amount,
                COUNT(CASE WHEN status = 'success' THEN 1 END) as successful_transactions,
                COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_transactions,
                COUNT(CASE WHEN status = 'failed' THEN 1 END) as failed_transactions,
                COUNT(CASE WHEN status = 'verified' THEN 1 END) as verified_transactions,
                AVG(amount) as average_amount
            FROM fonepay_transactions 
            WHERE 1=1 {$where_clause}
        ");
        
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Test API connection
     */
    public function testConnection() {
        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'message' => 'FonePay not configured properly'
            ];
        }
        
        try {
            // Test with a minimal QR request
            $test_data = [
                'amount' => '1.00',
                'remarks1' => 'Test Connection',
                'remarks2' => 'API Test',
            ];
            
            // This will validate credentials without creating a real transaction
            $response = $this->generateQR($test_data);
            
            if ($response['success']) {
                return [
                    'success' => true,
                    'message' => 'Connection successful',
                    'environment' => $this->config['is_sandbox'] ? 'Sandbox' : 'Live'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Connection failed: ' . $response['message']
                ];
            }
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Connection test failed: ' . $e->getMessage()
            ];
        }
    }
}

/**
 * Helper function to get FonePay API instance
 */
function getFonePayAPI() {
    return new FonePayAPI();
}
