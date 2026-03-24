# Public Folder Appointment Booking Flow
**System:** MyMediQ BNH Hospital - Public Website  
**Date:** January 13, 2026  
**Version:** 1.0

---

## Overview
This document describes the complete appointment booking functional flow in the **public folder** - the patient-facing website interface for booking appointments.

---

## Architecture Components

### File Structure
```
public/
├── pages/
│   ├── find-doctors.php          # Step 1: Search and select doctor
│   ├── available-slots.php       # Step 2: View and select time slot
│   ├── booking-form.php          # Step 3: Enter patient details
│   ├── booking-payment.php       # Step 4: Complete payment
│   ├── booking-confirmation.php  # Step 5: Confirmation page
│   ├── verify-payment.php        # Payment verification
│   ├── fonepay-qr.php           # FonePay QR payment
│   ├── fonepay-verify.php       # FonePay verification
│   └── fonepay-callback.php     # FonePay callback handler
├── ajax/
│   └── redirect_fonepay.php     # FonePay redirect handler
├── includes/
│   └── components/
│       ├── appointment-form.php  # Reusable form component
│       └── booking-progress.php  # Progress indicator
└── book-appointment.php         # Simple form handler (legacy)
```

### Database Tables
- `appointments` - Main appointment records
- `appointment_slots` - Time slot availability
- `patients` - Patient information
- `employees` - Doctor information
- `departments` - Department data
- `fonepay_transactions` - Payment tracking
- `website_appointments` - Simple booking requests (legacy)

---

## Complete Booking Flow

### **Step 1: Find Doctor**
**File:** `public/pages/find-doctors.php`

**Functionality:**
- Display list of doctors with filters
- Search by name, department, specialization
- View doctor profiles
- Click "Book Appointment" button

**User Actions:**
1. Browse or search for doctor
2. View doctor details (specialization, department)
3. Click "Book Appointment"

**Data Flow:**
```
User → Select Doctor → available-slots.php?doctor_id=X
```

---

### **Step 2: Select Available Slot**
**File:** `public/pages/available-slots.php`

**Functionality:**
- Display calendar for selected doctor
- Show available time slots by date
- Color-coded slot status:
  - ✅ Green = Available
  - 🔒 Gray = Booked
  - 🕒 Orange = Reserved (temporary hold)
  - ❌ Red = Unavailable

**User Actions:**
1. Select preferred date
2. View available time slots
3. Click on available slot

**Backend Process:**
```sql
-- Fetch available slots
SELECT * FROM appointment_slots 
WHERE doctor_id = ? 
AND slot_date = ? 
AND status = 'available'
ORDER BY slot_number
```

**Data Flow:**
```
User → Select Slot → booking-form.php?doctor_id=X&date=Y&slot_id=Z&time=T
```

---

### **Step 3: Complete Booking Form**
**File:** `public/pages/booking-form.php`

**Slot Reservation Logic:**
```php
// ATOMIC SLOT RESERVATION with FOR UPDATE lock
BEGIN TRANSACTION;

SELECT * FROM appointment_slots 
WHERE id = ? FOR UPDATE;

// Check slot availability:
// 1. Status = 'available' with no assignment
// 2. Status = 'reserved' by same session token (refresh)
// 3. Status = 'reserved' but expired (> 10 min)
// 4. Status = 'booked' but payment pending > 10 min

if (slot_available) {
    // Reserve slot immediately with session token
    UPDATE appointment_slots 
    SET status = 'reserved',
        notes = 'token:SESSION_TOKEN',
        updated_at = NOW()
    WHERE id = ?;
    
    COMMIT;
    
    // Store in session
    $_SESSION['reserved_slot_id'] = slot_id;
    $_SESSION['reserved_slot_time'] = timestamp;
}
```

**Form Fields:**
- **Patient Type:** New/Existing
- **For Existing Patients:**
  - Patient ID (autocomplete search)
- **For New Patients:**
  - First Name, Middle Name, Last Name
  - Date of Birth, Age, Gender
  - Phone, Email
  - Address, Emergency Contact
