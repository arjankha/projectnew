<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../includes/initial.php';

// Check permission for this page
checkPagePermission('academics.manage_programs');

// Check if user has permission to manage programs
if (!hasPermission('academics.manage_programs')) {
    header('Location: ' . url('403.php'));
    exit;
}

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

$programs = [];

try {
    $pdo = getDatabaseConnection();
    
    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'add_program':
                $stmt = $pdo->prepare("
                    INSERT INTO academic_programs 
                    (program_code, program_name, program_type, duration_years, department, description, status, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, 'active', NOW())
                ");
                $stmt->execute([
                    $_POST['program_code'],
                    $_POST['program_name'],
                    $_POST['program_type'],
                    $_POST['duration_years'],
                    $_POST['department'],
                    $_POST['description']
                ]);
                $_SESSION['success_message'] = 'Program added successfully!';
                header('Location: ' . $_SERVER['PHP_SELF']);
                exit;
                
            case 'update_program':
                $stmt = $pdo->prepare("
                    UPDATE academic_programs 
                    SET program_code = ?, program_name = ?, program_type = ?, duration_years = ?, 
                        department = ?, description = ?, status = ?
                    WHERE id = ?
                ");
                $stmt->execute([
                    $_POST['program_code'],
                    $_POST['program_name'],
                    $_POST['program_type'],
                    $_POST['duration_years'],
                    $_POST['department'],
                    $_POST['description'],
                    $_POST['status'],
                    $_POST['program_id']
                ]);
                $_SESSION['success_message'] = 'Program updated successfully!';
                header('Location: ' . $_SERVER['PHP_SELF']);
                exit;
                
            case 'delete_program':
                $stmt = $pdo->prepare("UPDATE academic_programs SET is_active = 0 WHERE id = ?");
                $stmt->execute([$_POST['program_id']]);
                $_SESSION['success_message'] = 'Program deleted successfully!';
                header('Location: ' . $_SERVER['PHP_SELF']);
                exit;
        }
    }
    
    // Fetch programs
    $programs = $pdo->query("
        SELECT * FROM academic_programs 
        WHERE is_active = 1 
        ORDER BY program_name ASC
    ")->fetchAll();
    
} catch (Exception $e) {
    $error_message = 'Error: ' . $e->getMessage();
}

// Set page title
$pageTitle = 'Academic Programs - ' . APP_NAME;
?>
                    <div class="page-header">
                        <h3 class="fw-bold mb-3">Academic Programs</h3>
                        <ul class="breadcrumbs mb-3">
                            <li class="nav-home"><a href="<?php echo url('index.php'); ?>"><i class="icon-home"></i></a></li>
                            <li class="separator"><i class="icon-arrow-right"></i></li>
                            <li class="nav-item">Academics</li>
                            <li class="separator"><i class="icon-arrow-right"></i></li>
                            <li class="nav-item">Programs</li>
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
                                        <h4 class="card-title mb-0"><i class="fas fa-graduation-cap me-2"></i>Programs</h4>
                                        <?php if (hasPermission('academics.manage_programs')): ?>
                                        <button class="btn btn-primary btn-round ms-auto" data-bs-toggle="modal" data-bs-target="#addProgramModal">
                                            <i class="fa fa-plus me-2"></i>Add Program
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table id="programsTable" class="display table table-striped table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Code</th>
                                                    <th>Program Name</th>
                                                    <th>Type</th>
                                                    <th>Duration</th>
                                                    <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($programs as $program): ?>
                                                <tr>
                                                    <td><strong><?php echo htmlspecialchars($program['program_code']); ?></strong></td>
                                                    <td><?php echo htmlspecialchars($program['program_name']); ?></td>
                                                    <td><span class="badge bg-info"><?php echo ucfirst($program['program_type']); ?></span></td>
                                                    <td><?php echo $program['duration_years'] ? $program['duration_years'] . ' years' : 'N/A'; ?></td>
                                                    <td>
                                                        <?php if ($program['status'] === 'active'): ?>
                                                            <span class="badge bg-success">Active</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-secondary">Inactive</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php if (hasPermission('academics.manage_programs')): ?>
                                                        <button class="btn btn-sm btn-warning" 
                                                                onclick='editProgram(<?php echo json_encode($program); ?>)'>
                                                            <i class="fa fa-edit"></i>
                                                        </button>
                                                        <button class="btn btn-sm btn-danger" 
                                                                onclick="deleteProgram(<?php echo $program['id']; ?>, '<?php echo htmlspecialchars($program['program_name']); ?>')">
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

    <!-- Add Program Modal -->
    <div class="modal fade" id="addProgramModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="add_program">
                    <div class="modal-header">
                        <h5 class="modal-title">Add New Program</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Program Code <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="program_code" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Program Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="program_name" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Program Type <span class="text-danger">*</span></label>
                                <select name="program_type" class="form-select" required>
                                    <option value="">-- Select Type --</option>
                                    <option value="undergraduate">Undergraduate</option>
                                    <option value="postgraduate">Postgraduate</option>
                                    <option value="diploma">Diploma</option>
                                    <option value="certificate">Certificate</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Duration (Years)</label>
                                <input type="number" step="0.5" class="form-control" name="duration_years" min="0.5">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Program</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Program Modal -->
    <div class="modal fade" id="editProgramModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="update_program">
                    <input type="hidden" name="program_id" id="edit_program_id">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Program</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Program Code <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="program_code" id="edit_program_code" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Program Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="program_name" id="edit_program_name" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Program Type <span class="text-danger">*</span></label>
                                <select name="program_type" id="edit_program_type" class="form-select" required>
                                    <option value="undergraduate">Undergraduate</option>
                                    <option value="postgraduate">Postgraduate</option>
                                    <option value="diploma">Diploma</option>
                                    <option value="certificate">Certificate</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Duration (Years)</label>
                                <input type="number" step="0.5" class="form-control" name="duration_years" id="edit_duration_years" min="0.5">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" id="edit_description" rows="3"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Status <span class="text-danger">*</span></label>
                            <select name="status" id="edit_status" class="form-select" required>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Program</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <form id="deleteProgramForm" method="POST" style="display: none;">
        <input type="hidden" name="action" value="delete_program">
        <input type="hidden" name="program_id" id="delete_program_id">
    </form>

    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    <script>
    $(document).ready(function() {
        $('#programsTable').DataTable({
            pageLength: 10,
            order: [[1, 'asc']]
        });
    });

    function editProgram(program) {
        $('#edit_program_id').val(program.id);
        $('#edit_program_code').val(program.program_code);
        $('#edit_program_name').val(program.program_name);
        $('#edit_program_type').val(program.program_type);
        $('#edit_duration_years').val(program.duration_years);
        $('#edit_description').val(program.description);
        $('#edit_status').val(program.status);
        
        var modal = new bootstrap.Modal(document.getElementById('editProgramModal'));
        modal.show();
    }

    function deleteProgram(id, name) {
        if (confirm('Are you sure you want to delete the program "' + name + '"?')) {
            $('#delete_program_id').val(id);
            $('#deleteProgramForm').submit();
        }
    }
    </script>
