<?php
/**
 * Advanced Performance Monitor for MyMediQ HMIS
 * Automated daily performance analysis and reporting
 */

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/core/CacheManager.php';
require_once dirname(__DIR__) . '/includes/core/QueryCacheManager.php';
require_once dirname(__DIR__) . '/includes/core/PageCacheManager.php';
require_once dirname(__DIR__) . '/includes/core/PerformanceMonitor.php';

class AdvancedPerformanceMonitor {
    private $logFile;
    private $reportFile;
    private $thresholds;
    
    public function __construct() {
        $this->logFile = dirname(__DIR__) . '/logs/performance_monitor.log';
        $this->reportFile = dirname(__DIR__) . '/logs/daily_performance_report.log';
        
        // Performance thresholds
        $this->thresholds = [
            'db_connection' => 0.05,      // 50ms
            'query_execution' => 0.1,     // 100ms
            'cache_response' => 0.001,    // 1ms
            'memory_usage' => 128 * 1024 * 1024, // 128MB
            'cache_size' => 100 * 1024 * 1024    // 100MB
        ];
    }
    
    public function runDailyAnalysis() {
        $report = [];
        $report['timestamp'] = date('Y-m-d H:i:s');
        $report['date'] = date('Y-m-d');
        
        try {
            // Test database performance
            $report['database'] = $this->testDatabasePerformance();
            
            // Test cache performance
            $report['cache'] = $this->testCachePerformance();
            
            // Analyze system resources
            $report['system'] = $this->analyzeSystemResources();
            
            // Check optimization effectiveness
            $report['optimization'] = $this->checkOptimizationEffectiveness();
            
            // Generate recommendations
            $report['recommendations'] = $this->generateRecommendations($report);
            
            // Calculate overall health score
            $report['health_score'] = $this->calculateHealthScore($report);
            
            // Save detailed report
            $this->saveReport($report);
            
            // Log summary
            $this->logSummary($report);
            
            echo "✅ Daily performance analysis completed successfully!\n";
            echo "Health Score: {$report['health_score']}/100\n";
            echo "Report saved to: {$this->reportFile}\n";
            
        } catch (Exception $e) {
            $this->logError("Performance monitoring failed: " . $e->getMessage());
            echo "❌ Performance monitoring failed: " . $e->getMessage() . "\n";
        }
    }
    
