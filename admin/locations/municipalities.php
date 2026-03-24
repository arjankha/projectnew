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

$pageTitle = "Municipalities Management";
$currentPage = "administration";

// Get filters
$district_id = isset($_GET['district_id']) ? (int)$_GET['district_id'] : null;
$province_id = isset($_GET['province_id']) ? (int)$_GET['province_id'] : null;
$country_id = isset($_GET['country_id']) ? (int)$_GET['country_id'] : null;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $pdo = getDatabaseConnection();
        
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'add':
                    $stmt = $pdo->prepare("INSERT INTO municipalities (district_id, municipality_name) VALUES (?, ?)");
                    $stmt->execute([
                        $_POST['district_id'],
                        $_POST['name']
                    ]);
                    $_SESSION['success_message'] = "Municipality added successfully!";
                    header('Location: ' . $_SERVER['PHP_SELF']);
                    exit;
                    
                case 'edit':
                    $stmt = $pdo->prepare("UPDATE municipalities SET district_id=?, municipality_name=? WHERE municipality_id=?");
                    $stmt->execute([
                        $_POST['district_id'],
                        $_POST['name'],
                        $_POST['id']
                    ]);
                    $_SESSION['success_message'] = "Municipality updated successfully!";
                    header('Location: ' . $_SERVER['PHP_SELF']);
                    exit;
                    
                case 'delete':
                    $stmt = $pdo->prepare("DELETE FROM municipalities WHERE municipality_id = ?");
                    $stmt->execute([$_POST['id']]);
                    $_SESSION['success_message'] = "Municipality deleted successfully!";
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

// Get municipalities list with district, province and country info
$pdo = getDatabaseConnection();
$sql = "
    SELECT m.municipality_id as id, m.municipality_name as name, 
           d.district_name, p.province_name, c.name as country_name
    FROM municipalities m
    JOIN districts d ON m.district_id = d.district_id
    JOIN provinces p ON d.province_id = p.province_id
    JOIN countries c ON p.country_id = c.id
";

$params = [];
$conditions = [];

if ($district_id) {
    $conditions[] = "m.district_id = ?";
    $params[] = $district_id;
} elseif ($province_id) {
    $conditions[] = "d.province_id = ?";
    $params[] = $province_id;
} elseif ($country_id) {
    $conditions[] = "c.id = ?";
    $params[] = $country_id;
}

if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}

$sql .= " GROUP BY m.municipality_id ORDER BY c.name, p.province_name, d.district_name, m.municipality_name";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$municipalities = $stmt->fetchAll();

// Get countries for dropdown
$stmt = $pdo->query("SELECT id, name FROM countries WHERE is_active = 1 ORDER BY name");
$countries = $stmt->fetchAll();

// Get districts for dropdown (filtered by province if selected)
$districts_sql = "SELECT d.district_id, d.district_name, p.province_name, c.name as country_name FROM districts d JOIN provinces p ON d.province_id = p.province_id JOIN countries c ON p.country_id = c.id ORDER BY c.name, p.province_name, d.district_name";
$stmt = $pdo->prepare($districts_sql);
$stmt->execute();
$districts = $stmt->fetchAll();

