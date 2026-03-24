<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../config/database.php';

// Check if we have the required parameters
if (!isset($_GET['service_id']) || !isset($_GET['service_name'])) {
    header('Location: service-selection.php');
    exit;
}

$service_id = (int)$_GET['service_id'];
$service_name = htmlspecialchars($_GET['service_name']);

// Get database connection
$pdo = getDatabaseConnection();

// Get hospital settings
$hospital_name = 'MyMediQ HMIS';
$hospital_display_name = null;
$hospital_logo = null;

try {
    $stmt = $pdo->prepare("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('hospital_name', 'hospital_display_name', 'hospital_logo')");
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($results as $row) {
        if ($row['setting_key'] === 'hospital_name') {
            $hospital_name = $row['setting_value'];
        } elseif ($row['setting_key'] === 'hospital_display_name') {
            $hospital_display_name = $row['setting_value'];
        } elseif ($row['setting_key'] === 'hospital_logo') {
            $hospital_logo = $row['setting_value'];
        }
    }
} catch (Exception $e) {
    // Continue with defaults if settings fail
}

// Verify service exists
try {
    $stmt = $pdo->prepare("SELECT id, name FROM queue_services WHERE id = ? AND status = 'active'");
    $stmt->execute([$service_id]);
    $service = $stmt->fetch();
    
    if (!$service) {
        header('Location: service-selection.php');
        exit;
    }
} catch (Exception $e) {
    header('Location: service-selection.php');
    exit;
}

