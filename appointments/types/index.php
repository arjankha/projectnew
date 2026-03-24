<?php
session_start();
require_once '../../config/config.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

// Ensure user_id is set for permissions system
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1; // Default admin user
}

$pageTitle = "Appointment Types Management";
$error_message = '';
$success_message = '';

// Function to validate hex color code
function validateHexColor($color) {
    // Remove # if present
    $color = ltrim($color, '#');
    
    // Check if it's a valid 6-digit hex color
    if (strlen($color) == 6 && ctype_xdigit($color)) {
        return '#' . strtoupper($color);
    }
    
    // Check if it's a valid 3-digit hex color
    if (strlen($color) == 3 && ctype_xdigit($color)) {
        // Convert 3-digit to 6-digit (e.g., F0A -> FF00AA)
        return '#' . strtoupper($color[0] . $color[0] . $color[1] . $color[1] . $color[2] . $color[2]);
    }
    
    return false;
}

try {
    $pdo = getDatabaseConnection();
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        if ($_POST['action'] === 'create_type') {
            $name = trim($_POST['name']);
            $code = trim($_POST['code']);
            $description = trim($_POST['description']);
            $color = trim($_POST['color_hex'] ?? $_POST['color']);
            
            // Validate required fields
            if (empty($name) || empty($code)) {
                $error_message = "Name and code are required.";
            } 
            // Validate hex color
            elseif (!validateHexColor($color)) {
                $error_message = "Please provide a valid hex color code (e.g., #FF0000 or #F00).";
            } else {
                // Normalize color format
                $color = validateHexColor($color);
                
                // Check if code already exists
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointment_types WHERE code = ? AND status = 'active'");
                $stmt->execute([$code]);
                
                if ($stmt->fetchColumn() > 0) {
                    $error_message = "Appointment type code already exists.";
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO appointment_types (name, code, description, color, status, created_by, created_at) 
                        VALUES (?, ?, ?, ?, 'active', ?, NOW())
                    ");
                    
                    if ($stmt->execute([$name, $code, $description, $color, $_SESSION['user_id'] ?? 1])) {
                        $success_message = "Appointment type created successfully!";
                        // Clear form data
                        $_POST = array();
                    } else {
                        $error_message = "Error creating appointment type.";
                    }
                }
            }
        }
        
        elseif ($_POST['action'] === 'update_type') {
            $id = $_POST['type_id'];
            $name = trim($_POST['edit_name']);
            $code = trim($_POST['edit_code']);
            $description = trim($_POST['edit_description']);
            $color = trim($_POST['edit_color_hex'] ?? $_POST['edit_color']);
            
            // Validate required fields
            if (empty($name) || empty($code)) {
                $error_message = "Name and code are required.";
            } 
            // Validate hex color
            elseif (!validateHexColor($color)) {
                $error_message = "Please provide a valid hex color code (e.g., #FF0000 or #F00).";
            } else {
                // Normalize color format
                $color = validateHexColor($color);
                
                // Check if code already exists for other records
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointment_types WHERE code = ? AND id != ? AND status = 'active'");
                $stmt->execute([$code, $id]);
                
                if ($stmt->fetchColumn() > 0) {
                    $error_message = "Appointment type code already exists.";
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE appointment_types 
                        SET name = ?, code = ?, description = ?, color = ?, updated_at = NOW()
                        WHERE id = ? AND status = 'active'
                    ");
                    
                    if ($stmt->execute([$name, $code, $description, $color, $id])) {
                        $success_message = "Appointment type updated successfully!";
                    } else {
                        $error_message = "Error updating appointment type.";
                    }
                }
            }
        }
        
        elseif ($_POST['action'] === 'delete_type') {
            $id = $_POST['type_id'];
            
            // Check if this type is used in any appointments
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE appointment_type_id = ?");
            $stmt->execute([$id]);
            $appointmentCount = $stmt->fetchColumn();
            
            if ($appointmentCount > 0) {
                $error_message = "Cannot delete appointment type. It is being used in $appointmentCount appointment(s).";
            } else {
                // Soft delete - set status to inactive
                $stmt = $pdo->prepare("UPDATE appointment_types SET status = 'inactive', updated_at = NOW() WHERE id = ?");
                
                if ($stmt->execute([$id])) {
                    $success_message = "Appointment type deleted successfully!";
                } else {
                    $error_message = "Error deleting appointment type.";
                }
            }
        }
    }
    
    // Handle AJAX requests for editing
    if (isset($_GET['ajax']) && $_GET['ajax'] === 'get_type' && isset($_GET['id'])) {
        $stmt = $pdo->prepare("SELECT * FROM appointment_types WHERE id = ? AND status = 'active'");
        $stmt->execute([$_GET['id']]);
        $type = $stmt->fetch();
        
        header('Content-Type: application/json');
        echo json_encode($type);
        exit;
    }
    
    // Get existing appointment types
    $stmt = $pdo->query("
        SELECT * FROM appointment_types 
        WHERE status = 'active' 
        ORDER BY name
    ");
    $appointmentTypes = $stmt->fetchAll();
    
} catch (Exception $e) {
    $error_message = "Database error: " . $e->getMessage();
    $appointmentTypes = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <title><?php echo $pageTitle; ?> - <?php echo APP_NAME; ?></title>
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/x-icon" />

    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    
    <style>
        .type-card {
            border-left: 4px solid;
            transition: transform 0.3s ease;
        }
        .type-card:hover {
            transform: translateY(-2px);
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
                            <i class="fas fa-tags me-2 text-primary"></i><?php echo $pageTitle; ?>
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
                                Appointment Types
                            </li>
                        </ul>
                    </div>

                    <?php if ($error_message): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error_message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($success_message): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Create Appointment Type Form -->
                    <div class="card mb-4">
                        <div class="card-header bg-primary text-white">
                            <h4 class="card-title mb-0">
                                <i class="fas fa-plus-circle me-2"></i>Create Appointment Type
                            </h4>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="action" value="create_type">
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="name" class="form-label">Type Name <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="name" name="name" 
                                                   value="<?php echo isset($_POST['name']) && $error_message ? htmlspecialchars($_POST['name']) : ''; ?>" required>
                                            <small class="text-muted">e.g., Consultation, Follow-up, Emergency</small>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="code" class="form-label">Code <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="code" name="code" maxlength="10" 
                                                   value="<?php echo isset($_POST['code']) && $error_message ? htmlspecialchars($_POST['code']) : ''; ?>" required>
                                            <small class="text-muted">Short code (e.g., CONS, FOLL, EMER)</small>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-8">
                                        <div class="form-group">
                                            <label for="description" class="form-label">Description</label>
                                            <textarea class="form-control" id="description" name="description" rows="3"><?php echo isset($_POST['description']) && $error_message ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="color" class="form-label">Color (Hex Code)</label>
                                            <div class="input-group">
                                                <input type="color" class="form-control form-control-color" id="color" name="color" 
                                                       value="<?php echo isset($_POST['color']) && $error_message ? htmlspecialchars($_POST['color']) : '#007bff'; ?>"
                                                       style="width: 60px;">
                                                <input type="text" class="form-control" id="color_hex" name="color_hex" 
                                                       placeholder="#007bff" maxlength="7" pattern="^#[0-9A-Fa-f]{6}$"
                                                       value="<?php echo isset($_POST['color']) && $error_message ? htmlspecialchars($_POST['color']) : '#007bff'; ?>">
                                            </div>
                                            <small class="text-muted">Format: #RRGGBB (e.g., #FF0000 for red)</small>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mt-3">
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save me-2"></i>Create Type
                                        </button>
                                        <button type="reset" class="btn btn-secondary ms-2">
                                            <i class="fas fa-undo me-2"></i>Reset
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Existing Appointment Types -->
                    <div class="card">
                        <div class="card-header">
                            <div class="d-flex align-items-center">
                                <h4 class="card-title">Appointment Types</h4>
                                <div class="ms-auto">
                                    <span class="badge badge-info"><?php echo count($appointmentTypes); ?> Types</span>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php if (empty($appointmentTypes)): ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-tags fa-4x text-muted mb-3"></i>
                                    <h5 class="text-muted">No appointment types found</h5>
                                    <p class="text-muted">Create your first appointment type using the form above.</p>
                                </div>
                            <?php else: ?>
                                <div class="row">
                                    <?php foreach ($appointmentTypes as $type): ?>
                                        <div class="col-md-6 col-lg-4 mb-3">
                                            <div class="card type-card" style="border-left-color: <?php echo htmlspecialchars($type['color']); ?>;">
                                                <div class="card-body">
                                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                                        <h6 class="fw-bold mb-0">
                                                            <?php echo htmlspecialchars($type['name']); ?>
                                                        </h6>
                                                        <div class="d-flex gap-1">
                                                            <span class="badge" style="background-color: <?php echo htmlspecialchars($type['color']); ?>; color: white;">
                                                                <?php echo htmlspecialchars($type['code']); ?>
                                                            </span>
                                                        </div>
                                                    </div>
                                                    
                                                    <?php if ($type['description']): ?>
                                                        <div class="mb-2">
                                                            <small class="text-muted">
                                                                <?php echo htmlspecialchars($type['description']); ?>
                                                            </small>
                                                        </div>
                                                    <?php endif; ?>
                                                    
                                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                                        <small class="text-muted">
                                                            <i class="fas fa-calendar me-1"></i>Slot-based scheduling
                                                        </small>
                                                        <small class="text-muted">
                                                            Created: <?php echo date('M d, Y', strtotime($type['created_at'])); ?>
                                                        </small>
                                                    </div>
                                                    
                                                    <div class="d-flex gap-2 mt-3">
                                                        <button class="btn btn-sm btn-primary edit-type-btn" 
                                                                data-id="<?php echo $type['id']; ?>"
                                                                data-bs-toggle="modal" 
                                                                data-bs-target="#editTypeModal">
                                                            <i class="fas fa-edit"></i> Edit
                                                        </button>
                                                        <button class="btn btn-sm btn-danger delete-type-btn" 
                                                                data-id="<?php echo $type['id']; ?>"
                                                                data-name="<?php echo htmlspecialchars($type['name']); ?>"
                                                                data-bs-toggle="modal" 
                                                                data-bs-target="#deleteTypeModal">
                                                            <i class="fas fa-trash"></i> Delete
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Statistics -->
                    <div class="row mt-4">
                        <div class="col-md-4">
                            <div class="card text-center">
                                <div class="card-body">
                                    <div class="avatar avatar-xl bg-primary mb-3">
                                        <i class="fas fa-tags text-white"></i>
                                    </div>
                                    <h5 class="fw-bold"><?php echo count($appointmentTypes); ?></h5>
                                    <p class="text-muted mb-0">Active Types</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card text-center">
                                <div class="card-body">
                                    <div class="avatar avatar-xl bg-success mb-3">
                                        <i class="fas fa-calendar-check text-white"></i>
                                    </div>
                                    <h5 class="fw-bold">Slot-Based</h5>
                                    <p class="text-muted mb-0">Scheduling System</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card text-center">
                                <div class="card-body">
                                    <div class="avatar avatar-xl bg-info mb-3">
                                        <i class="fas fa-palette text-white"></i>
                                    </div>
                                    <h5 class="fw-bold">
                                        <?php 
                                        $uniqueColors = array_unique(array_column($appointmentTypes, 'color'));
                                        echo count($uniqueColors); 
                                        ?>
                                    </h5>
                                    <p class="text-muted mb-0">Unique Colors</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Edit Type Modal -->
    <div class="modal fade" id="editTypeModal" tabindex="-1" aria-labelledby="editTypeModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" id="editTypeForm">
                    <input type="hidden" name="action" value="update_type">
                    <input type="hidden" name="type_id" id="edit_type_id">
                    
                    <div class="modal-header">
                        <h5 class="modal-title" id="editTypeModalLabel">
                            <i class="fas fa-edit me-2"></i>Edit Appointment Type
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="edit_name" class="form-label">Type Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="edit_name" name="edit_name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="edit_code" class="form-label">Code <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="edit_code" name="edit_code" maxlength="10" required>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-8">
                                <div class="form-group">
                                    <label for="edit_description" class="form-label">Description</label>
                                    <textarea class="form-control" id="edit_description" name="edit_description" rows="3"></textarea>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="edit_color" class="form-label">Color (Hex Code)</label>
                                    <div class="input-group">
                                        <input type="color" class="form-control form-control-color" id="edit_color" name="edit_color" style="width: 60px;">
                                        <input type="text" class="form-control" id="edit_color_hex" name="edit_color_hex" 
                                               placeholder="#007bff" maxlength="7" pattern="^#[0-9A-Fa-f]{6}$">
                                    </div>
                                    <small class="text-muted">Format: #RRGGBB</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-2"></i>Cancel
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Update Type
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Type Modal -->
    <div class="modal fade" id="deleteTypeModal" tabindex="-1" aria-labelledby="deleteTypeModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="delete_type">
                    <input type="hidden" name="type_id" id="delete_type_id">
                    
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title" id="deleteTypeModalLabel">
                            <i class="fas fa-exclamation-triangle me-2"></i>Confirm Delete
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    
                    <div class="modal-body">
                        <div class="text-center">
                            <i class="fas fa-exclamation-triangle fa-4x text-danger mb-3"></i>
                            <h5>Are you sure you want to delete this appointment type?</h5>
                            <p class="text-muted">
                                Type: <strong id="delete_type_name"></strong><br>
                                This action cannot be undone.
                            </p>
                            
                            <div class="alert alert-warning" role="alert">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>Note:</strong> If this type is currently used in any appointments, deletion will be prevented.
                            </div>
                        </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-2"></i>Cancel
                        </button>
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-trash me-2"></i>Delete Type
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Core JS Files -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>
    
    <script>
        // Auto-generate code from name
        $('#name').on('input', function() {
            var name = $(this).val();
            var code = name.toUpperCase()
                          .replace(/[^A-Z0-9\s]/g, '')
                          .split(' ')
                          .map(word => word.substring(0, 4))
                          .join('')
                          .substring(0, 10);
            $('#code').val(code);
        });
        
        // Synchronize color picker and hex input for create form
        $('#color').on('change', function() {
            $('#color_hex').val($(this).val().toUpperCase());
        });
        
        $('#color_hex').on('input', function() {
            var hex = $(this).val();
            if (validateHexColor(hex)) {
                $('#color').val(hex);
                $(this).removeClass('is-invalid');
            } else {
                $(this).addClass('is-invalid');
            }
        });
        
        // Synchronize color picker and hex input for edit form
        $(document).on('change', '#edit_color', function() {
            $('#edit_color_hex').val($(this).val().toUpperCase());
        });
        
        $(document).on('input', '#edit_color_hex', function() {
            var hex = $(this).val();
            if (validateHexColor(hex)) {
                $('#edit_color').val(hex);
                $(this).removeClass('is-invalid');
            } else {
                $(this).addClass('is-invalid');
            }
        });
        
        // Hex color validation function
        function validateHexColor(color) {
            var hex = color.replace('#', '');
            return /^[0-9A-Fa-f]{6}$/.test(hex) || /^[0-9A-Fa-f]{3}$/.test(hex);
        }
        
        // Handle edit button click
        $('.edit-type-btn').on('click', function() {
            var typeId = $(this).data('id');
            
            // Show loading state
            $('#editTypeModal .modal-body').html('<div class="text-center"><i class="fas fa-spinner fa-spin fa-2x"></i><p class="mt-2">Loading...</p></div>');
            
            // Fetch type data via AJAX
            $.get('?ajax=get_type&id=' + typeId, function(data) {
                // Restore modal content and populate form
                $('#editTypeModal .modal-body').html(`
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="edit_name" class="form-label">Type Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="edit_name" name="edit_name" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="edit_code" class="form-label">Code <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="edit_code" name="edit_code" maxlength="10" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label for="edit_description" class="form-label">Description</label>
                                <textarea class="form-control" id="edit_description" name="edit_description" rows="3"></textarea>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="edit_color" class="form-label">Color (Hex Code)</label>
                                <div class="input-group">
                                    <input type="color" class="form-control form-control-color" id="edit_color" name="edit_color" style="width: 60px;">
                                    <input type="text" class="form-control" id="edit_color_hex" name="edit_color_hex" 
                                           placeholder="#007bff" maxlength="7" pattern="^#[0-9A-Fa-f]{6}$">
                                </div>
                                <small class="text-muted">Format: #RRGGBB</small>
                            </div>
                        </div>
                    </div>
                `);
                
                // Populate form fields
                $('#edit_type_id').val(data.id);
                $('#edit_name').val(data.name);
                $('#edit_code').val(data.code);
                $('#edit_description').val(data.description || '');
                $('#edit_color').val(data.color);
                $('#edit_color_hex').val(data.color.toUpperCase());
            }).fail(function() {
                $('#editTypeModal .modal-body').html('<div class="alert alert-danger">Error loading appointment type data.</div>');
            });
        });
        
        // Handle delete button click
        $('.delete-type-btn').on('click', function() {
            var typeId = $(this).data('id');
            var typeName = $(this).data('name');
            
            $('#delete_type_id').val(typeId);
            $('#delete_type_name').text(typeName);
        });
        
        // Clear form when create modal is closed
        $('#createTypeModal').on('hidden.bs.modal', function() {
            $(this).find('form')[0].reset();
        });
        
        // Form validation
        $('#editTypeForm').on('submit', function(e) {
            var name = $('#edit_name').val().trim();
            var code = $('#edit_code').val().trim();
            var colorHex = $('#edit_color_hex').val().trim();
            
            if (!name || !code) {
                e.preventDefault();
                alert('Name and code are required fields.');
                return false;
            }
            
            if (!validateHexColor(colorHex)) {
                e.preventDefault();
                alert('Please provide a valid hex color code (e.g., #FF0000).');
                return false;
            }
            
            // Set the actual color value to the hex input value
            $('#edit_color').val(colorHex);
        });
        
        // Create form validation
        $('form').on('submit', function(e) {
            if ($(this).find('input[name="action"]').val() === 'create_type') {
                var colorHex = $('#color_hex').val().trim();
                
                if (!validateHexColor(colorHex)) {
                    e.preventDefault();
                    alert('Please provide a valid hex color code (e.g., #FF0000).');
                    return false;
                }
                
                // Set the actual color value to the hex input value
                $('#color').val(colorHex);
            }
        });
    </script>
</body>
</html>
