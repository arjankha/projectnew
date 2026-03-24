<?php
/**
 * Simple file-based cache manager for MyMediQ HMIS
 * Provides basic caching functionality to improve performance
 */
class CacheManager {
    private $cacheDir;
    private $defaultTtl;
    
    public function __construct($cacheDir = null, $defaultTtl = 3600) {
        $this->cacheDir = $cacheDir ?: dirname(__DIR__, 2) . '/cache/';
        $this->defaultTtl = $defaultTtl;
        
        // Ensure cache directory exists and is writable
        $this->initializeCacheDirectory();
    }
    
    /**
     * Initialize and ensure cache directory is writable
     */
    private function initializeCacheDirectory() {
        // Create cache directory if it doesn't exist
        if (!is_dir($this->cacheDir)) {
            if (!@mkdir($this->cacheDir, 0777, true)) {
                error_log("CacheManager: Failed to create cache directory: {$this->cacheDir}");
                return false;
            }
        }
        
        // Check if directory is writable and fix permissions if needed
        if (!is_writable($this->cacheDir)) {
            error_log("CacheManager: Cache directory not writable, attempting to fix: {$this->cacheDir}");
            @chmod($this->cacheDir, 0777);
        }
        
        // Create .htaccess to protect cache directory
        $htaccessFile = $this->cacheDir . '.htaccess';
        if (!file_exists($htaccessFile)) {
            @file_put_contents($htaccessFile, "Deny from all\n");
        }
        
        return true;
    }
    
    /**
     * Get cached data by key
     */
    public function get($key) {
        $file = $this->getCacheFile($key);
        
        if (!file_exists($file)) {
            return false;
        }
        
        $data = unserialize(file_get_contents($file));
        
        // Check if cache has expired
        if (isset($data['expires']) && $data['expires'] < time()) {
            $this->delete($key);
            return false;
        }
        
        return $data['value'] ?? false;
    }
    
    /**
     * Store data in cache
     */
    public function set($key, $data, $ttl = null) {
        $ttl = $ttl ?: $this->defaultTtl;
        $file = $this->getCacheFile($key);
        
        $cacheData = [
            'value' => $data,
            'expires' => time() + $ttl,
            'created' => time()
        ];
        
        // Attempt to write cache file with error handling
        $result = @file_put_contents($file, serialize($cacheData));
        
        if ($result === false) {
            // Log the error for debugging
            error_log("Cache write failed: Unable to write to {$file}. Check directory permissions.");
            
            // Try to create directory if it doesn't exist
            $dir = dirname($file);
            if (!is_dir($dir)) {
                @mkdir($dir, 0777, true);
                $result = @file_put_contents($file, serialize($cacheData));
            }
        }
        
        return $result !== false;
    }
    
    /**
     * Delete cached data
     */
    public function delete($key) {
        $file = $this->getCacheFile($key);
        if (file_exists($file)) {
            return unlink($file);
        }
        return true;
    }
    
    /**
     * Clear all cache files
     */
    public function clear() {
        $files = glob($this->cacheDir . '*.cache');
        foreach ($files as $file) {
            unlink($file);
        }
        return true;
    }
    
    /**
     * Get cache statistics
     */
    public function getStats() {
        $files = glob($this->cacheDir . '*.cache');
        $totalSize = 0;
        $expiredCount = 0;
        $validCount = 0;
        
        foreach ($files as $file) {
            $totalSize += filesize($file);
            $data = unserialize(file_get_contents($file));
            
            if (isset($data['expires']) && $data['expires'] < time()) {
                $expiredCount++;
            } else {
                $validCount++;
            }
        }
        
        return [
            'total_files' => count($files),
            'valid_files' => $validCount,
            'expired_files' => $expiredCount,
            'total_size' => $totalSize,
            'total_size_mb' => round($totalSize / 1024 / 1024, 2)
        ];
    }
    
    /**
     * Clean up expired cache files
     */
    public function cleanup() {
        $files = glob($this->cacheDir . '*.cache');
        $cleaned = 0;
        
        foreach ($files as $file) {
            $data = unserialize(file_get_contents($file));
            
            if (isset($data['expires']) && $data['expires'] < time()) {
                unlink($file);
                $cleaned++;
            }
        }
        
        return $cleaned;
    }
    
    /**
     * Get or set cached data with callback
     */
    public function remember($key, $callback, $ttl = null) {
        $data = $this->get($key);
        
        if ($data !== false) {
            return $data;
        }
        
        // Execute callback to get fresh data
        $data = $callback();
        $this->set($key, $data, $ttl);
        
        return $data;
    }
    
    /**
     * Generate cache file path from key
     */
    private function getCacheFile($key) {
        return $this->cacheDir . md5($key) . '.cache';
    }
}
?>
