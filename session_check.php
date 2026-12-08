<?php
/**
 * Session Validation API
 * Checks if current server-side session is still valid
 * Used for handling page refresh and detecting expired sessions
 */

session_start();
require_once 'db.php';

header('Content-Type: application/json');

// Ensure all errors are caught and returned as JSON
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $errstr,
        'debug' => [
            'file' => $errfile,
            'line' => $errline
        ]
    ]);
    exit;
});

set_exception_handler(function($exception) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Exception: ' . $exception->getMessage(),
        'debug' => [
            'file' => $exception->getFile(),
            'line' => $exception->getLine()
        ]
    ]);
    exit;
});

// Check if database connection failed
if (!isset($conn)) {
    http_response_code(503);
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed'
    ]);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'validate':
            handleValidateSession();
            break;
            
        case 'check_expired':
            handleCheckExpired();
            break;
            
        case 'destroy':
            handleDestroySession();
            break;
            
        default:
            echo json_encode(['error' => 'Invalid action']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

/**
 * Validate current session - check if user is still logged in on server
 */
function handleValidateSession() {
    $user_type = $_SESSION['user_type'] ?? null;
    $is_valid = false;
    $user_info = [];
    
    if ($user_type === 'student') {
        $student_id = $_SESSION['student_id'] ?? null;
        if ($student_id) {
            $is_valid = true;
            $user_info = [
                'user_id' => $student_id,
                'student_id' => $student_id,
                'user_type' => 'student',
                'name' => $_SESSION['student_name'] ?? 'Student',
                'student_name' => $_SESSION['student_name'] ?? 'Student'
            ];
        }
    } elseif ($user_type === 'teacher') {
        $teacher_id = $_SESSION['teacher_id'] ?? null;
        if ($teacher_id) {
            $is_valid = true;
            $user_info = [
                'user_id' => $teacher_id,
                'teacher_id' => $teacher_id,
                'user_type' => 'teacher',
                'name' => $_SESSION['teacher_name'] ?? 'Teacher',
                'teacher_name' => $_SESSION['teacher_name'] ?? 'Teacher',
                'teacher_is_admin' => $_SESSION['teacher_is_admin'] ?? 0,
                'teacher_advisor_section' => $_SESSION['teacher_advisor_section'] ?? null,
                'teacher_has_subject_assignment' => $_SESSION['teacher_has_subject_assignment'] ?? 0
            ];
        }
    } elseif ($user_type === 'admin') {
        $admin_id = $_SESSION['admin_id'] ?? null;
        if ($admin_id) {
            $is_valid = true;
            $user_info = [
                'user_id' => $admin_id,
                'user_type' => 'admin',
                'name' => $_SESSION['admin_name'] ?? 'Admin'
            ];
        }
    } elseif ($user_type === 'seller') {
        $seller_id = $_SESSION['seller_id'] ?? null;
        if ($seller_id) {
            $is_valid = true;
            $user_info = [
                'user_id' => $seller_id,
                'user_type' => 'seller',
                'name' => $_SESSION['seller_name'] ?? $_SESSION['store_name'] ?? 'Seller'
            ];
        }
    }
    
    echo json_encode([
        'valid' => $is_valid,
        'session_exists' => !empty($_SESSION),
        'user_info' => $user_info,
        'session_id' => session_id(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}

/**
 * Check if session has expired since last activity
 */
function handleCheckExpired() {
    global $conn;
    
    $timeout = intval($_GET['timeout'] ?? 1800); // 30 minutes default
    $last_activity = $_SESSION['last_activity'] ?? time();
    $current_time = time();
    $elapsed = $current_time - $last_activity;
    
    $is_expired = ($elapsed > $timeout);
    
    // Update last activity
    $_SESSION['last_activity'] = time();
    
    echo json_encode([
        'expired' => $is_expired,
        'elapsed_seconds' => $elapsed,
        'timeout_seconds' => $timeout,
        'user_type' => $_SESSION['user_type'] ?? null,
        'session_exists' => !empty($_SESSION)
    ]);
}

/**
 * Destroy current session
 */
function handleDestroySession() {
    global $conn;
    
    // If device security is enabled, log the logout
    if (file_exists('device_security.php')) {
        require_once 'device_security.php';
        logDeviceLogout($conn, session_id());
    }
    
    // Destroy session
    session_destroy();
    
    echo json_encode([
        'success' => true,
        'message' => 'Session destroyed'
    ]);
}

/**
 * Force redirect to login if session is invalid
 * Called by pages that require authentication
 */
function requireLogin() {
    $user_type = $_SESSION['user_type'] ?? null;
    
    if (!$user_type) {
        // Return JSON for AJAX requests
        if (isAjaxRequest()) {
            http_response_code(401);
            echo json_encode([
                'error' => 'Session expired',
                'redirect' => 'unified_login.html'
            ]);
        } else {
            // Redirect to login for direct page access
            header('Location: unified_login.html');
        }
        exit;
    }
    
    // Verify user info exists based on user type
    if ($user_type === 'student' && empty($_SESSION['student_id'])) {
        redirectToLogin('unified_login.html');
    } elseif ($user_type === 'teacher' && empty($_SESSION['teacher_id'])) {
        redirectToLogin('unified_login.html');
    } elseif ($user_type === 'admin' && empty($_SESSION['admin_id'])) {
        redirectToLogin('unified_login.html');
    } elseif ($user_type === 'seller' && empty($_SESSION['seller_id'])) {
        redirectToLogin('unified_login.html');
    }
}

/**
 * Check if request is AJAX
 */
function isAjaxRequest() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Redirect to login page
 */
function redirectToLogin($page = 'unified_login.html') {
    if (isAjaxRequest()) {
        http_response_code(401);
        echo json_encode([
            'error' => 'Session expired',
            'redirect' => $page
        ]);
    } else {
        header('Location: ' . $page);
    }
    exit;
}
?>
