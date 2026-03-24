<?php
/**
 * Optimized Database Configuration for High-Volume Hospital System
 * Includes connection pooling and caching integration
 */

require_once __DIR__ . '/database_pool.php';
require_once __DIR__ . '/redis_cache.php';

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'mymediq');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Cache configuration
define('CACHE_ENABLED', true);
define('CACHE_DEFAULT_TTL', 3600); // 1 hour
define('CACHE_SHORT_TTL', 300);    // 5 minutes
define('CACHE_LONG_TTL', 86400);   // 24 hours

// Performance settings
ini_set('memory_limit', '256M');
ini_set('max_execution_time', 60);
ini_set('max_input_vars', 3000);

// Session optimization for high concurrency
ini_set('session.save_handler', 'files'); // Change to 'redis' when Redis is available
ini_set('session.gc_maxlifetime', 3600);
ini_set('session.cookie_lifetime', 0);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));

// OPcache settings (if available)
if (function_exists('opcache_get_status')) {
    ini_set('opcache.enable', 1);
    ini_set('opcache.memory_consumption', 128);
    ini_set('opcache.max_accelerated_files', 4000);
    ini_set('opcache.revalidate_freq', 60);
}

/**
 * Enhanced database connection function with performance monitoring
 */
function getDatabaseConnection() {
    static $pdo = null;
    
    if ($pdo === null) {
        $start_time = microtime(true);
        
        try {
            $pdo = DatabasePool::getConnection();
            
            // Log connection time if performance monitoring is enabled
            if (class_exists('PerformanceMonitor')) {
                $connection_time = microtime(true) - $start_time;
                PerformanceMonitor::logQuery('DATABASE_CONNECTION', [], $connection_time);
            }
            
        } catch (Exception $e) {
            error_log("Database connection failed: " . $e->getMessage());
            throw new Exception("Database connection failed. Please try again.");
        }
    }
    
    return $pdo;
}

/**
 * Cached query execution with automatic cache management
 */
function executeCachedQuery($sql, $params = [], $cache_key = null, $ttl = null) {
    $start_time = microtime(true);
    
    // Generate cache key if not provided
    if (!$cache_key) {
        $cache_key = 'query:' . md5($sql . serialize($params));
    }
    
    // Try to get from cache first
    if (CACHE_ENABLED && class_exists('RedisCache')) {
        $cached_result = RedisCache::get($cache_key);
        if ($cached_result !== false) {
            if (class_exists('PerformanceMonitor')) {
                PerformanceMonitor::recordCacheHit();
            }
            return $cached_result;
        }
        
        if (class_exists('PerformanceMonitor')) {
            PerformanceMonitor::recordCacheMiss();
        }
    }
    
    // Execute query
    $pdo = getDatabaseConnection();
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Cache the result
    if (CACHE_ENABLED && class_exists('RedisCache')) {
        $cache_ttl = $ttl ?? CACHE_DEFAULT_TTL;
        RedisCache::set($cache_key, $result, $cache_ttl);
    }
    
    // Log performance
    if (class_exists('PerformanceMonitor')) {
        $execution_time = microtime(true) - $start_time;
        PerformanceMonitor::logQuery($sql, $params, $execution_time);
    }
    
    return $result;
}

/**
 * Get cached departments with automatic refresh
 */
function getCachedDepartments() {
    if (CACHE_ENABLED && class_exists('RedisCache')) {
        $departments = RedisCache::getCachedDepartments();
        if ($departments !== false) {
            return $departments;
        }
    }
    
    $sql = "SELECT id, name, short_name FROM departments WHERE status = 'active' AND is_clinical = 1 ORDER BY name";
    $departments = executeCachedQuery($sql, [], 'departments:active', CACHE_LONG_TTL);
    
    if (CACHE_ENABLED && class_exists('RedisCache')) {
        RedisCache::cacheDepartments($departments, CACHE_LONG_TTL);
    }
    
    return $departments;
}

/**
 * Get cached doctors by department
 */
function getCachedDoctorsByDepartment($department_id) {
    if (CACHE_ENABLED && class_exists('RedisCache')) {
        $doctors = RedisCache::getCachedDoctors($department_id);
        if ($doctors !== false) {
            return $doctors;
        }
    }
    
    $sql = "SELECT id, first_name, last_name, position, medical_specialization 
            FROM employees 
            WHERE department_id = ? AND status = 'active' 
            AND (medical_license_type = 'doctor' OR position LIKE '%doctor%') 
            ORDER BY first_name, last_name";
    
    $doctors = executeCachedQuery($sql, [$department_id], "doctors:dept:$department_id", CACHE_DEFAULT_TTL);
    
    if (CACHE_ENABLED && class_exists('RedisCache')) {
        RedisCache::cacheDoctors($department_id, $doctors, CACHE_DEFAULT_TTL);
    }
    
    return $doctors;
}

/**
 * Invalidate related caches when data changes
 */
function invalidateCache($pattern) {
    if (CACHE_ENABLED && class_exists('RedisCache')) {
        RedisCache::invalidateCache($pattern);
    }
}

/**
 * Initialize database optimizations
 */
function initializeDatabaseOptimizations() {
    try {
        DatabasePool::optimizeDatabase();
        return true;
    } catch (Exception $e) {
        error_log("Database optimization failed: " . $e->getMessage());
        return false;
    }
}

// Initialize optimizations on first load
if (!defined('DB_OPTIMIZED')) {
    define('DB_OPTIMIZED', true);
    register_shutdown_function('initializeDatabaseOptimizations');
}
?>