- **Appointment Details:**
  - Reason for visit (notes)
  - Medical history (optional)

**Validation:**
```php
// Required fields
- first_name
- last_name
- phone
- date_of_birth OR age
- gender

// Email validation
filter_var($email, FILTER_VALIDATE_EMAIL)

// Phone format validation
preg_match('/^[0-9]{10}$/', $phone)
```

**Backend Process:**
```php
// 1. Validate CSRF token
validateCSRFToken($_POST['csrf_token']);

// 2. Validate slot still reserved by this session
if ($_SESSION['reserved_slot_id'] != $slot_id) {
    error('Slot reservation expired');
}

// 3. Create/Update patient record
if (patient_type == 'existing') {
    // Use existing patient_id
} else {
    // Generate new patient_id
    $patient_id = generatePatientId($pdo);
    
    INSERT INTO patients (
        patient_id, first_name, last_name, 
        phone, email, date_of_birth, age, gender, ...
    ) VALUES (...);
}

// 4. Get booking fee
$booking_fee = getBookingFee($pdo, $doctor_id, $default = 500);

// 5. Create appointment record
$appointment_number = generateAppointmentNumber($pdo);

INSERT INTO appointments (
    appointment_id, patient_id, doctor_id, 
    department_id, appointment_date, appointment_time,
    notes, status, payment_status, booking_fee, ...
) VALUES (
    ?, ?, ?, ?, ?, ?, 
    ?, 'pending', 'unpaid', ?, ...
);

$appointment_id = lastInsertId();

// 6. Update slot to 'booked' (temporary)
UPDATE appointment_slots 
SET status = 'booked',
    patient_id = ?,
    appointment_id = ?,
    updated_at = NOW()
WHERE id = ?;

// 7. Store in session for payment
$_SESSION['pending_appointment_id'] = $appointment_id;
```

**Data Flow:**
```
User → Submit Form → booking-payment.php?appointment_id=X
```

---

### **Step 4: Payment**
**File:** `public/pages/booking-payment.php`

**Payment Timer:**
- 10-minute countdown timer
- If timer expires: appointment cancelled, slot released

**Available Payment Methods:**
```php
// Fetch active payment methods
SELECT id, name, description, logo, requires_reference
FROM payment_methods 
WHERE is_active = 1 
ORDER BY is_default DESC, name ASC
```

**Common Payment Methods:**
1. **FonePay** (Digital wallet)
2. **eSewa** (Digital wallet)
3. **Cash** (Pay at hospital)
4. **Bank Transfer**
5. **Card Payment**

**Payment Flow Options:**

#### **Option A: FonePay QR Payment**
```
1. User selects FonePay
2. Redirect to fonepay-qr.php?appointment_id=X
3. Generate QR code via FonePay API
4. Display QR code + WebSocket listener
5. User scans QR with FonePay app
6. Real-time payment notification via WebSocket
7. Verify payment via FonePay API
8. Update appointment: payment_status = 'paid'
9. Redirect to booking-confirmation.php
```

**FonePay QR Generation:**
```php
// File: fonepay-qr.php
require_once 'includes/fonepay/FonePayAPI.php';
$fonepay = new FonePayAPI();

$payment_data = [
    'amount' => $booking_fee,
    'remarks1' => "Appointment: " . $appointment_number,
    'remarks2' => "Patient: " . $patient_name,
    'patient_id' => $patient_id,
    'appointment_id' => $appointment_id
];

$qr_result = $fonepay->generateQR($payment_data);

// Store transaction
INSERT INTO fonepay_transactions (
    appointment_id, patient_id, prn, temp_prn,
    amount, status, qr_message, websocket_url, ...
) VALUES (...);

// Display QR code
echo '<img src="data:image/png;base64,' . $qr_result['qr_message'] . '">';

// WebSocket listener for real-time updates
<script>
const ws = new WebSocket('<?php echo $websocket_url; ?>');
ws.onmessage = function(event) {
    const data = JSON.parse(event.data);
    if (data.status === 'success') {
        window.location.href = 'verify-payment.php?temp_prn=' + temp_prn;
    }
};
</script>
```

