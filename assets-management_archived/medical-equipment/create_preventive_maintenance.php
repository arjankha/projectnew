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
        $maintenance_date = $_POST['maintenance_date'] ?? '';
        $next_maintenance_date = $_POST['next_maintenance_date'] ?? '';
        $maintenance_description = $_POST['maintenance_description'] ?? '';
        $call_type = $_POST['call_type'] ?? 'internal';
        $contact_person = $_POST['contact_person'] ?? '';
        $contact_number = $_POST['contact_number'] ?? '';
        
        // Get user_id from session (or set to NULL if not available)
        $user_id = $_SESSION['user_id'] ?? null;
        
        // Validate required fields
        if (empty($equipment_id) || empty($maintenance_date) || empty($next_maintenance_date)) {
            throw new Exception('Please fill in all required fields.');
        }
        
        // Insert preventive maintenance record
        $stmt = $pdo->prepare("
            INSERT INTO preventive_maintenance 
            (equipment_id, user_id, maintenance_date, next_maintenance_date, maintenance_description, call_type, contact_person, contact_number) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $equipment_id,
            $user_id,
            $maintenance_date,
            $next_maintenance_date,
            $maintenance_description,
            $call_type,
            $contact_person,
            $contact_number
        ]);
        
        $_SESSION['success_message'] = 'Preventive maintenance record created successfully!';
        header('Location: preventive_maintenance.php');
        exit;
        
    } catch (Exception $e) {
        $error_message = "Error: " . $e->getMessage() . " while creating preventive maintenance";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Create Preventive Maintenance - <?php echo APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/x-icon" />
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    
    <style>
        .search-section {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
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
            border-color: #28a745;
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
            border-left: 4px solid #28a745;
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
                                <i class="fas fa-plus me-2 text-success"></i>Create Preventive Maintenance
                            </h3>
                            <h6 class="op-7 mb-2">Add new equipment preventive maintenance record</h6>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <a href="preventive_maintenance.php" class="btn btn-secondary btn-round">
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
                                    <button type="button" class="btn btn-success w-100" id="search_equipment">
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

                    <!-- Maintenance Form -->
                    <div id="maintenance_form" class="form-section" style="display: none;">
                        <form method="POST">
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

                            <!-- Maintenance Details -->
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <label class="form-label">Maintenance Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" name="maintenance_date" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Next Maintenance Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" name="next_maintenance_date" required>
                                </div>
                            </div>

                            <div class="row mb-4">
                                <div class="col-md-12">
                                    <label class="form-label">Maintenance Description</label>
                                    <textarea class="form-control" name="maintenance_description" rows="4" placeholder="Describe the maintenance work performed..."></textarea>
                                </div>
                            </div>

                            <div class="row mb-4">
                                <div class="col-md-4">
                                    <label class="form-label">Call Type</label>
                                    <select class="form-select" name="call_type">
                                        <option value="internal">Internal</option>
                                        <option value="external">External</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Contact Person</label>
                                    <input type="text" class="form-control" name="contact_person" placeholder="Contact person name">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Contact Number</label>
                                    <input type="text" class="form-control" name="contact_number" placeholder="Contact phone number">
                                </div>
                            </div>

                            <!-- Form Actions -->
                            <div class="row">
                                <div class="col-md-12">
                                    <button type="submit" class="btn btn-success">
                                        <i class="fas fa-save me-2"></i>Create Maintenance Record
                                    </button>
                                    <a href="preventive_maintenance.php" class="btn btn-secondary ms-2">
                                        <i class="fas fa-times me-2"></i>Cancel
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
        <!-- Kaiadmin JS -->
        <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>
               <!-- jQuery Scrollbar -->
       <script src="<?php echo asset('js/plugin/jquery-scrollbar/jquery.scrollbar.min.js'); ?>"></script>

    
    <script>
    $(document).ready(function() {
        
        $('#search_equipment').click(function() {
            searchEquipment();
        });
        
        $('#search_unique_id').keypress(function(e) {
            if (e.which == 13) {
                searchEquipment();
            }
        });
        
        $('#change_equipment').click(function() {
            $('#maintenance_form').hide();
            $('#search_unique_id').val('').focus();
            $('#search_results').hide();
        });
        
        function searchEquipment() {
            const uniqueId = $('#search_unique_id').val().trim();
            
            if (!uniqueId) {
                alert('Please enter equipment unique ID or name');
                return;
            }
            
            $('#search_results').show();
            $('#equipment_details').html('<div class="text-center p-3"><i class="fas fa-spinner fa-spin fa-2x text-primary"></i><br><br>Searching equipment...</div>');
            
            $.ajax({
                url: 'ajax/search_equipment.php',
                type: 'POST',
                data: {
                    unique_id: uniqueId
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        if (response.multiple) {
                            displayMultipleEquipment(response.equipment_list);
                        } else {
                            displayEquipmentFound(response.equipment);
                        }
                    } else {
                        displayEquipmentNotFound(response.message);
                    }
                },
                error: function(xhr, status, error) {
                    console.log('AJAX Error:', error);
                    console.log('Response:', xhr.responseText);
                    $('#equipment_details').html('<div class="alert alert-danger">Error occurred while searching equipment. Please check console for details.</div>');
                }
            });
        }
        
        function displayMultipleEquipment(equipmentList) {
            let html = `
                <div class="equipment-list p-3">
                    <h6 class="text-purple mb-3">
                        <i class="fas fa-list me-2"></i>Multiple Equipment Found (${equipmentList.length} results)
                    </h6>
                    <p class="mb-3">Please select the equipment you want to schedule maintenance for:</p>
            `;
            
            equipmentList.forEach(function(equipment) {
                html += `
                    <div class="equipment-item" onclick="selectEquipment(${equipment.id})">
                        <div class="row">
                            <div class="col-md-4">
                                <strong>${equipment.name}</strong><br>
                                <small class="text-muted">${equipment.unique_id}</small>
                            </div>
                            <div class="col-md-4">
                                <strong>Department:</strong> ${equipment.department_name || 'N/A'}<br>
                                <strong>Company:</strong> ${equipment.company || 'N/A'}
                            </div>
                            <div class="col-md-4">
                                <strong>Model:</strong> ${equipment.model || 'N/A'}<br>
                                <strong>Cost:</strong> ${equipment.cost || 'N/A'}
                            </div>
                        </div>
                    </div>
                `;
            });
            
            html += '</div>';
            $('#equipment_details').html(html);
        }
        
        function displayEquipmentFound(equipment) {
            $('#equipment_details').html(`
                <div class="equipment-found p-3">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="text-success mb-0">
                            <i class="fas fa-check-circle me-2"></i>Equipment Found
                        </h6>
                        <button type="button" class="btn btn-success btn-sm" onclick="selectEquipment(${equipment.id})">
                            <i class="fas fa-check me-1"></i>Select This Equipment
                        </button>
                    </div>
                    <div class="row">
                        <div class="col-md-3">
                            <strong>Name:</strong><br>
                            <span class="text-primary fw-bold">${equipment.name}</span>
                        </div>
                        <div class="col-md-3">
                            <strong>Unique ID:</strong><br>
                            <span class="text-muted">${equipment.unique_id}</span>
                        </div>
                        <div class="col-md-3">
                            <strong>Company:</strong><br>
                            <span class="text-muted">${equipment.company || 'N/A'}</span>
                        </div>
                        <div class="col-md-3">
                            <strong>Model:</strong><br>
                            <span class="text-muted">${equipment.model || 'N/A'}</span>
                        </div>
                    </div>
                    <div class="row mt-2">
                        <div class="col-md-3">
                            <strong>Department:</strong><br>
                            <span class="text-muted">${equipment.department_name || 'N/A'}</span>
                        </div>
                        <div class="col-md-3">
                            <strong>Warranty:</strong><br>
                            <span class="text-muted">${equipment.warranty_expiry || 'N/A'}</span>
                        </div>
                        <div class="col-md-3">
                            <strong>Cost:</strong><br>
                            <span class="text-muted">${equipment.cost || 'N/A'}</span>
                        </div>
                        <div class="col-md-3">
                            <strong>Status:</strong><br>
                            <span class="badge bg-success">Active</span>
                        </div>
                    </div>
                </div>
            `);
        }
        
        function displayEquipmentNotFound(message) {
            $('#equipment_details').html(`
                <div class="equipment-not-found p-3">
                    <h6 class="text-danger mb-3">
                        <i class="fas fa-exclamation-circle me-2"></i>Equipment Not Found
                    </h6>
                    <p class="mb-3">${message}</p>
                    <div class="alert alert-warning">
                        <h6>Suggestions:</h6>
                        <ul class="mb-0">
                            <li>Check if the unique ID is correct</li>
                            <li>Try searching by equipment name instead</li>
                            <li>Make sure the equipment is registered in the system</li>
                            <li>Contact administrator if equipment should exist</li>
                        </ul>
                    </div>
                </div>
            `);
        }
    });

    // Global function to select equipment and populate form
    function selectEquipment(equipmentId) {
        $.ajax({
            url: 'ajax/search_equipment.php',
            type: 'POST',
            data: {
                equipment_id: equipmentId
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    const equipment = response.equipment;
                    
                    // Populate hidden field
                    $('#equipment_id').val(equipment.id);
                    
                    // Populate display fields using ONLY existing columns
                    $('#display_equipment_name').text(equipment.name);
                    $('#display_unique_id').text(equipment.unique_id);
                    $('#display_company').text(equipment.company || 'N/A');
                    $('#display_model').text(equipment.model || 'N/A');
                    $('#display_department').text(equipment.department_name || 'N/A');
                    
                    // Show the maintenance form
                    $('#maintenance_form').show();
                    
                    // Scroll to form
                    $('html, body').animate({
                        scrollTop: $('#maintenance_form').offset().top - 100
                    }, 500);
                    
                } else {
                    alert('Error: ' + response.message);
                }
            },
            error: function() {
                alert('Error occurred while fetching equipment details');
            }
        });
    }
    </script>
</body>
</html>