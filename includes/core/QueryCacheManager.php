<?php
/**
 * Advanced Query Cache Manager for MyMediQ HMIS
 * Provides intelligent query result caching with automatic invalidation
 */

// Include required dependencies
require_once __DIR__ . '/CacheManager.php';
require_once __DIR__ . '/PerformanceMonitor.php';

class QueryCacheManager {
    private $cache;
    private $queryHashes = [];
    private $tableDependencies = [];
    
    public function __construct() {
        $this->cache = new CacheManager();
    }
    
    /**
     * Execute a cached query with automatic invalidation
     */
    public function cachedQuery($pdo, $query, $params = [], $ttl = 3600, $dependencies = []) {
        $cacheKey = $this->generateCacheKey($query, $params);
        
        // Check if we have cached results
        $cachedResult = $this->cache->get($cacheKey);
        if ($cachedResult !== false) {
            return $cachedResult;
        }
        
        // Execute the query
        $queryData = PerformanceMonitor::startQuery($query, $params);
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        PerformanceMonitor::endQuery($queryData);
        
        // Cache the results with dependencies
        $this->cache->set($cacheKey, $results, $ttl);
        $this->registerDependencies($cacheKey, $dependencies);
        
        return $results;
    }
    
    /**
     * Get cached companies for electricity billing
     */
    public function getElectricityCompanies($pdo) {
        return $this->cachedQuery(
            $pdo,
            "SELECT c.id, c.name, COUNT(cm.id) as meter_count
             FROM companies c 
             LEFT JOIN customer_meters cm ON c.id = cm.company_id 
             WHERE c.is_electricity_bill = 1 AND c.type = 'customer' AND c.deleted_at IS NULL
             GROUP BY c.id, c.name 
             ORDER BY c.name",
            [],
            1800, // 30 minutes cache
            ['companies', 'customer_meters']
        );
    }
    
    /**
     * Get cached electricity bill summary
     */
    public function getElectricityBillSummary($pdo, $year, $month) {
        return $this->cachedQuery(
            $pdo,
            "SELECT eb.*, c.name as company_name, c.address as company_address
             FROM electricity_bill eb
             JOIN companies c ON eb.company_id = c.id
             WHERE eb.bill_year = ? AND eb.bill_month = ?
             ORDER BY c.name",
            [$year, $month],
            3600, // 1 hour cache
            ['electricity_bill', 'companies']
        );
    }
    
    /**
     * Get cached payment statistics
     */
    public function getPaymentStats($pdo, $dateFrom, $dateTo) {
        return $this->cachedQuery(
            $pdo,
            "SELECT 
                COUNT(*) as total_transactions,
                SUM(payment_amount) as total_amount,
                SUM(CASE WHEN payment_method = 'cash' THEN payment_amount ELSE 0 END) as cash_total,
                SUM(CASE WHEN payment_method = 'cheque' THEN payment_amount ELSE 0 END) as cheque_total,
                COUNT(CASE WHEN payment_method = 'cash' THEN 1 END) as cash_count,
                COUNT(CASE WHEN payment_method = 'cheque' THEN 1 END) as cheque_count
             FROM electricity_payments 
             WHERE DATE(payment_date) BETWEEN ? AND ?",
            [$dateFrom, $dateTo],
            900, // 15 minutes cache for stats
            ['electricity_payments']
        );
    }
    
    /**
     * Invalidate cache based on table changes
     */
    public function invalidateTableCache($tableName) {
        if (isset($this->tableDependencies[$tableName])) {
            foreach ($this->tableDependencies[$tableName] as $cacheKey) {
                $this->cache->delete($cacheKey);
            }
            unset($this->tableDependencies[$tableName]);
        }
    }
    
    /**
     * Smart cache invalidation for common operations
     */
    public function invalidateElectricityCache() {
        $this->invalidateTableCache('companies');
        $this->invalidateTableCache('customer_meters');
        $this->invalidateTableCache('electricity_bill');
        $this->invalidateTableCache('electricity_payments');
    }
    
    /**
     * Generate consistent cache key from query and parameters
     */
    private function generateCacheKey($query, $params) {
        $normalizedQuery = preg_replace('/\s+/', ' ', trim($query));
        return 'query_' . md5($normalizedQuery . serialize($params));
    }
    
    /**
     * Register table dependencies for cache invalidation
     */
    private function registerDependencies($cacheKey, $dependencies) {
        foreach ($dependencies as $table) {
            if (!isset($this->tableDependencies[$table])) {
                $this->tableDependencies[$table] = [];
            }
            $this->tableDependencies[$table][] = $cacheKey;
        }
    }
    
    /**
     * Get cache statistics
     */
    public function getCacheStats() {
        $stats = $this->cache->getStats();
        $stats['query_cache_dependencies'] = count($this->tableDependencies);
        return $stats;
    }
    
    /**
     * Clear all query cache
     */
    public function clearQueryCache() {
        $this->cache->clear();
        $this->tableDependencies = [];
    }
}
?>
