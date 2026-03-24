<?php
/**
 * Performance Monitor for Hospital Management System
 * Tracks system performance and provides optimization insights
 */

class PerformanceMonitor {
    private static $startTime;
    private static $startMemory;
    private static $queries = [];
    private static $cacheHits = 0;
    private static $cacheMisses = 0;
    
    public static function start() {
        self::$startTime = microtime(true);
        self::$startMemory = memory_get_usage();
        self::$queries = [];
    }
    
    public static function logQuery($sql, $params = [], $executionTime = 0) {
        self::$queries[] = [
            'sql' => $sql,
            'params' => $params,
            'time' => $executionTime,
            'timestamp' => microtime(true)
        ];
    }
    
    public static function recordCacheHit() {
        self::$cacheHits++;
    }
    
    public static function recordCacheMiss() {
        self::$cacheMisses++;
    }
    
    public static function getStats() {
        $currentTime = microtime(true);
        $currentMemory = memory_get_usage();
        
        return [
            'execution_time' => $currentTime - self::$startTime,
            'memory_used' => $currentMemory - self::$startMemory,
            'peak_memory' => memory_get_peak_usage(),
            'query_count' => count(self::$queries),
            'slow_queries' => self::getSlowQueries(),
            'cache_hits' => self::$cacheHits,
            'cache_misses' => self::$cacheMisses,
            'cache_hit_ratio' => self::getCacheHitRatio(),
            'database_time' => self::getTotalDatabaseTime()
        ];
    }
    
    private static function getSlowQueries($threshold = 0.1) {
        return array_filter(self::$queries, function($query) use ($threshold) {
            return $query['time'] > $threshold;
        });
    }
    
    private static function getTotalDatabaseTime() {
        return array_sum(array_column(self::$queries, 'time'));
    }
    
    private static function getCacheHitRatio() {
        $total = self::$cacheHits + self::$cacheMisses;
        return $total > 0 ? (self::$cacheHits / $total) * 100 : 0;
    }
    
    public static function logToFile() {
        $stats = self::getStats();
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'stats' => $stats,
            'request_uri' => $_SERVER['REQUEST_URI'] ?? 'CLI',
            'user_id' => $_SESSION['user_id'] ?? null
        ];
        
        $logFile = 'logs/performance.log';
        file_put_contents($logFile, json_encode($logEntry) . "\n", FILE_APPEND | LOCK_EX);
    }
    
    public static function checkSystemHealth() {
        $health = [
            'status' => 'healthy',
            'issues' => []
        ];
        
        // Check memory usage
        $memoryUsage = memory_get_usage() / 1024 / 1024; // MB
        if ($memoryUsage > 128) {
            $health['issues'][] = "High memory usage: {$memoryUsage}MB";
            $health['status'] = 'warning';
        }
        
        // Check database response time
        $dbStart = microtime(true);
        try {
            $pdo = getDatabaseConnection();
            $pdo->query("SELECT 1")->fetch();
            $dbTime = (microtime(true) - $dbStart) * 1000;
            
            if ($dbTime > 100) {
                $health['issues'][] = "Slow database response: {$dbTime}ms";
                $health['status'] = 'warning';
            }
        } catch (Exception $e) {
            $health['issues'][] = "Database connection failed: " . $e->getMessage();
            $health['status'] = 'critical';
        }
        
        // Check disk space
        $freeSpace = disk_free_space('/') / 1024 / 1024 / 1024; // GB
        if ($freeSpace < 5) {
            $health['issues'][] = "Low disk space: {$freeSpace}GB";
            $health['status'] = 'critical';
        }
        
        return $health;
    }
    
    public static function optimizePerformance() {
        // Clear old cache files
        $cacheDir = 'cache/';
        if (is_dir($cacheDir)) {
            $files = glob($cacheDir . '*');
            foreach ($files as $file) {
                if (is_file($file) && filemtime($file) < strtotime('-1 hour')) {
                    unlink($file);
                }
            }
        }
        
        // Clear old logs
        $logFile = 'logs/performance.log';
        if (file_exists($logFile) && filesize($logFile) > 10 * 1024 * 1024) { // 10MB
            $lines = file($logFile);
            $recentLines = array_slice($lines, -1000); // Keep last 1000 entries
            file_put_contents($logFile, implode('', $recentLines));
        }
        
        return true;
    }
}

// Auto-start performance monitoring
PerformanceMonitor::start();

// Register shutdown function to log performance
register_shutdown_function(function() {
    if (isset($_GET['debug']) || (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin')) {
        PerformanceMonitor::logToFile();
    }
});
?>