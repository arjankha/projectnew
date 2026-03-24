<?php
/**
 * Hall Booking Request Page
 * Public page for booking conference halls and meeting rooms
 */

// Include initial setup for common includes and configurations
include_once '../includes/initial.php';

// Page specific variables
$current_page = 'hall-booking';

// Get database connection
$pdo = getDatabaseConnection();

// Get and clear session messages
$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Organizer Information
        $organizer_name = trim($_POST['organizer_name'] ?? '');
        $institution_name = trim($_POST['institution_name'] ?? '');
        $department = trim($_POST['department'] ?? '');
        $designation = trim($_POST['designation'] ?? '');
        $contact_number = trim($_POST['contact_number'] ?? '');
        $email_address = trim($_POST['email_address'] ?? '');
        
        // Event Details
        $event_title = trim($_POST['event_title'] ?? '');
        $booking_purpose = $_POST['booking_purpose'] ?? '';
        $other_purpose = trim($_POST['other_purpose'] ?? '');
        $event_duration_type = $_POST['event_duration_type'] ?? 'single_day';
        
        // Validation
        if (empty($organizer_name) || empty($event_title) || empty($contact_number)) {
            throw new Exception('Please fill in all required fields.');
        }
        
        // Handle different duration types
        if ($event_duration_type === 'multiple_days') {
            $proposed_date = $_POST['start_date'] ?? '';
            $end_date = $_POST['end_date'] ?? null;
            if (empty($end_date)) {
                throw new Exception('End date is required for multiple day events.');
            }
            $start_time = $_POST['daily_start_time'] ?? '';
            $end_time = $_POST['daily_end_time'] ?? '';
        } else {
            $proposed_date = $_POST['proposed_date'] ?? '';
            $end_date = null;
            $start_time = $_POST['start_time'] ?? '';
            $end_time = $_POST['end_time'] ?? '';
        }
        
        // Validate date and time
        if (empty($proposed_date) || empty($start_time) || empty($end_time)) {
            throw new Exception('Please fill in all date and time fields.');
        }
        
        // Validate time format and logic
        if (!preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $start_time) ||
            !preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $end_time)) {
            throw new Exception('Invalid time format.');
        }
        
        $start_timestamp = strtotime($start_time);
        $end_timestamp = strtotime($end_time);
        if ($end_timestamp <= $start_timestamp) {
            throw new Exception('End time must be after start time.');
        }
        
        $expected_participants = (int)($_POST['expected_participants'] ?? 0);
        $preferred_hall = (int)($_POST['preferred_hall'] ?? 0);
        
        if (!$preferred_hall) {
            throw new Exception('Please select a hall.');
        }
        
        // Technical support and additional info
        $technical_support = $_POST['technical_support'] ?? [];
        $other_technical = trim($_POST['other_technical'] ?? '');
        $catering_needed = $_POST['catering_needed'] ?? 'no';
        $catering_details = trim($_POST['catering_details'] ?? '');
        $special_requests = trim($_POST['special_requests'] ?? '');
        $selected_amenities = $_POST['selected_amenities'] ?? [];
        
        // Calculate duration
        $duration_hours = ($end_timestamp - $start_timestamp) / 3600;
        
        // Get hall rates
        $hall_stmt = $pdo->prepare("SELECT hourly_rate, daily_rate, hall_name, capacity FROM accommodation_halls WHERE id = ?");
        $hall_stmt->execute([$preferred_hall]);
        $hall = $hall_stmt->fetch();
        
        if (!$hall) {
            throw new Exception('Selected hall not found.');
        }
        
        // Capacity check
        if ($expected_participants > $hall['capacity']) {
            throw new Exception("Expected participants ({$expected_participants}) exceeds hall capacity ({$hall['capacity']}).");
        }
        
        // Determine booking type and cost
        $booking_type = $duration_hours >= 8 ? 'daily' : 'hourly';
        $rate_applied = $booking_type === 'daily' ? $hall['daily_rate'] : $hall['hourly_rate'];
        $total_amount = $booking_type === 'daily' ? $hall['daily_rate'] : ($hall['hourly_rate'] * $duration_hours);
        
        // Generate booking reference
        $booking_reference = 'HB' . date('Y') . str_pad(rand(1, 999999), 6, '0', STR_PAD_LEFT);
        
        // Check for conflicts
        $conflict_sql = "SELECT booking_reference, start_time, end_time FROM accommodation_hall_bookings 
                        WHERE hall_id = ? AND booking_date = ? 
                        AND status NOT IN ('cancelled', 'rejected') 
                        AND ((start_time < ? AND end_time > ?) OR (start_time >= ? AND start_time < ?))";
        $conflict_stmt = $pdo->prepare($conflict_sql);
        $conflict_stmt->execute([$preferred_hall, $proposed_date, $end_time, $start_time, $start_time, $end_time]);
        $conflicts = $conflict_stmt->fetchAll();
        
        if (count($conflicts) > 0) {
            $conflict_details = array_map(fn($c) => $c['booking_reference'] . ' (' . $c['start_time'] . '-' . $c['end_time'] . ')', $conflicts);
            throw new Exception('Time slot conflicts with: ' . implode(', ', $conflict_details));
        }
        
        // Prepare special requirements
        $special_requirements_array = [];
        if (!empty($technical_support)) {
            $tech_list = $technical_support;
            if (in_array('Other', $tech_list) && !empty($other_technical)) {
                $key = array_search('Other', $tech_list);
                $tech_list[$key] = 'Other (' . $other_technical . ')';
            }
            $special_requirements_array[] = 'Technical: ' . implode(', ', $tech_list);
        }
        if ($catering_needed === 'yes' && !empty($catering_details)) {
            $special_requirements_array[] = 'Catering: ' . $catering_details;
        }
        if (!empty($selected_amenities)) {
            $special_requirements_array[] = 'Amenities: ' . implode(', ', $selected_amenities);
        }
        if (!empty($special_requests)) {
            $special_requirements_array[] = 'Requests: ' . $special_requests;
        }
        
        $special_requirements = implode(' | ', $special_requirements_array);
        
        // Event description
        $event_description = "Purpose: {$booking_purpose}";
        if (!empty($other_purpose)) $event_description .= " - {$other_purpose}";
        $event_description .= " | Organizer: {$organizer_name}";
        if (!empty($institution_name)) $event_description .= " ({$institution_name} - {$department})";
        
        // Insert booking
        $sql = "INSERT INTO accommodation_hall_bookings 
                (hall_id, booking_reference, booker_name, booker_email, booker_phone, institution_name,
                 event_title, event_description, event_duration_type, booking_date, end_date, start_time, 
                 end_time, duration_hours, attendee_count, booking_type, rate_applied, total_amount, 
                 special_requirements, status, created_by, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 1, NOW())";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $preferred_hall, $booking_reference, $organizer_name, $email_address, $contact_number,
            $institution_name, $event_title, $event_description, $event_duration_type, 
            $proposed_date, $end_date, $start_time, $end_time, $duration_hours, $expected_participants, 
            $booking_type, $rate_applied, $total_amount, $special_requirements
        ]);
        
        $_SESSION['success_message'] = "Booking request submitted! Reference: <strong>{$booking_reference}</strong>";
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
        
    } catch (Exception $e) {
        $_SESSION['error_message'] = $e->getMessage();
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Get active halls
$halls = [];
try {
    $halls_sql = "SELECT h.id, h.hall_name, h.capacity, h.amenities, h.hourly_rate, h.daily_rate, h.cover_photo,
                         f.floor_name, b.name as building_name
                  FROM accommodation_halls h
                  LEFT JOIN floors f ON h.floor_id = f.id
                  LEFT JOIN buildings b ON f.building_id = b.id
                  WHERE h.status = 'active'
                  ORDER BY b.name, h.hall_name";
    $halls = $pdo->query($halls_sql)->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log('Error fetching halls: ' . $e->getMessage());
}

// SEO configuration
if (!isset($page_title)) {
    $page_seo = generatePageSEO('hall-booking');
    $page_title = $page_seo['title'] ?: 'Hall Booking | ' . getSetting('site_name', 'MyMediQ');
    $page_description = $page_seo['description'] ?: 'Reserve conference halls and meeting rooms for your events.';
}

// Include header
include_once '../includes/header.php';
include_once '../includes/content_helper.php';

// Hero Section Configuration
$hero_config = [
    'badge_icon' => 'fas fa-building',
    'badge_text' => count($halls) . ' Halls Available',
    'title' => 'Hall Booking',
    'subtitle' => 'Reserve your preferred hall for events, meetings, and conferences.'
];

// Include Hero Component
include_once '../includes/components/hero-section.php';
?>

<style>
:root {
    --hall-primary: var(--db-primary, #1a5f7a);
    --hall-secondary: var(--db-secondary, #57c5b6);
}

.hall-section {
    padding: 60px 0;
    background: #f8fafc;
}

.hall-card {
    background: white;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    overflow: hidden;
    transition: all 0.3s ease;
    height: 100%;
}

.hall-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 40px rgba(0,0,0,0.15);
}

.hall-card .card-img-top {
    height: 180px;
    object-fit: cover;
}

.hall-card .card-img-placeholder {
    height: 180px;
    background: linear-gradient(135deg, #f8f9fa, #e9ecef);
    display: flex;
    align-items: center;
    justify-content: center;
}

.hall-card .pricing {
    background: #f8f9fa;
    padding: 12px;
    border-radius: 8px;
    margin-top: 12px;
}

.hall-card .pricing .rate {
    font-size: 1.1rem;
    font-weight: 700;
    color: var(--hall-primary);
}

.amenity-badge {
    background: var(--hall-secondary);
    color: white;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 0.75rem;
    margin: 2px;
    display: inline-block;
}

/* Modal Styles */
.booking-modal .modal-header {
    background: linear-gradient(135deg, var(--hall-primary), var(--hall-secondary));
    color: white;
}

.booking-modal .section-card {
    border: none;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.06);
    margin-bottom: 20px;
}

.booking-modal .section-card .card-header {
    border-radius: 12px 12px 0 0;
    font-weight: 600;
}

.booking-modal .form-control:focus,
.booking-modal .form-check-input:focus {
    border-color: var(--hall-primary);
    box-shadow: 0 0 0 0.2rem rgba(26, 95, 122, 0.15);
}

@media (max-width: 768px) {
    .hall-section { padding: 40px 0; }
    .hall-card .card-img-top,
    .hall-card .card-img-placeholder { height: 150px; }
}
</style>

<!-- Hall Listing Section -->
<section class="hall-section" id="content">
    <div class="container">
        
        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <?php echo $success_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <?php echo htmlspecialchars($error_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (empty($halls)): ?>
            <div class="text-center py-5">
                <i class="fas fa-building fa-4x text-muted mb-3"></i>
                <h4>No Halls Available</h4>
                <p class="text-muted">Please check back later for available halls.</p>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($halls as $hall): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="hall-card">
                            <?php if (!empty($hall['cover_photo'])): ?>
                                <img src="../../<?php echo htmlspecialchars($hall['cover_photo']); ?>" 
                                     class="card-img-top" 
                                     alt="<?php echo htmlspecialchars($hall['hall_name']); ?>">
                            <?php else: ?>
                                <div class="card-img-placeholder">
                                    <i class="fas fa-building fa-3x text-muted"></i>
                                </div>
                            <?php endif; ?>
                            
                            <div class="card-body">
                                <h5 class="card-title mb-2">
                                    <i class="fas fa-door-open me-2 text-primary"></i>
                                    <?php echo htmlspecialchars($hall['hall_name']); ?>
                                </h5>
                                
                                <p class="text-muted small mb-2">
                                    <i class="fas fa-map-marker-alt me-1"></i>
                                    <?php echo htmlspecialchars($hall['building_name'] ?? 'N/A'); ?> - 
                                    <?php echo htmlspecialchars($hall['floor_name'] ?? 'N/A'); ?>
                                </p>
                                
                                <p class="mb-2">
                                    <i class="fas fa-users me-1 text-primary"></i>
                                    <strong>Capacity:</strong> <?php echo number_format($hall['capacity']); ?> people
                                </p>
                                
                                <?php 
                                $amenities = json_decode($hall['amenities'] ?? '[]', true);
                                if (!empty($amenities)): 
                                ?>
                                    <div class="mb-3">
                                        <?php foreach (array_slice($amenities, 0, 3) as $amenity): ?>
                                            <span class="amenity-badge"><?php echo htmlspecialchars($amenity); ?></span>
                                        <?php endforeach; ?>
                                        <?php if (count($amenities) > 3): ?>
                                            <span class="amenity-badge bg-info">+<?php echo count($amenities) - 3; ?></span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="pricing">
                                    <div class="row text-center">
                                        <?php if ($hall['hourly_rate'] > 0): ?>
                                        <div class="col-6">
                                            <small class="text-muted d-block">Hourly</small>
                                            <span class="rate">NPR <?php echo number_format($hall['hourly_rate']); ?></span>
                                        </div>
                                        <?php endif; ?>
                                        <div class="<?php echo $hall['hourly_rate'] > 0 ? 'col-6' : 'col-12'; ?>">
                                            <small class="text-muted d-block">Daily</small>
                                            <span class="rate">NPR <?php echo number_format($hall['daily_rate']); ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="card-footer bg-white border-0 pt-0 pb-3 px-3">
                                <button type="button" class="btn btn-primary w-100" 
                                        onclick="openBookingModal(<?php echo $hall['id']; ?>)">
                                    <i class="fas fa-calendar-plus me-2"></i>Book This Hall
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Booking Modal -->
<div class="modal fade booking-modal" id="bookingModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-calendar-plus me-2"></i>Book Hall
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            
            <form method="POST" id="bookingForm">
                <div class="modal-body">
                    <input type="hidden" id="preferred_hall" name="preferred_hall">
                    
                    <!-- Hall Info Display -->
                    <div id="hallInfoDisplay" class="alert alert-primary mb-4"></div>
                    
                    <!-- Event Details -->
                    <div class="section-card card">
                        <div class="card-header bg-primary text-white">
                            <i class="fas fa-calendar me-2"></i>Event Details
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label">Event Title <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="event_title" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Event Duration <span class="text-danger">*</span></label>
                                <div class="row">
                                    <div class="col-6">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="event_duration_type" 
                                                   id="single_day" value="single_day" checked>
                                            <label class="form-check-label" for="single_day">Single Day</label>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="event_duration_type" 
                                                   id="multiple_days" value="multiple_days">
                                            <label class="form-check-label" for="multiple_days">Multiple Days</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Single Day Fields -->
                            <div id="singleDayFields">
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Date <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control" name="proposed_date" 
                                               min="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Start Time <span class="text-danger">*</span></label>
                                        <input type="time" class="form-control" name="start_time">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">End Time <span class="text-danger">*</span></label>
                                        <input type="time" class="form-control" name="end_time">
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Multiple Days Fields -->
                            <div id="multipleDaysFields" style="display: none;">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">From Date <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control" name="start_date" 
                                               min="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">To Date <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control" name="end_date" 
                                               min="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Daily Start Time <span class="text-danger">*</span></label>
                                        <input type="time" class="form-control" name="daily_start_time">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Daily End Time <span class="text-danger">*</span></label>
                                        <input type="time" class="form-control" name="daily_end_time">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-8 mb-3">
                                    <label class="form-label">Purpose <span class="text-danger">*</span></label>
                                    <div class="row">
                                        <div class="col-6">
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="booking_purpose" 
                                                       value="Event" required>
                                                <label class="form-check-label">Event</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="booking_purpose" 
                                                       value="Meeting">
                                                <label class="form-check-label">Meeting</label>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="booking_purpose" 
                                                       value="Workshop">
                                                <label class="form-check-label">Workshop</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="booking_purpose" 
                                                       value="Training">
                                                <label class="form-check-label">Training</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mt-2">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="booking_purpose" 
                                                   value="Other" id="purposeOther">
                                            <label class="form-check-label">Other</label>
                                        </div>
                                        <input type="text" class="form-control mt-1" name="other_purpose" 
                                               id="otherPurposeInput" placeholder="Specify..." style="display:none;">
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Expected Participants <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" name="expected_participants" min="1" required>
                                    <small class="text-muted" id="capacityHint"></small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Organizer Information -->
                    <div class="section-card card">
                        <div class="card-header bg-info text-white">
                            <i class="fas fa-user me-2"></i>Organizer Information
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="organizer_name" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Institution</label>
                                    <input type="text" class="form-control" name="institution_name">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Department</label>
                                    <input type="text" class="form-control" name="department">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Designation</label>
                                    <input type="text" class="form-control" name="designation">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Contact <span class="text-danger">*</span></label>
                                    <input type="tel" class="form-control" name="contact_number" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email_address">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Amenities -->
                    <div class="section-card card">
                        <div class="card-header bg-success text-white">
                            <i class="fas fa-check-circle me-2"></i>Hall Amenities
                        </div>
                        <div class="card-body" id="amenitiesContainer">
                            <p class="text-muted">Select a hall to see available amenities.</p>
                        </div>
                    </div>
                    
                    <!-- Technical Support -->
                    <div class="section-card card">
                        <div class="card-header bg-warning text-dark">
                            <i class="fas fa-headset me-2"></i>Technical Support
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="technical_support[]" value="Audio-Visual">
                                        <label class="form-check-label">Audio-Visual</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="technical_support[]" value="IT Support">
                                        <label class="form-check-label">IT Support</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="technical_support[]" 
                                               value="Other" id="techOther">
                                        <label class="form-check-label">Other</label>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-2" id="techOtherInput" style="display:none;">
                                <input type="text" class="form-control" name="other_technical" placeholder="Specify technical support needed...">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Additional Info -->
                    <div class="section-card card">
                        <div class="card-header bg-secondary text-white">
                            <i class="fas fa-info-circle me-2"></i>Additional Information
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label">Catering/Refreshments</label>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="catering_needed" value="no" checked>
                                    <label class="form-check-label">No</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="catering_needed" value="yes" id="cateringYes">
                                    <label class="form-check-label">Yes</label>
                                </div>
                                <textarea class="form-control mt-2" name="catering_details" id="cateringDetails" 
                                          rows="2" placeholder="Specify catering requirements..." style="display:none;"></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Special Requests</label>
                                <textarea class="form-control" name="special_requests" rows="2" 
                                          placeholder="Any special requests..."></textarea>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="declaration" required>
                                <label class="form-check-label">
                                    I confirm the information is accurate and agree to follow hall usage rules.
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane me-2"></i>Submit Request
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const hallsData = <?php echo json_encode($halls); ?>;

function openBookingModal(hallId) {
    const hall = hallsData.find(h => h.id == hallId);
    if (!hall) {
        alert('Hall not found. Please refresh the page.');
        return;
    }
    
    // Set hall ID
    document.getElementById('preferred_hall').value = hallId;
    
    // Display hall info
    document.getElementById('hallInfoDisplay').innerHTML = `
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-1"><i class="fas fa-building me-2"></i>${hall.hall_name}</h5>
                <small><i class="fas fa-map-marker-alt me-1"></i>${hall.building_name || 'N/A'} - ${hall.floor_name || 'N/A'}</small>
            </div>
            <div class="text-end">
                <div><strong>Capacity:</strong> ${parseInt(hall.capacity).toLocaleString()}</div>
                <div class="text-success fw-bold">NPR ${parseFloat(hall.daily_rate).toLocaleString()}/day</div>
            </div>
        </div>
    `;
    
    // Update capacity hint
    document.getElementById('capacityHint').textContent = `Max: ${parseInt(hall.capacity).toLocaleString()} people`;
    
    // Update amenities
    const amenitiesContainer = document.getElementById('amenitiesContainer');
    let amenities = [];
    try {
        amenities = JSON.parse(hall.amenities || '[]');
    } catch(e) {
        amenities = (hall.amenities || '').split(',').filter(a => a.trim());
    }
    
    if (amenities.length > 0) {
        amenitiesContainer.innerHTML = '<div class="row">' + 
            amenities.map((a, i) => `
                <div class="col-md-6 mb-2">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="selected_amenities[]" 
                               value="${a}" id="amenity_${i}" checked>
                        <label class="form-check-label" for="amenity_${i}">
                            <i class="fas fa-check text-success me-1"></i>${a}
                        </label>
                    </div>
                </div>
            `).join('') + '</div>';
    } else {
        amenitiesContainer.innerHTML = '<p class="text-muted mb-0">No amenities listed for this hall.</p>';
    }
    
    // Show modal
    new bootstrap.Modal(document.getElementById('bookingModal')).show();
}

// Form handlers
document.addEventListener('DOMContentLoaded', function() {
    // Duration type toggle
    document.querySelectorAll('input[name="event_duration_type"]').forEach(radio => {
        radio.addEventListener('change', function() {
            const isSingle = this.value === 'single_day';
            document.getElementById('singleDayFields').style.display = isSingle ? 'block' : 'none';
            document.getElementById('multipleDaysFields').style.display = isSingle ? 'none' : 'block';
        });
    });
    
    // Purpose "Other" toggle
    document.getElementById('purposeOther').addEventListener('change', function() {
        document.getElementById('otherPurposeInput').style.display = this.checked ? 'block' : 'none';
    });
    document.querySelectorAll('input[name="booking_purpose"]').forEach(radio => {
        radio.addEventListener('change', function() {
            if (this.id !== 'purposeOther') {
                document.getElementById('otherPurposeInput').style.display = 'none';
            }
        });
    });
    
    // Technical support "Other" toggle
    document.getElementById('techOther').addEventListener('change', function() {
        document.getElementById('techOtherInput').style.display = this.checked ? 'block' : 'none';
    });
    
    // Catering toggle
    document.getElementById('cateringYes').addEventListener('change', function() {
        document.getElementById('cateringDetails').style.display = this.checked ? 'block' : 'none';
    });
    document.querySelector('input[name="catering_needed"][value="no"]').addEventListener('change', function() {
        document.getElementById('cateringDetails').style.display = 'none';
    });
});
</script>

<?php include_once '../includes/footer.php'; ?>
