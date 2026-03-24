<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../../includes/initial.php';

// Check permission for companies management
checkPagePermission('admin.access');

// Handle delete action
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    // Check delete permission (same as admin access)
    checkPagePermission('admin.access');
    
    try {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->prepare("UPDATE companies SET deleted_at = NOW() WHERE id = ?");
        $stmt->execute([$_GET['id']]);
        $_SESSION['success_message'] = "Company deleted successfully!";
        header('Location: index.php');
        exit;
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Error deleting company: " . $e->getMessage();
    }
}

// Get companies with search and filter
$search = $_GET['search'] ?? '';
$type_filter = $_GET['type'] ?? '';
$status_filter = $_GET['status'] ?? '';

try {
    $pdo = getDatabaseConnection();
    
    $sql = "SELECT * FROM companies WHERE deleted_at IS NULL";
    $params = [];
    
    if ($search) {
        $sql .= " AND (name LIKE ? OR contact_person LIKE ? OR email LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    if ($type_filter) {
        $sql .= " AND type = ?";
        $params[] = $type_filter;
    }
    
    if ($status_filter) {
        $sql .= " AND status = ?";
        $params[] = $status_filter;
    }
    
    $sql .= " ORDER BY name ASC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $companies = $stmt->fetchAll();
    
} catch (Exception $e) {
    $companies = [];
    $error_message = "Error fetching companies: " . $e->getMessage();
}

// Check permissions for display
$canAdd = checkUserPermission('admin_companies.create');
$canEdit = checkUserPermission('admin_companies.edit');
$canDelete = checkUserPermission('admin_companies.delete');
?>
<!-- Page Styles -->
<style>
    .company-type-badge {
        font-size: 0.75rem;
        padding: 0.25rem 0.5rem;
    }
    .status-badge {
        font-size: 0.75rem;
        padding: 0.25rem 0.5rem;
    }
    .action-btn {
        margin: 0.1rem;
        padding: 0.25rem 0.5rem;
        font-size: 0.8rem;
    }
</style>

                    <!-- Page Header -->
                    <div class="page-header">
                        <h3 class="fw-bold mb-3">Companies Management</h3>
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
                                <a href="#">Companies</a>
                            </li>
                        </ul>
                    </div>

                    <!-- Messages -->
                    <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <strong>Success!</strong> <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['error_message'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong>Error!</strong> <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger">
                        <strong>Database Error:</strong> <?php echo htmlspecialchars($error_message); ?>
                    </div>
                    <?php endif; ?>

                    <!-- Companies Table -->
                    <div class="card">
                        <div class="card-header">
                            <div class="d-flex align-items-center">
                                <h4 class="card-title">Companies List</h4>
                                <?php if ($canAdd): ?>
                                <div class="ms-auto">
                                    <a href="add.php" class="btn btn-primary btn-round">
                                        <i class="fa fa-plus me-2"></i>Add Company
                                    </a>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="card-body">
                            <!-- Search Form -->
                            <form method="GET" class="row g-3 mb-4">
                                <div class="col-md-4">
                                    <label for="search" class="form-label">Search</label>
                                    <input type="text" class="form-control" id="search" name="search" 
                                           value="<?php echo htmlspecialchars($search); ?>" 
                                           placeholder="Search by name, contact person, or email">
                                </div>
                                <div class="col-md-3">
                                    <label for="type" class="form-label">Type</label>
                                    <select class="form-select" id="type" name="type">
                                        <option value="">All Types</option>
                                        <option value="vendor" <?php echo $type_filter === 'vendor' ? 'selected' : ''; ?>>Vendor</option>
                                        <option value="supplier" <?php echo $type_filter === 'supplier' ? 'selected' : ''; ?>>Supplier</option>
                                        <option value="manufacturer" <?php echo $type_filter === 'manufacturer' ? 'selected' : ''; ?>>Manufacturer</option>
                                        <option value="other" <?php echo $type_filter === 'other' ? 'selected' : ''; ?>>Other</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label for="status" class="form-label">Status</label>
                                    <select class="form-select" id="status" name="status">
                                        <option value="">All Status</option>
                                        <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                                        <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">&nbsp;</label>
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-search me-1"></i>Search
                                        </button>
                                    </div>
                                </div>
                            </form>

                            <!-- Companies Table -->
                            <?php if (count($companies) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>Company Name</th>
                                            <th>Type</th>
                                            <th>Contact Person</th>
                                            <th>Email</th>
                                            <th>Phone</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($companies as $company): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($company['name']); ?></strong>
                                                <?php if ($company['website']): ?>
                                                <br><small><a href="<?php echo htmlspecialchars($company['website']); ?>" target="_blank" class="text-primary">
                                                    <i class="fas fa-external-link-alt me-1"></i>Website
                                                </a></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge company-type-badge 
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
                                            </td>
                                            <td><?php echo htmlspecialchars($company['contact_person'] ?: '-'); ?></td>
                                            <td>
                                                <?php if ($company['email']): ?>
                                                    <a href="mailto:<?php echo htmlspecialchars($company['email']); ?>">
                                                        <?php echo htmlspecialchars($company['email']); ?>
                                                    </a>
                                                <?php else: ?>
                                                    -
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($company['phone']): ?>
                                                    <a href="tel:<?php echo htmlspecialchars($company['phone']); ?>">
                                                        <?php echo htmlspecialchars($company['phone']); ?>
                                                    </a>
                                                <?php else: ?>
                                                    -
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge status-badge <?php echo $company['status'] === 'active' ? 'badge-success' : 'badge-secondary'; ?>">
                                                    <?php echo ucfirst($company['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="view.php?id=<?php echo $company['id']; ?>" 
                                                       class="btn btn-sm btn-info action-btn" title="View">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <?php if ($canEdit): ?>
                                                    <a href="edit.php?id=<?php echo $company['id']; ?>" 
                                                       class="btn btn-sm btn-warning action-btn" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <?php endif; ?>
                                                    <?php if ($canDelete): ?>
                                                    <a href="?action=delete&id=<?php echo $company['id']; ?>" 
                                                       class="btn btn-sm btn-danger action-btn" title="Delete"
                                                       onclick="return confirm('Are you sure you want to delete this company?')">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-building fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No Companies Found</h5>
                                <p class="text-muted">
                                    <?php if ($search || $type_filter || $status_filter): ?>
                                        No companies match your search criteria. Try adjusting your filters.
                                    <?php else: ?>
                                        You haven't added any companies yet.
                                    <?php endif; ?>
                                </p>
                                <?php if ($canAdd): ?>
                                <a href="add.php" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>Add First Company
                                </a>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

