<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/permission_check.php';

// Check permission for viewing companies
checkPagePermission('admin.access');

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

// Check permissions for actions
$canEdit = hasPermission('admin_companies.edit');
$canDelete = hasPermission('admin_companies.delete');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>View Company - <?php echo APP_NAME; ?></title>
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
    
    <style>
        .info-card {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1rem;
        }
        .info-label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 0.25rem;
        }
        .info-value {
            color: #212529;
            font-size: 1.1rem;
        }
        .company-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 8px;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        .status-badge {
            font-size: 0.9rem;
            padding: 0.5rem 1rem;
        }
        .type-badge {
            font-size: 0.9rem;
            padding: 0.5rem 1rem;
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
                    <div class="page-header">
                        <h3 class="fw-bold mb-3">Company Details</h3>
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
                                <a href="#">View</a>
                            </li>
                        </ul>
                    </div>

                    <!-- Company Header -->
                    <div class="company-header">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h2 class="mb-2">
                                    <i class="fas fa-building me-2"></i>
                                    <?php echo htmlspecialchars($company['name']); ?>
                                </h2>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="badge type-badge 
                                        <?php 
                                            switch($company['type']) {
                                                case 'vendor': echo 'badge-info'; break;
                                                case 'supplier': echo 'badge-success'; break;
                                                case 'manufacturer': echo 'badge-warning'; break;
                                                default: echo 'badge-secondary';
                                            }
                                        ?>">
                                        <i class="fas fa-tag me-1"></i><?php echo ucfirst($company['type']); ?>
                                    </span>
                                    <span class="badge status-badge <?php echo $company['status'] === 'active' ? 'badge-success' : 'badge-secondary'; ?>">
                                        <i class="fas fa-circle me-1"></i><?php echo ucfirst($company['status']); ?>
                                    </span>
                                </div>
                            </div>
                            <div class="col-md-4 text-end">
                                <div class="btn-group" role="group">
                                    <?php if ($canEdit): ?>
                                    <a href="edit.php?id=<?php echo $company['id']; ?>" class="btn btn-warning">
                                        <i class="fas fa-edit me-2"></i>Edit
                                    </a>
                                    <?php endif; ?>
                                    <?php if ($canDelete): ?>
                                    <a href="index.php?action=delete&id=<?php echo $company['id']; ?>" 
                                       class="btn btn-danger"
                                       onclick="return confirm('Are you sure you want to delete this company?')">
                                        <i class="fas fa-trash me-2"></i>Delete
                                    </a>
                                    <?php endif; ?>
                                    <a href="index.php" class="btn btn-secondary">
                                        <i class="fas fa-arrow-left me-2"></i>Back to List
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Company Information -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">
                                        <i class="fas fa-info-circle me-2"></i>Basic Information
                                    </h4>
                                </div>
                                <div class="card-body">
                                    <div class="info-card">
                                        <div class="info-label">Company Name</div>
                                        <div class="info-value"><?php echo htmlspecialchars($company['name']); ?></div>
                                    </div>
                                    
                                    <div class="info-card">
                                        <div class="info-label">Type</div>
                                        <div class="info-value">
                                            <span class="badge 
                                                <?php 
                                                    switch($company['type']) {
                                                        case 'vendor': echo 'badge-info'; break;
                                                        case 'supplier': echo 'badge-success'; break;
                                                        case 'manufacturer': echo 'badge-warning'; break;
                                                        default: echo 'badge-secondary';
                                                    }
                                                ?>">
                                                <?php echo ucfirst($company['type']); ?>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <div class="info-card">
                                        <div class="info-label">Status</div>
                                        <div class="info-value">
                                            <span class="badge <?php echo $company['status'] === 'active' ? 'badge-success' : 'badge-secondary'; ?>">
                                                <?php echo ucfirst($company['status']); ?>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <div class="info-card">
                                        <div class="info-label">Created Date</div>
                                        <div class="info-value">
                                            <?php echo date('F j, Y g:i A', strtotime($company['created_at'])); ?>
                                        </div>
                                    </div>
                                    
                                    <?php if ($company['updated_at'] && $company['updated_at'] !== $company['created_at']): ?>
                                    <div class="info-card">
                                        <div class="info-label">Last Updated</div>
                                        <div class="info-value">
                                            <?php echo date('F j, Y g:i A', strtotime($company['updated_at'])); ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">
                                        <i class="fas fa-address-book me-2"></i>Contact Information
                                    </h4>
                                </div>
                                <div class="card-body">
                                    <div class="info-card">
                                        <div class="info-label">Contact Person</div>
                                        <div class="info-value">
                                            <?php if ($company['contact_person']): ?>
                                                <i class="fas fa-user me-2"></i><?php echo htmlspecialchars($company['contact_person']); ?>
                                            <?php else: ?>
                                                <span class="text-muted">Not specified</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="info-card">
                                        <div class="info-label">Email</div>
                                        <div class="info-value">
                                            <?php if ($company['email']): ?>
                                                <a href="mailto:<?php echo htmlspecialchars($company['email']); ?>" class="text-primary">
                                                    <i class="fas fa-envelope me-2"></i><?php echo htmlspecialchars($company['email']); ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">Not specified</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="info-card">
                                        <div class="info-label">Phone</div>
                                        <div class="info-value">
                                            <?php if ($company['phone']): ?>
                                                <a href="tel:<?php echo htmlspecialchars($company['phone']); ?>" class="text-primary">
                                                    <i class="fas fa-phone me-2"></i><?php echo htmlspecialchars($company['phone']); ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">Not specified</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="info-card">
                                        <div class="info-label">Website</div>
                                        <div class="info-value">
                                            <?php if ($company['website']): ?>
                                                <a href="<?php echo htmlspecialchars($company['website']); ?>" target="_blank" class="text-primary">
                                                    <i class="fas fa-external-link-alt me-2"></i><?php echo htmlspecialchars($company['website']); ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">Not specified</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="info-card">
                                        <div class="info-label">Address</div>
                                        <div class="info-value">
                                            <?php if ($company['address']): ?>
                                                <i class="fas fa-map-marker-alt me-2"></i>
                                                <?php echo nl2br(htmlspecialchars($company['address'])); ?>
                                            <?php else: ?>
                                                <span class="text-muted">Not specified</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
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
</body>
</html>