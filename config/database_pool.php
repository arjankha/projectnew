<?php
/**
 * Database Pool Manager for High-Volume Hospital System
 * Manages connection pooling and database optimization
 */

class DatabasePool {
    private static $pool = [];
    private static $config = null;
    private static $maxConnections = 20;
    private static $currentConnections = 0;
    private static $waitQueue = [];
    
    public static function init() {
        if (!self::$config) {
            require_once 'config.php';
            self::$config = [
                'host' => DB_HOST,
                'dbname' => DB_NAME,
                'username' => DB_USER,
                'password' => DB_PASS,
                'options' => [
                    PDO::ATTR_PERSISTENT => true,
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => false,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
                ]
            ];
        }
    }
    
    public static function getConnection() {
        self::init();
        
        // Try to reuse existing connection
        if (!empty(self::$pool)) {
            return array_pop(self::$pool);
        }
        
        // Create new connection if under limit
        if (self::$currentConnections < self::$maxConnections) {
            try {
                $dsn = "mysql:host=" . self::$config['host'] . ";dbname=" . self::$config['dbname'];
                $pdo = new PDO($dsn, self::$config['username'], self::$config['password'], self::$config['options']);
                
                // Optimize connection
                $pdo->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO'");
                $pdo->exec("SET SESSION transaction_isolation = 'READ-COMMITTED'");
                $pdo->exec("SET SESSION autocommit = 1");
                
                self::$currentConnections++;
                return $pdo;
            } catch (PDOException $e) {
                error_log("Database connection failed: " . $e->getMessage());
                throw new Exception("Database connection failed");
            }
        }
        
        // Wait for available connection (simple implementation)
        usleep(100000); // 100ms
        return self::getConnection();
    }
    
    public static function releaseConnection($pdo) {
        if ($pdo && self::$currentConnections > 0) {
            self::$pool[] = $pdo;
        }
    }
    
    public static function getStats() {
        return [
            'active_connections' => self::$currentConnections,
            'pooled_connections' => count(self::$pool),
            'max_connections' => self::$maxConnections,
            'wait_queue' => count(self::$waitQueue)
        ];
    }
    
    public static function optimizeDatabase() {
        $pdo = self::getConnection();
        
        // Create optimized indexes for high-volume queries
        $indexes = [
            "CREATE INDEX IF NOT EXISTS idx_appointments_date_status ON appointments (appointment_date, status)",
            "CREATE INDEX IF NOT EXISTS idx_appointments_patient_date ON appointments (patient_id, appointment_date)",
            "CREATE INDEX IF NOT EXISTS idx_appointments_doctor_date ON appointments (doctor_id, appointment_date)",
            "CREATE INDEX IF NOT EXISTS idx_patients_phone ON patients (phone)",
            "CREATE INDEX IF NOT EXISTS idx_patients_name ON patients (first_name, last_name)",
            "CREATE INDEX IF NOT EXISTS idx_queue_date_counter ON queue_management (queue_date, counter_id)",
            "CREATE INDEX IF NOT EXISTS idx_queue_status_number ON queue_management (status, queue_number)",
            "CREATE INDEX IF NOT EXISTS idx_appointment_slots_date_status ON appointment_slots (slot_date, status)",
            "CREATE INDEX IF NOT EXISTS idx_doctor_schedules_date_doctor ON doctor_schedules (schedule_date, doctor_id)"
        ];
        
        foreach ($indexes as $sql) {
            try {
                $pdo->exec($sql);
            } catch (PDOException $e) {
                error_log("Index creation failed: " . $e->getMessage());
            }
        }
        
        self::releaseConnection($pdo);
    }
}

// Wrapper function for backward compatibility
function getDatabaseConnection() {
    return DatabasePool::getConnection();
}
?>