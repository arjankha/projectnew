<?php
require_once '../config/config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/permission_check.php';

$pageTitle = "Fee Structure Management";

// Check permission for this page
checkPagePermission('outpatient.fees.view');

// Check if user has permission to view fee structure
if (!hasPermission('outpatient.fees.view')) {
    header('Location: ../403.php');
    exit();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        $pdo = getDatabaseConnection();
        
        if ($_POST['action'] === 'bulk_update') {
            $pdo->beginTransaction();
            
            foreach ($_POST['fees'] as $doctor_id => $fees) {
                foreach ($fees as $fee_type => $amount) {
                    if (!empty($amount) && $amount > 0) {
                        $stmt = $pdo->prepare("
                            INSERT INTO doctor_fees (doctor_id, fee_type, amount, updated_by, updated_at) 
                            VALUES (?, ?, ?, ?, NOW())
                            ON DUPLICATE KEY UPDATE 
                            amount = VALUES(amount), 
                            updated_by = VALUES(updated_by), 
                            updated_at = VALUES(updated_at)
                        ");
                        $stmt->execute([$doctor_id, $fee_type, $amount, $_SESSION['user_id']]);
                    }
                }
            }
            
            $pdo->commit();
            $success_message = "Fee structure updated successfully for all doctors!";
        }
        
    } catch (Exception $e) {
        if (isset($pdo)) {
            $pdo->rollBack();
        }
        $error_message = "Error updating fees: " . $e->getMessage();
    }
}

