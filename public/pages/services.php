<?php
// Include initial setup for common includes and configurations
include_once '../includes/initial.php';

// Page specific variables
$current_page = 'services';

// Get SEO data from database
$page_seo = generatePageSEO('services');
$page_title = $page_seo['title'] ?: 'Our Services - ' . getSystemSetting('hospital_name', 'hospital', 'MediQ BNH Hospital');
$page_description = $page_seo['description'] ?: 'Comprehensive healthcare services at our hospital - Emergency care, cardiology, surgery, pediatrics, oncology, and more medical specialties.';

// Include modern header
include_once '../includes/header.php';

// Include content helper for dynamic content management
include_once '../includes/content_helper.php';

// Fetch services from database
try {
    $pdo = getDatabaseConnection();
    $stmt = $pdo->prepare("
        SELECT s.id, s.name, s.description, s.image_path, s.url_link, s.is_active,
               sg.name as group_name, sg.description as group_description
        FROM services s 
        LEFT JOIN service_groups sg ON s.service_group_id = sg.id 
        WHERE s.is_active = 1 
        ORDER BY sg.display_order, s.display_order
    ");
    $stmt->execute();
    $services = $stmt->fetchAll();
    $total_services = count($services);
} catch (Exception $e) {
    $services = [];
    $total_services = 0;
    error_log("Error fetching services: " . $e->getMessage());
}

// Hero Section Configuration
$hero_config = [
    'badge_icon' => 'fas fa-concierge-bell',
    'badge_text' => $total_services . ' Services Available',
    'title' => getContent('services_hero_title', 'Our Medical Services'),
    'subtitle' => getContent('services_hero_subtitle', 'Comprehensive Healthcare Services Across All Medical Specialties')
];

// Include Hero Component
include_once '../includes/components/hero-section.php';

// Include Services Section Component
include_once '../sections/services_section.php';
?>

    <!-- Appointment Section -->
    <section class="appointment" id="appointment">
        <div class="container">
            <div class="section-title">
                <h2><?php echo getContent('appointment_title', 'Book Your Appointment'); ?></h2>
                <p><?php echo getContent('appointment_description', 'Schedule your visit with our healthcare professionals. We are here to provide you with the best medical care.'); ?></p>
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
                        <label for="service">Service *</label>
                        <select id="service" name="service" required>
                            <option value="">Select Service</option>
                            <?php foreach ($services as $service): ?>
                            <option value="<?php echo htmlspecialchars($service['name']); ?>"><?php echo htmlspecialchars($service['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="message">Additional Information</label>
                    <textarea id="message" name="message" placeholder="Please describe your symptoms or any specific requirements..."></textarea>
                </div>
                
                <button type="submit" class="btn" style="width: 100%; margin-top: 20px;">
                    Book Appointment <i class="fas fa-calendar-check"></i>
                </button>
            </form>
        </div>
    </section>

<?php
// Include modern footer
include_once '../includes/footer.php';
?>