**FonePay Verification:**
```php
// File: fonepay-verify.php
$fonepay->verifyPayment($temp_prn);

if (payment_successful) {
    // Update appointment
    UPDATE appointments 
    SET payment_status = 'paid',
        status = 'confirmed',
        updated_at = NOW()
    WHERE id = ?;
    
    // Update slot
    UPDATE appointment_slots 
    SET status = 'booked'
    WHERE id = ?;
    
    // Update transaction
    UPDATE fonepay_transactions 
    SET status = 'completed',
        verified_at = NOW()
    WHERE temp_prn = ?;
    
    // Redirect
    header('Location: booking-confirmation.php?appointment_id=' . $id);
}
```

#### **Option B: Cash Payment**
```
1. User selects "Pay at Hospital"
2. Appointment status = 'pending_payment'
3. Skip payment, go to confirmation
4. Display: "Please pay at reception"
```

#### **Option C: Other Payment Methods**
```
1. User selects payment method
2. Enter payment reference (if required)
3. Submit payment details
4. Appointment status = 'pending_verification'
5. Admin verifies payment manually
```

**Payment Record:**
```php
// Create payment record
INSERT INTO fonepay_transactions (
    appointment_id, patient_id, payment_method,
    amount, payment_reference, status, ...
) VALUES (...);
```

---

### **Step 5: Confirmation**
**File:** `public/pages/booking-confirmation.php`

**Display Information:**
- ✅ Success message
- Appointment ID
- Patient name
- Doctor name
- Department
- Date & Time
- Payment status
- Total amount paid

**Confirmation Page:**
```php
// Fetch complete appointment details
SELECT a.*, 
       p.first_name, p.last_name, p.patient_id,
       e.full_name as doctor_name, e.position,
       d.name as department_name,
       at.name as appointment_type_name
FROM appointments a
JOIN patients p ON a.patient_id = p.id
JOIN employees e ON a.doctor_id = e.id
JOIN departments d ON a.department_id = d.id
LEFT JOIN appointment_types at ON a.appointment_type_id = at.id
WHERE a.id = ?
```

**User Actions:**
- Print appointment slip
- Download confirmation PDF
- Add to calendar
- Share via email

**Email Notification:**
```php
// Send confirmation email
$email_data = [
    'to' => $patient_email,
    'subject' => 'Appointment Confirmation - ' . $appointment_number,
    'template' => 'appointment_confirmation',
    'data' => $appointment
];

sendEmail($email_data);
```

---

## State Management

### Appointment Status Flow
```
pending → confirmed → completed
   ↓
cancelled / no_show
```

### Payment Status Flow
```
unpaid → pending → paid
   ↓
failed / refunded
```

### Slot Status Flow
```
available → reserved → booked
   ↓            ↓
available    available (if expired/cancelled)
```

---

## Session Management

**Reserved Slot Session:**
```php
$_SESSION['reserved_slot_id'] = slot_id;
$_SESSION['reserved_slot_time'] = timestamp;
$_SESSION['slot_reservation_token'] = unique_token;
```

**Pending Appointment Session:**
```php
$_SESSION['pending_appointment_id'] = appointment_id;
$_SESSION['pending_payment_amount'] = booking_fee;
```

**Expiration Rules:**
- Slot reservation: 10 minutes
- Payment pending: 10 minutes
- Session token: Until browser closed

---

## Security Measures

### 1. **CSRF Protection**
```php
// Generate token
$csrf_token = generateCSRFToken();

// Validate on form submit
validateCSRFToken($_POST['csrf_token']);
```

### 2. **Slot Locking**
```sql
-- Atomic reservation with FOR UPDATE
SELECT * FROM appointment_slots 
WHERE id = ? FOR UPDATE;

-- Prevents double booking
```

