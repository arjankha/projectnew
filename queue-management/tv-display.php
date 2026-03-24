<?php
// Public TV display - no authentication required
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Get database connection
$pdo = getDatabaseConnection();

// Auto-refresh every 5 seconds for TV display
$refresh_interval = 5;

// Get currently serving tokens
$serving_stmt = $pdo->prepare("
    SELECT 
        qt.id,
        s.token_prefix,
        qt.token_number,
        qt.called_at,
        qt.priority,
        s.name as service_name,
        sc.counter_name,
        sc.location as counter_location
    FROM queue_tokens qt
    JOIN queue_services s ON qt.service_id = s.id
    JOIN service_counters sc ON qt.counter_id = sc.id
    WHERE qt.status = 'serving' 
    AND DATE(qt.issued_at) = CURDATE()
    ORDER BY qt.called_at ASC
");
$serving_stmt->execute();
$serving_tokens = $serving_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get last 10 called tokens
$recent_stmt = $pdo->prepare("
    SELECT 
        qt.id,
        s.token_prefix,
        qt.token_number,
        qt.called_at,
        qt.completed_at,
        qt.priority,
        s.name as service_name,
        sc.counter_name
    FROM queue_tokens qt
    JOIN queue_services s ON qt.service_id = s.id
    JOIN service_counters sc ON qt.counter_id = sc.id
    WHERE (qt.status = 'completed' OR qt.status = 'serving') 
    AND DATE(qt.issued_at) = CURDATE()
    AND qt.called_at IS NOT NULL
    ORDER BY qt.called_at DESC
    LIMIT 10
");
$recent_stmt->execute();
$recent_tokens = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get next few tokens for each service
$next_stmt = $pdo->prepare("
    SELECT 
        qt.id,
        s.token_prefix,
        qt.token_number,
        qt.priority,
        s.name as service_name,
        s.id as service_id
    FROM queue_tokens qt
    JOIN queue_services s ON qt.service_id = s.id
    WHERE qt.status = 'waiting' 
    AND DATE(qt.issued_at) = CURDATE()
    ORDER BY s.name, 
             CASE qt.priority 
                WHEN 'emergency' THEN 1 
                WHEN 'urgent' THEN 2 
                ELSE 3 
             END,
             qt.issued_at ASC
    LIMIT 20
");
$next_stmt->execute();
$next_tokens = $next_stmt->fetchAll(PDO::FETCH_ASSOC);

// Group by service
$next_by_service = [];
foreach ($next_tokens as $token) {
    $next_by_service[$token['service_name']][] = $token;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Queue Display - MyMediQ Hospital</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <meta http-equiv="refresh" content="<?php echo $refresh_interval; ?>">
    
    <style>
        body {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 0;
            overflow: hidden;
        }
        
        .tv-container {
            height: 100vh;
            padding: 20px;
            color: white;
        }
        
        .header {
            text-align: center;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 20px;
            border: 2px solid rgba(255, 255, 255, 0.2);
        }
        
        .hospital-title {
            font-size: 4rem;
            font-weight: bold;
            text-shadow: 2px 2px 8px rgba(0, 0, 0, 0.5);
            margin-bottom: 10px;
        }
        
        .datetime {
            font-size: 1.5rem;
            opacity: 0.9;
        }
        
        .serving-section {
            background: rgba(40, 167, 69, 0.9);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }
        
        .serving-title {
            font-size: 3rem;
            text-align: center;
            margin-bottom: 30px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }
        
        .serving-token {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 15px;
            backdrop-filter: blur(10px);
            border: 2px solid rgba(255, 255, 255, 0.3);
        }
        
        .token-number {
            font-size: 5rem;
            font-weight: bold;
            text-shadow: 3px 3px 6px rgba(0, 0, 0, 0.4);
            text-align: center;
        }
        
        .service-name {
            font-size: 2rem;
            text-align: center;
            margin-bottom: 10px;
        }
        
        .counter-name {
            font-size: 1.5rem;
            text-align: center;
            opacity: 0.9;
        }
        
        .recent-section {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 20px;
            backdrop-filter: blur(20px);
            border: 2px solid rgba(255, 255, 255, 0.2);
        }
        
        .recent-title {
            font-size: 2rem;
            text-align: center;
            margin-bottom: 20px;
        }
        
        .recent-token {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .recent-token-number {
            font-size: 1.8rem;
            font-weight: bold;
        }
        
        .queue-section {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 20px;
            backdrop-filter: blur(20px);
            border: 2px solid rgba(255, 255, 255, 0.2);
        }
        
        .queue-title {
            font-size: 2rem;
            text-align: center;
            margin-bottom: 20px;
        }
        
        .service-queue {
            margin-bottom: 20px;
        }
        
        .service-queue-title {
            font-size: 1.5rem;
            margin-bottom: 10px;
            color: #ffd700;
        }
        
        .queue-tokens {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .queue-token {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 25px;
            padding: 8px 15px;
            font-weight: bold;
            font-size: 1.2rem;
        }
        
        .priority-emergency {
            background: rgba(220, 53, 69, 0.8) !important;
            animation: flash 1s infinite;
        }
        
        .priority-urgent {
            background: rgba(255, 193, 7, 0.8) !important;
        }
        
        .no-serving {
            text-align: center;
            padding: 50px;
            font-size: 2rem;
            opacity: 0.7;
        }
        
        @keyframes flash {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.6; }
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
        
        .serving-token {
            animation: pulse 2s infinite;
        }
        
        .refresh-indicator {
            position: fixed;
            top: 20px;
            right: 20px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            padding: 10px 15px;
            font-size: 1rem;
            backdrop-filter: blur(10px);
        }
        
        .emergency-notice {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            border-radius: 15px;
            padding: 15px;
            margin-top: 20px;
            text-align: center;
            font-size: 1.2rem;
            animation: flash 3s infinite;
        }
    </style>
</head>

<body>
    <div class="tv-container">
        <!-- Refresh Indicator -->
        <div class="refresh-indicator">
            <i class="fas fa-sync-alt"></i> Auto-refresh: <?php echo $refresh_interval; ?>s
        </div>

        <!-- Hospital Header -->
        <div class="header">
            <div class="hospital-title">
                🏥 MyMediQ Hospital
            </div>
            <div class="subtitle" style="font-size: 2rem; margin-bottom: 15px;">
                Queue Management System
            </div>
            <div class="datetime">
                <i class="fas fa-calendar-day"></i> <?php echo date('l, F j, Y'); ?> | 
                <i class="fas fa-clock"></i> <span id="current-time"><?php echo date('g:i:s A'); ?></span>
            </div>
        </div>

        <div class="row h-75">
            <!-- Currently Serving - Left Side -->
            <div class="col-7">
                <div class="serving-section h-100">
                    <div class="serving-title">
                        <i class="fas fa-bullhorn"></i> NOW SERVING
                    </div>
                    
                    <?php if (!empty($serving_tokens)): ?>
                        <div class="row">
                            <?php foreach ($serving_tokens as $index => $token): ?>
                                <div class="col-<?php echo count($serving_tokens) == 1 ? '12' : '6'; ?>">
                                    <div class="serving-token">
                                        <div class="token-number">
                                            <?php echo htmlspecialchars($token['token_prefix'] . $token['token_number']); ?>
                                        </div>
                                        <div class="service-name">
                                            <?php echo htmlspecialchars($token['service_name']); ?>
                                        </div>
                                        <div class="counter-name">
                                            <i class="fas fa-desktop"></i> <?php echo htmlspecialchars($token['counter_name']); ?>
                                            <?php if ($token['counter_location']): ?>
                                                <br><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($token['counter_location']); ?>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($token['priority'] == 'emergency'): ?>
                                            <div class="text-center mt-3">
                                                <span class="badge bg-danger p-2 fs-5 priority-emergency">
                                                    <i class="fas fa-exclamation-triangle"></i> EMERGENCY
                                                </span>
                                            </div>
                                        <?php elseif ($token['priority'] == 'urgent'): ?>
                                            <div class="text-center mt-3">
                                                <span class="badge bg-warning p-2 fs-5">
                                                    <i class="fas fa-clock"></i> URGENT
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="no-serving">
                            <i class="fas fa-clock fa-5x mb-4"></i>
                            <br>
                            Please wait for the next announcement
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Calls and Queue - Right Side -->
            <div class="col-5">
                <!-- Recent Calls -->
                <div class="recent-section mb-3" style="height: 50%;">
                    <div class="recent-title">
                        <i class="fas fa-history"></i> Recently Called
                    </div>
                    
                    <div style="height: calc(100% - 60px); overflow-y: auto;">
                        <?php if (!empty($recent_tokens)): ?>
                            <?php foreach ($recent_tokens as $token): ?>
                                <div class="recent-token">
                                    <div>
                                        <span class="recent-token-number"><?php echo htmlspecialchars($token['token_prefix'] . $token['token_number']); ?></span>
                                        <div style="font-size: 1rem; opacity: 0.8;">
                                            <?php echo htmlspecialchars($token['service_name']); ?>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <div><?php echo htmlspecialchars($token['counter_name']); ?></div>
                                        <small><?php echo date('g:i A', strtotime($token['called_at'])); ?></small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-clock fa-2x"></i>
                                <p class="mt-2">No tokens called yet</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Upcoming Queue -->
                <div class="queue-section" style="height: 48%;">
                    <div class="queue-title">
                        <i class="fas fa-list"></i> Next in Queue
                    </div>
                    
                    <div style="height: calc(100% - 60px); overflow-y: auto;">
                        <?php if (!empty($next_by_service)): ?>
                            <?php foreach ($next_by_service as $service_name => $tokens): ?>
                                <div class="service-queue">
                                    <div class="service-queue-title">
                                        <?php echo htmlspecialchars($service_name); ?>
                                    </div>
                                    <div class="queue-tokens">
                                        <?php 
                                        $display_tokens = array_slice($tokens, 0, 5);
                                        foreach ($display_tokens as $token): 
                                        ?>
                                            <span class="queue-token <?php 
                                                echo $token['priority'] == 'emergency' ? 'priority-emergency' : 
                                                    ($token['priority'] == 'urgent' ? 'priority-urgent' : ''); 
                                            ?>">
                                                <?php echo htmlspecialchars($token['token_prefix'] . $token['token_number']); ?>
                                            </span>
                                        <?php endforeach; ?>
                                        <?php if (count($tokens) > 5): ?>
                                            <span class="queue-token" style="opacity: 0.7;">
                                                +<?php echo count($tokens) - 5; ?> more
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-check-circle fa-2x"></i>
                                <p class="mt-2">No tokens in queue</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Emergency Notice -->
        <div class="emergency-notice">
            <strong><i class="fas fa-exclamation-triangle"></i> IMPORTANT:</strong>
            Please listen carefully for your token number | Emergency cases have priority | Maintain social distance
        </div>
    </div>

    <script>
        // Real-time clock
        function updateClock() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('en-US', {
                hour: 'numeric',
                minute: '2-digit',
                second: '2-digit',
                hour12: true
            });
            document.getElementById('current-time').textContent = timeString;
        }
        
        // Update clock every second
        setInterval(updateClock, 1000);
        
        // Add entrance animations
        document.addEventListener('DOMContentLoaded', function() {
            const servingTokens = document.querySelectorAll('.serving-token');
            servingTokens.forEach((token, index) => {
                token.style.opacity = '0';
                token.style.transform = 'translateY(50px)';
                setTimeout(() => {
                    token.style.transition = 'all 0.8s ease';
                    token.style.opacity = '1';
                    token.style.transform = 'translateY(0)';
                }, index * 300);
            });
        });
    </script>
</body>
</html>
