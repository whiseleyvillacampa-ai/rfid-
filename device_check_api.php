<?php
/**
 * Device Security API
 * Provides endpoints for checking multiple accounts, device sessions, and managing logins
 */

session_start();
require_once 'db.php';
require_once 'device_security.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'check_multiple_accounts':
            handleCheckMultipleAccounts();
            break;
            
        case 'get_user_devices':
            handleGetUserDevices();
            break;
            
        case 'get_device_info':
            handleGetDeviceInfo();
            break;
            
        case 'get_accounts_on_device':
            handleGetAccountsOnDevice();
            break;
            
        case 'check_suspicious_activity':
            handleCheckSuspiciousActivity();
            break;
            
        case 'get_session_summary':
            handleGetSessionSummary();
            break;
            
        case 'logout_device':
            handleLogoutDevice();
            break;
            
        case 'force_logout_device':
            handleForceLogoutDevice();
            break;
            
        case 'update_activity':
            handleUpdateActivity();
            break;
            
        case 'cleanup_sessions':
            handleCleanupSessions();
            break;
            
        default:
            echo json_encode(['error' => 'Invalid action']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

/**
 * Check if multiple accounts are logged in from current device
 */
function handleCheckMultipleAccounts() {
    global $conn;
    
    $current_user_id = $_GET['current_user_id'] ?? null;
    $accounts = checkMultipleAccountsOnDevice($conn, $current_user_id);
    
    echo json_encode([
        'success' => true,
        'has_multiple_accounts' => count($accounts) > 0,
        'accounts' => $accounts,
        'count' => count($accounts),
        'current_device' => [
            'ip' => getClientIp(),
            'fingerprint' => getDeviceFingerprint(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ]
    ]);
}

/**
 * Get all devices for a specific user
 */
function handleGetUserDevices() {
    global $conn;
    
    $user_id = $_GET['user_id'] ?? null;
    
    if (!$user_id) {
        http_response_code(400);
        echo json_encode(['error' => 'user_id is required']);
        return;
    }
    
    $devices = getUserDevices($conn, $user_id);
    
    echo json_encode([
        'success' => true,
        'user_id' => $user_id,
        'devices' => $devices,
        'device_count' => count($devices)
    ]);
}

/**
 * Get information about current device
 */
function handleGetDeviceInfo() {
    $fingerprint = getDeviceFingerprint();
    
    echo json_encode([
        'success' => true,
        'device' => [
            'fingerprint' => $fingerprint,
            'ip_address' => getClientIp(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'timestamp' => date('Y-m-d H:i:s')
        ]
    ]);
}

/**
 * Get all accounts currently logged in from a specific device
 */
function handleGetAccountsOnDevice() {
    global $conn;
    
    $device_fingerprint = $_GET['device_fingerprint'] ?? null;
    
    if (!$device_fingerprint) {
        // Use current device fingerprint if not specified
        $device_fingerprint = getDeviceFingerprint();
    }
    
    $accounts = getAccountsOnDevice($conn, $device_fingerprint);
    
    echo json_encode([
        'success' => true,
        'device_fingerprint' => $device_fingerprint,
        'accounts' => $accounts,
        'account_count' => count($accounts)
    ]);
}

/**
 * Check for suspicious login activity (multiple devices in short time)
 */
function handleCheckSuspiciousActivity() {
    global $conn;
    
    $user_id = $_GET['user_id'] ?? null;
    $time_window = intval($_GET['time_window'] ?? 30);
    
    if (!$user_id) {
        http_response_code(400);
        echo json_encode(['error' => 'user_id is required']);
        return;
    }
    
    $suspicious = checkSuspiciousActivity($conn, $user_id, $time_window);
    
    echo json_encode([
        'success' => true,
        'user_id' => $user_id,
        'time_window_minutes' => $time_window,
        'suspicious_activity' => $suspicious,
        'is_suspicious' => count($suspicious) > 0,
        'activity_count' => count($suspicious)
    ]);
}

/**
 * Get overall session statistics
 */
function handleGetSessionSummary() {
    global $conn;
    
    // Check if user is admin - STRICT check, no URL parameter bypass allowed
    $is_admin = (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin') ||
                (isset($_SESSION['teacher_id']) && isset($_SESSION['teacher_is_admin']) && 
                 $_SESSION['teacher_is_admin'] === 1 && is_int($_SESSION['teacher_is_admin']));
    
    // SECURITY: Do NOT allow admin parameter in GET/POST - this was a vulnerability
    if (!$is_admin) {
        http_response_code(403);
        echo json_encode(['error' => 'Insufficient permissions']);
        return;
    }
    
    $summary = getDeviceSessionSummary($conn);
    
    echo json_encode([
        'success' => true,
        'summary' => $summary,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}

/**
 * Log out current device session
 */
function handleLogoutDevice() {
    global $conn;
    
    $session_id = $_POST['session_id'] ?? session_id();
    
    $result = logDeviceLogout($conn, $session_id);
    
    echo json_encode([
        'success' => $result,
        'message' => $result ? 'Device session logged out' : 'Failed to log out device session'
    ]);
}

/**
 * Force logout all sessions from a device (admin only)
 */
function handleForceLogoutDevice() {
    global $conn;
    
    // Check if user is admin
    if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Admin access required']);
        return;
    }
    
    $device_fingerprint = $_POST['device_fingerprint'] ?? null;
    $exclude_user_id = $_POST['exclude_user_id'] ?? null;
    
    if (!$device_fingerprint) {
        http_response_code(400);
        echo json_encode(['error' => 'device_fingerprint is required']);
        return;
    }
    
    $count = forceLogoutDevice($conn, $device_fingerprint, $exclude_user_id);
    
    echo json_encode([
        'success' => true,
        'device_fingerprint' => $device_fingerprint,
        'sessions_terminated' => $count,
        'message' => "$count session(s) terminated"
    ]);
}

/**
 * Update session activity (keep-alive)
 */
function handleUpdateActivity() {
    global $conn;
    
    $session_id = $_POST['session_id'] ?? session_id();
    
    $result = updateSessionActivity($conn, $session_id);
    
    echo json_encode([
        'success' => $result,
        'message' => $result ? 'Activity updated' : 'Failed to update activity'
    ]);
}

/**
 * Cleanup old/inactive sessions (admin only)
 */
function handleCleanupSessions() {
    global $conn;
    
    // Check if user is admin
    if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Admin access required']);
        return;
    }
    
    $hours = intval($_POST['hours'] ?? 24);
    
    $count = cleanupOldSessions($conn, $hours);
    
    echo json_encode([
        'success' => true,
        'hours_threshold' => $hours,
        'sessions_cleaned' => $count,
        'message' => "$count session(s) cleaned up"
    ]);
}
?>
