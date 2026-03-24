<?php
// Include initial setup for common includes and configurations
include_once '../includes/initial.php';

// Page specific variables
$current_page = 'contact';

// Handle form submission
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_contact'])) {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $preferred_time = trim($_POST['preferred_time'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    if (!empty($name) && !empty($phone)) {
        try {
            $pdo = getDatabaseConnection();
            $stmt = $pdo->prepare("
                INSERT INTO contact_enquiries (name, phone, email, department_id, preferred_time, message, status, created_at)
                VALUES (?, ?, ?, NULL, ?, ?, 'pending', NOW())
            ");
            
            $stmt->execute([$name, $phone, $email ?: null, $preferred_time ?: null, $message ?: null]);
            
            $success_message = 'Thank you! Your enquiry has been submitted. Our support team will contact you shortly.';
            
            // Clear form data
            $_POST = [];
        } catch (Exception $e) {
            error_log('Contact form error: ' . $e->getMessage());
            $error_message = 'An error occurred. Please try again later.';
        }
    } else {
        $error_message = 'Please fill in all required fields.';
    }
}

// Get SEO data from database (hospital-specific) - only if not already set by route.php
if (!isset($page_title)) {
    $page_seo = generatePageSEO('contact-us');
    $page_title = $page_seo['title'];
    $page_description = $page_seo['description'];
    $page_keywords = $page_seo['keywords'];
    $canonical_url = $page_seo['canonical_url'];
    $og_title = $page_seo['og_title'];
    $og_description = $page_seo['og_description'];
    $og_image = $page_seo['og_image'];
    $robots_meta = $page_seo['robots_meta'];
}

// Include header with navigation
include_once '../includes/header.php';
include_once '../includes/content_helper.php';

// Get database connection
$pdo = getDatabaseConnection();

// Departments not needed for contact form

// Hero Section Configuration
$hero_config = [
    'badge_icon' => 'fas fa-envelope',
    'badge_text' => 'Get In Touch',
    'title' => getContent('contact_hero_title') ?: getContent('contact_title') ?: 'Contact Us',
    'subtitle' => getContent('contact_hero_subtitle') ?: getContent('contact_subtitle') ?: 'We\'re here to help with your healthcare needs. Reach out to us anytime.'
];

// Include Hero Component
include_once '../includes/components/hero-section.php';
?>

<style>
:root {
    --contact-primary: var(--db-primary, #1a5f7a);
    --contact-secondary: var(--db-secondary, #57c5b6);
    --contact-accent: #159895;
}

/* Request Callback Section */
.callback-section {
    padding: 80px 0;
    background: #f8fafc;
}

.callback-card {
    background: white;
    border-radius: 20px;
    box-shadow: 0 20px 60px rgba(0,0,0,0.1);
    overflow: hidden;
}

.callback-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0;
}

.callback-header {
    background: var(--contact-primary);
    color: white !important;
    padding: 40px;
}

.callback-header h2 {
    font-size: 2rem;
    font-weight: 700;
    margin-bottom: 10px;
    color: white !important;
}

.callback-header h2 i {
    color: white !important;
}

.callback-header p {
    opacity: 0.9;
    font-size: 1.1rem;
    margin: 0;
    color: white !important;
}

.callback-form {
    padding: 40px;
}

.form-group {
    margin-bottom: 25px;
}

.form-group label {
    display: block;
    font-weight: 600;
    color: #333;
    margin-bottom: 8px;
}

.form-group label .required {
    color: #dc3545;
}

.form-control {
    width: 100%;
    padding: 14px 18px;
    border: 2px solid #e2e8f0;
    border-radius: 10px;
    font-size: 1rem;
    transition: all 0.3s ease;
}

.form-control:focus {
    outline: none;
    border-color: var(--contact-primary);
    box-shadow: 0 0 0 4px rgba(26, 95, 122, 0.1);
}

.form-select {
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23333' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M2 5l6 6 6-6'/%3e%3c/svg%3e");
    background-repeat: no-repeat;
    background-position: right 12px center;
    background-size: 16px;
    padding-right: 45px;
    appearance: none;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.btn-callback {
    width: 100%;
    padding: 16px;
    background: var(--contact-primary);
    color: white !important;
    border: none;
    border-radius: 10px;
    font-size: 1.1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
}

.btn-callback i,
.btn-callback span {
    color: white !important;
}

.btn-callback:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 30px rgba(26, 95, 122, 0.3);
}

.btn-callback:disabled {
    opacity: 0.7;
    cursor: not-allowed;
    transform: none;
}

/* Time Selector Grid */
.time-selector-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 10px;
    margin-top: 10px;
}

