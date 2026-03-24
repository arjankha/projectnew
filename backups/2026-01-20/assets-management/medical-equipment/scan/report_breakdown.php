<?php
session_start();
require_once '../../../config/config.php';
require_once '../../../includes/permission_check.php';
require_once '../../../includes/email_notifications.php'; // For email functions

checkPagePermission('medical_equipment.breakdown');

$pageTitle = 'Report Equipment Breakdown';
$activeMenu = 'medical-equipment';

$equipment_id = $_GET['id'] ?? null;
$equipment = null;

// Get logged-in user information
$current_user_id = $_SESSION['user_id'] ?? null;
$current_user_name = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Unknown User';
$current_user_email = $_SESSION['email'] ?? '';
$current_user_department = $_SESSION['department_name'] ?? '';

// If we don't have complete user info from session, get it from database
if ($current_user_id && (empty($current_user_name) || empty($current_user_email) || empty($current_user_department))) {
    try {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->prepare("
            SELECT u.*, d.name as department_name
            FROM users u 
            LEFT JOIN departments d ON u.department_id = d.id 
            WHERE u.id = ?
        ");
        $stmt->execute([$current_user_id]);
        $user_info = $stmt->fetch();
        
        if ($user_info) {
            $current_user_name = $user_info['full_name'] ?: $user_info['username'];
            $current_user_email = $user_info['email'] ?: $current_user_email;
            $current_user_department = $user_info['department_name'] ?: $current_user_department;
        }
    } catch (Exception $e) {
        // Continue with session data if database query fails
        error_log("Error fetching user info: " . $e->getMessage());
    }
}

if (!$equipment_id) {
    $_SESSION['error_message'] = "Equipment ID is required.";
    header('Location: ' . url('assets-management/medical-equipment/'));
    exit;
}

try {
    $pdo = getDatabaseConnection();
    $stmt = $pdo->prepare("
        SELECT e.*, d.name as department_name 
        FROM equipments e 
        LEFT JOIN departments d ON e.department = d.id 
        WHERE e.unique_id = ? AND e.deleted_at IS NULL
    ");
    $stmt->execute([$equipment_id]);
    $equipment = $stmt->fetch();

    if (!$equipment) {
        $_SESSION['error_message'] = "Equipment not found.";
        header('Location: ' . url('assets-management/medical-equipment/'));
        exit;
    }

} catch (Exception $e) {
    $_SESSION['error_message'] = "Error loading equipment data: " . $e->getMessage();
    header('Location: ' . url('assets-management/medical-equipment/'));
    exit;
}

$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = getDatabaseConnection();
        
        // Simple insert without transaction first
        $call_number = 'BC-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        
        $equipment_location = ($equipment['department_name'] ?? '') . 
                            (($equipment['Room_No'] ?? '') ? ' - Room ' . $equipment['Room_No'] : '');
        
        $stmt = $pdo->prepare("
            INSERT INTO breakdown_calls (
                call_number, reporter_name, department, reporter_email, 
                priority, problem_description, equipment_unique_id, 
                equipment_name, equipment_location, reported_at, call_status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), 'submitted')
        ");
        
        $result = $stmt->execute([
            $call_number,
            $_POST['reporter_name'],
            $_POST['department'],
            $_POST['reporter_email'],
            $_POST['priority'],
            $_POST['problem_description'],
            $equipment_id,
            $equipment['name'],
            $equipment_location
        ]);
        
        if ($result) {
            // Update equipment status
            $stmt = $pdo->prepare("UPDATE equipments SET working_status = 'Not Working' WHERE unique_id = ?");
            $stmt->execute([$equipment_id]);
            
            // Set success message and redirect
            $success_message = "✅ <strong>Breakdown Report Submitted Successfully!</strong><br>Call Number: <strong>$call_number</strong><br>The equipment status has been updated to 'Not Working'.";
            $_SESSION['success_message'] = $success_message;
            
            // Add a small delay and redirect with JavaScript for better UX
            echo "<!DOCTYPE html>
            <html>
            <head>
                <title>Success - Breakdown Report Submitted</title>
                <link rel=\"stylesheet\" href=\"https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css\" />
                <link rel=\"stylesheet\" href=\"https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css\" />
                <style>
                    .success-container { 
                        display: flex; 
                        align-items: center; 
                        justify-content: center; 
                        min-height: 100vh; 
                        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    }
                    .success-card {
                        background: white;
                        padding: 2rem;
                        border-radius: 15px;
                        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
                        text-align: center;
                        max-width: 500px;
                    }
                    .success-icon {
                        color: #28a745;
                        font-size: 4rem;
                        margin-bottom: 1rem;
                    }
                    .countdown {
                        font-size: 1.2rem;
                        font-weight: bold;
                        color: #007bff;
                    }
                </style>
            </head>
            <body>
                <div class=\"success-container\">
                    <div class=\"success-card\">
                        <div class=\"success-icon\">
                            <i class=\"fas fa-check-circle\"></i>
                        </div>
                        <h3 class=\"text-success mb-3\">Breakdown Report Submitted!</h3>
                        <div class=\"alert alert-success\">
                            $success_message
                        </div>
                        <p class=\"text-muted\">Redirecting you back to equipment details in <span class=\"countdown\" id=\"countdown\">3</span> seconds...</p>
                        <div class=\"mt-3\">
                            <a href=\"details_equipments.php?unique_id=" . urlencode($equipment_id) . "\" class=\"btn btn-primary\">
                                <i class=\"fas fa-arrow-left me-2\"></i>Go Back Now
                            </a>
                        </div>
                    </div>
                </div>
                <script>
                    let timeLeft = 3;
                    const countdownElement = document.getElementById('countdown');
                    
                    const timer = setInterval(function() {
                        timeLeft--;
                        countdownElement.textContent = timeLeft;
                        
                        if (timeLeft <= 0) {
                            clearInterval(timer);
                            window.location.href = 'details_equipments.php?unique_id=" . urlencode($equipment_id) . "';
                        }
                    }, 1000);
                </script>
            </body>
            </html>";
            exit;
        } else {
            throw new Exception("Failed to submit breakdown call");
        }
        
    } catch (Exception $e) {
        $error_message = "Error submitting breakdown call: " . $e->getMessage();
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
    
    <style>
        .form-control[readonly] {
            background-color: #f8f9fa;
            opacity: 0.8;
            cursor: not-allowed;
        }
        .breakdown-form {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        /* Hide any duplicate forms after the first one */
        .breakdown-form:not(:first-of-type) {
            display: none !important;
        }
        .priority-critical { color: #dc3545; }
        .priority-high { color: #fd7e14; }
        .priority-medium { color: #ffc107; }
        .priority-low { color: #28a745; }
    </style>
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
                            <h3 class="fw-bold mb-3"><i class="fas fa-exclamation-triangle me-2"></i><?php echo $pageTitle; ?></h3>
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
                            <div class="card breakdown-form" id="breakdown-report-form">
                                <div class="card-header bg-danger text-white">
                                    <h4 class="card-title mb-0">
                                        <i class="fas fa-exclamation-triangle me-2"></i>Report a New Breakdown
                                    </h4>
                                    <small>Equipment: <?php echo htmlspecialchars($equipment['name']); ?> (<?php echo htmlspecialchars($equipment['unique_id']); ?>)</small>
                                </div>
                                <div class="card-body">
                                    <?php if ($error_message): ?>
                                    <div class="alert alert-danger"><?php echo $error_message; ?></div>
                                    <?php endif; ?>

                                    <form method="POST">
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="reporter_name" class="form-label">Reporter Name *</label>
                                                <input type="text" class="form-control" id="reporter_name" name="reporter_name" 
                                                       value="<?php echo htmlspecialchars($current_user_name); ?>" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="reporter_email" class="form-label">Reporter Email *</label>
                                                <input type="email" class="form-control" id="reporter_email" name="reporter_email" 
                                                       value="<?php echo htmlspecialchars($current_user_email); ?>" required>
                                            </div>
                                        </div>
                                         <div class="mb-3">
                                            <label for="department" class="form-label">Your Department *</label>
                                            <input type="text" class="form-control" id="department" name="department" 
                                                   value="<?php echo htmlspecialchars($current_user_department); ?>" required readonly>
                                            <small class="form-text text-muted">
                                                <i class="fas fa-info-circle me-1"></i>
                                                Department is automatically filled from your profile. Contact admin if this is incorrect.
                                            </small>
                                        </div>
                                        <div class="mb-3">
                                            <label for="priority" class="form-label">Priority *</label>
                                            <select class="form-control" id="priority" name="priority" required>
                                                <option value="">Select Priority</option>
                                                <option value="critical" class="priority-critical">🔴 Critical - Equipment failure affecting patient safety</option>
                                                <option value="high" class="priority-high">🟠 High - Major functionality impaired</option>
                                                <option value="medium" class="priority-medium">🟡 Medium - Minor functionality affected</option>
                                                <option value="low" class="priority-low">🟢 Low - Cosmetic or non-critical issues</option>
                                            </select>
                                            <small class="form-text text-muted">
                                                <i class="fas fa-info-circle me-1"></i>
                                                Select the appropriate priority level based on the severity of the issue.
                                            </small>
                                        </div>
                                        <div class="mb-3">
                                            <label for="problem_description" class="form-label">Problem Description *</label>
                                            <textarea class="form-control" id="problem_description" name="problem_description" rows="5" required
                                                      placeholder="Please describe the problem in detail:&#10;- What happened?&#10;- When did it occur?&#10;- Any error messages?&#10;- Steps you took before the issue occurred?"></textarea>
                                            <small class="form-text text-muted">
                                                <i class="fas fa-lightbulb me-1"></i>
                                                Provide as much detail as possible to help our technical team resolve the issue quickly.
                                            </small>
                                        </div>
                                        <div class="d-grid gap-2">
                                            <button type="submit" name="submit_breakdown" class="btn btn-danger btn-lg">
                                                <i class="fas fa-paper-plane me-2"></i>Submit Breakdown Report
                                            </button>
                                        </div>
                                    </form>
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
    
    <script>
        $(document).ready(function() {
            // Debug: Check for duplicate forms
            console.log('Number of breakdown forms found:', $('.breakdown-form').length);
            console.log('Number of forms found:', $('form').length);
            
            // Remove any duplicate forms (keep only the first one)
            if ($('.breakdown-form').length > 1) {
                console.warn('Duplicate forms detected, removing extras...');
                $('.breakdown-form:not(:first)').remove();
            }
            
            // Priority selection color feedback
            $('#priority').on('change', function() {
                const priority = $(this).val();
                const $select = $(this);
                
                // Remove existing priority classes
                $select.removeClass('priority-critical priority-high priority-medium priority-low');
                
                // Add appropriate class based on priority
                if (priority) {
                    $select.addClass('priority-' + priority);
                }
            });
            
            // Form validation and submission confirmation
            $('form').on('submit', function(e) {
                const priority = $('#priority').val();
                const description = $('#problem_description').val().trim();
                
                // Validate required fields
                if (!priority) {
                    e.preventDefault();
                    alert('Please select a priority level for this breakdown report.');
                    $('#priority').focus();
                    return false;
                }
                
                if (description.length < 10) {
                    e.preventDefault();
                    alert('Please provide a more detailed description of the problem (at least 10 characters).');
                    $('#problem_description').focus();
                    return false;
                }
                
                // Confirmation for critical issues
                if (priority === 'critical') {
                    if (!confirm('⚠️ You have selected CRITICAL priority. This will immediately notify the technical team and mark the equipment as out of service. Are you sure this is correct?')) {
                        e.preventDefault();
                        return false;
                    }
                }
                
                // Show loading state
                $(this).find('button[type="submit"]').prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Submitting...');
            });
            
            // Character counter for description
            $('#problem_description').on('input', function() {
                const length = $(this).val().length;
                const minLength = 10;
                
                if (length < minLength) {
                    $(this).addClass('is-invalid');
                } else {
                    $(this).removeClass('is-invalid').addClass('is-valid');
                }
            });
        });
    </script>
</body>
</html> 