<?php
// Public mobile display - no authentication required
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Get database connection
$pdo = getDatabaseConnection();

// Get currently serving tokens
$serving_stmt = $pdo->prepare("
    SELECT 
        s.token_prefix,
        qt.token_number,
        qt.priority,
        s.name as service_name,
        sc.counter_name
    FROM queue_tokens qt
    JOIN queue_services s ON qt.service_id = s.id
    JOIN service_counters sc ON qt.counter_id = sc.id
    WHERE qt.status = 'serving' 
    AND DATE(qt.issued_at) = CURDATE()
    ORDER BY qt.called_at ASC
");
$serving_stmt->execute();
$serving_tokens = $serving_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get waiting count per service
$waiting_stmt = $pdo->prepare("
    SELECT 
        s.name as service_name,
        s.token_prefix,
        COUNT(qt.id) as waiting_count
    FROM queue_services s
    LEFT JOIN queue_tokens qt ON s.id = qt.service_id 
        AND qt.status = 'waiting' 
        AND DATE(qt.issued_at) = CURDATE()
    WHERE s.status = 'active'
    GROUP BY s.id, s.name, s.token_prefix
    ORDER BY s.name
");
$waiting_stmt->execute();
$waiting_services = $waiting_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Queue Status - MyMediQ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <meta http-equiv="refresh" content="10">
    
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Arial', sans-serif;
        }
        
        .mobile-container {
            padding: 15px;
        }
        
        .header-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            margin-bottom: 20px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }
        
        .serving-card {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 8px 25px rgba(40, 167, 69, 0.3);
        }
        
        .token-number {
            font-size: 3rem;
            font-weight: bold;
            text-align: center;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }
        
        .service-name {
            font-size: 1.2rem;
            text-align: center;
            margin-bottom: 10px;
        }
        
        .counter-name {
            text-align: center;
            opacity: 0.9;
        }
        
        .waiting-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 15px;
            margin-bottom: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        
        .waiting-count {
            font-size: 2rem;
            font-weight: bold;
            color: #667eea;
        }
        
        .no-serving {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 40px 20px;
            text-align: center;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        
        .priority-emergency {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%) !important;
            animation: flash 1s infinite;
        }
        
        .priority-urgent {
            background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%) !important;
        }
        
        @keyframes flash {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.8; }
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.02); }
        }
        
        .serving-card {
            animation: pulse 2s infinite;
        }
        
        .refresh-badge {
            position: fixed;
            top: 10px;
            right: 10px;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 20px;
            padding: 5px 10px;
            font-size: 0.8rem;
            color: #667eea;
            z-index: 1000;
        }
        
        .emergency-alert {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            color: white;
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            margin-top: 20px;
            animation: flash 3s infinite;
        }
    </style>
</head>

<body>
    <div class="mobile-container">
        <!-- Refresh Indicator -->
        <div class="refresh-badge">
            <i class="fas fa-sync-alt"></i> Auto-refresh
        </div>

        <!-- Header -->
        <div class="header-card">
            <h2 class="mb-3">
                <i class="fas fa-hospital text-primary"></i> MyMediQ Hospital
            </h2>
            <h5 class="text-muted mb-2">Queue Status</h5>
            <p class="mb-0">
                <i class="fas fa-clock"></i> <span id="current-time"><?php echo date('g:i A'); ?></span> | 
                <?php echo date('M j, Y'); ?>
            </p>
        </div>

        <!-- Currently Serving -->
        <h4 class="text-white mb-3">
            <i class="fas fa-bullhorn"></i> Now Serving
        </h4>
        
        <?php if (!empty($serving_tokens)): ?>
            <?php foreach ($serving_tokens as $token): ?>
                <div class="serving-card <?php 
                    echo $token['priority'] == 'emergency' ? 'priority-emergency' : 
                        ($token['priority'] == 'urgent' ? 'priority-urgent' : ''); 
                ?>">
                    <div class="token-number">
                        <?php echo htmlspecialchars($token['token_prefix'] . $token['token_number']); ?>
                    </div>
                    <div class="service-name">
                        <?php echo htmlspecialchars($token['service_name']); ?>
                    </div>
                    <div class="counter-name">
                        <i class="fas fa-desktop"></i> <?php echo htmlspecialchars($token['counter_name']); ?>
                    </div>
                    <?php if ($token['priority'] != 'normal'): ?>
                        <div class="text-center mt-2">
                            <span class="badge bg-light text-dark">
                                <?php echo ucfirst($token['priority']); ?> Priority
                            </span>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="no-serving">
                <i class="fas fa-clock fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No tokens currently being served</h5>
                <p class="text-muted mb-0">Please wait for the next announcement</p>
            </div>
        <?php endif; ?>

        <!-- Waiting Queue -->
        <h4 class="text-white mb-3 mt-4">
            <i class="fas fa-list"></i> Waiting Queue
        </h4>
        
        <?php if (!empty($waiting_services)): ?>
            <div class="row">
                <?php foreach ($waiting_services as $service): ?>
                    <div class="col-6 mb-3">
                        <div class="waiting-card text-center">
                            <div class="waiting-count">
                                <?php echo $service['waiting_count']; ?>
                            </div>
                            <h6 class="mb-1"><?php echo htmlspecialchars($service['service_name']); ?></h6>
                            <small class="text-muted">
                                <?php echo $service['waiting_count'] == 1 ? 'token waiting' : 'tokens waiting'; ?>
                            </small>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="waiting-card text-center">
                <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                <h5>No tokens waiting</h5>
                <p class="text-muted mb-0">All queues are clear</p>
            </div>
        <?php endif; ?>

        <!-- Emergency Notice -->
        <div class="emergency-alert">
            <strong><i class="fas fa-exclamation-triangle"></i> Important</strong><br>
            Emergency cases have priority • Listen for your token number
        </div>
    </div>

    <script>
        // Real-time clock
        function updateClock() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('en-US', {
                hour: 'numeric',
                minute: '2-digit',
                hour12: true
            });
            document.getElementById('current-time').textContent = timeString;
        }
        
        // Update clock every minute
        setInterval(updateClock, 60000);
        
        // Add loading animation
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.serving-card, .waiting-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    card.style.transition = 'all 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
</body>
</html>
