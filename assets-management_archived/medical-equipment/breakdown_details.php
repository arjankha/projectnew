<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/session.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../auth/login.php');
    exit();
}

// Get breakdown call ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: breakdown.php');
    exit();
}

$breakdown_id = $_GET['id'];

try {
    // Fetch breakdown call details
    $stmt = $pdo->prepare("
        SELECT bc.*, 
               u.full_name as assigned_engineer_name,
               e.name as equipment_name,
               e.brand,
               e.model,
               e.department,
               e.floor,
               e.room
        FROM breakdown_calls bc
        LEFT JOIN users u ON bc.assigned_engineer = u.id
        LEFT JOIN equipments e ON bc.equipment_unique_id = e.unique_id
        WHERE bc.id = ?
    ");
    $stmt->execute([$breakdown_id]);
    $breakdown = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$breakdown) {
        header('Location: breakdown.php');
        exit();
    }
    
} catch (Exception $e) {
    error_log("Error fetching breakdown details: " . $e->getMessage());
    $error_message = "Error loading breakdown details.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <title>Breakdown Details - MyMediq</title>
    <?php include '../../includes/favicon.php'; ?>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet" />
    <link href="../../assets/bundles/core.min.css" rel="stylesheet" />
    <link href="../../assets/css/demo.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>
    <div class="wrapper">
        <?php include '../../includes/sidebar.php'; ?>
        
        <div class="main-panel">
            <?php include '../../includes/navbar.php'; ?>
            
            <div class="container">
                <div class="page-inner">
                    <div class="page-header">
                        <h3 class="fw-bold mb-3">Breakdown Call Details</h3>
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
                                <a href="../index.php">Assets Management</a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="breakdown.php">Breakdown Calls</a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="#">Details</a>
                            </li>
                        </ul>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h4 class="card-title mb-0">
                                        <i class="fas fa-wrench me-2"></i>
                                        Call #<?php echo htmlspecialchars($breakdown['call_number']); ?>
                                    </h4>
                                    <div>
                                        <span class="badge badge-<?php 
                                            echo match($breakdown['call_status']) {
                                                'submitted' => 'warning',
                                                'assigned' => 'info',
                                                'in_progress' => 'primary',
                                                'resolved' => 'success',
                                                'closed' => 'secondary',
                                                default => 'light'
                                            };
                                        ?> text-uppercase">
                                            <?php echo htmlspecialchars($breakdown['call_status']); ?>
                                        </span>
                                        <a href="breakdown.php" class="btn btn-outline-secondary btn-sm ms-2">
                                            <i class="fas fa-arrow-left me-1"></i>Back to List
                                        </a>
                                    </div>
                                </div>
                                
                                <div class="card-body">
                                    <div class="row">
                                        <!-- Reporter Information -->
                                        <div class="col-md-6">
                                            <div class="card border">
                                                <div class="card-header bg-light">
                                                    <h5 class="mb-0"><i class="fas fa-user me-2"></i>Reporter Information</h5>
                                                </div>
                                                <div class="card-body">
                                                    <div class="row mb-2">
                                                        <div class="col-sm-4"><strong>Name:</strong></div>
                                                        <div class="col-sm-8"><?php echo htmlspecialchars($breakdown['reporter_name']); ?></div>
                                                    </div>
                                                    <div class="row mb-2">
                                                        <div class="col-sm-4"><strong>Email:</strong></div>
                                                        <div class="col-sm-8"><?php echo htmlspecialchars($breakdown['reporter_email']); ?></div>
                                                    </div>
                                                    <div class="row mb-2">
                                                        <div class="col-sm-4"><strong>Department:</strong></div>
                                                        <div class="col-sm-8"><?php echo htmlspecialchars($breakdown['department']); ?></div>
                                                    </div>
                                                    <div class="row mb-2">
                                                        <div class="col-sm-4"><strong>Priority:</strong></div>
                                                        <div class="col-sm-8">
                                                            <span class="badge badge-<?php 
                                                                echo match($breakdown['priority']) {
                                                                    'critical' => 'danger',
                                                                    'high' => 'warning',
                                                                    'medium' => 'info',
                                                                    'low' => 'light',
                                                                    default => 'light'
                                                                };
                                                            ?>"><?php echo htmlspecialchars($breakdown['priority']); ?></span>
                                                        </div>
                                                    </div>
                                                    <div class="row">
                                                        <div class="col-sm-4"><strong>Reported:</strong></div>
                                                        <div class="col-sm-8"><?php echo date('M d, Y H:i', strtotime($breakdown['reported_at'])); ?></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Equipment Information -->
                                        <div class="col-md-6">
                                            <div class="card border">
                                                <div class="card-header bg-light">
                                                    <h5 class="mb-0"><i class="fas fa-stethoscope me-2"></i>Equipment Information</h5>
                                                </div>
                                                <div class="card-body">
                                                    <?php if ($breakdown['equipment_unique_id']): ?>
                                                    <div class="row mb-2">
                                                        <div class="col-sm-4"><strong>ID:</strong></div>
                                                        <div class="col-sm-8"><?php echo htmlspecialchars($breakdown['equipment_unique_id']); ?></div>
                                                    </div>
                                                    <div class="row mb-2">
                                                        <div class="col-sm-4"><strong>Name:</strong></div>
                                                        <div class="col-sm-8"><?php echo htmlspecialchars($breakdown['equipment_name'] ?: $breakdown['equipment_name']); ?></div>
                                                    </div>
                                                    <?php if ($breakdown['brand']): ?>
                                                    <div class="row mb-2">
                                                        <div class="col-sm-4"><strong>Brand:</strong></div>
                                                        <div class="col-sm-8"><?php echo htmlspecialchars($breakdown['brand']); ?></div>
                                                    </div>
                                                    <?php endif; ?>
                                                    <?php if ($breakdown['model']): ?>
                                                    <div class="row mb-2">
                                                        <div class="col-sm-4"><strong>Model:</strong></div>
                                                        <div class="col-sm-8"><?php echo htmlspecialchars($breakdown['model']); ?></div>
                                                    </div>
                                                    <?php endif; ?>
                                                    <div class="row">
                                                        <div class="col-sm-4"><strong>Location:</strong></div>
                                                        <div class="col-sm-8">
                                                            <?php 
                                                            $location = [];
                                                            if ($breakdown['department']) $location[] = $breakdown['department'];
                                                            if ($breakdown['floor']) $location[] = "Floor " . $breakdown['floor'];
                                                            if ($breakdown['room']) $location[] = "Room " . $breakdown['room'];
                                                            echo htmlspecialchars(implode(', ', $location) ?: $breakdown['equipment_location']);
                                                            ?>
                                                        </div>
                                                    </div>
                                                    <?php else: ?>
                                                    <p class="text-muted">Equipment information not available</p>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Problem Description -->
                                    <div class="row mt-3">
                                        <div class="col-12">
                                            <div class="card border">
                                                <div class="card-header bg-light">
                                                    <h5 class="mb-0"><i class="fas fa-exclamation-triangle me-2"></i>Problem Description</h5>
                                                </div>
                                                <div class="card-body">
                                                    <p><?php echo nl2br(htmlspecialchars($breakdown['problem_description'])); ?></p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Assignment & Resolution -->
                                    <div class="row mt-3">
                                        <div class="col-md-6">
                                            <div class="card border">
                                                <div class="card-header bg-light">
                                                    <h5 class="mb-0"><i class="fas fa-user-cog me-2"></i>Assignment Information</h5>
                                                </div>
                                                <div class="card-body">
                                                    <?php if ($breakdown['assigned_engineer']): ?>
                                                    <div class="row mb-2">
                                                        <div class="col-sm-5"><strong>Assigned To:</strong></div>
                                                        <div class="col-sm-7"><?php echo htmlspecialchars($breakdown['assigned_engineer_name'] ?: 'Engineer ID: ' . $breakdown['assigned_engineer']); ?></div>
                                                    </div>
                                                    <?php endif; ?>
                                                    
                                                    <?php if ($breakdown['attended_by']): ?>
                                                    <div class="row mb-2">
                                                        <div class="col-sm-5"><strong>Attended By:</strong></div>
                                                        <div class="col-sm-7"><?php echo htmlspecialchars($breakdown['attended_by']); ?></div>
                                                    </div>
                                                    <?php endif; ?>
                                                    
                                                    <?php if ($breakdown['attended_date']): ?>
                                                    <div class="row mb-2">
                                                        <div class="col-sm-5"><strong>Attended Date:</strong></div>
                                                        <div class="col-sm-7"><?php echo date('M d, Y H:i', strtotime($breakdown['attended_date'])); ?></div>
                                                    </div>
                                                    <?php endif; ?>
                                                    
                                                    <?php if ($breakdown['response_date']): ?>
                                                    <div class="row">
                                                        <div class="col-sm-5"><strong>Response Date:</strong></div>
                                                        <div class="col-sm-7"><?php echo date('M d, Y H:i', strtotime($breakdown['response_date'])); ?></div>
                                                    </div>
                                                    <?php endif; ?>
                                                    
                                                    <?php if (!$breakdown['assigned_engineer'] && !$breakdown['attended_by']): ?>
                                                    <p class="text-muted">Not yet assigned</p>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-6">
                                            <div class="card border">
                                                <div class="card-header bg-light">
                                                    <h5 class="mb-0"><i class="fas fa-tools me-2"></i>Technical Information</h5>
                                                </div>
                                                <div class="card-body">
                                                    <?php if ($breakdown['initial_diagnosis']): ?>
                                                    <div class="mb-3">
                                                        <strong>Initial Diagnosis:</strong>
                                                        <p class="mt-1"><?php echo nl2br(htmlspecialchars($breakdown['initial_diagnosis'])); ?></p>
                                                    </div>
                                                    <?php endif; ?>
                                                    
                                                    <?php if ($breakdown['problem_type']): ?>
                                                    <div class="mb-3">
                                                        <strong>Problem Type:</strong>
                                                        <p class="mt-1"><?php echo htmlspecialchars($breakdown['problem_type']); ?></p>
                                                    </div>
                                                    <?php endif; ?>
                                                    
                                                    <?php if ($breakdown['work_done']): ?>
                                                    <div class="mb-3">
                                                        <strong>Work Done:</strong>
                                                        <p class="mt-1"><?php echo nl2br(htmlspecialchars($breakdown['work_done'])); ?></p>
                                                    </div>
                                                    <?php endif; ?>
                                                    
                                                    <?php if ($breakdown['spare_parts_used']): ?>
                                                    <div class="mb-3">
                                                        <strong>Spare Parts Used:</strong>
                                                        <p class="mt-1"><?php echo nl2br(htmlspecialchars($breakdown['spare_parts_used'])); ?></p>
                                                    </div>
                                                    <?php endif; ?>
                                                    
                                                    <?php if ($breakdown['spare_parts_required']): ?>
                                                    <div class="mb-3">
                                                        <strong>Spare Parts Required:</strong>
                                                        <p class="mt-1"><?php echo nl2br(htmlspecialchars($breakdown['spare_parts_required'])); ?></p>
                                                    </div>
                                                    <?php endif; ?>
                                                    
                                                    <?php if ($breakdown['action_taken_if_not_solved']): ?>
                                                    <div class="mb-3">
                                                        <strong>Action if Not Solved:</strong>
                                                        <p class="mt-1"><?php echo nl2br(htmlspecialchars($breakdown['action_taken_if_not_solved'])); ?></p>
                                                    </div>
                                                    <?php endif; ?>
                                                    
                                                    <?php if ($breakdown['solution_description']): ?>
                                                    <div class="mb-3">
                                                        <strong>Solution Description:</strong>
                                                        <p class="mt-1"><?php echo nl2br(htmlspecialchars($breakdown['solution_description'])); ?></p>
                                                    </div>
                                                    <?php endif; ?>
                                                    
                                                    <?php if (!$breakdown['initial_diagnosis'] && !$breakdown['work_done'] && !$breakdown['solution_description']): ?>
                                                    <p class="text-muted">No technical information available yet</p>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Timeline -->
                                    <div class="row mt-3">
                                        <div class="col-12">
                                            <div class="card border">
                                                <div class="card-header bg-light">
                                                    <h5 class="mb-0"><i class="fas fa-clock me-2"></i>Timeline</h5>
                                                </div>
                                                <div class="card-body">
                                                    <div class="timeline">
                                                        <div class="timeline-item">
                                                            <div class="timeline-marker bg-warning"></div>
                                                            <div class="timeline-content">
                                                                <h6 class="timeline-title">Call Submitted</h6>
                                                                <p class="timeline-text"><?php echo date('M d, Y H:i', strtotime($breakdown['reported_at'])); ?></p>
                                                            </div>
                                                        </div>
                                                        
                                                        <?php if ($breakdown['assigned_engineer'] && $breakdown['call_status'] != 'submitted'): ?>
                                                        <div class="timeline-item">
                                                            <div class="timeline-marker bg-info"></div>
                                                            <div class="timeline-content">
                                                                <h6 class="timeline-title">Call Assigned</h6>
                                                                <p class="timeline-text">Assigned to <?php echo htmlspecialchars($breakdown['assigned_engineer_name'] ?: 'Engineer ID: ' . $breakdown['assigned_engineer']); ?></p>
                                                            </div>
                                                        </div>
                                                        <?php endif; ?>
                                                        
                                                        <?php if ($breakdown['attended_date']): ?>
                                                        <div class="timeline-item">
                                                            <div class="timeline-marker bg-primary"></div>
                                                            <div class="timeline-content">
                                                                <h6 class="timeline-title">Work Started</h6>
                                                                <p class="timeline-text"><?php echo date('M d, Y H:i', strtotime($breakdown['attended_date'])); ?></p>
                                                            </div>
                                                        </div>
                                                        <?php endif; ?>
                                                        
                                                        <?php if (in_array($breakdown['call_status'], ['resolved', 'closed'])): ?>
                                                        <div class="timeline-item">
                                                            <div class="timeline-marker bg-success"></div>
                                                            <div class="timeline-content">
                                                                <h6 class="timeline-title">Call <?php echo ucfirst($breakdown['call_status']); ?></h6>
                                                                <p class="timeline-text">
                                                                    <?php 
                                                                    if ($breakdown['closed_at']) {
                                                                        echo date('M d, Y H:i', strtotime($breakdown['closed_at']));
                                                                    } else {
                                                                        echo date('M d, Y H:i', strtotime($breakdown['updated_at']));
                                                                    }
                                                                    ?>
                                                                </p>
                                                            </div>
                                                        </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php include '../../includes/footer.php'; ?>
        </div>
    </div>
    
    <script src="../../assets/js/core/jquery-3.7.1.min.js"></script>
    <script src="../../assets/js/core/popper.min.js"></script>
    <script src="../../assets/js/core/bootstrap.min.js"></script>
    <script src="../../assets/bundles/core.min.js"></script>
    <script src="../../assets/bundles/plugins.min.js"></script>

    <style>
    .timeline {
        position: relative;
        padding: 0;
    }
    
    .timeline-item {
        position: relative;
        padding-left: 30px;
        padding-bottom: 20px;
    }
    
    .timeline-item:not(:last-child)::before {
        content: '';
        position: absolute;
        left: 7px;
        top: 20px;
        height: calc(100% - 10px);
        width: 2px;
        background: #dee2e6;
    }
    
    .timeline-marker {
        position: absolute;
        left: 0;
        top: 0;
        width: 15px;
        height: 15px;
        border-radius: 50%;
        border: 2px solid #fff;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    
    .timeline-content {
        padding-left: 10px;
    }
    
    .timeline-title {
        margin: 0 0 5px 0;
        font-weight: 600;
        color: #495057;
    }
    
    .timeline-text {
        margin: 0;
        color: #6c757d;
        font-size: 0.9em;
    }
    </style>
</body>
</html>
