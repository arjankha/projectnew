<?php
/**
 * Edit Service - With Package Support
 */
$pageTitle = "Edit Service";
require_once '../../includes/initial.php';

// Check permission
if (!hasPermission('service_groups.access')) {
    header('Location: ../../403.php');
    exit();
}

$pdo = getDatabaseConnection();
$service_id = $_GET['id'] ?? 0;

// Fetch service data with all fields
$stmt = $pdo->prepare("SELECT * FROM services WHERE id = ?");
$stmt->execute([$service_id]);
$service = $stmt->fetch();

if (!$service) {
    $_SESSION['error_message'] = "Service not found.";
    header('Location: index.php');
    exit();
}

// Get default currency
$default_currency = getSetting('default_currency') ?: 'NPR';

// Get existing package services if this is a package
$existing_package_services = [];
if ($service['is_package']) {
    $ps_stmt = $pdo->prepare("
        SELECT ps.service_id, ps.quantity, s.name, s.code, s.fee_amount 
        FROM package_services ps 
        JOIN services s ON ps.service_id = s.id 
        WHERE ps.package_id = ? 
        ORDER BY ps.display_order
    ");
    $ps_stmt->execute([$service_id]);
    $existing_package_services = $ps_stmt->fetchAll();
}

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
            UPDATE services SET
                name = ?, code = ?, description = ?, instructions = ?, service_group_id = ?, fee_amount = ?, status = ?,
                is_registration_service = ?, allow_app_booking = ?, is_package = ?,
                target_gender = ?, target_age_from = ?, target_age_to = ?,
                is_featured = ?, updated_at = NOW()
            WHERE id = ?
        ");
        
        $stmt->execute([
            $name, $code, $description, $instructions, $service_group_id, $fee_amount, $status,
            $is_registration_service, $allow_app_booking, $is_package,
            $target_gender, $target_age_from, $target_age_to,
            $is_featured, $service_id
        ]);
        
        // Update package services
        $pdo->prepare("DELETE FROM package_services WHERE package_id = ?")->execute([$service_id]);
        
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
        } else {
            // Clear total value if not a package
            $pdo->prepare("UPDATE services SET package_total_value = NULL WHERE id = ?")->execute([$service_id]);
        }
        
        $pdo->commit();
        $_SESSION['success_message'] = "Service updated successfully!";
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

