<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../../includes/initial.php';

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

$pageTitle = "Countries Management";
$currentPage = "administration";

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $pdo = getDatabaseConnection();
        
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'add':
                    $stmt = $pdo->prepare("INSERT INTO countries (name, code, code_2, phone_code, currency, is_active) VALUES (?, ?, ?, ?, ?, 1)");
                    $stmt->execute([
                        $_POST['name'],
                        $_POST['code'],
                        $_POST['code_2'],
                        $_POST['phone_code'],
                        $_POST['currency']
                    ]);
                    $_SESSION['success_message'] = "Country added successfully!";
                    header('Location: ' . $_SERVER['PHP_SELF']);
                    exit;
                    
                case 'edit':
                    $stmt = $pdo->prepare("UPDATE countries SET name=?, code=?, code_2=?, phone_code=?, currency=?, is_active=? WHERE id=?");
                    $stmt->execute([
                        $_POST['name'],
                        $_POST['code'],
                        $_POST['code_2'],
                        $_POST['phone_code'],
                        $_POST['currency'],
                        $_POST['is_active'],
                        $_POST['id']
                    ]);
                    $_SESSION['success_message'] = "Country updated successfully!";
                    header('Location: ' . $_SERVER['PHP_SELF']);
                    exit;
                    
                case 'delete':
                    $stmt = $pdo->prepare("UPDATE countries SET is_active = 0 WHERE id = ?");
                    $stmt->execute([$_POST['id']]);
                    $_SESSION['success_message'] = "Country deactivated successfully!";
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

// Get countries
try {
    $pdo = getDatabaseConnection();
    $stmt = $pdo->prepare("SELECT * FROM countries ORDER BY name ASC");
    $stmt->execute();
    $countries = $stmt->fetchAll();
} catch (Exception $e) {
    $error_message = "Error fetching countries: " . $e->getMessage();
    $countries = [];
}
?>
<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
                        <div>
                            <h3 class="fw-bold mb-3">
                                <i class="fas fa-globe me-2 text-primary"></i>Countries Management
                            </h3>
                            <h6 class="op-7 mb-2">Manage countries and location data</h6>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <button class="btn btn-primary btn-round" data-bs-toggle="modal" data-bs-target="#addModal">
                                <i class="fa fa-plus me-2"></i>Add Country
                            </button>
                        </div>
                    </div>

                    <!-- Alert Messages -->
                    <?php if ($success_message): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <strong>Success!</strong> <?= $success_message ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($error_message): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Error!</strong> <?= $error_message ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Main Content -->
                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <div class="d-flex align-items-center">
                                        <h4 class="card-title">Countries List</h4>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table id="basic-datatables" class="display table table-striped table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Name</th>
                                                    <th>Code</th>
                                                    <th>Code 2</th>
                                                    <th>Phone Code</th>
                                                    <th>Currency</th>
                                                    <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($countries as $country): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($country['name']) ?></td>
                                                    <td><?= htmlspecialchars($country['code']) ?></td>
                                                    <td><?= htmlspecialchars($country['code_2']) ?></td>
                                                    <td><?= htmlspecialchars($country['phone_code']) ?></td>
                                                    <td><?= htmlspecialchars($country['currency']) ?></td>
                                                    <td>
                                                        <?php if ($country['is_active']): ?>
                                                            <span class="badge badge-success">Active</span>
                                                        <?php else: ?>
                                                            <span class="badge badge-danger">Inactive</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <div class="form-button-action">
                                                            <button type="button" class="btn btn-link btn-primary btn-lg" 
                                                                    onclick="editCountry(<?= $country['id'] ?>, '<?= htmlspecialchars($country['name']) ?>', '<?= htmlspecialchars($country['code']) ?>', '<?= htmlspecialchars($country['code_2']) ?>', '<?= htmlspecialchars($country['phone_code']) ?>', '<?= htmlspecialchars($country['currency']) ?>', <?= $country['is_active'] ?>)"
                                                                    data-bs-toggle="tooltip" title="Edit">
                                                                <i class="fa fa-edit"></i>
                                                            </button>
                                                            <button type="button" class="btn btn-link btn-danger" 
                                                                    onclick="deleteCountry(<?= $country['id'] ?>, '<?= htmlspecialchars($country['name']) ?>')"
                                                                    data-bs-toggle="tooltip" title="Remove">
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
<!-- Add Modal -->
    <div class="modal fade" id="addModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <h5 class="modal-title">Add New Country</h5>
                    <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        <div class="row">
                            <div class="col-sm-12">
                                <div class="form-group form-group-default">
                                    <label>Country Name</label>
                                    <input type="text" name="name" class="form-control" placeholder="Enter country name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group form-group-default">
                                    <label>Code (3 letters)</label>
                                    <input type="text" name="code" class="form-control" placeholder="USA" maxlength="3" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group form-group-default">
                                    <label>Code 2 (2 letters)</label>
                                    <input type="text" name="code_2" class="form-control" placeholder="US" maxlength="2" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group form-group-default">
                                    <label>Phone Code</label>
                                    <input type="text" name="phone_code" class="form-control" placeholder="+1" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group form-group-default">
                                    <label>Currency</label>
                                    <input type="text" name="currency" class="form-control" placeholder="USD" required>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="submit" class="btn btn-primary">Add Country</button>
                        <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Close</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div class="modal fade" id="editModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <h5 class="modal-title">Edit Country</h5>
                    <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form method="POST" id="editForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" id="editId">
                        <div class="row">
                            <div class="col-sm-12">
                                <div class="form-group form-group-default">
                                    <label>Country Name</label>
                                    <input type="text" name="name" id="editName" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group form-group-default">
                                    <label>Code (3 letters)</label>
                                    <input type="text" name="code" id="editCode" class="form-control" maxlength="3" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group form-group-default">
                                    <label>Code 2 (2 letters)</label>
                                    <input type="text" name="code_2" id="editCode2" class="form-control" maxlength="2" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group form-group-default">
                                    <label>Phone Code</label>
                                    <input type="text" name="phone_code" id="editPhoneCode" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group form-group-default">
                                    <label>Currency</label>
                                    <input type="text" name="currency" id="editCurrency" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label>Status</label>
                                    <select name="is_active" id="editStatus" class="form-control">
                                        <option value="1">Active</option>
                                        <option value="0">Inactive</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="submit" class="btn btn-primary">Update Country</button>
                        <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Close</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<script>
$(document).ready(function() {
    $('#basic-datatables').DataTable({
        "pageLength": 25,
        "order": [[ 0, "asc" ]]
    });
});

function editCountry(id, name, code, code2, phoneCode, currency, isActive) {
    $('#editId').val(id);
    $('#editName').val(name);
    $('#editCode').val(code);
    $('#editCode2').val(code2);
    $('#editPhoneCode').val(phoneCode);
    $('#editCurrency').val(currency);
    $('#editStatus').val(isActive);
    $('#editModal').modal('show');
}

function deleteCountry(id, name) {
    if (confirm('Are you sure you want to deactivate "' + name + '"?')) {
        var form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = '<input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="' + id + '">';
        document.body.appendChild(form);
        form.submit();
    }
}
</script>