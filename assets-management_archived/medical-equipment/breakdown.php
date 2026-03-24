<?php
session_start();
require_once '../../config/config.php';

// Get logged-in user information
$logged_in_user = '';
if (isset($_SESSION['user_id'])) {
    try {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        $logged_in_user = $user['username'] ?? 'Unknown User';
    } catch (Exception $e) {
        $logged_in_user = 'System User';
    }
} else {
    $logged_in_user = 'System User';
}

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

// Handle breakdown update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_breakdown'])) {
    try {
        $pdo = getDatabaseConnection();
        
        // Get the equipment unique ID for this breakdown call
        $stmt = $pdo->prepare("SELECT equipment_unique_id FROM breakdown_calls WHERE id = ?");
        $stmt->execute([$_POST['breakdown_id']]);
        $breakdown_call = $stmt->fetch();
        
        if (!$breakdown_call) {
            throw new Exception("Breakdown call not found");
        }
        
        $equipment_unique_id = $breakdown_call['equipment_unique_id'];
        $call_status = $_POST['call_status'];
        
        // Validate assigned_engineer field is required only when status is 'assigned'
        $assigned_engineer = null;
        if ($call_status === 'assigned') {
            if (empty($_POST['assigned_engineer'])) {
                throw new Exception("Assigned engineer is required when call status is 'assigned'");
            }
            $assigned_engineer = $_POST['assigned_engineer'];
        } else {
            // For other statuses, use the provided value or null
            $assigned_engineer = !empty($_POST['assigned_engineer']) ? $_POST['assigned_engineer'] : null;
        }
        
        // Update breakdown call - using only existing columns
        $stmt = $pdo->prepare("
            UPDATE breakdown_calls SET 
                call_status = ?, 
                assigned_engineer = ?, 
                solution_description = ?,
                closed_at = ?, 
                updated_at = NOW()
            WHERE id = ?
        ");
        
        // Set closed_at if status is resolved/closed
        $closed_at = null;
        if (in_array($call_status, ['resolved', 'closed'])) {
            $closed_at = date('Y-m-d H:i:s');
        }
        
        // Combine all notes into solution_description
        $solution_description = '';
        if (!empty($_POST['initial_diagnosis'])) {
            $solution_description .= "Initial Diagnosis: " . $_POST['initial_diagnosis'] . "\n";
        }
        if (!empty($_POST['problem_type'])) {
            $solution_description .= "Problem Type: " . $_POST['problem_type'] . "\n";
        }
        if (!empty($_POST['work_done'])) {
            $solution_description .= "Work Done: " . $_POST['work_done'] . "\n";
        }
        if (!empty($_POST['spare_parts_used'])) {
            $solution_description .= "Spare Parts Used: " . $_POST['spare_parts_used'] . "\n";
        }
        if (!empty($_POST['spare_parts_required'])) {
            $solution_description .= "Spare Parts Required: " . $_POST['spare_parts_required'] . "\n";
        }
        if (!empty($_POST['action_taken_if_not_solved'])) {
            $solution_description .= "Action if Not Solved: " . $_POST['action_taken_if_not_solved'] . "\n";
        }
        
        $stmt->execute([
            $call_status,
            $assigned_engineer,
            trim($solution_description),
            $closed_at,
            $_POST['breakdown_id']
        ]);
        
        // Update equipment working status based on call status
        $new_working_status = null;
        
        if ($call_status === 'assigned' || $call_status === 'in_progress') {
            $new_working_status = 'Under Maintenance';
        } elseif ($call_status === 'resolved' || $call_status === 'closed') {
            $new_working_status = 'Working';
        }
        
        // Update equipment status if needed
        if ($new_working_status && $equipment_unique_id) {
            $stmt = $pdo->prepare("
                UPDATE equipments 
                SET working_status = ?, updated_at = NOW() 
                WHERE unique_id = ?
            ");
            $stmt->execute([$new_working_status, $equipment_unique_id]);
            
            // Log the status change
            error_log("Equipment {$equipment_unique_id} status updated to {$new_working_status} due to breakdown call status: {$call_status}");
        }
        
        $status_message = $new_working_status ? " Equipment status updated to '{$new_working_status}'." : "";
        $_SESSION['success_message'] = "Breakdown call updated successfully.{$status_message}";
        header('Location: breakdown.php');
        exit;
        
    } catch (Exception $e) {
        $error_message = "Error updating breakdown: " . $e->getMessage();
    }
}

// Get filter parameters
$status_filter = $_GET['status'] ?? '';
$date_from = $_GET['date_from'] ?? date('Y-m-d');
$date_to = $_GET['date_to'] ?? date('Y-m-d');

// Get breakdown calls with equipment information
try {
    $pdo = getDatabaseConnection();
    
    $where_conditions = ["DATE(bc.reported_at) BETWEEN ? AND ?"];
    $params = [$date_from, $date_to];
    
    if ($status_filter) {
        $where_conditions[] = "bc.call_status = ?";
        $params[] = $status_filter;
    }
    
    $where_clause = "WHERE " . implode(" AND ", $where_conditions);
    
    $stmt = $pdo->prepare("
        SELECT 
            bc.*,
            e.name as equipment_name,
            e.unique_id as equipment_unique_id,
            e.working_status as equipment_working_status,
            d.name as department_name,
            d.short_name as dept_short
        FROM breakdown_calls bc
        LEFT JOIN equipments e ON bc.equipment_unique_id = e.unique_id
        LEFT JOIN departments d ON e.department = d.id
        $where_clause
        ORDER BY 
            CASE bc.call_status
                WHEN 'submitted' THEN 1
                WHEN 'assigned' THEN 2
                WHEN 'in_progress' THEN 3
                WHEN 'resolved' THEN 4
                WHEN 'closed' THEN 5
            END,
            bc.priority = 'critical' DESC,
            bc.reported_at DESC
        LIMIT 100
    ");
    
    $stmt->execute($params);
    $breakdown_calls = $stmt->fetchAll();
    
    // Get total count for pagination info
    $count_stmt = $pdo->prepare("SELECT COUNT(*) as total FROM breakdown_calls bc $where_clause");
    $count_stmt->execute($params);
    $total_calls = $count_stmt->fetch()['total'];
    
} catch (Exception $e) {
    $error_message = "Error loading breakdown calls: " . $e->getMessage();
    $breakdown_calls = [];
    $total_calls = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Breakdown Management - <?php echo APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/x-icon" />
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    
    <style>
        .equipment-info {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 0.75rem;
            margin-bottom: 0.75rem;
            border-left: 4px solid #007bff;
        }
        .equipment-id {
            font-family: 'Courier New', monospace;
            font-weight: bold;
            color: #495057;
        }
        .department-badge {
            font-size: 0.75rem;
        }
        .priority-critical {
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.7; }
            100% { opacity: 1; }
        }
        .equipment-status-badge {
            font-size: 0.7rem;
            padding: 0.25rem 0.5rem;
        }
        .status-sync-info {
            background: #e3f2fd;
            border: 1px solid #2196f3;
            border-radius: 6px;
            padding: 0.5rem;
            margin-bottom: 1rem;
            font-size: 0.85rem;
        }
        .assigned-field {
            display: none;
        }
        .assigned-field.show {
            display: block;
        }
        .dropdown-toggle::after {
            display: none;
        }
        .dropdown-menu {
            border: none;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
            border-radius: 8px;
        }
        .dropdown-item {
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
        }
        .dropdown-item:hover {
            background-color: #f8f9fa;
        }
        .dropdown-item i {
            width: 16px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include '../../includes/sidebar.php'; ?>

        <div class="main-panel">
            <?php include '../../includes/navbar.php'; ?>

            <div class="container">
                <div class="page-inner">
                    <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
                        <div>
                            <h3 class="fw-bold mb-3">
                                <i class="fas fa-tools me-2 text-danger"></i>Breakdown Call Management
                            </h3>
                            <h6 class="op-7 mb-2">Manage equipment breakdown calls with automatic status sync</h6>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <a href="breakdown_history.php" class="btn btn-outline-secondary me-2">
                                <i class="fas fa-history me-1"></i>View History
                            </a>
                        </div>
                    </div>

                    <!-- Status Sync Info -->
                    <div class="status-sync-info">
                        <i class="fas fa-sync-alt me-2"></i>
                        <strong>Auto Status Sync:</strong> Equipment status automatically updates when call status changes:
                        <span class="badge bg-warning ms-1">Assigned/In Progress</span> → Under Maintenance,
                        <span class="badge bg-success ms-1">Resolved/Closed</span> → Working
                    </div>

                    <!-- Filters -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <form method="GET" class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label">Date From</label>
                                    <input type="date" class="form-control" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Date To</label>
                                    <input type="date" class="form-control" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Status</label>
                                    <select class="form-control" name="status">
                                        <option value="">All Status</option>
                                        <option value="submitted" <?php echo $status_filter === 'submitted' ? 'selected' : ''; ?>>New</option>
                                        <option value="assigned" <?php echo $status_filter === 'assigned' ? 'selected' : ''; ?>>Assigned</option>
                                        <option value="in_progress" <?php echo $status_filter === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                        <option value="resolved" <?php echo $status_filter === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                                        <option value="closed" <?php echo $status_filter === 'closed' ? 'selected' : ''; ?>>Closed</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">&nbsp;</label>
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-filter me-1"></i>Filter
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Quick Status Filter -->
                    <div class="mb-3">
                        <div class="btn-group">
                            <a href="?date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" class="btn btn-outline-primary <?php echo empty($status_filter) ? 'active' : ''; ?>">All (<?php echo $total_calls; ?>)</a>
                            <a href="?status=submitted&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" class="btn btn-outline-warning <?php echo $status_filter === 'submitted' ? 'active' : ''; ?>">New</a>
                            <a href="?status=in_progress&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" class="btn btn-outline-info <?php echo $status_filter === 'in_progress' ? 'active' : ''; ?>">In Progress</a>
                            <a href="?status=resolved&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" class="btn btn-outline-success <?php echo $status_filter === 'resolved' ? 'active' : ''; ?>">Resolved</a>
                        </div>
                    </div>

                    <?php if ($success_message): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <?php if ($error_message): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <!-- Results Info -->
                    <div class="mb-3">
                        <small class="text-muted">
                            Showing <?php echo count($breakdown_calls); ?> of <?php echo $total_calls; ?> calls 
                            <?php if ($total_calls > 100): ?>
                            (limited to 100 results - use filters to narrow down)
                            <?php endif; ?>
                        </small>
                    </div>

                    <!-- Breakdown Calls List -->
                    <div class="row">
                        <?php if (empty($breakdown_calls)): ?>
                        <div class="col-12">
                            <div class="alert alert-info text-center">
                                <i class="fas fa-info-circle me-2"></i>
                                No breakdown calls found for the selected criteria.
                            </div>
                        </div>
                        <?php else: ?>
                        <?php foreach ($breakdown_calls as $call): ?>
                        <div class="col-md-6 col-lg-4 mb-3">
                            <div class="card border-left-<?php 
                                echo match($call['priority']) {
                                    'critical' => 'danger',
                                    'high' => 'warning', 
                                    'medium' => 'info',
                                    'low' => 'success',
                                    default => 'secondary'
                                };
                            ?> <?php echo $call['priority'] === 'critical' ? 'priority-critical' : ''; ?>">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h6 class="card-title mb-0"><?php echo htmlspecialchars($call['call_number']); ?></h6>
                                        <span class="badge bg-<?php 
                                            echo match($call['call_status']) {
                                                'submitted' => 'warning',
                                                'assigned' => 'info',
                                                'in_progress' => 'primary',
                                                'resolved' => 'success',
                                                'closed' => 'secondary',
                                                default => 'dark'
                                            };
                                        ?>"><?php echo ucfirst(str_replace('_', ' ', $call['call_status'])); ?></span>
                                    </div>

                                    <!-- Equipment Info -->
                                    <div class="equipment-info">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <div class="equipment-id"><?php echo htmlspecialchars($call['equipment_unique_id']); ?></div>
                                                <div class="fw-medium"><?php echo htmlspecialchars($call['equipment_name'] ?: 'Unknown Equipment'); ?></div>
                                                <?php if ($call['department_name']): ?>
                                                <span class="badge bg-secondary department-badge"><?php echo htmlspecialchars($call['department_name']); ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <?php if ($call['equipment_working_status']): ?>
                                                <span class="badge equipment-status-badge bg-<?php 
                                                    echo match($call['equipment_working_status']) {
                                                        'Working' => 'success',
                                                        'Not Working' => 'danger',
                                                        'Under Maintenance' => 'warning',
                                                        default => 'secondary'
                                                    };
                                                ?>">
                                                    <?php echo htmlspecialchars($call['equipment_working_status']); ?>
                                                </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Call Details -->
                                    <div class="mb-2">
                                        <small class="text-muted">
                                            <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($call['reporter_name']); ?>
                                        </small><br>
                                        <small class="text-muted">
                                            <i class="fas fa-clock me-1"></i><?php echo date('M j, Y g:i A', strtotime($call['reported_at'])); ?>
                                        </small>
                                        <?php if ($call['assigned_engineer']): ?>
                                        <br><small class="text-muted">
                                            <i class="fas fa-user-cog me-1"></i>Assigned to: <?php echo htmlspecialchars($call['assigned_engineer']); ?>
                                        </small>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Priority Badge -->
                                    <div class="mb-2">
                                        <span class="badge bg-<?php 
                                            echo match($call['priority']) {
                                                'critical' => 'danger',
                                                'high' => 'warning',
                                                'medium' => 'info', 
                                                'low' => 'success',
                                                default => 'secondary'
                                            };
                                        ?> text-uppercase"><?php echo htmlspecialchars($call['priority']); ?> Priority</span>
                                    </div>

                                    <!-- Problem Description -->
                                    <p class="card-text small">
                                        <?php echo htmlspecialchars(substr($call['problem_description'], 0, 120)); ?>
                                        <?php if (strlen($call['problem_description']) > 120): ?>...<?php endif; ?>
                                    </p>

                                    <!-- Actions -->
                                    <div class="dropdown">
                                        <button class="btn btn-outline-secondary btn-sm w-100" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                            <i class="fas fa-ellipsis-v me-1"></i>Actions
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li>
                                                <button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#updateModal<?php echo $call['id']; ?>">
                                                    <i class="fas fa-edit me-2"></i>Update Status
                                                </button>
                                            </li>
                                            <li>
                                                <a class="dropdown-item" href="breakdown_details.php?id=<?php echo $call['id']; ?>">
                                                    <i class="fas fa-eye me-2"></i>View Details
                                                </a>
                                            </li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <a class="dropdown-item text-muted" href="#" onclick="navigator.clipboard.writeText('<?php echo htmlspecialchars($call['call_number']); ?>')">
                                                    <i class="fas fa-copy me-2"></i>Copy Call Number
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Update Modal -->
                        <div class="modal fade" id="updateModal<?php echo $call['id']; ?>" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Update Breakdown Call - <?php echo htmlspecialchars($call['call_number']); ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST" id="updateForm<?php echo $call['id']; ?>">
                                        <div class="modal-body">
                                            <input type="hidden" name="breakdown_id" value="<?php echo $call['id']; ?>">
                                            
                                            <!-- Status Update Warning -->
                                            <div class="alert alert-info">
                                                <i class="fas fa-info-circle me-2"></i>
                                                <strong>Note:</strong> Changing call status will automatically update equipment working status:
                                                <ul class="mb-0 mt-2">
                                                    <li><strong>Assigned/In Progress</strong> → Equipment status: "Under Maintenance"</li>
                                                    <li><strong>Resolved/Closed</strong> → Equipment status: "Working"</li>
                                                </ul>
                                            </div>

                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">Response Date</label>
                                                    <input type="datetime-local" class="form-control" name="response_date" 
                                                           value="<?php echo $call['response_date'] ? date('Y-m-d\TH:i', strtotime($call['response_date'])) : date('Y-m-d\TH:i'); ?>">
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">Call Status *</label>
                                                    <select class="form-control" name="call_status" required onchange="toggleAssignedField<?php echo $call['id']; ?>(this.value)">
                                                        <option value="submitted" <?php echo $call['call_status'] === 'submitted' ? 'selected' : ''; ?>>Submitted</option>
                                                        <option value="assigned" <?php echo $call['call_status'] === 'assigned' ? 'selected' : ''; ?>>Assigned</option>
                                                        <option value="in_progress" <?php echo $call['call_status'] === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                                        <option value="resolved" <?php echo $call['call_status'] === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                                                        <option value="closed" <?php echo $call['call_status'] === 'closed' ? 'selected' : ''; ?>>Closed</option>
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">Problem Type</label>
                                                    <select class="form-control" name="problem_type">
                                                        <option value="">Select Type</option>
                                                        <option value="electrical" <?php echo $call['problem_type'] === 'electrical' ? 'selected' : ''; ?>>Electrical</option>
                                                        <option value="mechanical" <?php echo $call['problem_type'] === 'mechanical' ? 'selected' : ''; ?>>Mechanical</option>
                                                        <option value="software" <?php echo $call['problem_type'] === 'software' ? 'selected' : ''; ?>>Software</option>
                                                        <option value="calibration" <?php echo $call['problem_type'] === 'calibration' ? 'selected' : ''; ?>>Calibration</option>
                                                        <option value="preventive" <?php echo $call['problem_type'] === 'preventive' ? 'selected' : ''; ?>>Preventive Maintenance</option>
                                                        <option value="other" <?php echo $call['problem_type'] === 'other' ? 'selected' : ''; ?>>Other</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-6 mb-3 assigned-field <?php echo $call['call_status'] === 'assigned' ? 'show' : ''; ?>" id="assignedField<?php echo $call['id']; ?>">
                                                    <label class="form-label">Assigned Engineer <span class="text-danger">*</span></label>
                                                    <input type="text" class="form-control" name="assigned_engineer" 
                                                           value="<?php echo htmlspecialchars($call['assigned_engineer'] ?? ''); ?>" 
                                                           placeholder="Engineer Name" id="assignedInput<?php echo $call['id']; ?>">
                                                </div>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label">Initial Diagnosis</label>
                                                <textarea class="form-control" name="initial_diagnosis" rows="3"><?php echo htmlspecialchars($call['initial_diagnosis'] ?? ''); ?></textarea>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label">Work Done</label>
                                                <textarea class="form-control" name="work_done" rows="3"><?php echo htmlspecialchars($call['work_done'] ?? ''); ?></textarea>
                                            </div>

                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">Spare Parts Used</label>
                                                    <textarea class="form-control" name="spare_parts_used" rows="2"><?php echo htmlspecialchars($call['spare_parts_used'] ?? ''); ?></textarea>
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">Spare Parts Required</label>
                                                    <textarea class="form-control" name="spare_parts_required" rows="2"><?php echo htmlspecialchars($call['spare_parts_required'] ?? ''); ?></textarea>
                                                </div>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label">Action Taken (If Not Solved)</label>
                                                <textarea class="form-control" name="action_taken_if_not_solved" rows="2"><?php echo htmlspecialchars($call['action_taken_if_not_solved'] ?? ''); ?></textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" name="update_breakdown" class="btn btn-primary">
                                                <i class="fas fa-save me-1"></i>Update & Sync Status
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <script>
                        function toggleAssignedField<?php echo $call['id']; ?>(status) {
                            const assignedField = document.getElementById('assignedField<?php echo $call['id']; ?>');
                            const assignedInput = document.getElementById('assignedInput<?php echo $call['id']; ?>');
                            
                            if (status === 'assigned') {
                                assignedField.classList.add('show');
                                assignedInput.required = true;
                            } else {
                                assignedField.classList.remove('show');
                                assignedInput.required = false;
                            }
                        }
                        </script>

                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>
           <!-- jQuery Scrollbar -->
           <script src="<?php echo asset('js/plugin/jquery-scrollbar/jquery.scrollbar.min.js'); ?>"></script>
</body>
</html>