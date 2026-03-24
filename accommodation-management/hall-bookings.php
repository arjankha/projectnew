<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../includes/initial.php';

// Check permission
if (!checkUserPermission('accommodation.view')) {
    include '../403.php';
    exit;
}

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

try {
    $pdo = getDatabaseConnection();
    
    // Get filter values
    $hall_filter = $_GET['hall'] ?? 'all';
    $status_filter = $_GET['status'] ?? 'all';
    $date_from = $_GET['date_from'] ?? '';
    $date_to = $_GET['date_to'] ?? '';

    // Build query with filters
    $where_conditions = [];
    $params = [];

    if ($hall_filter !== 'all') {
        $where_conditions[] = "hb.hall_id = ?";
        $params[] = $hall_filter;
    }

    if ($status_filter !== 'all') {
        $where_conditions[] = "hb.status = ?";
        $params[] = $status_filter;
    }

    if (!empty($date_from)) {
        $where_conditions[] = "hb.booking_date >= ?";
        $params[] = $date_from;
    }

    if (!empty($date_to)) {
        $where_conditions[] = "hb.booking_date <= ?";
        $params[] = $date_to;
    }

    $where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

    // Get bookings with hall information
    $sql = "SELECT DISTINCT hb.*, h.hall_name
            FROM accommodation_hall_bookings hb
            LEFT JOIN accommodation_halls h ON hb.hall_id = h.id
            $where_clause
            ORDER BY hb.booking_date DESC, hb.start_time ASC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get halls for filter dropdown
    $halls_sql = "SELECT id, hall_name FROM accommodation_halls WHERE status = 'active' ORDER BY hall_name";
    $halls_stmt = $pdo->query($halls_sql);
    $halls = $halls_stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    error_log("Database error in hall-bookings.php: " . $e->getMessage());
    $error_message = "An error occurred while fetching bookings.";
}

