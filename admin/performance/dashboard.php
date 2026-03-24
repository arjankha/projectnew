<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/core/helpers.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] != 1) {
    header('Location: ../../auth/login.php');
    exit;
}

require_once '../../includes/core/CacheManager.php';
require_once '../../includes/core/QueryCacheManager.php';
require_once '../../includes/core/PageCacheManager.php';

$cache = new CacheManager();
$queryCache = new QueryCacheManager();
$pageCache = new PageCacheManager();

// Handle cache actions
if (isset($_POST['action'])) {
    switch ($_POST['action']) {
        case 'clear_file_cache':
            $cache->clear();
            $success_message = 'File cache cleared successfully!';
            break;
        case 'clear_query_cache':
            $queryCache->clearQueryCache();
            $success_message = 'Query cache cleared successfully!';
            break;
        case 'clear_page_cache':
            $pageCache->clearAll();
            $success_message = 'Page cache cleared successfully!';
            break;
        case 'clear_all_cache':
            $cache->clear();
            $queryCache->clearQueryCache();
            $pageCache->clearAll();
            $success_message = 'All caches cleared successfully!';
            break;
    }
}

// Get performance statistics
$cacheStats = $cache->getStats();
$queryCacheStats = $queryCache->getCacheStats();
$pageCacheStats = $pageCache->getStats();

// Test database performance
$pdo = getDatabaseConnection();
$start = microtime(true);
$stmt = $pdo->query("SELECT COUNT(*) as total_companies FROM companies WHERE deleted_at IS NULL");
$dbStats = $stmt->fetch();
$dbTime = microtime(true) - $start;

