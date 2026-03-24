<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../includes/initial.php';

// Check permission for this page
checkPagePermission('academics.view_students');

// Check if user has permission to view students
if (!hasPermission('academics.view_students')) {
    header('Location: ' . url('403.php'));
    exit;
}

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

$students = [];
$programs = [];
$batches = [];

try {
    $pdo = getDatabaseConnection();
    
    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'add_student':
                // Check permission to edit students
                if (!hasPermission('academics.edit_students')) {
                    $_SESSION['error_message'] = 'You do not have permission to add students.';
                    break;
                }
                $stmt = $pdo->prepare("
                    INSERT INTO academic_students 
                    (student_id, first_name, last_name, email, phone, date_of_birth, gender, 
                     program_id, batch_id, enrollment_date, address, guardian_name, guardian_phone, status, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW())
                ");
                $stmt->execute([
                    $_POST['student_id'],
                    $_POST['first_name'],
                    $_POST['last_name'],
                    $_POST['email'],
                    $_POST['phone'],
                    $_POST['date_of_birth'],
                    $_POST['gender'],
                    $_POST['program_id'],
                    $_POST['batch_id'],
                    $_POST['enrollment_date'],
                    $_POST['address'],
                    $_POST['guardian_name'],
                    $_POST['guardian_phone']
                ]);
                
                // Update batch student count
                $pdo->prepare("UPDATE academic_batches SET total_students = total_students + 1 WHERE id = ?")->execute([$_POST['batch_id']]);
                
                $_SESSION['success_message'] = 'Student added successfully!';
                header('Location: ' . $_SERVER['PHP_SELF']);
                exit;
                
            case 'update_student':
                $stmt = $pdo->prepare("
                    UPDATE academic_students 
                    SET student_id = ?, first_name = ?, last_name = ?, email = ?, phone = ?, 
                        date_of_birth = ?, gender = ?, program_id = ?, batch_id = ?, 
                        enrollment_date = ?, address = ?, guardian_name = ?, guardian_phone = ?, status = ?
                    WHERE id = ?
                ");
                $stmt->execute([
                    $_POST['student_id'],
                    $_POST['first_name'],
                    $_POST['last_name'],
                    $_POST['email'],
                    $_POST['phone'],
                    $_POST['date_of_birth'],
                    $_POST['gender'],
                    $_POST['program_id'],
                    $_POST['batch_id'],
                    $_POST['enrollment_date'],
                    $_POST['address'],
                    $_POST['guardian_name'],
                    $_POST['guardian_phone'],
                    $_POST['status'],
                    $_POST['student_db_id']
                ]);
                $_SESSION['success_message'] = 'Student updated successfully!';
                header('Location: ' . $_SERVER['PHP_SELF']);
                exit;
                
            case 'delete_student':
                // Check permission to delete students
                if (!hasPermission('academics.delete_students')) {
                    $_SESSION['error_message'] = 'You do not have permission to delete students.';
                    break;
                }
                $stmt = $pdo->prepare("UPDATE academic_students SET is_active = 0 WHERE id = ?");
                $stmt->execute([$_POST['student_db_id']]);
                $_SESSION['success_message'] = 'Student deleted successfully!';
                header('Location: ' . $_SERVER['PHP_SELF']);
                exit;
        }
    }
    
    // Fetch programs and batches for dropdowns
    $programs = $pdo->query("SELECT id, program_name FROM academic_programs WHERE is_active = 1 ORDER BY program_name")->fetchAll();
    $batches = $pdo->query("SELECT id, batch_name, program_id FROM academic_batches WHERE is_active = 1 ORDER BY batch_name")->fetchAll();
    
    // Fetch nationalities for filter
    $nationalities = $pdo->query("SELECT DISTINCT nationality_name FROM countries WHERE is_active = 1 AND nationality_name IS NOT NULL ORDER BY nationality_name")->fetchAll();
    
    // Fetch students with program and batch info
    $students = $pdo->query("
        SELECT s.*, p.program_name, b.batch_name, c.nationality_name
        FROM academic_students s
        LEFT JOIN academic_programs p ON s.program_id = p.id
        LEFT JOIN academic_batches b ON s.batch_id = b.id
        LEFT JOIN countries c ON s.country_id = c.id
        WHERE s.is_active = 1
        ORDER BY s.first_name, s.last_name
    ")->fetchAll();
    
} catch (Exception $e) {
    $error_message = 'Error: ' . $e->getMessage();
}

// Set page title
$pageTitle = 'Students - ' . APP_NAME;
?>
<!-- Page-specific CSS -->
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css">

                    <div class="page-header">
                        <h3 class="fw-bold mb-3">Students</h3>
                        <ul class="breadcrumbs mb-3">
                            <li class="nav-home"><a href="<?php echo url('index.php'); ?>"><i class="icon-home"></i></a></li>
                            <li class="separator"><i class="icon-arrow-right"></i></li>
                            <li class="nav-item">Academics</li>
                            <li class="separator"><i class="icon-arrow-right"></i></li>
                            <li class="nav-item">Students</li>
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
                                    <div class="d-flex align-items-center justify-content-between">
                                        <h4 class="card-title mb-0"><i class="fas fa-user-graduate me-2"></i>Students</h4>
                                        <div>
                                            <div id="exportButtons" class="d-inline-block me-2"></div>
                                            <?php if (hasPermission('academics.edit_students')): ?>
                                            <a href="student-form.php" class="btn btn-primary btn-round">
                                                <i class="fa fa-plus me-2"></i>Add Student
                                            </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <!-- Filters -->
                                    <div class="row mb-3">
                                        <div class="col-md-2 mb-2">
                                            <label class="form-label">Filter by Program</label>
                                            <select id="filterProgram" class="form-select filter-select">
                                                <option value="">All Programs</option>
                                                <?php foreach ($programs as $program): ?>
                                                    <option value="<?= htmlspecialchars($program['program_name']) ?>" data-program-id="<?= $program['id'] ?>">
                                                        <?= htmlspecialchars($program['program_name']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-2 mb-2">
                                            <label class="form-label">Filter by Batch</label>
                                            <select id="filterBatch" class="form-select filter-select">
                                                <option value="">All Batches</option>
                                                <?php foreach ($batches as $batch): ?>
                                                    <option value="<?= htmlspecialchars($batch['batch_name']) ?>" data-program="<?= $batch['program_id'] ?>">
                                                        <?= htmlspecialchars($batch['batch_name']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-2 mb-2">
                                            <label class="form-label">Filter by Nationality</label>
                                            <select id="filterNationality" class="form-select filter-select">
                                                <option value="">All Nationalities</option>
                                                <?php foreach ($nationalities as $nat): ?>
                                                    <option value="<?= htmlspecialchars($nat['nationality_name']) ?>"><?= htmlspecialchars($nat['nationality_name']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-2 mb-2">
                                            <label class="form-label">Filter by Gender</label>
                                            <select id="filterGender" class="form-select filter-select">
                                                <option value="">All Genders</option>
                                                <option value="male">Male</option>
                                                <option value="female">Female</option>
                                                <option value="other">Other</option>
                                            </select>
                                        </div>
                                        <div class="col-md-2 mb-2">
                                            <label class="form-label">Filter by Blood Group</label>
                                            <select id="filterBloodGroup" class="form-select filter-select">
                                                <option value="">All Blood Groups</option>
                                                <option value="A+">A+</option>
                                                <option value="A-">A-</option>
                                                <option value="B+">B+</option>
                                                <option value="B-">B-</option>
                                                <option value="AB+">AB+</option>
                                                <option value="AB-">AB-</option>
                                                <option value="O+">O+</option>
                                                <option value="O-">O-</option>
                                            </select>
                                        </div>
                                        <div class="col-md-2 mb-2">
                                            <label class="form-label">Filter by Status</label>
                                            <select id="filterStatus" class="form-select filter-select">
                                                <option value="">All Status</option>
                                                <option value="active">Active</option>
                                                <option value="graduated">Graduated</option>
                                                <option value="dropped">Dropped</option>
                                                <option value="suspended">Suspended</option>
                                            </select>
                                        </div>
                                    </div>
                                    
                                    <div class="table-responsive">
                                        <table id="studentsTable" class="display table table-striped table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Student ID</th>
                                                    <th>Name</th>
                                                    <th>Gender</th>
                                                    <th>Blood Group</th>
                                                    <th>Nationality</th>
                                                    <th>Program</th>
                                                    <th>Batch</th>
                                                    <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($students as $student): ?>
                                                <tr>
                                                    <td><strong><?php echo htmlspecialchars($student['student_id']); ?></strong></td>
                                                    <td><?php echo htmlspecialchars(trim(($student['first_name'] ?? '') . ' ' . ($student['middle_name'] ?? '') . ' ' . ($student['last_name'] ?? ''))); ?></td>
                                                    <td><?php echo htmlspecialchars($student['gender'] ?? ''); ?></td>
                                                    <td><?php echo htmlspecialchars($student['blood_group'] ?? ''); ?></td>
                                                    <td><?php echo htmlspecialchars($student['nationality_name'] ?? $student['nationality'] ?? ''); ?></td>
                                                    <td><?php echo htmlspecialchars($student['program_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($student['batch_name']); ?></td>
                                                    <td>
                                                        <?php
                                                        $statusColors = ['active' => 'success', 'graduated' => 'info', 'dropped' => 'danger', 'suspended' => 'warning'];
                                                        $color = $statusColors[$student['status']] ?? 'secondary';
                                                        ?>
                                                        <span class="badge bg-<?php echo $color; ?>"><?php echo ucfirst($student['status']); ?></span>
                                                    </td>
                                                    <td>
                                                        <a href="student-form.php?id=<?php echo $student['id']; ?>" class="btn btn-sm btn-info" title="View Details">
                                                            <i class="fa fa-eye"></i>
                                                        </a>
                                                        <?php if (hasPermission('academics.edit_students')): ?>
                                                        <a href="student-form.php?id=<?php echo $student['id']; ?>&edit=1" class="btn btn-sm btn-warning" title="Edit">
                                                            <i class="fa fa-edit"></i>
                                                        </a>
                                                        <?php endif; ?>
                                                        <?php if (hasPermission('academics.delete_students')): ?>
                                                        <button class="btn btn-sm btn-danger" 
                                                                onclick="deleteStudent(<?php echo $student['id']; ?>, '<?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>')"
                                                                title="Delete">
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

    <form id="deleteStudentForm" method="POST" style="display: none;">
        <input type="hidden" name="action" value="delete_student">
        <input type="hidden" name="student_db_id" id="delete_student_db_id">
    </form>

    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    
    <!-- DataTables Buttons -->
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>
    
    <!-- Select2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
    $(document).ready(function() {
        // Initialize Select2 for all filter dropdowns
        $('.filter-select').select2({
            theme: 'bootstrap-5',
            width: '100%',
            allowClear: true,
            placeholder: function() {
                return $(this).find('option:first').text();
            }
        });
        
        // Filter batches based on selected program
        $('#filterProgram').on('change', function() {
            var selectedOption = $(this).find('option:selected');
            var programId = selectedOption.data('program-id');
            var batchSelect = $('#filterBatch');
            
            // Destroy Select2
            batchSelect.select2('destroy');
            
            // Clear current selection
            batchSelect.val('');
            
            if (!programId) {
                // Show all batches
                batchSelect.find('option').each(function() {
                    var option = $(this);
                    option.prop('disabled', false).show();
                });
            } else {
                // Show only batches for selected program
                var hasMatch = false;
                batchSelect.find('option').each(function() {
                    var option = $(this);
                    if (option.val() === '') {
                        option.prop('disabled', false).show();
                    } else if (option.data('program') == programId) {
                        option.prop('disabled', false).show();
                        hasMatch = true;
                    } else {
                        option.prop('disabled', true).hide();
                    }
                });
                
                // Update placeholder if no batches found
                if (!hasMatch) {
                    batchSelect.find('option[value=""]').text('No Batches Available');
                } else {
                    batchSelect.find('option[value=""]').text('All Batches');
                }
            }
            
            // Reinitialize Select2
            batchSelect.select2({
                theme: 'bootstrap-5',
                width: '100%',
                allowClear: true,
                placeholder: programId ? 'All Batches' : 'All Batches'
            });
            
            // Trigger table redraw
            table.draw();
        });
        
        var table = $('#studentsTable').DataTable({
            pageLength: 25,
            order: [[1, 'asc']],
            columnDefs: [
                { orderable: false, targets: -1 } // Disable sorting on Actions column
            ],
            dom: 'Bfrtip',
            buttons: [
                {
                    extend: 'excelHtml5',
                    text: '<i class="fas fa-file-excel me-1"></i> Excel',
                    className: 'btn btn-success btn-sm',
                    title: 'Students List',
                    exportOptions: {
                        columns: ':visible:not(:last-child)', // Export all visible columns except Actions
                        modifier: {
                            search: 'applied',
                            order: 'applied'
                        }
                    },
                    customize: function(xlsx) {
                        // Add filter information to the export
                        var sheet = xlsx.xl.worksheets['sheet1.xml'];
                        var filters = getActiveFilters();
                        if (filters) {
                            $('row:first c', sheet).before('<row r="1"><c t="inlineStr" r="A1"><is><t>' + filters + '</t></is></c></row>');
                        }
                    }
                },
                {
                    extend: 'pdfHtml5',
                    text: '<i class="fas fa-file-pdf me-1"></i> PDF',
                    className: 'btn btn-danger btn-sm',
                    title: 'Students List',
                    orientation: 'landscape',
                    pageSize: 'A4',
                    exportOptions: {
                        columns: ':visible:not(:last-child)', // Export all visible columns except Actions
                        modifier: {
                            search: 'applied',
                            order: 'applied'
                        }
                    },
                    customize: function(doc) {
                        // Add filter information to PDF
                        var filters = getActiveFilters();
                        if (filters) {
                            doc.content.splice(0, 0, {
                                text: filters,
                                style: 'header',
                                margin: [0, 0, 0, 10]
                            });
                        }
                        
                        // Center the title
                        doc.content[1].alignment = 'center';
                        
                        // Style the table
                        doc.styles.tableHeader = {
                            bold: true,
                            fontSize: 11,
                            color: 'white',
                            fillColor: '#2196F3',
                            alignment: 'center'
                        };
                    }
                }
            ]
        });
        
        // Move buttons to the designated area
        table.buttons().container().appendTo('#exportButtons');
        
        // Function to get active filter information
        function getActiveFilters() {
            var filters = [];
            var program = $('#filterProgram option:selected').text();
            var batch = $('#filterBatch option:selected').text();
            var nationality = $('#filterNationality option:selected').text();
            var gender = $('#filterGender option:selected').text();
            var bloodGroup = $('#filterBloodGroup option:selected').text();
            var status = $('#filterStatus option:selected').text();
            
            if (program && !program.includes('All')) filters.push('Program: ' + program);
            if (batch && !batch.includes('All')) filters.push('Batch: ' + batch);
            if (nationality && !nationality.includes('All')) filters.push('Nationality: ' + nationality);
            if (gender && !gender.includes('All')) filters.push('Gender: ' + gender);
            if (bloodGroup && !bloodGroup.includes('All')) filters.push('Blood Group: ' + bloodGroup);
            if (status && !status.includes('All')) filters.push('Status: ' + status);
            
            return filters.length > 0 ? 'Filters Applied: ' + filters.join(', ') : '';
        }
        
        // Custom filter functions
        $.fn.dataTable.ext.search.push(
            function(settings, data, dataIndex) {
                var programFilter = $('#filterProgram').val();
                var batchFilter = $('#filterBatch').val();
                var nationalityFilter = $('#filterNationality').val();
                var genderFilter = $('#filterGender').val();
                var bloodGroupFilter = $('#filterBloodGroup').val();
                var statusFilter = $('#filterStatus').val();
                
                var gender = (data[2] || '').trim(); // Gender column
                var bloodGroup = (data[3] || '').trim(); // Blood Group column
                var nationality = (data[4] || '').trim(); // Nationality column
                var program = (data[5] || '').trim(); // Program column
                var batch = (data[6] || '').trim(); // Batch column
                var status = data[7] || ''; // Status column
                
                // Extract status text from badge HTML
                var statusMatch = status.match(/>(.*?)</);
                var statusText = statusMatch ? statusMatch[1].trim().toLowerCase() : '';
                
                // Check program filter
                if (programFilter && program !== programFilter) {
                    return false;
                }
                
                // Check batch filter
                if (batchFilter && batch !== batchFilter) {
                    return false;
                }
                
                // Check nationality filter
                if (nationalityFilter && nationality !== nationalityFilter) {
                    return false;
                }
                
                // Check gender filter
                if (genderFilter && gender !== genderFilter) {
                    return false;
                }
                
                // Check blood group filter
                if (bloodGroupFilter && bloodGroup !== bloodGroupFilter) {
                    return false;
                }
                
                // Check status filter
                if (statusFilter && statusText !== statusFilter) {
                    return false;
                }
                
                return true;
            }
        );
        
        // Event listeners for filters
        $('#filterProgram, #filterBatch, #filterNationality, #filterGender, #filterBloodGroup, #filterStatus').on('change', function() {
            table.draw();
        });
    });

    function deleteStudent(id, name) {
        if (confirm('Are you sure you want to delete student "' + name + '"?')) {
            $('#delete_student_db_id').val(id);
            $('#deleteStudentForm').submit();
        }
    }
    </script>