try {
    $pdo = getDatabaseConnection();
    
    // Get all doctors with their current fees
    $stmt = $pdo->query("
        SELECT 
            e.id,
            e.first_name,
            e.last_name,
            e.salutation,
            e.medical_specialization,
            d.name as department_name,
            GROUP_CONCAT(
                CONCAT(df.fee_type, ':', df.amount) 
                SEPARATOR '|'
            ) as current_fees
        FROM employees e
        LEFT JOIN departments d ON e.department_id = d.id
        LEFT JOIN doctor_fees df ON e.id = df.doctor_id AND df.status = 'active'
        WHERE e.status = 'active' 
        AND (e.medical_license_type = 'doctor' OR e.position LIKE '%doctor%')
        GROUP BY e.id
        ORDER BY e.first_name, e.last_name
    ");
    
    $doctors = $stmt->fetchAll();
    
    // Parse current fees
    foreach ($doctors as &$doctor) {
        $doctor['fees'] = [];
        if ($doctor['current_fees']) {
            $fee_pairs = explode('|', $doctor['current_fees']);
            foreach ($fee_pairs as $pair) {
                list($type, $amount) = explode(':', $pair);
                $doctor['fees'][$type] = $amount;
            }
        }
    }
    
} catch (Exception $e) {
    $doctors = [];
    $error_message = $e->getMessage();
}

$fee_types = [
    'consultation' => ['name' => 'Consultation', 'color' => 'primary', 'icon' => 'fa-user-md'],
    'followup' => ['name' => 'Follow-up', 'color' => 'success', 'icon' => 'fa-redo'],
    'emergency' => ['name' => 'Emergency', 'color' => 'danger', 'icon' => 'fa-exclamation-triangle'],
    'specialist' => ['name' => 'Specialist', 'color' => 'info', 'icon' => 'fa-stethoscope'],
    'procedure' => ['name' => 'Procedure', 'color' => 'warning', 'icon' => 'fa-tools']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' . APP_NAME : APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <?php include '../includes/favicon.php'; ?>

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
    
    <style>
        .page-header {
            background: linear-gradient(135deg, #1f8ef1 0%, #1572e8 100%);
            color: white;
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        .fee-input {
            max-width: 120px;
        }
        .doctor-row {
            transition: background-color 0.3s ease;
        }
        .doctor-row:hover {
            background-color: rgba(0,0,0,0.02);
        }
        .fee-type-header {
            writing-mode: vertical-rl;
            text-orientation: mixed;
            padding: 15px 5px;
            min-height: 120px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .sticky-header {
            position: sticky;
            top: 0;
            z-index: 10;
            background: white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <!-- Sidebar -->
        <?php include '../includes/sidebar.php'; ?>
        <!-- End Sidebar -->

        <div class="main-panel">
            <!-- Navbar Header -->
            <?php include '../includes/navbar.php'; ?>
            <!-- End Navbar -->

            <div class="container">
                <div class="page-inner">
                    <!-- Page Header -->
                    <div class="page-header">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h1 class="mb-2">
                                    <i class="fas fa-dollar-sign me-2"></i>
                                    Fee Structure Management
                                </h1>
                                <p class="mb-0 opacity-75">Manage consultation fees for all doctors</p>
                            </div>
                            <div class="col-md-4 text-end">
                                <a href="doctors.php" class="btn btn-light btn-sm me-2">
                                    <i class="fas fa-user-md me-1"></i>Doctors
                                </a>
                                <a href="index.php" class="btn btn-outline-light btn-sm">
                                    <i class="fas fa-home me-1"></i>Dashboard
                                </a>
                            </div>
                        </div>
                    </div>
        <?php if (isset($success_message)): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle me-2"></i>
            <?php echo htmlspecialchars($success_message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle me-2"></i>
            <?php echo htmlspecialchars($error_message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <div class="row align-items-center">
                    <div class="col">
                        <h5 class="mb-0">
                            <i class="fas fa-table me-2"></i>
                            Bulk Fee Structure Management
                        </h5>
                    </div>
                    <div class="col-auto">
                        <small class="text-muted">Manage fees for <?php echo count($doctors); ?> doctors</small>
                    </div>
                </div>
            </div>
            
            <?php if (empty($doctors)): ?>
            <div class="card-body text-center py-5">
                <i class="fas fa-user-md fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No Doctors Found</h5>
                <p class="text-muted">Please add doctors through the HR module first.</p>
            </div>
            <?php else: ?>
            <div class="card-body p-0">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="bulk_update">
                    
                    <div class="table-responsive">
                        <table class="table table-bordered mb-0">
                            <thead class="sticky-header">
                                <tr class="table-light">
                                    <th style="min-width: 200px;">Doctor</th>
                                    <?php foreach ($fee_types as $type => $config): ?>
                                    <th class="text-center fee-type-header bg-<?php echo $config['color']; ?> text-white">
                                        <div>
                                            <i class="fas <?php echo $config['icon']; ?> mb-2"></i><br>
                                            <strong><?php echo $config['name']; ?></strong><br>
                                            <small>Fee (₹)</small>
                                        </div>
                                    </th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($doctors as $doctor): ?>
                                <tr class="doctor-row">
                                    <td class="align-middle">
                                        <div class="d-flex align-items-center">
                                            <div class="avatar bg-primary text-white rounded-circle me-3 d-flex align-items-center justify-content-center" style="width: 35px; height: 35px; font-size: 14px;">
                                                <?php echo strtoupper(substr($doctor['first_name'], 0, 1) . substr($doctor['last_name'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <strong><?php echo htmlspecialchars($doctor['salutation'] ?? 'Dr.') . ' ' . htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']); ?></strong>
                                                <br>
                                                <small class="text-muted">
                                                    <?php echo htmlspecialchars($doctor['department_name'] ?: 'No Department'); ?>
                                                    <?php if ($doctor['medical_specialization']): ?>
                                                    • <?php echo htmlspecialchars($doctor['medical_specialization']); ?>
                                                    <?php endif; ?>
                                                </small>
                                            </div>
                                        </div>
                                    </td>
                                    <?php foreach ($fee_types as $type => $config): ?>
                                    <td class="text-center align-middle">
                                        <div class="input-group input-group-sm" style="max-width: 130px; margin: 0 auto;">
                                            <span class="input-group-text">₹</span>
                                            <input type="number" 
                                                   class="form-control text-center fee-input" 
                                                   name="fees[<?php echo $doctor['id']; ?>][<?php echo $type; ?>]"
                                                   value="<?php echo $doctor['fees'][$type] ?? ''; ?>"
                                                   placeholder="0.00"
                                                   min="0" 
                                                   step="0.01">
                                        </div>
                                    </td>
                                    <?php endforeach; ?>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="card-footer bg-light">
                        <div class="row align-items-center">
                            <div class="col">
                                <small class="text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Enter fees in Indian Rupees (₹). Leave blank to keep existing fees unchanged.
                                </small>
                            </div>
                            <div class="col-auto">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i>
                                    Save All Fees
                                </button>
                                <button type="button" class="btn btn-outline-secondary ms-2" onclick="clearAllFees()">
                                    <i class="fas fa-eraser me-1"></i>
                                    Clear All
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <?php endif; ?>
        </div>

        <!-- Fee Templates -->
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-light">
                        <h6 class="mb-0">
                            <i class="fas fa-magic me-2"></i>
                            Quick Fee Templates
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-6">
                                <button class="btn btn-outline-primary btn-sm w-100 mb-2" onclick="applyTemplate('basic')">
                                    Basic (₹300/200/500)
                                </button>
                            </div>
                            <div class="col-6">
                                <button class="btn btn-outline-success btn-sm w-100 mb-2" onclick="applyTemplate('standard')">
                                    Standard (₹500/300/800)
                                </button>
                            </div>
                            <div class="col-6">
                                <button class="btn btn-outline-info btn-sm w-100 mb-2" onclick="applyTemplate('premium')">
                                    Premium (₹800/500/1200)
                                </button>
                            </div>
                            <div class="col-6">
                                <button class="btn btn-outline-warning btn-sm w-100 mb-2" onclick="applyTemplate('specialist')">
                                    Specialist (₹1000/600/1500)
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-light">
                        <h6 class="mb-0">
                            <i class="fas fa-chart-pie me-2"></i>
                            Fee Summary
                        </h6>
                    </div>
                    <div class="card-body">
                        <div id="feeSummary">
                            <p class="text-muted text-center">
                                <i class="fas fa-calculator fa-2x mb-2"></i><br>
                                Fee summary will appear here<br>
                                <small>Enter fees to see statistics</small>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
                </div>
            </div>

            <!-- Footer -->
            <?php include '../includes/footer.php'; ?>
        </div>
    </div>

    <!-- Core JS Files -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>

    <!-- jQuery Scrollbar -->
    <script src="<?php echo asset('js/plugin/jquery-scrollbar/jquery.scrollbar.min.js'); ?>"></script>

    <!-- Kaiadmin JS -->
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>
    
    <script>
        const feeTemplates = {
            basic: { consultation: 300, followup: 200, emergency: 500, specialist: 400, procedure: 600 },
            standard: { consultation: 500, followup: 300, emergency: 800, specialist: 700, procedure: 1000 },
            premium: { consultation: 800, followup: 500, emergency: 1200, specialist: 1000, procedure: 1500 },
            specialist: { consultation: 1000, followup: 600, emergency: 1500, specialist: 1200, procedure: 2000 }
        };

        function applyTemplate(templateName) {
            const template = feeTemplates[templateName];
            
            if (confirm(`Apply ${templateName} fee template to all doctors?`)) {
                Object.keys(template).forEach(feeType => {
                    $(`.fee-input[name*="[${feeType}]"]`).val(template[feeType]);
                });
                
                updateFeeSummary();
                
                // Show confirmation
                const alert = $(`
                    <div class="alert alert-info alert-dismissible fade show">
                        <i class="fas fa-magic me-2"></i>
                        ${templateName.charAt(0).toUpperCase() + templateName.slice(1)} template applied to all doctors!
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                `);
                
                $('.container > .card').first().before(alert);
                setTimeout(() => alert.alert('close'), 3000);
            }
        }

        function clearAllFees() {
            if (confirm('Clear all fee inputs? This will not affect saved fees until you submit the form.')) {
                $('.fee-input').val('');
                updateFeeSummary();
            }
        }

        function updateFeeSummary() {
            const feesByType = {};
            const totalsByDoctor = {};
            
            $('.fee-input').each(function() {
                const value = parseFloat($(this).val()) || 0;
                const name = $(this).attr('name');
                const matches = name.match(/fees\[(\d+)\]\[(\w+)\]/);
                
                if (matches && value > 0) {
                    const doctorId = matches[1];
                    const feeType = matches[2];
                    
                    if (!feesByType[feeType]) feesByType[feeType] = [];
                    feesByType[feeType].push(value);
                    
                    if (!totalsByDoctor[doctorId]) totalsByDoctor[doctorId] = 0;
                    totalsByDoctor[doctorId] += value;
                }
            });
            
            let summaryHtml = '';
            
            if (Object.keys(feesByType).length > 0) {
                summaryHtml = '<div class="row">';
                
                Object.keys(feesByType).forEach(feeType => {
                    const fees = feesByType[feeType];
                    const avg = fees.reduce((a, b) => a + b, 0) / fees.length;
                    const min = Math.min(...fees);
                    const max = Math.max(...fees);
                    
                    summaryHtml += `
                        <div class="col-12 mb-2">
                            <small class="text-muted text-uppercase">${feeType}</small><br>
                            <strong>₹${avg.toFixed(0)} avg</strong>
                            <small class="text-muted">(₹${min} - ₹${max})</small>
                        </div>
                    `;
                });
                
                summaryHtml += '</div>';
            } else {
                summaryHtml = `
                    <p class="text-muted text-center">
                        <i class="fas fa-calculator fa-2x mb-2"></i><br>
                        Fee summary will appear here<br>
                        <small>Enter fees to see statistics</small>
                    </p>
                `;
            }
            
            $('#feeSummary').html(summaryHtml);
        }

        // Update summary on input change
        $(document).on('input', '.fee-input', updateFeeSummary);

        // Initial summary update
        $(document).ready(updateFeeSummary);
    </script>
</body>
</html>
