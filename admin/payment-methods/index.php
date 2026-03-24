<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../../includes/initial.php';

// Check permission for this page
checkPagePermission('payment_methods.view');

$pdo = getDatabaseConnection();

// Handle user actions
$message = '';
$messageType = '';

if (isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'deleted':
            $message = 'Payment method deleted successfully!';
            $messageType = 'success';
            break;
        case 'added':
            $message = 'Payment method added successfully!';
            $messageType = 'success';
            break;
        case 'updated':
            $message = 'Payment method updated successfully!';
            $messageType = 'success';
            break;
        case 'error':
            $message = 'An error occurred. Please try again.';
            $messageType = 'danger';
            break;
    }
}

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $pdo = getDatabaseConnection();
        
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'add_payment_method':
                    // Check if payment method already exists
                    $check_stmt = $pdo->prepare("SELECT id FROM payment_methods WHERE name = ?");
                    $check_stmt->execute([$_POST['name']]);
                    
                    if ($check_stmt->rowCount() > 0) {
                        $_SESSION['error_message'] = "Payment method with this name already exists!";
                    } else {
                        $stmt = $pdo->prepare("
                            INSERT INTO payment_methods (name, description, is_active, requires_reference, is_default, created_at) 
                            VALUES (?, ?, ?, ?, ?, NOW())
                        ");
                        $stmt->execute([
                            $_POST['name'], 
                            $_POST['description'] ?: null,
                            isset($_POST['is_active']) ? 1 : 0,
                            isset($_POST['requires_reference']) ? 1 : 0,
                            isset($_POST['is_default']) ? 1 : 0
                        ]);
                        
                        // If this is set as default, unset other defaults
                        if (isset($_POST['is_default'])) {
                            $pdo->prepare("UPDATE payment_methods SET is_default = 0 WHERE id != LAST_INSERT_ID()")
                                ->execute();
                        }
                        
                        $_SESSION['success_message'] = "Payment method added successfully!";
                    }
                    break;
                
                case 'update_payment_method':
                    // Check if another payment method has the same name
                    $check_stmt = $pdo->prepare("SELECT id FROM payment_methods WHERE name = ? AND id != ?");
                    $check_stmt->execute([$_POST['name'], $_POST['method_id']]);
                    
                    if ($check_stmt->rowCount() > 0) {
                        $_SESSION['error_message'] = "Another payment method with this name already exists!";
                    } else {
                        $stmt = $pdo->prepare("
                            UPDATE payment_methods 
                            SET name = ?, description = ?, is_active = ?, requires_reference = ?, is_default = ?, updated_at = NOW() 
                            WHERE id = ?
                        ");
                        $stmt->execute([
                            $_POST['name'], 
                            $_POST['description'] ?: null,
                            isset($_POST['is_active']) ? 1 : 0,
                            isset($_POST['requires_reference']) ? 1 : 0,
                            isset($_POST['is_default']) ? 1 : 0,
                            $_POST['method_id']
                        ]);
                        
                        // If this is set as default, unset other defaults
                        if (isset($_POST['is_default'])) {
                            $pdo->prepare("UPDATE payment_methods SET is_default = 0 WHERE id != ?")
                                ->execute([$_POST['method_id']]);
                        }
                        
                        $_SESSION['success_message'] = "Payment method updated successfully!";
                    }
                    break;
                
                case 'delete_payment_method':
                    // Check if payment method is in use
                    $check_stmt = $pdo->prepare("
                        SELECT COUNT(*) as count FROM payments WHERE payment_method_id = ?
                        UNION ALL
                        SELECT COUNT(*) as count FROM invoices WHERE payment_method_id = ?
                    ");
                    $check_stmt->execute([$_POST['method_id'], $_POST['method_id']]);
                    $usage_count = array_sum(array_column($check_stmt->fetchAll(), 'count'));
                    
                    if ($usage_count > 0) {
                        $_SESSION['error_message'] = "Cannot delete payment method as it is being used in transactions!";
                    } else {
                        $stmt = $pdo->prepare("DELETE FROM payment_methods WHERE id = ?");
                        $stmt->execute([$_POST['method_id']]);
                        $_SESSION['success_message'] = "Payment method deleted successfully!";
                    }
                    break;
                
                case 'toggle_status':
                    $stmt = $pdo->prepare("UPDATE payment_methods SET is_active = !is_active, updated_at = NOW() WHERE id = ?");
                    $stmt->execute([$_POST['method_id']]);
                    $_SESSION['success_message'] = "Payment method status updated successfully!";
                    break;
            }
        }
        
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
        
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Error: " . $e->getMessage();
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Create payment_methods table if it doesn't exist
try {
    $pdo = getDatabaseConnection();
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS payment_methods (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL UNIQUE,
            description TEXT,
            logo VARCHAR(255) DEFAULT NULL,
            is_active BOOLEAN DEFAULT TRUE,
            requires_reference BOOLEAN DEFAULT FALSE,
            is_default BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");
    
    // Add logo column if it doesn't exist (for existing tables)
    $pdo->exec("ALTER TABLE payment_methods ADD COLUMN IF NOT EXISTS logo VARCHAR(255) DEFAULT NULL AFTER description");
    
    // Insert default payment methods if table is empty
    $count_stmt = $pdo->query("SELECT COUNT(*) as count FROM payment_methods");
    $count = $count_stmt->fetch()['count'];
    
    if ($count == 0) {
        $default_methods = [
            ['name' => 'Cash', 'description' => 'Cash payment', 'is_default' => 1, 'requires_reference' => 0],
            ['name' => 'Credit Card', 'description' => 'Credit card payment', 'is_default' => 0, 'requires_reference' => 1],
            ['name' => 'Debit Card', 'description' => 'Debit card payment', 'is_default' => 0, 'requires_reference' => 1],
            ['name' => 'Bank Transfer', 'description' => 'Bank transfer payment', 'is_default' => 0, 'requires_reference' => 1],
            ['name' => 'UPI', 'description' => 'UPI payment', 'is_default' => 0, 'requires_reference' => 1],
            ['name' => 'Cheque', 'description' => 'Cheque payment', 'is_default' => 0, 'requires_reference' => 1],
            ['name' => 'Insurance', 'description' => 'Insurance coverage', 'is_default' => 0, 'requires_reference' => 1]
        ];
        
        $insert_stmt = $pdo->prepare("
            INSERT INTO payment_methods (name, description, is_default, requires_reference, is_active) 
            VALUES (?, ?, ?, ?, 1)
        ");
        
        foreach ($default_methods as $method) {
            $insert_stmt->execute([
                $method['name'], 
                $method['description'], 
                $method['is_default'], 
                $method['requires_reference']
            ]);
        }
    }
    
    // Get all payment methods
    $stmt = $pdo->query("SELECT * FROM payment_methods ORDER BY is_default DESC, name ASC");
    $payment_methods = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $error_message = "Database error: " . $e->getMessage();
    $payment_methods = [];
}

$pageTitle = "Payment Methods Management";
?>

<!-- DataTables -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">

<style>
    .status-active {
        background: #28a745;
        color: white;
        padding: 4px 8px;
        border-radius: 12px;
        font-size: 12px;
    }
    .status-inactive {
        background: #dc3545;
        color: white;
        padding: 4px 8px;
        border-radius: 12px;
        font-size: 12px;
    }
    .btn-action {
        margin: 2px;
    }
    .payment-icon {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        margin-right: 10px;
        overflow: hidden;
    }
    .payment-icon.has-logo {
        width: 50px;
        height: 40px;
        border-radius: 6px;
        background: #f8f9fa;
        border: 1px solid #e9ecef;
    }
    .payment-icon img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
    }
    .logo-preview-container {
        width: 80px;
        height: 80px;
        border: 2px dashed #ddd;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 10px;
        overflow: hidden;
        background: #f8f9fa;
    }
    .logo-preview-container img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
    }
    .logo-preview-container .placeholder-icon {
        color: #adb5bd;
        font-size: 24px;
    }
    .remove-logo-btn {
        font-size: 11px;
        padding: 2px 8px;
    }
</style>

<div class="page-header">
    <h3 class="fw-bold mb-3">Payment Methods Management</h3>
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
            <a href="#">Administration</a>
        </li>
        <li class="separator">
            <i class="icon-arrow-right"></i>
        </li>
        <li class="nav-item">
            <a href="#">Payment Methods</a>
        </li>
                        </ul>
                    </div>

                    <?php if ($message): ?>
                        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                            <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
                            <?php echo htmlspecialchars($message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($success_message): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i>
                            <?php echo htmlspecialchars($success_message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($error_message): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <?php echo htmlspecialchars($error_message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <div class="d-flex align-items-center">
                                        <h4 class="card-title">Payment Methods</h4>
                                        <?php if (hasPermission('payment_methods.add')): ?>
                                        <button class="btn btn-primary btn-round ms-auto" data-bs-toggle="modal" data-bs-target="#addPaymentMethodModal">
                                            <i class="fa fa-plus"></i>
                                            Add Payment Method
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table id="paymentMethodsTable" class="display table table-striped table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Payment Method</th>
                                                    <th>Description</th>
                                                    <th>Status</th>
                                                    <th>Requires Reference</th>
                                                    <th>Default Method</th>
                                                    <th>Created</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($payment_methods as $method): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="payment-icon<?php echo !empty($method['logo']) ? ' has-logo' : ''; ?>">
                                                                <?php if (!empty($method['logo'])): ?>
                                                                    <img src="<?php echo url('uploads/payment-methods/' . $method['logo']); ?>" alt="<?php echo htmlspecialchars($method['name']); ?>">
                                                                <?php else: ?>
                                                                    <?php echo strtoupper(substr($method['name'], 0, 2)); ?>
                                                                <?php endif; ?>
                                                            </div>
                                                            <div>
                                                                <strong><?php echo htmlspecialchars($method['name']); ?></strong>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($method['description'] ?: 'No description'); ?></td>
                                                    <td>
                                                        <span class="status-<?php echo $method['is_active'] ? 'active' : 'inactive'; ?>">
                                                            <?php echo $method['is_active'] ? 'Active' : 'Inactive'; ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php if ($method['requires_reference']): ?>
                                                            <span class="badge bg-info">Yes</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-light text-muted">No</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php if ($method['is_default']): ?>
                                                            <span class="badge bg-success">Default</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-light text-muted">-</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php echo date('M j, Y g:i A', strtotime($method['created_at'])); ?>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group" role="group">
                                                            <?php if (hasPermission('payment_methods.edit')): ?>
                                                            <button onclick="editPaymentMethod(<?php echo htmlspecialchars(json_encode($method)); ?>)" 
                                                                    class="btn btn-sm btn-warning btn-action" 
                                                                    data-bs-toggle="modal" 
                                                                    data-bs-target="#editPaymentMethodModal" 
                                                                    title="Edit Payment Method">
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                            <form method="POST" style="display: inline;">
                                                                <input type="hidden" name="action" value="toggle_status">
                                                                <input type="hidden" name="method_id" value="<?php echo $method['id']; ?>">
                                                                <button type="submit" class="btn btn-sm btn-info btn-action" title="Toggle Status">
                                                                    <i class="fas fa-power-off"></i>
                                                                </button>
                                                            </form>
                                                            <?php endif; ?>
                                                            <?php if (hasPermission('payment_methods.delete')): ?>
                                                            <button onclick="deletePaymentMethod(<?php echo $method['id']; ?>, '<?php echo htmlspecialchars($method['name'], ENT_QUOTES); ?>')" 
                                                                    class="btn btn-sm btn-danger btn-action" 
                                                                    title="Delete Payment Method">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Payment Method Modal -->
    <?php if (hasPermission('payment_methods.add')): ?>
    <div class="modal fade" id="addPaymentMethodModal" tabindex="-1" aria-labelledby="addPaymentMethodModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addPaymentMethodModalLabel">Add New Payment Method</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_payment_method">
                        
                        <div class="form-group mb-3">
                            <label class="form-label">Payment Method Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" required placeholder="e.g., Mobile Wallet">
                        </div>
                        
                        <div class="form-group mb-3">
                            <label class="form-label">Logo / Icon</label>
                            <div class="logo-preview-container" id="add_logo_preview">
                                <i class="fas fa-image placeholder-icon"></i>
                            </div>
                            <input type="file" class="form-control" name="logo" id="add_logo_input" accept="image/*">
                            <small class="text-muted">Recommended: 100x100px, PNG or JPG. Max 2MB.</small>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3" placeholder="Optional description"></textarea>
                        </div>
                        
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="is_active" id="add_is_active" value="1" checked>
                            <label class="form-check-label" for="add_is_active">
                                Active Payment Method
                            </label>
                        </div>
                        
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="requires_reference" id="add_requires_reference" value="1">
                            <label class="form-check-label" for="add_requires_reference">
                                Requires Reference Number
                            </label>
                        </div>
                        
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="is_default" id="add_is_default" value="1">
                            <label class="form-check-label" for="add_is_default">
                                Set as Default Payment Method
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Payment Method</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Edit Payment Method Modal -->
    <?php if (hasPermission('payment_methods.edit')): ?>
    <div class="modal fade" id="editPaymentMethodModal" tabindex="-1" aria-labelledby="editPaymentMethodModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editPaymentMethodModalLabel">Edit Payment Method</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_payment_method">
                        <input type="hidden" name="method_id" id="edit_method_id">
                        <input type="hidden" name="existing_logo" id="edit_existing_logo">
                        
                        <div class="form-group mb-3">
                            <label class="form-label">Payment Method Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" id="edit_name" required>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label class="form-label">Logo / Icon</label>
                            <div class="logo-preview-container" id="edit_logo_preview">
                                <i class="fas fa-image placeholder-icon"></i>
                            </div>
                            <input type="file" class="form-control" name="logo" id="edit_logo_input" accept="image/*">
                            <div class="mt-2" id="edit_remove_logo_container" style="display: none;">
                                <button type="button" class="btn btn-outline-danger btn-sm remove-logo-btn" onclick="removeLogo()">
                                    <i class="fas fa-trash"></i> Remove Logo
                                </button>
                            </div>
                            <small class="text-muted">Recommended: 100x100px, PNG or JPG. Max 2MB.</small>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" id="edit_description" rows="3"></textarea>
                        </div>
                        
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="is_active" id="edit_is_active" value="1">
                            <label class="form-check-label" for="edit_is_active">
                                Active Payment Method
                            </label>
                        </div>
                        
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="requires_reference" id="edit_requires_reference" value="1">
                            <label class="form-check-label" for="edit_requires_reference">
                                Requires Reference Number
                            </label>
                        </div>
                        
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="is_default" id="edit_is_default" value="1">
                            <label class="form-check-label" for="edit_is_default">
                                Set as Default Payment Method
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Payment Method</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- DataTables -->
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>

    <script>
        $(document).ready(function() {
            // Initialize DataTable
            $('#paymentMethodsTable').DataTable({
                pageLength: 25,
                responsive: true,
                order: [[0, 'asc']],
                columnDefs: [
                    { orderable: false, targets: [6] } // Actions column
                ]
            });

            // Handle Add Payment Method Form Submission
            $('#addPaymentMethodModal form').on('submit', function(e) {
                e.preventDefault();
                
                // Get form data
                const formData = new FormData(this);
                
                // Show loading state
                const submitBtn = $(this).find('button[type="submit"]');
                const originalText = submitBtn.html();
                submitBtn.html('<i class="fas fa-spinner fa-spin"></i> Adding...').prop('disabled', true);
                
                // Submit via AJAX
                $.ajax({
                    url: 'actions/add_payment_method.php',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            // Close modal
                            $('#addPaymentMethodModal').modal('hide');
                            
                            // Show success message
                            showAlert('success', response.message);
                            
                            // Reload page to show new payment method
                            setTimeout(function() {
                                location.reload();
                            }, 1500);
                        } else {
                            showAlert('danger', response.message);
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', error);
                        showAlert('danger', 'An error occurred while adding the payment method. Please try again.');
                    },
                    complete: function() {
                        // Restore button state
                        submitBtn.html(originalText).prop('disabled', false);
                    }
                });
            });

            // Handle Edit Payment Method Form Submission
            $('#editPaymentMethodModal form').on('submit', function(e) {
                e.preventDefault();
                
                // Get form data
                const formData = new FormData(this);
                
                // Show loading state
                const submitBtn = $(this).find('button[type="submit"]');
                const originalText = submitBtn.html();
                submitBtn.html('<i class="fas fa-spinner fa-spin"></i> Updating...').prop('disabled', true);
                
                // Submit via AJAX
                $.ajax({
                    url: 'actions/update_payment_method.php',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            // Close modal
                            $('#editPaymentMethodModal').modal('hide');
                            
                            // Show success message
                            showAlert('success', response.message);
                            
                            // Reload page to show updated payment method
                            setTimeout(function() {
                                location.reload();
                            }, 1500);
                        } else {
                            showAlert('danger', response.message);
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', error);
                        showAlert('danger', 'An error occurred while updating the payment method. Please try again.');
                    },
                    complete: function() {
                        // Restore button state
                        submitBtn.html(originalText).prop('disabled', false);
                    }
                });
            });

            // Reset form when modal is closed
            $('#addPaymentMethodModal').on('hidden.bs.modal', function() {
                $(this).find('form')[0].reset();
                $('#add_is_active').prop('checked', true);
                $('#add_logo_preview').html('<i class="fas fa-image placeholder-icon"></i>');
            });

            $('#editPaymentMethodModal').on('hidden.bs.modal', function() {
                $(this).find('form')[0].reset();
                $('#edit_logo_preview').html('<i class="fas fa-image placeholder-icon"></i>');
                $('#edit_remove_logo_container').hide();
            });
            
            // Image preview for add form
            $('#add_logo_input').on('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    if (file.size > 2 * 1024 * 1024) {
                        alert('File size must be less than 2MB');
                        $(this).val('');
                        return;
                    }
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        $('#add_logo_preview').html('<img src="' + e.target.result + '" alt="Preview">');
                    };
                    reader.readAsDataURL(file);
                } else {
                    $('#add_logo_preview').html('<i class="fas fa-image placeholder-icon"></i>');
                }
            });
            
            // Image preview for edit form
            $('#edit_logo_input').on('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    if (file.size > 2 * 1024 * 1024) {
                        alert('File size must be less than 2MB');
                        $(this).val('');
                        return;
                    }
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        $('#edit_logo_preview').html('<img src="' + e.target.result + '" alt="Preview">');
                        $('#edit_remove_logo_container').show();
                        $('#edit_existing_logo').val('');
                    };
                    reader.readAsDataURL(file);
                }
            });
        });

        function editPaymentMethod(method) {
            $('#edit_method_id').val(method.id);
            $('#edit_name').val(method.name);
            $('#edit_description').val(method.description || '');
            $('#edit_is_active').prop('checked', method.is_active == 1);
            $('#edit_requires_reference').prop('checked', method.requires_reference == 1);
            $('#edit_is_default').prop('checked', method.is_default == 1);
            
            // Handle logo
            $('#edit_existing_logo').val(method.logo || '');
            if (method.logo) {
                $('#edit_logo_preview').html('<img src="<?php echo url('uploads/payment-methods/'); ?>' + method.logo + '" alt="Logo">');
                $('#edit_remove_logo_container').show();
            } else {
                $('#edit_logo_preview').html('<i class="fas fa-image placeholder-icon"></i>');
                $('#edit_remove_logo_container').hide();
            }
            $('#edit_logo_input').val('');
        }
        
        function removeLogo() {
            $('#edit_existing_logo').val('__remove__');
            $('#edit_logo_preview').html('<i class="fas fa-image placeholder-icon"></i>');
            $('#edit_remove_logo_container').hide();
            $('#edit_logo_input').val('');
        }

        function deletePaymentMethod(methodId, methodName) {
            if (confirm('Are you sure you want to delete "' + methodName + '"? This action cannot be undone.')) {
                // Show loading
                showAlert('info', 'Deleting payment method...');
                
                // Submit via AJAX
                $.ajax({
                    url: 'actions/delete_payment_method.php',
                    type: 'POST',
                    data: {
                        method_id: methodId
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            showAlert('success', response.message);
                            
                            // Reload page to show updated list
                            setTimeout(function() {
                                location.reload();
                            }, 1500);
                        } else {
                            showAlert('danger', response.message);
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', error);
                        showAlert('danger', 'An error occurred while deleting the payment method. Please try again.');
                    }
                });
            }
        }

        function showAlert(type, message) {
            const alertHtml = `
                <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                    <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'danger' ? 'exclamation-triangle' : 'info-circle'} me-2"></i>
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `;
            
            // Remove existing alerts
            $('.alert').remove();
            
            // Add new alert at the top of page-inner
            $('.page-inner').prepend(alertHtml);
            
            // Auto-dismiss after 5 seconds for non-error messages
            if (type === 'success' || type === 'info') {
                setTimeout(function() {
                    $('.alert').fadeOut();
                }, 5000);
            }
        }
    </script>
