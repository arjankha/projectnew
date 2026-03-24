<?php
// Include initial setup for common includes and configurations
include_once '../includes/initial.php';

// Page specific variables
$current_page = 'doctors';
$page_title = 'Our Doctors - MediQ BNH Hospital';
$page_description = 'Meet our team of experienced doctors and medical specialists at MediQ BNH Hospital - Expert healthcare professionals dedicated to your wellbeing.';

// Include modern header
include_once '../includes/header.php';

// Include content helper for dynamic content management
include_once '../includes/content_helper.php';

// Fetch doctors from database
try {
    $pdo = getDatabaseConnection();
    $stmt = $pdo->prepare("
        SELECT e.id, e.first_name, e.middle_name, e.last_name, e.full_name, e.position, e.profile_picture, e.email, e.phone,
               d.name as department_name,
               GROUP_CONCAT(ms.name SEPARATOR ', ') as specializations
        FROM employees e
        LEFT JOIN departments d ON e.department_id = d.id
        LEFT JOIN medical_specializations ms ON FIND_IN_SET(ms.id, e.medical_specialization) > 0
        WHERE e.status = 'active' 
        AND e.is_doctor = 1
        GROUP BY e.id
        ORDER BY e.department_id, e.first_name
    ");
    $stmt->execute();
    $doctors = $stmt->fetchAll();
} catch (Exception $e) {
    $doctors = [];
    error_log("Error fetching doctors: " . $e->getMessage());
}

// Hero configuration - using standard hero component
$hero_config = [
    'badge_icon' => 'fas fa-user-md',
    'badge_text' => count($doctors) . '+ Doctors Available',
    'title' => getContent('doctors_hero_title', 'Our Medical Team'),
    'subtitle' => getContent('doctors_hero_subtitle', 'Expert Healthcare Professionals Dedicated to Your Wellbeing'),
    'show_cta' => true,
    'cta_text' => 'Book Appointment',
    'cta_link' => '#appointment',
    'cta_icon' => 'fas fa-calendar-check'
];
include_once '../includes/components/hero-section.php';
?>

<style>
/* Doctors Page Mobile Styles */
@media (max-width: 768px) {
    .doctors {
        padding: 50px 0;
    }
    
    .doctors .container {
        padding: 0 15px;
    }
    
    .doctors .section-title {
        margin-bottom: 30px;
    }
    
    .doctors .section-title h2 {
        font-size: 1.75rem;
        margin-bottom: 10px;
    }
    
    .doctors .section-title p {
        font-size: 0.95rem;
    }
    
    .doctors-grid {
        grid-template-columns: 1fr !important;
        gap: 20px !important;
    }
    
    .doctor-card {
        padding: 20px;
    }
    
    .doctor-img {
        margin-bottom: 15px;
    }
    
    .doctor-img img {
        height: 180px;
    }
    
    .doctor-info h3 {
        font-size: 1.1rem;
    }
    
    .doctor-specialty {
        font-size: 0.85rem;
    }
    
    .doctor-desc {
        font-size: 0.9rem;
        -webkit-line-clamp: 2;
    }
    
    .doctor-contact {
        margin: 12px 0 !important;
    }
    
    .doctor-contact p {
        font-size: 0.85rem !important;
        margin-bottom: 5px;
    }
    
    .doctor-social a {
        width: 36px;
        height: 36px;
        font-size: 0.85rem;
    }
    
    /* Appointment Section Mobile */
    .appointment {
        padding: 50px 0;
    }
    
    .appointment .section-title h2 {
        font-size: 1.75rem;
    }
    
    .appointment .section-title p {
        font-size: 0.95rem;
    }
    
    .appointment-form {
        padding: 25px 20px;
        margin: 0 10px;
    }
    
    .appointment-form .form-row {
        flex-direction: column;
        gap: 0;
    }
    
    .appointment-form .form-group {
        width: 100%;
        margin-bottom: 15px;
    }
    
    .appointment-form label {
        font-size: 0.9rem;
        margin-bottom: 6px;
    }
    
    .appointment-form input,
    .appointment-form select,
    .appointment-form textarea {
        padding: 12px 15px;
        font-size: 0.95rem;
    }
    
    .appointment-form .btn {
        padding: 14px 25px;
        font-size: 0.95rem;
    }
}

@media (max-width: 480px) {
    .doctors, .appointment {
        padding: 40px 0;
    }
    
    .doctors .section-title h2,
    .appointment .section-title h2 {
        font-size: 1.5rem;
    }
    
    .doctor-card {
        padding: 15px;
    }
    
    .doctor-img img {
        height: 160px;
    }
    
    .doctor-info h3 {
        font-size: 1rem;
    }
    
    .appointment-form {
        padding: 20px 15px;
    }
}
</style>

    <!-- Doctors Section -->
    <section class="doctors" id="doctors-content">
        <div class="container">
            <div class="section-title">
                <h2><?php echo getContent('doctors_main_title', 'Meet Our Specialists'); ?></h2>
                <p><?php echo getContent('doctors_main_description', 'Our team of board-certified physicians are leaders in their respective fields, committed to providing excellent patient care.'); ?></p>
            </div>
            
            <div class="doctors-grid">
                <?php
                if (!empty($doctors)) {
                    foreach ($doctors as $doctor) {
                        $profile_image = !empty($doctor['profile_picture']) 
                            ? asset('uploads/doctors/' . $doctor['profile_picture']) 
                            : asset('assets/img/default-doctor.jpg');
                        $full_name = $doctor['full_name'] ?? trim($doctor['first_name'] . ' ' . ($doctor['middle_name'] ?? '') . ' ' . $doctor['last_name']);
                ?>
                
                <div class="doctor-card">
                    <div class="doctor-img">
                        <img src="<?php echo htmlspecialchars($profile_image); ?>" alt="<?php echo htmlspecialchars($full_name); ?>">
                    </div>
                    <div class="doctor-info">
                        <h3><?php echo htmlspecialchars($full_name); ?></h3>
                        <span class="doctor-specialty"><?php echo htmlspecialchars($doctor['position'] ?: $doctor['department_name']); ?></span>
                        <?php if (!empty($doctor['specializations'])): ?>
                        <p class="doctor-desc"><?php echo htmlspecialchars($doctor['specializations']); ?></p>
                        <?php endif; ?>
                        <div class="doctor-contact" style="margin: 15px 0; font-size: 0.9rem; color: var(--gray);">
                            <?php if (!empty($doctor['email'])): ?>
                            <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($doctor['email']); ?></p>
                            <?php endif; ?>
                            <?php if (!empty($doctor['phone'])): ?>
                            <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($doctor['phone']); ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="doctor-social">
                            <a href="#appointment"><i class="fas fa-calendar-check"></i></a>
                            <a href="tel:<?php echo htmlspecialchars($doctor['phone'] ?: '+977-1-6614488'); ?>"><i class="fas fa-phone"></i></a>
                            <?php if (!empty($doctor['email'])): ?>
                            <a href="mailto:<?php echo htmlspecialchars($doctor['email']); ?>"><i class="fas fa-envelope"></i></a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <?php 
                    }
                } else {
                    // Default doctors if no database content
                    $default_doctors = [
                        [
                            'name' => 'Dr. Sarah Johnson',
                            'specialty' => 'Cardiologist',
                            'department' => 'Cardiology',
                            'description' => 'Board-certified cardiologist with 15+ years of experience in interventional cardiology.',
                            'image' => 'https://images.unsplash.com/photo-1612349317150-e413f6a5b16d?ixlib=rb-4.0.3&auto=format&fit=crop&w=2070&q=80',
                            'email' => 'sarah.johnson@mediqbnh.com',
                            'phone' => '+977-1-6614488'
                        ],
                        [
                            'name' => 'Dr. Michael Chen',
                            'specialty' => 'Neurosurgeon',
                            'department' => 'Neurology',
                            'description' => 'Specializes in minimally invasive brain and spine surgeries with over 2000 successful procedures.',
                            'image' => 'https://images.unsplash.com/photo-1537368910025-700350fe46c7?ixlib=rb-4.0.3&auto=format&fit=crop&w=2070&q=80',
                            'email' => 'michael.chen@mediqbnh.com',
                            'phone' => '+977-1-6614488'
                        ],
                        [
                            'name' => 'Dr. Emily Rodriguez',
                            'specialty' => 'Pediatrician',
                            'department' => 'Pediatrics',
                            'description' => 'Dedicated to providing comprehensive care for children from infancy through adolescence.',
                            'image' => 'https://images.unsplash.com/photo-1559839734-2b71ea197ec2?ixlib=rb-4.0.3&auto=format&fit=crop&w=2070&q=80',
                            'email' => 'emily.rodriguez@mediqbnh.com',
                            'phone' => '+977-1-6614488'
                        ],
                        [
                            'name' => 'Dr. James Wilson',
                            'specialty' => 'Orthopedic Surgeon',
                            'department' => 'Orthopedics',
                            'description' => 'Specializes in joint replacement surgery and sports medicine with advanced arthroscopic techniques.',
                            'image' => 'https://images.unsplash.com/photo-1582750433449-648ed127bb54?ixlib=rb-4.0.3&auto=format&fit=crop&w=2070&q=80',
                            'email' => 'james.wilson@mediqbnh.com',
                            'phone' => '+977-1-6614488'
                        ]
                    ];

                    foreach ($default_doctors as $doctor) {
                ?>
                
                <div class="doctor-card">
                    <div class="doctor-img">
                        <img src="<?php echo $doctor['image']; ?>" alt="<?php echo htmlspecialchars($doctor['name']); ?>">
                    </div>
                    <div class="doctor-info">
                        <h3><?php echo htmlspecialchars($doctor['name']); ?></h3>
                        <span class="doctor-specialty"><?php echo htmlspecialchars($doctor['specialty']); ?></span>
                        <p class="doctor-desc"><?php echo htmlspecialchars($doctor['description']); ?></p>
                        <div class="doctor-contact" style="margin: 15px 0; font-size: 0.9rem; color: var(--gray);">
                            <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($doctor['email']); ?></p>
                            <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($doctor['phone']); ?></p>
                        </div>
                        <div class="doctor-social">
                            <a href="#appointment"><i class="fas fa-calendar-check"></i></a>
                            <a href="tel:<?php echo htmlspecialchars($doctor['phone']); ?>"><i class="fas fa-phone"></i></a>
                            <a href="mailto:<?php echo htmlspecialchars($doctor['email']); ?>"><i class="fas fa-envelope"></i></a>
                        </div>
                    </div>
                </div>
                
                <?php 
                    }
                }
                ?>
            </div>
        </div>
    </section>

    <!-- Appointment Section -->
    <section class="appointment" id="appointment">
        <div class="container">
            <div class="section-title">
                <h2><?php echo getContent('appointment_title', 'Book Consultation'); ?></h2>
                <p><?php echo getContent('appointment_description', 'Schedule a consultation with our expert doctors. Choose your preferred specialist and time slot.'); ?></p>
            </div>
            
            <form class="appointment-form" id="appointmentForm" action="../book-appointment.php" method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label for="name">Full Name *</label>
                        <input type="text" id="name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="phone">Phone Number *</label>
                        <input type="tel" id="phone" name="phone" required>
                    </div>
                    <div class="form-group">
                        <label for="date">Preferred Date *</label>
                        <input type="date" id="date" name="date" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="time">Preferred Time *</label>
                        <select id="time" name="time" required>
                            <option value="">Select Time</option>
                            <option value="09:00">09:00 AM</option>
                            <option value="10:00">10:00 AM</option>
                            <option value="11:00">11:00 AM</option>
                            <option value="14:00">02:00 PM</option>
                            <option value="15:00">03:00 PM</option>
                            <option value="16:00">04:00 PM</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="doctor">Preferred Doctor</label>
                        <select id="doctor" name="doctor">
                            <option value="">Any Available Doctor</option>
                            <?php if (!empty($doctors)): ?>
                                <?php foreach ($doctors as $doctor): ?>
                                <option value="<?php echo htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']); ?>">
                                    <?php echo htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name'] . ' - ' . ($doctor['position'] ?: $doctor['department_name'])); ?>
                                </option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <?php foreach ($default_doctors as $doctor): ?>
                                <option value="<?php echo htmlspecialchars($doctor['name']); ?>"><?php echo htmlspecialchars($doctor['name'] . ' - ' . $doctor['specialty']); ?></option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="message">Reason for Visit / Symptoms</label>
                    <textarea id="message" name="message" placeholder="Please describe your symptoms or reason for consultation..."></textarea>
                </div>
                
                <button type="submit" class="btn" style="width: 100%; margin-top: 20px;">
                    Book Consultation <i class="fas fa-user-md"></i>
                </button>
            </form>
        </div>
    </section>

<?php
// Include modern footer
include_once '../includes/footer.php';
?>