.time-card {
    position: relative;
    cursor: pointer;
    border-radius: 10px;
    overflow: hidden;
}

.time-card input[type="radio"] {
    position: absolute;
    opacity: 0;
    width: 0;
    height: 0;
}

.time-card-content {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 12px;
    background: #f8fafc;
    border: 2px solid #e2e8f0;
    border-radius: 10px;
    transition: all 0.3s ease;
    min-height: 60px;
}

.time-card-content .time-period {
    font-size: 0.9rem;
    font-weight: 600;
    color: #1e293b;
    margin-bottom: 3px;
}

.time-card-content .time-range {
    font-size: 0.75rem;
    color: #64748b;
}

.time-card:hover .time-card-content {
    background: #f1f5f9;
    border-color: var(--contact-primary);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
}

.time-card input[type="radio"]:checked ~ .time-card-content {
    background: var(--contact-primary);
    border-color: var(--contact-primary);
    box-shadow: 0 6px 20px rgba(26, 95, 122, 0.25);
}

.time-card input[type="radio"]:checked ~ .time-card-content i,
.time-card input[type="radio"]:checked ~ .time-card-content .time-period,
.time-card input[type="radio"]:checked ~ .time-card-content .time-range {
    color: white;
}

@media (max-width: 768px) {
    .time-selector-grid {
        grid-template-columns: 1fr;
    }
}

/* Callback Benefits */
.callback-benefits {
    padding: 40px;
    background: #f8fafc;
}

.benefit-item {
    display: flex;
    align-items: flex-start;
    gap: 15px;
    margin-bottom: 25px;
}

.benefit-item:last-child {
    margin-bottom: 0;
}

.benefit-icon {
    width: 50px;
    height: 50px;
    min-width: 50px;
    background: var(--contact-primary);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.2rem;
}

.benefit-content h4 {
    font-size: 1rem;
    font-weight: 600;
    color: #333;
    margin: 0 0 5px 0;
}

.benefit-content p {
    font-size: 0.9rem;
    color: #64748b;
    margin: 0;
}

/* Patient Facilitators Section */
.facilitators-section {
    padding: 80px 0;
    background: white;
}

.section-header {
    text-align: center;
    margin-bottom: 50px;
}

.section-header h2 {
    font-size: 2.2rem;
    font-weight: 700;
    color: var(--contact-primary);
    margin-bottom: 15px;
}

.section-header p {
    font-size: 1.1rem;
    color: #64748b;
    max-width: 600px;
    margin: 0 auto;
}

.facilitators-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 30px;
}

.facilitator-card {
    background: white;
    border-radius: 16px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.08);
    overflow: hidden;
    transition: all 0.3s ease;
}

.facilitator-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 20px 50px rgba(0,0,0,0.12);
}

.facilitator-photo {
    width: 100%;
    height: 200px;
    object-fit: cover;
    background: var(--contact-primary);
}

.facilitator-placeholder {
    width: 100%;
    height: 200px;
    background: var(--contact-primary);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 4rem;
}

.facilitator-info {
    padding: 25px;
}

.facilitator-info h3 {
    font-size: 1.2rem;
    font-weight: 600;
    color: #333;
    margin: 0 0 5px 0;
}

.facilitator-info .designation {
    font-size: 0.9rem;
    color: var(--contact-primary);
    font-weight: 500;
    margin-bottom: 15px;
}

.facilitator-info .department {
    font-size: 0.85rem;
    color: #64748b;
    margin-bottom: 15px;
}

.facilitator-contact {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.facilitator-contact a, .facilitator-contact span {
    display: flex;
    align-items: center;
    gap: 10px;
    color: #64748b;
    text-decoration: none;
    font-size: 0.9rem;
    transition: color 0.3s;
}

.facilitator-contact a:hover {
    color: var(--contact-primary);
}

.facilitator-contact i {
    width: 20px;
    text-align: center;
    color: var(--contact-primary);
}

.facilitator-availability {
    margin-top: 15px;
    padding-top: 15px;
    border-top: 1px solid #e2e8f0;
}

.availability-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 500;
}

