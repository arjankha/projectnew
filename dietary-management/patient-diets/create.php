<?php
/**
 * Patient Diet Assignment - Create
 * Assigns diet to an admitted patient
 */
include '../../includes/initial.php';

if (!hasPermission('dietary.manage') && !hasPermission('admin.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

$error_message = '';

try {
    $pdo = getDatabaseConnection();
    
    // Get diet types
    $stmt = $pdo->query("SELECT * FROM diet_types WHERE status = 1 ORDER BY diet_name");
    $dietTypes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get admitted patients
    $stmt = $pdo->query("
        SELECT pa.id AS admission_id, pa.ip_number, pa.admission_date,
               p.id AS patient_id, p.full_name, p.patient_id AS uhid, p.phone,
               d.name AS ward_name, wb.bed_number
        FROM patient_admissions pa
        JOIN patients p ON pa.patient_id = p.id
        LEFT JOIN departments d ON pa.ward_id = d.id
        LEFT JOIN ward_beds wb ON pa.bed_id = wb.id
        WHERE pa.admission_status = 'Admitted'
        ORDER BY p.full_name
    ");
    $admittedPatients = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $admission_id = (int)$_POST['admission_id'];
        $diet_type_id = (int)$_POST['diet_type_id'];
        $start_date = $_POST['start_date'];
        $remarks = trim($_POST['remarks'] ?? '');
        
        if (!$admission_id) {
            throw new Exception('Please select a patient.');
        }
        if (!$diet_type_id) {
            throw new Exception('Please select a diet type.');
        }
        if (!$start_date) {
            throw new Exception('Start date is required.');
        }
        
        // Get patient_id from admission
        $stmt = $pdo->prepare("SELECT patient_id FROM patient_admissions WHERE id = ?");
        $stmt->execute([$admission_id]);
        $admission = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$admission) {
            throw new Exception('Invalid admission selected.');
        }
        
        // Check if patient already has an active diet
        $stmt = $pdo->prepare("SELECT id FROM patient_diets WHERE patient_id = ? AND status = 'Active'");
        $stmt->execute([$admission['patient_id']]);
        if ($stmt->fetch()) {
            throw new Exception('This patient already has an active diet. Please stop the existing diet first.');
        }
        
        // Insert patient diet
        $stmt = $pdo->prepare("
            INSERT INTO patient_diets (admission_id, patient_id, diet_type_id, start_date, remarks, status, assigned_by, created_at)
            VALUES (?, ?, ?, ?, ?, 'Active', ?, NOW())
        ");
        $stmt->execute([
            $admission_id,
            $admission['patient_id'],
            $diet_type_id,
            $start_date,
            $remarks ?: null,
            $_SESSION['user_id'] ?? 1
        ]);
        
        $_SESSION['success_message'] = 'Diet assigned to patient successfully.';
        header('Location: index.php');
        exit;
    }
    
} catch (Exception $e) {
    $error_message = $e->getMessage();
}

$pageTitle = 'Assign Patient Diet';
?>

<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-plus-circle me-2 text-success"></i>Assign Patient Diet
        </h3>
        <h6 class="op-7 mb-2">Assign a diet type to an admitted patient</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="index.php" class="btn btn-secondary btn-round">
            <i class="fa fa-arrow-left me-2"></i>Back to List
        </a>
    </div>
</div>

<?php if ($error_message): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error_message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if (empty($admittedPatients)): ?>
<div class="alert alert-warning">
    <i class="fas fa-exclamation-triangle me-2"></i>
    No admitted patients found. Diet can only be assigned to admitted patients.
    <button type="button" class="btn btn-sm btn-primary ms-3" data-bs-toggle="modal" data-bs-target="#quickAdmitModal">
        <i class="fas fa-user-plus me-1"></i>Quick Admit Patient
    </button>
</div>
<?php else: ?>
<div class="mb-3">
    <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#quickAdmitModal">
        <i class="fas fa-user-plus me-1"></i>Quick Admit New Patient
    </button>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="POST" id="assignDietForm">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Select Patient <span class="text-danger">*</span></label>
                        <select name="admission_id" id="admission_id" class="form-select select2" required>
                            <option value="">Search and select patient...</option>
                            <?php foreach ($admittedPatients as $patient): ?>
                            <option value="<?php echo $patient['admission_id']; ?>" 
                                    data-patient="<?php echo htmlspecialchars(json_encode($patient)); ?>">
                                <?php echo htmlspecialchars($patient['full_name']); ?> 
                                (<?php echo $patient['uhid']; ?>) - 
                                <?php echo htmlspecialchars($patient['ward_name']); ?> / 
                                Bed: <?php echo htmlspecialchars($patient['bed_number']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Diet Type <span class="text-danger">*</span></label>
                        <select name="diet_type_id" id="diet_type_id" class="form-select select2" required>
                            <option value="">Select diet type...</option>
                            <?php foreach ($dietTypes as $diet): ?>
                            <option value="<?php echo $diet['id']; ?>" 
                                    data-chargeable="<?php echo $diet['is_chargeable']; ?>"
                                    data-amount="<?php echo $diet['charge_amount']; ?>">
                                <?php echo htmlspecialchars($diet['diet_name']); ?>
                                <?php if ($diet['is_chargeable']): ?>
                                (Rs. <?php echo number_format($diet['charge_amount'], 2); ?>/day)
                                <?php endif; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- Patient Info Card (shown when patient selected) -->
            <div id="patientInfoCard" class="card bg-light mb-3" style="display: none;">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <strong>Patient:</strong><br>
                            <span id="patientName">-</span>
                        </div>
                        <div class="col-md-3">
                            <strong>UHID:</strong><br>
                            <span id="patientUhid">-</span>
                        </div>
                        <div class="col-md-3">
                            <strong>Ward:</strong><br>
                            <span id="patientWard">-</span>
                        </div>
                        <div class="col-md-3">
                            <strong>Bed:</strong><br>
                            <span id="patientBed">-</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label">Start Date <span class="text-danger">*</span></label>
                        <input type="date" name="start_date" class="form-control" 
                               value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                </div>
                <div class="col-md-8">
                    <div class="mb-3">
                        <label class="form-label">Remarks</label>
                        <textarea name="remarks" class="form-control" rows="2" 
                                  placeholder="Special instructions or notes..."><?php echo htmlspecialchars($_POST['remarks'] ?? ''); ?></textarea>
                    </div>
                </div>
            </div>
            
            <!-- Diet Charge Info -->
            <div id="dietChargeInfo" class="alert alert-info" style="display: none;">
                <i class="fas fa-info-circle me-2"></i>
                <span id="dietChargeText"></span>
            </div>
            
            <hr>
            
            <div class="d-flex justify-content-end gap-2">
                <a href="index.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-success" <?php echo empty($admittedPatients) ? 'disabled' : ''; ?>>
                    <i class="fa fa-save me-2"></i>Assign Diet
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Wait for jQuery to be loaded (footer.php loads jQuery after page content)
(function waitForJQueryMain() {
    if (typeof window.jQuery !== 'undefined') {
        initMainFormSelect2();
    } else {
        setTimeout(waitForJQueryMain, 50);
    }
})();

function initMainFormSelect2() {
    var $ = window.jQuery;
    
    $(document).ready(function() {
        // Initialize Select2 for patient dropdown
        $('#admission_id').select2({
            theme: 'bootstrap-5',
            width: '100%',
            placeholder: 'Search and select patient...'
        });
        
        // Initialize Select2 for diet type dropdown
        $('#diet_type_id').select2({
            theme: 'bootstrap-5',
            width: '100%',
            placeholder: 'Search and select diet type...'
        });
        
        // Show patient info when selected
        $('#admission_id').on('change', function() {
            var selected = $(this).find(':selected');
            var patientData = selected.data('patient');
            
            if (patientData) {
                $('#patientName').text(patientData.full_name);
                $('#patientUhid').text(patientData.uhid);
                $('#patientWard').text(patientData.ward_name || 'N/A');
                $('#patientBed').text(patientData.bed_number || 'N/A');
                $('#patientInfoCard').slideDown();
            } else {
                $('#patientInfoCard').slideUp();
            }
        });
        
        // Show diet charge info
        $('#diet_type_id').on('change', function() {
            var selected = $(this).find(':selected');
            var isChargeable = selected.data('chargeable');
            var amount = selected.data('amount');
            
            if (isChargeable && amount > 0) {
                $('#dietChargeText').text('This diet has a daily charge of Rs. ' + parseFloat(amount).toFixed(2) + '. This will be added to patient billing.');
                $('#dietChargeInfo').slideDown();
            } else {
                $('#dietChargeInfo').slideUp();
            }
        });
    });
}
</script>

<!-- Quick Admit Modal -->
<div class="modal fade" id="quickAdmitModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="quickAdmitForm">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-user-plus me-2"></i>Quick Admit Patient</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <!-- Patient Type Toggle -->
                    <ul class="nav nav-pills mb-3" id="patientTypeTab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="existing-tab" data-bs-toggle="pill" data-bs-target="#existingPatient" type="button" role="tab">
                                <i class="fas fa-search me-1"></i>Search Existing
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="new-tab" data-bs-toggle="pill" data-bs-target="#newPatient" type="button" role="tab">
                                <i class="fas fa-plus me-1"></i>Add New Patient
                            </button>
                        </li>
                    </ul>
                    
                    <input type="hidden" name="patient_type" id="patient_type" value="existing">
                    
                    <div class="tab-content" id="patientTypeContent">
                        <!-- Existing Patient Tab -->
                        <div class="tab-pane fade show active" id="existingPatient" role="tabpanel">
                            <div class="mb-3">
                                <label class="form-label">Search Patient <span class="text-danger">*</span></label>
                                <select name="patient_id" id="quick_patient_id" class="form-select select2-modal" style="width: 100%;">
                                    <option value="">Search by name or UHID...</option>
                                </select>
                            </div>
                        </div>
                        
                        <!-- New Patient Tab -->
                        <div class="tab-pane fade" id="newPatient" role="tabpanel">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">First Name <span class="text-danger">*</span></label>
                                        <input type="text" name="first_name" id="first_name" class="form-control" placeholder="First name">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Middle Name</label>
                                        <input type="text" name="middle_name" id="middle_name" class="form-control" placeholder="Middle name">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Last Name <span class="text-danger">*</span></label>
                                        <input type="text" name="last_name" id="last_name" class="form-control" placeholder="Last name">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label class="form-label">Age <span class="text-danger">*</span></label>
                                        <input type="number" name="new_patient_age" id="new_patient_age" class="form-control" min="0" max="150" placeholder="Years">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label class="form-label">Gender <span class="text-danger">*</span></label>
                                        <select name="new_patient_gender" id="new_patient_gender" class="form-select">
                                            <option value="">Select</option>
                                            <option value="male">Male</option>
                                            <option value="female">Female</option>
                                            <option value="other">Other</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label class="form-label">Guardian Name</label>
                                        <input type="text" name="visitor_name" class="form-control" placeholder="Guardian name">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label class="form-label">Contact <span class="text-danger">*</span></label>
                                        <input type="tel" name="contact_number" id="contact_number" class="form-control" placeholder="Phone">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <!-- Admission Details (Common for both) -->
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Admission Type</label>
                                <select name="admission_type" class="form-select">
                                    <option value="Elective">Elective</option>
                                    <option value="Emergency">Emergency</option>
                                    <option value="Referral">Referral</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Ward <span class="text-danger">*</span></label>
                                <select name="ward_id" id="quick_ward_id" class="form-select select2-modal" required>
                                    <option value="">Select Ward</option>
                                    <?php
                                    $stmt = $pdo->query("SELECT id, name FROM departments WHERE is_ward = 1 AND status = 1 ORDER BY name");
                                    while ($ward = $stmt->fetch(PDO::FETCH_ASSOC)):
                                    ?>
                                    <option value="<?php echo $ward['id']; ?>"><?php echo htmlspecialchars($ward['name']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Bed <span class="text-danger">*</span></label>
                                <select name="bed_id" id="quick_bed_id" class="form-select select2-modal" required disabled>
                                    <option value="">Select Ward First</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Provisional Diagnosis</label>
                        <textarea name="diagnosis" class="form-control" rows="2" placeholder="Enter provisional diagnosis"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-user-plus me-1"></i>Admit Patient
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Wait for jQuery to be loaded (footer.php loads jQuery after page content)
(function waitForJQuery() {
    if (typeof window.jQuery !== 'undefined') {
        initQuickAdmitModal();
    } else {
        setTimeout(waitForJQuery, 50);
    }
})();

function initQuickAdmitModal() {
    var $ = window.jQuery;
    
    $(document).ready(function() {
        // Handle tab switching
        $('#patientTypeTab button').on('click', function() {
            var target = $(this).data('bs-target');
            if (target === '#newPatient') {
                $('#patient_type').val('new');
                $('#quick_patient_id').prop('required', false);
                $('#first_name, #last_name, #new_patient_age, #new_patient_gender, #contact_number').prop('required', true);
            } else {
                $('#patient_type').val('existing');
                $('#quick_patient_id').prop('required', true);
                $('#first_name, #last_name, #new_patient_age, #new_patient_gender, #contact_number').prop('required', false);
            }
        });

        // Initialize Select2 when modal opens
        var quickAdmitModal = document.getElementById('quickAdmitModal');
        if (quickAdmitModal) {
            quickAdmitModal.addEventListener('shown.bs.modal', function() {
                var $modal = $(this);
                
                // Initialize Ward Select2
                $('#quick_ward_id').select2({
                    theme: 'bootstrap-5',
                    dropdownParent: $modal,
                    placeholder: 'Search ward...',
                    allowClear: true,
                    width: '100%'
                });
                
                // Initialize Bed Select2
                $('#quick_bed_id').select2({
                    theme: 'bootstrap-5',
                    dropdownParent: $modal,
                    placeholder: 'Select Ward First',
                    width: '100%'
                });
                
                // Initialize Patient Search Select2 with AJAX
                $('#quick_patient_id').select2({
                    theme: 'bootstrap-5',
                    dropdownParent: $modal,
                    placeholder: 'Search by name or UHID...',
                    minimumInputLength: 2,
                    width: '100%',
                    ajax: {
                        url: '<?php echo url('api/search.php'); ?>',
                        dataType: 'json',
                        delay: 300,
                        data: function(params) {
                            return {
                                type: 'patients',
                                q: params.term
                            };
                        },
                        processResults: function(data) {
                            return {
                                results: data.map(function(item) {
                                    return {
                                        id: item.id,
                                        text: item.patient_id + ' - ' + item.full_name + (item.phone ? ' (' + item.phone + ')' : '')
                                    };
                                })
                            };
                        }
                    }
                });
            });

            // Destroy Select2 when modal closes
            quickAdmitModal.addEventListener('hidden.bs.modal', function() {
                ['#quick_ward_id', '#quick_bed_id', '#quick_patient_id'].forEach(function(sel) {
                    if ($(sel).hasClass('select2-hidden-accessible')) {
                        $(sel).select2('destroy');
                    }
                });
                $('#quickAdmitForm')[0].reset();
                $('#quick_bed_id').html('<option value="">Select Ward First</option>').prop('disabled', true);
                $('#existing-tab').tab('show');
            });
        }

        // Ward change - load beds
        $(document).on('change', '#quick_ward_id', function() {
            var wardId = $(this).val();
            var bedSelect = $('#quick_bed_id');
            var $modal = $('#quickAdmitModal');
            
            // Destroy existing Select2
            if (bedSelect.hasClass('select2-hidden-accessible')) {
                bedSelect.select2('destroy');
            }
            
            if (!wardId) {
                bedSelect.html('<option value="">Select Ward First</option>').prop('disabled', true);
                bedSelect.select2({
                    theme: 'bootstrap-5',
                    dropdownParent: $modal,
                    placeholder: 'Select Ward First',
                    width: '100%'
                });
                return;
            }
            
            bedSelect.html('<option value="">Loading...</option>').prop('disabled', true);
            
            $.ajax({
                url: '<?php echo url('ipd/ajax/get_beds.php'); ?>',
                data: { ward_id: wardId },
                dataType: 'json',
                success: function(beds) {
                    var options = '<option value="">Select Bed</option>';
                    if (beds && beds.length > 0) {
                        beds.forEach(function(bed) {
                            var label = 'Bed ' + bed.bed_number;
                            if (bed.room_number) label += ' (Room ' + bed.room_number + ')';
                            label += ' - ' + bed.bed_type;
                            options += '<option value="' + bed.id + '">' + label + '</option>';
                        });
                    } else {
                        options = '<option value="">No beds available</option>';
                    }
                    bedSelect.html(options).prop('disabled', false);
                    bedSelect.select2({
                        theme: 'bootstrap-5',
                        dropdownParent: $modal,
                        placeholder: 'Search bed...',
                        allowClear: true,
                        width: '100%'
                    });
                },
                error: function() {
                    bedSelect.html('<option value="">Error loading beds</option>').prop('disabled', false);
                    bedSelect.select2({
                        theme: 'bootstrap-5',
                        dropdownParent: $modal,
                        placeholder: 'Error loading',
                        width: '100%'
                    });
                }
            });
        });

        // Quick Admit form submit
        $('#quickAdmitForm').on('submit', function(e) {
            e.preventDefault();
            var form = $(this);
            var submitBtn = form.find('button[type="submit"]');
            
            submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Admitting...');
            
            $.ajax({
                url: '../ajax/quick_admit.php',
                method: 'POST',
                data: form.serialize(),
                dataType: 'json',
                success: function(response) {
                    console.log('Quick Admit Response:', response);
                    if (response.success) {
                        swal({
                            title: 'Patient Admitted!',
                            text: 'IP #: ' + response.ip_number,
                            icon: 'success',
                            button: 'OK'
                        }).then(function() {
                            location.reload();
                        });
                    } else {
                        swal({
                            title: 'Error',
                            text: response.message || 'Failed to admit patient',
                            icon: 'error'
                        });
                        submitBtn.prop('disabled', false).html('<i class="fas fa-user-plus me-1"></i>Admit Patient');
                    }
                },
                error: function(xhr, status, error) {
                    console.log('Quick Admit Error:', status, error);
                    console.log('Response Text:', xhr.responseText);
                    swal({
                        title: 'Error',
                        text: 'Server error occurred',
                        icon: 'error'
                    });
                    submitBtn.prop('disabled', false).html('<i class="fas fa-user-plus me-1"></i>Admit Patient');
                }
            });
        });
    });
}
</script>

