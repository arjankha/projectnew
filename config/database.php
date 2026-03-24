<?php
// Environment Detection
$is_production = !in_array($_SERVER['HTTP_HOST'] ?? 'localhost', ['localhost', '127.0.0.1', '::1']);

// Database configuration
if ($is_production) {
    // Production Database Settings
    $db_config = [
        'host' => 'localhost', // Change to your production host
        'dbname' => 'mymediqhmis', // Change to your production database
        'username' => 'root', // Change to your production username  
        'password' => '', // Change to your production password
        'charset' => 'utf8mb4'
    ];
} else {
    // Local Development Settings
    $db_config = [
        'host' => 'localhost',
        'dbname' => 'mymediqhmis', // Updated database name
        'username' => 'root',       // Your database username
        'password' => '',           // Your database password
        'charset' => 'utf8mb4'
    ];
}

// Define application constants
if (!defined('APP_NAME')) {
    define('APP_NAME', 'MyMediQ HMIS');
}

function getDatabaseConnection() {
    global $db_config;
    
    try {
        // Try socket connection first (better for XAMPP), then fallback to host
        $socket_path = '/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock';
        if (file_exists($socket_path)) {
            $dsn = "mysql:unix_socket={$socket_path};dbname={$db_config['dbname']};charset={$db_config['charset']}";
        } else {
            $dsn = "mysql:host={$db_config['host']};dbname={$db_config['dbname']};charset={$db_config['charset']}";
        }
        
        $pdo = new PDO($dsn, $db_config['username'], $db_config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_PERSISTENT => true, // Enable connection pooling
            PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true // Enable buffered queries for compatibility
        ]);
        
        // Set MySQL timezone to match PHP timezone
        $php_timezone = date('P'); // Get PHP timezone offset (e.g., +03:00)
        $pdo->exec("SET time_zone = '$php_timezone'");
        
        return $pdo;
    } catch (PDOException $e) {
        throw new Exception("Database connection failed: " . $e->getMessage());
    }
}