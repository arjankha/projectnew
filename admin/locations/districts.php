<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/core/auth.php';

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

// Simple permission helper for backward compatibility
if (!function_exists('hasPermission')) {
    function hasPermission($permission) {
        return true; // Allow all for now - can be enhanced later
    }
}

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

$pageTitle = "Districts Management";
$currentPage = "administration";

// Get province filter
$province_id = isset($_GET['province_id']) ? (int)$_GET['province_id'] : null;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $pdo = getDatabaseConnection();
        
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'add':
                    $stmt = $pdo->prepare("INSERT INTO districts (province_id, district_name) VALUES (?, ?)");
                    $stmt->execute([
                        $_POST['province_id'],
                        $_POST['name']
                    ]);
                    $_SESSION['success_message'] = "District added successfully!";
                    header('Location: ' . $_SERVER['PHP_SELF']);
                    exit;
                    
                case 'edit':
                    $stmt = $pdo->prepare("UPDATE districts SET province_id=?, district_name=? WHERE district_id=?");
                    $stmt->execute([
                        $_POST['province_id'],
                        $_POST['name'],
                        $_POST['id']
                    ]);
                    $_SESSION['success_message'] = "District updated successfully!";
                    header('Location: ' . $_SERVER['PHP_SELF']);
                    exit;
                    
                case 'delete':
                    $stmt = $pdo->prepare("DELETE FROM districts WHERE district_id = ?");
                    $stmt->execute([$_POST['id']]);
                    $_SESSION['success_message'] = "District deleted successfully!";
                    header('Location: ' . $_SERVER['PHP_SELF']);
                    exit;
            }
        }
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Error: " . $e->getMessage();
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Get districts list with province and country info
$pdo = getDatabaseConnection();
$sql = "
    SELECT d.district_id as id, d.district_name as name, p.province_name, c.name as country_name,
           COUNT(m.municipality_id) as municipalities_count
    FROM districts d
    JOIN provinces p ON d.province_id = p.province_id
    JOIN countries c ON p.country_id = c.id
    LEFT JOIN municipalities m ON d.district_id = m.district_id
";

if ($province_id) {
    $sql .= " WHERE d.province_id = ?";
}

$sql .= " GROUP BY d.district_id ORDER BY c.name, p.province_name, d.district_name";

$stmt = $pdo->prepare($sql);
if ($province_id) {
    $stmt->execute([$province_id]);
} else {
    $stmt->execute();
}
$districts = $stmt->fetchAll();

// Get countries for dropdown
$stmt = $pdo->query("SELECT id, name FROM countries ORDER BY name");
$countries = $stmt->fetchAll();

// Get provinces for dropdown
$provinces_sql = "SELECT p.province_id, p.province_name, c.name as country_name FROM provinces p JOIN countries c ON p.country_id = c.id ORDER BY c.name, p.province_name";
$stmt = $pdo->prepare($provinces_sql);
$stmt->execute();
$provinces = $stmt->fetchAll();

// Get selected province info if filtering
$selected_province = null;
if ($province_id) {
    $stmt = $pdo->prepare("SELECT p.province_name, c.name as country_name FROM provinces p JOIN countries c ON p.country_id = c.id WHERE p.province_id = ?");
    $stmt->execute([$province_id]);
    $selected_province = $stmt->fetch();
}

