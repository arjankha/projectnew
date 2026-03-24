<?php
session_start();
require_once '../../config/config.php';

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

$pageTitle = "Provinces Management";
$currentPage = "administration";

// Get country filter
$country_id = isset($_GET['country_id']) ? (int)$_GET['country_id'] : null;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $pdo = getDatabaseConnection();
        
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'add':
                    $stmt = $pdo->prepare("INSERT INTO provinces (country_id, name, code, type) VALUES (?, ?, ?, ?)");
                    $stmt->execute([
                        $_POST['country_id'],
                        $_POST['name'],
                        $_POST['code'],
                        $_POST['type']
                    ]);
                    $_SESSION['success_message'] = "Province added successfully!";
                    header('Location: ' . $_SERVER['PHP_SELF']);
                    exit;
                    
                case 'edit':
                    $stmt = $pdo->prepare("UPDATE provinces SET country_id=?, name=?, code=?, type=?, is_active=? WHERE id=?");
                    $stmt->execute([
                        $_POST['country_id'],
                        $_POST['name'],
                        $_POST['code'],
                        $_POST['type'],
                        isset($_POST['is_active']) ? 1 : 0,
                        $_POST['id']
                    ]);
                    $_SESSION['success_message'] = "Province updated successfully!";
                    header('Location: ' . $_SERVER['PHP_SELF']);
                    exit;
                    
                case 'delete':
                    $stmt = $pdo->prepare("DELETE FROM provinces WHERE id = ?");
                    $stmt->execute([$_POST['id']]);
                    $_SESSION['success_message'] = "Province deleted successfully!";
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

// Get provinces list with country info
$pdo = getDatabaseConnection();
$sql = "
    SELECT p.*, c.name as country_name, c.code as country_code,
           COUNT(m.id) as municipalities_count
    FROM provinces p
    JOIN countries c ON p.country_id = c.id
    LEFT JOIN municipalities m ON p.id = m.province_id AND m.is_active = 1
";

if ($country_id) {
    $sql .= " WHERE p.country_id = ?";
}

$sql .= " GROUP BY p.id ORDER BY c.name, p.name";

$stmt = $pdo->prepare($sql);
if ($country_id) {
    $stmt->execute([$country_id]);
} else {
    $stmt->execute();
}
$provinces = $stmt->fetchAll();

// Get countries for dropdown
$stmt = $pdo->query("SELECT id, name FROM countries WHERE is_active = 1 ORDER BY name");
$countries = $stmt->fetchAll();

// Get selected country info if filtering
$selected_country = null;
if ($country_id) {
    $stmt = $pdo->prepare("SELECT name FROM countries WHERE id = ?");
    $stmt->execute([$country_id]);
    $selected_country = $stmt->fetchColumn();
}

include '../../includes/header.php';
?>

<div class="container-fluid">
    <div class="page-inner">
        <!-- Page Header -->
        <div class="page-header">
            <h3 class="fw-bold mb-3">States/Provinces Management</h3>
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
                    <a href="#">States/Provinces</a>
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
                            <div class="col-md-6">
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
                            <div class="col-md-6 text-end">
                                <?php if ($country_id): ?>
                                    <span class="badge badge-info">Showing states for: <?php echo htmlspecialchars($selected_country); ?></span>
                                    <a href="states.php" class="btn btn-secondary btn-sm">Show All</a>
                                <?php endif; ?>
                                <a href="countries.php" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-globe"></i> Manage Countries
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
                            <h4 class="card-title">States/Provinces List</h4>
                            <?php if (hasPermission('states_manage')): ?>
                                <button class="btn btn-primary btn-round ms-auto" data-bs-toggle="modal" data-bs-target="#addStateModal">
                                    <i class="fa fa-plus"></i> Add State/Province
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="statesTable" class="display table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>State/Province Name</th>
                                        <th>Country</th>
                                        <th>Code</th>
                                        <th>Type</th>
                                        <th>Municipalities</th>
                                        <th>Counters</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($states as $state): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <i class="fas fa-map me-2 text-success"></i>
                                                    <strong><?php echo htmlspecialchars($state['name']); ?></strong>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge badge-secondary"><?php echo htmlspecialchars($state['country_name']); ?></span>
                                            </td>
                                            <td><?php echo htmlspecialchars($state['code']); ?></td>
                                            <td>
                                                <span class="badge badge-info"><?php echo ucfirst($state['type']); ?></span>
                                            </td>
                                            <td>
                                                <span class="badge badge-success"><?php echo $state['municipalities_count']; ?> municipalities</span>
                                            </td>
                                            <td>
                                                <span class="badge badge-warning"><?php echo $state['counters_count']; ?> counters</span>
                                            </td>
                                            <td>
                                                <?php if ($state['is_active']): ?>
                                                    <span class="badge badge-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge badge-danger">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="form-button-action">
                                                    <a href="municipalities.php?state_id=<?php echo $state['id']; ?>" 
                                                       class="btn btn-link btn-info btn-lg" 
                                                       title="View Municipalities">
                                                        <i class="fa fa-city"></i>
                                                    </a>
                                                    <?php if (hasPermission('states_manage')): ?>
                                                        <button type="button" 
                                                                class="btn btn-link btn-primary btn-lg edit-state"
                                                                data-bs-toggle="modal" 
                                                                data-bs-target="#editStateModal"
                                                                data-id="<?php echo $state['id']; ?>"
                                                                data-country-id="<?php echo $state['country_id']; ?>"
                                                                data-name="<?php echo htmlspecialchars($state['name']); ?>"
                                                                data-code="<?php echo htmlspecialchars($state['code']); ?>"
                                                                data-type="<?php echo $state['type']; ?>"
                                                                data-active="<?php echo $state['is_active']; ?>"
                                                                title="Edit">
                                                            <i class="fa fa-edit"></i>
                                                        </button>
                                                        <button type="button" 
                                                                class="btn btn-link btn-danger btn-lg delete-state"
                                                                data-id="<?php echo $state['id']; ?>"
                                                                data-name="<?php echo htmlspecialchars($state['name']); ?>"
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

