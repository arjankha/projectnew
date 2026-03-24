<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/permission_check.php';

// Check permission for editing companies
checkPagePermission('admin.access');

$success_message = '';
$error_message = '';
$company = null;

// Get company ID
$company_id = $_GET['id'] ?? null;
if (!$company_id) {
    $_SESSION['error_message'] = "Company ID is required.";
    header('Location: index.php');
    exit;
}

// Fetch company data
try {
    $pdo = getDatabaseConnection();
    $stmt = $pdo->prepare("SELECT * FROM companies WHERE id = ? AND deleted_at IS NULL");
    $stmt->execute([$company_id]);
    $company = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$company) {
        $_SESSION['error_message'] = "Company not found.";
        header('Location: index.php');
        exit;
    }
} catch (Exception $e) {
    $_SESSION['error_message'] = "Error fetching company: " . $e->getMessage();
    header('Location: index.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate required fields
        if (empty($_POST['name']) || empty($_POST['type'])) {
            throw new Exception('Company name and type are required');
        }
        // New fields for bill types
        $is_electricity_bill = isset($_POST['is_electricity_bill']) ? 1 : 0;
        $is_water_bill = isset($_POST['is_water_bill']) ? 1 : 0;
        // Update company
        $stmt = $pdo->prepare("
            UPDATE companies SET 
                name = ?, type = ?, contact_person = ?, email = ?, phone = ?, 
                website = ?, address = ?, status = ?, is_electricity_bill = ?, is_water_bill = ?, updated_at = NOW()
            WHERE id = ?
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
            $is_water_bill,
            $company_id
        ]);
        $_SESSION['success_message'] = "Company updated successfully!";
        header('Location: index.php');
        exit;
    } catch (Exception $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Edit Company - <?php echo APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <?php include '../../includes/favicon.php'; ?>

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
                        <h3 class="fw-bold mb-3">Edit Company</h3>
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
                                <a href="#">Edit</a>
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

                    <!-- Edit Company Form -->
                    <div class="card">
                        <div class="card-header">
                            <div class="d-flex align-items-center">
                                <h4 class="card-title">
                                    <i class="fas fa-edit me-2"></i>Edit Company Information
                                </h4>
                                <div class="ms-auto">
                                    <a href="index.php" class="btn btn-secondary btn-round">
                                        <i class="fas fa-arrow-left me-2"></i>Back to List
                                    </a>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card-body">
                            <form method="POST" id="editCompanyForm">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Company Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="name" 
                                               value="<?php echo htmlspecialchars($company['name']); ?>" required>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Type <span class="text-danger">*</span></label>
                                        <select class="form-select" name="type" required>
                                            <option value="">Select Type</option>
                                            <option value="customer" <?php echo $company['type'] === 'customer' ? 'selected' : ''; ?>>Customer</option>
                                            <option value="vendor" <?php echo $company['type'] === 'vendor' ? 'selected' : ''; ?>>Vendor</option>
                                            <option value="supplier" <?php echo $company['type'] === 'supplier' ? 'selected' : ''; ?>>Supplier</option>
                                            <option value="manufacturer" <?php echo $company['type'] === 'manufacturer' ? 'selected' : ''; ?>>Manufacturer</option>
                                            <option value="other" <?php echo $company['type'] === 'other' ? 'selected' : ''; ?>>Other</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Contact Person</label>
                                        <input type="text" class="form-control" name="contact_person" 
                                               value="<?php echo htmlspecialchars($company['contact_person']); ?>"
                                               placeholder="Enter contact person name">
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Email</label>
                                        <input type="email" class="form-control" name="email" 
                                               value="<?php echo htmlspecialchars($company['email']); ?>"
                                               placeholder="Enter email address">
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Phone</label>
                                        <input type="tel" class="form-control" name="phone" 
                                               value="<?php echo htmlspecialchars($company['phone']); ?>"
                                               placeholder="Enter phone number">
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Website</label>
                                        <input type="url" class="form-control" name="website" 
                                               value="<?php echo htmlspecialchars($company['website']); ?>"
                                               placeholder="https://example.com">
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Status</label>
                                        <select class="form-select" name="status">
                                            <option value="active" <?php echo $company['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                            <option value="inactive" <?php echo $company['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Electricity Bill Customer?</label>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="is_electricity_bill" id="is_electricity_bill" value="1" <?php if (!empty($company['is_electricity_bill'])) echo 'checked'; ?>>
                                            <label class="form-check-label" for="is_electricity_bill">Yes</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Water Bill Customer?</label>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="is_water_bill" id="is_water_bill" value="1" <?php if (!empty($company['is_water_bill'])) echo 'checked'; ?>>
                                            <label class="form-check-label" for="is_water_bill">Yes</label>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Address</label>
                                    <textarea class="form-control" name="address" rows="3" 
                                              placeholder="Enter company address"><?php echo htmlspecialchars($company['address']); ?></textarea>
                                </div>

                                <div class="text-end">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Update Company
                                    </button>
                                    <a href="index.php" class="btn btn-secondary ms-2">
                                        <i class="fas fa-times me-2"></i>Cancel
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Core JS Files -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
    <script src="<?php echo asset('js/plugin/jquery-scrollbar/jquery.scrollbar.min.js'); ?>"></script>
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>

    <script>
        $(document).ready(function() {
            // Form validation
            $('#editCompanyForm').on('submit', function(e) {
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
</body>
</html>