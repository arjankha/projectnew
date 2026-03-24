<?php
/**
 * System Monitor Dashboard for Hospital Management System
 * Real-time monitoring of system performance and health
 */

// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../includes/initial.php';

// Check admin access
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../auth/login.php');
    exit;
}

$pageTitle = "System Monitor";

// Get system statistics
$performance_stats = PerformanceMonitor::getStats();
$system_health = PerformanceMonitor::checkSystemHealth();
$db_stats = DatabasePool::getStats();

// Get Redis stats if available
$redis_stats = ['connected' => false];
if (class_exists('RedisCache')) {
    $redis_stats = RedisCache::getStats();
}

// Handle AJAX requests for real-time updates
if (isset($_GET['ajax']) && $_GET['ajax'] === 'stats') {
    header('Content-Type: application/json');
    echo json_encode([
        'performance' => $performance_stats,
        'health' => $system_health,
        'database' => $db_stats,
        'redis' => $redis_stats,
        'timestamp' => date('H:i:s')
    ]);
    exit;
}

// Handle optimization actions
if (isset($_POST['action'])) {
    switch ($_POST['action']) {
        case 'optimize':
            PerformanceMonitor::optimizePerformance();
            $success_message = "System optimization completed successfully.";
            break;
        case 'clear_cache':
            if (class_exists('RedisCache')) {
                RedisCache::invalidateCache('*');
                $success_message = "Cache cleared successfully.";
            }
            break;
        case 'optimize_db':
            if (DatabasePool::optimizeDatabase()) {
                $success_message = "Database optimization completed successfully.";
            } else {
                $error_message = "Database optimization failed.";
            }
            break;
    }
}
?>