### 3. **Session Token Validation**
```php
// Each session gets unique token
$token = bin2hex(random_bytes(16));

// Stored in slot notes: "token:abc123..."
UPDATE appointment_slots 
SET notes = 'token:' . $token
WHERE id = ?;
```

### 4. **Payment Verification**
```php
// Verify payment via API
$fonepay->verifyPayment($prn);

// Double-check transaction status
if (transaction_status != 'completed') {
    reject_payment();
}
```

### 5. **Input Sanitization**
```php
// All inputs sanitized
$name = htmlspecialchars(trim($_POST['name']));
$email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
$phone = preg_replace('/[^0-9]/', '', $_POST['phone']);
```

---

## Error Handling

### Common Errors

**1. Slot No Longer Available**
```php
if (!$slot_available) {
    $_SESSION['booking_error'] = 'This time slot is no longer available...';
    header('Location: available-slots.php');
    exit;
}
```

**2. Reservation Expired**
```php
if ($seconds_remaining <= 0) {
    $_SESSION['booking_error'] = 'Your booking reservation has expired...';
    // Release slot
    UPDATE appointment_slots SET status = 'available' WHERE id = ?;
    header('Location: find-doctors.php');
    exit;
}
```

**3. Payment Failed**
```php
if ($payment_failed) {
    $_SESSION['payment_error'] = 'Payment processing failed...';
    // Keep appointment pending for retry
    header('Location: booking-payment.php?appointment_id=' . $id);
    exit;
}
```

**4. Duplicate Booking**
```php
// Check for existing appointments
$existing = SELECT * FROM appointments 
WHERE patient_id = ? 
AND doctor_id = ? 
AND appointment_date = ?
AND status NOT IN ('cancelled', 'no_show');

if ($existing) {
    error('You already have an appointment with this doctor on this date');
}
```

---

## API Endpoints (AJAX)

### 1. **Search Patients**
**Endpoint:** `pages/ajax/search-patients.php`
```javascript
GET /pages/ajax/search-patients.php?search=john

Response:
{
  "success": true,
  "patients": [
    {
      "id": 1,
      "patient_id": "P000001",
      "first_name": "John",
      "last_name": "Doe",
      "phone": "9841234567",
      "email": "john@example.com"
    }
  ]
}
```

### 2. **Get Available Slots**
**Endpoint:** `pages/ajax/get-slots.php`
```javascript
GET /pages/ajax/get-slots.php?doctor_id=1&date=2026-01-15

Response:
{
  "success": true,
  "slots": [
    {
      "id": 101,
      "slot_number": 1,
      "time": "09:00",
      "status": "available"
    },
    {
      "id": 102,
      "slot_number": 2,
      "time": "09:30",
      "status": "booked"
    }
  ]
}
```

### 3. **Check Payment Status**
**Endpoint:** `ajax/redirect_fonepay.php`
```javascript
POST /ajax/redirect_fonepay.php

Data: {
  appointment_id: 123,
  prn: "ABC123",
  action: "verify"
}

Response:
{
  "success": true,
  "payment_status": "paid",
  "redirect_url": "booking-confirmation.php?appointment_id=123"
}
```

---

## Helper Functions

### **generatePatientId()**
```php
function generatePatientId($pdo) {
    $prefix = 'P';
    $stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING(patient_id, 2) AS UNSIGNED)) as max_id FROM patients");
    $result = $stmt->fetch();
    $next_number = ($result['max_id'] ?? 0) + 1;
    return $prefix . str_pad($next_number, 6, '0', STR_PAD_LEFT);
    // Returns: P000001, P000002, etc.
}
```

### **generateAppointmentNumber()**
```php
function generateAppointmentNumber($pdo) {
    $setting = getSystemSetting('appointment_id_format', 'appointments', 'APT-{YYYY}{MM}{DD}-{SEQ}');
    $prefix = 'APT-';
    $date_part = date('Ymd');
    
    // Get daily sequence
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE DATE(created_at) = CURDATE()");
    $stmt->execute();
    $count = $stmt->fetchColumn() + 1;
    
    return $prefix . $date_part . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
    // Returns: APT-20260113-0001
}
```