<!-- Add State Modal -->
<?php if (hasPermission('states_manage')): ?>
<div class="modal fade" id="addStateModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title">Add New State/Province</h5>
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
                                <label for="country_id">Country <span class="text-danger">*</span></label>
                                <select class="form-control" id="country_id" name="country_id" required>
                                    <option value="">Select Country</option>
                                    <?php foreach ($countries as $country): ?>
                                        <option value="<?php echo $country['id']; ?>" 
                                                <?php echo ($country_id == $country['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($country['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="form-group">
                                <label for="name">State/Province Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="name" name="name" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="code">Code</label>
                                <input type="text" class="form-control" id="code" name="code" maxlength="10">
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="type">Type</label>
                                <select class="form-control" id="type" name="type">
                                    <option value="state">State</option>
                                    <option value="province">Province</option>
                                    <option value="region">Region</option>
                                    <option value="territory">Territory</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Add State/Province</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit State Modal -->
<div class="modal fade" id="editStateModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title">Edit State/Province</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" id="editStateForm">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="edit_country_id">Country <span class="text-danger">*</span></label>
                                <select class="form-control" id="edit_country_id" name="country_id" required>
                                    <?php foreach ($countries as $country): ?>
                                        <option value="<?php echo $country['id']; ?>">
                                            <?php echo htmlspecialchars($country['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="form-group">
                                <label for="edit_name">State/Province Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="edit_name" name="name" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="edit_code">Code</label>
                                <input type="text" class="form-control" id="edit_code" name="code" maxlength="10">
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="edit_type">Type</label>
                                <select class="form-control" id="edit_type" name="type">
                                    <option value="state">State</option>
                                    <option value="province">Province</option>
                                    <option value="region">Region</option>
                                    <option value="territory">Territory</option>
                                </select>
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
                    <button type="submit" class="btn btn-primary">Update State/Province</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete State Modal -->
<div class="modal fade" id="deleteStateModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title">Delete State/Province</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" id="deleteStateForm">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="delete_id">
                <div class="modal-body">
                    <p>Are you sure you want to delete the state/province <strong id="delete_name"></strong>?</p>
                    <p class="text-danger"><small>This action cannot be undone and will also delete all associated municipalities.</small></p>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete State/Province</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
$(document).ready(function() {
    // Initialize DataTable
    $('#statesTable').DataTable({
        "pageLength": 25,
        "responsive": true,
        "order": [[1, "asc"], [0, "asc"]]
    });
    
    // Edit state modal
    $('.edit-state').click(function() {
        $('#edit_id').val($(this).data('id'));
        $('#edit_country_id').val($(this).data('country-id'));
        $('#edit_name').val($(this).data('name'));
        $('#edit_code').val($(this).data('code'));
        $('#edit_type').val($(this).data('type'));
        $('#edit_is_active').prop('checked', $(this).data('active') == 1);
    });
    
    // Delete state modal
    $('.delete-state').click(function() {
        $('#delete_id').val($(this).data('id'));
        $('#delete_name').text($(this).data('name'));
        $('#deleteStateModal').modal('show');
    });
});

function filterByCountry() {
    var countryId = document.getElementById('countryFilter').value;
    if (countryId) {
        window.location.href = 'states.php?country_id=' + countryId;
    } else {
        window.location.href = 'states.php';
    }
}
</script>

<?php include '../../includes/footer.php'; ?>
