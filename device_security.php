<?php
/**
 * Device Security Module
 * Checks for multiple accounts logged in from a single device
 * Tracks device fingerprints and session information
 */

require_once 'db.php';

/**
 * Generate a device fingerprint based on IP address and user agent
 * @return string Device fingerprint hash
 */
function getDeviceFingerprint() {
    $ip = getClientIp();
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    
    // Create a fingerprint hash combining IP and User Agent
    $fingerprint = hash('sha256', $ip . '|' . $userAgent);
    return $fingerprint;
}

/**
 * Get the client's IP address
 * @return string Client IP address
 */
function getClientIp() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
    return trim($ip);
}

/**
 * Log a user login to a specific device
 * @param PDO $conn Database connection
 * @param string $user_id User identifier (student_id, teacher_id, seller_id, etc.)
 * @param string $user_type Type of user (student, teacher, admin, seller)
 * @param string $session_id PHP session ID
 * @return bool True if logged successfully
 */
function logDeviceLogin($conn, $user_id, $user_type, $session_id = null) {
    try {
        if ($session_id === null) {
            $session_id = session_id();
        }
        
        $device_fingerprint = getDeviceFingerprint();
        $ip_address = getClientIp();
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        
        // Create the session table if it doesn't exist
        ensureSessionTableExists($conn);
        
        // Check if this session already exists
        $check_stmt = $conn->prepare("SELECT id FROM device_sessions WHERE session_id = ?");
        $check_stmt->execute([$session_id]);
        
        if ($check_stmt->rowCount() > 0) {
            // Update existing session instead of inserting
            $update_stmt = $conn->prepare("
                UPDATE device_sessions 
                SET user_id = ?, user_type = ?, device_fingerprint = ?, 
                    ip_address = ?, user_agent = ?, last_activity = NOW()
                WHERE session_id = ?
            ");
            
            return $update_stmt->execute([
                $user_id,
                $user_type,
                $device_fingerprint,
                $ip_address,
                $user_agent,
                $session_id
            ]);
        } else {
            // Insert new session record
            $stmt = $conn->prepare("
                INSERT INTO device_sessions 
                (user_id, user_type, device_fingerprint, ip_address, user_agent, session_id, login_time, last_activity)
                VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())
            ");
            
            return $stmt->execute([
                $user_id,
                $user_type,
                $device_fingerprint,
                $ip_address,
                $user_agent,
                $session_id
            ]);
        }
    } catch (Exception $e) {
        error_log("Device login logging error: " . $e->getMessage());
        return false;
    }
}

/**
 * Check if there are multiple accounts logged in from a single device
 * @param PDO $conn Database connection
 * @param string $current_user_id Current user ID (optional, to exclude from check)
 * @return array Array of concurrent sessions from the same device
 */
function checkMultipleAccountsOnDevice($conn, $current_user_id = null) {
    try {
        ensureSessionTableExists($conn);
        
        $device_fingerprint = getDeviceFingerprint();
        
        // Get all active sessions for this device (from last 24 hours)
        $query = "
            SELECT user_id, user_type, ip_address, login_time, last_activity
            FROM device_sessions
            WHERE device_fingerprint = ?
            AND last_activity > DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ";
        
        $params = [$device_fingerprint];
        
        if ($current_user_id !== null) {
            $query .= " AND user_id != ?";
            $params[] = $current_user_id;
        }
        
        $query .= " ORDER BY login_time DESC";
        
        $stmt = $conn->prepare($query);
        $stmt->execute($params);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Multiple accounts check error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get all active devices for a specific user
 * @param PDO $conn Database connection
 * @param string $user_id User identifier
 * @return array Array of devices with login information
 */
function getUserDevices($conn, $user_id) {
    try {
        ensureSessionTableExists($conn);
        
        $stmt = $conn->prepare("
            SELECT DISTINCT 
                device_fingerprint, 
                ip_address, 
                user_agent, 
                COUNT(*) as concurrent_accounts,
                MIN(login_time) as first_login,
                MAX(last_activity) as last_activity
            FROM device_sessions
            WHERE user_id = ?
            AND last_activity > DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY device_fingerprint, ip_address
            ORDER BY last_activity DESC
        ");
        
        $stmt->execute([$user_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Get user devices error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get all accounts currently logged in from a specific device
 * @param PDO $conn Database connection
 * @param string $device_fingerprint Device fingerprint to check
 * @return array Array of accounts logged in from this device
 */
function getAccountsOnDevice($conn, $device_fingerprint) {
    try {
        ensureSessionTableExists($conn);
        
        $stmt = $conn->prepare("
            SELECT DISTINCT user_id, user_type, login_time, last_activity
            FROM device_sessions
            WHERE device_fingerprint = ?
            AND last_activity > DATE_SUB(NOW(), INTERVAL 24 HOUR)
            ORDER BY login_time DESC
        ");
        
        $stmt->execute([$device_fingerprint]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Get accounts on device error: " . $e->getMessage());
        return [];
    }
}

/**
 * Update last activity timestamp for active sessions
 * @param PDO $conn Database connection
 * @param string $session_id PHP session ID
 * @return bool True if updated successfully
 */
function updateSessionActivity($conn, $session_id = null) {
    try {
        if ($session_id === null) {
            $session_id = session_id();
        }
        
        ensureSessionTableExists($conn);
        
        $stmt = $conn->prepare("
            UPDATE device_sessions
            SET last_activity = NOW()
            WHERE session_id = ?
        ");
        
        return $stmt->execute([$session_id]);
    } catch (Exception $e) {
        error_log("Update session activity error: " . $e->getMessage());
        return false;
    }
}

/**
 * Log out a device session
 * @param PDO $conn Database connection
 * @param string $session_id PHP session ID (optional, defaults to current session)
 * @return bool True if logged out successfully
 */
function logDeviceLogout($conn, $session_id = null) {
    try {
        if ($session_id === null) {
            $session_id = session_id();
        }
        
        ensureSessionTableExists($conn);
        
        $stmt = $conn->prepare("
            DELETE FROM device_sessions
            WHERE session_id = ?
        ");
        
        return $stmt->execute([$session_id]);
    } catch (Exception $e) {
        error_log("Device logout error: " . $e->getMessage());
        return false;
    }
}

/**
 * Force logout all sessions from a specific device
 * @param PDO $conn Database connection
 * @param string $device_fingerprint Device fingerprint
 * @param string $exclude_user_id Optional user ID to exclude from logout
 * @return int Number of sessions terminated
 */
function forceLogoutDevice($conn, $device_fingerprint, $exclude_user_id = null) {
    try {
        ensureSessionTableExists($conn);
        
        $query = "DELETE FROM device_sessions WHERE device_fingerprint = ?";
        $params = [$device_fingerprint];
        
        if ($exclude_user_id !== null) {
            $query .= " AND user_id != ?";
            $params[] = $exclude_user_id;
        }
        
        $stmt = $conn->prepare($query);
        $stmt->execute($params);
        
        return $stmt->rowCount();
    } catch (Exception $e) {
        error_log("Force logout device error: " . $e->getMessage());
        return 0;
    }
}

/**
 * Clean up old/inactive sessions
 * @param PDO $conn Database connection
 * @param int $hours Hours of inactivity threshold (default: 24)
 * @return int Number of sessions cleaned up
 */
function cleanupOldSessions($conn, $hours = 24) {
    try {
        ensureSessionTableExists($conn);
        
        $stmt = $conn->prepare("
            DELETE FROM device_sessions
            WHERE last_activity < DATE_SUB(NOW(), INTERVAL ? HOUR)
        ");
        
        $stmt->execute([$hours]);
        return $stmt->rowCount();
    } catch (Exception $e) {
        error_log("Cleanup sessions error: " . $e->getMessage());
        return 0;
    }
}

/**
 * Check if a user has suspicious login activity (multiple devices in short time)
 * @param PDO $conn Database connection
 * @param string $user_id User identifier
 * @param int $time_window Minutes to check (default: 30)
 * @return array Array of suspicious activities or empty if none
 */
function checkSuspiciousActivity($conn, $user_id, $time_window = 30) {
    try {
        ensureSessionTableExists($conn);
        
        $stmt = $conn->prepare("
            SELECT device_fingerprint, ip_address, login_time, COUNT(*) as logins
            FROM device_sessions
            WHERE user_id = ?
            AND login_time > DATE_SUB(NOW(), INTERVAL ? MINUTE)
            GROUP BY device_fingerprint, ip_address
            HAVING COUNT(*) > 1
            ORDER BY login_time DESC
        ");
        
        $stmt->execute([$user_id, $time_window]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Check suspicious activity error: " . $e->getMessage());
        return [];
    }
}

/**
 * Ensure the device_sessions table exists
 * @param PDO $conn Database connection
 * @return bool True if table exists or was created
 */
function ensureSessionTableExists($conn) {
    try {
        $conn->exec("
            CREATE TABLE IF NOT EXISTS device_sessions (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id VARCHAR(50) NOT NULL,
                user_type VARCHAR(20) NOT NULL,
                device_fingerprint VARCHAR(64) NOT NULL,
                ip_address VARCHAR(45),
                user_agent TEXT,
                session_id VARCHAR(255),
                login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_device (device_fingerprint),
                INDEX idx_user (user_id),
                INDEX idx_session (session_id),
                INDEX idx_activity (last_activity)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        return true;
    } catch (Exception $e) {
        error_log("Table creation error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get a formatted summary of device session activity
 * @param PDO $conn Database connection
 * @return array Summary statistics
 */
function getDeviceSessionSummary($conn) {
    try {
        ensureSessionTableExists($conn);
        
        $stmt = $conn->prepare("
            SELECT 
                COUNT(DISTINCT user_id) as total_users,
                COUNT(DISTINCT device_fingerprint) as total_devices,
                COUNT(DISTINCT CASE WHEN last_activity > DATE_SUB(NOW(), INTERVAL 1 HOUR) THEN device_fingerprint END) as active_devices,
                COUNT(*) as total_sessions
            FROM device_sessions
            WHERE last_activity > DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ");
        
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Get session summary error: " . $e->getMessage());
        return null;
    }
}

?>
