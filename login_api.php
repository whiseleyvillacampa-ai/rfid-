<?php
session_start();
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

require_once 'db.php';

// Check if database connection failed
if (!isset($conn)) {
    http_response_code(503);
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed'
    ]);
    exit;
}

require_once 'device_security.php';

// Initialize password feature files if they don't exist
if (!file_exists(__DIR__ . '/student_password_api.php')) {
    $password_api_content = <<<'PHPEOF'
<?php
session_start();
header('Content-Type: application/json');

// Check if student is logged in
if (!isset($_SESSION['student_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'error' => 'Not authenticated'
    ]);
    exit;
}

require 'db.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$student_id = $_SESSION['student_id'];

try {
    if ($action === 'change_password') {
        // Validate required fields
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'All fields are required'
            ]);
            exit;
        }

        // Validate password confirmation
        if ($new_password !== $confirm_password) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'New passwords do not match'
            ]);
            exit;
        }

        // Validate password length
        if (strlen($new_password) < 4) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'Password must be at least 4 characters long'
            ]);
            exit;
        }

        // Check if new_password column exists, create if it doesn't
        try {
            $checkCol = $conn->query("SHOW COLUMNS FROM student LIKE 'new_password'");
            if ($checkCol->rowCount() === 0) {
                $conn->exec("ALTER TABLE student ADD COLUMN new_password VARCHAR(255) NULL DEFAULT NULL AFTER password");
            }
        } catch (Exception $e) {
            // Column might already exist, continue
        }

        // Get current student data using parameterized query
        $student = null;
        $rawStmt = $conn->prepare("SELECT password, new_password FROM student WHERE student_id = ?");
        $rawStmt->execute([$student_id]);
        $rawStudent = $rawStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($rawStudent !== false) {
            $student = $rawStudent;
        } else {
            $student = null;
        }

        if (!$student) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'error' => 'Student not found'
            ]);
            exit;
        }

        // Determine current active password (new_password takes precedence)
        $currentActivePassword = !empty($student['new_password']) ? $student['new_password'] : ($student['password'] ?? '');

        // Verify current password using bcrypt
        require_once 'security_helpers.php';
        if (!verifyPassword($current_password, $currentActivePassword)) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'error' => 'Current password is incorrect'
            ]);
            exit;
        }

        // Prevent using same password (check both plaintext and hash)
        if ($new_password === $currentActivePassword || password_verify($new_password, $currentActivePassword)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'New password cannot be the same as current password'
            ]);
            exit;
        }

        // Check if new_password column exists, create if it doesn't (for safety)
        try {
            $stmt = $conn->query("SHOW COLUMNS FROM student LIKE 'new_password'");
            if ($stmt->rowCount() === 0) {
                $conn->exec("ALTER TABLE student ADD COLUMN new_password VARCHAR(255) NULL DEFAULT NULL AFTER password");
            }
        } catch (Exception $e) {
            // Column might already exist, continue
        }

        // Update password: Hash new password using bcrypt
        $newPasswordHash = hashPassword($new_password);
        $stmt = $conn->prepare("UPDATE student SET password = ?, new_password = ? WHERE student_id = ?");
        $stmt->execute([$currentActivePassword, $newPasswordHash, $student_id]);

        echo json_encode([
            'success' => true,
            'message' => 'Password changed successfully'
        ]);
        exit;

    } else {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => 'Invalid action'
        ]);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
PHPEOF;
    
    $result = file_put_contents(__DIR__ . '/student_password_api.php', $password_api_content);
    if ($result === false) {
        error_log('Failed to create student_password_api.php: ' . (error_get_last()['message'] ?? 'Unknown error'));
    }
}

