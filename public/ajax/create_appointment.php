<?php
/**
 * Create Appointment AJAX Endpoint
 * Creates a new appointment record
 */

session_start();
header('Content-Type: application/json');
require_once dirname(__DIR__, 2) . '/config/config.php';
require_once dirname(__DIR__, 2) . '/includes/billing_helpers.php';
require_once dirname(__DIR__, 2) . '/includes/core/security.php';

try {
    $pdo = getDatabaseConnection();
    
    // Get request data
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Verify CSRF token
    $csrf_token = $input['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!validateCSRFToken($csrf_token)) {
        echo json_encode(['success' => false, 'message' => 'Invalid security token. Please refresh the page and try again.']);
        exit;
    }
    
    $doctor_id = isset($input['doctor_id']) ? (int)$input['doctor_id'] : null;
    $patient_id = isset($input['patient_id']) ? (int)$input['patient_id'] : null;
    $appointment_date = isset($input['appointment_date']) ? $input['appointment_date'] : null;
    $slot_id = isset($input['slot_id']) ? (int)$input['slot_id'] : null;
    $slot_time = isset($input['slot_time']) ? $input['slot_time'] : null;
    
    // Store patient_id in session for booking flow checks
    if ($patient_id) {
        $_SESSION['last_patient_id'] = $patient_id;
    }
    $booking_fee = isset($input['booking_fee']) ? (float)$input['booking_fee'] : 0;
    
    // Get the actual slot time from slot_id
    $calculated_slot_time = null;
    if ($slot_id) {
        $slot_stmt = $pdo->prepare("
            SELECT s.slot_number, s.duration_minutes, ds.start_time, ds.slot_duration
            FROM appointment_slots s
            LEFT JOIN doctor_schedules ds ON s.schedule_id = ds.id
            WHERE s.id = ?
        ");
        $slot_stmt->execute([$slot_id]);
        $slot_data = $slot_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($slot_data && !empty($slot_data['start_time'])) {
            // Calculate actual appointment time
            $start_time = new DateTime($slot_data['start_time']);
            $slot_duration = $slot_data['slot_duration'] ?? $slot_data['duration_minutes'] ?? 30;
            $slot_offset_minutes = ($slot_data['slot_number'] - 1) * $slot_duration;
            $start_time->add(new DateInterval('PT' . $slot_offset_minutes . 'M'));
            $calculated_slot_time = $start_time->format('H:i:s');
        }
    }
    
    // Use calculated time or fallback to passed slot_time
    $appointment_time = $calculated_slot_time ?? $slot_time ?? '09:00:00';
    
    // Validation - ALL fields including slot_id are REQUIRED
    if (!$doctor_id || !$patient_id || !$appointment_date) {
        echo json_encode([
            'success' => false, 
            'message' => 'Missing required information. Please start over.',
            'redirect_to_doctors' => true
        ]);
        exit;
    }
    
    // SLOT ID IS MANDATORY - cannot create appointment without a valid slot
    if (!$slot_id || $slot_id <= 0) {
        echo json_encode([
            'success' => false, 
            'message' => 'No time slot selected. Please select a time slot first.',
            'redirect_to_slots' => true,
            'doctor_id' => $doctor_id,
            'date' => $appointment_date
        ]);
        exit;
    }
    
    // Verify slot actually exists in database
    $slot_exists = $pdo->prepare("SELECT id FROM appointment_slots WHERE id = ?");
    $slot_exists->execute([$slot_id]);
    if (!$slot_exists->fetch()) {
        echo json_encode([
            'success' => false, 
            'message' => 'Invalid time slot. Please select a valid time slot.',
            'redirect_to_slots' => true,
            'doctor_id' => $doctor_id,
            'date' => $appointment_date
        ]);
        exit;
    }
    
    // Check if patient already has a paid/confirmed booking with the same doctor on the same date
    $existing_booking = $pdo->prepare("
        SELECT a.id, a.appointment_time, a.status, a.payment_status
        FROM appointments a
        WHERE a.patient_id = ? 
        AND a.doctor_id = ? 
        AND a.appointment_date = ?
        AND a.status NOT IN ('cancelled', 'no_show')
        AND a.payment_status = 'paid'
        LIMIT 1
    ");
    $existing_booking->execute([$patient_id, $doctor_id, $appointment_date]);
    $existing = $existing_booking->fetch(PDO::FETCH_ASSOC);
    
    if ($existing) {
        $existing_time = date('g:i A', strtotime($existing['appointment_time']));
        echo json_encode([
            'success' => false, 
            'message' => 'You already have a confirmed appointment with this doctor on ' . date('M j, Y', strtotime($appointment_date)) . ' at ' . $existing_time . '. Please cancel your existing appointment before booking a new one.',
            'already_booked' => true,
            'existing_appointment_id' => $existing['id']
        ]);
        exit;
    }
    
    // Check if patient has ANY PENDING appointment (regardless of time)
    // This prevents multiple booking attempts while payment is in progress
    $pending_booking = $pdo->prepare("
        SELECT a.id, a.appointment_number, a.appointment_time, a.slot_id, a.created_at,
               TIMESTAMPDIFF(MINUTE, a.created_at, NOW()) as minutes_ago
        FROM appointments a
        WHERE a.patient_id = ? 
        AND a.doctor_id = ? 
        AND a.appointment_date = ?
        AND a.status NOT IN ('cancelled', 'no_show')
        AND a.payment_status = 'pending'
        ORDER BY a.created_at DESC
        LIMIT 1
    ");
    $pending_booking->execute([$patient_id, $doctor_id, $appointment_date]);
    $pending = $pending_booking->fetch(PDO::FETCH_ASSOC);
    
    if ($pending) {
        // If pending appointment is less than 15 minutes old, redirect to payment
        if ($pending['minutes_ago'] < 15) {
            $minutes_left = 15 - (int)$pending['minutes_ago'];
            echo json_encode([
                'success' => false, 
                'message' => 'You already have a pending appointment. Redirecting to payment...',
                'pending_payment' => true,
                'redirect_to_payment' => true,
                'existing_appointment_id' => $pending['id'],
                'minutes_remaining' => $minutes_left
            ]);
            exit;
        }
        
        // If pending appointment is older than 15 minutes, cancel it and release its slot
        $cancel_old = $pdo->prepare("
            UPDATE appointments 
            SET status = 'cancelled', 
                cancellation_reason = 'Payment timeout - new booking attempt',
                cancelled_at = NOW(),
                updated_at = NOW()
            WHERE id = ?
        ");
        $cancel_old->execute([$pending['id']]);
        
        // Release the old slot
        if ($pending['slot_id']) {
            $release_old = $pdo->prepare("
                UPDATE appointment_slots 
                SET status = 'available', 
                    appointment_id = NULL, 
                    patient_id = NULL,
                    notes = NULL,
                    updated_at = NOW()
                WHERE id = ? AND appointment_id = ?
            ");
            $release_old->execute([$pending['slot_id'], $pending['id']]);
        }
        
        // Cancel related bill
        $cancel_bill = $pdo->prepare("
            UPDATE bills 
            SET status = 'cancelled', updated_at = NOW()
            WHERE appointment_id = ? AND payment_status != 'paid'
        ");
        $cancel_bill->execute([$pending['id']]);
    }
    
    $pdo->beginTransaction();
    
    // Get session reservation token
    $reservation_token = $_SESSION['slot_reservation_token'] ?? '';
    
    // FIRST: Check if ANY paid appointment already exists for this slot
    // This is the primary safeguard against double-booking
    $paid_check = $pdo->prepare("
        SELECT a.id, a.appointment_number, a.patient_id
        FROM appointments a
        WHERE a.slot_id = ?
          AND a.payment_status = 'paid'
          AND a.status NOT IN ('cancelled', 'no_show')
        LIMIT 1
    ");
    $paid_check->execute([$slot_id]);
    $existing_paid = $paid_check->fetch(PDO::FETCH_ASSOC);
    
    if ($existing_paid) {
        $pdo->rollBack();
        echo json_encode([
            'success' => false, 
            'message' => 'This time slot has already been booked by another patient. Please select a different slot.'
        ]);
        exit;
    }
    
    // Verify slot is:
    // 1. Reserved by this session (normal flow - slot reserved when user entered booking-form)
    // 2. Available (fallback if session was lost)
    // 3. Booked but unpaid for more than 10 minutes (expired - can be re-booked)
    // 4. Reserved but expired (> 10 minutes - can be re-booked)
    $slot_check = $pdo->prepare("
        SELECT aps.id, aps.status, aps.patient_id, aps.appointment_id, aps.notes,
               a.payment_status, a.created_at,
               TIMESTAMPDIFF(MINUTE, aps.updated_at, NOW()) as minutes_since_reserved
        FROM appointment_slots aps
        LEFT JOIN appointments a ON a.slot_id = aps.id AND a.status NOT IN ('cancelled', 'no_show')
        WHERE aps.id = ? 
        AND (
            (aps.status = 'reserved' AND aps.notes = ?)
            OR
            (aps.status = 'available' AND (aps.patient_id IS NULL OR aps.patient_id = 0))
            OR 
            (aps.status = 'reserved' AND aps.updated_at < DATE_SUB(NOW(), INTERVAL 10 MINUTE))
            OR
            (aps.status = 'booked' AND (a.payment_status IS NULL OR (a.payment_status != 'paid' AND a.created_at < DATE_SUB(NOW(), INTERVAL 10 MINUTE))))
        )
        FOR UPDATE
    ");
    $slot_check->execute([$slot_id, 'token:' . $reservation_token]);
    $slot = $slot_check->fetch(PDO::FETCH_ASSOC);
    
    if (!$slot) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'This time slot is no longer available. It may be reserved by another patient.']);
        exit;
    }
    
    // If slot was previously booked with expired unpaid appointment, cancel that appointment first
    if ($slot['status'] === 'booked' && $slot['appointment_id']) {
        // Cancel the old unpaid appointment
        $cancel_stmt = $pdo->prepare("
            UPDATE appointments 
            SET status = 'cancelled', updated_at = NOW()
            WHERE id = ? AND payment_status != 'paid'
        ");
        $cancel_stmt->execute([$slot['appointment_id']]);
        
        // Cancel related bill if exists
        $cancel_bill = $pdo->prepare("
            UPDATE bills 
            SET status = 'cancelled', updated_at = NOW()
            WHERE appointment_id = ? AND payment_status != 'paid'
        ");
        $cancel_bill->execute([$slot['appointment_id']]);
        
        // Reset the slot for rebooking
        $reset_slot = $pdo->prepare("
            UPDATE appointment_slots 
            SET status = 'available', patient_id = NULL, appointment_id = NULL, notes = NULL, updated_at = NOW()
            WHERE id = ?
        ");
        $reset_slot->execute([$slot_id]);
    }
    
    // If slot was reserved (either by this session or expired), clear it for booking
    if ($slot['status'] === 'reserved') {
        // Clear reservation, will be set to booked after appointment creation
        $clear_reservation = $pdo->prepare("
            UPDATE appointment_slots 
            SET notes = NULL 
            WHERE id = ?
        ");
        $clear_reservation->execute([$slot_id]);
    }
    
    // Get doctor and department info
    $doctor_stmt = $pdo->prepare("SELECT department_id FROM employees WHERE id = ?");
    $doctor_stmt->execute([$doctor_id]);
    $doctor_info = $doctor_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$doctor_info) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Doctor not found']);
        exit;
    }
    
    // Get system settings
    $settings_stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('appointment_prefix', 'hospital_name')");
    $settings = [];
    while ($row = $settings_stmt->fetch(PDO::FETCH_ASSOC)) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    $appointment_prefix = $settings['appointment_prefix'] ?? 'APT';
    
    // Generate appointment number using system format: PREFIX-SEQUENCE (e.g., APT-000001)
    // Get the highest sequence number from ALL appointments (not just today)
    $stmt = $pdo->prepare("
        SELECT appointment_number 
        FROM appointments 
        WHERE appointment_number LIKE ? 
        ORDER BY CAST(SUBSTRING_INDEX(appointment_number, '-', -1) AS UNSIGNED) DESC 
        LIMIT 1
        FOR UPDATE
    ");
    $stmt->execute([$appointment_prefix . '-%']);
    $last_number = $stmt->fetchColumn();
    
    if ($last_number) {
        // Extract sequence number from format PREFIX-XXXXXX
        $parts = explode('-', $last_number);
        $last_seq = end($parts);
        $seq = is_numeric($last_seq) ? (int)$last_seq + 1 : 1;
    } else {
        $seq = 1;
    }
    
    // Format: PREFIX-PADDED_SEQUENCE (e.g., APT-000001)
    $appointment_number = $appointment_prefix . '-' . str_pad($seq, 6, '0', STR_PAD_LEFT);
    $appointment_id_code = $appointment_number;
    
    // Get appointment type
    $type_stmt = $pdo->prepare("SELECT id FROM appointment_types WHERE status = 'active' ORDER BY id LIMIT 1");
    $type_stmt->execute();
    $appointment_type_id = $type_stmt->fetchColumn() ?: 1;
    
    // Create appointment with SCHEDULED status (will be CONFIRMED after payment)
    // Status flow: scheduled (pending payment) → confirmed (paid) OR cancelled (payment failed/timeout)
    $appointment_stmt = $pdo->prepare("
        INSERT INTO appointments (
            appointment_id, patient_id, doctor_id, department_id, appointment_type_id,
            appointment_date, appointment_time, duration_minutes, 
            status, payment_status, booking_fee, booking_source, appointment_number, slot_id, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, 30, 'scheduled', 'pending', ?, 'online', ?, ?, NOW())
    ");
    
    $appointment_stmt->execute([
        $appointment_id_code,
        $patient_id,
        $doctor_id,
        $doctor_info['department_id'],
        $appointment_type_id,
        $appointment_date,
        $appointment_time,
        $booking_fee,
        $appointment_number,
        $slot_id
    ]);
    
    $appointment_id = $pdo->lastInsertId();
    
    // Update slot status to booked
    $update_slot = $pdo->prepare("
        UPDATE appointment_slots 
        SET status = 'booked', patient_id = ?, appointment_id = ?, updated_at = NOW()
        WHERE id = ?
    ");
    $update_slot->execute([$patient_id, $appointment_id, $slot_id]);
    
    // ============================================
    // CREATE BILL ENTRY FOR UNIFIED REPORTING
    // ============================================
    if ($booking_fee > 0) {
        $bill_number = generateBillNumber($pdo);
        
        // Get FonePay payment method ID (default for online booking)
        $payment_method_id = getFonePayMethodId($pdo);
        
        // Create bill with unpaid status (will be updated when payment is confirmed)
        // Note: bill_details will be created after payment confirmation to avoid FK issues
        $bill_stmt = $pdo->prepare("
            INSERT INTO bills (
                bill_number, patient_id, appointment_id, bill_type, department_id, doctor_id,
                bill_date, subtotal, total_amount, paid_amount, balance_amount,
                payment_method_id, payment_reference, 
                status, payment_status, created_by, created_at
            ) VALUES (?, ?, ?, 'appointment', ?, ?, CURDATE(), ?, ?, 0.00, ?, ?, '', 'pending', 'unpaid', 1, NOW())
        ");
        
        $bill_stmt->execute([
            $bill_number, 
            $patient_id, 
            $appointment_id, 
            $doctor_info['department_id'], 
            $doctor_id,
            $booking_fee, 
            $booking_fee, 
            $booking_fee, 
            $payment_method_id
        ]);
        
        $bill_id = $pdo->lastInsertId();
        
        // Note: bill_details will be created after payment confirmation
        // This avoids foreign key issues and creates records only for paid bills
    }
    
    $pdo->commit();
    
    // Store in session for confirmation page
    $_SESSION['last_appointment'] = [
        'appointment_id' => $appointment_id,
        'appointment_number' => $appointment_number,
        'doctor_id' => $doctor_id,
        'patient_id' => $patient_id,
        'appointment_date' => $appointment_date,
        'appointment_time' => $appointment_time
    ];
    
    echo json_encode([
        'success' => true,
        'message' => 'Appointment booked successfully',
        'appointment_id' => $appointment_id,
        'appointment_number' => $appointment_number
    ]);
    
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Create appointment error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while creating appointment: ' . $e->getMessage()]);
}
