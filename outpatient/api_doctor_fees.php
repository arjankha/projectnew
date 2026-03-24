<?php
// API endpoint to get doctor consultation fees for appointment booking
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../includes/session.php';

try {
    $pdo = getDatabaseConnection();
    
    // Get system currency
    $currency_stmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'default_currency'");
    $currency = $currency_stmt->fetchColumn() ?: 'NPR';
    
    // Currency symbol mapping
    $currency_symbols = [
        'NPR' => 'रू',
        'USD' => '$',
        'EUR' => '€',
        'GBP' => '£',
        'INR' => '₹',
        'JPY' => '¥'
    ];
    $currency_symbol = $currency_symbols[$currency] ?? $currency;
    
    // Get request parameters
    $doctor_id = $_GET['doctor_id'] ?? null;
    $service_id = $_GET['service_id'] ?? null;
    $fee_type = $_GET['fee_type'] ?? 'consultation_fee'; // consultation_fee, follow_up_fee, emergency_fee
    
    if (!$doctor_id && !$service_id) {
        throw new Exception('Either doctor_id or service_id is required');
    }
    
    $response = [];
    
    if ($doctor_id && $service_id) {
        // Get specific doctor-service fee
        $stmt = $pdo->prepare("
            SELECT 
                dsf.consultation_fee,
                dsf.follow_up_fee,
                dsf.emergency_fee,
                s.name as service_name,
                s.code as service_code,
                s.fee_amount as base_fee,
                CONCAT(e.first_name, ' ', e.last_name) as doctor_name
            FROM doctor_service_fees dsf
            JOIN services s ON dsf.service_id = s.id
            JOIN employees e ON dsf.doctor_id = e.id
            WHERE dsf.doctor_id = ? AND dsf.service_id = ? AND dsf.status = 'active'
        ");
        $stmt->execute([$doctor_id, $service_id]);
        $fee_data = $stmt->fetch();
        
        if ($fee_data) {
            $response = [
                'success' => true,
                'doctor_name' => $fee_data['doctor_name'],
                'service_name' => $fee_data['service_name'],
                'service_code' => $fee_data['service_code'],
                'base_fee' => floatval($fee_data['base_fee']),
                'currency' => $currency,
                'currency_symbol' => $currency_symbol,
                'fees' => [
                    'consultation_fee' => floatval($fee_data['consultation_fee']),
                    'follow_up_fee' => floatval($fee_data['follow_up_fee']),
                    'emergency_fee' => floatval($fee_data['emergency_fee'])
                ],
                'selected_fee' => floatval($fee_data[$fee_type]) ?: floatval($fee_data['base_fee'])
            ];
        } else {
            // No specific doctor-service fee found, get base service fee
            $stmt = $pdo->prepare("
                SELECT 
                    s.name as service_name,
                    s.code as service_code,
                    s.fee_amount as base_fee,
                    CONCAT(e.first_name, ' ', e.last_name) as doctor_name
                FROM services s, employees e
                WHERE s.id = ? AND e.id = ? AND s.is_registration_service = 1 AND s.status = 'active'
            ");
            $stmt->execute([$service_id, $doctor_id]);
            $service_data = $stmt->fetch();
            
            if ($service_data) {
                $base_fee = floatval($service_data['base_fee']);
                $response = [
                    'success' => true,
                    'doctor_name' => $service_data['doctor_name'],
                    'service_name' => $service_data['service_name'],
                    'service_code' => $service_data['service_code'],
                    'base_fee' => $base_fee,
                    'currency' => $currency,
                    'currency_symbol' => $currency_symbol,
                    'fees' => [
                        'consultation_fee' => $base_fee,
                        'follow_up_fee' => $base_fee * 0.7, // 30% discount for follow-up
                        'emergency_fee' => $base_fee * 1.5  // 50% extra for emergency
                    ],
                    'selected_fee' => $fee_type === 'follow_up_fee' ? $base_fee * 0.7 : 
                                    ($fee_type === 'emergency_fee' ? $base_fee * 1.5 : $base_fee),
                    'note' => 'Using base service fee (no doctor-specific fee set)'
                ];
            } else {
                throw new Exception('Service or doctor not found');
            }
        }
        
    } elseif ($doctor_id) {
        // Get all services available for this doctor
        $stmt = $pdo->prepare("
            SELECT 
                s.id,
                s.name,
                s.code,
                s.fee_amount as base_fee,
                dsf.consultation_fee,
                dsf.follow_up_fee,
                dsf.emergency_fee,
                CASE 
                    WHEN dsf.consultation_fee > 0 THEN dsf.consultation_fee
                    ELSE s.fee_amount
                END as effective_consultation_fee,
                CASE 
                    WHEN dsf.follow_up_fee > 0 THEN dsf.follow_up_fee
                    ELSE s.fee_amount * 0.7
                END as effective_follow_up_fee,
                CASE 
                    WHEN dsf.emergency_fee > 0 THEN dsf.emergency_fee
                    ELSE s.fee_amount * 1.5
                END as effective_emergency_fee
            FROM services s
            LEFT JOIN doctor_service_fees dsf ON s.id = dsf.service_id AND dsf.doctor_id = ?
            WHERE s.is_registration_service = 1 AND s.status = 'active'
            ORDER BY s.name
        ");
        $stmt->execute([$doctor_id]);
        $services = $stmt->fetchAll();
        
        $doctor_stmt = $pdo->prepare("SELECT CONCAT(first_name, ' ', last_name) as name FROM employees WHERE id = ?");
        $doctor_stmt->execute([$doctor_id]);
        $doctor_name = $doctor_stmt->fetchColumn();
        
        $response = [
            'success' => true,
            'doctor_id' => $doctor_id,
            'doctor_name' => $doctor_name,
            'services' => $services
        ];
        
    } elseif ($service_id) {
        // Get all doctors available for this service
        $stmt = $pdo->prepare("
            SELECT 
                e.id as doctor_id,
                CONCAT(e.first_name, ' ', e.last_name) as doctor_name,
                e.medical_specialization,
                d.name as department_name,
                s.fee_amount as base_fee,
                dsf.consultation_fee,
                dsf.follow_up_fee,
                dsf.emergency_fee,
                CASE 
                    WHEN dsf.consultation_fee > 0 THEN dsf.consultation_fee
                    ELSE s.fee_amount
                END as effective_consultation_fee,
                CASE 
                    WHEN dsf.follow_up_fee > 0 THEN dsf.follow_up_fee
                    ELSE s.fee_amount * 0.7
                END as effective_follow_up_fee,
                CASE 
                    WHEN dsf.emergency_fee > 0 THEN dsf.emergency_fee
                    ELSE s.fee_amount * 1.5
                END as effective_emergency_fee
            FROM employees e
            LEFT JOIN departments d ON e.department_id = d.id
            LEFT JOIN doctor_service_fees dsf ON e.id = dsf.doctor_id AND dsf.service_id = ?
            JOIN services s ON s.id = ?
            WHERE e.status = 'active' 
            AND (e.medical_license_type = 'doctor' OR e.position LIKE '%doctor%')
            AND s.is_registration_service = 1 AND s.status = 'active'
            ORDER BY e.first_name, e.last_name
        ");
        $stmt->execute([$service_id, $service_id]);
        $doctors = $stmt->fetchAll();
        
        $service_stmt = $pdo->prepare("SELECT name, code, fee_amount FROM services WHERE id = ?");
        $service_stmt->execute([$service_id]);
        $service_data = $service_stmt->fetch();
        
        $response = [
            'success' => true,
            'service_id' => $service_id,
            'service_name' => $service_data['name'],
            'service_code' => $service_data['code'],
            'base_fee' => floatval($service_data['fee_amount']),
            'doctors' => $doctors
        ];
    }
    
    echo json_encode($response, JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_PRETTY_PRINT);
}
?>
