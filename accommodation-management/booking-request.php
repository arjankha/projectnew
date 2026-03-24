<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../includes/initial.php';

// Check permission to create booking requests
if (!hasPermission('accommodation.create_bookings')) {
    include '../403.php';
    exit;
}

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

try {
    $pdo = getDatabaseConnection();
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        if ($_POST['action'] === 'submit_booking') {
            // Check permission to create bookings
            if (!hasPermission('accommodation.create_bookings')) {
                $_SESSION['error_message'] = 'You do not have permission to create booking requests.';
                header('Location: ' . $_SERVER['PHP_SELF']);
                exit;
            }
            
            $booking_type = $_POST['booking_type'];
            $employee_id = $booking_type === 'employee' ? $_POST['employee_id'] : null;
            $student_id = $booking_type === 'student' ? $_POST['student_id'] : null;
            $guest_name = $booking_type === 'guest' ? $_POST['guest_name'] : null;
            $guest_company = $booking_type === 'guest' ? $_POST['guest_company'] : null;
            $guest_contact = $booking_type === 'guest' ? $_POST['guest_contact'] : null;
            $room_id = $_POST['room_id'];
            $base_rate = isset($_POST['base_rate']) ? (float)$_POST['base_rate'] : null;
            
            // Check room capacity before booking
            $capacity_check = $pdo->prepare("
                SELECT r.capacity, 
                       COALESCE(current_bookings.occupied_count, 0) as current_occupancy,
                       (r.capacity - COALESCE(current_bookings.occupied_count, 0)) as available_spots
                FROM accommodation_rooms r
                LEFT JOIN (
                    SELECT room_id, COUNT(*) as occupied_count
                    FROM accommodation_bookings 
                    WHERE booking_status IN ('approved', 'active') AND room_id = ?
                    GROUP BY room_id
                ) current_bookings ON r.id = current_bookings.room_id
                WHERE r.id = ?
            ");
            $capacity_check->execute([$room_id, $room_id]);
            $room_capacity = $capacity_check->fetch(PDO::FETCH_ASSOC);
            
            if (!$room_capacity || $room_capacity['available_spots'] <= 0) {
                $_SESSION['error_message'] = 'Sorry, this room is fully occupied. Please select another room.';
                header('Location: ' . $_SERVER['PHP_SELF']);
                exit;
            }
            
            $stmt = $pdo->prepare("
                INSERT INTO accommodation_bookings 
                (booking_type, employee_id, student_id, guest_name, guest_company, guest_contact, base_rate, room_id, check_in_date, check_out_date, notes, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $booking_type,
                $employee_id,
                $student_id,
                $guest_name,
                $guest_company,
                $guest_contact,
                $base_rate,
                $room_id,
                $_POST['check_in_date'],
                $_POST['check_out_date'] ?: null,
                $_POST['notes'] ?: null,
                $_SESSION['user_id']
            ]);
            
            $_SESSION['success_message'] = 'Booking request submitted successfully!';
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        }
    }
    
    // Fetch available rooms with capacity logic
    $rooms = $pdo->query("
        SELECT r.*, 
               b.name as building_name, 
               f.floor_name, 
               ac.name as type_name, 
               ac.base_rate,
               r.capacity,
               COALESCE(current_bookings.occupied_count, 0) as current_occupancy,
               (r.capacity - COALESCE(current_bookings.occupied_count, 0)) as available_spots
        FROM accommodation_rooms r
        JOIN buildings b ON r.building_id = b.id
        JOIN floors f ON r.floor_id = f.id
        JOIN accommodation_categories ac ON r.category_id = ac.id
        LEFT JOIN (
            SELECT room_id, COUNT(*) as occupied_count
            FROM accommodation_bookings 
            WHERE booking_status IN ('approved', 'active')
            GROUP BY room_id
        ) current_bookings ON r.id = current_bookings.room_id
        WHERE r.is_active = 1 
        AND r.status = 'available'
        AND (r.capacity - COALESCE(current_bookings.occupied_count, 0)) > 0
        ORDER BY b.name, f.floor_name, r.room_number
    ")->fetchAll();
    
    // Fetch employees
    $employees = $pdo->query("
        SELECT id, full_name, email, position 
        FROM employees 
        WHERE status = 'active' 
        ORDER BY full_name
    ")->fetchAll();
    
    // Fetch students
    $students = $pdo->query("
        SELECT s.id, CONCAT(s.first_name, ' ', COALESCE(s.middle_name, ''), ' ', s.last_name) as full_name, 
               s.student_id, s.email, p.program_name, b.batch_name
        FROM academic_students s
        LEFT JOIN academic_programs p ON s.program_id = p.id
        LEFT JOIN academic_batches b ON s.batch_id = b.id
        WHERE s.is_active = 1 AND s.status = 'active'
        ORDER BY s.first_name, s.last_name
    ")->fetchAll();
    
    // Fetch my bookings with date filters
    $status_filter = $_GET['status'] ?? 'all';
    $date_from = $_GET['date_from'] ?? '';
    $date_to = $_GET['date_to'] ?? '';
    
    // Set default date range (last 30 days) if not specified and status is not 'all'
    if (empty($date_from) && empty($date_to) && $status_filter !== 'all') {
        $date_from = date('Y-m-d', strtotime('-30 days'));
        $date_to = date('Y-m-d');
    }
    
    $booking_query = "
        SELECT b.*, r.room_number, 
               bl.name as building_name, f.floor_name,
               CASE 
                   WHEN b.booking_type = 'employee' THEN u.full_name
                   WHEN b.booking_type = 'student' THEN CONCAT(s.first_name, ' ', s.last_name)
                   WHEN b.booking_type = 'guest' THEN b.guest_name
               END as occupant_name,
               CASE 
                   WHEN b.booking_type = 'employee' THEN u.email
                   WHEN b.booking_type = 'student' THEN s.email
                   WHEN b.booking_type = 'guest' THEN CONCAT('Contact: ', b.guest_contact)
               END as occupant_email
        FROM accommodation_bookings b
        JOIN accommodation_rooms r ON b.room_id = r.id
        JOIN buildings bl ON r.building_id = bl.id
        JOIN floors f ON r.floor_id = f.id
        LEFT JOIN employees u ON b.employee_id = u.id
        LEFT JOIN academic_students s ON b.student_id = s.id
        WHERE b.created_by = ?
    ";
    
    // Build additional WHERE conditions
    $where_conditions = [];
    $params = [$_SESSION['user_id']];
    
    if ($status_filter !== 'all') {
        $where_conditions[] = "b.booking_status = ?";
        $params[] = $status_filter;
    }
    
    if (!empty($date_from)) {
        $where_conditions[] = "DATE(b.created_at) >= ?";
        $params[] = $date_from;
    }
    
    if (!empty($date_to)) {
        $where_conditions[] = "DATE(b.created_at) <= ?";
        $params[] = $date_to;
    }
    
    if (!empty($where_conditions)) {
        $booking_query .= " AND " . implode(" AND ", $where_conditions);
    }
    
    $booking_query .= " ORDER BY b.created_at DESC";
    
    $my_bookings = $pdo->prepare($booking_query);
    $my_bookings->execute($params);
    $bookings = $my_bookings->fetchAll();
    
} catch (Exception $e) {
    $error_message = 'Error: ' . $e->getMessage();
}
?>

<div class="page-header">
    <h3 class="fw-bold mb-3">Accommodation Booking Request</h3>
    <ul class="breadcrumbs mb-3">
        <li class="nav-home"><a href="<?php echo url('index.php'); ?>"><i class="icon-home"></i></a></li>
        <li class="separator"><i class="icon-arrow-right"></i></li>
        <li class="nav-item">Accommodation</li>
        <li class="separator"><i class="icon-arrow-right"></i></li>
        <li class="nav-item">Booking Request</li>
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
                <h4 class="card-title"><i class="fas fa-bed me-2"></i>New Booking Request</h4>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="submit_booking">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Booking For <span class="text-danger">*</span></label>
                            <select name="booking_type" id="booking_type" class="form-select" required>
                                <option value="">-- Select Type --</option>
                                <option value="employee">Employee</option>
                                <option value="student">Student</option>
                                <option value="guest">Guest</option>
                            </select>
                        </div>
                    </div>

                    <div class="row" id="employee_section" style="display: none;">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Select Employee <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <select name="employee_id" id="employee_id" class="form-select select2" style="width: calc(100% - 50px);">
                                    <option value="">-- Select Employee --</option>
                                    <?php foreach ($employees as $emp): ?>
                                        <option value="<?= $emp['id'] ?>">
                                            <?= htmlspecialchars($emp['full_name']) ?> - <?= htmlspecialchars($emp['position'] ?? 'N/A') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="button" class="btn btn-success" id="quickAddEmployee" title="Quick Add Employee" data-bs-toggle="modal" data-bs-target="#addEmployeeModal">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="row" id="student_section" style="display: none;">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Select Student <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <select name="student_id" id="student_id" class="form-select select2" style="width: calc(100% - 50px);">
                                    <option value="">-- Select Student --</option>
                                    <?php foreach ($students as $student): ?>
                                        <option value="<?= $student['id'] ?>">
                                            <?= htmlspecialchars($student['full_name']) ?> (<?= htmlspecialchars($student['student_id']) ?>) - <?= htmlspecialchars($student['program_name'] ?? 'N/A') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="button" class="btn btn-success" id="quickAddStudent" title="Quick Add Student" data-bs-toggle="modal" data-bs-target="#addStudentModal">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="row" id="guest_section" style="display: none;">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Guest Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="guest_name" id="guest_name" placeholder="Enter guest name">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Company/Organization</label>
                            <input type="text" class="form-control" name="guest_company" id="guest_company" placeholder="Enter company name">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Contact Number <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control" name="guest_contact" id="guest_contact" placeholder="Enter contact number">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Select Room <span class="text-danger">*</span></label>
                            <select name="room_id" id="room_id" class="form-select select2" required>
                                <option value="">-- Select Room --</option>
                                <?php foreach ($rooms as $room): ?>
                                    <option value="<?= $room['id'] ?>" data-rate="<?= $room['base_rate'] ?>">
                                        <?= htmlspecialchars($room['building_name']) ?> - 
                                        <?= htmlspecialchars($room['floor_name']) ?> - 
                                        Room <?= htmlspecialchars($room['room_number']) ?> 
                                        (<?= htmlspecialchars($room['type_name']) ?> | 
                                        Capacity: <?= $room['capacity'] ?> | 
                                        Available: <?= $room['available_spots'] ?> spot<?= $room['available_spots'] != 1 ? 's' : '' ?> | 
                                        Rate: NPR <?= number_format($room['base_rate'], 2) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Base Rate (NPR) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" class="form-control" name="base_rate" id="base_rate" placeholder="0.00" required>
                            <small class="text-muted">Rate will auto-populate when room is selected</small>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Check-in Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="check_in_date" required>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Check-out Date</label>
                            <input type="date" class="form-control" name="check_out_date">
                            <small class="text-muted">Leave empty for indefinite booking</small>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Notes</label>
                            <textarea class="form-control" name="notes" rows="3" placeholder="Any special requirements or notes..."></textarea>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-paper-plane me-2"></i>Submit Booking Request
                            </button>
                            <a href="index.php" class="btn btn-secondary">
                                <i class="fa fa-times me-2"></i>Cancel
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- My Bookings List -->
<div class="row mt-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center justify-content-between">
                    <h4 class="card-title"><i class="fas fa-list me-2"></i>My Booking Requests</h4>
                    <div class="d-flex gap-2 align-items-center">
                        <div class="d-flex gap-2">
                            <input type="date" id="dateFrom" class="form-control form-control-sm" 
                                   value="<?= htmlspecialchars($date_from) ?>" placeholder="From Date" style="width: 140px;">
                            <input type="date" id="dateTo" class="form-control form-control-sm" 
                                   value="<?= htmlspecialchars($date_to) ?>" placeholder="To Date" style="width: 140px;">
                        </div>
                        <select id="statusFilter" class="form-select form-select-sm" style="width: 120px;">
                            <option value="all" <?= $status_filter === 'all' ? 'selected' : '' ?>>All Status</option>
                            <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="approved" <?= $status_filter === 'approved' ? 'selected' : '' ?>>Approved</option>
                            <option value="rejected" <?= $status_filter === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                            <option value="active" <?= $status_filter === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="completed" <?= $status_filter === 'completed' ? 'selected' : '' ?>>Completed</option>
                            <option value="cancelled" <?= $status_filter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                        </select>
                        <button type="button" id="filterBtn" class="btn btn-primary btn-sm">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                        <button type="button" id="clearBtn" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-times"></i> Clear
                        </button>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($date_from) || !empty($date_to) || $status_filter !== 'all'): ?>
            <div class="card-body border-bottom py-2">
                <div class="d-flex align-items-center text-muted small">
                    <i class="fas fa-info-circle me-1"></i>
                    <span>
                        Showing: <strong><?= ucfirst($status_filter) ?></strong> bookings
                        <?php if (!empty($date_from) || !empty($date_to)): ?>
                            from <strong><?= $date_from ?: 'beginning' ?></strong> 
                            to <strong><?= $date_to ?: 'now' ?></strong>
                        <?php endif; ?>
                        (<?= count($bookings) ?> results)
                    </span>
                </div>
            </div>
            <?php endif; ?>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="bookingsTable" class="display table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Booking ID</th>
                                <th>Type</th>
                                <th>Occupant</th>
                                <th>Room</th>
                                <th>Check-in</th>
                                <th>Check-out</th>
                                <th>Status</th>
                                <th>Request Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bookings as $booking): ?>
                            <tr>
                                <td><strong>#<?= $booking['id'] ?></strong></td>
                                <td><span class="badge bg-info"><?= ucfirst($booking['booking_type']) ?></span></td>
                                <td>
                                    <?= htmlspecialchars($booking['occupant_name']) ?><br>
                                    <small class="text-muted"><?= htmlspecialchars($booking['occupant_email']) ?></small>
                                </td>
                                <td>
                                    <?= htmlspecialchars($booking['building_name']) ?> - 
                                    <?= htmlspecialchars($booking['floor_name']) ?> - 
                                    Room <?= htmlspecialchars($booking['room_number']) ?>
                                </td>
                                <td><?= date('M d, Y', strtotime($booking['check_in_date'])) ?></td>
                                <td><?= $booking['check_out_date'] ? date('M d, Y', strtotime($booking['check_out_date'])) : 'Indefinite' ?></td>
                                <td>
                                    <?php
                                    $statusColors = [
                                        'pending' => 'warning',
                                        'approved' => 'success',
                                        'rejected' => 'danger',
                                        'active' => 'primary',
                                        'completed' => 'secondary',
                                        'cancelled' => 'dark'
                                    ];
                                    $color = $statusColors[$booking['booking_status']] ?? 'secondary';
                                    ?>
                                    <span class="badge bg-<?= $color ?>"><?= ucfirst($booking['booking_status']) ?></span>
                                </td>
                                <td><?= date('M d, Y H:i', strtotime($booking['request_date'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Wait for jQuery to be loaded (loaded by footer)
(function waitForJQuery() {
    if (typeof $ !== 'undefined' && typeof jQuery !== 'undefined') {
        initBookingPage();
    } else {
        setTimeout(waitForJQuery, 50);
    }
})();

function initBookingPage() {
    $(document).ready(function() {
        $('.select2').select2({
            theme: 'bootstrap-5',
            width: '100%',
            allowClear: true
        });

        // Initialize DataTables for bookings list
        $('#bookingsTable').DataTable({
            order: [[7, 'desc']],
            pageLength: 25
        });

        $('#booking_type').on('change', function() {
            var type = $(this).val();
            
            if (type === 'employee') {
                $('#employee_section').show();
                $('#student_section').hide();
                $('#guest_section').hide();
                $('#employee_id').prop('required', true);
                $('#student_id').prop('required', false);
                $('#guest_name').prop('required', false);
                $('#guest_contact').prop('required', false);
            } else if (type === 'student') {
                $('#student_section').show();
                $('#employee_section').hide();
                $('#guest_section').hide();
                $('#student_id').prop('required', true);
                $('#employee_id').prop('required', false);
                $('#guest_name').prop('required', false);
                $('#guest_contact').prop('required', false);
            } else if (type === 'guest') {
                $('#guest_section').show();
                $('#employee_section').hide();
                $('#student_section').hide();
                $('#guest_name').prop('required', true);
                $('#guest_contact').prop('required', true);
                $('#employee_id').prop('required', false);
                $('#student_id').prop('required', false);
            } else {
                $('#employee_section').hide();
                $('#student_section').hide();
                $('#guest_section').hide();
                $('#employee_id').prop('required', false);
                $('#student_id').prop('required', false);
                $('#guest_name').prop('required', false);
                $('#guest_contact').prop('required', false);
            }
        });
        
        // Auto-populate base rate when room is selected
        $('#room_id').on('change', function() {
            var selectedOption = $(this).find('option:selected');
            var rate = selectedOption.data('rate');
            
            if (rate) {
                $('#base_rate').val(parseFloat(rate).toFixed(2));
            } else {
                $('#base_rate').val('');
            }
        });

        // Handle filter button click
        $('#filterBtn').on('click', function() {
            applyFilters();
        });

        // Handle clear button click
        $('#clearBtn').on('click', function() {
            $('#dateFrom').val('');
            $('#dateTo').val('');
            $('#statusFilter').val('all');
            applyFilters();
        });

        // Handle status filter change
        $('#statusFilter').on('change', function() {
            applyFilters();
        });

        // Handle Enter key in date fields
        $('#dateFrom, #dateTo').on('keypress', function(e) {
            if (e.which === 13) {
                applyFilters();
            }
        });

        // Quick Add Employee Modal Handler
        $('#addEmployeeModal').on('shown.bs.modal', function () {
            // Initialize Select2 for modal dropdowns
            $('#quickEmployeePosition, #quickEmployeeDepartment').select2({
                theme: 'bootstrap-5',
                width: '100%',
                allowClear: true,
                dropdownParent: $('#addEmployeeModal')
            });
            $('#quickEmployeeFirstName').focus();
        });

        // Reset and destroy Select2 when modal closes to prevent Bootstrap conflicts
        $('#addEmployeeModal').on('hide.bs.modal', function () {
            // Close any open Select2 dropdowns first
            $('#quickEmployeePosition, #quickEmployeeDepartment').select2('close');
        });
        
        $('#addEmployeeModal').on('hidden.bs.modal', function () {
            $('#quickEmployeePosition, #quickEmployeeDepartment').val('').trigger('change');
            // Destroy Select2 to prevent aria-hidden conflicts
            if ($('#quickEmployeePosition').hasClass('select2-hidden-accessible')) {
                $('#quickEmployeePosition, #quickEmployeeDepartment').select2('destroy');
            }
        });

        // Quick Add Student Modal Handler
        $('#addStudentModal').on('shown.bs.modal', function () {
            // Initialize Select2 for modal dropdowns
            $('#quickStudentProgram, #quickStudentBatch').select2({
                theme: 'bootstrap-5',
                width: '100%',
                allowClear: true,
                dropdownParent: $('#addStudentModal')
            });
            $('#quickStudentFirstName').focus();
        });

        // Reset and destroy Select2 when student modal closes
        $('#addStudentModal').on('hide.bs.modal', function () {
            $('#quickStudentProgram, #quickStudentBatch').select2('close');
        });
        
        $('#addStudentModal').on('hidden.bs.modal', function () {
            $('#quickStudentProgram, #quickStudentBatch').val('').trigger('change');
            if ($('#quickStudentProgram').hasClass('select2-hidden-accessible')) {
                $('#quickStudentProgram, #quickStudentBatch').select2('destroy');
            }
        });

        // Submit Quick Add Employee
        $('#quickAddEmployeeForm').on('submit', function(e) {
            e.preventDefault();
            var formData = $(this).serialize();
            
            $.ajax({
                url: 'ajax/quick-add-employee.php',
                method: 'POST',
                data: formData,
                dataType: 'json',
                beforeSend: function() {
                    $('#saveEmployeeBtn').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');
                },
                success: function(response) {
                    if (response.success) {
                        // Add new option to employee dropdown
                        var newOption = new Option(response.full_name + ' - ' + (response.position || 'N/A'), response.id, true, true);
                        $('#employee_id').append(newOption).trigger('change');
                        
                        // Close modal and reset form
                        $('#addEmployeeModal').modal('hide');
                        $('#quickAddEmployeeForm')[0].reset();
                        
                        // Show success message
                        showToast('Employee added successfully!', 'success');
                    } else {
                        showToast(response.message || 'Error adding employee', 'error');
                    }
                },
                error: function(xhr) {
                    showToast('Error adding employee. Please try again.', 'error');
                },
                complete: function() {
                    $('#saveEmployeeBtn').prop('disabled', false).html('<i class="fas fa-save me-1"></i> Save Employee');
                }
            });
        });

        // Submit Quick Add Student
        $('#quickAddStudentForm').on('submit', function(e) {
            e.preventDefault();
            var formData = $(this).serialize();
            
            $.ajax({
                url: 'ajax/quick-add-student.php',
                method: 'POST',
                data: formData,
                dataType: 'json',
                beforeSend: function() {
                    $('#saveStudentBtn').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');
                },
                success: function(response) {
                    if (response.success) {
                        // Add new option to student dropdown
                        var displayName = response.full_name + ' (' + response.student_id + ') - ' + (response.program_name || 'N/A');
                        var newOption = new Option(displayName, response.id, true, true);
                        $('#student_id').append(newOption).trigger('change');
                        
                        // Close modal and reset form
                        $('#addStudentModal').modal('hide');
                        $('#quickAddStudentForm')[0].reset();
                        
                        // Show success message
                        showToast('Student added successfully!', 'success');
                    } else {
                        showToast(response.message || 'Error adding student', 'error');
                    }
                },
                error: function(xhr) {
                    showToast('Error adding student. Please try again.', 'error');
                },
                complete: function() {
                    $('#saveStudentBtn').prop('disabled', false).html('<i class="fas fa-save me-1"></i> Save Student');
                }
            });
        });
    });

    function applyFilters() {
        var status = $('#statusFilter').val();
        var dateFrom = $('#dateFrom').val();
        var dateTo = $('#dateTo').val();
        
        var url = '?status=' + status;
        if (dateFrom) url += '&date_from=' + dateFrom;
        if (dateTo) url += '&date_to=' + dateTo;
        
        window.location.href = url;
    }

    function showToast(message, type) {
        var bgClass = type === 'success' ? 'bg-success' : 'bg-danger';
        var toastHtml = '<div class="toast ' + bgClass + ' text-white" role="alert" style="position: fixed; top: 20px; right: 20px; z-index: 9999;">' +
            '<div class="d-flex">' +
            '<div class="toast-body">' + message + '</div>' +
            '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>' +
            '</div></div>';
        var toastElement = $(toastHtml);
        $('body').append(toastElement);
        var toast = new bootstrap.Toast(toastElement[0], { delay: 3000 });
        toast.show();
        toastElement.on('hidden.bs.toast', function() {
            $(this).remove();
        });
    }
}
</script>

<!-- Quick Add Employee Modal -->
<div class="modal fade" id="addEmployeeModal" tabindex="-1" aria-labelledby="addEmployeeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="addEmployeeModalLabel"><i class="fas fa-user-plus me-2"></i>Quick Add Employee</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="quickAddEmployeeForm">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">First Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="first_name" id="quickEmployeeFirstName" required placeholder="First name">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Middle Name</label>
                            <input type="text" class="form-control" name="middle_name" placeholder="Middle name">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Last Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="last_name" required placeholder="Last name">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" name="email" required placeholder="Enter email address">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control" name="phone" required placeholder="Enter phone number">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Position</label>
                            <select name="position_id" id="quickEmployeePosition" class="form-select modal-select2">
                                <option value="">-- Select Position --</option>
                                <?php
                                $positions = $pdo->query("SELECT id, position_name FROM positions WHERE is_active = 1 ORDER BY position_name")->fetchAll();
                                foreach ($positions as $pos):
                                ?>
                                <option value="<?= $pos['id'] ?>"><?= htmlspecialchars($pos['position_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Department</label>
                            <select name="department_id" id="quickEmployeeDepartment" class="form-select modal-select2">
                                <option value="">-- Select Department --</option>
                                <?php
                                $depts = $pdo->query("SELECT id, name FROM departments WHERE status = 'active' ORDER BY name")->fetchAll();
                                foreach ($depts as $dept):
                                ?>
                                <option value="<?= $dept['id'] ?>"><?= htmlspecialchars($dept['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Hire Date</label>
                            <input type="date" class="form-control" name="hire_date" value="<?= date('Y-m-d') ?>">
                        </div>
                    </div>
                    <div class="alert alert-info mb-0">
                        <i class="fas fa-info-circle me-1"></i>
                        This is a quick add form. For complete employee details, please use the full <a href="<?= url('hr/employees/add.php') ?>" target="_blank">employee registration form</a>.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="fas fa-times me-1"></i>Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveEmployeeBtn"><i class="fas fa-save me-1"></i>Save Employee</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Quick Add Student Modal -->
<div class="modal fade" id="addStudentModal" tabindex="-1" aria-labelledby="addStudentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="addStudentModalLabel"><i class="fas fa-user-graduate me-2"></i>Quick Add Student</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="quickAddStudentForm">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">First Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="first_name" id="quickStudentFirstName" required placeholder="First name">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Middle Name</label>
                            <input type="text" class="form-control" name="middle_name" placeholder="Middle name">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Last Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="last_name" required placeholder="Last name">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" name="email" required placeholder="Enter email address">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control" name="phone" required placeholder="Enter phone number">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Program <span class="text-danger">*</span></label>
                            <select name="program_id" id="quickStudentProgram" class="form-select modal-select2" required>
                                <option value="">-- Select Program --</option>
                                <?php
                                $programs = $pdo->query("SELECT id, program_name FROM academic_programs WHERE is_active = 1 ORDER BY program_name")->fetchAll();
                                foreach ($programs as $prog):
                                ?>
                                <option value="<?= $prog['id'] ?>"><?= htmlspecialchars($prog['program_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Batch</label>
                            <select name="batch_id" id="quickStudentBatch" class="form-select modal-select2">
                                <option value="">-- Select Batch --</option>
                                <?php
                                $batches = $pdo->query("SELECT id, batch_name FROM academic_batches WHERE is_active = 1 ORDER BY batch_name DESC")->fetchAll();
                                foreach ($batches as $batch):
                                ?>
                                <option value="<?= $batch['id'] ?>"><?= htmlspecialchars($batch['batch_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if(empty($batches)): ?>
                            <small class="text-muted">No batches available. <a href="<?= url('academics/batches.php') ?>" target="_blank">Add batches</a></small>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Gender <span class="text-danger">*</span></label>
                            <select name="gender" class="form-select" required>
                                <option value="">-- Select Gender --</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Enrollment Date</label>
                            <input type="date" class="form-control" name="enrollment_date" value="<?= date('Y-m-d') ?>">
                        </div>
                    </div>
                    <div class="alert alert-info mb-0">
                        <i class="fas fa-info-circle me-1"></i>
                        This is a quick add form. For complete student details, please use the full <a href="<?= url('academics/student-form.php') ?>" target="_blank">student registration form</a>.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="fas fa-times me-1"></i>Cancel</button>
                    <button type="submit" class="btn btn-success" id="saveStudentBtn"><i class="fas fa-save me-1"></i>Save Student</button>
                </div>
            </form>
        </div>
    </div>
</div>
