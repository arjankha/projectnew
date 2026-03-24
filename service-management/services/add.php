<?php
/**
 * Add Service - With Package Support
 */
$pageTitle = "Add Service";
require_once '../../includes/initial.php';

// Check permission
if (!hasPermission('service_groups.access')) {
    header('Location: ../../403.php');
    exit();
}

$pdo = getDatabaseConnection();

// Pre-select service group if specified
$preselected_service_group = $_GET['service_group'] ?? '';

// Get default currency
$default_currency = getSetting('default_currency') ?: 'NPR';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $code = trim(strtoupper($_POST['code']));
    $description = trim($_POST['description']);
    $instructions = trim($_POST['instructions'] ?? '');
    $service_group_id = !empty($_POST['service_group_id']) ? $_POST['service_group_id'] : null;
    $fee_amount = floatval($_POST['fee_amount']);
    $status = $_POST['status'];
    $is_registration_service = isset($_POST['is_registration_service']) ? 1 : 0;
    $allow_app_booking = isset($_POST['allow_app_booking']) ? 1 : 0;
    $is_package = isset($_POST['is_package']) ? 1 : 0;
    
    // Package fields
    $target_gender = $is_package ? ($_POST['target_gender'] ?? 'all') : 'all';
    $target_age_from = $is_package && !empty($_POST['target_age_from']) ? intval($_POST['target_age_from']) : null;
    $target_age_to = $is_package && !empty($_POST['target_age_to']) ? intval($_POST['target_age_to']) : null;
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $package_services = isset($_POST['package_services']) ? $_POST['package_services'] : [];
    $package_quantities = isset($_POST['package_quantities']) ? $_POST['package_quantities'] : [];
    
    try {
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("
            INSERT INTO services (
                name, code, description, instructions, service_group_id, fee_amount, status, 
                is_registration_service, allow_app_booking, is_package, 
                target_gender, target_age_from, target_age_to, 
                is_featured, created_by, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([
            $name, $code, $description, $instructions, $service_group_id, $fee_amount, $status,
            $is_registration_service, $allow_app_booking, $is_package,
            $target_gender, $target_age_from, $target_age_to,
            $is_featured, $_SESSION['user_id']
        ]);
        
        $service_id = $pdo->lastInsertId();
        
        // If package, add included services and calculate total value
        if ($is_package && !empty($package_services)) {
            $ps_stmt = $pdo->prepare("INSERT INTO package_services (package_id, service_id, quantity, display_order) VALUES (?, ?, ?, ?)");
            foreach ($package_services as $index => $included_service_id) {
                $qty = isset($package_quantities[$index]) ? intval($package_quantities[$index]) : 1;
                $ps_stmt->execute([$service_id, $included_service_id, $qty, $index]);
            }
            
            // Calculate and update package_total_value
            $total_stmt = $pdo->prepare("
                UPDATE services SET package_total_value = (
                    SELECT COALESCE(SUM(ps.quantity * s.fee_amount), 0)
                    FROM package_services ps
                    JOIN services s ON ps.service_id = s.id
                    WHERE ps.package_id = ?
                ) WHERE id = ?
            ");
            $total_stmt->execute([$service_id, $service_id]);
        }
        
        $pdo->commit();
        $_SESSION['success_message'] = "Service added successfully!";
        header('Location: index.php');
        exit();
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error_message = "Error: " . $e->getMessage();
    }
}

// Get service groups for dropdown
$service_groups = $pdo->query("
    SELECT sg.id, sg.name, d.name as division_name 
    FROM service_groups sg 
    LEFT JOIN divisions d ON sg.division_id = d.id
    WHERE sg.status = 'active' 
    ORDER BY d.name, sg.name
")->fetchAll();

// Get all services for package selection (exclude packages), grouped by service group
$all_services = $pdo->query("
    SELECT s.id, s.name, s.code, s.fee_amount, sg.name as group_name, sg.id as group_id
    FROM services s
    LEFT JOIN service_groups sg ON s.service_group_id = sg.id
    WHERE s.status = 'active' AND s.is_package = 0
    ORDER BY sg.name, s.name
")->fetchAll();

// Group services by service group for easier selection
$services_by_group = [];
foreach ($all_services as $svc) {
    $group = $svc['group_name'] ?: 'Ungrouped';
    if (!isset($services_by_group[$group])) {
        $services_by_group[$group] = [];
    }
    $services_by_group[$group][] = $svc;
}
?>

<div class="page-header">
            <h3 class="fw-bold mb-3">Add Service</h3>
            <ul class="breadcrumbs mb-3">
                <li class="nav-home"><a href="../../admin/dashboard.php"><i class="icon-home"></i></a></li>
                <li class="separator"><i class="icon-arrow-right"></i></li>
                <li class="nav-item"><a href="../index.php">Service Management</a></li>
                <li class="separator"><i class="icon-arrow-right"></i></li>
                <li class="nav-item"><a href="index.php">Services</a></li>
                <li class="separator"><i class="icon-arrow-right"></i></li>
                <li class="nav-item"><a href="#">Add</a></li>
            </ul>
        </div>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <form method="POST" id="serviceForm">
            <div class="row">
                <div class="col-md-8">
                    <!-- Basic Info Card -->
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">Service Information</h4>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="form-group">
                                        <label class="form-label">Service Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="name" id="name" required 
                                               value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="form-label">Code <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="code" id="code" required 
                                               style="text-transform: uppercase"
                                               value="<?php echo htmlspecialchars($_POST['code'] ?? ''); ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Description</label>
                                <textarea class="form-control" name="description" rows="2"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Instructions/Guidelines <i class="fas fa-mobile-alt text-muted ms-1" title="Shown in app"></i></label>
                                <textarea class="form-control" name="instructions" rows="3" placeholder="Patient preparation instructions, e.g., 'Fast for 12 hours before test'"><?php echo htmlspecialchars($_POST['instructions'] ?? ''); ?></textarea>
                                <small class="text-muted">These instructions will be shown to patients in the mobile app</small>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label">Service Group <span class="text-danger">*</span></label>
                                        <select class="form-control select2" name="service_group_id" required>
                                            <option value="">Select Service Group</option>
                                            <?php foreach ($service_groups as $group): ?>
                                                <option value="<?php echo $group['id']; ?>" 
                                                    <?php echo (($_POST['service_group_id'] ?? $preselected_service_group) == $group['id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($group['name']); ?>
                                                    <?php if ($group['division_name']): ?>(<?php echo $group['division_name']; ?>)<?php endif; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label class="form-label">Fee (<?php echo $default_currency; ?>) <span class="text-danger">*</span></label>
                                        <input type="number" class="form-control" name="fee_amount" step="0.01" min="0" required
                                               value="<?php echo htmlspecialchars($_POST['fee_amount'] ?? '0'); ?>">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label class="form-label">Status</label>
                                        <select class="form-control" name="status">
                                            <option value="active">Active</option>
                                            <option value="inactive">Inactive</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Options Card -->
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">Service Options</h4>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="is_registration_service" name="is_registration_service" value="1">
                                        <label class="form-check-label" for="is_registration_service">
                                            <strong>Registration Service</strong>
                                        </label>
                                        <small class="d-block text-muted">Used for consultation</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="allow_app_booking" name="allow_app_booking" value="1">
                                        <label class="form-check-label" for="allow_app_booking">
                                            <strong><i class="fas fa-mobile-alt text-primary"></i> Allow App Booking</strong>
                                        </label>
                                        <small class="d-block text-muted">Patients can book via app</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="is_package" name="is_package" value="1">
                                        <label class="form-check-label" for="is_package">
                                            <strong><i class="fas fa-box text-success"></i> Is Package</strong>
                                        </label>
                                        <small class="d-block text-muted">Bundle of services</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Package Details Card (Hidden by default) -->
                    <div class="card" id="packageCard" style="display: none;">
                        <div class="card-header bg-success text-white">
                            <h4 class="card-title mb-0"><i class="fas fa-box"></i> Package Details</h4>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="form-label">Target Gender</label>
                                        <select class="form-control" name="target_gender">
                                            <option value="all">All</option>
                                            <option value="male">Male</option>
                                            <option value="female">Female</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="form-label">Target Age From</label>
                                        <input type="number" class="form-control" name="target_age_from" min="0" max="120"
                                               placeholder="e.g., 18"
                                               value="<?php echo htmlspecialchars($_POST['target_age_from'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="form-label">Target Age To</label>
                                        <input type="number" class="form-control" name="target_age_to" min="0" max="120"
                                               placeholder="e.g., 60"
                                               value="<?php echo htmlspecialchars($_POST['target_age_to'] ?? ''); ?>">
                                        <small class="text-muted">Leave empty for no limit</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="is_featured" name="is_featured" value="1">
                                        <label class="form-check-label" for="is_featured">
                                            <strong><i class="fas fa-star text-warning"></i> Featured Package</strong>
                                        </label>
                                        <small class="d-block text-muted">Show prominently in app</small>
                                    </div>
                                </div>
                            </div>
                            
                            <hr>
                            
                            <!-- Included Services -->
                            <div class="form-group">
                                <label class="form-label"><i class="fas fa-list"></i> Included Services <span class="text-danger">*</span></label>
                                <p class="text-muted small mb-2">Select services to include in this package. The total value will be calculated automatically.</p>
                                
                                <div class="row mb-2">
                                    <div class="col-md-8">
                                        <select class="form-control" id="service_selector">
                                            <option value="">-- Search and select a service --</option>
                                            <?php foreach ($services_by_group as $group => $services): ?>
                                                <optgroup label="<?php echo htmlspecialchars($group); ?>">
                                                    <?php foreach ($services as $svc): ?>
                                                        <option value="<?php echo $svc['id']; ?>" 
                                                                data-name="<?php echo htmlspecialchars($svc['name']); ?>"
                                                                data-code="<?php echo htmlspecialchars($svc['code']); ?>"
                                                                data-fee="<?php echo $svc['fee_amount']; ?>">
                                                            <?php echo htmlspecialchars($svc['name']); ?> 
                                                            (<?php echo $svc['code']; ?>) - <?php echo $default_currency; ?> <?php echo number_format($svc['fee_amount'], 2); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </optgroup>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <button type="button" class="btn btn-success w-100" id="addServiceBtn">
                                            <i class="fas fa-plus"></i> Add Service
                                        </button>
                                    </div>
                                </div>
                                
                                <!-- Selected Services Table -->
                                <div class="table-responsive">
                                    <table class="table table-bordered table-sm" id="selectedServicesTable">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Service</th>
                                                <th width="100">Qty</th>
                                                <th width="120">Price</th>
                                                <th width="120">Subtotal</th>
                                                <th width="50"></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <!-- Services will be added here dynamically -->
                                        </tbody>
                                        <tfoot class="table-secondary">
                                            <tr>
                                                <th colspan="3" class="text-end">Total Value:</th>
                                                <th id="totalValue"><?php echo $default_currency; ?> 0.00</th>
                                                <th></th>
                                            </tr>
                                            <tr class="table-success">
                                                <th colspan="3" class="text-end">Package Price:</th>
                                                <th id="packagePriceDisplay"><?php echo $default_currency; ?> 0.00</th>
                                                <th></th>
                                            </tr>
                                            <tr class="table-warning">
                                                <th colspan="3" class="text-end">Savings:</th>
                                                <th id="savingsDisplay"><?php echo $default_currency; ?> 0.00</th>
                                                <th></th>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                                <small class="text-muted">Add services that will be included when patient purchases this package</small>
                            </div>
                        </div>
                    </div>

                    <!-- Submit -->
                    <div class="card">
                        <div class="card-body">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Add Service
                            </button>
                            <a href="index.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">Help</h4>
                        </div>
                        <div class="card-body">
                            <h6><i class="fas fa-mobile-alt text-primary"></i> Allow App Booking</h6>
                            <p class="small text-muted">When enabled, patients can see and book this service directly from the mobile app.</p>
                            
                            <h6><i class="fas fa-box text-success"></i> Package</h6>
                            <p class="small text-muted">A package bundles multiple services together at a discounted price. Patients purchase once and use services within validity period.</p>
                            
                            <h6><i class="fas fa-star text-warning"></i> Featured</h6>
                            <p class="small text-muted">Featured packages appear prominently on the app home screen.</p>
                        </div>
                    </div>
                </div>
            </div>
        </form>

<script>
// Wait for jQuery to be available (loaded after this in footer)
document.addEventListener('DOMContentLoaded', function() {
    function initWhenReady() {
        if (typeof jQuery === 'undefined') {
            setTimeout(initWhenReady, 50);
            return;
        }
        
        $(function() {
            const currency = '<?php echo $default_currency; ?>';
            let selectedServices = [];
            
            // Initialize Select2
            $('.select2').select2({
                placeholder: "Select...",
                allowClear: true,
                width: '100%'
            });
            
            // Initialize Select2 for service selector with search
            $('#service_selector').select2({
                placeholder: "Search and select a service...",
                allowClear: true,
                width: '100%',
                dropdownParent: $('#packageCard')
            });
            
            // Toggle package card
            $('#is_package').change(function() {
                if ($(this).is(':checked')) {
                    $('#packageCard').slideDown();
                } else {
                    $('#packageCard').slideUp();
                }
            });
            
            // Add service to package
            $('#addServiceBtn').click(function() {
                const selector = $('#service_selector');
                const selectedOption = selector.find('option:selected');
                const serviceId = selector.val();
                
                if (!serviceId) {
                    alert('Please select a service first');
                    return;
                }
                
                // Check if already added
                if (selectedServices.find(s => s.id == serviceId)) {
                    alert('This service is already added. You can adjust the quantity.');
                    selector.val(null).trigger('change');
                    return;
                }
                
                const service = {
                    id: serviceId,
                    name: selectedOption.data('name'),
                    code: selectedOption.data('code'),
                    fee: parseFloat(selectedOption.data('fee')),
                    qty: 1
                };
                
                selectedServices.push(service);
                renderServicesTable();
                selector.val(null).trigger('change');
            });
            
            // Render services table
            function renderServicesTable() {
                const tbody = $('#selectedServicesTable tbody');
                tbody.empty();
                
                if (selectedServices.length === 0) {
                    tbody.append('<tr><td colspan="5" class="text-center text-muted">No services added yet</td></tr>');
                } else {
                    selectedServices.forEach((svc, index) => {
                        const subtotal = svc.fee * svc.qty;
                        tbody.append(`
                            <tr>
                                <td>
                                    <strong>${svc.name}</strong><br>
                                    <small class="text-muted">${svc.code}</small>
                                    <input type="hidden" name="package_services[]" value="${svc.id}">
                                    <input type="hidden" name="package_quantities[]" value="${svc.qty}">
                                </td>
                                <td>
                                    <input type="number" class="form-control form-control-sm qty-input" 
                                           value="${svc.qty}" min="1" max="99" data-index="${index}">
                                </td>
                                <td>${currency} ${svc.fee.toFixed(2)}</td>
                                <td>${currency} ${subtotal.toFixed(2)}</td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-danger remove-service" data-index="${index}">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </td>
                            </tr>
                        `);
                    });
                }
                
                calculateTotals();
            }
            
            // Calculate totals
            function calculateTotals() {
                let totalValue = 0;
                selectedServices.forEach(svc => {
                    totalValue += svc.fee * svc.qty;
                });
                
                const packagePrice = parseFloat($('input[name="fee_amount"]').val()) || 0;
                const savings = totalValue - packagePrice;
                
                $('#totalValue').text(currency + ' ' + totalValue.toFixed(2));
                $('#packagePriceDisplay').text(currency + ' ' + packagePrice.toFixed(2));
                $('#savingsDisplay').text(currency + ' ' + savings.toFixed(2));
                
                // Update regular price suggestion
                if (totalValue > 0 && !$('input[name="package_regular_price"]').val()) {
                    $('input[name="package_regular_price"]').val(totalValue.toFixed(2));
                }
            }
            
            // Handle quantity change
            $(document).on('change', '.qty-input', function() {
                const index = $(this).data('index');
                const qty = parseInt($(this).val()) || 1;
                selectedServices[index].qty = qty;
                renderServicesTable();
            });
            
            // Handle remove service
            $(document).on('click', '.remove-service', function() {
                const index = $(this).data('index');
                selectedServices.splice(index, 1);
                renderServicesTable();
            });
            
            // Update totals when package price changes
            $('input[name="fee_amount"]').on('input', function() {
                calculateTotals();
            });
            
            // Auto-generate code from name
            $('#name').on('input', function() {
                if ($('#code').val() === '') {
                    let code = $(this).val().toUpperCase()
                        .replace(/[^A-Z0-9\s]/g, '')
                        .replace(/\s+/g, '-')
                        .substring(0, 20);
                    $('#code').val(code);
                }
            });
            
            // Make code uppercase
            $('#code').on('input', function() {
                $(this).val($(this).val().toUpperCase());
            });
            
            // Initial render
            renderServicesTable();
        });
    }
    
    initWhenReady();
});
</script>