// Set CORS headers for cross-origin requests
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'student_login') {
        $student_id = trim($_POST['student_id'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if (empty($student_id) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'Student ID and password are required']);
            exit;
        }

        try {
            $stmt = $conn->prepare("SELECT * FROM student WHERE student_id = ?");
            $stmt->execute([$student_id]);
            $student = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($student) {
                // Check password: new_password takes precedence if it exists, otherwise use password
                $storedPass = !empty($student['new_password']) ? $student['new_password'] : ($student['password'] ?? '');
                
                if ($storedPass === $password) {
                    // Update last login
                    $update_stmt = $conn->prepare("UPDATE student SET last_login = NOW() WHERE student_id = ?");
                    $update_stmt->execute([$student_id]);
                    
                    // Set session variables for server-side access
                    $_SESSION['student_id'] = $student_id;
                    $_SESSION['student_name'] = $student['name'];
                    $_SESSION['user_type'] = 'student';
                    
                    // Log device login
                    logDeviceLogin($conn, $student_id, 'student');
                    
                    // Check for multiple accounts on device
                    $other_accounts = checkMultipleAccountsOnDevice($conn, $student_id);
                    
                    echo json_encode([
                        'success' => true,
                        'name' => $student['name'],
                        'student_id' => $student['student_id'],
                        'message' => 'Login successful',
                        'other_devices' => count($other_accounts) > 0 ? true : false
                    ]);
                } else {
                    echo json_encode([
                        'success' => false, 
                        'message' => 'Invalid Student ID or password'
                    ]);
                }
            } else {
                echo json_encode([
                    'success' => false, 
                    'message' => 'Invalid Student ID or password'
                ]);
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
    } 
    elseif ($action === 'teacher_login') {
        $teacher_id = trim($_POST['teacher_id'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if (empty($teacher_id) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'Teacher ID and password are required']);
            exit;
        }

        try {
            $stmt = $conn->prepare("SELECT * FROM teachers WHERE teacher_id = ?");
            $stmt->execute([$teacher_id]);
            $teacher = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($teacher) {
                $storedPass = $teacher['password'] ?? '';
                
                if ($storedPass === $password) {
                    $is_admin = isset($teacher['is_admin']) ? (int)$teacher['is_admin'] : 0;
                    // SECURITY: Validate admin flag is binary (0 or 1)
                    if (!in_array($is_admin, [0, 1], true)) {
                        $is_admin = 0; // Default to non-admin if invalid value
                    }
                    $advisor_section = $teacher['advisor_section'] ?? null;
                    
                    // Check if teacher has any subject assignments
                    $has_subject_assignment = false;
                    $stmt_check = $conn->prepare("SELECT COUNT(*) as count FROM section_subject_teachers WHERE teacher_id = ?");
                    $stmt_check->execute([$teacher_id]);
                    $result = $stmt_check->fetch(PDO::FETCH_ASSOC);
                    $has_subject_assignment = ($result['count'] > 0);
                    
                    // Set session variables (optional, for server-side admin checks)
                    $_SESSION['teacher_id'] = $teacher_id;
                    $_SESSION['teacher_name'] = $teacher['name'];
                    $_SESSION['teacher_is_admin'] = $is_admin; // Validated as 0 or 1
                    $_SESSION['teacher_advisor_section'] = $advisor_section;
                    $_SESSION['teacher_has_subject_assignment'] = $has_subject_assignment;
                    
                    // Log device login
                    logDeviceLogin($conn, $teacher_id, 'teacher');
                    
                    // Check for multiple accounts on device
                    $other_accounts = checkMultipleAccountsOnDevice($conn, $teacher_id);
                    
                    echo json_encode([
                        'success' => true,
                        'name' => $teacher['name'],
                        'teacher_id' => $teacher['teacher_id'],
                        'is_admin' => $is_admin,
                        'advisor_section' => $advisor_section,
                        'has_subject_assignment' => $has_subject_assignment,
                        'message' => 'Login successful',
                        'other_devices' => count($other_accounts) > 0 ? true : false
                    ]);
                } else {
                    echo json_encode([
                        'success' => false, 
                        'message' => 'Invalid Teacher ID or password'
                    ]);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid Teacher ID or password']);
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
    }
    elseif ($action === 'admin_login') {
        $account = trim($_POST['account'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if (empty($account) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'Account and password are required']);
            exit;
        }

        // SECURITY: Admin credentials from environment variables only
        // No hardcoded credentials - use SecurityConfig for secure retrieval
        // Fallback: If environment variables not set, admin login is disabled
        $admin_username = getenv('ADMIN_USERNAME') ?: '';
        $admin_password_hash = getenv('ADMIN_PASSWORD_HASH') ?: '';
        
        // Try with environment variables if configured
        if (!empty($admin_username) && !empty($admin_password_hash)) {
            if ($account === $admin_username && password_verify($password, $admin_password_hash)) {
                // Set PHP session variables for admin
                $_SESSION['admin_id'] = 1;
                $_SESSION['admin_name'] = 'Admin';
                $_SESSION['user_type'] = 'admin';
                
                // Log device login
                logDeviceLogin($conn, 'admin_main', 'admin');
                
                echo json_encode([
                    'success' => true,
                    'name' => 'Admin',
                    'message' => 'Login successful'
                ]);
                exit;
            }
        } else {
            // Admin credentials not configured via environment
            // Fall through to attempt user login
        }
        
        // If admin login failed or not configured, continue with user attempt
        if (!isset($user_id)) {
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Invalid account or password'
            ]);
        }
    }
    elseif ($action === 'unified_login') {
        $user_id = trim($_POST['user_id'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if (empty($user_id) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'User ID and password are required']);
            exit;
        }

        try {
            // Try to find user in students table
            $stmt = $conn->prepare("SELECT * FROM student WHERE student_id = ?");
            $stmt->execute([$user_id]);
            $student = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($student) {
                $storedPass = $student['password'] ?? '';
                
                if ($storedPass === $password) {
                    // Update last login
                    $update_stmt = $conn->prepare("UPDATE student SET last_login = NOW() WHERE student_id = ?");
                    $update_stmt->execute([$user_id]);
                    
                    // Set session variables for server-side access
                    $_SESSION['student_id'] = $user_id;
                    $_SESSION['student_name'] = $student['name'];
                    $_SESSION['user_type'] = 'student';
                    
                    // Log device login
                    logDeviceLogin($conn, $user_id, 'student');
                    
                    // Check for multiple accounts on device
                    $other_accounts = checkMultipleAccountsOnDevice($conn, $user_id);
                    
                    echo json_encode([
                        'success' => true,
                        'user_type' => 'student',
                        'name' => $student['name'],
                        'user_id' => $student['student_id'],
                        'message' => 'Login successful',
                        'other_devices' => count($other_accounts) > 0 ? true : false
                    ]);
                    exit;
                } else {
                    echo json_encode([
                        'success' => false, 
                        'message' => 'Invalid User ID or password'
                    ]);
                    exit;
                }
            }

            // Try to find user in teachers table
            $stmt = $conn->prepare("SELECT * FROM teachers WHERE teacher_id = ?");
            $stmt->execute([$user_id]);
            $teacher = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($teacher) {
                $storedPass = $teacher['password'] ?? '';
                
                if ($storedPass === $password) {
                    $is_admin = isset($teacher['is_admin']) ? (int)$teacher['is_admin'] : 0;
                    $advisor_section = $teacher['advisor_section'] ?? null;
                    
                    // Check if teacher has any subject assignments
                    $has_subject_assignment = false;
                    $stmt_check = $conn->prepare("SELECT COUNT(*) as count FROM section_subject_teachers WHERE teacher_id = ?");
                    $stmt_check->execute([$user_id]);
                    $result = $stmt_check->fetch(PDO::FETCH_ASSOC);
                    $has_subject_assignment = ($result['count'] > 0);
                    
                    // Set session variables
                    $_SESSION['user_type'] = 'teacher';
                    $_SESSION['teacher_id'] = $user_id;
                    $_SESSION['teacher_name'] = $teacher['name'];
                    $_SESSION['teacher_is_admin'] = $is_admin;
                    $_SESSION['teacher_advisor_section'] = $advisor_section;
                    $_SESSION['teacher_has_subject_assignment'] = $has_subject_assignment;
                    
                    // Log device login
                    logDeviceLogin($conn, $user_id, 'teacher');
                    
                    // Check for multiple accounts on device
                    $other_accounts = checkMultipleAccountsOnDevice($conn, $user_id);
                    
                    echo json_encode([
                        'success' => true,
                        'user_type' => 'teacher',
                        'name' => $teacher['name'],
                        'user_id' => $teacher['teacher_id'],
                        'is_admin' => $is_admin,
                        'advisor_section' => $advisor_section,
                        'has_subject_assignment' => $has_subject_assignment,
                        'message' => 'Login successful',
                        'other_devices' => count($other_accounts) > 0 ? true : false
                    ]);
                    exit;
                } else {
                    echo json_encode([
                        'success' => false, 
                        'message' => 'Invalid User ID or password'
                    ]);
                    exit;
                }
            }

            // Try to find user as admin account
            // SECURITY: Admin credentials from environment variables only
            $admin_username = getenv('ADMIN_USERNAME') ?: '';
            $admin_password_hash = getenv('ADMIN_PASSWORD_HASH') ?: '';
            
            if (!empty($admin_username) && !empty($admin_password_hash) && $user_id === $admin_username && password_verify($password, $admin_password_hash)) {
                // Set PHP session variables for admin
                $_SESSION['admin_id'] = 1;
                $_SESSION['admin_name'] = 'Admin';
                $_SESSION['user_type'] = 'admin';
                
                // Log device login
                logDeviceLogin($conn, 'admin_main', 'admin');
                
                echo json_encode([
                    'success' => true,
                    'user_type' => 'admin',
                    'name' => 'Admin',
                    'admin_id' => 1,
                    'message' => 'Login successful'
                ]);
                exit;
            }

            // Try to find user in sellers table
            $stmt = $conn->prepare("SELECT * FROM canteen_sellers WHERE seller_id = ?");
            $stmt->execute([$user_id]);
            $seller = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($seller) {
                $storedPass = $seller['password'] ?? '';
                $passwordMatch = false;
                
                // Handle both hashed and plaintext passwords
                if (password_needs_rehash($storedPass, PASSWORD_BCRYPT) === false && strpos($storedPass, '$2y$') === 0) {
                    // Password is bcrypt hashed
                    $passwordMatch = password_verify($password, $storedPass);
                } else {
                    // Password is plaintext
                    $passwordMatch = ($storedPass === $password);
                }
                
                if ($passwordMatch) {
                    // Check if seller is active
                    if (!$seller['is_active']) {
                        echo json_encode([
                            'success' => false,
                            'message' => 'Seller account is inactive. Please contact admin.'
                        ]);
                        exit;
                    }

                    // Set session variables for seller
                    $_SESSION['seller_id'] = $user_id;
                    $_SESSION['seller_name'] = $seller['store_name'];
                    $_SESSION['store_name'] = $seller['store_name'];
                    $_SESSION['user_type'] = 'seller';
                    
                    // Log device login
                    logDeviceLogin($conn, $user_id, 'seller');
                    
                    // Check for multiple accounts on device
                    $other_accounts = checkMultipleAccountsOnDevice($conn, $user_id);
                    
                    echo json_encode([
                        'success' => true,
                        'user_type' => 'seller',
                        'name' => $seller['store_name'],
                        'user_id' => $seller['seller_id'],
                        'message' => 'Login successful',
                        'other_devices' => count($other_accounts) > 0 ? true : false
                    ]);
                    exit;
                } else {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Invalid User ID or password'
                    ]);
                    exit;
                }
            }

            // No user found
            echo json_encode([
                'success' => false,
                'message' => 'Invalid User ID or password'
            ]);

        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
    }
    elseif ($action === 'logout') {
        // Log device logout
        if (function_exists('logDeviceLogout')) {
            $user_id = $_SESSION['teacher_id'] ?? $_SESSION['student_id'] ?? $_SESSION['seller_id'] ?? 'unknown';
            logDeviceLogout($conn, $user_id);
        }
        
        // Clear all session variables
        $_SESSION = array();
        
        // Destroy session
        session_destroy();
        
        // Clear the session cookie by setting it to expire in the past
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Logout successful'
        ]);
        exit;
    }
    else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Only POST requests are allowed']);
}
?>