// Set page title
$pageTitle = "Hall Booking Management - " . APP_NAME;
?>
        <div class="page-header">
            <h3 class="fw-bold mb-3">Hall Booking Management</h3>
            <ul class="breadcrumbs mb-3">
                <li class="nav-home">
                    <a href="<?php echo url('dashboard.php'); ?>">
                        <i class="icon-home"></i>
                    </a>
                </li>
                <li class="separator">
                    <i class="icon-arrow-right"></i>
                </li>
                <li class="nav-item">
                    <a href="<?php echo url('accommodation-management/'); ?>">Accommodation</a>
                </li>
                <li class="separator">
                    <i class="icon-arrow-right"></i>
                </li>
                <li class="nav-item">
                    <a href="#">Hall Bookings</a>
                </li>
            </ul>
        </div>

        <?php if ($success_message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($success_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($error_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <div class="d-flex align-items-center">
                            <h4 class="card-title">Hall Bookings</h4>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Filters -->
                        <form method="GET" class="mb-3">
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <select name="hall" class="form-select">
                                        <option value="all" <?php echo $hall_filter === 'all' ? 'selected' : ''; ?>>All Halls</option>
                                        <?php foreach ($halls as $hall): ?>
                                            <option value="<?php echo $hall['id']; ?>" <?php echo $hall_filter == $hall['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($hall['hall_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <select name="status" class="form-select">
                                        <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Status</option>
                                        <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="confirmed" <?php echo $status_filter === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                        <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                        <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <input type="date" name="date_from" class="form-control" value="<?php echo htmlspecialchars($date_from); ?>" placeholder="From Date">
                                </div>
                                <div class="col-md-2">
                                    <input type="date" name="date_to" class="form-control" value="<?php echo htmlspecialchars($date_to); ?>" placeholder="To Date">
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn btn-primary">Filter</button>
                                    <a href="hall-bookings.php" class="btn btn-secondary">Reset</a>
                                </div>
                            </div>
                        </form>

                        <!-- Bookings Table -->
                        <div class="table-responsive">
                            <table id="bookingsTable" class="display table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Reference</th>
                                        <th>Hall</th>
                                        <th>Booker</th>
                                        <th>Event</th>
                                        <th>Date</th>
                                        <th>Time</th>
                                        <th>Attendees</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($bookings as $booking): ?>
                                    <tr>
                                        <td><?php echo $booking['id']; ?></td>
                                        <td><?php echo htmlspecialchars($booking['booking_reference']); ?></td>
                                        <td><?php echo htmlspecialchars($booking['hall_name']); ?></td>
                                        <td><?php echo htmlspecialchars($booking['booker_name']); ?></td>
                                        <td><?php echo htmlspecialchars($booking['event_title']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($booking['booking_date'])); ?></td>
                                        <td><?php echo date('H:i', strtotime($booking['start_time'])) . ' - ' . date('H:i', strtotime($booking['end_time'])); ?></td>
                                        <td><?php echo $booking['attendee_count']; ?></td>
                                        <td><?php echo number_format($booking['total_amount'], 2); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo 
                                                $booking['status'] === 'pending' ? 'warning' : 
                                                ($booking['status'] === 'confirmed' ? 'success' : 
                                                ($booking['status'] === 'cancelled' ? 'danger' : 'info')); ?>">
                                                <?php echo ucfirst($booking['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="form-button-action">
                                                <?php if (checkUserPermission('accommodation.view')): ?>
                                                <button type="button" class="btn btn-link btn-primary btn-lg" 
                                                        data-bs-toggle="tooltip" 
                                                        title="View Details"
                                                        onclick="viewBookingDetails(<?php echo $booking['id']; ?>)">
                                                    <i class="fa fa-eye"></i>
                                                </button>
                                                <?php endif; ?>
                                                
                                                <?php if (checkUserPermission('accommodation.approve_bookings')): ?>
                                                    <?php if ($booking['status'] === 'pending'): ?>
                                                        <button type="button" class="btn btn-link btn-success btn-lg" 
                                                                data-bs-toggle="tooltip" 
                                                                title="Approve"
                                                                onclick="approveBooking(<?php echo $booking['id']; ?>)">
                                                            <i class="fa fa-check"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-link btn-danger btn-lg" 
                                                                data-bs-toggle="tooltip" 
                                                                title="Reject"
                                                                onclick="rejectBooking(<?php echo $booking['id']; ?>)">
                                                            <i class="fa fa-times"></i>
                                                        </button>
                                                    <?php elseif ($booking['status'] === 'confirmed'): ?>
                                                        <button type="button" class="btn btn-link btn-info btn-lg" 
                                                                data-bs-toggle="tooltip" 
                                                                title="Mark Complete"
                                                                onclick="completeBooking(<?php echo $booking['id']; ?>)">
                                                            <i class="fa fa-flag-checkered"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Booking Details Modal -->
<div class="modal fade" id="detailsModal" tabindex="-1" aria-labelledby="detailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <div>
                    <h5 class="modal-title mb-0" id="detailsModalLabel">
                        <i class="fas fa-calendar-check me-2"></i>Hall Booking Details
                    </h5>
                    <small class="opacity-75" id="booking-reference-header">Loading...</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="booking-details-content">
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-3 text-muted">Loading booking details...</p>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <div class="d-flex justify-content-between w-100">
                    <div id="booking-actions">
                        <!-- Action buttons will be dynamically added here -->
                    </div>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>Close
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Initialize DataTable
    $('#bookingsTable').DataTable({
        responsive: true,
        pageLength: 25,
        order: [[5, 'desc']],
        columnDefs: [
            { targets: [10], orderable: false }
        ]
    });
});

function viewBookingDetails(bookingId) {
    console.log('Opening booking details for ID:', bookingId);
    
    // Clear previous content immediately to prevent duplicates
    $('#booking-details-content').html(`
        <div class="text-center py-5">
            <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-3 text-muted">Loading booking details...</p>
        </div>
    `);
    
    // Reset action buttons and header
    $('#booking-actions').html('');
    $('#booking-reference-header').html('Loading...');
    
    const modal = new bootstrap.Modal(document.getElementById('detailsModal'));
    modal.show();
    
    // Load booking details via AJAX
    $.get('ajax/get_hall_booking_details.php', { id: bookingId })
        .done(function(response) {
            if (response.success) {
                displayBookingDetails(response.data);
            } else {
                $('#booking-details-content').html('<div class="alert alert-danger">' + response.message + '</div>');
            }
        })
        .fail(function(jqXHR) {
            let message = 'Failed to load booking details';
            if (jqXHR.status === 401) {
                message = 'Session expired. Please refresh the page.';
            } else if (jqXHR.status === 403) {
                message = 'You do not have permission to view booking details.';
            }
            $('#booking-details-content').html('<div class="alert alert-danger">' + message + '</div>');
        });
}

function displayBookingDetails(booking) {
    const statusClass = booking.status === 'pending' ? 'warning' : 
                       booking.status === 'confirmed' ? 'success' : 
                       booking.status === 'cancelled' ? 'danger' : 
                       booking.status === 'completed' ? 'info' : 'secondary';
    
    // Update modal header with booking reference
    $('#booking-reference-header').html(`Reference: <strong>${booking.booking_reference}</strong>`);
    
    // Format dates and times
    const bookingDate = new Date(booking.booking_date);
    const endDate = booking.end_date ? new Date(booking.end_date) : null;
    const isMultiDay = booking.event_duration_type === 'multiple_days';
    const createdAt = new Date(booking.created_at);
    
    const detailsHtml = `
        <!-- Status and Overview -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-${statusClass === 'warning' ? 'warning' : statusClass === 'success' ? 'success' : statusClass === 'danger' ? 'danger' : 'info'}">
                    <div class="card-header bg-${statusClass} text-${statusClass === 'warning' ? 'dark' : 'white'}">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="mb-0">
                                    <i class="fas fa-calendar-alt me-2"></i>${booking.event_title}
                                </h5>
                                <small class="opacity-75">
                                    ${booking.institution_name || 'No institution specified'}
                                </small>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-${statusClass === 'warning' ? 'dark' : statusClass === 'success' ? 'light text-dark' : statusClass === 'danger' ? 'light text-dark' : 'light text-dark'} fs-6">
                                    ${booking.status.toUpperCase()}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Information Cards -->
        <div class="row">
            <!-- Hall Information -->
            <div class="col-md-6 mb-3">
                <div class="card h-100">
                    <div class="card-header bg-primary text-white">
                        <h6 class="mb-0"><i class="fas fa-building me-2"></i>Hall Information</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <h5 class="text-primary">${booking.hall_name}</h5>
                            <div class="text-muted">
                                <i class="fas fa-map-marker-alt me-2"></i>${booking.location || 'Location not specified'}
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-6">
                                <small class="text-muted">Capacity</small>
                                <div class="fw-bold"><i class="fas fa-users me-1"></i>${booking.capacity || 'N/A'} people</div>
                            </div>
                            <div class="col-6">
                                <small class="text-muted">Expected Attendees</small>
                                <div class="fw-bold text-${booking.attendee_count > booking.capacity ? 'danger' : 'success'}">
                                    ${booking.attendee_count} people
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Event Schedule -->
            <div class="col-md-6 mb-3">
                <div class="card h-100">
                    <div class="card-header bg-info text-white">
                        <h6 class="mb-0"><i class="fas fa-clock me-2"></i>Event Schedule</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold">Duration Type</span>
                                <span class="badge bg-info">${isMultiDay ? 'Multiple Days' : 'Single Day'}</span>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-6">
                                <small class="text-muted">Start Date</small>
                                <div class="fw-bold">
                                    <i class="fas fa-calendar me-1"></i>${bookingDate.toLocaleDateString('en-GB', { 
                                        day: 'numeric', 
                                        month: 'short', 
                                        year: 'numeric' 
                                    })}
                                </div>
                            </div>
                            ${endDate ? `
                            <div class="col-6">
                                <small class="text-muted">End Date</small>
                                <div class="fw-bold">
                                    <i class="fas fa-calendar me-1"></i>${endDate.toLocaleDateString('en-GB', { 
                                        day: 'numeric', 
                                        month: 'short', 
                                        year: 'numeric' 
                                    })}
                                </div>
                            </div>` : ''}
                        </div>
                        <hr>
                        <div class="row">
                            <div class="col-6">
                                <small class="text-muted">Start Time</small>
                                <div class="fw-bold"><i class="fas fa-clock me-1"></i>${formatTime(booking.start_time)}</div>
                            </div>
                            <div class="col-6">
                                <small class="text-muted">End Time</small>
                                <div class="fw-bold"><i class="fas fa-clock me-1"></i>${formatTime(booking.end_time)}</div>
                            </div>
                        </div>
                        ${booking.duration_hours ? `
                        <div class="mt-2 text-center">
                            <span class="badge bg-light text-dark">
                                <i class="fas fa-stopwatch me-1"></i>${booking.duration_hours} hours total
                            </span>
                        </div>` : ''}
                    </div>
                </div>
            </div>
        </div>

        <!-- Contact and Pricing Row -->
        <div class="row">
            <!-- Contact Information -->
            <div class="col-md-6 mb-3">
                <div class="card h-100">
                    <div class="card-header bg-success text-white">
                        <h6 class="mb-0"><i class="fas fa-user me-2"></i>Contact Information</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <h6 class="text-success">${booking.booker_name}</h6>
                        </div>
                        <div class="mb-2">
                            <i class="fas fa-envelope me-2 text-muted"></i>
                            ${booking.booker_email ? `<a href="mailto:${booking.booker_email}">${booking.booker_email}</a>` : 'No email provided'}
                        </div>
                        <div class="mb-2">
                            <i class="fas fa-phone me-2 text-muted"></i>
                            ${booking.booker_phone ? `<a href="tel:${booking.booker_phone}">${booking.booker_phone}</a>` : 'No phone provided'}
                        </div>
                        <hr>
                        <small class="text-muted">
                            <i class="fas fa-calendar-plus me-1"></i>Booking created: ${createdAt.toLocaleDateString('en-GB')} at ${createdAt.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' })}
                        </small>
                    </div>
                </div>
            </div>

            <!-- Pricing Information -->
            <div class="col-md-6 mb-3">
                <div class="card h-100">
                    <div class="card-header bg-warning text-dark">
                        <h6 class="mb-0"><i class="fas fa-money-bill-wave me-2"></i>Pricing Details</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-6">
                                <small class="text-muted">Booking Type</small>
                                <div class="fw-bold text-uppercase">${booking.booking_type || 'N/A'}</div>
                            </div>
                            <div class="col-6">
                                <small class="text-muted">Rate Applied</small>
                                <div class="fw-bold">${parseFloat(booking.rate_applied || 0).toLocaleString()}</div>
                            </div>
                        </div>
                        <hr>
                        <div class="text-center">
                            <h4 class="text-warning mb-0">
                                <i class="fas fa-money-bill-wave me-1"></i>${parseFloat(booking.total_amount || 0).toLocaleString()}
                            </h4>
                            <small class="text-muted">Total Amount</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Additional Information -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-light">
                        <h6 class="mb-0 text-dark"><i class="fas fa-info-circle me-2"></i>Additional Information</h6>
                    </div>
                    <div class="card-body">
                        ${booking.amenities ? `
                        <div class="mb-4">
                            <h6 class="text-primary mb-3"><i class="fas fa-check-square me-2"></i>Amenities Requested</h6>
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="card border-success">
                                        <div class="card-header bg-success text-white py-2">
                                            <small class="fw-bold">Amenities Requested</small>
                                        </div>
                                        <div class="card-body py-2">
                                            <div class="amenities-list">
                                                ${[...new Set(booking.amenities.split(',').map(amenity => amenity.trim()))].filter(amenity => amenity).map(amenity => 
                                                    `<span class="badge bg-success me-1 mb-1">${amenity}</span>`
                                                ).join('')}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>` : ''}
                        
                        ${(() => {
                            // Extract Technical Support from special_requirements
                            if (booking.special_requirements && booking.special_requirements.includes('Technical Support:')) {
                                const techMatch = booking.special_requirements.match(/Technical Support:\s*([^|]+)/);
                                if (techMatch) {
                                    const techSupport = techMatch[1].trim();
                                    return `
                                    <div class="mb-4">
                                        <h6 class="text-primary mb-3"><i class="fas fa-tools me-2"></i>Technical Support Needed</h6>
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="card border-warning">
                                                    <div class="card-header bg-warning text-dark py-2">
                                                        <small class="fw-bold">Technical Support Needed</small>
                                                    </div>
                                                    <div class="card-body py-2">
                                                        <div class="technical-support-list">
                                                            ${[...new Set(techSupport.split(',').map(support => support.trim()))].filter(support => support).map(support => {
                                                                const badgeClass = support === 'Audio-Visual' ? 'bg-primary' : 
                                                                                  support === 'IT Support' ? 'bg-info' : 
                                                                                  support === 'Other' ? 'bg-secondary' : 'bg-warning';
                                                                return `<span class="badge ${badgeClass} me-1 mb-1">${support}</span>`;
                                                            }).join('')}
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>`;
                                }
                            }
                            return '';
                        })()}
                        
                        ${(() => {
                            // Extract Catering from special_requirements
                            if (booking.special_requirements && booking.special_requirements.includes('Catering:')) {
                                const cateringMatch = booking.special_requirements.match(/Catering:\s*([^|]+)/);
                                if (cateringMatch) {
                                    const catering = cateringMatch[1].trim();
                                    return `
                                    <div class="mb-4">
                                        <h6 class="text-primary mb-3"><i class="fas fa-utensils me-2"></i>Catering Requirements</h6>
                                        <div class="card border-success">
                                            <div class="card-header bg-light border-success">
                                                <div class="d-flex align-items-center">
                                                    <i class="fas fa-check-circle text-success me-2"></i>
                                                    <span class="fw-bold text-success">Catering Requested</span>
                                                </div>
                                            </div>
                                            <div class="card-body">
                                                <div class="mb-2">
                                                    <strong>Catering Type:</strong> 
                                                    <span class="badge bg-success">${catering}</span>
                                                </div>
                                                <small class="text-muted">
                                                    <i class="fas fa-info-circle me-1"></i>
                                                    Catering arrangements will be coordinated separately
                                                </small>
                                            </div>
                                        </div>
                                    </div>`;
                                }
                            }
                            return '';
                        })()}
                        
                        ${(booking.special_requirements && booking.special_requirements !== 'None' && booking.special_requirements !== 'N/A') ? `
                        <div class="mb-3">
                            ${(() => {
                                const reqText = booking.special_requirements.trim();
                                let specialRequestsHtml = '';
                                
                                if (reqText.includes('|')) {
                                    const categories = reqText.split('|').map(cat => cat.trim()).filter(cat => cat);
                                    
                                    // Only show Special Requests in Additional Information
                                    const specialRequestsCategory = categories.find(category => {
                                        if (category.includes(':')) {
                                            const [catName] = category.split(':').map(part => part.trim());
                                            return catName.toLowerCase().includes('request') || catName.toLowerCase().includes('special');
                                        }
                                        return false;
                                    });
                                    
                                    if (specialRequestsCategory) {
                                        const [catName, catValues] = specialRequestsCategory.split(':').map(part => part.trim());
                                        if (catValues) {
                                            specialRequestsHtml = `
                                                <h6 class="text-primary mb-3"><i class="fas fa-exclamation-circle me-2"></i>Additional Information</h6>
                                                <div class="card border-warning">
                                                    <div class="card-header bg-warning text-dark py-2">
                                                        <small class="fw-bold">Additional Information & Notes</small>
                                                    </div>
                                                    <div class="card-body">
                                                        <div class="mb-3">
                                                            <div class="card border-light">
                                                                <div class="card-header bg-light py-2">
                                                                    <small class="fw-bold text-dark"><i class="fas fa-comment-dots me-2"></i>${catName}</small>
                                                                </div>
                                                                <div class="card-body py-2">
                                                                    <p class="mb-0 text-dark">${catValues}</p>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            `;
                                        }
                                    }
                                }
                                
                                return specialRequestsHtml;
                            })()}
                        </div>` : ''}
                        
                        ${(!booking.amenities && !booking.technical_support && booking.catering_required !== 'yes' && (!booking.event_description || booking.event_description === 'N/A') && (!booking.special_requirements || booking.special_requirements === 'None' || booking.special_requirements === 'N/A')) ? `
                        <div class="text-center text-muted py-3">
                            <i class="fas fa-info-circle me-2"></i>
                            No additional requirements specified for this booking.
                        </div>` : ''}
                    </div>
                </div>
            </div>
        </div>
    `;
    
    $('#booking-details-content').html(detailsHtml);
    
    // Update action buttons based on status and permissions
    updateBookingActions(booking);
}

function updateBookingActions(booking) {
    let actionsHtml = '';
    
    // Check if user has approval permissions
    <?php if (checkUserPermission('accommodation.approve_bookings')): ?>
    if (booking.status === 'pending') {
        actionsHtml += `
            <button type="button" class="btn btn-success me-2" onclick="approveBooking(${booking.id})">
                <i class="fas fa-check me-2"></i>Approve Booking
            </button>
            <button type="button" class="btn btn-danger me-2" onclick="rejectBooking(${booking.id})">
                <i class="fas fa-times me-2"></i>Reject Booking
            </button>
        `;
    } else if (booking.status === 'confirmed') {
        actionsHtml += `
            <button type="button" class="btn btn-info me-2" onclick="completeBooking(${booking.id})">
                <i class="fas fa-flag-checkered me-2"></i>Mark Complete
            </button>
        `;
    }
    <?php endif; ?>
    
    // Add print button for all users
    actionsHtml += `
        <button type="button" class="btn btn-outline-primary me-2" onclick="printBookingDetails(${booking.id})">
            <i class="fas fa-print me-2"></i>Print Details
        </button>
    `;
    
    $('#booking-actions').html(actionsHtml);
}

function printBookingDetails(bookingId) {
    // Create a print-friendly version of booking details
    const printWindow = window.open('', '_blank', 'width=800,height=600');
    const bookingContent = document.getElementById('booking-details-content').innerHTML;
    
    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>Booking Details - ${document.getElementById('booking-reference-header').textContent}</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                .card { border: 1px solid #ddd; margin-bottom: 15px; }
                .card-header { background-color: #f8f9fa; padding: 10px; font-weight: bold; }
                .card-body { padding: 10px; }
                .badge { background-color: #6c757d; color: white; padding: 2px 6px; border-radius: 3px; }
                .text-success { color: #198754 !important; }
                .text-primary { color: #0d6efd !important; }
                .text-warning { color: #ffc107 !important; }
                .text-danger { color: #dc3545 !important; }
                .fw-bold { font-weight: bold; }
                @media print { .no-print { display: none; } }
            </style>
        </head>
        <body>
            <h2>Hall Booking Details</h2>
            ${bookingContent}
            <button onclick="window.print()" class="no-print" style="margin-top: 20px; padding: 10px 20px;">Print</button>
        </body>
        </html>
    `);
    
    printWindow.document.close();
    printWindow.focus();
}

function formatTime(timeString) {
    const time = new Date('2000-01-01 ' + timeString);
    return time.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
}

function approveBooking(bookingId) {
    if (confirm('Are you sure you want to approve this booking?')) {
        updateBookingStatus(bookingId, 'confirmed', 'Booking approved');
    }
}

function rejectBooking(bookingId) {
    const reason = prompt('Please provide a reason for rejection:');
    if (reason) {
        updateBookingStatus(bookingId, 'cancelled', reason);
    }
}

function completeBooking(bookingId) {
    if (confirm('Mark this booking as completed?')) {
        updateBookingStatus(bookingId, 'completed', 'Booking completed');
    }
}

function updateBookingStatus(bookingId, newStatus, notes) {
    $.post('ajax/update_hall_booking_status.php', {
        booking_id: bookingId,
        new_status: newStatus,
        approval_notes: notes
    })
    .done(function(response) {
        if (response.success) {
            showAlert('success', response.message);
            setTimeout(() => location.reload(), 1500);
        } else {
            showAlert('danger', response.message);
        }
    })
    .fail(function(jqXHR) {
        let message = 'Failed to update booking status';
        if (jqXHR.status === 401) {
            message = 'Session expired. Please refresh the page.';
        } else if (jqXHR.status === 403) {
            message = 'You do not have permission to update booking status.';
        }
        showAlert('danger', message);
    });
}

function showAlert(type, message) {
    const alertHtml = `
        <div class="alert alert-${type} alert-dismissible fade show" role="alert" style="position: fixed; top: 20px; right: 20px; z-index: 9999;">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    `;
    $('body').append(alertHtml);
    
    setTimeout(() => {
        $('.alert').alert('close');
    }, 3000);
}
</script>