<style>
    .stat-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 15px;
        padding: 20px;
        margin-bottom: 20px;
    }
    .health-good { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
    .health-warning { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
    .health-critical { background: linear-gradient(135deg, #ff416c 0%, #ff4b2b 100%); }
    .metric-value { font-size: 2rem; font-weight: bold; }
    .metric-label { font-size: 0.9rem; opacity: 0.9; }
    .chart-container { height: 300px; margin: 20px 0; }
    .real-time-indicator { 
        display: inline-block; 
        width: 10px; 
        height: 10px; 
        background: #4CAF50; 
        border-radius: 50%; 
        animation: pulse 2s infinite; 
    }
    @keyframes pulse {
        0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(76, 175, 80, 0.7); }
        70% { transform: scale(1); box-shadow: 0 0 0 10px rgba(76, 175, 80, 0); }
        100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(76, 175, 80, 0); }
    }
</style>

<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-tachometer-alt me-2"></i>System Monitor
            <span class="real-time-indicator ms-2"></span>
        </h3>
        <h6 class="op-7 mb-2">Real-time system performance monitoring</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <button class="btn btn-primary me-2" onclick="optimizeSystem()">
            <i class="fas fa-cog me-2"></i>Optimize System
        </button>
        <button class="btn btn-warning me-2" onclick="clearCache()">
            <i class="fas fa-broom me-2"></i>Clear Cache
        </button>
        <button class="btn btn-info" onclick="refreshStats()">
            <i class="fas fa-sync-alt me-2"></i>Refresh
        </button>
    </div>
</div>

<!-- System Health Status -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card stat-card health-<?php echo $system_health['status'] === 'healthy' ? 'good' : ($system_health['status'] === 'warning' ? 'warning' : 'critical'); ?>">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h4 class="mb-2">
                        <i class="fas fa-heartbeat me-2"></i>
                        System Health: <?php echo ucfirst($system_health['status']); ?>
                    </h4>
                    <?php if (!empty($system_health['issues'])): ?>
                        <ul class="mb-0">
                            <?php foreach ($system_health['issues'] as $issue): ?>
                                <li><?php echo htmlspecialchars($issue); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="mb-0">All systems operating normally</p>
                    <?php endif; ?>
                </div>
                <div class="col-md-4 text-center">
                    <div class="metric-value">
                        <i class="fas fa-<?php echo $system_health['status'] === 'healthy' ? 'check-circle' : ($system_health['status'] === 'warning' ? 'exclamation-triangle' : 'times-circle'); ?>"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Performance Metrics -->
<div class="row mb-4">
    <div class="col-md-3 col-sm-6">
        <div class="card stat-card">
            <div class="text-center">
                <div class="metric-value"><?php echo number_format($performance_stats['execution_time'] * 1000, 2); ?>ms</div>
                <div class="metric-label">Response Time</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card stat-card">
            <div class="text-center">
                <div class="metric-value"><?php echo number_format($performance_stats['memory_used'] / 1024 / 1024, 2); ?>MB</div>
                <div class="metric-label">Memory Usage</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card stat-card">
            <div class="text-center">
                <div class="metric-value"><?php echo $performance_stats['query_count']; ?></div>
                <div class="metric-label">Database Queries</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card stat-card">
            <div class="text-center">
                <div class="metric-value"><?php echo number_format($performance_stats['cache_hit_ratio'], 1); ?>%</div>
                <div class="metric-label">Cache Hit Ratio</div>
            </div>
        </div>
    </div>
</div>

<!-- Detailed Statistics -->
<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">
                    <i class="fas fa-database me-2"></i>Database Statistics
                </h4>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-6">
                        <div class="text-center p-3">
                            <h3 class="text-primary"><?php echo $db_stats['active_connections']; ?></h3>
                            <small>Active Connections</small>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="text-center p-3">
                            <h3 class="text-success"><?php echo $db_stats['pooled_connections']; ?></h3>
                            <small>Pooled Connections</small>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-6">
                        <div class="text-center p-3">
                            <h3 class="text-info"><?php echo $db_stats['max_connections']; ?></h3>
                            <small>Max Connections</small>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="text-center p-3">
                            <h3 class="text-warning"><?php echo number_format($performance_stats['database_time'] * 1000, 2); ?>ms</h3>
                            <small>DB Response Time</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">
                    <i class="fas fa-memory me-2"></i>Cache Statistics
                </h4>
            </div>
            <div class="card-body">
                <?php if ($redis_stats['connected']): ?>
                    <div class="row">
                        <div class="col-6">
                            <div class="text-center p-3">
                                <h3 class="text-success">
                                    <i class="fas fa-check-circle"></i>
                                </h3>
                                <small>Redis Connected</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="text-center p-3">
                                <h3 class="text-primary"><?php echo $redis_stats['memory_used'] ?? 'N/A'; ?></h3>
                                <small>Memory Used</small>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <div class="text-center p-3">
                                <h3 class="text-success"><?php echo $performance_stats['cache_hits']; ?></h3>
                                <small>Cache Hits</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="text-center p-3">
                                <h3 class="text-danger"><?php echo $performance_stats['cache_misses']; ?></h3>
                                <small>Cache Misses</small>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="text-center p-4">
                        <h3 class="text-warning">
                            <i class="fas fa-exclamation-triangle"></i>
                        </h3>
                        <p>Redis not available. Using file-based caching.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
    function refreshStats() {
        $.ajax({
            url: '?ajax=stats',
            type: 'GET',
            dataType: 'json',
            success: function(data) {
                // Update performance metrics
                updateMetrics(data);
                console.log('Stats updated at', data.timestamp);
            },
            error: function() {
                console.error('Failed to refresh stats');
            }
        });
    }

    function updateMetrics(data) {
        // Update the metrics on the page
        $('.metric-value').eq(0).text((data.performance.execution_time * 1000).toFixed(2) + 'ms');
        $('.metric-value').eq(1).text((data.performance.memory_used / 1024 / 1024).toFixed(2) + 'MB');
        $('.metric-value').eq(2).text(data.performance.query_count);
        $('.metric-value').eq(3).text(data.performance.cache_hit_ratio.toFixed(1) + '%');
    }

    function optimizeSystem() {
        if (confirm('This will optimize the system performance. Continue?')) {
            $.post('', {action: 'optimize'}, function() {
                alert('System optimization completed');
                location.reload();
            });
        }
    }

    function clearCache() {
        if (confirm('This will clear all cached data. Continue?')) {
            $.post('', {action: 'clear_cache'}, function() {
                alert('Cache cleared successfully');
                location.reload();
            });
        }
    }

    // Auto-refresh every 5 seconds
    setInterval(refreshStats, 5000);

    // Initial refresh
    $(document).ready(function() {
        setTimeout(refreshStats, 1000);
    });
</script>