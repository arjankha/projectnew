<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../../includes/initial.php';

// Check permission for creating companies
checkPagePermission('admin.access');

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = getDatabaseConnection();
        
        // Validate required fields
        if (empty($_POST['name']) || empty($_POST['type'])) {
            throw new Exception('Company name and type are required');
        }
        
        // New fields for bill types
        $is_electricity_bill = isset($_POST['is_electricity_bill']) ? 1 : 0;
        $is_water_bill = isset($_POST['is_water_bill']) ? 1 : 0;
        
        // Insert new company
        $stmt = $pdo->prepare("
            INSERT INTO companies (name, type, contact_person, email, phone, website, address, status, is_electricity_bill, is_water_bill, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([
            $_POST['name'],
            $_POST['type'],
            $_POST['contact_person'] ?? '',
            $_POST['email'] ?? '',
            $_POST['phone'] ?? '',
            $_POST['website'] ?? '',
            $_POST['address'] ?? '',
            $_POST['status'] ?? 'active',
            $is_electricity_bill,
            $is_water_bill
        ]);
        
        $_SESSION['success_message'] = "Company added successfully!";
        header('Location: index.php');
        exit;
        
    } catch (Exception $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}
?>
                    <!-- Page Header -->
                    <div class="page-header">
                        <h3 class="fw-bold mb-3">Add New Company</h3>
                        <ul class="breadcrumbs mb-3">
                            <li class="nav-home">
                                <a href="../../index.php">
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
                                <a href="index.php">Companies</a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="#">Add</a>
                            </li>
                        </ul>
                    </div>

                    <!-- Error Messages -->
                    <?php if ($error_message): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong><i class="fas fa-exclamation-circle me-2"></i>Error!</strong> <?php echo htmlspecialchars($error_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <!-- Add Company Form -->
                    <div class="card">
                        <div class="card-header">
                            <div class="d-flex align-items-center">
                                <h4 class="card-title">
                                    <i class="fas fa-plus me-2"></i>Company Information
                                </h4>
                                <div class="ms-auto">
                                    <a href="index.php" class="btn btn-secondary btn-round">
                                        <i class="fas fa-arrow-left me-2"></i>Back to List
                                    </a>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card-body">
                            <form method="POST" id="addCompanyForm">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Company Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="name" 
                                               value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" 
                                               placeholder="Enter company name" required>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Type <span class="text-danger">*</span></label>
                                        <select class="form-select" name="type" required>
                                            <option value="">Select Type</option>
                                            <option value="customer" <?php echo ($_POST['type'] ?? '') === 'customer' ? 'selected' : ''; ?>>Customer</option>
                                            <option value="vendor" <?php echo ($_POST['type'] ?? '') === 'vendor' ? 'selected' : ''; ?>>Vendor</option>
                                            <option value="supplier" <?php echo ($_POST['type'] ?? '') === 'supplier' ? 'selected' : ''; ?>>Supplier</option>
                                            <option value="manufacturer" <?php echo ($_POST['type'] ?? '') === 'manufacturer' ? 'selected' : ''; ?>>Manufacturer</option>
                                            <option value="other" <?php echo ($_POST['type'] ?? '') === 'other' ? 'selected' : ''; ?>>Other</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Contact Person</label>
                                        <input type="text" class="form-control" name="contact_person" 
                                               value="<?php echo htmlspecialchars($_POST['contact_person'] ?? ''); ?>"
                                               placeholder="Enter contact person name">
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Email</label>
                                        <input type="email" class="form-control" name="email" 
                                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                                               placeholder="Enter email address">
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Phone</label>
                                        <input type="tel" class="form-control" name="phone" 
                                               value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>"
                                               placeholder="Enter phone number">
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Website</label>
                                        <input type="url" class="form-control" name="website" 
                                               value="<?php echo htmlspecialchars($_POST['website'] ?? ''); ?>"
                                               placeholder="https://example.com">
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Status</label>
                                        <select class="form-select" name="status">
                                            <option value="active" <?php echo ($_POST['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active</option>
                                            <option value="inactive" <?php echo ($_POST['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Electricity Bill Customer?</label>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="is_electricity_bill" id="is_electricity_bill" value="1" <?php if (!empty($_POST['is_electricity_bill'])) echo 'checked'; ?>>
                                            <label class="form-check-label" for="is_electricity_bill">Yes</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Water Bill Customer?</label>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="is_water_bill" id="is_water_bill" value="1" <?php if (!empty($_POST['is_water_bill'])) echo 'checked'; ?>>
                                            <label class="form-check-label" for="is_water_bill">Yes</label>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Address</label>
                                    <textarea class="form-control" name="address" rows="3" 
                                              placeholder="Enter company address"><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
                                </div>

                                <div class="text-end">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Save Company
                                    </button>
                                    <a href="index.php" class="btn btn-secondary ms-2">
                                        <i class="fas fa-times me-2"></i>Cancel
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>

    <!-- Page Scripts -->
        $(document).ready(function() {
            // Form validation
            $('#addCompanyForm').on('submit', function(e) {
                const name = $('input[name="name"]').val().trim();
                const type = $('select[name="type"]').val();
                
                if (!name) {
                    e.preventDefault();
                    alert('Please enter company name');
                    $('input[name="name"]').focus();
                    return false;
                }
                
                if (!type) {
                    e.preventDefault();
                    alert('Please select company type');
                    $('select[name="type"]').focus();
                    return false;
                }
            });
        });
    </script>