?>
<!DOCTYPE html>
<html lang="en">
<?php include '../../includes/header.php'; ?>
<body>
    <div class="wrapper">
        <?php include '../../includes/sidebar.php'; ?>
        <div class="main-panel">
            <?php include '../../includes/navbar.php'; ?>
    <div class="page-inner">
        <!-- Page Header -->
        <div class="page-header">
            <h3 class="fw-bold mb-3">Districts Management</h3>
            <ul class="breadcrumbs mb-3">
                <li class="nav-home">
                    <a href="../dashboard.php"><i class="icon-home"></i></a>
                </li>
                <li class="separator"><i class="icon-arrow-right"></i></li>
                <li class="nav-item">
                    <a href="index.php">Location Management</a>
                </li>
                <li class="separator"><i class="icon-arrow-right"></i></li>
                <li class="nav-item">
                    <a href="#">Districts</a>
                </li>
            </ul>
        </div>

        <!-- Alerts -->
        <?php if ($success_message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <strong>Success!</strong> <?php echo htmlspecialchars($success_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <strong>Error!</strong> <?php echo htmlspecialchars($error_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Filter Section -->
        <div class="row mb-3">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="provinceFilter">Filter by Province:</label>
                                    <select class="form-control" id="provinceFilter" onchange="filterByProvince()">
                                        <option value="">All Provinces</option>
                                        <?php foreach ($provinces as $province): ?>
                                            <option value="<?php echo $province['province_id']; ?>" 
                                                    <?php echo ($province_id == $province['province_id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($province['province_name']) . ' (' . htmlspecialchars($province['country_name']) . ')'; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <?php if ($selected_province): ?>
                            <div class="col-md-6">
                                <div class="alert alert-info mb-0">
                                    <i class="fas fa-filter"></i> Showing districts for: <strong><?php echo htmlspecialchars($selected_province['province_name']); ?></strong>, 
                                    <?php echo htmlspecialchars($selected_province['country_name']); ?>
                                    <a href="districts.php" class="btn btn-secondary btn-sm ms-2">Show All</a>
                                </div>
                            </div>
                            <?php endif; ?>
                            <div class="col-md-3 text-end">
                                <a href="provinces.php" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-map"></i> Manage Provinces
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Districts List -->
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <div class="d-flex align-items-center">
                            <h4 class="card-title">Districts List</h4>
                            <button class="btn btn-primary btn-round ms-auto" data-bs-toggle="modal" data-bs-target="#addDistrictModal">
                                <i class="fa fa-plus"></i> Add District
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="districtsTable" class="display table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>District Name</th>
                                        <th>Province</th>
                                        <th>Country</th>
                                        <th>Municipalities</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($districts as $district): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <i class="fas fa-map-marker-alt me-2 text-primary"></i>
                                                    <strong><?php echo htmlspecialchars($district['name']); ?></strong>
                                                </div>
                                            </td>
                                            <td><?php echo htmlspecialchars($district['province_name']); ?></td>
                                            <td>
                                                <span class="badge badge-secondary"><?php echo htmlspecialchars($district['country_name']); ?></span>
                                            </td>
                                            <td>
                                                <span class="badge badge-primary"><?php echo $district['municipalities_count']; ?></span>
                                                <a href="municipalities.php?district_id=<?php echo $district['id']; ?>" class="btn btn-link btn-sm p-0 ms-1">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                            <td>
                                                <div class="form-button-action">
                                                    <button type="button" 
                                                            class="btn btn-link btn-primary btn-lg edit-district"
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#editDistrictModal"
                                                            data-id="<?php echo $district['id']; ?>"
                                                            data-name="<?php echo htmlspecialchars($district['name']); ?>"
                                                            data-province-id="<?php echo $district['province_id']; ?>">
                                                        <i class="fa fa-edit"></i>
                                                    </button>
                                                    <button type="button" 
                                                            class="btn btn-link btn-danger delete-district"
                                                            data-id="<?php echo $district['id']; ?>"
                                                            data-name="<?php echo htmlspecialchars($district['name']); ?>">
                                                        <i class="fa fa-times"></i>
                                                    </button>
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

<!-- Add District Modal -->
<div class="modal fade" id="addDistrictModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New District</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="province_id">Province <span class="text-danger">*</span></label>
                                <select class="form-control" id="province_id" name="province_id" required>
                                    <option value="">Select Province</option>
                                    <?php foreach ($provinces as $province): ?>
                                        <option value="<?php echo $province['province_id']; ?>" 
                                                <?php echo ($province_id == $province['province_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($province['province_name']) . ' (' . htmlspecialchars($province['country_name']) . ')'; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="name">District Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="name" name="name" required>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add District</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit District Modal -->
<div class="modal fade" id="editDistrictModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit District</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="edit_province_id">Province <span class="text-danger">*</span></label>
                                <select class="form-control" id="edit_province_id" name="province_id" required>
                                    <?php foreach ($provinces as $province): ?>
                                        <option value="<?php echo $province['province_id']; ?>">
                                            <?php echo htmlspecialchars($province['province_name']) . ' (' . htmlspecialchars($province['country_name']) . ')'; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="edit_name">District Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="edit_name" name="name" required>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update District</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Form -->
<form id="deleteForm" method="POST" style="display: none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="delete_id">
</form>





        </div>
    </div>

<?php include '../../includes/footer.php'; ?>
</body>
</html>