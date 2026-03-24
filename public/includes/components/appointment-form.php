<?php
/**
 * Reusable Appointment Form Component
 * 
 * Usage:
 * $form_config = [
 *     'action' => '../book-appointment.php',
 *     'show_doctor_select' => true,
 *     'show_service_select' => false,
 *     'doctors' => $doctors_array,
 *     'services' => $services_array,
 *     'button_text' => 'Book Appointment',
 *     'button_icon' => 'fas fa-calendar-check'
 * ];
 * include 'includes/components/appointment-form.php';
 */

// Default configuration
$form_defaults = [
    'action' => '../book-appointment.php',
    'method' => 'POST',
    'show_doctor_select' => true,
    'show_service_select' => false,
    'doctors' => [],
    'services' => [],
    'button_text' => 'Book Appointment',
    'button_icon' => 'fas fa-calendar-check',
    'form_id' => 'appointmentForm',
    'form_class' => 'appointment-form'
];

// Merge with provided config
$form = array_merge($form_defaults, $form_config ?? []);
?>

<style>
.appointment-form {
    background: white;
    padding: 40px;
    border-radius: 16px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.08);
}

.appointment-form .form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 20px;
}

.appointment-form .form-group {
    display: flex;
    flex-direction: column;
}

.appointment-form .form-group.full-width {
    grid-column: 1 / -1;
}

.appointment-form label {
    font-weight: 600;
    color: #333;
    margin-bottom: 8px;
    font-size: 14px;
}

.appointment-form input,
.appointment-form select,
.appointment-form textarea {
    padding: 14px 16px;
    border: 2px solid #e9ecef;
    border-radius: 12px;
    font-size: 15px;
    transition: all 0.3s;
}

.appointment-form input:focus,
.appointment-form select:focus,
.appointment-form textarea:focus {
    outline: none;
    border-color: var(--db-primary, #23458b);
    box-shadow: 0 0 0 4px rgba(35, 69, 139, 0.1);
}

.appointment-form textarea {
    min-height: 120px;
    resize: vertical;
}

.appointment-form .btn-submit {
    background: var(--db-primary, #23458b);
    color: white;
    padding: 16px 35px;
    border-radius: 12px;
    font-weight: 600;
    font-size: 16px;
    border: none;
    cursor: pointer;
    transition: all 0.3s;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    justify-content: center;
}

.appointment-form .btn-submit:hover {
    background: var(--db-primary-dark, #1a3366);
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(35, 69, 139, 0.3);
}

@media (max-width: 768px) {
    .appointment-form {
        padding: 25px 20px;
    }
    
    .appointment-form .form-row {
        grid-template-columns: 1fr;
        gap: 15px;
    }
    
    .appointment-form label {
        font-size: 13px;
    }
    
    .appointment-form input,
    .appointment-form select,
    .appointment-form textarea {
        padding: 12px 15px;
        font-size: 14px;
    }
    
    .appointment-form .btn-submit {
        padding: 14px 25px;
        font-size: 15px;
    }
}

@media (max-width: 480px) {
    .appointment-form {
        padding: 20px 15px;
    }
}
</style>

<form class="<?php echo htmlspecialchars($form['form_class']); ?>" 
      id="<?php echo htmlspecialchars($form['form_id']); ?>" 
      action="<?php echo htmlspecialchars($form['action']); ?>" 
      method="<?php echo htmlspecialchars($form['method']); ?>">
    
    <div class="form-row">
        <div class="form-group">
            <label for="<?php echo $form['form_id']; ?>_name">Full Name *</label>
            <input type="text" id="<?php echo $form['form_id']; ?>_name" name="name" required>
        </div>
        <div class="form-group">
            <label for="<?php echo $form['form_id']; ?>_email">Email Address *</label>
            <input type="email" id="<?php echo $form['form_id']; ?>_email" name="email" required>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label for="<?php echo $form['form_id']; ?>_phone">Phone Number *</label>
            <input type="tel" id="<?php echo $form['form_id']; ?>_phone" name="phone" required>
        </div>
        <div class="form-group">
            <label for="<?php echo $form['form_id']; ?>_date">Preferred Date *</label>
            <input type="date" id="<?php echo $form['form_id']; ?>_date" name="date" required 
                   min="<?php echo date('Y-m-d'); ?>">
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label for="<?php echo $form['form_id']; ?>_time">Preferred Time *</label>
            <select id="<?php echo $form['form_id']; ?>_time" name="time" required>
                <option value="">Select Time</option>
                <option value="09:00">09:00 AM</option>
                <option value="10:00">10:00 AM</option>
                <option value="11:00">11:00 AM</option>
                <option value="14:00">02:00 PM</option>
                <option value="15:00">03:00 PM</option>
                <option value="16:00">04:00 PM</option>
            </select>
        </div>
        
        <?php if ($form['show_doctor_select'] && !empty($form['doctors'])): ?>
        <div class="form-group">
            <label for="<?php echo $form['form_id']; ?>_doctor">Preferred Doctor</label>
            <select id="<?php echo $form['form_id']; ?>_doctor" name="doctor">
                <option value="">Any Available Doctor</option>
                <?php foreach ($form['doctors'] as $doctor): 
                    $doctor_name = $doctor['full_name'] ?? trim(($doctor['first_name'] ?? '') . ' ' . ($doctor['last_name'] ?? ''));
                    $doctor_info = $doctor['position'] ?? $doctor['department_name'] ?? '';
                ?>
                <option value="<?php echo htmlspecialchars($doctor_name); ?>">
                    <?php echo htmlspecialchars($doctor_name . ($doctor_info ? ' - ' . $doctor_info : '')); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        
        <?php if ($form['show_service_select'] && !empty($form['services'])): ?>
        <div class="form-group">
            <label for="<?php echo $form['form_id']; ?>_service">Service *</label>
            <select id="<?php echo $form['form_id']; ?>_service" name="service" required>
                <option value="">Select Service</option>
                <?php foreach ($form['services'] as $service): ?>
                <option value="<?php echo htmlspecialchars($service['name']); ?>">
                    <?php echo htmlspecialchars($service['name']); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
    </div>
    
    <div class="form-group full-width">
        <label for="<?php echo $form['form_id']; ?>_message">Reason for Visit / Symptoms</label>
        <textarea id="<?php echo $form['form_id']; ?>_message" name="message" 
                  placeholder="Please describe your symptoms or reason for consultation..."></textarea>
    </div>
    
    <button type="submit" class="btn-submit">
        <?php if (!empty($form['button_icon'])): ?>
        <i class="<?php echo htmlspecialchars($form['button_icon']); ?>"></i>
        <?php endif; ?>
        <?php echo htmlspecialchars($form['button_text']); ?>
    </button>
</form>
