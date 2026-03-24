<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../config/config.php';
require_once '../includes/session.php';

// Set temporary session for testing
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['username'] = 'admin';
    $_SESSION['full_name'] = 'Administrator';
}

require_once '../config/database.php';

// Get database connection
$pdo = getDatabaseConnection();

// Check if ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo "Token ID is required.";
    exit();
}

$token_id = intval($_GET['id']);

try {
    // Fetch token details
    $stmt = $pdo->prepare("
        SELECT qt.*, 
               qs.name as service_name, 
               qs.service_code, 
               qs.token_prefix,
               qs.estimated_time,
               sc.counter_name,
               u.full_name as served_by_name
        FROM queue_tokens qt
        LEFT JOIN queue_services qs ON qt.service_id = qs.id
        LEFT JOIN service_counters sc ON qt.counter_id = sc.id
        LEFT JOIN users u ON qt.served_by = u.id
        WHERE qt.id = ?
    ");
    $stmt->execute([$token_id]);
    $token = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$token) {
        echo "Token not found.";
        exit();
    }
    
} catch(Exception $e) {
    error_log("Token Details Error: " . $e->getMessage());
    echo "Error loading token details.";
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Token Details - <?php echo htmlspecialchars(ltrim($token['token_number'], '0')); ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/jpeg" />

    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
    
    <style>
        body {
            background: #f5f7fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .token-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin: 20px;
            padding: 30px;
        }
        .token-number {
            font-size: 3rem;
            font-weight: bold;
            color: #1572e8;
            text-align: center;
            margin-bottom: 20px;
        }
        .detail-row {
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        .detail-label {
            font-weight: 600;
            color: #666;
            margin-bottom: 5px;
        }
        .detail-value {
            font-size: 1.1rem;
            color: #333;
        }
        .status-badge {
            font-size: 1rem;
            padding: 8px 16px;
            border-radius: 20px;
        }
        .priority-badge {
            font-size: 0.9rem;
            padding: 6px 12px;
            border-radius: 15px;
        }
        .print-btn {
            position: fixed;
            bottom: 20px;
            right: 20px;
            border-radius: 50px;
            padding: 15px 25px;
            font-size: 1.1rem;
        }
        @media print {
            .print-btn { display: none; }
            body { background: white; }
            .token-card { box-shadow: none; margin: 0; }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="token-card">
            <!-- Token Number -->
            <div class="token-number">
                <?php echo htmlspecialchars(ltrim($token['token_number'], '0')); ?>
            </div>
            
            <!-- Priority Badge -->
            <div class="text-center mb-4">
                <?php 
                $priority_colors = [
                    'normal' => 'primary',
                    'urgent' => 'warning', 
                    'emergency' => 'danger'
                ];
                $priority_color = $priority_colors[$token['priority']] ?? 'primary';
                ?>
                <span class="badge badge-<?php echo $priority_color; ?> priority-badge">
                    <?php echo strtoupper($token['priority']); ?> PRIORITY
                </span>
            </div>

            <!-- Patient Details -->
            <div class="detail-row">
                <div class="detail-label">
                    <i class="fas fa-user"></i> Patient Name
                </div>
                <div class="detail-value">
                    <?php echo htmlspecialchars($token['patient_name']); ?>
                </div>
            </div>

            <?php if (!empty($token['patient_phone'])): ?>
            <div class="detail-row">
                <div class="detail-label">
                    <i class="fas fa-phone"></i> Phone Number
                </div>
                <div class="detail-value">
                    <?php echo htmlspecialchars($token['patient_phone']); ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Service Details -->
            <div class="detail-row">
                <div class="detail-label">
                    <i class="fas fa-cogs"></i> Service
                </div>
                <div class="detail-value">
                    <?php echo htmlspecialchars($token['service_name']); ?>
                    <br>
                    <span class="badge badge-primary"><?php echo htmlspecialchars($token['service_code']); ?></span>
                    <small class="text-muted">(Est. <?php echo $token['estimated_time']; ?> minutes)</small>
                </div>
            </div>

            <!-- Status -->
            <div class="detail-row">
                <div class="detail-label">
                    <i class="fas fa-info-circle"></i> Status
                </div>
                <div class="detail-value">
                    <?php 
                    $status_colors = [
                        'waiting' => 'warning',
                        'called' => 'info',
                        'serving' => 'primary',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                        'no_show' => 'secondary'
                    ];
                    $status_color = $status_colors[$token['status']] ?? 'secondary';
                    ?>
                    <span class="badge badge-<?php echo $status_color; ?> status-badge">
                        <?php echo ucfirst(str_replace('_', ' ', $token['status'])); ?>
                    </span>
                </div>
            </div>

            <!-- Counter (if assigned) -->
            <?php if (!empty($token['counter_name'])): ?>
            <div class="detail-row">
                <div class="detail-label">
                    <i class="fas fa-desktop"></i> Counter
                </div>
                <div class="detail-value">
                    <?php echo htmlspecialchars($token['counter_name']); ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Timing Information -->
            <div class="detail-row">
                <div class="detail-label">
                    <i class="fas fa-clock"></i> Issued At
                </div>
                <div class="detail-value">
                    <?php echo date('M j, Y \a\t g:i A', strtotime($token['issued_at'])); ?>
                </div>
            </div>

            <?php if (!empty($token['called_at'])): ?>
            <div class="detail-row">
                <div class="detail-label">
                    <i class="fas fa-bell"></i> Called At
                </div>
                <div class="detail-value">
                    <?php echo date('M j, Y \a\t g:i A', strtotime($token['called_at'])); ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!empty($token['served_at'])): ?>
            <div class="detail-row">
                <div class="detail-label">
                    <i class="fas fa-play"></i> Service Started
                </div>
                <div class="detail-value">
                    <?php echo date('M j, Y \a\t g:i A', strtotime($token['served_at'])); ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!empty($token['completed_at'])): ?>
            <div class="detail-row">
                <div class="detail-label">
                    <i class="fas fa-check"></i> Completed At
                </div>
                <div class="detail-value">
                    <?php echo date('M j, Y \a\t g:i A', strtotime($token['completed_at'])); ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Served By (if applicable) -->
            <?php if (!empty($token['served_by_name'])): ?>
            <div class="detail-row">
                <div class="detail-label">
                    <i class="fas fa-user-tie"></i> Served By
                </div>
                <div class="detail-value">
                    <?php echo htmlspecialchars($token['served_by_name']); ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Wait Time -->
            <div class="detail-row">
                <div class="detail-label">
                    <i class="fas fa-hourglass-half"></i> Wait Time
                </div>
                <div class="detail-value">
                    <?php 
                    if ($token['waiting_time'] > 0) {
                        echo $token['waiting_time'] . ' minutes';
                    } else if ($token['status'] != 'completed') {
                        $issued_time = strtotime($token['issued_at']);
                        $current_time = time();
                        $wait_minutes = floor(($current_time - $issued_time) / 60);
                        echo $wait_minutes . ' minutes (ongoing)';
                    } else {
                        echo 'Not recorded';
                    }
                    ?>
                </div>
            </div>

            <!-- Service Time (if completed) -->
            <?php if ($token['service_time'] > 0): ?>
            <div class="detail-row">
                <div class="detail-label">
                    <i class="fas fa-stopwatch"></i> Service Time
                </div>
                <div class="detail-value">
                    <?php echo $token['service_time']; ?> minutes
                </div>
            </div>
            <?php endif; ?>

            <!-- Notes (if any) -->
            <?php if (!empty($token['notes'])): ?>
            <div class="detail-row">
                <div class="detail-label">
                    <i class="fas fa-sticky-note"></i> Notes
                </div>
                <div class="detail-value">
                    <?php echo nl2br(htmlspecialchars($token['notes'])); ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Footer Information -->
            <div class="text-center mt-4 pt-3" style="border-top: 2px solid #eee;">
                <small class="text-muted">
                    Token ID: <?php echo $token['id']; ?> | 
                    Generated by <?php echo APP_NAME; ?> | 
                    <?php echo date('Y-m-d H:i:s'); ?>
                </small>
            </div>
        </div>
    </div>

    <!-- Print Button -->
    <button onclick="window.print()" class="btn btn-success print-btn">
        <i class="fas fa-print"></i> Print Token
    </button>

    <!-- Core JS Files -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
</body>
</html>
