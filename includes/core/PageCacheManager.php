<?php
/**
 * Page-Level Caching System for MyMediQ HMIS
 * Provides full page output caching for static/semi-static content
 */
class PageCacheManager {
    private $cacheDir;
    private $enabled;
    private $defaultTtl;
    
    public function __construct($enabled = true, $ttl = 300) {
        $this->cacheDir = dirname(__DIR__, 2) . '/cache/pages/';
        $this->enabled = $enabled;
        $this->defaultTtl = $ttl; // 5 minutes default
        
        // Create cache directory
        if (!is_dir($this->cacheDir)) {
            mkdir($this->cacheDir, 0755, true);
        }
        
        // Protect cache directory
        $htaccessFile = $this->cacheDir . '.htaccess';
        if (!file_exists($htaccessFile)) {
            file_put_contents($htaccessFile, "Deny from all\n");
        }
    }
    
    /**
     * Start page caching
     */
    public function start($cacheKey = null, $ttl = null) {
        if (!$this->enabled) {
            return false;
        }
        
        $cacheKey = $cacheKey ?: $this->generatePageCacheKey();
        $ttl = $ttl ?: $this->defaultTtl;
        
        $cacheFile = $this->getCacheFile($cacheKey);
        
        // Check if cached version exists and is fresh
        if (file_exists($cacheFile)) {
            $cacheData = unserialize(file_get_contents($cacheFile));
            
            if ($cacheData['expires'] > time()) {
                // Serve cached content
                echo $cacheData['content'];
                
                // Add cache headers
                header('X-Cache: HIT');
                header('X-Cache-Key: ' . $cacheKey);
                header('X-Cache-Expires: ' . date('Y-m-d H:i:s', $cacheData['expires']));
                
                return true; // Page served from cache
            } else {
                // Cache expired, delete file
                unlink($cacheFile);
            }
        }
        
        // Start output buffering for new content
        ob_start();
        
        // Store cache info in globals for end() method
        $GLOBALS['page_cache_key'] = $cacheKey;
        $GLOBALS['page_cache_ttl'] = $ttl;
        
        return false; // Page not cached, generate fresh content
    }
    
    /**
     * End page caching and store content
     */
    public function end() {
        if (!$this->enabled || !isset($GLOBALS['page_cache_key'])) {
            return;
        }
        
        $content = ob_get_contents();
        ob_end_flush();
        
        $cacheKey = $GLOBALS['page_cache_key'];
        $ttl = $GLOBALS['page_cache_ttl'];
        
        $cacheData = [
            'content' => $content,
            'created' => time(),
            'expires' => time() + $ttl,
            'size' => strlen($content)
        ];
        
        $cacheFile = $this->getCacheFile($cacheKey);
        file_put_contents($cacheFile, serialize($cacheData));
        
        // Add cache headers
        header('X-Cache: MISS');
        header('X-Cache-Key: ' . $cacheKey);
        
        // Cleanup globals
        unset($GLOBALS['page_cache_key'], $GLOBALS['page_cache_ttl']);
    }
    
    /**
     * Cache a specific page section (partial caching)
     */
    public function cacheSection($sectionKey, $callback, $ttl = 300) {
        if (!$this->enabled) {
            return $callback();
        }
        
        $cacheKey = 'section_' . $sectionKey;
        $cacheFile = $this->getCacheFile($cacheKey);
        
        // Check if cached version exists
        if (file_exists($cacheFile)) {
            $cacheData = unserialize(file_get_contents($cacheFile));
            
            if ($cacheData['expires'] > time()) {
                return $cacheData['content'];
            } else {
                unlink($cacheFile);
            }
        }
        
        // Generate fresh content
        ob_start();
        $result = $callback();
        $content = ob_get_clean();
        
        // Cache the content
        $cacheData = [
            'content' => $content,
            'result' => $result,
            'created' => time(),
            'expires' => time() + $ttl
        ];
        
        file_put_contents($cacheFile, serialize($cacheData));
        
        echo $content;
        return $result;
    }
    
    /**
     * Invalidate page cache by pattern
     */
    public function invalidate($pattern = '*') {
        $files = glob($this->cacheDir . $pattern . '.cache');
        foreach ($files as $file) {
            unlink($file);
        }
        return count($files);
    }
    
    /**
     * Clear all page cache
     */
    public function clearAll() {
        return $this->invalidate('*');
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
            
            if ($data['expires'] < time()) {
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
            'total_size_mb' => round($totalSize / 1024 / 1024, 2),
            'cache_dir' => $this->cacheDir
        ];
    }
    
    /**
     * Generate cache key from current request
     */
    private function generatePageCacheKey() {
        $key = $_SERVER['REQUEST_URI'];
        
        // Include user-specific data if needed
        if (isset($_SESSION['user_id'])) {
            $key .= '_user_' . $_SESSION['user_id'];
        }
        
        // Include relevant GET parameters
        if (!empty($_GET)) {
            ksort($_GET);
            $key .= '_' . md5(http_build_query($_GET));
        }
        
        return md5($key);
    }
    
    /**
     * Get cache file path
     */
    private function getCacheFile($key) {
        return $this->cacheDir . $key . '.cache';
    }
}

/**
 * Convenience functions for page caching
 */
function startPageCache($cacheKey = null, $ttl = 300) {
    global $pageCacheManager;
    if (!isset($pageCacheManager)) {
        $pageCacheManager = new PageCacheManager();
    }
    return $pageCacheManager->start($cacheKey, $ttl);
}

function endPageCache() {
    global $pageCacheManager;
    if (isset($pageCacheManager)) {
        $pageCacheManager->end();
    }
}
?>
