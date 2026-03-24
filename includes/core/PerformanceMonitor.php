<?php
/**
 * Performance monitoring and query logging for MyMediQ HMIS
 */
class PerformanceMonitor {
    private static $queryLog = [];
    private static $startTime;
    private static $logFile;
    
    public static function init($logFile = null) {
        self::$startTime = microtime(true);
        self::$logFile = $logFile ?: dirname(__DIR__, 2) . '/logs/performance.log';
        
        // Ensure log directory exists
        $logDir = dirname(self::$logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
    }
    
    public static function logQuery($query, $params = [], $executionTime = null) {
        $start = microtime(true);
        
        // If execution time not provided, this is a query start
        if ($executionTime === null) {
            self::$queryLog[] = [
                'query' => $query,
                'params' => $params,
                'start_time' => $start,
                'memory_before' => memory_get_usage(true)
            ];
            return count(self::$queryLog) - 1; // Return index for tracking
        }
        
        // Log slow queries
        if ($executionTime > 0.5) { // Queries taking more than 500ms
            $logEntry = date('Y-m-d H:i:s') . " [SLOW QUERY] ({$executionTime}s) " . 
                       self::sanitizeQuery($query) . " | Params: " . json_encode($params) . "\n";
            
            if (self::$logFile) {
                file_put_contents(self::$logFile, $logEntry, FILE_APPEND | LOCK_EX);
            }
        }
    }
    
    public static function startQuery($query, $params = []) {
        return [
            'start_time' => microtime(true),
            'query' => $query,
            'params' => $params,
            'memory_before' => memory_get_usage(true)
        ];
    }
    
    public static function endQuery($queryData) {
        $endTime = microtime(true);
        $executionTime = $endTime - $queryData['start_time'];
        $memoryAfter = memory_get_usage(true);
        $memoryUsed = $memoryAfter - $queryData['memory_before'];
        
        self::logQuery($queryData['query'], $queryData['params'], $executionTime);
        
        return [
            'execution_time' => $executionTime,
            'memory_used' => $memoryUsed,
            'memory_peak' => memory_get_peak_usage(true)
        ];
    }
    
    public static function getPageStats() {
        $endTime = microtime(true);
        $totalTime = $endTime - self::$startTime;
        
        return [
            'total_time' => $totalTime,
            'memory_usage' => memory_get_usage(true),
            'memory_peak' => memory_get_peak_usage(true),
            'queries_executed' => count(self::$queryLog),
            'slow_queries' => self::getSlowQueries()
        ];
    }
    
    public static function getSlowQueries($threshold = 0.1) {
        $slowQueries = [];
        
        foreach (self::$queryLog as $query) {
            if (isset($query['execution_time']) && $query['execution_time'] > $threshold) {
                $slowQueries[] = [
                    'query' => self::sanitizeQuery($query['query']),
                    'execution_time' => $query['execution_time'],
                    'params' => $query['params']
                ];
            }
        }
        
        return $slowQueries;
    }
    
    public static function displayDebugInfo() {
        $stats = self::getPageStats();
        
        echo "<!-- Performance Debug Info\n";
        echo "Total Page Load Time: " . number_format($stats['total_time'], 4) . "s\n";
        echo "Memory Usage: " . self::formatBytes($stats['memory_usage']) . "\n";
        echo "Peak Memory: " . self::formatBytes($stats['memory_peak']) . "\n";
        echo "Queries Executed: " . $stats['queries_executed'] . "\n";
        
        if (!empty($stats['slow_queries'])) {
            echo "Slow Queries (>" . "0.1s):\n";
            foreach ($stats['slow_queries'] as $query) {
                echo "- " . number_format($query['execution_time'], 4) . "s: " . $query['query'] . "\n";
            }
        }
        echo "-->\n";
    }
    
    private static function sanitizeQuery($query) {
        // Remove extra whitespace and newlines for logging
        return preg_replace('/\s+/', ' ', trim($query));
    }
    
    private static function formatBytes($bytes) {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        
        $bytes /= (1 << (10 * $pow));
        
        return round($bytes, 2) . ' ' . $units[$pow];
    }
}

/**
 * Enhanced database connection with performance monitoring
 */
function getOptimizedDatabaseConnection() {
    global $db_config;
    
    try {
        // Try socket connection first (better for XAMPP), then fallback to host
        $socket_path = '/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock';
        if (file_exists($socket_path)) {
            $dsn = "mysql:unix_socket={$socket_path};dbname={$db_config['dbname']};charset={$db_config['charset']}";
        } else {
            $dsn = "mysql:host={$db_config['host']};dbname={$db_config['dbname']};charset={$db_config['charset']}";
        }
        
        $pdo = new PDO($dsn, $db_config['username'], $db_config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_PERSISTENT => true, // Enable connection pooling
            PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => false // Better memory usage
        ]);
        
        // Set MySQL timezone to match PHP timezone
        $php_timezone = date('P');
        $pdo->exec("SET time_zone = '$php_timezone'");
        
        return $pdo;
    } catch (PDOException $e) {
        throw new Exception("Database connection failed: " . $e->getMessage());
    }
}

/**
 * Execute a monitored database query
 */
function executeMonitoredQuery($pdo, $query, $params = []) {
    $queryData = PerformanceMonitor::startQuery($query, $params);
    
    try {
        $stmt = $pdo->prepare($query);
        $result = $stmt->execute($params);
        
        PerformanceMonitor::endQuery($queryData);
        return $stmt;
    } catch (Exception $e) {
        PerformanceMonitor::endQuery($queryData);
        throw $e;
    }
}
?>