// Get system info
$systemInfo = [
    'php_version' => PHP_VERSION,
    'memory_limit' => ini_get('memory_limit'),
    'max_execution_time' => ini_get('max_execution_time'),
    'current_memory' => memory_get_usage(true),
    'peak_memory' => memory_get_peak_usage(true),
    'opcache_enabled' => function_exists('opcache_get_status') ? 'Yes' : 'No'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Performance Dashboard - <?php echo APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <?php include '../../includes/favicon.php'; ?>
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="../../assets/bundles/core.min.css">
    <style>
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .performance-metric {
            font-size: 2rem;
            font-weight: bold;
            color: #28a745;
        }
        .cache-info {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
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
                    <div class="page-header">
                        <h3 class="fw-bold mb-3">Performance Dashboard</h3>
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
                                <a href="../index.php">Administration</a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="#">Performance Dashboard</a>
                            </li>
                        </ul>
                    </div>

                    <?php if (isset($success_message)): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?php echo $success_message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Performance Overview -->
                    <div class="row">
                        <div class="col-md-3">
                            <div class="stat-card text-center">
                                <h4>Database Performance</h4>
                                <div class="performance-metric"><?php echo number_format($dbTime, 4); ?>s</div>
                                <small>Query Response Time</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-card text-center">
                                <h4>File Cache</h4>
                                <div class="performance-metric"><?php echo $cacheStats['total_files']; ?></div>
                                <small><?php echo $cacheStats['total_size_mb']; ?> MB Cached</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-card text-center">
                                <h4>Page Cache</h4>
                                <div class="performance-metric"><?php echo $pageCacheStats['valid_files']; ?></div>
                                <small><?php echo $pageCacheStats['total_size_mb']; ?> MB Cached</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-card text-center">
                                <h4>Memory Usage</h4>
                                <div class="performance-metric"><?php echo round($systemInfo['current_memory'] / 1024 / 1024, 1); ?>MB</div>
                                <small>Current Usage</small>
                            </div>
                        </div>
                    </div>

                    <!-- Cache Management -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h4>Cache Statistics</h4>
                                </div>
                                <div class="card-body">
                                    <div class="cache-info">
                                        <h5>File Cache</h5>
                                        <p>Total Files: <strong><?php echo $cacheStats['total_files']; ?></strong></p>
                                        <p>Valid Files: <strong><?php echo $cacheStats['valid_files']; ?></strong></p>
                                        <p>Expired Files: <strong><?php echo $cacheStats['expired_files']; ?></strong></p>
                                        <p>Total Size: <strong><?php echo $cacheStats['total_size_mb']; ?> MB</strong></p>
                                    </div>

                                    <div class="cache-info">
                                        <h5>Page Cache</h5>
                                        <p>Total Files: <strong><?php echo $pageCacheStats['total_files']; ?></strong></p>
                                        <p>Valid Files: <strong><?php echo $pageCacheStats['valid_files']; ?></strong></p>
                                        <p>Expired Files: <strong><?php echo $pageCacheStats['expired_files']; ?></strong></p>
                                        <p>Total Size: <strong><?php echo $pageCacheStats['total_size_mb']; ?> MB</strong></p>
                                    </div>

                                    <div class="cache-info">
                                        <h5>Query Cache</h5>
                                        <p>Dependencies: <strong><?php echo $queryCacheStats['query_cache_dependencies']; ?></strong></p>
                                        <p>Total Files: <strong><?php echo $queryCacheStats['total_files']; ?></strong></p>
                                        <p>Cache Size: <strong><?php echo $queryCacheStats['total_size_mb']; ?> MB</strong></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h4>Cache Management</h4>
                                </div>
                                <div class="card-body">
                                    <form method="POST" style="margin-bottom: 10px;">
                                        <input type="hidden" name="action" value="clear_file_cache">
                                        <button type="submit" class="btn btn-warning btn-sm w-100">
                                            <i class="fas fa-trash"></i> Clear File Cache
                                        </button>
                                    </form>

                                    <form method="POST" style="margin-bottom: 10px;">
                                        <input type="hidden" name="action" value="clear_query_cache">
                                        <button type="submit" class="btn btn-info btn-sm w-100">
                                            <i class="fas fa-database"></i> Clear Query Cache
                                        </button>
                                    </form>

                                    <form method="POST" style="margin-bottom: 10px;">
                                        <input type="hidden" name="action" value="clear_page_cache">
                                        <button type="submit" class="btn btn-secondary btn-sm w-100">
                                            <i class="fas fa-file"></i> Clear Page Cache
                                        </button>
                                    </form>

                                    <form method="POST">
                                        <input type="hidden" name="action" value="clear_all_cache">
                                        <button type="submit" class="btn btn-danger btn-sm w-100" onclick="return confirm('Clear all caches?')">
                                            <i class="fas fa-trash-alt"></i> Clear All Caches
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <div class="card">
                                <div class="card-header">
                                    <h4>System Information</h4>
                                </div>
                                <div class="card-body">
                                    <p>PHP Version: <strong><?php echo $systemInfo['php_version']; ?></strong></p>
                                    <p>Memory Limit: <strong><?php echo $systemInfo['memory_limit']; ?></strong></p>
                                    <p>Max Execution Time: <strong><?php echo $systemInfo['max_execution_time']; ?>s</strong></p>
                                    <p>Current Memory: <strong><?php echo round($systemInfo['current_memory'] / 1024 / 1024, 2); ?> MB</strong></p>
                                    <p>Peak Memory: <strong><?php echo round($systemInfo['peak_memory'] / 1024 / 1024, 2); ?> MB</strong></p>
                                    <p>OPcache: <strong><?php echo $systemInfo['opcache_enabled']; ?></strong></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php include '../../includes/footer.php'; ?>
        </div>
    </div>

    <!-- JS Files -->
    <script src="../../assets/bundles/core.min.js"></script>
    <script src="../../assets/bundles/plugins.min.js"></script>
    
    <script>
        // Auto-refresh stats every 30 seconds
        setTimeout(function() {
            location.reload();
        }, 30000);
    </script>
</body>
</html>
