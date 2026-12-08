<?php
/**
 * Security Helpers - Password Hashing & CSRF Protection
 * 
 * Provides secure password hashing using bcrypt and CSRF token generation/validation
 */

// ============================================
// PASSWORD HELPERS
// ============================================

/**
 * Hash a password using bcrypt
 * @param string $password Plain text password
 * @return string Hashed password
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
}

/**
 * Verify a password against a hash
 * @param string $password Plain text password
 * @param string $hash Hash to verify against
 * @return bool True if password matches
 */
function verifyPassword($password, $hash) {
    // Check if it's a legacy plaintext password (no hash)
    if (strlen($hash) < 60 || strpos($hash, '$2') !== 0) {
        // Legacy plaintext - verify and upgrade on login
        return ($password === $hash);
    }
    
    // Verify bcrypt hash
    return password_verify($password, $hash);
}

/**
 * Check if a hash needs to be rehashed (for password upgrade)
 * @param string $hash Hash to check
 * @return bool True if should be rehashed
 */
function needsRehash($hash) {
    // If it's not a bcrypt hash, it needs rehashing
    if (strlen($hash) < 60 || strpos($hash, '$2') !== 0) {
        return true;
    }
    return password_needs_rehash($hash, PASSWORD_BCRYPT, ['cost' => 10]);
}

/**
 * Upgrade a legacy password to hashed version
 * @param PDO $conn Database connection
 * @param string $table Table name (student, teachers, canteen_sellers)
 * @param string $idField ID field name
 * @param string $id User ID
 * @param string $newHash New bcrypt hash
 */
function upgradePasswordHash($conn, $table, $idField, $id, $newHash) {
    try {
        $stmt = $conn->prepare("UPDATE $table SET password = ? WHERE $idField = ?");
        $stmt->execute([$newHash, $id]);
        return true;
    } catch (Exception $e) {
        error_log("Password upgrade failed: " . $e->getMessage());
        return false;
    }
}

// ============================================
// CSRF PROTECTION
// ============================================

/**
 * Generate a CSRF token and store in session
 * @return string CSRF token
 */
function generateCSRFToken() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    
    if (!isset($_SESSION['csrf_token_time'])) {
        $_SESSION['csrf_token_time'] = time();
    }
    
    return $_SESSION['csrf_token'];
}

/**
 * Validate a CSRF token
 * @param string $token Token to validate
 * @param int $timeout Token validity in seconds (default: 3600 = 1 hour)
 * @return bool True if valid
 */
function validateCSRFToken($token, $timeout = 3600) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (!isset($_SESSION['csrf_token']) || !isset($_SESSION['csrf_token_time'])) {
        return false;
    }
    
    // Check if token has expired
    if ((time() - $_SESSION['csrf_token_time']) > $timeout) {
        unset($_SESSION['csrf_token']);
        unset($_SESSION['csrf_token_time']);
        return false;
    }
    
    // Constant-time comparison to prevent timing attacks
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Get CSRF token for forms (creates new if not exists)
 * @return string CSRF token
 */
function getCSRFToken() {
    return generateCSRFToken();
}

/**
 * Generate HTML input for CSRF token
 * @return string HTML hidden input field
 */
function csrfField() {
    $token = generateCSRFToken();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Refresh CSRF token (for sensitive operations)
 * @return string New CSRF token
 */
function refreshCSRFToken() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $_SESSION['csrf_token_time'] = time();
    
    return $_SESSION['csrf_token'];
}

// ============================================
// RATE LIMITING
// ============================================

/**
 * Simple rate limiting using session
 * @param string $action Action identifier
 * @param int $maxAttempts Maximum attempts allowed
 * @param int $timeWindow Time window in seconds
 * @return bool True if allowed, false if rate limited
 */
function checkRateLimit($action, $maxAttempts = 5, $timeWindow = 300) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $key = 'rate_limit_' . $action;
    $now = time();
    
    if (!isset($_SESSION[$key])) {
        $_SESSION[$key] = [
            'attempts' => 0,
            'first_attempt' => $now,
            'last_attempt' => $now
        ];
    }
    
    $record = &$_SESSION[$key];
    
    // Reset if time window has passed
    if (($now - $record['first_attempt']) > $timeWindow) {
        $record = [
            'attempts' => 0,
            'first_attempt' => $now,
            'last_attempt' => $now
        ];
    }
    
    $record['attempts']++;
    $record['last_attempt'] = $now;
    
    return $record['attempts'] <= $maxAttempts;
}

/**
 * Clear rate limit for an action
 * @param string $action Action identifier
 */
function clearRateLimit($action) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $key = 'rate_limit_' . $action;
    unset($_SESSION[$key]);
}
