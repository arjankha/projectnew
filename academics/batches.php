<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../includes/initial.php';

// Check permission for this page
checkPagePermission('academics.manage_batches');

// Check if user has permission to manage batches
if (!hasPermission('academics.manage_batches')) {
    header('Location: ' . url('403.php'));
    exit;
}

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

$batches = [];
$programs = [];

try {
    $pdo = getDatabaseConnection();
    
    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'add_batch':
                $stmt = $pdo->prepare("
                    INSERT INTO academic_batches 
                    (batch_name, program_id, start_date, end_date, academic_year, semester, status, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                $stmt->execute([
                    $_POST['batch_name'],
                    $_POST['program_id'],
                    $_POST['start_date'],
                    $_POST['end_date'] ?: null,
                    $_POST['academic_year'],
                    $_POST['semester'] ?: null,
                    $_POST['status']
                ]);
                $_SESSION['success_message'] = 'Batch added successfully!';
                header('Location: ' . $_SERVER['PHP_SELF']);
                exit;
                
            case 'update_batch':
                $stmt = $pdo->prepare("
                    UPDATE academic_batches 
                    SET batch_name = ?, program_id = ?, start_date = ?, end_date = ?, 
                        academic_year = ?, semester = ?, status = ?
                    WHERE id = ?
                ");
                $stmt->execute([
                    $_POST['batch_name'],
                    $_POST['program_id'],
                    $_POST['start_date'],
                    $_POST['end_date'] ?: null,
                    $_POST['academic_year'],
                    $_POST['semester'] ?: null,
                    $_POST['status'],
                    $_POST['batch_id']
                ]);
                $_SESSION['success_message'] = 'Batch updated successfully!';
                header('Location: ' . $_SERVER['PHP_SELF']);
                exit;
                
            case 'delete_batch':
                $stmt = $pdo->prepare("UPDATE academic_batches SET is_active = 0 WHERE id = ?");
                $stmt->execute([$_POST['batch_id']]);
                $_SESSION['success_message'] = 'Batch deleted successfully!';
                header('Location: ' . $_SERVER['PHP_SELF']);
                exit;
        }
    }
    
    // Fetch programs for dropdown
    $programs = $pdo->query("SELECT id, program_name FROM academic_programs WHERE is_active = 1 ORDER BY program_name")->fetchAll();
    
    // Fetch batches with program info
    $batches = $pdo->query("
        SELECT b.*, p.program_name, p.program_code
        FROM academic_batches b
        LEFT JOIN academic_programs p ON b.program_id = p.id
        WHERE b.is_active = 1
        ORDER BY b.start_date DESC, b.batch_name ASC
    ")->fetchAll();
    
} catch (Exception $e) {
    $error_message = 'Error: ' . $e->getMessage();
}

// Set page title
$pageTitle = 'Academic Batches - ' . APP_NAME;
?>
                    <div class="page-header">
                        <h3 class="fw-bold mb-3">Academic Batches</h3>
                        <ul class="breadcrumbs mb-3">
                            <li class="nav-home"><a href="<?php echo url('index.php'); ?>"><i class="icon-home"></i></a></li>
                            <li class="separator"><i class="icon-arrow-right"></i></li>
                            <li class="nav-item">Academics</li>
                            <li class="separator"><i class="icon-arrow-right"></i></li>
                            <li class="nav-item">Batches</li>
                        </ul>
                    </div>

                    <?php if ($success_message): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?php echo htmlspecialchars($success_message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($error_message): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo htmlspecialchars($error_message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <div class="d-flex align-items-center">
                                        <h4 class="card-title mb-0"><i class="fas fa-users-class me-2"></i>Batches</h4>
                                        <?php if (hasPermission('academics.manage_batches')): ?>
                                        <button class="btn btn-primary btn-round ms-auto" data-bs-toggle="modal" data-bs-target="#addBatchModal">
                                            <i class="fa fa-plus me-2"></i>Add Batch
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table id="batchesTable" class="display table table-striped table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Batch Name</th>
                                                    <th>Program</th>
                                                    <th>Academic Year</th>
                                                    <th>Start Date</th>
                                                    <th>End Date</th>
                                                    <th>Students</th>
                                                    <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($batches as $batch): ?>
                                                <tr>
                                                    <td><strong><?php echo htmlspecialchars($batch['batch_name']); ?></strong></td>
                                                    <td><?php echo htmlspecialchars($batch['program_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($batch['academic_year']); ?></td>
                                                    <td><?php echo date('M d, Y', strtotime($batch['start_date'])); ?></td>
                                                    <td><?php echo $batch['end_date'] ? date('M d, Y', strtotime($batch['end_date'])) : 'N/A'; ?></td>
                                                    <td><span class="badge bg-info"><?php echo $batch['total_students']; ?></span></td>
                                                    <td>
                                                        <?php
                                                        $statusColors = ['active' => 'success', 'completed' => 'secondary', 'upcoming' => 'warning'];
                                                        $color = $statusColors[$batch['status']] ?? 'secondary';
                                                        ?>
                                                        <span class="badge bg-<?php echo $color; ?>"><?php echo ucfirst($batch['status']); ?></span>
                                                    </td>
                                                    <td>
                                                        <?php if (hasPermission('academics.manage_batches')): ?>
                                                        <button class="btn btn-sm btn-warning" 
                                                                onclick='editBatch(<?php echo json_encode($batch); ?>)'>
                                                            <i class="fa fa-edit"></i>
                                                        </button>
                                                        <button class="btn btn-sm btn-danger" 
                                                                onclick="deleteBatch(<?php echo $batch['id']; ?>, '<?php echo htmlspecialchars($batch['batch_name']); ?>')">
                                                            <i class="fa fa-trash"></i>
                                                        </button>
                                                        <?php endif; ?>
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

    <!-- Add Batch Modal -->
    <div class="modal fade" id="addBatchModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="add_batch">
                    <div class="modal-header">
                        <h5 class="modal-title">Add New Batch</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Batch Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="batch_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Program <span class="text-danger">*</span></label>
                                <select name="program_id" class="form-select" required>
                                    <option value="">-- Select Program --</option>
                                    <?php foreach ($programs as $prog): ?>
                                        <option value="<?= $prog['id'] ?>"><?= htmlspecialchars($prog['program_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Academic Year <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="academic_year" placeholder="e.g., 2024-2025" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Semester</label>
                                <input type="number" class="form-control" name="semester" min="1" max="12">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Start Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" name="start_date" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">End Date</label>
                                <input type="date" class="form-control" name="end_date">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Status <span class="text-danger">*</span></label>
                            <select name="status" class="form-select" required>
                                <option value="upcoming">Upcoming</option>
                                <option value="active">Active</option>
                                <option value="completed">Completed</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Batch</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Batch Modal -->
    <div class="modal fade" id="editBatchModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="update_batch">
                    <input type="hidden" name="batch_id" id="edit_batch_id">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Batch</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Batch Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="batch_name" id="edit_batch_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Program <span class="text-danger">*</span></label>
                                <select name="program_id" id="edit_program_id" class="form-select" required>
                                    <?php foreach ($programs as $prog): ?>
                                        <option value="<?= $prog['id'] ?>"><?= htmlspecialchars($prog['program_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Academic Year <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="academic_year" id="edit_academic_year" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Semester</label>
                                <input type="number" class="form-control" name="semester" id="edit_semester" min="1" max="12">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Start Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" name="start_date" id="edit_start_date" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">End Date</label>
                                <input type="date" class="form-control" name="end_date" id="edit_end_date">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Status <span class="text-danger">*</span></label>
                            <select name="status" id="edit_status" class="form-select" required>
                                <option value="upcoming">Upcoming</option>
                                <option value="active">Active</option>
                                <option value="completed">Completed</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Batch</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <form id="deleteBatchForm" method="POST" style="display: none;">
        <input type="hidden" name="action" value="delete_batch">
        <input type="hidden" name="batch_id" id="delete_batch_id">
    </form>

    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    <script>
    $(document).ready(function() {
        $('#batchesTable').DataTable({
            pageLength: 10,
            order: [[3, 'desc']]
        });
    });

    function editBatch(batch) {
        $('#edit_batch_id').val(batch.id);
        $('#edit_batch_name').val(batch.batch_name);
        $('#edit_program_id').val(batch.program_id);
        $('#edit_academic_year').val(batch.academic_year);
        $('#edit_semester').val(batch.semester);
        $('#edit_start_date').val(batch.start_date);
        $('#edit_end_date').val(batch.end_date);
        $('#edit_status').val(batch.status);
        
        var modal = new bootstrap.Modal(document.getElementById('editBatchModal'));
        modal.show();
    }

    function deleteBatch(id, name) {
        if (confirm('Are you sure you want to delete the batch "' + name + '"?')) {
            $('#delete_batch_id').val(id);
            $('#deleteBatchForm').submit();
        }
    }
    </script>