// Get selected location info if filtering
$selected_info = [];
if ($district_id) {
    $stmt = $pdo->prepare("SELECT d.district_name, p.province_name, c.name as country_name FROM districts d JOIN provinces p ON d.province_id = p.province_id JOIN countries c ON p.country_id = c.id WHERE d.district_id = ?");
    $stmt->execute([$district_id]);
    $selected_info = $stmt->fetch();
} elseif ($province_id) {
    $stmt = $pdo->prepare("SELECT p.province_name, c.name as country_name FROM provinces p JOIN countries c ON p.country_id = c.id WHERE p.province_id = ?");
    $stmt->execute([$province_id]);
    $selected_info = $stmt->fetch();
} elseif ($country_id) {
    $stmt = $pdo->prepare("SELECT name as country_name FROM countries WHERE id = ?");
    $stmt->execute([$country_id]);
    $result = $stmt->fetch();
    if ($result) {
        $selected_info = ['country_name' => $result['country_name']];
    }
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
            <h3 class="fw-bold mb-3">Municipalities Management</h3>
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
                    <a href="../index.php">Administration</a>
                </li>
                <li class="separator">
                    <i class="icon-arrow-right"></i>
                </li>
                <li class="nav-item">
                    <a href="#">Location Setup</a>
                </li>
                <li class="separator">
                    <i class="icon-arrow-right"></i>
                </li>
                <li class="nav-item">
                    <a href="#">Municipalities</a>
                </li>
            </ul>
        </div>

        <!-- Alert Messages -->
        <?php if (isset($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Filter Card -->
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="countryFilter">Filter by Country:</label>
                                    <select class="form-control" id="countryFilter" onchange="filterByCountry()">
                                        <option value="">All Countries</option>
                                        <?php foreach ($countries as $country): ?>
                                            <option value="<?php echo $country['id']; ?>" 
                                                    <?php echo ($country_id == $country['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($country['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="districtFilter">Filter by District:</label>
                                    <select class="form-control" id="districtFilter" onchange="filterByDistrict()">
                                        <option value="">All Districts</option>
                                        <?php foreach ($districts as $district): ?>
                                            <option value="<?php echo $district['district_id']; ?>" 
                                                    <?php echo ($district_id == $district['district_id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($district['district_name']) . ' (' . htmlspecialchars($district['province_name']) . ', ' . htmlspecialchars($district['country_name']) . ')'; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4 text-end">
                                <?php if (!empty($selected_info)): ?>
                                    <div class="mb-2">
                                        <?php if (isset($selected_info['district_name'])): ?>
                                            <span class="badge badge-info">District: <?php echo htmlspecialchars($selected_info['district_name']); ?></span>
                                        <?php endif; ?>
                                        <?php if (isset($selected_info['province_name'])): ?>
                                            <span class="badge badge-warning">Province: <?php echo htmlspecialchars($selected_info['province_name']); ?></span>
                                        <?php endif; ?>
                                        <span class="badge badge-secondary">Country: <?php echo htmlspecialchars($selected_info['country_name']); ?></span>
                                    </div>
                                    <a href="municipalities.php" class="btn btn-secondary btn-sm">Show All</a>
                                <?php endif; ?>
                                <a href="districts.php" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-map-marker-alt"></i> Manage Districts
                                </a>
                                <a href="provinces.php" class="btn btn-outline-warning btn-sm">
                                    <i class="fas fa-map"></i> Manage Provinces
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <div class="d-flex align-items-center">
                            <h4 class="card-title">Municipalities List</h4>
                            <?php if (hasPermission('municipalities_manage')): ?>
                                <button class="btn btn-primary btn-round ms-auto" data-bs-toggle="modal" data-bs-target="#addMunicipalityModal">
                                    <i class="fa fa-plus"></i> Add Municipality
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="municipalitiesTable" class="display table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Municipality Name</th>
                                        <th>District</th>
                                        <th>Province</th>
                                        <th>Country</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($municipalities as $municipality): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <i class="fas fa-city me-2 text-warning"></i>
                                                    <strong><?php echo htmlspecialchars($municipality['name']); ?></strong>
                                                </div>
                                            </td>
                                            <td><?php echo htmlspecialchars($municipality['district_name']); ?></td>
                                            <td><?php echo htmlspecialchars($municipality['province_name']); ?></td>
                                            <td>
                                                <span class="badge badge-secondary"><?php echo htmlspecialchars($municipality['country_name']); ?></span>
                                            </td>
                                            <td>
                                                <?php if ($municipality['is_active']): ?>
                                                    <span class="badge badge-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge badge-danger">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="form-button-action">
                                                    <?php if (hasPermission('municipalities_manage')): ?>
                                                        <button type="button" 
                                                                class="btn btn-link btn-primary btn-lg edit-municipality"
                                                                data-bs-toggle="modal" 
                                                                data-bs-target="#editMunicipalityModal"
                                                                data-id="<?php echo $municipality['id']; ?>"
                                                                data-province-id="<?php echo $municipality['province_id']; ?>"
                                                                data-name="<?php echo htmlspecialchars($municipality['name']); ?>"
                                                                data-type="<?php echo $municipality['type']; ?>"
                                                                data-postal="<?php echo htmlspecialchars($municipality['postal_code']); ?>"
                                                                data-latitude="<?php echo $municipality['latitude']; ?>"
                                                                data-longitude="<?php echo $municipality['longitude']; ?>"
                                                                data-population="<?php echo $municipality['population']; ?>"
                                                                data-area="<?php echo $municipality['area_km2']; ?>"
                                                                data-active="<?php echo $municipality['is_active']; ?>"
                                                                title="Edit">
                                                            <i class="fa fa-edit"></i>
                                                        </button>
                                                        <button type="button" 
                                                                class="btn btn-link btn-danger btn-lg delete-municipality"
                                                                data-id="<?php echo $municipality['id']; ?>"
                                                                data-name="<?php echo htmlspecialchars($municipality['name']); ?>"
                                                                title="Delete">
                                                            <i class="fa fa-times"></i>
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

<!-- Add Municipality Modal -->
<?php if (hasPermission('municipalities_manage')): ?>
<div class="modal fade" id="addMunicipalityModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title">Add New Municipality</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="district_id">District <span class="text-danger">*</span></label>
                                <select class="form-control" id="district_id" name="district_id" required>
                                    <option value="">Select District</option>
                                    <?php foreach ($districts as $district): ?>
                                        <option value="<?php echo $district['district_id']; ?>" 
                                                <?php echo ($district_id == $district['district_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($district['district_name']) . ' (' . htmlspecialchars($district['province_name']) . ', ' . htmlspecialchars($district['country_name']) . ')'; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="name">Municipality Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="name" name="name" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="type">Type</label>
                                <select class="form-control" id="type" name="type">
                                    <option value="municipality">Municipality</option>
                                    <option value="city">City</option>
                                    <option value="district">District</option>
                                    <option value="sub_district">Sub District</option>
                                    <option value="ward">Ward</option>
                                    <option value="village">Village</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="postal_code">Postal Code</label>
                                <input type="text" class="form-control" id="postal_code" name="postal_code">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="latitude">Latitude</label>
                                <input type="number" step="0.00000001" class="form-control" id="latitude" name="latitude">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="longitude">Longitude</label>
                                <input type="number" step="0.00000001" class="form-control" id="longitude" name="longitude">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="population">Population</label>
                                <input type="number" class="form-control" id="population" name="population">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="area_km2">Area (km²)</label>
                                <input type="number" step="0.01" class="form-control" id="area_km2" name="area_km2">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Add Municipality</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Municipality Modal -->
<div class="modal fade" id="editMunicipalityModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title">Edit Municipality</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" id="editMunicipalityForm">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="edit_province_id">Province <span class="text-danger">*</span></label>
                                <select class="form-control" id="edit_province_id" name="province_id" required>
                                    <?php foreach ($provinces as $province): ?>
                                        <option value="<?php echo $province['id']; ?>">
                                            <?php echo htmlspecialchars($province['name']) . ' (' . htmlspecialchars($province['country_name']) . ')'; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="edit_name">Municipality Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="edit_name" name="name" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="edit_type">Type</label>
                                <select class="form-control" id="edit_type" name="type">
                                    <option value="municipality">Municipality</option>
                                    <option value="city">City</option>
                                    <option value="district">District</option>
                                    <option value="sub_district">Sub District</option>
                                    <option value="ward">Ward</option>
                                    <option value="village">Village</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="edit_postal_code">Postal Code</label>
                                <input type="text" class="form-control" id="edit_postal_code" name="postal_code">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="edit_latitude">Latitude</label>
                                <input type="number" step="0.00000001" class="form-control" id="edit_latitude" name="latitude">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="edit_longitude">Longitude</label>
                                <input type="number" step="0.00000001" class="form-control" id="edit_longitude" name="longitude">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="edit_population">Population</label>
                                <input type="number" class="form-control" id="edit_population" name="population">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="edit_area_km2">Area (km²)</label>
                                <input type="number" step="0.01" class="form-control" id="edit_area_km2" name="area_km2">
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="edit_is_active" name="is_active">
                                <label class="form-check-label" for="edit_is_active">
                                    Active
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Update Municipality</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Municipality Modal -->
<div class="modal fade" id="deleteMunicipalityModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title">Delete Municipality</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" id="deleteMunicipalityForm">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="delete_id">
                <div class="modal-body">
                    <p>Are you sure you want to delete the municipality <strong id="delete_name"></strong>?</p>
                    <p class="text-danger"><small>This action cannot be undone.</small></p>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete Municipality</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
$(document).ready(function() {
    // Initialize DataTable
    $('#municipalitiesTable').DataTable({
        "pageLength": 25,
        "responsive": true,
        "order": [[2, "asc"], [1, "asc"], [0, "asc"]]
    });
    
    // Edit municipality modal
    $('.edit-municipality').click(function() {
        $('#edit_id').val($(this).data('id'));
        $('#edit_province_id').val($(this).data('province-id'));
        $('#edit_name').val($(this).data('name'));
        $('#edit_type').val($(this).data('type'));
        $('#edit_postal_code').val($(this).data('postal'));
        $('#edit_latitude').val($(this).data('latitude'));
        $('#edit_longitude').val($(this).data('longitude'));
        $('#edit_population').val($(this).data('population'));
        $('#edit_area_km2').val($(this).data('area'));
        $('#edit_is_active').prop('checked', $(this).data('active') == 1);
    });
    
    // Delete municipality modal
    $('.delete-municipality').click(function() {
        $('#delete_id').val($(this).data('id'));
        $('#delete_name').text($(this).data('name'));
        $('#deleteMunicipalityModal').modal('show');
    });
});

function filterByCountry() {
    var countryId = document.getElementById('countryFilter').value;
    if (countryId) {
        window.location.href = 'municipalities.php?country_id=' + countryId;
    } else {
        window.location.href = 'municipalities.php';
    }
}

function filterByDistrict() {
    var districtId = document.getElementById('districtFilter').value;
    if (districtId) {
        window.location.href = 'municipalities.php?district_id=' + districtId;
    } else {
        window.location.href = 'municipalities.php';
    }
}
</script>

        </div>
    </div>
    
<?php include '../../includes/footer.php'; ?>
</body>
</html>