### **getBookingFee()**
```php
function getBookingFee($pdo, $doctor_id, $default = 500.00) {
    // Check doctor-specific fee
    $stmt = $pdo->prepare("SELECT amount FROM doctor_fees WHERE doctor_id = ? AND fee_type = 'consultation' AND status = 'active'");
    $stmt->execute([$doctor_id]);
    $fee = $stmt->fetchColumn();
    
    if ($fee) return floatval($fee);
    
    // Check system setting
    $system_fee = getSystemSetting('default_consultation_fee', 'billing', null);
    if ($system_fee) return floatval($system_fee);
    
    // Return default
    return $default;
}
```

---

## Timing & Expiration

| Action | Duration | Behavior on Expiry |
|--------|----------|-------------------|
| Slot Reservation | 10 minutes | Released back to 'available' |
| Payment Pending | 10 minutes | Appointment cancelled, slot released |
| Session Token | Browser session | All reservations cleared |
| FonePay QR | 15 minutes | Transaction expires, new QR needed |

---

## Database Transactions

### Critical Operations Using Transactions:

**1. Slot Reservation**
```sql
START TRANSACTION;
SELECT * FROM appointment_slots WHERE id = ? FOR UPDATE;
UPDATE appointment_slots SET status = 'reserved' WHERE id = ?;
COMMIT;
```

**2. Appointment Creation**
```sql
START TRANSACTION;
INSERT INTO patients (...) VALUES (...);
INSERT INTO appointments (...) VALUES (...);
UPDATE appointment_slots SET status = 'booked' WHERE id = ?;
COMMIT;
```

**3. Payment Completion**
```sql
START TRANSACTION;
UPDATE appointments SET payment_status = 'paid', status = 'confirmed';
UPDATE appointment_slots SET status = 'booked';
INSERT INTO fonepay_transactions (...);
COMMIT;
```

---

## Component Usage

### **Appointment Form Component**
**File:** `public/includes/components/appointment-form.php`

**Usage:**
```php
<?php
$form_config = [
    'action' => 'book-appointment.php',
    'show_doctor_select' => true,
    'doctors' => $doctors_array,
    'button_text' => 'Book Now',
    'button_icon' => 'fas fa-calendar-check'
];
include 'includes/components/appointment-form.php';
?>
```

**Features:**
- Reusable across multiple pages
- Responsive design (mobile-friendly)
- Built-in validation
- Configurable fields

---

## Testing Checklist

- [ ] Can find and select doctor
- [ ] Can view available slots
- [ ] Can reserve slot (10-min hold)
- [ ] Can complete patient form
- [ ] Slot reservation prevents double booking
- [ ] Payment timer countdown works
- [ ] FonePay QR generation successful
- [ ] WebSocket real-time updates work
- [ ] Payment verification accurate
- [ ] Confirmation page displays correctly
- [ ] Email notification sent
- [ ] Expired reservations auto-release
- [ ] CSRF protection working
- [ ] Mobile responsive design
- [ ] Error handling graceful

---

## Future Enhancements

1. **SMS Notifications** - Send appointment reminders via SMS
2. **Calendar Integration** - Add to Google/Outlook calendar
3. **Video Consultation** - Option for telemedicine appointments
4. **Rescheduling** - Allow patients to reschedule online
5. **Multi-language Support** - Nepali/English interface
6. **Insurance Integration** - Verify insurance coverage
7. **Doctor Availability** - Real-time doctor schedule updates
8. **Queue Management** - Live queue position tracking

---

## Related Documentation
- [Main Appointment System Flow](APPOINTMENT_SYSTEM_FLOW.md) (Backend/Admin)
- [FonePay Integration Guide](FONEPAY_INTEGRATION.md)
- [Public Folder Improvements](PUBLIC_FOLDER_IMPROVEMENTS.md)
- [Department Data Flow](DEPARTMENT_DATA_FLOW.md)

---

**Document Status:** Complete  
**Last Updated:** January 13, 2026  
**Maintained By:** Development Team