.availability-badge.available {
    background: #dcfce7;
    color: #166534;
}

.availability-badge.unavailable {
    background: #fee2e2;
    color: #991b1b;
}

/* Contact Info Cards */
.contact-info-section {
    padding: 80px 0;
    background: #f8fafc;
}

.contact-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 25px;
}

.contact-card {
    background: white;
    padding: 30px;
    border-radius: 16px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.08);
    text-align: center;
    transition: all 0.3s ease;
}

.contact-card:hover {
    transform: translateY(-5px);
}

.contact-card-icon {
    width: 70px;
    height: 70px;
    margin: 0 auto 20px;
    background: var(--contact-primary);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.5rem;
}

.contact-card h3 {
    font-size: 1.1rem;
    font-weight: 600;
    color: var(--contact-primary);
    margin-bottom: 10px;
}

.contact-card p {
    color: #64748b;
    font-size: 0.95rem;
    margin-bottom: 15px;
}

.contact-card .phone-link {
    display: inline-block;
    font-size: 1.3rem;
    font-weight: 700;
    color: #333;
    text-decoration: none;
    transition: color 0.3s;
}

.contact-card .phone-link:hover {
    color: var(--contact-primary);
}

/* Map Section */
.map-section {
    padding: 80px 0;
    background: white;
}

.map-container {
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(0,0,0,0.1);
}

.map-container iframe {
    width: 100%;
    height: 450px;
    border: none;
}

.map-info {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 30px;
    margin-top: 40px;
}

.map-info-item {
    display: flex;
    align-items: flex-start;
    gap: 15px;
}

.map-info-item i {
    width: 45px;
    height: 45px;
    min-width: 45px;
    background: var(--contact-primary);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.1rem;
}

.map-info-item h4 {
    font-size: 1rem;
    font-weight: 600;
    color: #333;
    margin: 0 0 5px 0;
}

.map-info-item p {
    font-size: 0.9rem;
    color: #64748b;
    margin: 0;
}

.map-info-item p a {
    color: var(--contact-primary);
    text-decoration: none;
}

.map-info-item p a:hover {
    text-decoration: underline;
}

/* Working Hours */
.hours-section {
    padding: 60px 0;
    background: var(--contact-primary);
    color: white;
}

.hours-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 30px;
    text-align: center;
}

.hours-item {
    padding: 30px;
    background: rgba(255,255,255,0.1);
    border-radius: 16px;
    backdrop-filter: blur(10px);
}

.hours-item i {
    font-size: 2.5rem;
    margin-bottom: 15px;
    opacity: 0.9;
}

.hours-item h3 {
    font-size: 1.1rem;
    font-weight: 600;
    margin-bottom: 10px;
}

.hours-item p {
    font-size: 1.2rem;
    font-weight: 700;
    margin: 0;
}

