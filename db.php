<?php
/**
 * Database Connection Module - OPTIMIZED
 * Handles database connection with error handling, connection pooling, and performance tuning
 */

// Database configuration
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'school_portal');
define('DB_PORT', getenv('DB_PORT') ?: 3306);

// Performance and optimization settings
define('DB_CHARSET', 'utf8mb4');
define('DB_TIMEOUT', 10);

$conn = null;
$connection_attempts = 3;
$attempt = 0;

try {
    // Create PDO connection with optimized DSN and options
    $dsn = sprintf(
        "mysql:host=%s;port=%d;dbname=%s;charset=%s",
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );
    
    // PDO options for better performance
    $options = [
        // Error handling
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        
        // Query optimization
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        
        // Connection pooling
        PDO::ATTR_PERSISTENT => false,
        
        // MySQL specific optimizations
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4",
        PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
        PDO::MYSQL_ATTR_DIRECT_QUERY => false,
        
        // Disable SSL if not needed (faster connections)
        // PDO::MYSQL_ATTR_SSL_CA => null,
        // PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => false,
        
        // Connection timeout
        PDO::ATTR_TIMEOUT => DB_TIMEOUT,
    ];
    
    // Retry logic for connection reliability
    while ($attempt < $connection_attempts && !$conn) {
        try {
            $conn = new PDO($dsn, DB_USER, DB_PASS, $options);
            break;
        } catch (PDOException $retry_error) {
            $attempt++;
            if ($attempt >= $connection_attempts) {
                throw $retry_error;
            }
            usleep(100000); // Wait 100ms before retry
        }
    }
    
    // Optimize MySQL connection settings for performance
    $conn->exec("SET SESSION sql_mode='STRICT_TRANS_TABLES'");
    $conn->exec("SET SESSION wait_timeout=28800");
    $conn->exec("SET SESSION max_allowed_packet=16777216");
    $conn->exec("SET SESSION innodb_lock_wait_timeout=50");
    
    // Test connection
    $result = $conn->query("SELECT 1");
    if (!$result) {
        throw new PDOException("Connection test failed");
    }
    
} catch (PDOException $e) {
    // Log error with timestamp
    $timestamp = date('Y-m-d H:i:s');
    $error_msg = "[$timestamp] Database Connection Error (Attempt $attempt/$connection_attempts): " . $e->getMessage();
    error_log($error_msg);
    
    // Log to file as well
    @mkdir(dirname(__FILE__) . '/logs', 0777, true);
    @file_put_contents(
        dirname(__FILE__) . '/logs/db_errors.log',
        $error_msg . "\n",
        FILE_APPEND | LOCK_EX
    );
    
    // Check if this is an API request
    $is_api = (strpos($_SERVER['REQUEST_URI'] ?? '', '_api.php') !== false || 
               isset($_GET['action']) || isset($_POST['action']));
    
    if ($is_api) {
        http_response_code(503);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'error' => 'Database connection failed',
            'message' => 'The system is currently unavailable. Please try again later.'
        ]);
    } else {
        http_response_code(500);
        echo "Database Connection Error: Cannot connect to the database. Please contact administrator.";
    }
    exit;
}

/**
 * Get database connection status
 * @return bool True if connection is active
 */
function isConnected() {
    global $conn;
    try {
        if (!$conn) return false;
        $result = $conn->query("SELECT 1");
        return $result !== false;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Get database statistics
 * @return array Database info
 */
function getDBStats() {
    global $conn;
    try {
        $version = $conn->query("SELECT VERSION()")->fetchColumn();
        $uptime = $conn->query("SHOW STATUS LIKE 'Uptime'")->fetchAll(PDO::FETCH_ASSOC);
        $threads = $conn->query("SHOW STATUS LIKE 'Threads_connected'")->fetchAll(PDO::FETCH_ASSOC);
        
        return [
            'version' => $version,
            'uptime' => $uptime[0]['Value'] ?? 'N/A',
            'threads' => $threads[0]['Value'] ?? 'N/A',
            'host' => DB_HOST,
            'port' => DB_PORT,
            'database' => DB_NAME
        ];
    } catch (Exception $e) {
        return null;
    }
}

// Connection pooling helper - reuse single connection from global scope
function getConnection() {
    global $conn;
    if (!isConnected()) {
        throw new Exception("Database connection lost");
    }
    return $conn;
}
?>
?>
