<?php
// Public display screen - no authentication required
// Only load config and database - NOT initial.php which adds full layout
require_once '../config/config.php';
require_once '../config/database.php';
$pdo = getDatabaseConnection();

// Auto-refresh every 10 seconds
$refresh_interval = 10;

// Get all active services with current status
$services_stmt = $pdo->prepare("
    SELECT 
        s.id,
        s.name,
        s.description,
        s.token_prefix,
        COUNT(DISTINCT sc.id) as counter_count,
        COUNT(CASE WHEN qt.status = 'waiting' THEN 1 END) as waiting_count,
        COUNT(CASE WHEN qt.status = 'serving' THEN 1 END) as serving_count,
        COUNT(CASE WHEN qt.status = 'completed' THEN 1 END) as completed_today,
        AVG(CASE WHEN qt.status = 'completed' AND qt.service_time IS NOT NULL THEN qt.service_time END) as avg_service_time
    FROM queue_services s
    LEFT JOIN service_counters sc ON s.id = sc.service_id AND sc.is_active = 1
    LEFT JOIN queue_tokens qt ON s.id = qt.service_id AND DATE(qt.issued_at) = CURDATE()
    WHERE s.status = 'active'
    GROUP BY s.id, s.name, s.description, s.token_prefix
    ORDER BY s.name
");
$services_stmt->execute();
$services = $services_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get currently serving tokens across all services
$serving_stmt = $pdo->prepare("
    SELECT 
        qt.id,
        s.token_prefix,
        qt.token_number,
        qt.called_at,
        qt.priority,
        s.name as service_name,
        sc.counter_name,
        sc.location as counter_location,
        TIMESTAMPDIFF(MINUTE, qt.called_at, NOW()) as serving_duration
    FROM queue_tokens qt
    JOIN queue_services s ON qt.service_id = s.id
    JOIN service_counters sc ON qt.counter_id = sc.id
    WHERE qt.status = 'serving' 
    AND DATE(qt.issued_at) = CURDATE()
    ORDER BY qt.called_at ASC
");
$serving_stmt->execute();
$serving_tokens = $serving_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get last 5 completed tokens (recently called)
$recent_stmt = $pdo->prepare("
    SELECT 
        qt.id,
        s.token_prefix,
        qt.token_number,
        qt.called_at,
        qt.completed_at,
        qt.priority,
        qt.service_time,
        s.name as service_name,
        sc.counter_name,
        sc.location as counter_location
    FROM queue_tokens qt
    JOIN queue_services s ON qt.service_id = s.id
    JOIN service_counters sc ON qt.counter_id = sc.id
    WHERE qt.status = 'completed' 
    AND DATE(qt.issued_at) = CURDATE()
    AND qt.completed_at IS NOT NULL
    ORDER BY qt.completed_at DESC
    LIMIT 5
");
$recent_stmt->execute();
$recent_tokens = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get overall statistics for today
$stats_stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_tokens,
        COUNT(CASE WHEN status = 'waiting' THEN 1 END) as total_waiting,
        COUNT(CASE WHEN status = 'serving' THEN 1 END) as total_serving,
        COUNT(CASE WHEN status = 'completed' THEN 1 END) as total_completed,
        COUNT(CASE WHEN status = 'no_show' THEN 1 END) as total_no_show,
        AVG(CASE WHEN status = 'completed' AND waiting_time IS NOT NULL THEN waiting_time END) as avg_waiting_time,
        AVG(CASE WHEN status = 'completed' AND service_time IS NOT NULL THEN service_time END) as avg_service_time
    FROM queue_tokens 
    WHERE DATE(issued_at) = CURDATE()
");
$stats_stmt->execute();
$overall_stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// Get next few tokens in queue for each service
$next_tokens_stmt = $pdo->prepare("
    SELECT 
        qt.id,
        s.token_prefix,
        qt.token_number,
        qt.issued_at,
        qt.priority,
        s.name as service_name,
        s.id as service_id,
        TIMESTAMPDIFF(MINUTE, qt.issued_at, NOW()) as waiting_duration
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
");
$next_tokens_stmt->execute();
$next_tokens = $next_tokens_stmt->fetchAll(PDO::FETCH_ASSOC);

// Group next tokens by service
$next_by_service = [];
foreach ($next_tokens as $token) {
    $next_by_service[$token['service_id']][] = $token;
}

$pageTitle = "Queue Display Screen";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <meta http-equiv="refresh" content="<?php echo $refresh_interval; ?>">
</head>

<style>
    body {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        margin: 0;
        padding: 0;
        overflow-x: hidden;
    }
    
    .display-container {
        min-height: 100vh;
        padding: 20px;
    }
    
    .hospital-header {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(20px);
        border-radius: 20px;
        padding: 20px;
        margin-bottom: 30px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        text-align: center;
    }
    
    .hospital-logo {
        font-size: 3rem;
        color: #667eea;
        margin-bottom: 10px;
    }
    
    .display-card {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(20px);
        border-radius: 15px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.2);
    }
    
    .serving-token {
        background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        color: white;
        border-radius: 15px;
        padding: 25px;
        margin-bottom: 15px;
        box-shadow: 0 8px 25px rgba(40, 167, 69, 0.3);
        animation: pulse-glow 2s infinite;
    }
    
    .serving-token .token-number {
        font-size: 3rem;
        font-weight: bold;
        text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
    }
    
    .service-status {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        border-radius: 10px;
        padding: 15px;
        margin-bottom: 15px;
        border-left: 5px solid #667eea;
    }
    
    .token-display {
        display: inline-block;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 8px 15px;
        border-radius: 25px;
        font-weight: bold;
        margin: 2px;
        box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
    }
    
    .priority-emergency {
        background: linear-gradient(135deg, #dc3545 0%, #c82333 100%) !important;
        animation: flash 1s infinite;
    }
    
    .priority-urgent {
        background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%) !important;
    }
    
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 15px;
        margin-bottom: 20px;
    }
    
    .stat-item {
        text-align: center;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 10px;
        padding: 15px;
        backdrop-filter: blur(10px);
    }
    
    .stat-number {
        font-size: 2.5rem;
        font-weight: bold;
        color: #667eea;
        display: block;
    }
    
    .stat-label {
        font-size: 0.9rem;
        color: #6c757d;
        text-transform: uppercase;
    }
    
    .counter-info {
        background: rgba(102, 126, 234, 0.1);
        border-radius: 8px;
        padding: 10px;
        margin-top: 10px;
        border-left: 4px solid #667eea;
    }
    
    .time-info {
        font-size: 0.9rem;
        color: #6c757d;
        margin-top: 5px;
    }
    
    .auto-refresh {
        position: fixed;
        top: 20px;
        right: 20px;
        background: rgba(255, 255, 255, 0.9);
        border-radius: 20px;
        padding: 10px 15px;
        font-size: 0.8rem;
        color: #667eea;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    }
    
    .queue-progress {
        background: #e9ecef;
        border-radius: 10px;
        height: 8px;
        margin: 10px 0;
        overflow: hidden;
    }
    
    .queue-progress-bar {
        background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        height: 100%;
        border-radius: 10px;
        transition: width 0.5s ease;
    }
    
    @keyframes pulse-glow {
        0%, 100% { box-shadow: 0 8px 25px rgba(40, 167, 69, 0.3); }
        50% { box-shadow: 0 12px 35px rgba(40, 167, 69, 0.5); }
    }
    
    @keyframes flash {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.7; }
    }
    
    .no-data {
        text-align: center;
        color: #6c757d;
        font-style: italic;
        padding: 20px;
    }
    
    .refresh-indicator {
        display: inline-block;
        animation: spin 2s linear infinite;
    }
    
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
</style>

<body>
    <div class="display-container">
        <!-- Auto Refresh Indicator -->
        <div class="auto-refresh">
            <i class="fas fa-sync-alt refresh-indicator"></i> Auto-refresh in <span id="countdown"><?php echo $refresh_interval; ?></span>s
        </div>

        <!-- Hospital Header -->
        <div class="hospital-header">
            <div class="hospital-logo">
                <i class="fas fa-hospital"></i>
            </div>
            <h1 class="mb-2">🏥 MyMediQ Hospital</h1>
            <h4 class="text-muted">Queue Management System</h4>
            <p class="mb-0">
                <i class="fas fa-calendar-day"></i> <?php echo date('l, F j, Y'); ?> | 
                <i class="fas fa-clock"></i> <span id="current-time"><?php echo date('g:i:s A'); ?></span>
            </p>
        </div>

        <div class="row">
            <!-- Currently Serving Tokens -->
            <div class="col-lg-8">
                <div class="display-card">
                    <h2 class="mb-4">
                        <i class="fas fa-bullhorn text-success"></i> Currently Serving
                    </h2>
                    
                    <?php if (!empty($serving_tokens)): ?>
                        <div class="row">
                            <?php foreach ($serving_tokens as $token): ?>
                                <div class="col-md-6">
                                    <div class="serving-token">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <div class="token-number">
                                                    <?php echo htmlspecialchars($token['token_prefix'] . $token['token_number']); ?>
                                                </div>
                                                <h5 class="mb-1"><?php echo htmlspecialchars($token['service_name']); ?></h5>
                                                <div class="counter-info text-white">
                                                    <strong><?php echo htmlspecialchars($token['counter_name']); ?></strong>
                                                    <?php if ($token['counter_location']): ?>
                                                        <br><small><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($token['counter_location']); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <div class="text-end">
                                                <span class="badge bg-light text-dark p-2">
                                                    <?php echo ucfirst($token['priority']); ?> Priority
                                                </span>
                                                <div class="time-info text-white-50 mt-2">
                                                    <i class="fas fa-clock"></i> 
                                                    Serving for <?php echo $token['serving_duration']; ?> min
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="no-data">
                            <i class="fas fa-clock fa-3x mb-3"></i>
                            <h4>No tokens currently being served</h4>
                            <p>Please wait for the next announcement</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Services Queue Status -->
                <div class="display-card">
                    <h2 class="mb-4">
                        <i class="fas fa-list text-primary"></i> Service Queue Status
                    </h2>
                    
                    <?php foreach ($services as $service): ?>
                        <div class="service-status">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="mb-1"><?php echo htmlspecialchars($service['name']); ?></h5>
                                    <small class="text-muted"><?php echo htmlspecialchars($service['description'] ?? ''); ?></small>
                                </div>
                                <div class="text-end">
                                    <div class="stats-grid" style="grid-template-columns: repeat(3, 1fr); gap: 10px;">
                                        <div class="text-center">
                                            <span class="stat-number text-warning" style="font-size: 1.5rem;"><?php echo $service['waiting_count']; ?></span>
                                            <div class="stat-label">Waiting</div>
                                        </div>
                                        <div class="text-center">
                                            <span class="stat-number text-success" style="font-size: 1.5rem;"><?php echo $service['serving_count']; ?></span>
                                            <div class="stat-label">Serving</div>
                                        </div>
                                        <div class="text-center">
                                            <span class="stat-number text-info" style="font-size: 1.5rem;"><?php echo $service['completed_today']; ?></span>
                                            <div class="stat-label">Completed</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Queue Progress Bar -->
                            <?php 
                            $total_tokens = $service['waiting_count'] + $service['serving_count'] + $service['completed_today'];
                            $completion_rate = $total_tokens > 0 ? ($service['completed_today'] / $total_tokens) * 100 : 0;
                            ?>
                            <div class="queue-progress">
                                <div class="queue-progress-bar" style="width: <?php echo $completion_rate; ?>%"></div>
                            </div>
                            <small class="text-muted">
                                Progress: <?php echo number_format($completion_rate, 1); ?>% completed today
                                <?php if ($service['avg_service_time']): ?>
                                    | Avg. service time: <?php echo number_format($service['avg_service_time'], 1); ?> min
                                <?php endif; ?>
                            </small>
                            
                            <!-- Next tokens for this service -->
                            <?php if (isset($next_by_service[$service['id']]) && !empty($next_by_service[$service['id']])): ?>
                                <div class="mt-2">
                                    <small class="text-muted">Next in queue: </small>
                                    <?php 
                                    $next_tokens_display = array_slice($next_by_service[$service['id']], 0, 5);
                                    foreach ($next_tokens_display as $next_token): 
                                    ?>
                                        <span class="token-display <?php 
                                            echo $next_token['priority'] == 'emergency' ? 'priority-emergency' : 
                                                ($next_token['priority'] == 'urgent' ? 'priority-urgent' : ''); 
                                        ?>">
                                            <?php echo htmlspecialchars($next_token['token_prefix'] . $next_token['token_number']); ?>
                                        </span>
                                    <?php endforeach; ?>
                                    <?php if (count($next_by_service[$service['id']]) > 5): ?>
                                        <span class="token-display">+<?php echo count($next_by_service[$service['id']]) - 5; ?> more</span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Statistics and Recent Activity -->
            <div class="col-lg-4">
                <!-- Overall Statistics -->
                <div class="display-card">
                    <h3 class="mb-3">
                        <i class="fas fa-chart-bar text-info"></i> Today's Statistics
                    </h3>
                    
                    <div class="stats-grid">
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $overall_stats['total_tokens'] ?? 0; ?></span>
                            <div class="stat-label">Total Tokens</div>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number text-warning"><?php echo $overall_stats['total_waiting'] ?? 0; ?></span>
                            <div class="stat-label">Waiting</div>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number text-success"><?php echo $overall_stats['total_serving'] ?? 0; ?></span>
                            <div class="stat-label">Serving</div>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number text-info"><?php echo $overall_stats['total_completed'] ?? 0; ?></span>
                            <div class="stat-label">Completed</div>
                        </div>
                    </div>
                    
                    <?php if ($overall_stats['avg_waiting_time'] || $overall_stats['avg_service_time']): ?>
                        <div class="mt-3 p-3" style="background: rgba(102, 126, 234, 0.1); border-radius: 8px;">
                            <?php if ($overall_stats['avg_waiting_time']): ?>
                                <div class="d-flex justify-content-between">
                                    <span>Avg. Waiting Time:</span>
                                    <strong><?php echo number_format($overall_stats['avg_waiting_time'], 1); ?> min</strong>
                                </div>
                            <?php endif; ?>
                            <?php if ($overall_stats['avg_service_time']): ?>
                                <div class="d-flex justify-content-between">
                                    <span>Avg. Service Time:</span>
                                    <strong><?php echo number_format($overall_stats['avg_service_time'], 1); ?> min</strong>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Recently Completed -->
                <div class="display-card">
                    <h3 class="mb-3">
                        <i class="fas fa-history text-success"></i> Recently Completed
                    </h3>
                    
                    <?php if (!empty($recent_tokens)): ?>
                        <?php foreach ($recent_tokens as $token): ?>
                            <div class="d-flex justify-content-between align-items-center mb-3 p-2" 
                                 style="background: rgba(40, 167, 69, 0.1); border-radius: 8px; border-left: 4px solid #28a745;">
                                <div>
                                    <strong class="text-success">
                                        <?php echo htmlspecialchars($token['token_prefix'] . $token['token_number']); ?>
                                    </strong>
                                    <div class="small text-muted"><?php echo htmlspecialchars($token['service_name']); ?></div>
                                    <div class="small text-muted">
                                        <?php echo htmlspecialchars($token['counter_name']); ?>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="small text-muted">
                                        <?php echo date('g:i A', strtotime($token['completed_at'])); ?>
                                    </div>
                                    <?php if ($token['service_time']): ?>
                                        <div class="small text-success">
                                            <?php echo $token['service_time']; ?> min
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-data">
                            <i class="fas fa-clock"></i>
                            <p>No completed tokens yet today</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Emergency Notice -->
                <div class="display-card" style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); color: white;">
                    <h4 class="mb-3">
                        <i class="fas fa-exclamation-triangle"></i> Important Notice
                    </h4>
                    <p class="mb-2">• Emergency cases have priority</p>
                    <p class="mb-2">• Please maintain social distancing</p>
                    <p class="mb-2">• Listen for your token announcement</p>
                    <p class="mb-0">• Follow hospital safety protocols</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Auto-refresh and real-time updates -->
    <script>
        // Auto-refresh countdown
        let countdown = <?php echo $refresh_interval; ?>;
        const countdownElement = document.getElementById('countdown');
        
        const countdownInterval = setInterval(() => {
            countdown--;
            countdownElement.textContent = countdown;
            
            if (countdown <= 0) {
                location.reload();
            }
        }, 1000);
        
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
        
        // Add some dynamic effects
        document.addEventListener('DOMContentLoaded', function() {
            // Animate serving tokens
            const servingTokens = document.querySelectorAll('.serving-token');
            servingTokens.forEach((token, index) => {
                setTimeout(() => {
                    token.style.transform = 'scale(1.02)';
                    setTimeout(() => {
                        token.style.transform = 'scale(1)';
                    }, 500);
                }, index * 200);
            });
        });
        
        // Handle visibility change (pause/resume when tab is not visible)
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                clearInterval(countdownInterval);
            } else {
                location.reload(); // Refresh when coming back to tab
            }
        });
    </script>
</body>
</html>
