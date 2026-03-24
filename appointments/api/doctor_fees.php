<?php
/**
 * Doctor Fees API for Appointment Booking
 * Returns doctor consultation fees for appointment booking system
 */

header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../includes/session.php';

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
    $appointment_type = $_GET['appointment_type'] ?? 'consultation';
    $department_id = $_GET['department_id'] ?? null;
    
    if (!$doctor_id) {
        throw new Exception('Doctor ID is required');
    }
    
    // Get doctor information
    $doctor_stmt = $pdo->prepare("
        SELECT 
            e.id,
            CONCAT(e.first_name, ' ', e.last_name) as full_name,
            e.first_name,
            e.last_name,
            e.employee_id,
            e.medical_specialization,
            e.position,
            d.name as department_name,
            d.id as department_id
        FROM employees e
        LEFT JOIN departments d ON e.department_id = d.id
        WHERE e.id = ? AND e.status = 'active'
    ");
    $doctor_stmt->execute([$doctor_id]);
    $doctor = $doctor_stmt->fetch();
    
    if (!$doctor) {
        throw new Exception('Doctor not found or inactive');
    }
    
    // Get doctor fees
    $fee_stmt = $pdo->prepare("
        SELECT fee_type, amount, currency, notes
        FROM doctor_fees 
        WHERE doctor_id = ? 
        AND status = 'active'
        AND (effective_until IS NULL OR effective_until >= CURDATE())
        ORDER BY fee_type
    ");
    $fee_stmt->execute([$doctor_id]);
    $fees = $fee_stmt->fetchAll();
    
    // Process fees into array
    $fee_data = [];
    foreach ($fees as $fee) {
        $fee_data[$fee['fee_type']] = [
            'amount' => floatval($fee['amount']),
            'currency' => $fee['currency'] ?: $currency,
            'notes' => $fee['notes']
        ];
    }
    
    // Default fee structure if no fees are set
    $default_consultation_fee = 500;
    
    $consultation_fee = $fee_data['consultation']['amount'] ?? $default_consultation_fee;
    $followup_fee = $fee_data['followup']['amount'] ?? ($consultation_fee * 0.7);
    $emergency_fee = $fee_data['emergency']['amount'] ?? ($consultation_fee * 1.5);
    $specialist_fee = $fee_data['specialist']['amount'] ?? ($consultation_fee * 1.2);
    $procedure_fee = $fee_data['procedure']['amount'] ?? ($consultation_fee * 2.0);
    
    // Determine applicable fee based on appointment type
    $selected_fee = $consultation_fee;
    $fee_type_used = 'consultation';
    
    switch (strtolower($appointment_type)) {
        case 'followup':
        case 'follow-up':
        case 'follow_up':
            $selected_fee = $followup_fee;
            $fee_type_used = 'followup';
            break;
        case 'emergency':
            $selected_fee = $emergency_fee;
            $fee_type_used = 'emergency';
            break;
        case 'specialist':
            $selected_fee = $specialist_fee;
            $fee_type_used = 'specialist';
            break;
        case 'procedure':
            $selected_fee = $procedure_fee;
            $fee_type_used = 'procedure';
            break;
        default:
            $selected_fee = $consultation_fee;
            $fee_type_used = 'consultation';
    }
    
    // Get appointment types for reference
    $types_stmt = $pdo->query("
        SELECT id, name, color, duration_minutes, fee_amount
        FROM appointment_types 
        WHERE status = 'active' 
        ORDER BY name
    ");
    $appointment_types = $types_stmt->fetchAll();
    
    // Response data
    $response = [
        'success' => true,
        'doctor' => $doctor,
        'fees' => [
            'consultation' => $consultation_fee,
            'followup' => $followup_fee,
            'emergency' => $emergency_fee,
            'specialist' => $specialist_fee,
            'procedure' => $procedure_fee
        ],
        'selected_fee' => $selected_fee,
        'fee_type_used' => $fee_type_used,
        'currency' => $currency,
        'currency_symbol' => $currency_symbol,
        'appointment_types' => $appointment_types,
        'fee_details' => $fee_data,
        'has_custom_fees' => !empty($fees),
        'default_fee_note' => empty($fees) ? 'Using default fee structure - no custom fees set for this doctor' : null
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