// Get serving tokens (currently being served)
$serving_tokens = [];
try {
    $stmt = $pdo->prepare("
        SELECT qt.token_number, qt.counter_id, c.name as counter_name, qt.called_at
        FROM queue_tokens qt
        LEFT JOIN queue_counters c ON qt.counter_id = c.id
        WHERE qt.service_id = ? AND qt.status = 'serving'
        ORDER BY qt.called_at ASC
    ");
    $stmt->execute([$service_id]);
    $serving_tokens = $stmt->fetchAll();
} catch (Exception $e) {
    $serving_tokens = [];
}

// Get recently served tokens (completed in last 30 minutes)
$recently_served = [];
try {
    $stmt = $pdo->prepare("
        SELECT qt.token_number, qt.counter_id, c.name as counter_name, qt.completed_at
        FROM queue_tokens qt
        LEFT JOIN queue_counters c ON qt.counter_id = c.id
        WHERE qt.service_id = ? AND qt.status = 'completed' 
        AND qt.completed_at >= DATE_SUB(NOW(), INTERVAL 30 MINUTE)
        ORDER BY qt.completed_at DESC
        LIMIT 10
    ");
    $stmt->execute([$service_id]);
    $recently_served = $stmt->fetchAll();
} catch (Exception $e) {
    $recently_served = [];
}

// Get waiting tokens
$waiting_tokens = [];
try {
    $stmt = $pdo->prepare("
        SELECT qt.token_number, qt.issued_at
        FROM queue_tokens qt
        WHERE qt.service_id = ? AND qt.status = 'waiting'
        ORDER BY qt.id ASC
        LIMIT 20
    ");
    $stmt->execute([$service_id]);
    $waiting_tokens = $stmt->fetchAll();
} catch (Exception $e) {
    $waiting_tokens = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($service_name); ?> - Queue Display</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .header-section {
            background: white;
            border-bottom: 3px solid #0d6efd;
            padding: 15px 0;
            margin-bottom: 20px;
        }
        .hospital-logo {
            max-height: 60px;
            width: auto;
        }
        .hospital-name {
            color: #0d6efd;
            font-weight: bold;
            font-size: 1.8rem;
        }
        .current-time {
            color: #666;
            font-size: 1.1rem;
        }
        .service-title {
            color: #0d6efd;
            font-weight: bold;
            font-size: 2rem;
            text-align: center;
            margin-bottom: 30px;
        }
        .serving-section {
            background: #f8f9fa;
            border: 2px solid #28a745;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .serving-title {
            color: #28a745;
            font-weight: bold;
            font-size: 1.5rem;
            margin-bottom: 20px;
            text-align: center;
        }
        .token-display {
            background: white;
            border: 2px solid #28a745;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            text-align: center;
        }
        .token-number {
            font-size: 2rem;
            font-weight: bold;
            color: #28a745;
        }
        .counter-info {
            color: #666;
            font-size: 1.1rem;
        }
        .info-section {
            background: #f8f9fa;
            border: 2px solid #17a2b8;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .info-title {
            color: #17a2b8;
            font-weight: bold;
            font-size: 1.3rem;
            margin-bottom: 15px;
        }
        .token-list {
            background: white;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
        }
        .token-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }
        .token-item:last-child {
            border-bottom: none;
        }
        .waiting-tokens {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        .waiting-token {
            background: #fff3cd;
            border: 1px solid #ffc107;
            border-radius: 5px;
            padding: 8px 12px;
            font-weight: bold;
            color: #856404;
        }
        .back-button {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
        }
    </style>
</head>
<body>
    <!-- Back Button -->
    <a href="service-selection.php" class="btn btn-secondary back-button">
        <i class="fas fa-arrow-left"></i> Back to Services
    </a>

    <!-- Header Section -->
    <div class="header-section">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-md-2 text-center">
                    <?php if ($hospital_logo && file_exists("../assets/$hospital_logo")): ?>
                        <img src="../assets/<?php echo htmlspecialchars($hospital_logo); ?>" alt="Hospital Logo" class="hospital-logo">
                    <?php else: ?>
                        <img src="../assets/mymediqorg.png" alt="Hospital Logo" class="hospital-logo">
                    <?php endif; ?>
                </div>
                <div class="col-md-8 text-center">
                    <div class="hospital-name">
                        <?php echo htmlspecialchars($hospital_display_name ?: $hospital_name); ?>
                    </div>
                </div>
                <div class="col-md-2 text-center">
                    <div class="current-time" id="currentTime"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid">
        <!-- Service Title -->
        <div class="service-title">
            <i class="fas fa-medical"></i> <?php echo htmlspecialchars($service_name); ?>
        </div>

        <div class="row">
            <!-- Left Section: Currently Serving -->
            <div class="col-md-6">
                <div class="serving-section">
                    <div class="serving-title">
                        <i class="fas fa-user-check"></i> Currently Serving
                    </div>
                    
                    <?php if (empty($serving_tokens)): ?>
                        <div class="token-display">
                            <div class="token-number">---</div>
                            <div class="counter-info">No tokens being served</div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($serving_tokens as $token): ?>
                            <div class="token-display">
                                <div class="token-number"><?php echo htmlspecialchars($token['token_number']); ?></div>
                                <div class="counter-info">
                                    Counter: <?php echo htmlspecialchars($token['counter_name'] ?: $token['counter_id']); ?>
                                    <?php if ($token['called_at']): ?>
                                        <br><small>Called at: <?php echo date('H:i', strtotime($token['called_at'])); ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Section: Recently Served & Waiting -->
            <div class="col-md-6">
                <!-- Recently Served -->
                <div class="info-section">
                    <div class="info-title">
                        <i class="fas fa-check-circle"></i> Recently Served
                    </div>
                    <div class="token-list">
                        <?php if (empty($recently_served)): ?>
                            <div class="text-center text-muted">No recently served tokens</div>
                        <?php else: ?>
                            <?php foreach ($recently_served as $token): ?>
                                <div class="token-item">
                                    <span class="token-number" style="font-size: 1.2rem; color: #28a745;">
                                        <?php echo htmlspecialchars($token['token_number']); ?>
                                    </span>
                                    <span class="text-muted">
                                        <?php echo htmlspecialchars($token['counter_name'] ?: 'Counter ' . $token['counter_id']); ?>
                                        - <?php echo date('H:i', strtotime($token['completed_at'])); ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Waiting Tokens -->
                <div class="info-section">
                    <div class="info-title">
                        <i class="fas fa-clock"></i> Waiting Queue (<?php echo count($waiting_tokens); ?> tokens)
                    </div>
                    <div class="waiting-tokens">
                        <?php if (empty($waiting_tokens)): ?>
                            <div class="text-center text-muted w-100">No tokens waiting</div>
                        <?php else: ?>
                            <?php foreach ($waiting_tokens as $token): ?>
                                <div class="waiting-token">
                                    <?php echo htmlspecialchars($token['token_number']); ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Update time every second
        function updateTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('en-US', {
                hour12: true,
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            });
            document.getElementById('currentTime').textContent = timeString;
        }

        // Update time immediately and then every second
        updateTime();
        setInterval(updateTime, 1000);

        // Auto-refresh page every 30 seconds
        setTimeout(function() {
            window.location.reload();
        }, 30000);
    </script>
</body>
</html>
