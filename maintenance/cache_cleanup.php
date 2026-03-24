#!/usr/bin/env php
<?php
/**
 * MyMediQ HMIS - Automatic Cache Maintenance Script
 * Run this script via cron job for automatic cache cleanup
 * 
 * Recommended cron schedule:
 * # Clean cache every hour
 * 0 * * * * /usr/bin/php /path/to/mymediq/maintenance/cache_cleanup.php
 * 
 * # Or run daily at 2 AM
 * 0 2 * * * /usr/bin/php /path/to/mymediq/maintenance/cache_cleanup.php --full
 */

// Change to the MyMediQ directory
chdir(dirname(__DIR__));

require_once 'config/config.php';
require_once 'includes/core/CacheManager.php';
require_once 'includes/core/QueryCacheManager.php';
require_once 'includes/core/PageCacheManager.php';

// Parse command line arguments
$options = getopt('', ['full', 'verbose', 'dry-run']);
$fullCleanup = isset($options['full']);
$verbose = isset($options['verbose']);
$dryRun = isset($options['dry-run']);

echo "🧹 MyMediQ Cache Maintenance Script\n";
echo "===================================\n";
echo "Started: " . date('Y-m-d H:i:s') . "\n";

if ($dryRun) {
    echo "🔍 DRY RUN MODE - No files will be deleted\n";
}

try {
    $cache = new CacheManager();
    $queryCache = new QueryCacheManager();
    $pageCache = new PageCacheManager();
    
    // Get initial statistics
    $initialStats = [
        'file_cache' => $cache->getStats(),
        'query_cache' => $queryCache->getCacheStats(),
        'page_cache' => $pageCache->getStats()
    ];
    
    if ($verbose) {
        echo "\n📊 Initial Cache Statistics:\n";
        echo "   File Cache: {$initialStats['file_cache']['total_files']} files ({$initialStats['file_cache']['total_size_mb']} MB)\n";
        echo "   Query Cache: {$initialStats['query_cache']['total_files']} files ({$initialStats['query_cache']['total_size_mb']} MB)\n";
        echo "   Page Cache: {$initialStats['page_cache']['total_files']} files ({$initialStats['page_cache']['total_size_mb']} MB)\n";
    }
    
    $totalCleaned = 0;
    
    if ($fullCleanup) {
        echo "\n🗑️  Performing FULL cache cleanup...\n";
        
        if (!$dryRun) {
            $cache->clear();
            $queryCache->clearQueryCache();
            $pageCache->clearAll();
        }
        
        if ($verbose) {
            echo "   ✅ All caches cleared\n";
        }
        
        $totalCleaned = $initialStats['file_cache']['total_files'] + 
                       $initialStats['query_cache']['total_files'] + 
                       $initialStats['page_cache']['total_files'];
    } else {
        echo "\n🧽 Performing expired cache cleanup...\n";
        
        // Clean only expired cache files
        if (!$dryRun) {
            $fileCacheCleaned = $cache->cleanup();
            $pageCacheCleaned = $pageCache->getStats()['expired_files'];
            
            // Clean expired page cache
            if ($pageCacheCleaned > 0) {
                $pageCache->clearAll(); // Simple approach for now
            }
            
            $totalCleaned = $fileCacheCleaned + $pageCacheCleaned;
        } else {
            $totalCleaned = $initialStats['file_cache']['expired_files'] + 
                           $initialStats['page_cache']['expired_files'];
        }
        
        if ($verbose) {
            echo "   ✅ Expired cache files cleaned: {$totalCleaned}\n";
        }
    }
    
    // Get final statistics
    if (!$dryRun) {
        $finalStats = [
            'file_cache' => $cache->getStats(),
            'query_cache' => $queryCache->getCacheStats(),
            'page_cache' => $pageCache->getStats()
        ];
        
        if ($verbose) {
            echo "\n📊 Final Cache Statistics:\n";
            echo "   File Cache: {$finalStats['file_cache']['total_files']} files ({$finalStats['file_cache']['total_size_mb']} MB)\n";
            echo "   Query Cache: {$finalStats['query_cache']['total_files']} files ({$finalStats['query_cache']['total_size_mb']} MB)\n";
            echo "   Page Cache: {$finalStats['page_cache']['total_files']} files ({$finalStats['page_cache']['total_size_mb']} MB)\n";
        }
    }
    
    // Log the maintenance activity
    $logFile = 'logs/maintenance.log';
    if (!is_dir('logs')) {
        mkdir('logs', 0755, true);
    }
    
    $logEntry = date('Y-m-d H:i:s') . " - Cache maintenance: {$totalCleaned} files cleaned" . 
                ($fullCleanup ? " (FULL)" : " (EXPIRED)") . 
                ($dryRun ? " (DRY RUN)" : "") . "\n";
    
    if (!$dryRun) {
        file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
    }
    
    echo "\n✅ Cache maintenance completed successfully!\n";
    echo "   Files processed: {$totalCleaned}\n";
    echo "   Completed: " . date('Y-m-d H:i:s') . "\n";
    
} catch (Exception $e) {
    echo "\n❌ Error during cache maintenance: " . $e->getMessage() . "\n";
    
    // Log the error
    $errorLog = 'logs/maintenance_errors.log';
    $errorEntry = date('Y-m-d H:i:s') . " - ERROR: " . $e->getMessage() . "\n";
    file_put_contents($errorLog, $errorEntry, FILE_APPEND | LOCK_EX);
    
    exit(1);
}

echo "\n🎯 Cache maintenance script finished.\n";
exit(0);
?>
