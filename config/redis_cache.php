<?php
/**
 * Redis Cache Manager for High-Volume Hospital System
 * Implements distributed caching and session management
 */

class RedisCache {
    private static $redis = null;
    private static $connected = false;
    private static $config = [
        'host' => '127.0.0.1',
        'port' => 6379,
        'timeout' => 2.5,
        'database' => 0
    ];
    
    public static function getInstance() {
        if (!self::$redis || !self::$connected) {
            self::connect();
        }
        return self::$redis;
    }
    
    private static function connect() {
        try {
            self::$redis = new Redis();
            self::$connected = self::$redis->connect(
                self::$config['host'], 
                self::$config['port'], 
                self::$config['timeout']
            );
            
            if (self::$connected) {
                self::$redis->select(self::$config['database']);
                self::$redis->setOption(Redis::OPT_SERIALIZER, Redis::SERIALIZER_JSON);
            }
        } catch (RedisException $e) {
            error_log("Redis connection failed: " . $e->getMessage());
            self::$connected = false;
            self::$redis = null;
        }
    }
    
    public static function set($key, $value, $ttl = 3600) {
        if (!self::$connected) return false;
        
        try {
            return self::getInstance()->setex($key, $ttl, $value);
        } catch (RedisException $e) {
            error_log("Redis set failed: " . $e->getMessage());
            return false;
        }
    }
    
    public static function get($key) {
        if (!self::$connected) return false;
        
        try {
            return self::getInstance()->get($key);
        } catch (RedisException $e) {
            error_log("Redis get failed: " . $e->getMessage());
            return false;
        }
    }
    
    public static function delete($key) {
        if (!self::$connected) return false;
        
        try {
            return self::getInstance()->del($key);
        } catch (RedisException $e) {
            error_log("Redis delete failed: " . $e->getMessage());
            return false;
        }
    }
    
    public static function exists($key) {
        if (!self::$connected) return false;
        
        try {
            return self::getInstance()->exists($key);
        } catch (RedisException $e) {
            error_log("Redis exists failed: " . $e->getMessage());
            return false;
        }
    }
    
    // Hospital-specific cache methods
    public static function cacheAppointments($date, $data, $ttl = 300) {
        $key = "appointments:" . $date;
        return self::set($key, $data, $ttl);
    }
    
    public static function getCachedAppointments($date) {
        $key = "appointments:" . $date;
        return self::get($key);
    }
    
    public static function cacheDepartments($data, $ttl = 3600) {
        return self::set("departments:active", $data, $ttl);
    }
    
    public static function getCachedDepartments() {
        return self::get("departments:active");
    }
    
    public static function cacheDoctors($departmentId, $data, $ttl = 1800) {
        $key = "doctors:dept:" . $departmentId;
        return self::set($key, $data, $ttl);
    }
    
    public static function getCachedDoctors($departmentId) {
        $key = "doctors:dept:" . $departmentId;
        return self::get($key);
    }
    
    public static function cacheQueueStats($counterId, $data, $ttl = 60) {
        $key = "queue:stats:" . $counterId;
        return self::set($key, $data, $ttl);
    }
    
    public static function getCachedQueueStats($counterId) {
        $key = "queue:stats:" . $counterId;
        return self::get($key);
    }
    
    public static function invalidateCache($pattern) {
        if (!self::$connected) return false;
        
        try {
            $keys = self::getInstance()->keys($pattern);
            if (!empty($keys)) {
                return self::getInstance()->del($keys);
            }
            return true;
        } catch (RedisException $e) {
            error_log("Redis cache invalidation failed: " . $e->getMessage());
            return false;
        }
    }
    
    public static function getStats() {
        if (!self::$connected) return ['connected' => false];
        
        try {
            $info = self::getInstance()->info();
            return [
                'connected' => true,
                'memory_used' => $info['used_memory_human'] ?? 'N/A',
                'connections' => $info['connected_clients'] ?? 'N/A',
                'hits' => $info['keyspace_hits'] ?? 0,
                'misses' => $info['keyspace_misses'] ?? 0
            ];
        } catch (RedisException $e) {
            return ['connected' => false, 'error' => $e->getMessage()];
        }
    }
}

// Initialize Redis cache
if (class_exists('Redis')) {
    RedisCache::getInstance();
}
?>