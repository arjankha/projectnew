<?php
/**
 * IPD - Admit Patient
 */
include '../includes/initial.php';

if (!hasPermission('ipd.manage') && !hasPermission('admin.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

$error_message = '';
$pdo = getDatabaseConnection();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $patient_id = (int)$_POST['patient_id'];
        $ward_id = (int)$_POST['ward_id'];
        $bed_id = (int)$_POST['bed_id'];
        $admission_type = $_POST['admission_type'] ?? 'Elective';
        $attending_doctor_id = !empty($_POST['attending_doctor_id']) ? (int)$_POST['attending_doctor_id'] : null;
        $diagnosis = trim($_POST['diagnosis'] ?? '');
        $remarks = trim($_POST['remarks'] ?? '');
        
        if (!$patient_id || !$ward_id || !$bed_id) {
            throw new Exception('Please select patient, ward, and bed.');
        }
        
        // Check if patient is already admitted
        $stmt = $pdo->prepare("SELECT id FROM patient_admissions WHERE patient_id = ? AND admission_status = 'Admitted'");
        $stmt->execute([$patient_id]);
        if ($stmt->fetch()) {
            throw new Exception('This patient is already admitted. Please discharge first.');
        }
        
        // Check if bed is available
        $stmt = $pdo->prepare("SELECT status FROM ward_beds WHERE id = ?");
        $stmt->execute([$bed_id]);
        $bed = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$bed || $bed['status'] !== 'available') {
            throw new Exception('Selected bed is not available.');
        }
        
        // Get IP number prefix from system settings
        $stmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'ip_number_prefix'");
        $ip_prefix = $stmt->fetchColumn() ?: 'IP-';
        
        // Generate IP number
        $prefix_len = strlen($ip_prefix);
        $stmt = $pdo->prepare("SELECT MAX(CAST(SUBSTRING(ip_number, ?) AS UNSIGNED)) as max_num FROM patient_admissions WHERE ip_number LIKE CONCAT(?, '%')");
        $stmt->execute([$prefix_len + 1, $ip_prefix]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $next_num = ($result['max_num'] ?? 0) + 1;
        $ip_number = $ip_prefix . $next_num;
        
        $pdo->beginTransaction();
        
        // Insert admission
        $stmt = $pdo->prepare("
            INSERT INTO patient_admissions 
            (ip_number, patient_id, ward_id, bed_id, admission_date, admission_type, 
             attending_doctor_id, diagnosis, remarks, admission_status, created_by)
            VALUES (?, ?, ?, ?, NOW(), ?, ?, ?, ?, 'Admitted', ?)
        ");
        $stmt->execute([
            $ip_number, $patient_id, $ward_id, $bed_id, $admission_type,
            $attending_doctor_id, $diagnosis, $remarks, $_SESSION['user_id']
        ]);
        
        // Update bed status to occupied
        $stmt = $pdo->prepare("UPDATE ward_beds SET status = 'occupied' WHERE id = ?");
        $stmt->execute([$bed_id]);
        
        $pdo->commit();
        
        header('Location: index.php?success=' . urlencode('Patient admitted successfully. IP #: ' . $ip_number));
        exit;
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error_message = $e->getMessage();
    }
}

// Get wards
$stmt = $pdo->query("SELECT id, name FROM departments WHERE is_ward = 1 AND status = 1 ORDER BY name");
$wards = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get doctors
$stmt = $pdo->query("SELECT id, full_name FROM users WHERE role_id IN (SELECT id FROM roles WHERE name LIKE '%doctor%') AND status = 1 ORDER BY full_name");
$doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Admit Patient';
?>

<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-user-plus me-2 text-success"></i>Admit Patient
        </h3>
        <h6 class="op-7 mb-2">Register a new patient admission</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="index.php" class="btn btn-secondary btn-round">
            <i class="fa fa-arrow-left me-2"></i>Back
        </a>
    </div>
</div>

<?php if ($error_message): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error_message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h4 class="card-title">Admission Details</h4>
    </div>
    <div class="card-body">
        <form method="POST" id="admitForm">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Patient <span class="text-danger">*</span></label>
                        <select name="patient_id" id="patient_id" class="form-select select2" required>
                            <option value="">Search patient...</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Admission Type <span class="text-danger">*</span></label>
                        <select name="admission_type" class="form-select" required>
                            <option value="Elective">Elective</option>
                            <option value="Emergency">Emergency</option>
                            <option value="Referral">Referral</option>
                            <option value="Transfer">Transfer</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Ward <span class="text-danger">*</span></label>
                        <select name="ward_id" id="ward_id" class="form-select" required>
                            <option value="">Select Ward</option>
                            <?php foreach ($wards as $ward): ?>
                            <option value="<?php echo $ward['id']; ?>"><?php echo htmlspecialchars($ward['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Bed <span class="text-danger">*</span></label>
                        <select name="bed_id" id="bed_id" class="form-select" required disabled>
                            <option value="">Select Ward First</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Attending Doctor</label>
                        <select name="attending_doctor_id" class="form-select select2">
                            <option value="">Select Doctor (Optional)</option>
                            <?php foreach ($doctors as $doctor): ?>
                            <option value="<?php echo $doctor['id']; ?>"><?php echo htmlspecialchars($doctor['full_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Provisional Diagnosis</label>
                <textarea name="diagnosis" class="form-control" rows="2" placeholder="Enter provisional diagnosis"></textarea>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Remarks</label>
                <textarea name="remarks" class="form-control" rows="2" placeholder="Additional notes"></textarea>
            </div>
            
            <div class="mt-4">
                <button type="submit" class="btn btn-success btn-lg">
                    <i class="fas fa-user-plus me-2"></i>Admit Patient
                </button>
                <a href="index.php" class="btn btn-secondary btn-lg ms-2">Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
$(document).ready(function() {
    // Initialize Select2 for patient search
    $('#patient_id').select2({
        placeholder: 'Search by name or UHID...',
        minimumInputLength: 2,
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
    
    // Initialize Select2 for Ward
    $('#ward_id').select2({
        theme: 'bootstrap-5',
        placeholder: 'Search ward...',
        allowClear: true,
        width: '100%'
    });
    
    // Initialize Select2 for Bed
    $('#bed_id').select2({
        theme: 'bootstrap-5',
        placeholder: 'Select Ward First',
        width: '100%'
    });
    
    // Ward change - load available beds
    $('#ward_id').change(function() {
        var wardId = $(this).val();
        var bedSelect = $('#bed_id');
        
        // Destroy existing Select2 instance
        if (bedSelect.hasClass('select2-hidden-accessible')) {
            bedSelect.select2('destroy');
        }
        
        bedSelect.html('<option value="">Loading...</option>').prop('disabled', true);
        
        if (!wardId) {
            bedSelect.html('<option value="">Select Ward First</option>');
            bedSelect.select2({
                theme: 'bootstrap-5',
                placeholder: 'Select Ward First',
                width: '100%'
            });
            return;
        }
        
        $.ajax({
            url: 'ajax/get_beds.php',
            data: { ward_id: wardId },
            dataType: 'json',
            success: function(beds) {
                var options = '<option value="">Select Bed</option>';
                beds.forEach(function(bed) {
                    var label = 'Bed ' + bed.bed_number;
                    if (bed.room_number) label += ' (Room ' + bed.room_number + ')';
                    label += ' - ' + bed.bed_type;
                    options += '<option value="' + bed.id + '">' + label + '</option>';
                });
                bedSelect.html(options).prop('disabled', false);
                
                // Reinitialize Select2 with new options
                bedSelect.select2({
                    theme: 'bootstrap-5',
                    placeholder: 'Search bed...',
                    allowClear: true,
                    width: '100%'
                });
            },
            error: function() {
                bedSelect.html('<option value="">Error loading beds</option>');
                bedSelect.select2({
                    theme: 'bootstrap-5',
                    placeholder: 'Error loading beds',
                    width: '100%'
                });
            }
        });
    });
    
    // Initialize Select2 for doctor
    $('select.select2').not('#patient_id').not('#ward_id').not('#bed_id').select2({
        theme: 'bootstrap-5',
        allowClear: true,
        width: '100%'
    });
});
</script>
