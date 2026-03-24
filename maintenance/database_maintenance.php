#!/usr/bin/env php
<?php
/**
 * MyMediQ HMIS - Database Maintenance Script
 * 
 * Recommended cron schedule:
 * # Run database maintenance weekly (Sunday 3 AM)
 * 0 3 * * 0 /usr/bin/php /path/to/mymediq/maintenance/database_maintenance.php
 */

chdir(dirname(__DIR__));

require_once 'config/config.php';
require_once 'config/database.php';

$options = getopt('', ['optimize', 'analyze', 'verbose', 'dry-run']);
$optimize = isset($options['optimize']);
$analyze = isset($options['analyze']) || $optimize;
$verbose = isset($options['verbose']);
$dryRun = isset($options['dry-run']);

echo "🗄️  MyMediQ Database Maintenance Script\n";
echo "========================================\n";
echo "Started: " . date('Y-m-d H:i:s') . "\n";

if ($dryRun) {
    echo "🔍 DRY RUN MODE - No database changes will be made\n";
}

try {
    $pdo = getDatabaseConnection();
    
    // Get list of tables
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "\n📊 Found " . count($tables) . " tables to maintain\n";
    
    $maintenanceStats = [
        'tables_analyzed' => 0,
        'tables_optimized' => 0,
        'space_saved' => 0,
        'indexes_checked' => 0
    ];
    
    foreach ($tables as $table) {
        if ($verbose) {
            echo "\n🔧 Processing table: {$table}\n";
        }
        
        // Analyze table
        if ($analyze && !$dryRun) {
            $stmt = $pdo->query("ANALYZE TABLE `{$table}`");
            $result = $stmt->fetch();
            
            if ($verbose) {
                echo "   📈 Analysis: " . $result['Msg_text'] . "\n";
            }
            
            $maintenanceStats['tables_analyzed']++;
        }
        
        // Optimize table
        if ($optimize && !$dryRun) {
            $beforeStmt = $pdo->query("SHOW TABLE STATUS LIKE '{$table}'");
            $beforeStats = $beforeStmt->fetch();
            $beforeSize = $beforeStats['Data_length'] + $beforeStats['Index_length'];
            
            $stmt = $pdo->query("OPTIMIZE TABLE `{$table}`");
            $result = $stmt->fetch();
            
            $afterStmt = $pdo->query("SHOW TABLE STATUS LIKE '{$table}'");
            $afterStats = $afterStmt->fetch();
            $afterSize = $afterStats['Data_length'] + $afterStats['Index_length'];
            
            $spaceSaved = $beforeSize - $afterSize;
            $maintenanceStats['space_saved'] += $spaceSaved;
            
            if ($verbose) {
                echo "   🗜️  Optimization: " . $result['Msg_text'] . "\n";
                if ($spaceSaved > 0) {
                    echo "   💾 Space saved: " . number_format($spaceSaved / 1024, 2) . " KB\n";
                }
            }
            
            $maintenanceStats['tables_optimized']++;
        }
        
        // Check indexes
        $stmt = $pdo->query("SHOW INDEX FROM `{$table}`");
        $indexes = $stmt->fetchAll();
        $maintenanceStats['indexes_checked'] += count($indexes);
        
        if ($verbose && count($indexes) > 0) {
            echo "   🔑 Indexes: " . count($indexes) . " found\n";
        }
    }
    
    // Check for slow queries (if log is enabled)
    if ($verbose) {
        echo "\n🐌 Checking for slow queries...\n";
        try {
            $stmt = $pdo->query("SHOW VARIABLES LIKE 'slow_query_log'");
            $slowLog = $stmt->fetch();
            
            if ($slowLog && $slowLog['Value'] == 'ON') {
                echo "   ✅ Slow query log is enabled\n";
            } else {
                echo "   ⚠️  Slow query log is disabled - consider enabling for production monitoring\n";
            }
        } catch (Exception $e) {
            echo "   ⚠️  Could not check slow query log status\n";
        }
    }
    
    // Database size information
    $stmt = $pdo->query("
        SELECT 
            ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS 'Database Size (MB)',
            ROUND(SUM(data_free) / 1024 / 1024, 2) AS 'Free Space (MB)'
        FROM information_schema.tables 
        WHERE table_schema = DATABASE()
    ");
    $sizeInfo = $stmt->fetch();
    
    // Log maintenance activity
    $logFile = 'logs/database_maintenance.log';
    if (!is_dir('logs')) {
        mkdir('logs', 0755, true);
    }
    
    $logEntry = date('Y-m-d H:i:s') . " - Database maintenance completed:\n" .
                "  Tables analyzed: {$maintenanceStats['tables_analyzed']}\n" .
                "  Tables optimized: {$maintenanceStats['tables_optimized']}\n" .
                "  Space saved: " . number_format($maintenanceStats['space_saved'] / 1024, 2) . " KB\n" .
                "  Indexes checked: {$maintenanceStats['indexes_checked']}\n" .
                "  Database size: {$sizeInfo['Database Size (MB)']} MB\n" .
                "  Free space: {$sizeInfo['Free Space (MB)']} MB\n\n";
    
    if (!$dryRun) {
        file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
    }
    
    echo "\n✅ Database maintenance completed successfully!\n";
    echo "\n📈 Maintenance Summary:\n";
    echo "   Tables analyzed: {$maintenanceStats['tables_analyzed']}\n";
    echo "   Tables optimized: {$maintenanceStats['tables_optimized']}\n";
    echo "   Space saved: " . number_format($maintenanceStats['space_saved'] / 1024, 2) . " KB\n";
    echo "   Indexes checked: {$maintenanceStats['indexes_checked']}\n";
    echo "\n📊 Database Information:\n";
    echo "   Total size: {$sizeInfo['Database Size (MB)']} MB\n";
    echo "   Free space: {$sizeInfo['Free Space (MB)']} MB\n";
    
} catch (Exception $e) {
    echo "\n❌ Error during database maintenance: " . $e->getMessage() . "\n";
    
    $errorLog = 'logs/database_maintenance_errors.log';
    $errorEntry = date('Y-m-d H:i:s') . " - ERROR: " . $e->getMessage() . "\n";
    file_put_contents($errorLog, $errorEntry, FILE_APPEND | LOCK_EX);
    
    exit(1);
}

echo "\nCompleted: " . date('Y-m-d H:i:s') . "\n";
exit(0);
?>