/* Alert Messages */
.alert {
    padding: 15px 20px;
    border-radius: 10px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.alert-success {
    background: #dcfce7;
    color: #166534;
    border: 1px solid #bbf7d0;
}

.alert-error {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fecaca;
}

@media (max-width: 768px) {
    .callback-section {
        padding: 50px 0;
    }
    
    .callback-grid {
        grid-template-columns: 1fr;
    }
    
    .callback-header, .callback-form, .callback-benefits {
        padding: 25px 20px;
    }
    
    .callback-header h2 {
        font-size: 1.5rem;
    }
    
    .callback-header p {
        font-size: 0.95rem;
    }
    
    .form-row {
        grid-template-columns: 1fr;
        gap: 15px;
    }
    
    .form-group label {
        font-size: 0.9rem;
    }
    
    .form-group input,
    .form-group select,
    .form-group textarea {
        padding: 12px 15px;
        font-size: 0.95rem;
    }
    
    .btn-callback {
        padding: 14px 25px;
        font-size: 0.95rem;
    }
    
    .time-selector-label {
        font-size: 0.9rem;
    }
    
    .benefit-item {
        gap: 12px;
    }
    
    .benefit-icon {
        width: 45px;
        height: 45px;
        min-width: 45px;
        font-size: 1rem;
    }
    
    .benefit-content h4 {
        font-size: 1rem;
    }
    
    .benefit-content p {
        font-size: 0.9rem;
    }
    
    .facilitators-grid {
        grid-template-columns: 1fr;
        gap: 20px;
    }
    
    .facilitator-card {
        padding: 25px 20px;
    }
    
    .facilitator-info h3 {
        font-size: 1.1rem;
    }
    
    .hours-grid {
        grid-template-columns: 1fr;
        gap: 15px;
    }
    
    .hours-item {
        padding: 15px;
    }
    
    .hours-item h4 {
        font-size: 0.85rem;
    }
    
    .hours-item p {
        font-size: 1rem;
    }
}

@media (max-width: 480px) {
    .callback-section {
        padding: 40px 0;
    }
    
    .callback-header, .callback-form, .callback-benefits {
        padding: 20px 15px;
    }
    
    .callback-header h2 {
        font-size: 1.35rem;
    }
    
    .time-card-content {
        padding: 12px;
    }
    
    .time-card-content i {
        font-size: 1.3rem;
    }
    
    .time-card-content .time-period {
        font-size: 0.9rem;
    }
    
    .time-card-content .time-range {
        font-size: 0.75rem;
    }
    
    .benefit-icon {
        width: 40px;
        height: 40px;
        min-width: 40px;
    }
}
</style>

<!-- Request Callback Section -->
<section class="callback-section">
    <div class="container">
        <div class="callback-card">
            <div class="callback-grid">
                <div class="callback-left">
                    <div class="callback-header">
                        <h2><i class="fas fa-phone-volume me-2"></i> Request a Callback</h2>
                        <p><?php echo getContent('callback_subtitle') ?: 'Our patient care team will contact you within 24 hours'; ?></p>
                    </div>
                    <form class="callback-form" id="callbackForm" method="post" action="">
                        <?php if ($success_message): ?>
                        <div class="alert alert-success" style="display: flex; align-items: center; gap: 10px; padding: 15px; background: #d4edda; color: #155724; border-radius: 8px; margin-bottom: 20px;">
                            <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($error_message): ?>
                        <div class="alert alert-error" style="display: flex; align-items: center; gap: 10px; padding: 15px; background: #f8d7da; color: #721c24; border-radius: 8px; margin-bottom: 20px;">
                            <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
                        </div>
                        <?php endif; ?>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Full Name <span class="required">*</span></label>
                                <input type="text" name="name" class="form-control" placeholder="Enter your full name" required value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label>Phone Number <span class="required">*</span></label>
                                <input type="tel" name="phone" class="form-control" placeholder="Your contact number" required value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Email Address</label>
                                <input type="email" name="email" class="form-control" placeholder="your@email.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Preferred Time to Call</label>
                            <div class="time-selector-grid">
                                <label class="time-card">
                                    <input type="radio" name="preferred_time" value="Morning (9 AM - 12 PM)" <?php echo (($_POST['preferred_time'] ?? '') === 'Morning (9 AM - 12 PM)') ? 'checked' : ''; ?>>
                                    <div class="time-card-content">
                                        <span class="time-period">Morning</span>
                                        <span class="time-range">9 AM - 12 PM</span>
                                    </div>
                                </label>
                                <label class="time-card">
                                    <input type="radio" name="preferred_time" value="Afternoon (12 PM - 4 PM)" <?php echo (($_POST['preferred_time'] ?? '') === 'Afternoon (12 PM - 4 PM)') ? 'checked' : ''; ?>>
                                    <div class="time-card-content">
                                        <span class="time-period">Afternoon</span>
                                        <span class="time-range">12 PM - 4 PM</span>
                                    </div>
                                </label>
                                <label class="time-card">
                                    <input type="radio" name="preferred_time" value="Evening (4 PM - 7 PM)" <?php echo (($_POST['preferred_time'] ?? '') === 'Evening (4 PM - 7 PM)') ? 'checked' : ''; ?>>
                                    <div class="time-card-content">
                                        <span class="time-period">Evening</span>
                                        <span class="time-range">4 PM - 7 PM</span>
                                    </div>
                                </label>
                                <label class="time-card">
                                    <input type="radio" name="preferred_time" value="" <?php echo empty($_POST['preferred_time'] ?? '') ? 'checked' : ''; ?>>
                                    <div class="time-card-content">
                                        <span class="time-period">Anytime</span>
                                        <span class="time-range">Flexible</span>
                                    </div>
                                </label>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Message (Optional)</label>
                            <textarea name="message" class="form-control" rows="3" placeholder="Brief description of your inquiry..."><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
                        </div>
                        
                        <button type="submit" name="submit_contact" class="btn-callback">
                            <i class="fas fa-paper-plane"></i>
                            <span>Request Callback</span>
                        </button>
                    </form>
                </div>
                
                <div class="callback-benefits">
                    <h3 style="font-size: 1.3rem; font-weight: 700; color: #333; margin-bottom: 30px;">Why Request a Callback?</h3>
                    
                    <div class="benefit-item">
                        <div class="benefit-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="benefit-content">
                            <h4>Quick Response</h4>
                            <p>Our team will call you back within 24 hours on working days</p>
                        </div>
                    </div>
                    
                    <div class="benefit-item">
                        <div class="benefit-icon">
                            <i class="fas fa-user-md"></i>
                        </div>
                        <div class="benefit-content">
                            <h4>Expert Guidance</h4>
                            <p>Connect with our patient facilitators for personalized assistance</p>
                        </div>
                    </div>
                    
                    <div class="benefit-item">
                        <div class="benefit-icon">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div class="benefit-content">
                            <h4>Easy Appointments</h4>
                            <p>Schedule appointments, consultations, or health checkups</p>
                        </div>
                    </div>
                    
                    <div class="benefit-item">
                        <div class="benefit-icon">
                            <i class="fas fa-info-circle"></i>
                        </div>
                        <div class="benefit-content">
                            <h4>Information Support</h4>
                            <p>Get information about services, billing, or insurance queries</p>
                        </div>
                    </div>
                    
                    <div class="benefit-item">
                        <div class="benefit-icon">
                            <i class="fas fa-language"></i>
                        </div>
                        <div class="benefit-content">
                            <h4>Multi-language Support</h4>
                            <p>Available in Nepali, English, and Hindi</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Contact Information Cards -->
<section class="contact-info-section">
    <div class="container">
        <div class="section-header" style="margin-bottom: 40px;">
            <h2><?php echo getContent('contact_info_title') ?: 'Contact Information'; ?></h2>
            <p><?php echo getContent('contact_info_subtitle') ?: 'Multiple ways to reach us for your convenience'; ?></p>
        </div>
        
        <div class="contact-cards">
            <!-- Emergency -->
            <div class="contact-card">
                <div class="contact-card-icon">
                    <i class="fas fa-ambulance"></i>
                </div>
                <h3>Emergency</h3>
                <p>24/7 Emergency Services</p>
                <a href="tel:<?php echo getSystemSetting('hospital_emergency_phone') ?: getSystemSetting('emergency_number'); ?>" class="phone-link">
                    <?php echo getSystemSetting('hospital_emergency_phone') ?: getSystemSetting('emergency_number'); ?>
                </a>
            </div>
            
            <!-- General Inquiry -->
            <div class="contact-card">
                <div class="contact-card-icon">
                    <i class="fas fa-phone-alt"></i>
                </div>
                <h3>General Inquiry</h3>
                <p>Main Hospital Contact</p>
                <a href="tel:<?php echo getSystemSetting('hospital_phone'); ?>" class="phone-link">
                    <?php echo getSystemSetting('hospital_phone'); ?>
                </a>
            </div>
            
            <!-- Appointments -->
            <?php if (getSystemSetting('hospital_appointment_phone')): ?>
            <div class="contact-card">
                <div class="contact-card-icon">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <h3>Appointments</h3>
                <p>Book Consultations</p>
                <a href="tel:<?php echo getSystemSetting('hospital_appointment_phone'); ?>" class="phone-link">
                    <?php echo getSystemSetting('hospital_appointment_phone'); ?>
                </a>
            </div>
            <?php endif; ?>
            
            <!-- Email -->
            <div class="contact-card">
                <div class="contact-card-icon">
                    <i class="fas fa-envelope"></i>
                </div>
                <h3>Email Us</h3>
                <p>For written inquiries</p>
                <a href="mailto:<?php echo getSystemSetting('hospital_email'); ?>" class="phone-link" style="font-size: 1rem;">
                    <?php echo getSystemSetting('hospital_email'); ?>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Working Hours Section -->
<?php if (getSystemSetting('hospital_opd_hours') || getSystemSetting('hospital_emergency_hours') || getSystemSetting('hospital_lab_hours')): ?>
<section class="hours-section">
    <div class="container">
        <div class="section-header" style="margin-bottom: 40px; color: white;">
            <h2 style="color: white;">Working Hours</h2>
            <p style="color: rgba(255,255,255,0.8);">Our departments operate at different hours to serve you better</p>
        </div>
        
        <div class="hours-grid">
            <?php if (getSystemSetting('hospital_opd_hours')): ?>
            <div class="hours-item">
                <i class="fas fa-user-md"></i>
                <h3>OPD Services</h3>
                <p><?php echo getSystemSetting('hospital_opd_hours'); ?></p>
            </div>
            <?php endif; ?>
            
            <?php if (getSystemSetting('hospital_emergency_hours')): ?>
            <div class="hours-item">
                <i class="fas fa-ambulance"></i>
                <h3>Emergency</h3>
                <p><?php echo getSystemSetting('hospital_emergency_hours'); ?></p>
            </div>
            <?php endif; ?>
            
            <?php if (getSystemSetting('hospital_lab_hours')): ?>
            <div class="hours-item">
                <i class="fas fa-flask"></i>
                <h3>Laboratory</h3>
                <p><?php echo getSystemSetting('hospital_lab_hours'); ?></p>
            </div>
            <?php endif; ?>
            
            <?php if (getSystemSetting('hospital_pharmacy_hours')): ?>
            <div class="hours-item">
                <i class="fas fa-prescription-bottle-alt"></i>
                <h3>Pharmacy</h3>
                <p><?php echo getSystemSetting('hospital_pharmacy_hours'); ?></p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Map Section -->
<section class="map-section">
    <div class="container">
        <div class="section-header">
            <h2><?php echo getContent('map_title') ?: 'Find Our Location'; ?></h2>
            <p><?php echo getContent('map_description') ?: 'Easily locate our hospital and plan your visit'; ?></p>
        </div>
        
        <div class="map-container">
            <?php 
            // Get Google Maps embed code or URL from settings
            $maps_embed = getSystemSetting('google_map_embed', null, '');
            
            if (!empty($maps_embed)) {
                // Extract src URL from iframe if full HTML was stored
                if (strpos($maps_embed, '<iframe') !== false) {
                    // Extract the src attribute from the iframe
                    if (preg_match('/src=["\']([^"\']+)["\']/', $maps_embed, $matches)) {
                        $map_url = $matches[1];
                    } else {
                        $map_url = '';
                    }
                } else {
                    // It's just a URL
                    $map_url = $maps_embed;
                }
                
                if (!empty($map_url)):
            ?>
                <iframe 
                    src="<?php echo htmlspecialchars($map_url); ?>" 
                    width="100%" 
                    height="450" 
                    style="border:0;" 
                    allowfullscreen="" 
                    loading="lazy" 
                    referrerpolicy="no-referrer-when-downgrade">
                </iframe>
            <?php 
                endif;
            } else {
                // Default map if not set
            ?>
                <iframe 
                    src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3532.5547076203654!2d85.34425261506094!3d27.69479943279863!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x39eb199a06c2eaf9%3A0xc5670a9173e161de!2sKathmandu%2044600%2C%20Nepal!5e0!3m2!1sen!2snp!4v1640000000000!5m2!1sen!2snp" 
                    width="100%" 
                    height="450" 
                    style="border:0;" 
                    allowfullscreen="" 
                    loading="lazy" 
                    referrerpolicy="no-referrer-when-downgrade">
                </iframe>
            <?php } ?>
        </div>
        
        <div class="map-info">
            <div class="map-info-item">
                <i class="fas fa-map-marker-alt"></i>
                <div>
                    <h4>Hospital Address</h4>
                    <p><?php echo getSystemSetting('hospital_address'); ?></p>
                </div>
            </div>
            
            <?php if (getSystemSetting('google_maps_link')): ?>
            <div class="map-info-item">
                <i class="fas fa-directions"></i>
                <div>
                    <h4>Get Directions</h4>
                    <p><a href="<?php echo getSystemSetting('google_maps_link'); ?>" target="_blank">Open in Google Maps</a></p>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="map-info-item">
                <i class="fas fa-parking"></i>
                <div>
                    <h4>Parking Available</h4>
                    <p><?php echo getContent('parking_info') ?: 'Free parking available for patients'; ?></p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php
// Include modern footer
include_once '../includes/footer.php';
?>
