<?php
session_start();
require_once '../../config/config.php';

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = getDatabaseConnection();
        
        // Get form data
        $equipment_id = $_POST['equipment_id'] ?? '';
        $calibration_date = $_POST['calibration_date'] ?? '';
        $due_date = $_POST['due_date'] ?? '';
        $certificate_number = $_POST['certificate_number'] ?? '';
        $calibration_company = $_POST['calibration_company'] ?? '';
        $contact_person = $_POST['contact_person'] ?? '';
        $contact_person_mobile = $_POST['contact_person_mobile'] ?? '';
        $engineer_mobile = $_POST['engineer_mobile'] ?? '';
        $traceability_certificate_number = $_POST['traceability_certificate_number'] ?? '';
        
        // Get user_id from session
        $user_id = $_SESSION['user_id'] ?? null;
        
        // Validate required fields
        if (empty($equipment_id) || empty($calibration_date) || empty($due_date)) {
            throw new Exception('Please fill in all required fields.');
        }
        
        // Handle file upload for calibration certificate
        $certificate_file = null;
        if (isset($_FILES['calibration_certificate']) && $_FILES['calibration_certificate']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../../uploads/calibrations/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            // Validate file type
            $allowed_types = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];
            $file_extension = strtolower(pathinfo($_FILES['calibration_certificate']['name'], PATHINFO_EXTENSION));
            
            if (!in_array($file_extension, $allowed_types)) {
                throw new Exception('Invalid file type. Allowed: PDF, JPG, PNG, DOC, DOCX');
            }
            
            // Validate file size (max 5MB)
            if ($_FILES['calibration_certificate']['size'] > 5 * 1024 * 1024) {
                throw new Exception('File size too large. Maximum 5MB allowed');
            }
            
            $certificate_file = 'cal_' . time() . '_' . rand(1000, 9999) . '.' . $file_extension;
            $upload_path = $upload_dir . $certificate_file;
            
            if (!move_uploaded_file($_FILES['calibration_certificate']['tmp_name'], $upload_path)) {
                throw new Exception('Failed to upload calibration certificate');
            }
        }
        
        // Insert calibration record
        $stmt = $pdo->prepare("
            INSERT INTO calibrations 
            (user_id, equip_id, date_of_calibration, due_date, certificate_no, company, contact_person, contact_person_no, engineer_no, traceability_certificate_no, calibration_certificate, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([
            $user_id,
            $equipment_id,
            $calibration_date,
            $due_date,
            $certificate_number,
            $calibration_company,
            $contact_person,
            $contact_person_mobile,
            $engineer_mobile,
            $traceability_certificate_number,
            $certificate_file
        ]);
        
        $_SESSION['success_message'] = 'Calibration record created successfully!';
        header('Location: calibration.php');
        exit;
        
    } catch (Exception $e) {
        $error_message = "Error: " . $e->getMessage() . " while creating calibration";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Create Calibration - <?php echo APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/x-icon" />
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    
    <style>
        .search-section {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            color: white;
        }
        .search-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            color: #333;
        }
        .equipment-found, .equipment-not-found, .equipment-list {
            background: white;
            border-radius: 10px;
            color: #333;
        }
        .equipment-item {
            cursor: pointer;
            padding: 1rem;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            margin-bottom: 0.5rem;
            transition: all 0.3s ease;
        }
        .equipment-item:hover {
            background-color: #f8f9fa;
            border-color: #007bff;
        }
        .form-section {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .equipment-info {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            border-left: 4px solid #007bff;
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
                    <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
                        <div>
                            <h3 class="fw-bold mb-3">
                                <i class="fas fa-balance-scale me-2 text-primary"></i>Create Calibration
                            </h3>
                            <h6 class="op-7 mb-2">Add new equipment calibration record</h6>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <a href="calibration.php" class="btn btn-secondary btn-round">
                                <i class="fas fa-arrow-left me-2"></i>Back to List
                            </a>
                        </div>
                    </div>

                    <!-- Error Message -->
                    <?php if ($error_message): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong><i class="fas fa-exclamation-circle me-2"></i>Error!</strong> <?php echo htmlspecialchars($error_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <!-- Equipment Search Section -->
                    <div class="search-section">
                        <h5 class="mb-3"><i class="fas fa-search me-2"></i>Search Equipment</h5>
                        <div class="search-card">
                            <div class="row">
                                <div class="col-md-8">
                                    <label class="form-label">Equipment Unique ID or Name</label>
                                    <input type="text" class="form-control" id="search_unique_id" placeholder="Enter equipment unique ID or name to search">
                                </div>
                                <div class="col-md-4 d-flex align-items-end">
                                    <button type="button" class="btn btn-primary w-100" id="search_equipment">
                                        <i class="fas fa-search me-2"></i>Search Equipment
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Search Results -->
                    <div id="search_results" style="display: none;">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-list me-2"></i>Search Results</h6>
                            </div>
                            <div class="card-body" id="equipment_details">
                                <!-- Search results will be displayed here -->
                            </div>
                        </div>
                    </div>

                    <!-- Calibration Form -->
                    <div id="calibration_form" class="form-section" style="display: none;">
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" id="equipment_id" name="equipment_id">
                            
                            <!-- Equipment Information Display -->
                            <div class="equipment-info mb-4">
                                <h6 class="mb-3"><i class="fas fa-desktop me-2"></i>Selected Equipment</h6>
                                <div class="row">
                                    <div class="col-md-4">
                                        <strong>Equipment Name:</strong>
                                        <div id="display_equipment_name" class="text-primary fw-bold">-</div>
                                    </div>
                                    <div class="col-md-4">
                                        <strong>Unique ID:</strong>
                                        <div id="display_unique_id" class="text-muted">-</div>
                                    </div>
                                    <div class="col-md-4">
                                        <strong>Company:</strong>
                                        <div id="display_company" class="text-muted">-</div>
                                    </div>
                                </div>
                                <div class="row mt-2">
                                    <div class="col-md-4">
                                        <strong>Model:</strong>
                                        <div id="display_model" class="text-muted">-</div>
                                    </div>
                                    <div class="col-md-4">
                                        <strong>Department:</strong>
                                        <div id="display_department" class="text-muted">-</div>
                                    </div>
                                    <div class="col-md-4">
                                        <button type="button" class="btn btn-sm btn-outline-warning" id="change_equipment">
                                            <i class="fas fa-exchange-alt me-1"></i>Change Equipment
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Calibration Details -->
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <label class="form-label">Calibration Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" name="calibration_date" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Next Due Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" name="due_date" required>
                                </div>
                            </div>

                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <label class="form-label">Certificate Number</label>
                                    <input type="text" class="form-control" name="certificate_number" placeholder="Calibration certificate number">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Calibration Company</label>
                                    <input type="text" class="form-control" name="calibration_company" placeholder="Company performing calibration">
                                </div>
                            </div>

                            <div class="row mb-4">
                                <div class="col-md-4">
                                    <label class="form-label">Contact Person</label>
                                    <input type="text" class="form-control" name="contact_person" placeholder="Contact person name">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Contact Mobile</label>
                                    <input type="text" class="form-control" name="contact_person_mobile" placeholder="Contact mobile number">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Engineer Mobile</label>
                                    <input type="text" class="form-control" name="engineer_mobile" placeholder="Engineer mobile number">
                                </div>
                            </div>

                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <label class="form-label">Traceability Certificate No.</label>
                                    <input type="text" class="form-control" name="traceability_certificate_number" placeholder="Traceability certificate number">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Calibration Certificate</label>
                                    <input type="file" class="form-control" name="calibration_certificate" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                                    <div class="form-text">Allowed: PDF, JPG, PNG, DOC, DOCX (Max 5MB)</div>
                                </div>
                            </div>

                            <!-- Form Actions -->
                            <div class="row">
                                <div class="col-md-12">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Create Calibration Record
                                    </button>
                                    <a href="calibration.php" class="btn btn-secondary ms-2">
                                        <i class="fas fa-times me-2"></i>Cancel
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <?php include '../../includes/footer.php'; ?>
        </div>
    </div>

    <!-- Core JS Files -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>

    <script>
    $(document).ready(function() {
        // Search equipment functionality
        $('#search_equipment').on('click', function() {
            searchEquipment();
        });
        
        $('#search_unique_id').on('keypress', function(e) {
            if (e.which === 13) { // Enter key
                searchEquipment();
            }
        });
        
        function searchEquipment() {
            const searchTerm = $('#search_unique_id').val().trim();
            
            if (searchTerm === '') {
                alert('Please enter equipment unique ID or name');
                return;
            }
            
            // Show loading
            $('#search_results').show();
            $('#equipment_details').html('<div class="text-center p-4"><i class="fas fa-spinner fa-spin fa-2x text-primary"></i><br><br>Searching equipment...</div>');
            
            // AJAX search using existing endpoint
            $.ajax({
                url: 'ajax/search_equipment.php',
                method: 'POST',
                data: { unique_id: searchTerm },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        if (response.multiple) {
                            displayEquipmentResults(response.equipment_list);
                        } else {
                            displayEquipmentResults([response.equipment]);
                        }
                    } else {
                        $('#equipment_details').html(
                            '<div class="alert alert-warning">' +
                            '<i class="fas fa-exclamation-triangle me-2"></i>' +
                            response.message +
                            '</div>'
                        );
                    }
                },
                error: function(xhr, status, error) {
                    console.log('Search error:', error);
                    $('#equipment_details').html(
                        '<div class="alert alert-danger">' +
                        '<i class="fas fa-exclamation-circle me-2"></i>' +
                        'Error searching equipment. Please try again.' +
                        '</div>'
                    );
                }
            });
        }
        
        function displayEquipmentResults(equipmentList) {
            let html = '<div class="equipment-list">';
            
            if (equipmentList.length === 0) {
                html += '<div class="p-4 text-center text-muted">No equipment found</div>';
            } else {
                equipmentList.forEach(function(equipment) {
                    html += `
                        <div class="equipment-item" data-id="${equipment.id}" 
                             data-name="${equipment.name || ''}" 
                             data-unique-id="${equipment.unique_id || ''}"
                             data-company="${equipment.company || ''}"
                             data-model="${equipment.model || ''}"
                             data-department="${equipment.department_name || ''}">
                            <div class="row align-items-center">
                                <div class="col-md-3">
                                    <strong>${equipment.name || 'N/A'}</strong>
                                </div>
                                <div class="col-md-3">
                                    <span class="badge bg-primary">${equipment.unique_id || 'N/A'}</span>
                                </div>
                                <div class="col-md-3">
                                    <small class="text-muted">${equipment.department_name || 'N/A'}</small>
                                </div>
                                <div class="col-md-3">
                                    <button type="button" class="btn btn-sm btn-primary select-equipment">
                                        <i class="fas fa-check me-1"></i>Select
                                    </button>
                                </div>
                            </div>
                            <div class="row mt-1">
                                <div class="col-12">
                                    <small class="text-muted">
                                        Company: ${equipment.company || 'N/A'} | Model: ${equipment.model || 'N/A'}
                                    </small>
                                </div>
                            </div>
                        </div>
                    `;
                });
            }
            
            html += '</div>';
            $('#equipment_details').html(html);
        }
        
        // Handle equipment selection
        $(document).on('click', '.select-equipment, .equipment-item', function(e) {
            if (e.target.tagName === 'BUTTON') {
                // Button click
                var equipmentItem = $(this).closest('.equipment-item');
            } else {
                // Equipment item click
                var equipmentItem = $(this);
            }
            
            // Get equipment data
            const equipmentData = {
                id: equipmentItem.data('id'),
                name: equipmentItem.data('name'),
                unique_id: equipmentItem.data('unique-id'),
                company: equipmentItem.data('company'),
                model: equipmentItem.data('model'),
                department: equipmentItem.data('department')
            };
            
            // Fill hidden form fields
            $('#equipment_id').val(equipmentData.id);
            
            // Display equipment information
            $('#display_equipment_name').text(equipmentData.name || 'N/A');
            $('#display_unique_id').text(equipmentData.unique_id || 'N/A');
            $('#display_company').text(equipmentData.company || 'N/A');
            $('#display_model').text(equipmentData.model || 'N/A');
            $('#display_department').text(equipmentData.department || 'N/A');
            
            // Show calibration form
            $('#calibration_form').show();
            
            // Hide search results
            $('#search_results').hide();
            
            // Scroll to form
            $('html, body').animate({
                scrollTop: $('#calibration_form').offset().top - 100
            }, 500);
        });
        
        // Change equipment button
        $('#change_equipment').on('click', function() {
            $('#calibration_form').hide();
            $('#search_results').show();
            $('#search_unique_id').val('').focus();
        });
        
        // Auto-calculate due date (1 year from calibration date)
        $('input[name="calibration_date"]').on('change', function() {
            const calibrationDate = new Date($(this).val());
            if (calibrationDate) {
                calibrationDate.setFullYear(calibrationDate.getFullYear() + 1);
                const dueDate = calibrationDate.toISOString().split('T')[0];
                $('input[name="due_date"]').val(dueDate);
            }
        });
    });
    </script>

</body>
</html>