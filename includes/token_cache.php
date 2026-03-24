<?php
/**
 * Simple Token Cache System for Ultra-High Volume
 * Reduces database load for token counting operations
 */

class TokenCache {
    private static $cache = [];
    private static $cache_ttl = 30; // 30 seconds cache
    
    /**
     * Get cached token count for a service today
     */
    public static function getTokenCount($service_id) {
        $cache_key = "token_count_{$service_id}_" . date('Y-m-d');
        
        if (isset(self::$cache[$cache_key])) {
            $cached_data = self::$cache[$cache_key];
            if (time() - $cached_data['timestamp'] < self::$cache_ttl) {
                return $cached_data['count'];
            }
        }
        
        return null; // Cache miss
    }
    
    /**
     * Set token count in cache
     */
    public static function setTokenCount($service_id, $count) {
        $cache_key = "token_count_{$service_id}_" . date('Y-m-d');
        self::$cache[$cache_key] = [
            'count' => $count,
            'timestamp' => time()
        ];
    }
    
    /**
     * Increment token count (when new token is issued)
     */
    public static function incrementTokenCount($service_id) {
        $cache_key = "token_count_{$service_id}_" . date('Y-m-d');
        
        if (isset(self::$cache[$cache_key])) {
            self::$cache[$cache_key]['count']++;
            self::$cache[$cache_key]['timestamp'] = time();
        }
    }
    
    /**
     * Clear cache for a specific service
     */
    public static function clearServiceCache($service_id) {
        $cache_key = "token_count_{$service_id}_" . date('Y-m-d');
        unset(self::$cache[$cache_key]);
    }
    
    /**
     * Clear all cache (for midnight reset)
     */
    public static function clearAllCache() {
        self::$cache = [];
    }
    
    /**
     * Get cache statistics
     */
    public static function getCacheStats() {
        return [
            'total_entries' => count(self::$cache),
            'memory_usage' => memory_get_usage(),
            'cache_ttl' => self::$cache_ttl
        ];
    }
}

/**
 * Enhanced token counting with cache for ultra-high volume
 */
function getTokenCountWithCache($pdo, $service_id) {
    // Try cache first
    $cached_count = TokenCache::getTokenCount($service_id);
    if ($cached_count !== null) {
        return $cached_count;
    }
    
    // Cache miss - query database
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM queue_tokens 
        WHERE service_id = ? 
        AND issued_at >= CURDATE() 
        AND issued_at < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
    ");
    $stmt->execute([$service_id]);
    $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Store in cache
    TokenCache::setTokenCount($service_id, $count);
    
    return $count;
}

/**
 * Bulk service statistics for dashboard (ultra-high volume optimized)
 */
function getBulkServiceStatistics($pdo) {
    $stmt = $pdo->prepare("
        SELECT 
            qs.id as service_id,
            qs.name as service_name,
            qs.token_prefix,
            qs.max_tokens_per_day,
            COUNT(qt_today.id) as today_tokens,
            SUM(CASE WHEN qt_today.status = 'waiting' THEN 1 ELSE 0 END) as waiting_tokens,
            SUM(CASE WHEN qt_today.status = 'serving' THEN 1 ELSE 0 END) as serving_tokens,
            SUM(CASE WHEN qt_today.status = 'completed' THEN 1 ELSE 0 END) as completed_tokens
        FROM queue_services qs
        LEFT JOIN queue_tokens qt_today ON qs.id = qt_today.service_id 
            AND qt_today.issued_at >= CURDATE() 
            AND qt_today.issued_at < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
        WHERE qs.status = 'active'
        GROUP BY qs.id, qs.name, qs.token_prefix, qs.max_tokens_per_day
        ORDER BY qs.name
    ");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Performance monitoring for ultra-high volume
 */
function logPerformanceMetrics($operation, $execution_time_ms, $additional_data = []) {
    $log_entry = [
        'timestamp' => date('Y-m-d H:i:s'),
        'operation' => $operation,
        'execution_time_ms' => round($execution_time_ms, 2),
        'memory_usage_mb' => round(memory_get_usage() / 1024 / 1024, 2),
        'data' => $additional_data
    ];
    
    // Log to file for monitoring (in production, use proper logging)
    error_log("PERFORMANCE: " . json_encode($log_entry));
    
    // Alert if performance degrades
    if ($execution_time_ms > 100) {
        error_log("PERFORMANCE ALERT: {$operation} took {$execution_time_ms}ms");
    }
}
?>
