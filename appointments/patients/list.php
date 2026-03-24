<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/settings_helper.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

// Ensure user_id is set for permissions system
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1; // Default admin user
}

$pageTitle = "Patient Directory";
$error_message = '';
$success_message = '';

// Pagination and filtering
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = (int)getSetting('records_per_page', 20);
$offset = ($page - 1) * $limit;

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$blood_group_filter = isset($_GET['blood_group']) ? $_GET['blood_group'] : '';

try {
    $pdo = getDatabaseConnection();
    
    // Build WHERE clause
    $where_conditions = [];
    $params = [];
    
    if ($search !== '') {
        $where_conditions[] = "(p.full_name LIKE ? OR p.phone LIKE ? OR p.email LIKE ? OR p.patient_id LIKE ?)";
        $search_param = "%$search%";
        $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
    }
    
    if ($status_filter !== '') {
        $where_conditions[] = "p.status = ?";
        $params[] = $status_filter;
    }
    
    if ($blood_group_filter !== '') {
        $where_conditions[] = "p.blood_group = ?";
        $params[] = $blood_group_filter;
    }
    
    $where_clause = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
    
    // Get total count for pagination
    $count_sql = "SELECT COUNT(*) FROM patients p $where_clause";
    $stmt = $pdo->prepare($count_sql);
    $stmt->execute($params);
    $total_patients = $stmt->fetchColumn();
    $total_pages = ceil($total_patients / $limit);
    
    // Fetch patients
    $sql = "
        SELECT p.*, 
               COUNT(a.id) as total_appointments,
               MAX(CONCAT(a.appointment_date, ' ', a.appointment_time)) as last_appointment_datetime
        FROM patients p
        LEFT JOIN appointments a ON p.id = a.patient_id
        $where_clause
        GROUP BY p.id
        ORDER BY p.created_at DESC
        LIMIT $limit OFFSET $offset
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $patients = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Error in patient list: " . $e->getMessage());
    $error_message = "Database error: " . $e->getMessage();
    $patients = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <title><?php echo $pageTitle; ?> - <?php echo APP_NAME; ?></title>
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/x-icon" />

    <!-- Fonts and icons -->
    <script src="<?php echo asset('js/plugin/webfont/webfont.min.js'); ?>"></script>
    <script>
        WebFont.load({
            google: { families: ["Public Sans:300,400,500,600,700"] },
            custom: {
                families: ["Font Awesome 5 Solid", "Font Awesome 5 Regular", "Font Awesome 5 Brands", "simple-line-icons"],
                urls: ["<?php echo asset('css/fonts.min.css'); ?>"],
            },
            active: function () {
                sessionStorage.fonts = true;
            },
        });
    </script>

    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    
    <!-- Select2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
    
    <style>
        .patient-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border-left: 4px solid #007bff;
        }
        .patient-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .status-badge {
            padding: 0.4rem 0.8rem;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .status-active { background: #e8f5e8; color: #2e7d32; }
        .status-inactive { background: #fff3e0; color: #ef6c00; }
        .status-deceased { background: #ffebee; color: #c62828; }
        .status-transferred { background: #e3f2fd; color: #1976d2; }
        .search-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
        }
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            text-align: center;
            transition: transform 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        /* Custom Dropdown Styles */
        .dropdown-toggle::after {
            display: none;
        }
        .dropdown-menu {
            min-width: 180px;
            border: 1px solid #e9ecef;
            box-shadow: 0 0.25rem 0.75rem rgba(0, 0, 0, 0.1);
        }
        .dropdown-item {
            padding: 0.5rem 1rem;
            transition: background-color 0.15s ease-in-out;
        }
        .dropdown-item:hover {
            background-color: #f8f9fa;
        }
        .dropdown-item i {
            width: 16px;
            text-align: center;
        }

        /* Modal slot styles */
        .modal-slot-button {
            transition: all 0.3s ease;
        }
        
        .modal-slot-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            background-color: #f8f9fa !important;
        }
        
        .modal-slot-button.selected {
            background-color: #007bff !important;
            color: white !important;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,123,255,0.3);
        }
        
        .appointment-type-section {
            background: #f8f9fa !important;
            border-radius: 8px !important;
        }

        /* Select2 Modal Customization */
        .modal .select2-container {
            z-index: 9999;
        }
        
        .select2-container--open {
            z-index: 9999;
        }
        
        .select2-dropdown {
            z-index: 9999;
        }
        
        .modal .select2-container--bootstrap-5 .select2-selection {
            border: 1px solid #ced4da;
            border-radius: 0.375rem;
            min-height: calc(1.5em + 0.75rem + 2px);
        }
        
        .modal .select2-container--bootstrap-5 .select2-selection--single {
            height: calc(1.5em + 0.75rem + 2px);
        }
        
        .modal .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered {
            padding: 0.375rem 0.75rem;
            line-height: 1.5;
        }
        
        .modal .select2-container--bootstrap-5 .select2-selection--single .select2-selection__arrow {
            height: calc(1.5em + 0.75rem);
            right: 0.75rem;
        }
        
        .modal .select2-container--bootstrap-5.select2-container--focus .select2-selection,
        .modal .select2-container--bootstrap-5.select2-container--open .select2-selection {
            border-color: #86b7fe;
            outline: 0;
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
        }
    </style>
</head>

<body>
    <div class="wrapper">
        <?php include '../../includes/sidebar.php'; ?>

        <div class="main-panel">
            <?php include '../../includes/navbar.php'; ?>

            <div class="container">
                <div class="page-inner">
                    <!-- Page Header -->
                    <div class="page-header">
                        <h3 class="fw-bold mb-3">
                            <i class="fas fa-users me-2 text-primary"></i><?php echo $pageTitle; ?>
                        </h3>
                        <ul class="breadcrumbs mb-3">
                            <li class="nav-home">
                                <a href="<?php echo url('index.php'); ?>">
                                    <i class="icon-home"></i>
                                </a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="<?php echo url('appointments/index.php'); ?>">Appointments</a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item active">
                                Patient Directory
                            </li>
                        </ul>
                    </div>

                    <?php if ($error_message): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error_message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Search and Filter Section -->
                    <div class="card search-card mb-4">
                        <div class="card-body">
                            <form method="GET" class="row g-3 align-items-end">
                                <div class="col-md-4">
                                    <label for="search" class="form-label text-white">Search Patients</label>
                                    <input type="text" class="form-control" id="search" name="search" 
                                           value="<?php echo htmlspecialchars($search); ?>" 
                                           placeholder="Name, Phone, Email, or Patient ID">
                                </div>
                                <div class="col-md-3">
                                    <label for="status" class="form-label text-white">Status</label>
                                    <select class="form-select" id="status" name="status">
                                        <option value="">All Status</option>
                                        <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                                        <option value="inactive" <?php echo $status_filter == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                        <option value="deceased" <?php echo $status_filter == 'deceased' ? 'selected' : ''; ?>>Deceased</option>
                                        <option value="transferred" <?php echo $status_filter == 'transferred' ? 'selected' : ''; ?>>Transferred</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label for="blood_group" class="form-label text-white">Blood Group</label>
                                    <select class="form-select" id="blood_group" name="blood_group">
                                        <option value="">All Blood Groups</option>
                                        <option value="A+" <?php echo $blood_group_filter == 'A+' ? 'selected' : ''; ?>>A+</option>
                                        <option value="A-" <?php echo $blood_group_filter == 'A-' ? 'selected' : ''; ?>>A-</option>
                                        <option value="B+" <?php echo $blood_group_filter == 'B+' ? 'selected' : ''; ?>>B+</option>
                                        <option value="B-" <?php echo $blood_group_filter == 'B-' ? 'selected' : ''; ?>>B-</option>
                                        <option value="AB+" <?php echo $blood_group_filter == 'AB+' ? 'selected' : ''; ?>>AB+</option>
                                        <option value="AB-" <?php echo $blood_group_filter == 'AB-' ? 'selected' : ''; ?>>AB-</option>
                                        <option value="O+" <?php echo $blood_group_filter == 'O+' ? 'selected' : ''; ?>>O+</option>
                                        <option value="O-" <?php echo $blood_group_filter == 'O-' ? 'selected' : ''; ?>>O-</option>
                                        <option value="Unknown" <?php echo $blood_group_filter == 'Unknown' ? 'selected' : ''; ?>>Unknown</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn btn-light me-2">
                                        <i class="fas fa-search me-1"></i>Search
                                    </button>
                                    <a href="list.php" class="btn btn-outline-light">
                                        <i class="fas fa-times"></i>
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Patients List -->
                    <div class="card">
                        <div class="card-header">
                            <div class="d-flex align-items-center">
                                <h4 class="card-title">Patient Directory</h4>
                                <a href="add.php" class="btn btn-primary btn-round ms-auto">
                                    <i class="fas fa-plus me-1"></i>Add New Patient
                                </a>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php if (empty($patients)): ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-user-friends fa-4x text-muted mb-3"></i>
                                    <h5 class="text-muted">No patients found</h5>
                                    <?php if ($search || $status_filter || $blood_group_filter): ?>
                                        <p class="text-muted">Try adjusting your search criteria or <a href="list.php">view all patients</a>.</p>
                                    <?php else: ?>
                                        <p class="text-muted">Start by registering your first patient.</p>
                                        <a href="add.php" class="btn btn-primary">
                                            <i class="fas fa-user-plus me-2"></i>Register First Patient
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Patient ID</th>
                                                <th>Patient Details</th>
                                                <th>Contact</th>
                                                <th>Last Visit</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($patients as $patient): ?>
                                                <tr class="patient-card">
                                                    <td>
                                                        <strong class="text-primary"><?php echo htmlspecialchars($patient['patient_id']); ?></strong>
                                                        <br><small class="text-muted">Reg: <?php echo date('M d, Y', strtotime($patient['registration_date'])); ?></small>
                                                    </td>
                                                    <td>
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($patient['full_name']); ?></strong>
                                                            <br><small class="text-muted">
                                                                <?php echo ucfirst($patient['gender']); ?>, 
                                                                <?php echo date('Y') - date('Y', strtotime($patient['date_of_birth'])); ?> years
                                                            </small>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <div>
                                                            <i class="fas fa-phone text-primary"></i> <?php echo htmlspecialchars($patient['phone']); ?>
                                                            <?php if ($patient['email']): ?>
                                                                <br><i class="fas fa-envelope text-muted"></i> <?php echo htmlspecialchars($patient['email']); ?>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                    <td class="text-center">
                                                        <?php if ($patient['last_appointment_datetime']): ?>
                                                            <div>
                                                                <strong class="text-success"><?php echo date('M d, Y', strtotime($patient['last_appointment_datetime'])); ?></strong>
                                                                <br><small class="text-muted"><?php echo date('g:i A', strtotime($patient['last_appointment_datetime'])); ?></small>
                                                            </div>
                                                        <?php else: ?>
                                                            <div>
                                                                <small class="text-muted">No visits yet</small>
                                                                <br><button type="button" class="btn btn-sm btn-outline-primary mt-1 book-appointment-btn" 
                                                                        data-patient-id="<?php echo $patient['id']; ?>" 
                                                                        data-patient-name="<?php echo htmlspecialchars($patient['full_name']); ?>">
                                                                    <i class="fas fa-calendar-plus"></i> Book First
                                                                </button>
                                                            </div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <div class="dropdown">
                                                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="border: none; background: transparent;">
                                                                <i class="fas fa-ellipsis-v"></i>
                                                            </button>
                                                            <ul class="dropdown-menu">
                                                                <li>
                                                                    <a class="dropdown-item" href="view.php?id=<?php echo $patient['id']; ?>">
                                                                        <i class="fas fa-eye text-primary me-2"></i>View Details
                                                                    </a>
                                                                </li>
                                                                <li>
                                                                    <a class="dropdown-item" href="edit.php?id=<?php echo $patient['id']; ?>">
                                                                        <i class="fas fa-edit text-warning me-2"></i>Edit
                                                                    </a>
                                                                </li>
                                                                <li>
                                                                    <button type="button" class="dropdown-item book-appointment-btn" 
                                                                            data-patient-id="<?php echo $patient['id']; ?>"
                                                                            data-patient-name="<?php echo htmlspecialchars($patient['full_name']); ?>">
                                                                        <i class="fas fa-calendar-plus text-success me-2"></i>Book Appointment
                                                                    </button>
                                                                </li>
                                                            </ul>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>

                                <!-- Pagination -->
                                <?php if ($total_pages > 1): ?>
                                    <div class="d-flex justify-content-between align-items-center mt-4">
                                        <div>
                                            <small class="text-muted">
                                                Showing <?php echo (($page - 1) * $limit) + 1; ?> to <?php echo min($page * $limit, $total_patients); ?> 
                                                of <?php echo number_format($total_patients); ?> patients
                                            </small>
                                        </div>
                                        <nav>
                                            <ul class="pagination">
                                                <?php if ($page > 1): ?>
                                                    <li class="page-item">
                                                        <a class="page-link" href="?page=1<?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $status_filter ? '&status=' . urlencode($status_filter) : ''; ?><?php echo $blood_group_filter ? '&blood_group=' . urlencode($blood_group_filter) : ''; ?>">First</a>
                                                    </li>
                                                    <li class="page-item">
                                                        <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $status_filter ? '&status=' . urlencode($status_filter) : ''; ?><?php echo $blood_group_filter ? '&blood_group=' . urlencode($blood_group_filter) : ''; ?>">Previous</a>
                                                    </li>
                                                <?php endif; ?>
                                                
                                                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                                        <a class="page-link" href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $status_filter ? '&status=' . urlencode($status_filter) : ''; ?><?php echo $blood_group_filter ? '&blood_group=' . urlencode($blood_group_filter) : ''; ?>"><?php echo $i; ?></a>
                                                    </li>
                                                <?php endfor; ?>
                                                
                                                <?php if ($page < $total_pages): ?>
                                                    <li class="page-item">
                                                        <a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $status_filter ? '&status=' . urlencode($status_filter) : ''; ?><?php echo $blood_group_filter ? '&blood_group=' . urlencode($blood_group_filter) : ''; ?>">Next</a>
                                                    </li>
                                                    <li class="page-item">
                                                        <a class="page-link" href="?page=<?php echo $total_pages; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $status_filter ? '&status=' . urlencode($status_filter) : ''; ?><?php echo $blood_group_filter ? '&blood_group=' . urlencode($blood_group_filter) : ''; ?>">Last</a>
                                                    </li>
                                                <?php endif; ?>
                                            </ul>
                                        </nav>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <?php include '../../includes/footer.php'; ?>
        </div>
    </div>

    <!-- Appointment Booking Modal -->
    <div class="modal fade" id="appointmentModal" tabindex="-1" aria-labelledby="appointmentModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="appointmentModalLabel">
                        <i class="fas fa-calendar-plus me-2"></i>Book Appointment
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="modalBookingForm">
                        <input type="hidden" id="modalPatientId" name="patient_id">
                        
                        <!-- Patient Info Display -->
                        <div class="alert alert-info mb-4">
                            <i class="fas fa-user me-2"></i>
                            <strong>Patient:</strong> <span id="modalPatientName"></span>
                        </div>

                        <div class="row">
                            <!-- Date Selection -->
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">Appointment Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="modalAppointmentDate" name="appointment_date" 
                                       required min="<?php echo date('Y-m-d'); ?>">
                            </div>

                            <!-- Department Selection -->
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">Department <span class="text-danger">*</span></label>
                                <select class="form-select" id="modalDepartmentSelect" name="department_id" 
                                        data-placeholder="Choose Department..." required>
                                    <option value="">Choose Department...</option>
                                    <?php
                                    try {
                                        $dept_stmt = $pdo->query("SELECT id, name FROM departments WHERE status = 'active' AND is_clinical = 1 ORDER BY name");
                                        while ($dept = $dept_stmt->fetch()) {
                                            echo "<option value='{$dept['id']}'>{$dept['name']}</option>";
                                        }
                                    } catch (Exception $e) {
                                        echo "<option value=''>Error loading departments</option>";
                                    }
                                    ?>
                                </select>
                            </div>

                            <!-- Doctor Selection -->
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">Doctor <span class="text-danger">*</span></label>
                                <select class="form-select" id="modalDoctorSelect" name="doctor_id" 
                                        data-placeholder="Select Department First" required disabled>
                                    <option value="">Select Department First</option>
                                </select>
                            </div>
                        </div>

                        <!-- Available Slots Section -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">Available Slots</label>
                            <div id="modalSlotsContainer">
                                <p class="text-muted">Select date, department, and doctor to see available slots</p>
                            </div>
                            <input type="hidden" id="modalSelectedSlotId" name="slot_id">
                            <input type="hidden" id="modalSelectedTypeId" name="appointment_type_id">
                        </div>

                        <!-- Fee Information -->
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h6 class="card-title"><i class="fas fa-calculator me-2"></i>Consultation Fee</h6>
                                        <div id="modalFeeDetails">
                                            <p class="text-muted">Select doctor to see consultation fee</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Payment Method <span class="text-danger">*</span></label>
                                <select class="form-select" id="modalPaymentMethodSelect" name="payment_method_id" required>
                                    <option value="">Select Payment Method</option>
                                    <?php 
                                    try {
                                        $payment_methods_stmt = $pdo->query("SELECT id, name, description FROM payment_methods WHERE is_active = 1 ORDER BY is_default DESC, name");
                                        while ($method = $payment_methods_stmt->fetch()) {
                                            echo "<option value='{$method['id']}'>{$method['name']}";
                                            if ($method['description']) {
                                                echo " - {$method['description']}";
                                            }
                                            echo "</option>";
                                        }
                                    } catch (Exception $e) {
                                        echo "<option value=''>Error loading payment methods</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                        </div>

                        <!-- Notes -->
                        <div class="mb-3">
                            <label class="form-label">Notes/Comments</label>
                            <textarea class="form-control" name="notes" rows="2" 
                                      placeholder="Any special notes or reason for visit..."></textarea>
                        </div>

                        <input type="hidden" name="appointment_fee" id="modalAppointmentFee" value="0">
                        <input type="hidden" name="action" value="book_appointment">
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="modalBookAppointmentBtn" disabled>
                        <i class="fas fa-calendar-check me-2"></i>Book Appointment
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Select2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <!-- Additional JS after footer -->
    <script>
        $(document).ready(function() {
            // Initialize tooltips
            $('[data-bs-toggle="tooltip"]').tooltip();
            
            // Initialize Select2 for department and doctor dropdowns with modal support
            function initializeSelect2() {
                $('#modalDepartmentSelect').select2({
                    theme: 'bootstrap-5',
                    width: '100%',
                    minimumResultsForSearch: 0,
                    placeholder: 'Choose Department...',
                    allowClear: true,
                    dropdownParent: $('#appointmentModal')
                });
                
                $('#modalDoctorSelect').select2({
                    theme: 'bootstrap-5',
                    width: '100%',
                    minimumResultsForSearch: -1,
                    placeholder: 'Select Department First',
                    dropdownParent: $('#appointmentModal')
                });
            }
            
            // Initialize Select2 on page load
            initializeSelect2();
            
            // Auto-submit search form on enter
            $('#search').on('keypress', function(e) {
                if (e.which == 13) {
                    $(this).closest('form').submit();
                }
            });

            // Book Appointment Modal Trigger
            $('.book-appointment-btn').on('click', function() {
                const patientId = $(this).data('patient-id');
                const patientName = $(this).data('patient-name');
                
                $('#modalPatientId').val(patientId);
                $('#modalPatientName').text(patientName);
                
                // Reset form
                $('#modalBookingForm')[0].reset();
                $('#modalPatientId').val(patientId); // Restore patient ID after reset
                
                // Reset and reinitialize Select2 dropdowns
                $('#modalDepartmentSelect').val(null).trigger('change');
                $('#modalDoctorSelect').empty().append('<option value="">Select Department First</option>').prop('disabled', true);
                
                // Destroy and reinitialize Select2
                $('#modalDepartmentSelect, #modalDoctorSelect').select2('destroy');
                initializeSelect2();
                
                $('#modalSlotsContainer').html('<p class="text-muted">Select date, department, and doctor to see available slots</p>');
                $('#modalFeeDetails').html('<p class="text-muted">Select doctor to see consultation fee</p>');
                $('#modalBookAppointmentBtn').prop('disabled', true);
                
                $('#appointmentModal').modal('show');
            });

            // Department Selection - Load Doctors
            $('#modalDepartmentSelect').on('change', function() {
                const deptId = $(this).val();
                const doctorSelect = $('#modalDoctorSelect');
                
                if (deptId) {
                    // Clear current selection and show loading
                    doctorSelect.empty().append('<option value="">Loading doctors...</option>');
                    doctorSelect.prop('disabled', true);
                    
                    // Reinitialize Select2 for loading state
                    doctorSelect.select2('destroy').select2({
                        theme: 'bootstrap-5',
                        width: '100%',
                        minimumResultsForSearch: -1,
                        placeholder: 'Loading doctors...',
                        dropdownParent: $('#appointmentModal')
                    });
                    
                    $.get('../book.php?ajax=get_doctors_by_department&department_id=' + deptId)
                        .done(function(data) {
                            if (data.success && data.doctors && data.doctors.length > 0) {
                                let html = '<option value="">Select Doctor...</option>';
                                data.doctors.forEach(function(doctor) {
                                    const doctorName = `Dr. ${doctor.first_name} ${doctor.last_name}`;
                                    const specialization = doctor.medical_specialization ? ` - ${doctor.medical_specialization}` : '';
                                    html += `<option value="${doctor.id}">${doctorName}${specialization}</option>`;
                                });
                                doctorSelect.html(html).prop('disabled', false);
                                
                                // Reinitialize Select2 with search enabled
                                doctorSelect.select2('destroy').select2({
                                    theme: 'bootstrap-5',
                                    width: '100%',
                                    minimumResultsForSearch: 0,
                                    placeholder: 'Select Doctor...',
                                    allowClear: true,
                                    dropdownParent: $('#appointmentModal')
                                });
                            } else {
                                doctorSelect.html('<option value="">No doctors available</option>').prop('disabled', true);
                                doctorSelect.select2('destroy').select2({
                                    theme: 'bootstrap-5',
                                    width: '100%',
                                    minimumResultsForSearch: -1,
                                    placeholder: 'No doctors available',
                                    dropdownParent: $('#appointmentModal')
                                });
                            }
                        })
                        .fail(function() {
                            doctorSelect.html('<option value="">Error loading doctors</option>').prop('disabled', true);
                            doctorSelect.select2('destroy').select2({
                                theme: 'bootstrap-5',
                                width: '100%',
                                minimumResultsForSearch: -1,
                                placeholder: 'Error loading doctors',
                                dropdownParent: $('#appointmentModal')
                            });
                        });
                } else {
                    doctorSelect.empty().append('<option value="">Select Department First</option>');
                    doctorSelect.prop('disabled', true);
                    doctorSelect.select2('destroy').select2({
                        theme: 'bootstrap-5',
                        width: '100%',
                        minimumResultsForSearch: -1,
                        placeholder: 'Select Department First',
                        dropdownParent: $('#appointmentModal')
                    });
                }
            });

            // Doctor Selection - Load Slots and Fees
            $('#modalDoctorSelect').on('change', function() {
                const doctorId = $(this).val();
                if (doctorId) {
                    loadModalDoctorSlots(doctorId);
                    loadModalDoctorFees(doctorId);
                }
            });

            // Date Change - Reload Slots
            $('#modalAppointmentDate').on('change', function() {
                const doctorId = $('#modalDoctorSelect').val();
                if (doctorId) {
                    loadModalDoctorSlots(doctorId);
                }
            });

            function loadModalDoctorSlots(doctorId) {
                const appointmentDate = $('#modalAppointmentDate').val();
                const container = $('#modalSlotsContainer');
                
                if (!appointmentDate) {
                    container.html('<p class="text-muted">Please select an appointment date first.</p>');
                    return;
                }
                
                container.html('<p class="text-muted">Loading available appointment slots...</p>');
                
                $.get(`../book.php?ajax=get_doctor_slots_by_type&doctor_id=${doctorId}&appointment_date=${appointmentDate}`)
                    .done(function(data) {
                        if (data.success && data.slot_groups && data.slot_groups.length > 0) {
                            let html = `
                                <div class="mb-3">
                                    <h6 class="text-primary">
                                        <i class="fas fa-user-md"></i> Dr. ${data.doctor_name}
                                        <small class="text-muted">(${data.department_name})</small>
                                    </h6>
                                </div>
                            `;
                            
                            data.slot_groups.forEach(function(group) {
                                html += `
                                    <div class="appointment-type-section mb-3 p-3" style="background: #f8f9fa; border-radius: 8px;">
                                        <div class="d-flex align-items-center mb-3">
                                            <div class="me-3">
                                                <i class="${group.icon || 'fas fa-stethoscope'}" style="color: ${group.color_code || '#007bff'}; font-size: 1.2rem;"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <h6 class="mb-0 fw-bold">${group.type_name}</h6>
                                            </div>
                                            <div>
                                                <span class="badge" style="background-color: ${group.color_code || '#007bff'};">
                                                    ${group.slots.length} available
                                                </span>
                                            </div>
                                        </div>
                                        <div class="row">
                                `;
                                
                                group.slots.forEach(function(slot) {
                                    html += `
                                        <div class="col-md-3 col-6 mb-2">
                                            <div class="slot-item slot-available modal-slot-button p-2 text-center border rounded" 
                                                 data-slot-id="${slot.id}" 
                                                 data-type-id="${group.type_id}"
                                                 data-slot-number="${slot.slot_number}"
                                                 style="cursor: pointer; border-left: 3px solid ${group.color_code || '#007bff'} !important;">
                                                <div class="fw-bold">Queue #${slot.slot_number}</div>
                                                <small class="text-muted">${group.type_name}</small>
                                                <div class="mt-1">
                                                    <span class="badge badge-sm bg-success">Available</span>
                                                </div>
                                            </div>
                                        </div>
                                    `;
                                });
                                
                                html += `
                                        </div>
                                    </div>
                                `;
                            });
                            
                            container.html(html);
                        } else {
                            container.html(`
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle"></i>
                                    <strong>No available slots</strong><br>
                                    <small>Dr. ${data.doctor_name || 'This doctor'} has no available appointment slots for the selected date.</small>
                                </div>
                            `);
                        }
                    })
                    .fail(function() {
                        container.html(`
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle"></i>
                                <strong>Error loading appointment slots</strong>
                            </div>
                        `);
                    });
            }

            function loadModalDoctorFees(doctorId) {
                $.get('../book.php?ajax=get_doctor_fees&doctor_id=' + doctorId + '&appointment_type=consultation')
                    .done(function(data) {
                        if (data.success) {
                            let feeHtml = `
                                <div class="row">
                                    <div class="col-12">
                                        <h6 class="mb-2">Dr. ${data.doctor.name}</h6>
                                        ${data.doctor.medical_specialization ? 
                                            '<small class="text-muted">' + data.doctor.medical_specialization + '</small><br>' : ''}
                                    </div>
                                </div>
                                <hr>
                                <div class="row">
                                    <div class="col-6">
                                        <strong>Consultation Fee:</strong>
                                    </div>
                                    <div class="col-6 text-end">
                                        <span class="h5 text-primary">${data.currency_symbol} ${data.selected_fee}</span>
                                    </div>
                                </div>
                                <small class="text-muted">
                                    Other fees: Follow-up ${data.currency_symbol}${data.fees.followup}, 
                                    Emergency ${data.currency_symbol}${data.fees.emergency}
                                </small>
                            `;
                            
                            $('#modalFeeDetails').html(feeHtml);
                            $('#modalAppointmentFee').val(data.selected_fee);
                        } else {
                            $('#modalFeeDetails').html('<p class="text-danger">Error loading fee information</p>');
                        }
                    })
                    .fail(function() {
                        $('#modalFeeDetails').html('<p class="text-danger">Error loading fees</p>');
                    });
            }

            // Modal Slot Selection
            $(document).on('click', '.modal-slot-button', function() {
                $('.modal-slot-button').removeClass('selected').css('background', '').css('color', '');
                $(this).addClass('selected').css({
                    'background': '#007bff',
                    'color': 'white'
                });
                
                const slotId = $(this).data('slot-id');
                const typeId = $(this).data('type-id');
                
                $('#modalSelectedSlotId').val(slotId);
                $('#modalSelectedTypeId').val(typeId);
                
                validateModalForm();
            });

            // Form validation
            $('#modalPaymentMethodSelect').on('change', validateModalForm);
            
            function validateModalForm() {
                const isValid = $('#modalPatientId').val() && 
                               $('#modalAppointmentDate').val() && 
                               $('#modalDepartmentSelect').val() && 
                               $('#modalDoctorSelect').val() && 
                               $('#modalSelectedSlotId').val() && 
                               $('#modalPaymentMethodSelect').val();
                
                $('#modalBookAppointmentBtn').prop('disabled', !isValid);
            }

            // Modal Form Submission
            $('#modalBookAppointmentBtn').on('click', function() {
                if (confirm('Are you sure you want to book this appointment?')) {
                    const formData = $('#modalBookingForm').serialize();
                    
                    $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Booking...');
                    
                    $.ajax({
                        url: '../book.php',
                        type: 'POST',
                        data: formData,
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                alert('Appointment booked successfully! Redirecting to appointment slip...');
                                $('#appointmentModal').modal('hide');
                                // Redirect to appointment slip page with appointment ID
                                const baseUrl = '<?php echo rtrim(BASE_URL, '/'); ?>';
                                window.location.href = baseUrl + '/appointments/' + response.redirect_url;
                            } else {
                                alert('Error: ' + (response.message || 'Booking failed'));
                                $('#modalBookAppointmentBtn').prop('disabled', false)
                                    .html('<i class="fas fa-calendar-check me-2"></i>Book Appointment');
                            }
                        },
                        error: function(xhr, status, error) {
                            // Handle both JSON and non-JSON responses
                            let responseText = xhr.responseText;
                            
                            // Check if response contains success indicators (for backward compatibility)
                            if (responseText.includes('successfully') || responseText.includes('confirmation.php')) {
                                alert('Appointment booked successfully! Redirecting to appointment slip...');
                                $('#appointmentModal').modal('hide');
                                // Fallback redirect without specific appointment ID
                                const baseUrl = '<?php echo rtrim(BASE_URL, '/'); ?>';
                                window.location.href = baseUrl + '/appointments/appointment_slip.php';
                            } else {
                                console.error('AJAX Error:', status, error);
                                console.error('Response:', responseText);
                                alert('Error booking appointment. Please try again.');
                                $('#modalBookAppointmentBtn').prop('disabled', false)
                                    .html('<i class="fas fa-calendar-check me-2"></i>Book Appointment');
                            }
                        }
                    });
                }
            });
        });
    </script>
</body>
</html>