// Get all services for package selection (exclude packages and self), grouped by service group
$all_services = $pdo->query("
    SELECT s.id, s.name, s.code, s.fee_amount, sg.name as group_name, sg.id as group_id
    FROM services s
    LEFT JOIN service_groups sg ON s.service_group_id = sg.id
    WHERE s.status = 'active' AND s.is_package = 0 AND s.id != $service_id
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
            <h3 class="fw-bold mb-3">Edit Service</h3>
            <ul class="breadcrumbs mb-3">
                <li class="nav-home"><a href="../../admin/dashboard.php"><i class="icon-home"></i></a></li>
                <li class="separator"><i class="icon-arrow-right"></i></li>
                <li class="nav-item"><a href="../index.php">Service Management</a></li>
                <li class="separator"><i class="icon-arrow-right"></i></li>
                <li class="nav-item"><a href="index.php">Services</a></li>
                <li class="separator"><i class="icon-arrow-right"></i></li>
                <li class="nav-item"><a href="#">Edit</a></li>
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
                                               value="<?php echo htmlspecialchars($_POST['name'] ?? $service['name']); ?>">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="form-label">Code <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="code" id="code" required 
                                               style="text-transform: uppercase"
                                               value="<?php echo htmlspecialchars($_POST['code'] ?? $service['code']); ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Description</label>
                                <textarea class="form-control" name="description" rows="2"><?php echo htmlspecialchars($_POST['description'] ?? $service['description']); ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Instructions/Guidelines <i class="fas fa-mobile-alt text-muted ms-1" title="Shown in app"></i></label>
                                <textarea class="form-control" name="instructions" rows="3" placeholder="Patient preparation instructions, e.g., 'Fast for 12 hours before test'"><?php echo htmlspecialchars($_POST['instructions'] ?? $service['instructions'] ?? ''); ?></textarea>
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
                                                    <?php echo (($_POST['service_group_id'] ?? $service['service_group_id']) == $group['id']) ? 'selected' : ''; ?>>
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
                                               value="<?php echo htmlspecialchars($_POST['fee_amount'] ?? $service['fee_amount']); ?>">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label class="form-label">Status</label>
                                        <select class="form-control" name="status">
                                            <option value="active" <?php echo (($_POST['status'] ?? $service['status']) == 'active') ? 'selected' : ''; ?>>Active</option>
                                            <option value="inactive" <?php echo (($_POST['status'] ?? $service['status']) == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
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
                                        <input class="form-check-input" type="checkbox" id="is_registration_service" name="is_registration_service" value="1"
                                               <?php echo (($_POST['is_registration_service'] ?? $service['is_registration_service']) == 1) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="is_registration_service">
                                            <strong>Registration Service</strong>
                                        </label>
                                        <small class="d-block text-muted">Used for consultation</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="allow_app_booking" name="allow_app_booking" value="1"
                                               <?php echo (($_POST['allow_app_booking'] ?? $service['allow_app_booking']) == 1) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="allow_app_booking">
                                            <strong><i class="fas fa-mobile-alt text-primary"></i> Allow App Booking</strong>
                                        </label>
                                        <small class="d-block text-muted">Patients can book via app</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="is_package" name="is_package" value="1"
                                               <?php echo (($_POST['is_package'] ?? $service['is_package']) == 1) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="is_package">
                                            <strong><i class="fas fa-box text-success"></i> Is Package</strong>
                                        </label>
                                        <small class="d-block text-muted">Bundle of services</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Package Details Card -->
                    <div class="card" id="packageCard" style="<?php echo $service['is_package'] ? '' : 'display: none;'; ?>">
                        <div class="card-header bg-success text-white">
                            <h4 class="card-title mb-0"><i class="fas fa-box"></i> Package Details</h4>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="form-label">Target Gender</label>
                                        <select class="form-control" name="target_gender">
                                            <option value="all" <?php echo (($_POST['target_gender'] ?? $service['target_gender']) == 'all') ? 'selected' : ''; ?>>All</option>
                                            <option value="male" <?php echo (($_POST['target_gender'] ?? $service['target_gender']) == 'male') ? 'selected' : ''; ?>>Male</option>
                                            <option value="female" <?php echo (($_POST['target_gender'] ?? $service['target_gender']) == 'female') ? 'selected' : ''; ?>>Female</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="form-label">Target Age From</label>
                                        <input type="number" class="form-control" name="target_age_from" min="0" max="120"
                                               placeholder="e.g., 18"
                                               value="<?php echo htmlspecialchars($_POST['target_age_from'] ?? $service['target_age_from'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="form-label">Target Age To</label>
                                        <input type="number" class="form-control" name="target_age_to" min="0" max="120"
                                               placeholder="e.g., 60"
                                               value="<?php echo htmlspecialchars($_POST['target_age_to'] ?? $service['target_age_to'] ?? ''); ?>">
                                        <small class="text-muted">Leave empty for no limit</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="is_featured" name="is_featured" value="1"
                                               <?php echo (($_POST['is_featured'] ?? $service['is_featured']) == 1) ? 'checked' : ''; ?>>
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
                                <label class="form-label"><i class="fas fa-list"></i> Add Services to Package</label>
                                <div class="input-group">
                                    <select class="form-control select2" id="serviceSelector" style="width: calc(100% - 80px);">
                                        <option value="">-- Search and select a service --</option>
                                        <?php foreach ($services_by_group as $group_name => $services): ?>
                                            <optgroup label="<?php echo htmlspecialchars($group_name); ?>">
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
                                    <button type="button" class="btn btn-success" id="addServiceBtn">
                                        <i class="fas fa-plus"></i> Add
                                    </button>
                                </div>
                            </div>
                            
                            <!-- Selected Services Table -->
                            <div class="table-responsive mt-3">
                                <table class="table table-bordered table-sm" id="packageServicesTable">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Service</th>
                                            <th style="width: 100px;">Qty</th>
                                            <th style="width: 120px;">Unit Price</th>
                                            <th style="width: 120px;">Subtotal</th>
                                            <th style="width: 50px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="selectedServicesBody">
                                        <!-- Populated by JavaScript -->
                                    </tbody>
                                    <tfoot class="table-light">
                                        <tr>
                                            <td colspan="3" class="text-end"><strong>Total Value:</strong></td>
                                            <td id="totalValue"><strong><?php echo $default_currency; ?> 0.00</strong></td>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                            <small class="text-muted">Add services and specify quantities. Set package price above to offer a discount.</small>
                            
                            <!-- Hidden container for form submission -->
                            <div id="hiddenInputsContainer"></div>
                        </div>
                    </div>

                    <!-- Submit -->
                    <div class="card">
                        <div class="card-body">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update Service
                            </button>
                            <a href="index.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Back to List
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">Service Info</h4>
                        </div>
                        <div class="card-body">
                            <table class="table table-sm">
                                <tr>
                                    <td><strong>Created:</strong></td>
                                    <td><?php echo date('M d, Y g:i A', strtotime($service['created_at'])); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Updated:</strong></td>
                                    <td><?php echo date('M d, Y g:i A', strtotime($service['updated_at'])); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Fee:</strong></td>
                                    <td><strong><?php echo $default_currency; ?> <?php echo number_format($service['fee_amount'], 2); ?></strong></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">Help</h4>
                        </div>
                        <div class="card-body">
                            <h6><i class="fas fa-mobile-alt text-primary"></i> Allow App Booking</h6>
                            <p class="small text-muted">When enabled, patients can see and book this service directly from the mobile app.</p>
                            
                            <h6><i class="fas fa-box text-success"></i> Package</h6>
                            <p class="small text-muted">A package bundles multiple services together.</p>
                        </div>
                    </div>
                </div>
            </div>
        </form>

<script>
// Wait for jQuery to be available (loaded after this in footer)
document.addEventListener('DOMContentLoaded', function() {
    // Check if jQuery is loaded, if not wait for it
    function initWhenReady() {
        if (typeof jQuery === 'undefined') {
            setTimeout(initWhenReady, 50);
            return;
        }
        
        $(function() {
            const currency = '<?php echo $default_currency; ?>';
            
            // Initialize Select2
            $('.select2').select2({
                placeholder: "Select...",
                allowClear: true,
                width: '100%'
            });
            
            // Initialize Select2 for service selector with search
            $('#serviceSelector').select2({
                placeholder: "Search and select a service...",
                allowClear: true,
                width: 'resolve',
                dropdownParent: $('#packageCard')
            });
            
            // Package services management
            let selectedServices = [];
            
            // Pre-populate with existing package services
            <?php if (!empty($existing_package_services)): ?>
            selectedServices = [
                <?php foreach ($existing_package_services as $ps): ?>
                {
                    id: <?php echo $ps['service_id']; ?>,
                    name: "<?php echo addslashes($ps['name']); ?>",
                    code: "<?php echo addslashes($ps['code']); ?>",
                    fee: <?php echo $ps['fee_amount']; ?>,
                    quantity: <?php echo $ps['quantity']; ?>
                },
                <?php endforeach; ?>
            ];
            <?php endif; ?>
            
            function renderServicesTable() {
                const tbody = $('#selectedServicesBody');
                const hiddenContainer = $('#hiddenInputsContainer');
                tbody.empty();
                hiddenContainer.empty();
                
                let totalValue = 0;
                
                if (selectedServices.length === 0) {
                    tbody.html('<tr><td colspan="5" class="text-center text-muted">No services added yet</td></tr>');
                } else {
                    selectedServices.forEach((service, index) => {
                        const subtotal = service.fee * service.quantity;
                        totalValue += subtotal;
                        
                        tbody.append(`
                            <tr data-index="${index}">
                                <td>
                                    <strong>${service.name}</strong><br>
                                    <small class="text-muted">${service.code}</small>
                                </td>
                                <td>
                                    <input type="number" class="form-control form-control-sm qty-input" 
                                           value="${service.quantity}" min="1" data-index="${index}">
                                </td>
                                <td>${currency} ${service.fee.toFixed(2)}</td>
                                <td>${currency} ${subtotal.toFixed(2)}</td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-danger remove-service" data-index="${index}">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </td>
                            </tr>
                        `);
                        
                        // Add hidden inputs for form submission
                        hiddenContainer.append(`<input type="hidden" name="package_services[]" value="${service.id}">`);
                        hiddenContainer.append(`<input type="hidden" name="package_quantities[]" value="${service.quantity}">`);
                    });
                }
                
                $('#totalValue').html(`<strong>${currency} ${totalValue.toFixed(2)}</strong>`);
                
                // Update suggestions
                updatePricingSuggestion(totalValue);
            }
            
            function updatePricingSuggestion(totalValue) {
                const packagePrice = parseFloat($('input[name="fee_amount"]').val()) || 0;
                const regularPrice = parseFloat($('input[name="package_regular_price"]').val()) || 0;
                
                if (totalValue > 0 && packagePrice > 0) {
                    const savings = totalValue - packagePrice;
                    const savingsPercent = ((savings / totalValue) * 100).toFixed(1);
                    
                    if (savings > 0) {
                        // Optionally update regular price suggestion
                        if (regularPrice < totalValue) {
                            $('input[name="package_regular_price"]').val(totalValue.toFixed(2));
                        }
                    }
                }
            }
            
            // Add service button click
            $('#addServiceBtn').click(function() {
                const selector = $('#serviceSelector');
                const serviceId = selector.val();
                
                if (!serviceId) {
                    alert('Please select a service to add');
                    return;
                }
                
                // Check if already added
                if (selectedServices.find(s => s.id == serviceId)) {
                    alert('This service is already added to the package');
                    selector.val(null).trigger('change');
                    return;
                }
                
                const option = selector.find('option:selected');
                const service = {
                    id: parseInt(serviceId),
                    name: option.data('name'),
                    code: option.data('code'),
                    fee: parseFloat(option.data('fee')),
                    quantity: 1
                };
                
                selectedServices.push(service);
                renderServicesTable();
                selector.val(null).trigger('change');
            });
            
            // Remove service
            $(document).on('click', '.remove-service', function() {
                const index = $(this).data('index');
                selectedServices.splice(index, 1);
                renderServicesTable();
            });
            
            // Quantity change
            $(document).on('change', '.qty-input', function() {
                const index = $(this).data('index');
                const qty = parseInt($(this).val()) || 1;
                selectedServices[index].quantity = Math.max(1, qty);
                renderServicesTable();
            });
            
            // Toggle package card
            $('#is_package').change(function() {
                if ($(this).is(':checked')) {
                    $('#packageCard').slideDown();
                } else {
                    $('#packageCard').slideUp();
                }
            });
            
            // Make code uppercase
            $('#code').on('input', function() {
                $(this).val($(this).val().toUpperCase());
            });
            
            // Render initial table
            renderServicesTable();
        });
    }
    
    initWhenReady();
});
</script>
