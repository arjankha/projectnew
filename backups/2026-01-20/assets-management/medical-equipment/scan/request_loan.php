<?php
session_start();
require_once '../../../config/config.php';
require_once '../../../includes/permission_check.php';

// Temporarily comment out permission check for debugging
// checkPagePermission('medical_equipment.loan');

$pageTitle = 'Request Equipment Loan';
$activeMenu = 'medical-equipment';

$equipment_id = $_GET['id'] ?? null;
if (!$equipment_id) {
    $_SESSION['error_message'] = "Equipment ID is required.";
    header('Location: ' . url('assets-management/medical-equipment/'));
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Get equipment details
    $stmt = $pdo->prepare("
        SELECT e.*, e.department as department_name 
        FROM equipments e 
        WHERE e.unique_id = ? AND e.deleted_at IS NULL
    ");
    $stmt->execute([$equipment_id]);
    $equipment = $stmt->fetch();
    
    if (!$equipment) {
        $_SESSION['error_message'] = "Equipment not found.";
        header('Location: ' . url('assets-management/medical-equipment/'));
        exit;
    }
    
    // Get current user's department
    $userDeptStmt = $pdo->prepare("
        SELECT d.name as department_name 
        FROM users u 
        LEFT JOIN departments d ON u.department_id = d.id 
        WHERE u.id = ?
    ");
    $userDeptStmt->execute([$_SESSION['user_id']]);
    $userDepartment = $userDeptStmt->fetchColumn();
    
    // Get all users for loan to person dropdown
    $usersStmt = $pdo->prepare("
        SELECT u.id, u.full_name, u.email, d.name as department 
        FROM users u 
        LEFT JOIN departments d ON u.department_id = d.id
        WHERE u.is_active = 1
        ORDER BY u.full_name
    ");
    $usersStmt->execute();
    $users = $usersStmt->fetchAll();
    
    // Get all departments
    $deptsStmt = $pdo->query("SELECT id, name FROM departments ORDER BY name");
    $departments = $deptsStmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Error in request_loan.php: " . $e->getMessage());
    $_SESSION['error_message'] = "Error loading data: " . $e->getMessage();
    header('Location: ' . url('assets-management/medical-equipment/'));
    exit;
}

$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = getDatabaseConnection();
        $loan_number = 'LN' . date('Ymd') . sprintf('%04d', rand(1000, 9999));
        
        // Get the current user's name for requested_by field
        $userStmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
        $userStmt->execute([$_SESSION['user_id']]);
        $currentUserName = $userStmt->fetchColumn() ?? 'Unknown User';
        
        $stmt = $pdo->prepare("
            INSERT INTO equipment_loans (
                loan_number, equipment_id, department, equipment_name, 
                loan_by, loan_to_department, loan_to_person, purpose_of_loan, 
                requested_by, expected_return_date, loan_status, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'requested', NOW())
        ");
        
        $stmt->execute([
            $loan_number, $equipment['unique_id'], $equipment['department_name'] ?? 'N/A',
            $equipment['name'], $_POST['loan_by'], $_POST['loan_to_department'],
            $_POST['loan_to_person'], $_POST['purpose_of_loan'], 
            $currentUserName,
            $_POST['expected_return_date']
        ]);
        
        $success_message = "Loan request <strong>$loan_number</strong> has been submitted successfully! You will be redirected to the equipment details page in 3 seconds.";
        
        // Optional: Still set session message for the redirect
        $_SESSION['success_message'] = "Loan request <strong>$loan_number</strong> has been submitted successfully.";
        
    } catch (Exception $e) {
        $error_message = "Error submitting loan request: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title><?php echo $pageTitle; ?> - <?php echo APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/x-icon" />
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <!-- Select2 CSS for searchable dropdowns -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
</head>
<body>
    <div class="wrapper">
        <?php include '../../../includes/sidebar.php'; ?>
        <div class="main-panel">
            <?php include '../../../includes/navbar.php'; ?>
            <div class="container">
                <div class="page-inner">
                     <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
                        <div>
                            <h3 class="fw-bold mb-3"><i class="fas fa-handshake me-2"></i><?php echo $pageTitle; ?></h3>
                            <h6 class="op-7 mb-2">For: <?php echo htmlspecialchars($equipment['name']); ?> (<?php echo htmlspecialchars($equipment['unique_id']); ?>)</h6>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <a href="details_equipments.php?unique_id=<?php echo urlencode($equipment_id); ?>" class="btn btn-secondary btn-round">
                                <i class="fas fa-arrow-left me-2"></i>Back to Details
                            </a>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-8 mx-auto">
                            <div class="card">
                                <div class="card-header"><h4 class="card-title">Loan Request Form</h4></div>
                                <div class="card-body">
                                    <?php if ($error_message): ?>
                                        <div class='alert alert-danger'><?php echo $error_message; ?></div>
                                    <?php endif; ?>
                                    
                                    <?php if ($success_message): ?>
                                        <div class='alert alert-success' id='successAlert'>
                                            <i class='fas fa-check-circle me-2'></i><?php echo $success_message; ?>
                                            <div class='mt-2'>
                                                <div class='progress' style='height: 6px;'>
                                                    <div class='progress-bar bg-success' id='progressBar' style='width: 0%;'></div>
                                                </div>
                                            </div>
                                        </div>
                                        <script>
                                        // Auto-redirect after 3 seconds with progress bar
                                        let timeLeft = 3;
                                        let progressBar = document.getElementById('progressBar');
                                        let interval = setInterval(function() {
                                            let progress = (3 - timeLeft) * 33.33;
                                            progressBar.style.width = progress + '%';
                                            timeLeft--;
                                            if (timeLeft < 0) {
                                                clearInterval(interval);
                                                window.location.href = '<?php echo url('assets-management/medical-equipment/scan/details_equipments.php?unique_id=' . $equipment_id); ?>';
                                            }
                                        }, 1000);
                                        </script>
                                    <?php endif; ?>
                                    
                                    <?php if (!$success_message): ?>
                                    <form method="POST">
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Loan By (Your Name) *</label>
                                                <input type="text" class="form-control" name="loan_by" 
                                                       value="<?php echo htmlspecialchars($_SESSION['user_name'] ?? $_SESSION['full_name'] ?? ''); ?>" 
                                                       readonly style="background-color: #f8f9fa;">
                                                <small class="form-text text-muted">Auto-filled with your logged-in name</small>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Loan To Person *</label>
                                                <select class="form-control select2-users" name="loan_to_person" required>
                                                    <option value="">Search and select a person...</option>
                                                    <?php foreach ($users as $user): ?>
                                                        <option value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" 
                                                                data-email="<?php echo htmlspecialchars($user['email'] ?? ''); ?>"
                                                                data-department="<?php echo htmlspecialchars($user['department'] ?? ''); ?>">
                                                            <?php echo htmlspecialchars($user['full_name'] ?? 'Unknown'); ?> 
                                                            <?php if (!empty($user['email'])): ?>
                                                                (<?php echo htmlspecialchars($user['email']); ?>)
                                                            <?php endif; ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <small class="form-text text-muted">Search by name or email</small>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Loan To Department *</label>
                                                <select class="form-control select2-departments" name="loan_to_department" required>
                                                    <option value="">Select Department</option>
                                                    <?php 
                                                    if (!empty($departments)):
                                                        foreach ($departments as $dept): 
                                                            $selected = (isset($dept['name']) && $dept['name'] == $userDepartment) ? 'selected' : '';
                                                    ?>
                                                        <option value="<?php echo htmlspecialchars($dept['name'] ?? ''); ?>" <?php echo $selected; ?>>
                                                            <?php echo htmlspecialchars($dept['name'] ?? 'Unknown Department'); ?>
                                                        </option>
                                                    <?php 
                                                        endforeach; 
                                                    endif;
                                                    ?>
                                                </select>
                                                <small class="form-text text-muted">
                                                    <?php if ($userDepartment): ?>
                                                        Pre-selected with your department: <strong><?php echo htmlspecialchars($userDepartment); ?></strong>
                                                    <?php else: ?>
                                                        Select the department
                                                    <?php endif; ?>
                                                </small>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Expected Return Date *</label>
                                                <input type="date" class="form-control" name="expected_return_date" 
                                                       min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" 
                                                       value="<?php echo date('Y-m-d', strtotime('+7 days')); ?>" required>
                                                <small class="form-text text-muted">Default: 7 days from today</small>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Purpose of Loan *</label>
                                            <textarea class="form-control" name="purpose_of_loan" rows="4" 
                                                      placeholder="Please describe the purpose and reason for this equipment loan..." required></textarea>
                                            <small class="form-text text-muted">Provide detailed information about why you need this equipment</small>
                                        </div>
                                        <div class="d-flex justify-content-between">
                                            <a href="details_equipments.php?unique_id=<?php echo urlencode($equipment_id); ?>" 
                                               class="btn btn-secondary">
                                                <i class="fas fa-times me-1"></i>Cancel
                                            </a>
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-paper-plane me-1"></i>Submit Loan Request
                                            </button>
                                        </div>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php include '../../../includes/footer.php'; ?>
        </div>
    </div>
    <!-- Core JS Files -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>
    
    <!-- Select2 JS for searchable dropdowns -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    
    <script>
    $(document).ready(function() {
        // Initialize Select2 for users dropdown with search functionality
        $('.select2-users').select2({
            theme: 'bootstrap-5',
            placeholder: 'Search and select a person...',
            allowClear: true,
            width: '100%',
            templateResult: function(data) {
                if (!data.id) {
                    return data.text;
                }
                
                var $result = $(
                    '<div class="d-flex align-items-center">' +
                        '<div>' +
                            '<div class="fw-bold">' + data.text.split(' (')[0] + '</div>' +
                            '<small class="text-muted">' + (data.element && data.element.dataset.email ? data.element.dataset.email : '') + '</small>' +
                        '</div>' +
                    '</div>'
                );
                return $result;
            },
            templateSelection: function(data) {
                if (!data.id) {
                    return data.text;
                }
                return data.text.split(' (')[0]; // Show only name when selected
            }
        });
        
        // Initialize Select2 for departments dropdown
        $('.select2-departments').select2({
            theme: 'bootstrap-5',
            placeholder: 'Select Department',
            allowClear: true,
            width: '100%'
        });
        
        // Auto-fill department when user is selected
        $('.select2-users').on('select2:select', function(e) {
            var selectedOption = e.params.data.element;
            if (selectedOption && selectedOption.dataset.department) {
                $('.select2-departments').val(selectedOption.dataset.department).trigger('change');
            }
        });
        
        // Form validation enhancement
        $('form').on('submit', function(e) {
            var loanToPerson = $('[name="loan_to_person"]').val();
            var loanToDepartment = $('[name="loan_to_department"]').val();
            var expectedReturnDate = $('[name="expected_return_date"]').val();
            var purposeOfLoan = $('[name="purpose_of_loan"]').val().trim();
            
            if (!loanToPerson) {
                e.preventDefault();
                alert('Please select a person to loan the equipment to.');
                $('.select2-users').focus();
                return false;
            }
            
            if (!loanToDepartment) {
                e.preventDefault();
                alert('Please select the department.');
                $('.select2-departments').focus();
                return false;
            }
            
            if (!expectedReturnDate) {
                e.preventDefault();
                alert('Please select the expected return date.');
                $('[name="expected_return_date"]').focus();
                return false;
            }
            
            if (purposeOfLoan.length < 10) {
                e.preventDefault();
                alert('Please provide a more detailed purpose of loan (at least 10 characters).');
                $('[name="purpose_of_loan"]').focus();
                return false;
            }
            
            // Show loading state
            $(this).find('button[type="submit"]').html('<i class="fas fa-spinner fa-spin me-1"></i>Submitting...').prop('disabled', true);
        });
        
        // Set minimum date to tomorrow
        var tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        var minDate = tomorrow.toISOString().split('T')[0];
        $('[name="expected_return_date"]').attr('min', minDate);
    });
    </script>
</body>
</html> 