    private function testDatabasePerformance() {
        $results = [];
        
        try {
            // Test connection speed
            $start = microtime(true);
            $pdo = getDatabaseConnection();
            $results['connection_time'] = microtime(true) - $start;
            
            // Test simple query
            $start = microtime(true);
            $stmt = $pdo->query("SELECT COUNT(*) FROM companies WHERE deleted_at IS NULL");
            $results['simple_query_time'] = microtime(true) - $start;
            $results['company_count'] = $stmt->fetchColumn();
            
            // Test complex JOIN query
            $start = microtime(true);
            $stmt = $pdo->prepare("
                SELECT c.id, c.name, COUNT(cm.id) as meter_count
                FROM companies c 
                LEFT JOIN customer_meters cm ON c.id = cm.company_id 
                WHERE c.is_electricity_bill = 1 AND c.type = 'customer' 
                GROUP BY c.id, c.name 
                ORDER BY c.name
                LIMIT 10
            ");
            $stmt->execute();
            $results['complex_query_time'] = microtime(true) - $start;
            $results['complex_query_results'] = $stmt->rowCount();
            
            // Test indexed query performance
            $start = microtime(true);
            $stmt = $pdo->prepare("
                SELECT * FROM electricity_bill 
                WHERE company_id = 1 AND bill_year = 2024 AND bill_month = 12
            ");
            $stmt->execute();
            $results['indexed_query_time'] = microtime(true) - $start;
            
            $results['status'] = 'healthy';
            $results['issues'] = [];
            
            // Check for performance issues
            if ($results['connection_time'] > $this->thresholds['db_connection']) {
                $results['issues'][] = "Slow database connection: {$results['connection_time']}s";
            }
            if ($results['complex_query_time'] > $this->thresholds['query_execution']) {
                $results['issues'][] = "Slow complex query: {$results['complex_query_time']}s";
            }
            
        } catch (Exception $e) {
            $results['status'] = 'error';
            $results['error'] = $e->getMessage();
        }
        
        return $results;
    }
    
    private function testCachePerformance() {
        $results = [];
        
        try {
            $cache = new CacheManager();
            $queryCache = new QueryCacheManager();
            $pageCache = new PageCacheManager();
            
            // Test file cache
            $start = microtime(true);
            $cache->set('perf_test_' . time(), ['test' => 'data']);
            $cached = $cache->get('perf_test_' . time());
            $results['file_cache_time'] = microtime(true) - $start;
            
            // Get cache statistics
            $results['file_cache_stats'] = $cache->getStats();
            $results['query_cache_stats'] = $queryCache->getCacheStats();
            $results['page_cache_stats'] = $pageCache->getStats();
            
            // Calculate cache efficiency
            $total_files = $results['file_cache_stats']['total_files'] + 
                          $results['query_cache_stats']['total_files'] + 
                          $results['page_cache_stats']['total_files'];
            
            $valid_files = $results['file_cache_stats']['valid_files'] + 
                          $results['query_cache_stats']['valid_files'] + 
                          $results['page_cache_stats']['valid_files'];
            
            $results['cache_efficiency'] = $total_files > 0 ? ($valid_files / $total_files) * 100 : 0;
            
            $results['status'] = 'healthy';
            $results['issues'] = [];
            
            // Check for cache issues
            if ($results['file_cache_time'] > $this->thresholds['cache_response']) {
                $results['issues'][] = "Slow cache response: {$results['file_cache_time']}s";
            }
            
            $total_cache_size = $results['file_cache_stats']['total_size'] + 
                               $results['query_cache_stats']['total_size'] + 
                               $results['page_cache_stats']['total_size'];
            
            if ($total_cache_size > $this->thresholds['cache_size']) {
                $results['issues'][] = "Large cache size: " . round($total_cache_size / 1024 / 1024, 2) . "MB";
            }
            
        } catch (Exception $e) {
            $results['status'] = 'error';
            $results['error'] = $e->getMessage();
        }
        
        return $results;
    }
    
    private function analyzeSystemResources() {
        return [
            'memory_usage' => memory_get_usage(true),
            'memory_peak' => memory_get_peak_usage(true),
            'php_version' => PHP_VERSION,
            'memory_limit' => ini_get('memory_limit'),
            'max_execution_time' => ini_get('max_execution_time'),
            'opcache_enabled' => function_exists('opcache_get_status'),
            'disk_space' => disk_free_space(dirname(__DIR__))
        ];
    }
    
    private function checkOptimizationEffectiveness() {
        $results = [];
        
        // Check if indexes are being used effectively
        try {
            $pdo = getDatabaseConnection();
            
            // Check index usage
            $stmt = $pdo->query("SHOW INDEX FROM companies");
            $results['company_indexes'] = $stmt->rowCount();
            
            $stmt = $pdo->query("SHOW INDEX FROM electricity_bill");
            $results['electricity_indexes'] = $stmt->rowCount();
            
            $stmt = $pdo->query("SHOW INDEX FROM customer_meters");
            $results['meter_indexes'] = $stmt->rowCount();
            
            // Verify optimization files exist
            $results['cache_manager_exists'] = file_exists(dirname(__DIR__) . '/includes/core/CacheManager.php');
            $results['query_cache_exists'] = file_exists(dirname(__DIR__) . '/includes/core/QueryCacheManager.php');
            $results['page_cache_exists'] = file_exists(dirname(__DIR__) . '/includes/core/PageCacheManager.php');
            $results['performance_monitor_exists'] = file_exists(dirname(__DIR__) . '/includes/core/PerformanceMonitor.php');
            
            // Check asset bundles
            $results['core_css_exists'] = file_exists(dirname(__DIR__) . '/assets/bundles/core.min.css');
            $results['core_js_exists'] = file_exists(dirname(__DIR__) . '/assets/bundles/core.min.js');
            $results['plugins_js_exists'] = file_exists(dirname(__DIR__) . '/assets/bundles/plugins.min.js');
            
        } catch (Exception $e) {
            $results['error'] = $e->getMessage();
        }
        
        return $results;
    }
    
    private function generateRecommendations($report) {
        $recommendations = [];
        
        // Database recommendations
        if (isset($report['database']['issues']) && !empty($report['database']['issues'])) {
            $recommendations[] = "Database: " . implode(', ', $report['database']['issues']);
        }
        
        // Cache recommendations
        if (isset($report['cache']['cache_efficiency']) && $report['cache']['cache_efficiency'] < 80) {
            $recommendations[] = "Cache efficiency is low ({$report['cache']['cache_efficiency']}%). Consider clearing expired caches.";
        }
        
        // Memory recommendations
        if (isset($report['system']['memory_usage']) && $report['system']['memory_usage'] > $this->thresholds['memory_usage']) {
            $mb = round($report['system']['memory_usage'] / 1024 / 1024, 2);
            $recommendations[] = "High memory usage detected ({$mb}MB). Consider optimizing queries or clearing caches.";
        }
        
        // Optimization recommendations
        if (isset($report['optimization'])) {
            $opt = $report['optimization'];
            if (!$opt['cache_manager_exists']) {
                $recommendations[] = "CacheManager.php is missing. Performance optimizations may not be working.";
            }
            if (!$opt['core_css_exists'] || !$opt['core_js_exists']) {
                $recommendations[] = "Asset bundles are missing. Frontend performance may be degraded.";
            }
        }
        
        if (empty($recommendations)) {
            $recommendations[] = "System is performing optimally. No immediate action required.";
        }
        
        return $recommendations;
    }
    
    private function calculateHealthScore($report) {
        $score = 100;
        
        // Database performance (40 points)
        if (isset($report['database']['connection_time'])) {
            if ($report['database']['connection_time'] > $this->thresholds['db_connection']) {
                $score -= 20;
            }
            if ($report['database']['complex_query_time'] > $this->thresholds['query_execution']) {
                $score -= 20;
            }
        }
        
        // Cache performance (30 points)
        if (isset($report['cache']['cache_efficiency'])) {
            if ($report['cache']['cache_efficiency'] < 80) {
                $score -= 15;
            }
            if ($report['cache']['file_cache_time'] > $this->thresholds['cache_response']) {
                $score -= 15;
            }
        }
        
        // System resources (20 points)
        if (isset($report['system']['memory_usage'])) {
            if ($report['system']['memory_usage'] > $this->thresholds['memory_usage']) {
                $score -= 20;
            }
        }
        
        // Optimization effectiveness (10 points)
        if (isset($report['optimization'])) {
            $opt = $report['optimization'];
            $required_files = ['cache_manager_exists', 'query_cache_exists', 'core_css_exists', 'core_js_exists'];
            $missing_files = 0;
            foreach ($required_files as $file) {
                if (!isset($opt[$file]) || !$opt[$file]) {
                    $missing_files++;
                }
            }
            $score -= ($missing_files * 2.5); // 2.5 points per missing file
        }
        
        return max(0, min(100, $score));
    }
    
    private function saveReport($report) {
        $reportContent = "=== MyMediQ HMIS Daily Performance Report ===\n";
        $reportContent .= "Date: {$report['date']}\n";
        $reportContent .= "Timestamp: {$report['timestamp']}\n";
        $reportContent .= "Health Score: {$report['health_score']}/100\n\n";
        
        $reportContent .= "DATABASE PERFORMANCE:\n";
        if (isset($report['database'])) {
            $db = $report['database'];
            $reportContent .= "- Connection Time: " . number_format($db['connection_time'] ?? 0, 4) . "s\n";
            $reportContent .= "- Simple Query Time: " . number_format($db['simple_query_time'] ?? 0, 4) . "s\n";
            $reportContent .= "- Complex Query Time: " . number_format($db['complex_query_time'] ?? 0, 4) . "s\n";
            $reportContent .= "- Company Count: " . ($db['company_count'] ?? 'N/A') . "\n";
        }
        
        $reportContent .= "\nCACHE PERFORMANCE:\n";
        if (isset($report['cache'])) {
            $cache = $report['cache'];
            $reportContent .= "- File Cache Response: " . number_format($cache['file_cache_time'] ?? 0, 4) . "s\n";
            $reportContent .= "- Cache Efficiency: " . number_format($cache['cache_efficiency'] ?? 0, 2) . "%\n";
            $reportContent .= "- File Cache Files: " . ($cache['file_cache_stats']['total_files'] ?? 0) . "\n";
            $reportContent .= "- Query Cache Files: " . ($cache['query_cache_stats']['total_files'] ?? 0) . "\n";
            $reportContent .= "- Page Cache Files: " . ($cache['page_cache_stats']['total_files'] ?? 0) . "\n";
        }
        
        $reportContent .= "\nSYSTEM RESOURCES:\n";
        if (isset($report['system'])) {
            $sys = $report['system'];
            $reportContent .= "- Memory Usage: " . number_format(($sys['memory_usage'] ?? 0) / 1024 / 1024, 2) . " MB\n";
            $reportContent .= "- Peak Memory: " . number_format(($sys['memory_peak'] ?? 0) / 1024 / 1024, 2) . " MB\n";
            $reportContent .= "- PHP Version: " . ($sys['php_version'] ?? 'N/A') . "\n";
            $reportContent .= "- OPcache Enabled: " . ($sys['opcache_enabled'] ? 'Yes' : 'No') . "\n";
        }
        
        $reportContent .= "\nRECOMMENDATIONS:\n";
        foreach ($report['recommendations'] ?? [] as $recommendation) {
            $reportContent .= "- {$recommendation}\n";
        }
        
        $reportContent .= "\n" . str_repeat("=", 50) . "\n\n";
        
        file_put_contents($this->reportFile, $reportContent, FILE_APPEND | LOCK_EX);
    }
    
    private function logSummary($report) {
        $summary = date('Y-m-d H:i:s') . " [PERFORMANCE] ";
        $summary .= "Health: {$report['health_score']}/100, ";
        $summary .= "DB: " . number_format($report['database']['connection_time'] ?? 0, 4) . "s, ";
        $summary .= "Cache: " . number_format($report['cache']['cache_efficiency'] ?? 0, 1) . "%, ";
        $summary .= "Memory: " . number_format(($report['system']['memory_usage'] ?? 0) / 1024 / 1024, 1) . "MB";
        
        file_put_contents($this->logFile, $summary . "\n", FILE_APPEND | LOCK_EX);
    }
    
    private function logError($message) {
        $logMessage = date('Y-m-d H:i:s') . " [ERROR] " . $message . "\n";
        file_put_contents($this->logFile, $logMessage, FILE_APPEND | LOCK_EX);
    }
}

// Run the performance monitor
if (php_sapi_name() === 'cli' || defined('PERFORMANCE_MONITOR_MANUAL_RUN')) {
    $monitor = new AdvancedPerformanceMonitor();
    $monitor->runDailyAnalysis();
}
?>
