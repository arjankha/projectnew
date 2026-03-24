<?php
/**
 * Manage Emergency Contacts
 */
include '../includes/initial.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

require_once __DIR__ . '/../includes/permission_check.php';
if (!checkUserPermission('emergency.access')) {
    include '../403.php';
    exit;
}

$pdo = getDatabaseConnection();
$pageTitle = "Emergency Contacts";

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $stmt = $pdo->prepare("INSERT INTO emergency_contacts (name, phone, type, description, is_active) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$_POST['name'], $_POST['phone'], $_POST['type'], $_POST['description'], $_POST['is_active']]);
            $message = "Contact added successfully";
        } elseif ($_POST['action'] === 'update') {
            $stmt = $pdo->prepare("UPDATE emergency_contacts SET name = ?, phone = ?, type = ?, description = ?, is_active = ? WHERE id = ?");
            $stmt->execute([$_POST['name'], $_POST['phone'], $_POST['type'], $_POST['description'], $_POST['is_active'], $_POST['id']]);
            $message = "Contact updated successfully";
        } elseif ($_POST['action'] === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM emergency_contacts WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            $message = "Contact deleted successfully";
        }
        header('Location: emergency-contacts.php');
        exit;
    }
}

// Get contacts
$contacts = $pdo->query("SELECT * FROM emergency_contacts ORDER BY display_order, type, name")->fetchAll(PDO::FETCH_ASSOC);
?>

    <div class="page-header">
        <h4 class="page-title">Emergency Contacts</h4>
        <ul class="breadcrumbs">
            <li class="nav-home"><a href="../index.php"><i class="flaticon-home"></i></a></li>
            <li class="separator"><i class="flaticon-right-arrow"></i></li>
            <li class="nav-item"><a href="index.php">Emergency Management</a></li>
            <li class="separator"><i class="flaticon-right-arrow"></i></li>
            <li class="nav-item"><a href="#">Contacts</a></li>
        </ul>
    </div>

    <!-- Add New Contact -->
    <div class="card card-round">
        <div class="card-header">
            <div class="card-head-row">
                <div class="card-title">Add Emergency Contact</div>
            </div>
        </div>
        <div class="card-body">
            <form method="POST" class="row g-3">
                <input type="hidden" name="action" value="add">
                <div class="col-md-3">
                    <label class="form-label">Name *</label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Hospital Ambulance" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Phone *</label>
                    <input type="text" name="phone" class="form-control" placeholder="e.g. 102" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Type *</label>
                    <select name="type" class="form-select" required>
                        <option value="ambulance">Ambulance</option>
                        <option value="police">Police</option>
                        <option value="fire">Fire</option>
                        <option value="hospital">Hospital</option>
                        <option value="helpline">Helpline</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Description</label>
                    <input type="text" name="description" class="form-control" placeholder="Optional description">
                </div>
                <div class="col-md-1">
                    <label class="form-label">Active</label>
                    <select name="is_active" class="form-select">
                        <option value="1">Yes</option>
                        <option value="0">No</option>
                    </select>
                </div>
                <div class="col-md-1 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-plus"></i></button>
                </div>
            </form>
        </div>
    </div>

    <!-- Contacts List -->
    <div class="card card-round">
        <div class="card-header">
            <div class="card-head-row">
                <div class="card-title">Emergency Contacts</div>
                <div class="card-tools">
                    <span class="badge bg-info"><?= count($contacts) ?> Total</span>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="contactsTable" class="table table-hover table-striped">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Phone</th>
                            <th>Type</th>
                            <th>Description</th>
                            <th>Status</th>
                            <th width="120">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($contacts as $contact): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($contact['name']) ?></strong></td>
                            <td><a href="tel:<?= htmlspecialchars($contact['phone']) ?>"><?= htmlspecialchars($contact['phone']) ?></a></td>
                            <td>
                                <?php 
                                $type_colors = ['ambulance'=>'danger', 'police'=>'primary', 'fire'=>'warning', 'hospital'=>'success', 'helpline'=>'info', 'other'=>'secondary'];
                                ?>
                                <span class="badge bg-<?= $type_colors[$contact['type']] ?? 'secondary' ?>"><?= ucfirst($contact['type']) ?></span>
                            </td>
                            <td><?= htmlspecialchars($contact['description'] ?? '-') ?></td>
                            <td>
                                <?php if ($contact['is_active']): ?>
                                    <span class="badge bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-info" onclick="editContact(<?= htmlspecialchars(json_encode($contact)) ?>)" title="Edit"><i class="fas fa-edit"></i></button>
                                <form method="POST" style="display:inline" onsubmit="return confirm('Delete this contact?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $contact['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger" title="Delete"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Contact</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Name *</label>
                        <input type="text" name="name" id="edit_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone *</label>
                        <input type="text" name="phone" id="edit_phone" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Type *</label>
                        <select name="type" id="edit_type" class="form-select" required>
                            <option value="ambulance">Ambulance</option>
                            <option value="police">Police</option>
                            <option value="fire">Fire</option>
                            <option value="hospital">Hospital</option>
                            <option value="helpline">Helpline</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <input type="text" name="description" id="edit_description" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Active</label>
                        <select name="is_active" id="edit_is_active" class="form-select">
                            <option value="1">Yes</option>
                            <option value="0">No</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#contactsTable').DataTable({
        responsive: true,
        pageLength: 10,
        language: { emptyTable: "No contacts added yet" }
    });
});

function editContact(data) {
    document.getElementById('edit_id').value = data.id;
    document.getElementById('edit_name').value = data.name;
    document.getElementById('edit_phone').value = data.phone;
    document.getElementById('edit_type').value = data.type;
    document.getElementById('edit_description').value = data.description || '';
    document.getElementById('edit_is_active').value = data.is_active;
    new bootstrap.Modal(document.getElementById('editModal')).show();
}
</script>
