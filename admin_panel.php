<?php
session_start();
require_once 'db.php';

// Security: Set session timeout (1 hour)
$timeout = 3600;
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
    session_destroy();
    header("Location: admin_panel.php?message=Session expired");
    exit();
}
$_SESSION['last_activity'] = time();

// Check if admin is logged in with role-based access control
$admin_id = $_SESSION['admin_id'] ?? null;
$is_teacher_admin = false;

// Check if a teacher with admin role is logged in - STRICT TYPE VALIDATION
if (isset($_SESSION['teacher_id']) && isset($_SESSION['teacher_is_admin']) && 
    $_SESSION['teacher_is_admin'] === 1 && is_int($_SESSION['teacher_is_admin'])) {
    // Additional validation: ensure teacher_id exists and is non-empty
    if (!empty($_SESSION['teacher_id'])) {
        $is_teacher_admin = true;
        $admin_id = 1; // Use generic admin ID for teacher admins
    }
}

// SECURITY: Deny access to non-admin users (students, sellers, regular teachers)
if (isset($_SESSION['student_id']) || isset($_SESSION['seller_id'])) {
    session_destroy();
    header("Location: unified_login.html?error=Access denied. Admin access only.");
    exit();
}

// If teacher is logged in but not an admin, redirect them
if (isset($_SESSION['teacher_id']) && !$is_teacher_admin) {
    header("Location: teacher_home.html");
    exit();
}

// Check if admin is actually logged in
if (!$admin_id && !$is_teacher_admin) {
    header("Location: unified_login.html");
    exit();
}

// Block regular teachers (non-admin) from accessing admin panel
if (isset($_SESSION['teacher_id']) && !$is_teacher_admin) {
    session_destroy();
    header("Location: admin_panel.php?error=Access denied. Admin access only.");
    exit();
}

// Handle logout
if (isset($_GET['logout'])) {
    logActivity($conn, $admin_id, 'Admin logout', 'SUCCESS');
    session_destroy();
    header("Location: admin_panel.php");
    exit();
}

// Log activity function
function logActivity($conn, $admin_id, $action, $status = 'SUCCESS', $details = '') {
    try {
        $stmt = $conn->prepare("INSERT INTO admin_activity_log (admin_id, action, status, details, timestamp) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$admin_id, $action, $status, $details]);
    } catch (Exception $e) {
        // Silently fail if log table doesn't exist
    }
}

// Create activity log table if not exists
try {
    $conn->exec("
        CREATE TABLE IF NOT EXISTS admin_activity_log (
            id INT AUTO_INCREMENT PRIMARY KEY,
            admin_id INT,
            action VARCHAR(255),
            status VARCHAR(50),
            details TEXT,
            timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX(admin_id, timestamp)
        )
    ");
} catch (Exception $e) {
    // Table might already exist
}

// Admin login using teachers table (where is_admin = 1)
if (!$admin_id && !isset($_POST['login'])) {
    // Check if trying to login
    if (isset($_POST['admin_username']) && isset($_POST['admin_password'])) {
        $teacher_id = $_POST['admin_username'];
        $password = $_POST['admin_password'];
        
        $login_success = false;
        $login_admin = null;
        
        // Authenticate against teachers table - must have is_admin = 1
        // SECURITY FIX: Use password_verify with bcrypt hashes
        try {
            require_once 'security_helpers.php';
            $stmt = $conn->prepare("SELECT id, teacher_id, name, password FROM teachers WHERE teacher_id = ? AND is_admin = 1");
            $stmt->execute([$teacher_id]);
            $login_admin = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($login_admin && verifyPassword($password, $login_admin['password'])) {
                $login_success = true;
                // Auto-upgrade legacy plaintext passwords to bcrypt
                if (needsRehash($login_admin['password'])) {
                    $newHash = hashPassword($password);
                    upgradePasswordHash($conn, 'teachers', 'teacher_id', $teacher_id, $newHash);
                }
            }
        } catch (Exception $e) {
            // Teachers table query failed
        }
        
        if ($login_success && $login_admin) {
            $_SESSION['admin_id'] = $login_admin['id'];
            $_SESSION['admin_name'] = $login_admin['name'];
            $_SESSION['teacher_id'] = $login_admin['teacher_id'];
            $_SESSION['teacher_is_admin'] = 1;
            $admin_id = $login_admin['id'];
            logActivity($conn, $admin_id, 'Admin login', 'SUCCESS');
            header("Location: admin_panel.php");
            exit();
        } else {
            $login_error = "Invalid teacher ID or password. Admin users only.";
            logActivity($conn, 0, 'Admin login attempt', 'FAILED', 'Invalid credentials');
        }
    }
    
    // Show login form
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Admin Login - CPNHS Portal</title>
        <!-- Prevent theme flash by applying theme immediately -->
        <script>
            (function() {
                const THEME_KEY = 'cpnhs_theme_preference';
                const DARK_THEME = 'dark';
                const LIGHT_THEME = 'light';
                
                // Get stored theme or system preference
                let theme = localStorage.getItem(THEME_KEY);
                
                if (!theme) {
                    // Check system preference
                    if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                        theme = DARK_THEME;
                    } else {
                        theme = LIGHT_THEME;
                    }
                }
                
                // Apply theme immediately to prevent flash
                document.documentElement.setAttribute('data-theme', theme);
                if (document.body) {
                    document.body.setAttribute('data-theme', theme);
                }
            })();
        </script>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
        <link href="assets/theme-styles.css" rel="stylesheet">
        <style>
            body {
                background: linear-gradient(135deg, #f5f7fa 0%, #ffffff 50%, #f0f0f0 100%);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .login-container {
                background: white;
                border-radius: 15px;
                padding: 50px;
                box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
                max-width: 400px;
                width: 100%;
            }
            .login-icon {
                font-size: 3rem;
                color: #6AA1E2;
                text-align: center;
                margin-bottom: 20px;
            }
            .login-title {
                text-align: center;
                font-weight: 700;
                color: #333;
                margin-bottom: 30px;
            }
        </style>
    </head>
    <body>
        <div class="login-container">
            <div class="login-icon">
                <i class="fas fa-shield-alt"></i>
            </div>
            <h2 class="login-title">Admin Panel</h2>
            
            <?php if (isset($login_error)): ?>
                <div class="alert alert-danger"><?php echo $login_error; ?></div>
            <?php endif; ?>
            
            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($_GET['error']); ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Teacher ID (Admin)</label>
                    <input type="text" class="form-control" name="admin_username" required autofocus placeholder="e.g., 1234567">
                    <small class="text-muted">Enter your teacher ID (must have is_admin = 1)</small>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" class="form-control" name="admin_password" required>
                    <small class="text-muted">Your teacher account password</small>
                </div>
                <button type="submit" class="btn btn-primary w-100" style="background: linear-gradient(135deg, #7EAEF2 0%, #6AA1E2 100%); border: none; font-weight: 600;">
                    <i class="fas fa-sign-in-alt me-2"></i>Login
                </button>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// If we get here, admin is logged in
$admin_name = $_SESSION['admin_name'] ?? 'Admin';

// Handle actions
$action = $_GET['action'] ?? 'dashboard';
$message = '';
$error = '';

// Handle API requests for schedule management (JSON responses)
if (isset($_GET['api']) && $_GET['api'] === 'schedule') {
    header('Content-Type: application/json');
    
    $api_action = $_GET['action'] ?? '';
    
    if ($api_action === 'get_teachers') {
        try {
            $stmt = $conn->query("SELECT teacher_id, name, subject FROM teachers ORDER BY name ASC");
            $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['teachers' => $teachers]);
        } catch (Exception $e) {
            echo json_encode(['error' => $e->getMessage()]);
        }
        exit;
    }
    elseif ($api_action === 'get_schedule') {
        try {
            $section = $_GET['section'] ?? '';
            $day = $_GET['day'] ?? date('l');
            
            if (empty($section)) {
                echo json_encode(['error' => 'Section is required']);
                exit;
            }
            
            $stmt = $conn->prepare("
                SELECT id, section, day_of_week, time_slot, subject, teacher_id, teacher_name 
                FROM section_schedule 
                WHERE section = ? AND day_of_week = ?
                ORDER BY time_slot ASC
            ");
            $stmt->execute([$section, $day]);
            $schedule = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode(['schedule' => $schedule]);
        } catch (Exception $e) {
            echo json_encode(['error' => $e->getMessage()]);
        }
        exit;
    }
    elseif ($api_action === 'add_schedule' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            $section = $_POST['section'] ?? '';
            $day = $_POST['day'] ?? '';
            $time_slot = $_POST['time_slot'] ?? '';
            $subject = $_POST['subject'] ?? '';
            $teacher_id = $_POST['teacher_id'] ?? '';
            
            if (empty($section) || empty($day) || empty($time_slot) || empty($teacher_id)) {
                echo json_encode(['error' => 'All fields are required']);
                exit;
            }
            
            // Get teacher name and subject from database
            $stmt = $conn->prepare("SELECT name, subject FROM teachers WHERE teacher_id = ?");
            $stmt->execute([$teacher_id]);
            $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$teacher) {
                echo json_encode(['error' => 'Teacher not found']);
                exit;
            }
            
            $teacher_name = $teacher['name'];
            $teacher_subject = $teacher['subject'] ?? $subject;
            
            // Check for conflicts - same teacher at same time in different sections
            $stmt = $conn->prepare("
                SELECT COUNT(*) as conflict_count 
                FROM section_schedule 
                WHERE teacher_id = ? AND day_of_week = ? AND time_slot = ? AND section != ?
            ");
            $stmt->execute([$teacher_id, $day, $time_slot, $section]);
            $conflict = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($conflict['conflict_count'] > 0) {
                echo json_encode([
                    'error' => 'Conflict: This teacher is already assigned to another section at this time',
                    'type' => 'conflict'
                ]);
                exit;
            }
            
            // Check if already exists
            $stmt = $conn->prepare("
                SELECT id FROM section_schedule 
                WHERE section = ? AND day_of_week = ? AND time_slot = ?
            ");
            $stmt->execute([$section, $day, $time_slot]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($existing) {
                $stmt = $conn->prepare("
                    UPDATE section_schedule 
                    SET subject = ?, teacher_id = ?, teacher_name = ?
                    WHERE id = ?
                ");
                $stmt->execute([$teacher_subject, $teacher_id, $teacher_name, $existing['id']]);
            } else {
                $stmt = $conn->prepare("
                    INSERT INTO section_schedule 
                    (section, day_of_week, time_slot, subject, teacher_id, teacher_name, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, NOW())
                ");
                $stmt->execute([$section, $day, $time_slot, $teacher_subject, $teacher_id, $teacher_name]);
            }
            
            echo json_encode(['success' => true, 'message' => 'Schedule added successfully']);
        } catch (Exception $e) {
            echo json_encode(['error' => $e->getMessage()]);
        }
        exit;
    }
    elseif ($api_action === 'remove_schedule' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            $id = $_POST['id'] ?? '';
            
            if (empty($id)) {
                echo json_encode(['error' => 'ID is required']);
                exit;
            }
            
            $stmt = $conn->prepare("DELETE FROM section_schedule WHERE id = ?");
            $stmt->execute([$id]);
            
            echo json_encode(['success' => true, 'message' => 'Schedule removed successfully']);
        } catch (Exception $e) {
            echo json_encode(['error' => $e->getMessage()]);
        }
        exit;
    }
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // SECURITY: Validate CSRF token for all POST requests
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!validateCSRFToken($csrf_token)) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'CSRF token validation failed']);
        exit;
    }
    
    $post_action = $_POST['action'] ?? '';
    
    if ($post_action === 'add_teacher') {
        $teacher_id = $_POST['teacher_id'];
        $name = $_POST['name'];
        $email = $_POST['email'];
        $password = $_POST['password'];
        $subject = $_POST['subject'];
        $advisor_section = $_POST['advisor_section'] ?? null;
        
        try {
            // First, try with advisor_section column
            try {
                $stmt = $conn->prepare("INSERT INTO teachers (teacher_id, name, email, password, subject, role, advisor_section) VALUES (?, ?, ?, ?, ?, 'Teacher', ?)");
                $stmt->execute([$teacher_id, $name, $email, $password, $subject, $advisor_section]);
            } catch (Exception $e1) {
                // If advisor_section column doesn't exist, insert without it
                if (strpos($e1->getMessage(), 'advisor_section') !== false || strpos($e1->getMessage(), 'Unknown column') !== false) {
                    $stmt = $conn->prepare("INSERT INTO teachers (teacher_id, name, email, password, subject, role) VALUES (?, ?, ?, ?, ?, 'Teacher')");
                    $stmt->execute([$teacher_id, $name, $email, $password, $subject]);
                    
                    // Try to update with advisor_section if column exists
                    if ($advisor_section) {
                        try {
                            $stmt = $conn->prepare("UPDATE teachers SET advisor_section = ? WHERE teacher_id = ?");
                            $stmt->execute([$advisor_section, $teacher_id]);
                        } catch (Exception $e2) {
                            // advisor_section column doesn't exist, that's okay
                        }
                    }
                } else {
                    throw $e1;
                }
            }
            $message = "Teacher added successfully!";
            logActivity($conn, $admin_id, 'Add teacher', 'SUCCESS', "Teacher ID: $teacher_id" . ($advisor_section ? " - Advisor of $advisor_section" : ''));
        } catch (Exception $e) {
            $error = "Error adding teacher: " . $e->getMessage();
            logActivity($conn, $admin_id, 'Add teacher', 'FAILED', $e->getMessage());
        }
    }
    elseif ($post_action === 'edit_teacher') {
        $teacher_id = $_POST['teacher_id'];
        $name = $_POST['name'];
        $email = $_POST['email'];
        $subject = $_POST['subject'];
        $advisor_section = $_POST['advisor_section'] ?? null;
        
        try {
            // Try to update with advisor_section
            try {
                $stmt = $conn->prepare("UPDATE teachers SET name=?, email=?, subject=?, advisor_section=? WHERE teacher_id=?");
                $stmt->execute([$name, $email, $subject, $advisor_section, $teacher_id]);
            } catch (Exception $e1) {
                // If advisor_section column doesn't exist, update without it
                if (strpos($e1->getMessage(), 'advisor_section') !== false || strpos($e1->getMessage(), 'Unknown column') !== false) {
                    $stmt = $conn->prepare("UPDATE teachers SET name=?, email=?, subject=? WHERE teacher_id=?");
                    $stmt->execute([$name, $email, $subject, $teacher_id]);
                    
                    // Try to update advisor_section separately if column exists
                    if ($advisor_section !== null) {
                        try {
                            $stmt = $conn->prepare("UPDATE teachers SET advisor_section = ? WHERE teacher_id = ?");
                            $stmt->execute([$advisor_section, $teacher_id]);
                        } catch (Exception $e2) {
                            // advisor_section column doesn't exist, that's okay
                        }
                    }
                } else {
                    throw $e1;
                }
            }
            $message = "Teacher updated successfully!";
            logActivity($conn, $admin_id, 'Edit teacher', 'SUCCESS', "Teacher ID: $teacher_id" . ($advisor_section ? " - Advisor of $advisor_section" : ''));
        } catch (Exception $e) {
            $error = "Error updating teacher: " . $e->getMessage();
            logActivity($conn, $admin_id, 'Edit teacher', 'FAILED', $e->getMessage());
        }
    }
    elseif ($post_action === 'add_student') {
        $student_id = $_POST['student_id'];
        $lrn = $_POST['lrn'];
        $name = $_POST['name'];
        $username = $_POST['username'];
        $rfid_uid = $_POST['rfid_uid'];
        $course = $_POST['course'] ?? '';
        $section = $_POST['section'];
        $role = $_POST['role'] ?? 'student';
        $password = $_POST['password'];
        
        try {
            $stmt = $conn->prepare("INSERT INTO student (student_id, lrn, name, username, rfid_uid, course, section, role, password) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$student_id, $lrn, $name, $username, $rfid_uid, $course, $section, $role, $password]);
            $message = "Student added successfully!";
            logActivity($conn, $admin_id, 'Add student', 'SUCCESS', "Student ID: $student_id, LRN: $lrn");
        } catch (Exception $e) {
            $error = "Error adding student: " . $e->getMessage();
            logActivity($conn, $admin_id, 'Add student', 'FAILED', $e->getMessage());
        }
    }
    elseif ($post_action === 'edit_student') {
        $student_id = $_POST['student_id'];
        $name = $_POST['name'];
        $username = $_POST['username'];
        $rfid_uid = $_POST['rfid_uid'];
        $section = $_POST['section'];
        $course = $_POST['course'] ?? '';
        $role = $_POST['role'];
        
        try {
            $stmt = $conn->prepare("UPDATE student SET name=?, username=?, rfid_uid=?, course=?, section=?, role=? WHERE student_id=?");
            $stmt->execute([$name, $username, $rfid_uid, $course, $section, $role, $student_id]);
            $message = "Student updated successfully!";
            logActivity($conn, $admin_id, 'Edit student', 'SUCCESS', "Student ID: $student_id");
        } catch (Exception $e) {
            $error = "Error updating student: " . $e->getMessage();
            logActivity($conn, $admin_id, 'Edit student', 'FAILED', $e->getMessage());
        }
    }
    elseif ($post_action === 'delete_teacher') {
        $teacher_id = $_POST['teacher_id'];
        try {
            $stmt = $conn->prepare("DELETE FROM teachers WHERE teacher_id = ?");
            $stmt->execute([$teacher_id]);
            $message = "Teacher deleted!";
            logActivity($conn, $admin_id, 'Delete teacher', 'SUCCESS', "Teacher ID: $teacher_id");
        } catch (Exception $e) {
            $error = "Error deleting teacher";
            logActivity($conn, $admin_id, 'Delete teacher', 'FAILED', $e->getMessage());
        }
    }
    elseif ($post_action === 'delete_student') {
        $student_id = $_POST['student_id'];
        try {
            $stmt = $conn->prepare("DELETE FROM student WHERE student_id = ?");
            $stmt->execute([$student_id]);
            $message = "Student deleted!";
            logActivity($conn, $admin_id, 'Delete student', 'SUCCESS', "Student ID: $student_id");
        } catch (Exception $e) {
            $error = "Error deleting student";
            logActivity($conn, $admin_id, 'Delete student', 'FAILED', $e->getMessage());
        }
    }
    elseif ($post_action === 'clear_attendance') {
        try {
            $conn->exec("TRUNCATE attendance");
            $message = "All attendance records cleared!";
            logActivity($conn, $admin_id, 'Clear attendance', 'SUCCESS', 'All records cleared');
        } catch (Exception $e) {
            $error = "Error clearing attendance";
            logActivity($conn, $admin_id, 'Clear attendance', 'FAILED', $e->getMessage());
        }
    }
    elseif ($post_action === 'import_users') {
        if ($_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['csv_file']['tmp_name'];
            $type = $_POST['import_type'];
            $success_count = 0;
            $error_count = 0;
            $skipped_count = 0;
            $valid_sections = ['serenity', 'sagacity', 'simplicity', 'solidarity', 'sincerity', 'sublimity', 'serendipity'];
            
            if (($handle = fopen($file, "r")) !== FALSE) {
                $headers = fgetcsv($handle); // Read and examine headers
                $error_messages = [];
                $debug_info = "Headers found: " . implode(", ", $headers);
                
                // Detect format based on headers
                $student_format = 'new'; // Default to new format
                $column_count = count($headers);
                $has_role_column = false;
                if (!empty($headers)) {
                    $headers_lower = array_map('strtolower', $headers);
                    
                    // Check if this has role column (deped format: lrn, fullname, section, username, password, role)
                    if (in_array('role', $headers_lower) && in_array('lrn', $headers_lower) && in_array('fullname', $headers_lower)) {
                        $student_format = 'deped';
                        $has_role_column = true;
                    }
                    // Check if this looks like old format (has username, lrn columns)
                    else if (in_array('username', $headers_lower) || in_array('lrn', $headers_lower)) {
                        $student_format = 'old';
                    }
                    // Check if this is simplified format (only 4 columns)
                    else if ($column_count === 4 && in_array('student_id', $headers_lower) && in_array('name', $headers_lower) && in_array('rfid_uid', $headers_lower) && in_array('password', $headers_lower)) {
                        $student_format = 'simple';
                    }
                }
                
                $row_num = 1;
                while (($data = fgetcsv($handle)) !== FALSE) {
                    $row_num++;
                    
                    // Skip empty rows
                    if (empty(array_filter($data))) {
                        continue;
                    }
                    
                    try {
                        if ($student_format === 'deped') {
                            // DEPED Format: lrn, fullname, section, username, password, role, newpassword, lastlogin, QR CODE
                            // This format includes role column to distinguish between STUDENT and TEACHER
                            $role = strtoupper($data[5] ?? '');
                            
                            if ($role === 'STUDENT') {
                                // Import as student
                                if (empty($data[0]) || empty($data[1]) || empty($data[2])) {
                                    $skipped_count++;
                                    continue;
                                }
                                // Validate section
                                if (!in_array(strtolower($data[2]), $valid_sections)) {
                                    $skipped_count++;
                                    continue;
                                }
                                
                                $stmt = $conn->prepare("INSERT IGNORE INTO student (student_id, name, rfid_uid, section, password, email) VALUES (?, ?, ?, ?, ?, ?)");
                                $stmt->execute([
                                    $data[0],                    // student_id (lrn)
                                    $data[1],                    // name (fullname)
                                    $data[0],                    // rfid_uid (use lrn as rfid for scanner)
                                    strtolower($data[2]),       // section
                                    $data[4] ?? '1234',         // password
                                    $data[3] ?? ''              // email (username)
                                ]);
                                $success_count++;
                            } else if ($role === 'TEACHER' || $role === 'SECRETARY') {
                                // Import as teacher
                                if (empty($data[0]) || empty($data[1])) {
                                    $skipped_count++;
                                    continue;
                                }
                                
                                $stmt = $conn->prepare("INSERT IGNORE INTO teachers (teacher_id, name, email, password, subject) VALUES (?, ?, ?, ?, ?)");
                                $stmt->execute([
                                    $data[0],                    // teacher_id (lrn)
                                    $data[1],                    // name (fullname)
                                    $data[3] ?? '',             // email (username)
                                    $data[4] ?? '1234',         // password
                                    $role === 'SECRETARY' ? 'Secretary' : 'Teacher'  // subject
                                ]);
                                $success_count++;
                            } else {
                                // Unknown role, skip
                                $skipped_count++;
                            }
                        }
                        else if ($type === 'teachers') {
                            // Format: teacher_id, name, email, password, subject
                            if (empty($data[0]) || empty($data[1])) {
                                $skipped_count++;
                                continue;
                            }
                            $stmt = $conn->prepare("INSERT IGNORE INTO teachers (teacher_id, name, email, password, subject) VALUES (?, ?, ?, ?, ?)");
                            $stmt->execute([$data[0], $data[1], $data[2] ?? '', $data[3] ?? '1234', $data[4] ?? '']);
                            $success_count++;
                        } else {
                            // Handle different student formats
                            if ($student_format === 'simple') {
                                // Simplified format: student_id, name, rfid_uid, password (only 4 columns)
                                // Pick a random section from valid sections
                                $random_section = $valid_sections[array_rand($valid_sections)];
                                
                                if (empty($data[0]) || empty($data[1]) || empty($data[2])) {
                                    $skipped_count++;
                                    continue;
                                }
                                
                                $stmt = $conn->prepare("INSERT IGNORE INTO student (student_id, name, rfid_uid, course, section, password) VALUES (?, ?, ?, ?, ?, ?)");
                                $stmt->execute([$data[0], $data[1], $data[2], '', $random_section, $data[3] ?? '1234']);
                            }
                            else if ($student_format === 'old') {
                                // Old format: student_id, lrn, name, username, rfid_uid, course, section, password
                                if (empty($data[0]) || empty($data[2]) || empty($data[4]) || empty($data[6])) {
                                    $skipped_count++;
                                    continue;
                                }
                                if (!in_array(strtolower($data[6]), $valid_sections)) {
                                    $skipped_count++;
                                    continue;
                                }
                                $stmt = $conn->prepare("INSERT IGNORE INTO student (student_id, name, rfid_uid, course, section, password) VALUES (?, ?, ?, ?, ?, ?)");
                                $stmt->execute([$data[0], $data[2], $data[4], $data[5] ?? '', strtolower($data[6]), $data[7] ?? '1234']);
                            } else {
                                // New format: student_id, name, rfid_uid, course, section, password, email
                                if (empty($data[0]) || empty($data[1]) || empty($data[2]) || empty($data[4])) {
                                    $skipped_count++;
                                    continue;
                                }
                                if (!in_array(strtolower($data[4]), $valid_sections)) {
                                    $skipped_count++;
                                    continue;
                                }
                                $stmt = $conn->prepare("INSERT IGNORE INTO student (student_id, name, rfid_uid, course, section, password, email) VALUES (?, ?, ?, ?, ?, ?, ?)");
                                $stmt->execute([$data[0], $data[1], $data[2], $data[3] ?? '', strtolower($data[4]), $data[5] ?? '1234', $data[6] ?? '']);
                            }
                            $success_count++;
                        }
                    } catch (Exception $e) {
                        $error_count++;
                        $error_messages[] = "Row $row_num: " . $e->getMessage();
                    }
                }
                fclose($handle);
                
                $error_details = !empty($error_messages) ? " Errors: " . implode("; ", array_slice($error_messages, 0, 3)) : "";
                $message = "CSV Import completed! $success_count records imported, $skipped_count filtered out (invalid data/sections), $error_count errors." . $error_details;
                logActivity($conn, $admin_id, 'CSV import', 'SUCCESS', "Type: $type, Success: $success_count, Skipped: $skipped_count, Errors: $error_count, Format: $student_format");
            }
        } else {
            $error = "Error uploading file";
            logActivity($conn, $admin_id, 'CSV import', 'FAILED', 'File upload error');
        }
    }
    elseif ($post_action === 'add_seller') {
        $seller_id = $_POST['seller_id'];
        $store_name = $_POST['store_name'];
        $password = $_POST['password'];
        $description = $_POST['description'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $email = $_POST['email'] ?? '';
        
        try {
            $stmt = $conn->prepare("INSERT INTO canteen_sellers (seller_id, store_name, password, description, phone, email, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
            $stmt->execute([$seller_id, $store_name, $password, $description, $phone, $email]);
            $message = "Seller added successfully!";
            logActivity($conn, $admin_id, 'Add seller', 'SUCCESS', "Seller ID: $seller_id, Store: $store_name");
        } catch (Exception $e) {
            $error = "Error adding seller: " . $e->getMessage();
            logActivity($conn, $admin_id, 'Add seller', 'FAILED', $e->getMessage());
        }
    }
    elseif ($post_action === 'edit_seller') {
        $seller_id = $_POST['seller_id'];
        $store_name = $_POST['store_name'];
        $description = $_POST['description'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $email = $_POST['email'] ?? '';
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        try {
            $stmt = $conn->prepare("UPDATE canteen_sellers SET store_name=?, description=?, phone=?, email=?, is_active=? WHERE seller_id=?");
            $stmt->execute([$store_name, $description, $phone, $email, $is_active, $seller_id]);
            $message = "Seller updated successfully!";
            logActivity($conn, $admin_id, 'Edit seller', 'SUCCESS', "Seller ID: $seller_id");
        } catch (Exception $e) {
            $error = "Error updating seller: " . $e->getMessage();
            logActivity($conn, $admin_id, 'Edit seller', 'FAILED', $e->getMessage());
        }
    }
    elseif ($post_action === 'delete_seller') {
        $seller_id = $_POST['seller_id'];
        try {
            $stmt = $conn->prepare("DELETE FROM canteen_sellers WHERE seller_id = ?");
            $stmt->execute([$seller_id]);
            $message = "Seller deleted!";
            logActivity($conn, $admin_id, 'Delete seller', 'SUCCESS', "Seller ID: $seller_id");
        } catch (Exception $e) {
            $error = "Error deleting seller";
            logActivity($conn, $admin_id, 'Delete seller', 'FAILED', $e->getMessage());
        }
    }
    elseif ($post_action === 'change_seller_password') {
        $seller_id = $_POST['seller_id'];
        $new_seller_id = $_POST['new_seller_id'] ?? '';
        $new_password = $_POST['new_password'];
        
        if (empty($new_password)) {
            $error = "Password cannot be empty";
        } else {
            try {
                // If new seller ID is provided and different from current, update it
                if (!empty($new_seller_id) && $new_seller_id !== $seller_id) {
                    // Check if new seller ID already exists
                    $check = $conn->prepare("SELECT seller_id FROM canteen_sellers WHERE seller_id = ?");
                    $check->execute([$new_seller_id]);
                    if ($check->fetch()) {
                        $error = "Seller ID '{$new_seller_id}' already exists. Please use a different ID.";
                    } else {
                        // Update both seller ID and password
                        // First update the sellers table
                        $stmt = $conn->prepare("UPDATE canteen_sellers SET seller_id = ?, password = ? WHERE seller_id = ?");
                        $stmt->execute([$new_seller_id, $new_password, $seller_id]);
                        
                        // Update related tables (products and orders)
                        $stmt = $conn->prepare("UPDATE canteen_seller_products SET seller_id = ? WHERE seller_id = ?");
                        $stmt->execute([$new_seller_id, $seller_id]);
                        
                        $stmt = $conn->prepare("UPDATE canteen_seller_orders SET seller_id = ? WHERE seller_id = ?");
                        $stmt->execute([$new_seller_id, $seller_id]);
                        
                        $message = "Seller ID and password changed successfully!";
                        logActivity($conn, $admin_id, 'Change seller ID and password', 'SUCCESS', "Old ID: $seller_id, New ID: $new_seller_id");
                    }
                } else {
                    // Only update password if new seller ID not provided or same as current
                    $stmt = $conn->prepare("UPDATE canteen_sellers SET password = ? WHERE seller_id = ?");
                    $stmt->execute([$new_password, $seller_id]);
                    $message = "Seller password changed successfully!";
                    logActivity($conn, $admin_id, 'Change seller password', 'SUCCESS', "Seller ID: $seller_id");
                }
            } catch (Exception $e) {
                $error = "Error changing seller details: " . $e->getMessage();
                logActivity($conn, $admin_id, 'Change seller details', 'FAILED', $e->getMessage());
            }
        }
    }
    elseif ($post_action === 'update_settings') {
        $cutoff_time = $_POST['cutoff_time'] ?? '08:00';
        $file_upload_limit = $_POST['file_upload_limit'] ?? '50';
        $session_timeout = $_POST['session_timeout'] ?? '3600';
        $admin_password = $_POST['admin_password'] ?? '';
        
        try {
            // Create settings table if not exists
            $conn->exec("
                CREATE TABLE IF NOT EXISTS system_settings (
                    id INT PRIMARY KEY DEFAULT 1,
                    cutoff_time VARCHAR(10),
                    file_upload_limit INT,
                    session_timeout INT,
                    admin_password VARCHAR(255),
                    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                )
            ");
            
            // Check if settings exist
            $check = $conn->query("SELECT COUNT(*) FROM system_settings")->fetchColumn();
            
            if ($check > 0) {
                $stmt = $conn->prepare("UPDATE system_settings SET cutoff_time=?, file_upload_limit=?, session_timeout=?, updated_at=NOW() WHERE id=1");
                $stmt->execute([$cutoff_time, $file_upload_limit, $session_timeout]);
            } else {
                $stmt = $conn->prepare("INSERT INTO system_settings (id, cutoff_time, file_upload_limit, session_timeout) VALUES (1, ?, ?, ?)");
                $stmt->execute([$cutoff_time, $file_upload_limit, $session_timeout]);
            }
            
            // Update admin password if provided (optional)
            if (!empty($admin_password)) {
                // Note: In production, this should be hashed
                $_SESSION['admin_password'] = $admin_password;
                $message = "Settings updated successfully! (Note: Password changes are session-only in this build)";
            } else {
                $message = "Settings updated successfully!";
            }
            
            logActivity($conn, $admin_id, 'Update settings', 'SUCCESS', "Cutoff: $cutoff_time, Upload limit: $file_upload_limit MB, Timeout: $session_timeout s");
        } catch (Exception $e) {
            $error = "Error updating settings: " . $e->getMessage();
            logActivity($conn, $admin_id, 'Update settings', 'FAILED', $e->getMessage());
        }
    }
}

// Load settings
$settings = array();
try {
    $conn->exec("
        CREATE TABLE IF NOT EXISTS system_settings (
            id INT PRIMARY KEY DEFAULT 1,
            cutoff_time VARCHAR(10),
            file_upload_limit INT,
            session_timeout INT,
            admin_password VARCHAR(255),
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");
    $result = $conn->query("SELECT * FROM system_settings WHERE id=1");
    $settings = $result->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Settings table might not exist yet
}

// Default settings if not found
if (!$settings) {
    $settings = array(
        'cutoff_time' => '08:00',
        'file_upload_limit' => '50',
        'session_timeout' => '3600'
    );
}

// Create admin_schedule table
try {
    $conn->exec("
        CREATE TABLE IF NOT EXISTS admin_schedule (
            id INT AUTO_INCREMENT PRIMARY KEY,
            admin_id INT,
            day_of_week VARCHAR(20) NOT NULL,
            start_time TIME NOT NULL,
            end_time TIME NOT NULL,
            activity VARCHAR(255),
            location VARCHAR(255),
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_admin (admin_id),
            INDEX idx_day (day_of_week)
        )
    ");
} catch (Exception $e) {
    // Table might already exist
}

// Create section_schedule table
try {
    $conn->exec("
        CREATE TABLE IF NOT EXISTS section_schedule (
            id INT AUTO_INCREMENT PRIMARY KEY,
            section VARCHAR(50) NOT NULL,
            day_of_week VARCHAR(20) NOT NULL,
            time_slot VARCHAR(50) NOT NULL,
            subject VARCHAR(100),
            teacher_id VARCHAR(50) NOT NULL,
            teacher_name VARCHAR(100) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unique_schedule (section, day_of_week, time_slot),
            INDEX idx_section (section),
            INDEX idx_teacher (teacher_id),
            INDEX idx_day (day_of_week)
        )
    ");
} catch (Exception $e) {
    // Table might already exist
}

// Get statistics
$total_teachers = $conn->query("SELECT COUNT(*) FROM teachers")->fetchColumn();
$total_students = $conn->query("SELECT COUNT(*) FROM student")->fetchColumn();
$total_attendance = $conn->query("SELECT COUNT(*) FROM attendance")->fetchColumn();
$total_modules = $conn->query("SELECT COUNT(*) FROM teacher_modules")->fetchColumn();

// Today's stats - SECURITY FIX: Use prepared statements to prevent SQL injection
require_once 'security_helpers.php';
$today = date('Y-m-d');
$stmt_today = $conn->prepare("SELECT COUNT(*) FROM attendance WHERE date = ?");
$stmt_today->execute([$today]);
$today_attendance = $stmt_today->fetchColumn();

$stmt_present = $conn->prepare("SELECT COUNT(*) FROM attendance WHERE date = ? AND status = 'Present'");
$stmt_present->execute([$today]);
$today_present = $stmt_present->fetchColumn();

$stmt_late = $conn->prepare("SELECT COUNT(*) FROM attendance WHERE date = ? AND status = 'Late'");
$stmt_late->execute([$today]);
$today_late = $stmt_late->fetchColumn();

// Search functionality
$search_query = $_GET['search'] ?? '';
$search_type = $_GET['search_type'] ?? 'all';

// Attendance filtering
$filter_date = $_GET['filter_date'] ?? '';
$filter_status = $_GET['filter_status'] ?? '';
$filter_student = $_GET['filter_student'] ?? '';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - CPNHS Portal</title>
    <!-- Prevent theme flash by applying theme immediately -->
    <script>
        (function() {
            const THEME_KEY = 'cpnhs_theme_preference';
            const DARK_THEME = 'dark';
            const LIGHT_THEME = 'light';
            
            // Get stored theme or system preference
            let theme = localStorage.getItem(THEME_KEY);
            
            if (!theme) {
                // Check system preference
                if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                    theme = DARK_THEME;
                } else {
                    theme = LIGHT_THEME;
                }
            }
            
            // Apply theme immediately to prevent flash
            document.documentElement.setAttribute('data-theme', theme);
            if (document.body) {
                document.body.setAttribute('data-theme', theme);
            }
        })();
    </script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="theme.css" rel="stylesheet">
    <style>
        body {
            background: var(--secondary-bg-light);
        }
        .sidebar {
            background: var(--primary-bg);
            min-height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            width: 250px;
            color: white;
            padding: 20px;
            z-index: 100;
            transition: width 0.3s ease;
            overflow-y: auto;
            overflow-x: hidden;
        }
        .sidebar::-webkit-scrollbar {
            width: 8px;
        }
        .sidebar::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
        }
        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.3);
            border-radius: 4px;
        }
        .sidebar::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.5);
        }
        .sidebar.collapsed {
            width: 60px;
        }
        .sidebar.collapsed .sidebar-brand span {
            display: none;
        }
        .sidebar.collapsed .nav-link span {
            display: none;
        }
        .sidebar.collapsed .nav-link {
            text-align: center;
            padding: 12px 8px;
            justify-content: center;
        }
        .sidebar.collapsed .nav-link.active i {
            margin-right: 0;
        }
        .sidebar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid rgba(255, 255, 255, 0.2);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }
        .sidebar-brand i {
            margin-right: 8px;
        }
        .btn-sidebar-toggle {
            transition: none;
            border: none;
            background: none;
            color: white;
            font-size: 1.2rem;
            cursor: pointer;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 36px;
            border-radius: 6px;
            flex-shrink: 0;
        }
        .btn-sidebar-toggle:hover {
            background: rgba(255, 255, 255, 0.1);
        }
        nav {
            max-height: calc(100vh - 200px);
            scrollbar-gutter: stable;
        }
        nav::-webkit-scrollbar {
            width: 8px;
        }
        nav::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
        }
        nav::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.3);
            border-radius: 4px;
        }
        nav::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.5);
        }
        .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 8px;
            transition: background-color 0.2s ease;
            display: flex;
            align-items: center;
            gap: 12px;
            white-space: nowrap;
        }
        .nav-link i {
            flex-shrink: 0;
            min-width: 20px;
            margin-right: 8px;
        }
        .nav-link:hover {
            background: rgba(255, 255, 255, 0.2);
            color: white;
        }
        .nav-link.active {
            background: rgba(255, 255, 255, 0.3);
            color: white;
        }
        .main-content {
            margin-left: 250px;
            padding: 30px;
            transition: margin-left 0.3s ease;
        }
        .main-content.expanded {
            margin-left: 60px;
        }
        .stat-card {
            background: linear-gradient(135deg, #33374A 0%, #2A2D38 100%);
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(126, 174, 242, 0.15);
            text-align: center;
            margin-bottom: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(126, 174, 242, 0.1);
        }
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, #7EAEF2 0%, #6AA1E2 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
            z-index: -1;
        }
        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 40px rgba(126, 174, 242, 0.25);
        }
        .stat-card:hover::before {
            opacity: 0.05;
        }
        .stat-icon {
            font-size: 1.8rem;
            margin-bottom: 8px;
            transition: transform 0.3s ease;
            display: inline-block;
        }
        .stat-card:hover .stat-icon {
            transform: scale(1.1);
        }
        .stat-number {
            font-size: 1.5rem;
            font-weight: 700;
            color: #7EAEF2;
            transition: color 0.3s ease;
            margin: 8px 0;
        }
        .stat-card:hover .stat-number {
            color: #6AA1E2;
        }
        .stat-label {
            color: #AAA;
            font-size: 0.9rem;
            font-weight: 600;
            transition: color 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .stat-card:hover .stat-label {
            color: #7EAEF2;
        }
        .content-card {
            background: linear-gradient(135deg, #33374A 0%, #2A2D38 100%);
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(126, 174, 242, 0.15);
            margin-top: 20px;
            border: 1px solid rgba(126, 174, 242, 0.1);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .content-card:hover {
            box-shadow: 0 15px 40px rgba(126, 174, 242, 0.2);
        }
        .table-responsive {
            border-radius: 8px;
            overflow: hidden;
        }
        .btn-action {
            padding: 5px 10px;
            font-size: 0.85rem;
        }
        .badge-custom {
            padding: 8px 12px;
            border-radius: 20px;
        }
        @media (max-width: 768px) {
            .sidebar {
                position: static;
                width: 100% !important;
                min-height: auto;
                height: auto;
                padding: 15px;
                margin-bottom: 15px;
            }
            .sidebar.collapsed {
                width: 100% !important;
                height: 50px;
            }
            .sidebar.collapsed nav {
                display: none;
            }
            .sidebar nav {
                display: flex;
                flex-direction: row;
                flex-wrap: wrap;
                gap: 8px;
            }
            .sidebar-brand {
                font-size: 1.1rem;
                margin-bottom: 0;
                padding-bottom: 0;
                border-bottom: none;
            }
            .sidebar.collapsed .sidebar-brand {
                margin-bottom: 0;
                padding-bottom: 0;
            }
            .nav-link {
                padding: 8px 10px;
                font-size: 0.85rem;
                margin-bottom: 0;
            }
            .nav-link span {
                display: inline !important;
            }
            .main-content {
                margin-left: 0 !important;
                padding: 15px;
            }
        }

        @media (max-width: 576px) {
            .sidebar {
                padding: 10px;
            }

            .sidebar-brand {
                font-size: 0.95rem;
            }

            .nav-link {
                padding: 6px 8px;
                font-size: 0.75rem;
            }

            .nav-link i {
                font-size: 1rem;
            }
            
            #sidebarToggle {
                width: 32px !important;
                height: 32px !important;
            }

            .main-content {
                padding: 12px;
            }

            .stat-card {
                padding: 15px;
            }

            .stat-card .stat-icon {
                font-size: 1.8rem;
            }

            .stat-card .stat-number {
                font-size: 1.5rem;
            }

            .stat-label {
                font-size: 0.8rem;
            }

            .content-card {
                padding: 15px;
            }

            .table-responsive {
                font-size: 0.8rem;
            }

            table th, table td {
                padding: 6px 4px;
            }

            h2, h3 {
                font-size: 1.2rem;
            }
        }
    </style>
</head>
<body>
    <!-- Settings Modal -->
    <div class="settings-modal" id="settingsModal">
        <div class="settings-modal-content">
            <div class="settings-modal-header">
                <h2>Settings</h2>
                <button class="settings-modal-close" id="closeSettings">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="theme-toggle-group">
                <label class="theme-toggle-label">Dark Mode</label>
                <label class="theme-toggle-switch">
                    <input type="checkbox" data-theme-toggle>
                    <span class="switch-slider"></span>
                </label>
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-brand" style="display: flex; justify-content: space-between; align-items: center;">
            <span><i class="fas fa-shield-alt"></i>Admin Panel</span>
            <div style="display: flex; gap: 5px;">
                <button id="sidebarToggle" class="btn-sidebar-toggle" title="Toggle Sidebar">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </div>
        <nav>
            <a href="?action=dashboard" class="nav-link <?php echo $action === 'dashboard' ? 'active' : ''; ?>">
                <i class="fas fa-chart-line"></i><span>Dashboard</span>
            </a>
            <a href="?action=sections" class="nav-link <?php echo $action === 'sections' ? 'active' : ''; ?>">
                <i class="fas fa-layer-group"></i><span>Sections</span>
            </a>
            <a href="?action=teachers" class="nav-link <?php echo $action === 'teachers' ? 'active' : ''; ?>">
                <i class="fas fa-chalkboard-user"></i><span>Teachers</span>
            </a>
            <a href="?action=students" class="nav-link <?php echo $action === 'students' ? 'active' : ''; ?>">
                <i class="fas fa-graduation-cap"></i><span>Students</span>
            </a>
            <a href="?action=sellers" class="nav-link <?php echo $action === 'sellers' ? 'active' : ''; ?>">
                <i class="fas fa-store"></i><span>Sellers</span>
            </a>
            <a href="?action=attendance" class="nav-link <?php echo $action === 'attendance' ? 'active' : ''; ?>">
                <i class="fas fa-calendar-check"></i><span>Attendance</span>
            </a>
            <a href="?action=section-schedule" class="nav-link <?php echo $action === 'section-schedule' ? 'active' : ''; ?>">
                <i class="fas fa-calendar-alt"></i><span>Section Schedule</span>
            </a>
            <a href="scan_rfid_attendance.php" class="nav-link" target="_blank">
                <i class="fas fa-barcode"></i><span>RFID Scanner</span>
            </a>
            <a href="?action=modules" class="nav-link <?php echo $action === 'modules' ? 'active' : ''; ?>">
                <i class="fas fa-book"></i><span>Modules</span>
            </a>
            <a href="?action=reports" class="nav-link <?php echo $action === 'reports' ? 'active' : ''; ?>">
                <i class="fas fa-chart-bar"></i><span>Reports</span>
            </a>
            <a href="?action=import" class="nav-link <?php echo $action === 'import' ? 'active' : ''; ?>">
                <i class="fas fa-file-upload"></i><span>Bulk Import</span>
            </a>
            <a href="?action=schedule" class="nav-link <?php echo $action === 'schedule' ? 'active' : ''; ?>">
                <i class="fas fa-calendar-alt"></i><span>My Schedule</span>
            </a>
            <a href="?action=activity" class="nav-link <?php echo $action === 'activity' ? 'active' : ''; ?>">
                <i class="fas fa-history"></i><span>Activity Log</span>
            </a>
            <a href="?action=settings" class="nav-link <?php echo $action === 'settings' ? 'active' : ''; ?>">
                <i class="fas fa-cog"></i><span>Settings</span>
            </a>
            <hr style="border-color: rgba(255, 255, 255, 0.2);">
            <a href="unified_login.html" class="nav-link">
                <i class="fas fa-arrow-left"></i><span>Back to Portal</span>
            </a>
            <a href="admin_panel.php?logout=1" class="nav-link" onclick="return confirm('Logout?')">
                <i class="fas fa-sign-out-alt"></i><span>Logout</span>
            </a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
            <h1><i class="fas fa-shield-alt me-2"></i>Admin Dashboard</h1>
            <span style="color: var(--primary-text-light);">Welcome, <strong><?php echo $admin_name; ?></strong></span>
        </div>

        <!-- Messages -->
        <?php 
        // Check for session messages
        if (isset($_SESSION['success_message'])) {
            $message = $_SESSION['success_message'];
            unset($_SESSION['success_message']);
        }
        if (isset($_SESSION['error_message'])) {
            $error = $_SESSION['error_message'];
            unset($_SESSION['error_message']);
        }
        ?>
        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Dashboard Stats -->
        <?php if ($action === 'dashboard'): ?>
            <div class="row">
                <div class="col-md-3">
                    <a href="?action=teachers" style="text-decoration: none; color: inherit;">
                        <div class="stat-card">
                            <div class="stat-icon" style="color: #7EAEF2;">
                                <i class="fas fa-chalkboard-user"></i>
                            </div>
                            <div class="stat-number"><?php echo $total_teachers; ?></div>
                            <div class="stat-label">Teachers</div>
                        </div>
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="?action=students" style="text-decoration: none; color: inherit;">
                        <div class="stat-card">
                            <div class="stat-icon" style="color: #6AA1E2;">
                                <i class="fas fa-graduation-cap"></i>
                            </div>
                            <div class="stat-number"><?php echo $total_students; ?></div>
                            <div class="stat-label">Students</div>
                        </div>
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="?action=attendance" style="text-decoration: none; color: inherit;">
                        <div class="stat-card">
                            <div class="stat-icon" style="color: #7EAEF2;">
                                <i class="fas fa-calendar-check"></i>
                            </div>
                            <div class="stat-number"><?php echo $total_attendance; ?></div>
                            <div class="stat-label">Total Attendance</div>
                        </div>
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="?action=modules" style="text-decoration: none; color: inherit;">
                        <div class="stat-card">
                            <div class="stat-icon" style="color: #6AA1E2;">
                                <i class="fas fa-book"></i>
                            </div>
                            <div class="stat-number"><?php echo $total_modules; ?></div>
                            <div class="stat-label">Modules/Files</div>
                        </div>
                    </a>
                </div>
            </div>

            <h4 class="mt-4">Today's Attendance Summary</h4>
            <div class="row">
                <div class="col-md-3">
                    <a href="?action=attendance" style="text-decoration: none; color: inherit;">
                        <div class="stat-card">
                            <div class="stat-icon" style="color: #28a745;">
                                <i class="fas fa-check"></i>
                            </div>
                            <div class="stat-number"><?php echo $today_present; ?></div>
                            <div class="stat-label">Present</div>
                        </div>
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="?action=attendance" style="text-decoration: none; color: inherit;">
                        <div class="stat-card">
                            <div class="stat-icon" style="color: #ff9800;">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="stat-number"><?php echo $today_late; ?></div>
                            <div class="stat-label">Late</div>
                        </div>
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="?action=attendance" style="text-decoration: none; color: inherit;">
                        <div class="stat-card">
                            <div class="stat-icon" style="color: #7EAEF2;">
                                <i class="fas fa-tachometer-alt"></i>
                            </div>
                            <div class="stat-number"><?php echo $today_attendance; ?></div>
                            <div class="stat-label">Total Today</div>
                        </div>
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="?action=attendance" style="text-decoration: none; color: inherit;">
                        <div class="stat-card">
                            <div class="stat-icon" style="color: #6AA1E2;">
                                <i class="fas fa-percentage"></i>
                            </div>
                            <div class="stat-number"><?php echo $total_students > 0 ? round(($today_present / $total_students) * 100) : 0; ?>%</div>
                            <div class="stat-label">Attendance Rate</div>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Today's Schedule Card -->
            <div class="content-card mt-4">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                    <h4 class="mb-0"><i class="fas fa-calendar-alt me-2"></i>Today's Schedule</h4>
                    <a href="?action=schedule" class="btn btn-sm btn-info">
                        <i class="fas fa-edit me-2"></i>Manage Schedule
                    </a>
                </div>
                
                <?php
                // Get today's day name
                $today_day = date('l'); // e.g., "Monday"
                
                try {
                    $stmt = $conn->prepare("
                        SELECT * FROM admin_schedule 
                        WHERE admin_id = ? AND day_of_week = ?
                        ORDER BY start_time ASC
                    ");
                    $stmt->execute([$admin_id, $today_day]);
                    $today_schedule = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    if (count($today_schedule) > 0):
                ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>Time</th>
                                <th>Activity</th>
                                <th>Location</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($today_schedule as $item): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($item['start_time'] . ' - ' . $item['end_time']); ?></strong></td>
                                <td><?php echo htmlspecialchars($item['activity']); ?></td>
                                <td><?php echo htmlspecialchars($item['location'] ?? '-'); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php
                    else:
                ?>
                <div class="alert alert-info mb-0">
                    <i class="fas fa-calendar me-2"></i>No schedule for today (<?php echo $today_day; ?>). <a href="?action=schedule">Add a schedule</a>
                </div>
                <?php
                    endif;
                } catch (Exception $e) {
                    // Table might not exist
                    echo '<div class="alert alert-info mb-0"><i class="fas fa-calendar me-2"></i>No schedule yet. <a href="?action=schedule">Create your first schedule</a></div>';
                }
                ?>
            </div>

            <div class="content-card mt-4">
                <h4><i class="fas fa-info-circle me-2"></i>System Information</h4>
                <ul class="list-unstyled">
                    <li><strong>Server:</strong> <?php echo $_SERVER['SERVER_SOFTWARE']; ?></li>
                    <li><strong>PHP Version:</strong> <?php echo phpversion(); ?></li>
                    <li><strong>Database:</strong> MySQL</li>
                    <li><strong>System Status:</strong> <span class="badge bg-success">Online</span></li>
                    <li><strong>Last Activity:</strong> <span class="badge bg-info">Recent</span></li>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Sections Management -->
        <?php if ($action === 'sections'): ?>
            <div class="row mb-4">
                <div class="col-12">
                    <h4 class="mb-4"><i class="fas fa-layer-group me-2"></i>Students by Sections</h4>
                </div>
            </div>

            <?php
            // Define 7 sections
            $sections = ['serenity', 'sagacity', 'simplicity', 'solidarity', 'sincerity', 'sublimity', 'serendipity'];
            
            foreach ($sections as $section):
                // Get the advisor for this section
                $stmt = $conn->prepare("SELECT teacher_id, name FROM teachers WHERE advisor_section = ?");
                $stmt->execute([$section]);
                $advisor = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Get students in this section
                $stmt = $conn->prepare("SELECT * FROM student WHERE section = ? ORDER BY name ASC");
                $stmt->execute([$section]);
                $section_students = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $section_count = count($section_students);
                
                // Get attendance stats for this section
                $stmt = $conn->prepare("SELECT COUNT(*) FROM attendance a 
                    INNER JOIN student s ON a.student_id = s.student_id 
                    WHERE s.section = ? AND a.date = CURDATE()");
                $stmt->execute([$section]);
                $present_count = $stmt->fetchColumn();
                
                $stmt = $conn->prepare("SELECT COUNT(*) FROM attendance a 
                    INNER JOIN student s ON a.student_id = s.student_id 
                    WHERE s.section = ? AND a.date = CURDATE() AND a.status = 'Late'");
                $stmt->execute([$section]);
                $late_count = $stmt->fetchColumn();
                
                $attendance_rate = $section_count > 0 ? round(($present_count / $section_count) * 100) : 0;
            ?>
            
            <div class="content-card mb-4">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                    <div>
                        <h5 class="mb-0"><i class="fas fa-users me-2"></i>Section <?php echo ucfirst($section); ?></h5>
                        <small class="text-muted"><?php echo $section_count; ?> Students | Today: <?php echo $present_count; ?> Present, <?php echo $late_count; ?> Late | 
                        Advisor: <?php if ($advisor): ?><strong><?php echo htmlspecialchars($advisor['name']); ?> (<?php echo htmlspecialchars($advisor['teacher_id']); ?>)</strong><?php else: ?><em>Not Assigned</em><?php endif; ?></small>
                    </div>
                    <div>
                        <span class="badge bg-<?php echo $attendance_rate >= 80 ? 'success' : ($attendance_rate >= 60 ? 'warning' : 'danger'); ?>" style="font-size: 1rem;">
                            <?php echo $attendance_rate; ?>% Attendance
                        </span>
                    </div>
                </div>

                <?php if ($section_count > 0): ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover">
                        <thead>
                            <tr>
                                <th>Student ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>RFID Number</th>
                                <th>Today's Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($section_students as $student): 
                                $stmt = $conn->prepare("SELECT status FROM attendance WHERE student_id = ? AND date = CURDATE()");
                                $stmt->execute([$student['student_id']]);
                                $today_att = $stmt->fetch(PDO::FETCH_ASSOC);
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                <td><?php echo htmlspecialchars($student['name']); ?></td>
                                <td><?php echo htmlspecialchars($student['email'] ?? '-'); ?></td>
                                <td><code class="text-secondary"><?php echo htmlspecialchars($student['rfid_uid'] ?? '-'); ?></code></td>
                                <td>
                                    <?php if ($today_att): ?>
                                        <?php if ($today_att['status'] === 'Present'): ?>
                                            <span class="badge bg-success">Present</span>
                                        <?php elseif ($today_att['status'] === 'Late'): ?>
                                            <span class="badge bg-warning">Late</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Absent</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="badge bg-light text-dark">No Check-in</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="alert alert-info mb-0">
                    <i class="fas fa-info-circle me-2"></i>No students in this section yet.
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <!-- Section Schedule Management -->
        <?php if ($action === 'section-schedule'): ?>
            <style>
                .schedule-wrapper { padding: 30px 0; }
                .schedule-header { margin-bottom: 30px; }
                .schedule-header h4 { font-weight: 700; color: white; font-size: 1.8rem; margin-bottom: 8px; }
                .schedule-header p { color: #666; font-size: 1rem; margin: 0; }
                
                .schedule-card { 
                    background: #3d4454; 
                    border-radius: 12px; 
                    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
                    padding: 25px;
                    margin-bottom: 25px;
                }
                
                .schedule-controls { 
                    display: grid; 
                    grid-template-columns: 1fr 1fr auto; 
                    gap: 15px; 
                    margin-bottom: 30px; 
                    align-items: flex-end;
                }
                
                .form-label { 
                    font-weight: 600; 
                    font-size: 0.95rem; 
                    color: #e0e0e0; 
                    margin-bottom: 8px;
                }
                
                .form-select, .form-control { 
                    background: white;
                    color: #333;
                    border: 1.5px solid #e0e0e0; 
                    border-radius: 8px; 
                    padding: 10px 12px;
                    font-size: 0.95rem;
                    transition: all 0.3s ease;
                }
                
                .form-select:focus, .form-control:focus { 
                    background: white;
                    color: #333;
                    border-color: #007bff; 
                    box-shadow: 0 0 0 3px rgba(0,123,255,0.1);
                }
                
                .table-schedule { 
                    margin-bottom: 0; 
                    border-collapse: separate;
                    border-spacing: 0;
                    overflow: hidden;
                    border-radius: 8px;
                    font-size: 0.9rem;
                }
                
                .table-schedule thead th { 
                    background: linear-gradient(135deg, #6AA1E2 0%, #7EAEF2 100%);
                    color: white;
                    font-weight: 600;
                    text-align: center;
                    padding: 15px 10px;
                    border: none;
                }
                
                .table-schedule tbody td { 
                    border: 1px solid #e8e8e8;
                    padding: 12px 8px;
                    text-align: center;
                    vertical-align: middle;
                    min-height: 80px;
                }
                
                .table-schedule tbody tr:hover { background-color: #f9f9f9; }
                
                .time-column { 
                    font-weight: 700; 
                    background: #f5f7fa;
                    position: sticky;
                    left: 0;
                    z-index: 10;
                }
                
                .schedule-cell { 
                    background: linear-gradient(135deg, #6AA1E2 0%, #7EAEF2 100%);
                    color: white;
                    padding: 10px;
                    border-radius: 8px;
                    font-size: 0.85rem;
                    transition: all 0.3s ease;
                    box-shadow: 0 2px 6px rgba(106, 161, 226, 0.2);
                }
                
                .schedule-cell:hover { 
                    box-shadow: 0 4px 12px rgba(106, 161, 226, 0.4);
                    transform: translateY(-2px);
                }
                
                .schedule-subject { font-weight: 700; margin-bottom: 5px; }
                .schedule-teacher { font-size: 0.8rem; opacity: 0.95; }
                
                .add-section { 
                    background: #3d4454; 
                    padding: 25px;
                    border-radius: 8px;
                    border: 1px solid #4a5568;
                    margin-top: 30px;
                }
                
                .add-section h5 { 
                    font-weight: 700;
                    margin-bottom: 20px;
                    color: white;
                }
                
                .btn-success { 
                    background: linear-gradient(135deg, #34c759 0%, #00c896 100%);
                    border: none;
                    font-weight: 600;
                }
                
                .btn-success:hover { opacity: 0.9; }
                
                .no-schedule-msg { 
                    text-align: center; 
                    padding: 60px 20px;
                    color: #999;
                }
                
                @media (max-width: 1024px) {
                    .schedule-controls { grid-template-columns: 1fr; }
                }
            </style>

            <div class="schedule-wrapper">
                <div class="schedule-header">
                    <h4><i class="fas fa-calendar-alt me-2"></i>Section Schedule Management</h4>
                    <p>Assign teachers to class periods for each section. The system will prevent scheduling conflicts.</p>
                </div>

                <div class="schedule-card">
                    <div class="schedule-controls">
                        <div>
                            <label class="form-label"><i class="fas fa-layer-group me-2"></i>Select Section</label>
                            <select id="scheduleSection" class="form-select" onchange="loadWeeklySchedule()">
                                <option value="">-- Choose a section --</option>
                                <?php 
                                $sections = ['serenity', 'sagacity', 'simplicity', 'solidarity', 'sincerity', 'sublimity', 'serendipity'];
                                foreach ($sections as $section):
                                ?>
                                <option value="<?php echo $section; ?>"><?php echo ucfirst($section); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div></div>
                        <button class="btn btn-primary" onclick="loadWeeklySchedule()" style="height: 40px;">
                            <i class="fas fa-sync-alt me-2"></i>Load Schedule
                        </button>
                    </div>

                    <!-- Schedule Display -->
                    <div id="scheduleContainer" style="display: none;">
                        <div style="overflow-x: auto; border-radius: 8px; box-shadow: 0 1px 4px rgba(0,0,0,0.05);">
                            <table class="table table-schedule">
                                <thead>
                                    <tr>
                                        <th style="width: 120px;">Time</th>
                                        <th>Monday</th>
                                        <th>Tuesday</th>
                                        <th>Wednesday</th>
                                        <th>Thursday</th>
                                        <th>Friday</th>
                                        <th>Saturday</th>
                                    </tr>
                                </thead>
                                <tbody id="scheduleBody">
                                    <tr><td colspan="7" class="no-schedule-msg"><div class="spinner-border spinner-border-sm me-2" role="status"></div>Loading schedule...</td></tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Add Schedule Entry -->
                        <div class="add-section">
                            <h5><i class="fas fa-plus-circle me-2"></i>Add Schedule Entry</h5>
                            <div class="row g-3">
                                <div class="col-md-2">
                                    <label class="form-label">Day</label>
                                    <select id="scheduleDay" class="form-select">
                                        <option value="">-- Choose day --</option>
                                        <option value="Monday">Monday</option>
                                        <option value="Tuesday">Tuesday</option>
                                        <option value="Wednesday">Wednesday</option>
                                        <option value="Thursday">Thursday</option>
                                        <option value="Friday">Friday</option>
                                        <option value="Saturday">Saturday</option>
                                    </select>
                                </div>

                                <div class="col-md-2">
                                    <label class="form-label">Time Slot</label>
                                    <select id="timeSlot" class="form-select">
                                        <option value="">-- Choose time --</option>
                                        <option value="7:30-8:30">7:30 - 8:30 AM</option>
                                        <option value="8:30-9:30">8:30 - 9:30 AM</option>
                                        <option value="10:00-11:00">10:00 - 11:00 AM</option>
                                        <option value="11:00-12:00">11:00 AM - 12:00 PM</option>
                                        <option value="1:00-2:00">1:00 - 2:00 PM</option>
                                        <option value="2:00-3:00">2:00 - 3:00 PM</option>
                                        <option value="3:15-4:15">3:15 - 4:15 PM</option>
                                    </select>
                                </div>

                                <div class="col-md-2">
                                    <label class="form-label">Select Teacher</label>
                                    <select id="teacherSelect" class="form-select" onchange="updateSubjectField()">
                                        <option value="">-- Choose teacher --</option>
                                    </select>
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label">Subject</label>
                                    <input type="text" id="subjectField" class="form-control" placeholder="Subject (auto-filled, editable)">
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label">&nbsp;</label>
                                    <button class="btn btn-success w-100" onclick="addScheduleEntry()">
                                        <i class="fas fa-plus me-2"></i>Add Entry
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="noSectionMessage" class="alert alert-info text-center py-5 mb-0">
                        <i class="fas fa-info-circle me-2"></i>Select a section to manage its schedule
                    </div>
                </div>
            </div>

            <script>
                let allTeachers = [];

                // Initialize on page load
                document.addEventListener('DOMContentLoaded', function() {
                    loadTeachers();
                });

                function loadTeachers() {
                    // Fetch teachers from database
                    const teachers = <?php
                        try {
                            $stmt = $conn->query("SELECT teacher_id, name, subject FROM teachers ORDER BY name ASC");
                            $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            echo json_encode($teachers);
                        } catch (Exception $e) {
                            echo json_encode([]);
                        }
                    ?>;
                    
                    allTeachers = teachers || [];
                    populateTeacherSelect();
                }

                function populateTeacherSelect() {
                    const select = document.getElementById('teacherSelect');
                    select.innerHTML = '<option value="">-- Choose teacher --</option>';
                    
                    allTeachers.forEach(teacher => {
                        const option = document.createElement('option');
                        option.value = teacher.teacher_id;
                        option.textContent = teacher.name + (teacher.subject ? ' (' + teacher.subject + ')' : '');
                        option.dataset.subject = teacher.subject || '';
                        select.appendChild(option);
                    });
                }

                function updateSubjectField() {
                    const select = document.getElementById('teacherSelect');
                    const selectedOption = select.options[select.selectedIndex];
                    const subjectField = document.getElementById('subjectField');
                    subjectField.value = selectedOption.dataset.subject || '';
                }

                function loadWeeklySchedule() {
                    const section = document.getElementById('scheduleSection').value;
                    const container = document.getElementById('scheduleContainer');
                    const noSectionMessage = document.getElementById('noSectionMessage');

                    if (!section) {
                        container.style.display = 'none';
                        noSectionMessage.style.display = 'block';
                        return;
                    }

                    noSectionMessage.style.display = 'none';
                    container.style.display = 'block';

                    const days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                    const timeSlots = ['7:30-8:30', '8:30-9:30', '10:00-11:00', '11:00-12:00', '1:00-2:00', '2:00-3:00', '3:15-4:15'];
                    
                    // Fetch schedule for all days
                    Promise.all(days.map(day => 
                        fetch(`admin_panel.php?api=schedule&action=get_schedule&section=${encodeURIComponent(section)}&day=${encodeURIComponent(day)}`)
                            .then(res => res.json())
                    ))
                    .then(responses => {
                        const tbody = document.getElementById('scheduleBody');
                        tbody.innerHTML = '';

                        // Build the table
                        timeSlots.forEach(timeSlot => {
                            const row = document.createElement('tr');
                            const timeCell = document.createElement('td');
                            timeCell.className = 'time-column';
                            timeCell.textContent = timeSlot;
                            row.appendChild(timeCell);

                            days.forEach((day, dayIndex) => {
                                const cell = document.createElement('td');
                                
                                const scheduleData = responses[dayIndex];
                                const entry = scheduleData.schedule ? scheduleData.schedule.find(e => e.time_slot === timeSlot) : null;

                                if (entry) {
                                    const cellContent = document.createElement('div');
                                    cellContent.className = 'schedule-cell';
                                    cellContent.innerHTML = `
                                        <div class="schedule-subject">${entry.subject || '-'}</div>
                                        <div class="schedule-teacher">${entry.teacher_name}</div>
                                        <button class="btn btn-sm btn-light" onclick="event.stopPropagation(); removeScheduleEntry(${entry.id})" style="padding: 3px 8px; font-size: 0.7rem; margin-top: 5px;">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    `;
                                    cell.appendChild(cellContent);
                                } else {
                                    cell.textContent = '-';
                                    cell.style.color = '#ddd';
                                    cell.style.fontSize = '1.2rem';
                                }

                                row.appendChild(cell);
                            });

                            tbody.appendChild(row);
                        });
                    })
                    .catch(err => {
                        console.error('Error loading schedule:', err);
                        document.getElementById('scheduleBody').innerHTML = '<tr><td colspan="7" style="text-align: center; color: #dc3545; padding: 40px 20px;">Error loading schedule</td></tr>';
                    });
                }

                function addScheduleEntry() {
                    const section = document.getElementById('scheduleSection').value;
                    const day = document.getElementById('scheduleDay').value;
                    const timeSlot = document.getElementById('timeSlot').value;
                    const teacherId = document.getElementById('teacherSelect').value;
                    const subject = document.getElementById('subjectField').value;

                    if (!section || !day || !timeSlot || !teacherId) {
                        alert('Please fill in all required fields');
                        return;
                    }

                    const formData = new FormData();
                    formData.append('action', 'add_schedule');
                    formData.append('section', section);
                    formData.append('day', day);
                    formData.append('time_slot', timeSlot);
                    formData.append('subject', subject);
                    formData.append('teacher_id', teacherId);

                    fetch('admin_panel.php?api=schedule&action=add_schedule', {
                        method: 'POST',
                        body: formData
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.error) {
                            alert('Error: ' + data.error);
                            return;
                        }
                        alert('Schedule added successfully!');
                        document.getElementById('scheduleDay').value = '';
                        document.getElementById('timeSlot').value = '';
                        document.getElementById('teacherSelect').value = '';
                        document.getElementById('subjectField').value = '';
                        loadWeeklySchedule();
                    })
                    .catch(err => {
                        console.error('Error:', err);
                        alert('Error adding schedule entry');
                    });
                }

                function removeScheduleEntry(id) {
                    if (!confirm('Remove this schedule entry?')) return;

                    const formData = new FormData();
                    formData.append('action', 'remove_schedule');
                    formData.append('id', id);

                    fetch('admin_panel.php?api=schedule&action=remove_schedule', {
                        method: 'POST',
                        body: formData
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.error) {
                            alert('Error: ' + data.error);
                            return;
                        }
                        alert('Schedule removed successfully!');
                        loadWeeklySchedule();
                    })
                    .catch(err => {
                        console.error('Error:', err);
                        alert('Error removing schedule entry');
                    });
                }
            </script>
        <?php endif; ?>

        <!-- Sellers Management -->
        <?php if ($action === 'sellers'): ?>
            <div class="content-card">
                <button class="btn btn-primary mb-4" data-bs-toggle="modal" data-bs-target="#addSellerModal">
                    <i class="fas fa-plus-circle me-2"></i>Add New Seller
                </button>

                <h5 class="mt-4">Sellers List</h5>
                <form method="GET" class="mb-3">
                    <input type="hidden" name="action" value="sellers">
                    <div class="row">
                        <div class="col-md-8">
                            <input type="text" class="form-control" name="search" placeholder="Search by seller ID, store name, email, or phone..." value="<?php echo htmlspecialchars($search_query); ?>">
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-secondary w-100"><i class="fas fa-search me-2"></i>Search</button>
                        </div>
                    </div>
                </form>

                <div class="table-responsive" style="max-height: 600px; overflow-y: auto; overflow-x: auto; border: 1px solid var(--border-color); border-radius: 8px;">
                    <table class="table table-sm table-hover mb-0">
                        <thead style="position: sticky; top: 0;">
                            <tr>
                                <th>Seller ID</th>
                                <th>Store Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            try {
                                $query = "SELECT * FROM canteen_sellers";
                                $params = [];
                                
                                if ($search_query) {
                                    $query .= " WHERE seller_id LIKE ? OR store_name LIKE ? OR email LIKE ? OR phone LIKE ?";
                                    $search_param = '%' . $search_query . '%';
                                    $params = [$search_param, $search_param, $search_param, $search_param];
                                }
                                
                                $query .= " ORDER BY created_at DESC";
                                $stmt = $conn->prepare($query);
                                $stmt->execute($params);
                                $sellers = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                
                                if (empty($sellers)) {
                                    echo '<tr><td colspan="7" class="text-center text-muted">No sellers found</td></tr>';
                                } else {
                                    foreach ($sellers as $seller):
                            ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($seller['seller_id']); ?></strong></td>
                                <td><?php echo htmlspecialchars($seller['store_name']); ?></td>
                                <td><?php echo htmlspecialchars($seller['email']); ?></td>
                                <td><?php echo htmlspecialchars($seller['phone']); ?></td>
                                <td>
                                    <?php if ($seller['is_active']): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small class="text-muted"><?php echo date('M d, Y', strtotime($seller['created_at'])); ?></small>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#editSellerModal" onclick="editSeller('<?php echo htmlspecialchars($seller['seller_id']); ?>', '<?php echo htmlspecialchars($seller['store_name']); ?>', '<?php echo htmlspecialchars($seller['description']); ?>', '<?php echo htmlspecialchars($seller['phone']); ?>', '<?php echo htmlspecialchars($seller['email']); ?>', <?php echo $seller['is_active'] ? 'true' : 'false'; ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#changeSellerPasswordModal" onclick="openChangePasswordModal('<?php echo htmlspecialchars($seller['seller_id']); ?>', '<?php echo htmlspecialchars($seller['store_name']); ?>')">
                                        <i class="fas fa-key"></i>
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="if(confirm('Delete this seller?')) { document.getElementById('deleteSellerForm').innerHTML = '<form method=&quot;POST&quot;><input type=&quot;hidden&quot; name=&quot;action&quot; value=&quot;delete_seller&quot;><input type=&quot;hidden&quot; name=&quot;seller_id&quot; value=&quot;<?php echo htmlspecialchars($seller['seller_id']); ?>&quot;><button type=&quot;submit&quot; style=&quot;display:none;&quot;></button></form>'; document.querySelector('#deleteSellerForm form').submit(); }">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; } ?>\n                            <?php } catch (Exception $e) { echo '<tr><td colspan="7" class="text-danger">Error: ' . htmlspecialchars($e->getMessage()) . '</td></tr>'; } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
        <?php if ($action === 'teachers'): ?>
            <div class="content-card">
                <button class="btn btn-primary mb-4" data-bs-toggle="modal" data-bs-target="#addTeacherModal">
                    <i class="fas fa-plus-circle me-2"></i>Add New Teacher
                </button>

                <h5 class="mt-4">Teachers List</h5>
                <form method="GET" class="mb-3">
                    <input type="hidden" name="action" value="teachers">
                    <div class="row">
                        <div class="col-md-8">
                            <input type="text" class="form-control" name="search" placeholder="Search by name or ID..." value="<?php echo htmlspecialchars($search_query); ?>">
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-secondary w-100"><i class="fas fa-search me-2"></i>Search</button>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Subject</th>
                                <th>Advisor Section</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $query = "SELECT * FROM teachers WHERE 1=1";
                            if ($search_query) {
                                $query .= " AND (name LIKE ? OR teacher_id LIKE ?)";
                                $teachers = $conn->prepare($query . " ORDER BY teacher_id DESC")->execute(["%$search_query%", "%$search_query%"]);
                                $teachers = $conn->prepare($query . " ORDER BY teacher_id DESC")->fetchAll(PDO::FETCH_ASSOC);
                            } else {
                                $teachers = $conn->query($query . " ORDER BY teacher_id DESC")->fetchAll(PDO::FETCH_ASSOC);
                            }
                            foreach ($teachers as $teacher):
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($teacher['teacher_id']); ?></td>
                                <td><?php echo htmlspecialchars($teacher['name']); ?></td>
                                <td><?php echo htmlspecialchars($teacher['email']); ?></td>
                                <td><?php echo htmlspecialchars($teacher['subject']); ?></td>
                                <td>
                                    <?php if (!empty($teacher['advisor_section'])): ?>
                                        <span class="badge bg-success"><?php echo ucfirst($teacher['advisor_section']); ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">None</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-warning btn-sm btn-action" data-bs-toggle="modal" data-bs-target="#editTeacherModal" onclick="editTeacher('<?php echo htmlspecialchars($teacher['teacher_id']); ?>', '<?php echo htmlspecialchars($teacher['name']); ?>', '<?php echo htmlspecialchars($teacher['email']); ?>', '<?php echo htmlspecialchars($teacher['subject']); ?>', '<?php echo htmlspecialchars($teacher['advisor_section'] ?? ''); ?>')">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <form method="POST" style="display: inline;">
                                        <?php echo csrfField(); ?>
                                        <input type="hidden" name="action" value="delete_teacher">
                                        <input type="hidden" name="teacher_id" value="<?php echo $teacher['teacher_id']; ?>">
                                        <button type="submit" class="btn btn-danger btn-sm btn-action" onclick="return confirm('Delete this teacher?')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <!-- Students Management -->
        <?php if ($action === 'students'): ?>
            <div class="content-card">
                <button class="btn btn-primary mb-4" data-bs-toggle="modal" data-bs-target="#addStudentModal">
                    <i class="fas fa-plus-circle me-2"></i>Add New Student
                </button>

                <h5 class="mt-4">Students List</h5>
                <form method="GET" class="mb-3">
                    <input type="hidden" name="action" value="students">
                    <div class="row">
                        <div class="col-md-8">
                            <input type="text" class="form-control" name="search" placeholder="Search by name, ID, or email..." value="<?php echo htmlspecialchars($search_query); ?>">
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-secondary w-100"><i class="fas fa-search me-2"></i>Search</button>
                        </div>
                    </div>
                </form>

                <div class="table-responsive" style="max-height: 600px; overflow-y: auto; overflow-x: auto; border: 1px solid var(--border-color); border-radius: 8px;">
                    <table class="table table-sm table-hover mb-0">
                        <thead style="position: sticky; top: 0;">
                            <tr>
                                <th style="min-width: 100px;">Student ID</th>
                                <th style="min-width: 150px;">Full Name</th>
                                <th style="min-width: 150px;">Email</th>
                                <th style="min-width: 150px;">RFID Number</th>
                                <th style="min-width: 100px;">Course</th>
                                <th style="min-width: 80px;">Section</th>
                                <th style="min-width: 140px;">Created</th>
                                <th style="min-width: 100px; text-align: center;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $query = "SELECT * FROM student WHERE 1=1";
                            if ($search_query) {
                                $query .= " AND (name LIKE ? OR student_id LIKE ? OR email LIKE ?)";
                                $stmt = $conn->prepare($query . " ORDER BY section ASC, name ASC");
                                $stmt->execute(["%$search_query%", "%$search_query%", "%$search_query%"]);
                                $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            } else {
                                $students = $conn->query($query . " ORDER BY section ASC, name ASC")->fetchAll(PDO::FETCH_ASSOC);
                            }
                            foreach ($students as $student):
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                <td><?php echo htmlspecialchars($student['name']); ?></td>
                                <td><?php echo htmlspecialchars($student['email'] ?? '-'); ?></td>
                                <td><code><?php echo htmlspecialchars($student['rfid_uid'] ?? '-'); ?></code></td>
                                <td><?php echo htmlspecialchars($student['course'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($student['section'] ?? '-'); ?></td>
                                <td>
                                    <?php if ($student['created_at']): ?>
                                        <small><?php echo date('M d, Y', strtotime($student['created_at'])); ?></small>
                                    <?php else: ?>
                                        <small class="text-muted">-</small>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: center;">
                                    <button class="btn btn-warning btn-sm btn-action" data-bs-toggle="modal" data-bs-target="#editStudentModal" onclick="editStudent('<?php echo htmlspecialchars($student['student_id']); ?>', '<?php echo htmlspecialchars($student['name']); ?>', '<?php echo htmlspecialchars($student['email']); ?>', '<?php echo htmlspecialchars($student['rfid_uid']); ?>', '<?php echo htmlspecialchars($student['course']); ?>', '<?php echo htmlspecialchars($student['section']); ?>')">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <form method="POST" style="display: inline;">
                                        <?php echo csrfField(); ?>
                                        <input type="hidden" name="action" value="delete_student">
                                        <input type="hidden" name="student_id" value="<?php echo $student['student_id']; ?>">
                                        <button type="submit" class="btn btn-danger btn-sm btn-action" onclick="return confirm('Delete this student?')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <!-- Add Seller Modal -->
        <div class="modal fade" id="addSellerModal" tabindex="-1" aria-labelledby="addSellerTitle" data-bs-backdrop="true" data-bs-keyboard="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="addSellerTitle">Add New Seller</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form method="POST">
                        <div class="modal-body">
                            <?php echo csrfField(); ?>
                            <input type="hidden" name="action" value="add_seller">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Seller ID</label>
                                    <input type="text" class="form-control" name="seller_id" placeholder="SELLER001" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Store Name</label>
                                    <input type="text" class="form-control" name="store_name" placeholder="Store Name" required>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" class="form-control" name="email" placeholder="user@example.invalid">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Phone</label>
                                    <input type="tel" class="form-control" name="phone" placeholder="09XX-XXX-XXXX">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Password</label>
                                <input type="password" class="form-control" name="password" placeholder="1234" value="">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea class="form-control" name="description" rows="3" placeholder="Store description..."></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Add Seller</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Edit Seller Modal -->
        <div class="modal fade" id="editSellerModal" tabindex="-1" aria-labelledby="editSellerTitle" data-bs-backdrop="true" data-bs-keyboard="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editSellerTitle">Edit Seller</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form method="POST">
                        <div class="modal-body">
                            <?php echo csrfField(); ?>
                            <input type="hidden" name="action" value="edit_seller">
                            <input type="hidden" name="seller_id" id="editSellerId">
                            <div class="mb-3">
                                <label class="form-label">Store Name</label>
                                <input type="text" class="form-control" name="store_name" id="editStoreName" required>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" class="form-control" name="email" id="editSellerEmail">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Phone</label>
                                    <input type="tel" class="form-control" name="phone" id="editSellerPhone">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea class="form-control" name="description" id="editSellerDescription" rows="3"></textarea>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_active" id="editSellerStatus" checked>
                                <label class="form-check-label" for="editSellerStatus">
                                    Active Status
                                </label>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Update Seller</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div id="deleteSellerForm"></div>
        
        <!-- Change Seller Password Modal -->
        <div class="modal fade" id="changeSellerPasswordModal" tabindex="-1" aria-labelledby="changePasswordTitle" data-bs-backdrop="true" data-bs-keyboard="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="changePasswordTitle">Change Seller ID & Password</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form method="POST">
                        <div class="modal-body">
                            <?php echo csrfField(); ?>
                            <input type="hidden" name="action" value="change_seller_password">
                            <input type="hidden" name="seller_id" id="changePasswordSellerId">
                            <div class="alert alert-info mb-3">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong id="changePasswordSellerName"></strong>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">New Seller ID (Optional)</label>
                                <input type="text" class="form-control" name="new_seller_id" id="newSellerId" placeholder="Leave blank to keep current ID">
                                <small class="text-muted">Only change if you want to update the seller's login ID</small>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">New Password *</label>
                                <input type="text" class="form-control" name="new_password" id="newSellerPassword" placeholder="Enter new password" required>
                                <small class="text-muted">Default suggested password: 1234</small>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-warning"><i class="fas fa-save me-2"></i>Update Details</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Attendance Management -->
        <?php if ($action === 'attendance'): ?>
            <div class="content-card">
                <!-- Header Section -->
                <div class="attendance-header mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h2 class="mb-1"><i class="fas fa-calendar-check me-3" style="color: var(--accent-color);"></i>Attendance Management</h2>
                            <p class="text-muted mb-0">Track and manage student attendance records</p>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="admin_panel.php?action=attendance&export=csv" class="btn btn-outline-success">
                                <i class="fas fa-download me-2"></i>Export to CSV
                            </a>
                            <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#clearAttendanceModal">
                                <i class="fas fa-trash me-2"></i>Clear All
                            </button>
                        </div>
                    </div>

                    <!-- Statistics Cards -->
                    <?php
                    // Get statistics
                    $stats_query = "SELECT 
                        COUNT(*) as total,
                        SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present_count,
                        SUM(CASE WHEN status = 'Late' THEN 1 ELSE 0 END) as late_count,
                        SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) as absent_count
                        FROM attendance WHERE 1=1";
                    $stats_params = [];
                    
                    if ($filter_date) {
                        $stats_query .= " AND date = ?";
                        $stats_params[] = $filter_date;
                    }
                    if ($filter_status) {
                        $stats_query .= " AND status = ?";
                        $stats_params[] = $filter_status;
                    }
                    if ($filter_student) {
                        $stats_query .= " AND student_id IN (SELECT student_id FROM student WHERE name LIKE ? OR student_id LIKE ?)";
                        $stats_params[] = "%$filter_student%";
                        $stats_params[] = "%$filter_student%";
                    }
                    
                    if ($stats_params) {
                        $stmt = $conn->prepare($stats_query);
                        $stmt->execute($stats_params);
                    } else {
                        $stmt = $conn->query($stats_query);
                    }
                    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
                    ?>
                    
                    <div class="row g-3 mb-4">
                        <div class="col-md-3">
                            <div class="stat-card stat-total">
                                <div class="stat-icon"><i class="fas fa-list"></i></div>
                                <div class="stat-content">
                                    <div class="stat-value"><?php echo $stats['total'] ?? 0; ?></div>
                                    <div class="stat-label">Total Records</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-card stat-present">
                                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                                <div class="stat-content">
                                    <div class="stat-value"><?php echo $stats['present_count'] ?? 0; ?></div>
                                    <div class="stat-label">Present</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-card stat-late">
                                <div class="stat-icon"><i class="fas fa-clock"></i></div>
                                <div class="stat-content">
                                    <div class="stat-value"><?php echo $stats['late_count'] ?? 0; ?></div>
                                    <div class="stat-label">Late</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-card stat-absent">
                                <div class="stat-icon"><i class="fas fa-user-slash"></i></div>
                                <div class="stat-content">
                                    <div class="stat-value"><?php echo $stats['absent_count'] ?? 0; ?></div>
                                    <div class="stat-label">Absent</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters Section -->
                <div class="filters-section mb-4">
                    <div class="d-flex align-items-center mb-3">
                        <h5 class="mb-0"><i class="fas fa-filter me-2"></i>Filter Records</h5>
                        <?php if ($filter_date || $filter_status || $filter_student): ?>
                            <a href="admin_panel.php?action=attendance" class="ms-auto btn btn-sm btn-outline-secondary">
                                <i class="fas fa-times me-1"></i>Clear Filters
                            </a>
                        <?php endif; ?>
                    </div>
                    
                    <form method="GET" class="row g-3">
                        <input type="hidden" name="action" value="attendance">
                        
                        <div class="col-md-3">
                            <label class="form-label">Date</label>
                            <input type="date" class="form-control" name="filter_date" value="<?php echo htmlspecialchars($filter_date); ?>">
                        </div>
                        
                        <div class="col-md-3">
                            <label class="form-label">Status</label>
                            <select class="form-control" name="filter_status">
                                <option value="">All Status</option>
                                <option value="Present" <?php echo $filter_status === 'Present' ? 'selected' : ''; ?>>Present</option>
                                <option value="Late" <?php echo $filter_status === 'Late' ? 'selected' : ''; ?>>Late</option>
                                <option value="Absent" <?php echo $filter_status === 'Absent' ? 'selected' : ''; ?>>Absent</option>
                            </select>
                        </div>
                        
                        <div class="col-md-4">
                            <label class="form-label">Student (Name or ID)</label>
                            <input type="text" class="form-control" name="filter_student" placeholder="Search..." value="<?php echo htmlspecialchars($filter_student); ?>">
                        </div>
                        
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search me-2"></i>Search
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Table Section -->
                <div class="attendance-table-wrapper">
                    <div class="table-responsive">
                        <table class="table table-hover attendance-table">
                            <thead>
                                <tr>
                                    <th style="width: 30%;">Student Name</th>
                                    <th style="width: 20%;">Student ID</th>
                                    <th style="width: 15%;">Date</th>
                                    <th style="width: 15%;">Time In</th>
                                    <th style="width: 20%;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $query = "SELECT a.*, s.name, s.student_id FROM attendance a LEFT JOIN student s ON a.student_id = s.student_id WHERE 1=1";
                                $params = [];
                                
                                if ($filter_date) {
                                    $query .= " AND a.date = ?";
                                    $params[] = $filter_date;
                                }
                                if ($filter_status) {
                                    $query .= " AND a.status = ?";
                                    $params[] = $filter_status;
                                }
                                if ($filter_student) {
                                    $query .= " AND (s.name LIKE ? OR s.student_id LIKE ?)";
                                    $params[] = "%$filter_student%";
                                    $params[] = "%$filter_student%";
                                }
                                
                                $query .= " ORDER BY a.date DESC, a.time_in DESC LIMIT 200";
                                
                                if ($params) {
                                    $stmt = $conn->prepare($query);
                                    $stmt->execute($params);
                                    $attendance = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                } else {
                                    $attendance = $conn->query($query)->fetchAll(PDO::FETCH_ASSOC);
                                }
                                
                                if (count($attendance) > 0):
                                    foreach ($attendance as $att):
                                    ?>
                                    <tr class="attendance-row">
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-user-circle me-2" style="font-size: 1.2rem; color: var(--accent-color);"></i>
                                                <span><?php echo htmlspecialchars($att['name'] ?? 'Unknown'); ?></span>
                                            </div>
                                        </td>
                                        <td><code><?php echo htmlspecialchars($att['student_id'] ?? '-'); ?></code></td>
                                        <td><?php echo date('M d, Y', strtotime($att['date'])); ?></td>
                                        <td><?php echo $att['time_in']; ?></td>
                                        <td>
                                            <?php if ($att['status'] === 'Present'): ?>
                                                <span class="badge badge-present">
                                                    <i class="fas fa-check-circle me-1"></i>Present
                                                </span>
                                            <?php elseif ($att['status'] === 'Late'): ?>
                                                <span class="badge badge-late">
                                                    <i class="fas fa-clock me-1"></i>Late
                                                </span>
                                            <?php else: ?>
                                                <span class="badge badge-absent">
                                                    <i class="fas fa-user-slash me-1"></i>Absent
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php
                                    endforeach;
                                else:
                                ?>
                                <tr>
                                    <td colspan="5" class="text-center py-4">
                                        <i class="fas fa-inbox" style="font-size: 2rem; color: var(--primary-text-light); margin-bottom: 10px;"></i>
                                        <div class="text-muted">No attendance records found</div>
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Clear All Modal -->
            <div class="modal fade" id="clearAttendanceModal" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header border-bottom">
                            <h5 class="modal-title"><i class="fas fa-exclamation-triangle me-2 text-danger"></i>Clear All Records</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <p class="mb-0">
                                <strong>Warning:</strong> This action will permanently delete ALL attendance records. This cannot be undone.
                            </p>
                        </div>
                        <div class="modal-footer border-top">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="clear_attendance">
                                <button type="submit" class="btn btn-danger">
                                    <i class="fas fa-trash me-2"></i>Yes, Delete All
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            </div>
        <?php endif; ?>

        <!-- Handle CSV Export -->
        <?php if (isset($_GET['export']) && $_GET['export'] === 'csv' && $action === 'attendance'): 
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="attendance_' . date('Y-m-d') . '.csv"');
            
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Student ID', 'Student Name', 'Date', 'Time In', 'Status']);
            
            $attendance = $conn->query("
                SELECT a.*, u.name 
                FROM attendance a
                LEFT JOIN users u ON a.student_id = u.student_id
                ORDER BY a.date DESC, a.time_in DESC
            ")->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($attendance as $att) {
                fputcsv($output, [$att['student_id'], $att['name'], $att['date'], $att['time_in'], $att['status']]);
            }
            fclose($output);
            exit;
        endif;
        ?>

        <!-- Modules Management -->
        <?php if ($action === 'modules'): ?>
            <div class="content-card">
                <h4 class="mb-4"><i class="fas fa-book me-2"></i>Uploaded Modules & Files</h4>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Teacher</th>
                                <th>Type</th>
                                <th>Category</th>
                                <th>Visible</th>
                                <th>Upload Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $modules = $conn->query("
                                SELECT tm.*, t.name as teacher_name 
                                FROM teacher_modules tm
                                LEFT JOIN teachers t ON tm.teacher_id = t.teacher_id
                                ORDER BY tm.upload_date DESC
                            ")->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($modules as $mod):
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($mod['module_name']); ?></td>
                                <td><?php echo htmlspecialchars($mod['teacher_name']); ?></td>
                                <td>
                                    <?php if ($mod['item_type'] === 'module'): ?>
                                        <span class="badge bg-primary">Module</span>
                                    <?php else: ?>
                                        <span class="badge bg-info">File</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($mod['module_type']); ?></td>
                                <td>
                                    <?php if ($mod['is_visible']): ?>
                                        <span class="badge bg-success">Yes</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">No</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($mod['upload_date'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <!-- Reports -->
        <?php if ($action === 'reports'): ?>
            <div class="content-card">
                <h4 class="mb-4"><i class="fas fa-chart-bar me-2"></i>Reports & Analytics</h4>
                
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Attendance Statistics</h5>
                                <?php
                                $total_att = $conn->query("SELECT COUNT(*) FROM attendance")->fetchColumn();
                                $present = $conn->query("SELECT COUNT(*) FROM attendance WHERE status = 'Present'")->fetchColumn();
                                $late = $conn->query("SELECT COUNT(*) FROM attendance WHERE status = 'Late'")->fetchColumn();
                                ?>
                                <ul class="list-unstyled">
                                    <li><strong>Total Records:</strong> <?php echo $total_att; ?></li>
                                    <li><strong>Present:</strong> <?php echo $present; ?> (<?php echo $total_att > 0 ? round(($present/$total_att)*100) : 0; ?>%)</li>
                                    <li><strong>Late:</strong> <?php echo $late; ?> (<?php echo $total_att > 0 ? round(($late/$total_att)*100) : 0; ?>%)</li>
                                </ul>
                                <a href="admin_panel.php?action=attendance&export=csv" class="btn btn-primary mt-3 w-100">
                                    <i class="fas fa-download me-2"></i>Export Attendance Data
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">User Statistics</h5>
                                <?php
                                $teachers = $conn->query("SELECT COUNT(*) FROM teachers")->fetchColumn();
                                $students = $conn->query("SELECT COUNT(*) FROM student")->fetchColumn();
                                $modules = $conn->query("SELECT COUNT(*) FROM teacher_modules")->fetchColumn();
                                ?>
                                <ul class="list-unstyled">
                                    <li><strong>Total Teachers:</strong> <?php echo $teachers; ?></li>
                                    <li><strong>Total Students:</strong> <?php echo $students; ?></li>
                                    <li><strong>Total Modules:</strong> <?php echo $modules; ?></li>
                                    <li><strong>Avg Attendance Rate:</strong> <?php echo $total_att > 0 && $students > 0 ? round(($present / ($total_att))*100) : 0; ?>%</li>
                                </ul>
                                <button class="btn btn-primary mt-3 w-100" onclick="downloadTeacherReport()">
                                    <i class="fas fa-download me-2"></i>Export Users
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Today's Summary</h5>
                                <?php
                                $today = date('Y-m-d');
                                $today_total = $conn->query("SELECT COUNT(*) FROM attendance WHERE date = '$today'")->fetchColumn();
                                $today_present = $conn->query("SELECT COUNT(*) FROM attendance WHERE date = '$today' AND status = 'Present'")->fetchColumn();
                                $today_late = $conn->query("SELECT COUNT(*) FROM attendance WHERE date = '$today' AND status = 'Late'")->fetchColumn();
                                ?>
                                <ul class="list-unstyled">
                                    <li><strong>Total Check-ins:</strong> <?php echo $today_total; ?></li>
                                    <li><strong>Present:</strong> <?php echo $today_present; ?></li>
                                    <li><strong>Late:</strong> <?php echo $today_late; ?></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">System Health</h5>
                                <ul class="list-unstyled">
                                    <li><strong>Database:</strong> <span class="badge bg-success">Connected</span></li>
                                    <li><strong>PHP Version:</strong> <?php echo phpversion(); ?></li>
                                    <li><strong>Server Status:</strong> <span class="badge bg-success">Online</span></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Bulk Import -->
        <?php if ($action === 'import'): ?>
            <div class="content-card">
                <h4 class="mb-4"><i class="fas fa-file-upload me-2"></i>Bulk Import Users</h4>
                
                <div class="alert alert-info mb-4">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>CSV Format:</strong> Your CSV file should have headers in the first row.
                    <br><strong>Teachers:</strong> teacher_id, name, email, password, subject
                    <br><strong>Students (Simplified):</strong> student_id, name, rfid_uid, password <em>← Section assigned automatically</em>
                    <br><strong>Students (Full):</strong> student_id, name, rfid_uid, course, section, password, email
                    <br><strong>Valid Sections:</strong> serenity, sagacity, simplicity, solidarity, sincerity, sublimity, serendipity
                    <br><span style="color: #ff6b6b;"><strong>⚠️ System automatically filters:</strong> Invalid sections (for full format), missing required fields</span>
                </div>

                <form method="POST" enctype="multipart/form-data" class="mb-4">
                    <input type="hidden" name="action" value="import_users">
                    <div class="row">
                        <div class="col-md-6">
                            <input type="file" class="form-control" name="csv_file" accept=".csv" required>
                        </div>
                        <div class="col-md-4">
                            <select class="form-control" name="import_type" required>
                                <option value="">Select Import Type</option>
                                <option value="teachers">Teachers</option>
                                <option value="students">Students</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-upload me-2"></i>Import
                            </button>
                        </div>
                    </div>
                </form>

                <div class="card">
                    <div class="card-body">
                        <h5>Sample CSV Files</h5>
                        <p>Download sample CSV templates to use for bulk import:</p>
                        <button class="btn btn-info me-2" onclick="downloadTemplate('teachers')">
                            <i class="fas fa-download me-2"></i>Teachers Template
                        </button>
                        <button class="btn btn-info me-2" onclick="downloadTemplate('students_simple')">
                            <i class="fas fa-download me-2"></i>Students (Simple)
                        </button>
                        <button class="btn btn-info" onclick="downloadTemplate('students')">
                            <i class="fas fa-download me-2"></i>Students (Full)
                        </button>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Activity Log -->
        <?php if ($action === 'activity'): ?>
            <div class="content-card">
                <h4 class="mb-4"><i class="fas fa-history me-2"></i>Admin Activity Log</h4>
                
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Timestamp</th>
                                <th>Action</th>
                                <th>Status</th>
                                <th>Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            try {
                                $logs = $conn->query("
                                    SELECT * FROM admin_activity_log 
                                    ORDER BY timestamp DESC 
                                    LIMIT 200
                                ")->fetchAll(PDO::FETCH_ASSOC);
                                foreach ($logs as $log):
                                ?>
                                <tr>
                                    <td><?php echo date('M d, Y H:i:s', strtotime($log['timestamp'])); ?></td>
                                    <td><?php echo htmlspecialchars($log['action']); ?></td>
                                    <td>
                                        <?php if ($log['status'] === 'SUCCESS'): ?>
                                            <span class="badge bg-success">Success</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Failed</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><small><?php echo htmlspecialchars($log['details']); ?></small></td>
                                </tr>
                                <?php
                                endforeach;
                            } catch (Exception $e) {
                                echo '<tr><td colspan="4" class="text-center text-muted">Activity log not available</td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <!-- Schedule Management -->
        <?php if ($action === 'schedule'): ?>
            <div class="content-card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h4><i class="fas fa-calendar-alt me-2"></i>Weekly Schedule</h4>
                    <button class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#addScheduleModal">
                        <i class="fas fa-plus me-2"></i>Add Schedule
                    </button>
                </div>

                <div class="schedule-grid" style="overflow-x: auto;">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Day</th>
                                <th>Time</th>
                                <th>Activity</th>
                                <th>Location</th>
                                <th>Notes</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                            $all_schedules = [];
                            
                            try {
                                $stmt = $conn->prepare("SELECT * FROM admin_schedule ORDER BY FIELD(day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'), start_time ASC");
                                $stmt->execute();
                                $all_schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            } catch (Exception $e) {
                                // Table might not exist yet
                            }
                            
                            if (count($all_schedules) > 0):
                                foreach ($all_schedules as $item):
                            ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($item['day_of_week']); ?></strong></td>
                                <td><?php echo htmlspecialchars($item['start_time'] . ' - ' . $item['end_time']); ?></td>
                                <td><?php echo htmlspecialchars($item['activity'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($item['location'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars(substr($item['notes'] ?? '', 0, 30)); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-warning" onclick="editSchedule(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['day_of_week']); ?>', '<?php echo $item['start_time']; ?>', '<?php echo $item['end_time']; ?>', '<?php echo htmlspecialchars($item['activity'] ?? ''); ?>', '<?php echo htmlspecialchars($item['location'] ?? ''); ?>', '<?php echo htmlspecialchars($item['notes'] ?? ''); ?>')" data-bs-toggle="modal" data-bs-target="#editScheduleModal">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="deleteSchedule(<?php echo $item['id']; ?>)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php
                                endforeach;
                            else:
                            ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    No schedule entries yet. <a href="#" data-bs-toggle="modal" data-bs-target="#addScheduleModal">Add your first schedule</a>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Weekly Schedule Grid View -->
            <div class="content-card mt-4">
                <h4 class="mb-4"><i class="fas fa-th me-2"></i>Weekly Overview</h4>
                <div style="overflow-x: auto;">
                    <div style="display: grid; grid-template-columns: 100px repeat(6, 1fr); gap: 10px; min-width: 800px;">
                        <!-- Time column header -->
                        <div style="grid-column: 1; font-weight: bold; display: flex; align-items: center;">Time</div>
                        
                        <!-- Day headers -->
                        <?php foreach ($days as $day): ?>
                        <div style="font-weight: bold; text-align: center; padding: 10px; border-bottom: 2px solid #7EAEF2;">
                            <?php echo $day; ?>
                        </div>
                        <?php endforeach; ?>
                        
                        <!-- Time slots -->
                        <?php
                        $times = ['08:00', '09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00'];
                        
                        foreach ($times as $time):
                        ?>
                        <div style="font-weight: bold; text-align: center; padding: 10px; background: rgba(255,255,255,0.05); border-radius: 4px;">
                            <?php echo $time; ?>
                        </div>
                        
                        <?php
                            foreach ($days as $day):
                                $schedule_item = null;
                                foreach ($all_schedules as $item):
                                    if ($item['day_of_week'] === $day && 
                                        strtotime($item['start_time']) <= strtotime($time) && 
                                        strtotime($item['end_time']) > strtotime($time)):
                                        $schedule_item = $item;
                                        break;
                                    endif;
                                endforeach;
                        ?>
                        <div style="padding: 10px; border: 1px solid #7EAEF2; border-radius: 4px; background: <?php echo $schedule_item ? 'rgba(126, 174, 242, 0.2)' : 'transparent'; ?>; font-size: 0.85rem;">
                            <?php if ($schedule_item): ?>
                                <strong><?php echo htmlspecialchars($schedule_item['activity']); ?></strong><br>
                                <small><?php echo htmlspecialchars($schedule_item['location']); ?></small>
                            <?php endif; ?>
                        </div>
                        <?php
                            endforeach;
                        ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Settings -->
        <?php if ($action === 'settings'): ?>
            <div class="content-card">
                <h4><i class="fas fa-cog me-2"></i>System Settings</h4>
                <form method="POST" class="settings-form">
                    <input type="hidden" name="action" value="update_settings">
                    
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <div class="setting-item">
                                <h5><i class="fas fa-clock me-2"></i>Attendance Cutoff Time</h5>
                                <p class="text-muted mb-3">Students are marked Present before this time, Late after</p>
                                <input type="time" class="form-control" name="cutoff_time" value="<?php echo htmlspecialchars($settings['cutoff_time'] ?? '08:00'); ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6 mb-4">
                            <div class="setting-item">
                                <h5><i class="fas fa-file me-2"></i>File Upload Limit</h5>
                                <p class="text-muted mb-3">Maximum file size for module uploads (in MB)</p>
                                <div class="input-group">
                                    <input type="number" class="form-control" name="file_upload_limit" value="<?php echo htmlspecialchars($settings['file_upload_limit'] ?? '50'); ?>" min="1" max="500" required>
                                    <span class="input-group-text">MB</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <div class="setting-item">
                                <h5><i class="fas fa-hourglass-end me-2"></i>Session Timeout</h5>
                                <p class="text-muted mb-3">Admin session inactivity timeout (in seconds)</p>
                                <div class="input-group">
                                    <input type="number" class="form-control" name="session_timeout" value="<?php echo htmlspecialchars($settings['session_timeout'] ?? '3600'); ?>" min="300" max="86400" required>
                                    <span class="input-group-text">seconds</span>
                                </div>
                                <small class="text-muted d-block mt-2">1 hour = 3600 seconds</small>
                            </div>
                        </div>
                        <div class="col-md-6 mb-4">
                            <div class="setting-item">
                                <h5><i class="fas fa-lock me-2"></i>Admin Password (Optional)</h5>
                                <p class="text-muted mb-3">Leave empty to keep current password</p>
                                <input type="password" class="form-control" name="admin_password" placeholder="New password (optional)">
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <h5><i class="fas fa-shield-alt me-2"></i>Security Features</h5>
                        <ul class="list-unstyled">
                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Session timeout enabled</li>
                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Activity logging enabled</li>
                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Data validation enabled</li>
                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>SQL injection protection enabled</li>
                        </ul>
                    </div>
                    
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary" style="background: linear-gradient(135deg, #7EAEF2 0%, #6AA1E2 100%); border: none;">
                            <i class="fas fa-save me-2"></i>Save Settings
                        </button>
                        <button type="reset" class="btn btn-secondary">
                            <i class="fas fa-undo me-2"></i>Reset
                        </button>
                    </div>
                </form>
            </div>
            <style>
                .setting-item {
                    padding: 20px;
                    background: rgba(255, 255, 255, 0.05);
                    border-radius: 8px;
                    border-left: 3px solid #7EAEF2;
                    transition: all 0.3s ease;
                }
                .setting-item:hover {
                    background: rgba(255, 255, 255, 0.08);
                }
                .setting-item h5 {
                    margin-bottom: 10px;
                    color: #fff;
                }
            </style>
        <?php endif; ?>
    </div>

    <!-- All Modals (outside of conditional blocks for proper initialization) -->
    
    <!-- Edit Teacher Modal -->
    <div class="modal fade" id="editTeacherModal" tabindex="-1" aria-labelledby="editTeacherTitle" data-bs-backdrop="true" data-bs-keyboard="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editTeacherTitle">Edit Teacher</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit_teacher">
                        <input type="hidden" name="teacher_id" id="editTeacherId">
                        <div class="mb-3">
                            <label class="form-label">Name</label>
                            <input type="text" class="form-control" name="name" id="editTeacherName" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" id="editTeacherEmail">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Subject</label>
                            <input type="text" class="form-control" name="subject" id="editTeacherSubject">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Advisor Section (Optional)</label>
                            <select class="form-select" name="advisor_section" id="editTeacherAdvisor">
                                <option value="">-- Not an Advisor --</option>
                                <option value="serenity">Serenity</option>
                                <option value="sagacity">Sagacity</option>
                                <option value="simplicity">Simplicity</option>
                                <option value="solidarity">Solidarity</option>
                                <option value="sincerity">Sincerity</option>
                                <option value="sublimity">Sublimity</option>
                                <option value="serendipity">Serendipity</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Teacher Modal -->
    <div class="modal fade" id="addTeacherModal" tabindex="-1" aria-labelledby="addTeacherTitle" data-bs-backdrop="true" data-bs-keyboard="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addTeacherTitle">Add New Teacher</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_teacher">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Teacher ID</label>
                                <input type="text" class="form-control" name="teacher_id" placeholder="T001" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Full Name</label>
                                <input type="text" class="form-control" name="name" placeholder="Full Name" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" placeholder="Email">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Subject</label>
                                <input type="text" class="form-control" name="subject" placeholder="Subject">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" class="form-control" name="password" placeholder="Password" value="">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Advisor Section (Optional)</label>
                            <select class="form-select" name="advisor_section">
                                <option value="">-- Not an Advisor --</option>
                                <option value="serenity">Serenity</option>
                                <option value="sagacity">Sagacity</option>
                                <option value="simplicity">Simplicity</option>
                                <option value="solidarity">Solidarity</option>
                                <option value="sincerity">Sincerity</option>
                                <option value="sublimity">Sublimity</option>
                                <option value="serendipity">Serendipity</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Teacher</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Student Modal -->
    <div class="modal fade" id="addStudentModal" tabindex="-1" aria-labelledby="addStudentTitle" data-bs-backdrop="true" data-bs-keyboard="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addStudentTitle">Add New Student</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_student">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Student ID</label>
                                <input type="text" class="form-control" name="student_id" id="modalStudentId" placeholder="S001" required onchange="autofillLRNModal()">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">LRN (Auto)</label>
                                <input type="text" class="form-control" name="lrn" id="modalLrn" placeholder="LRN" readonly tabindex="-1">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Full Name</label>
                                <input type="text" class="form-control" name="name" placeholder="Full Name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Username/Email</label>
                                <input type="email" class="form-control" name="username" placeholder="user@example.invalid" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">RFID UID</label>
                                <input type="text" class="form-control" name="rfid_uid" placeholder="RFID UID" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Course</label>
                                <input type="text" class="form-control" name="course" placeholder="Grade 10">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Section</label>
                                <select class="form-control" name="section" required>
                                    <option value="">Select Section</option>
                                    <option value="serenity">Serenity</option>
                                    <option value="sagacity">Sagacity</option>
                                    <option value="simplicity">Simplicity</option>
                                    <option value="solidarity">Solidarity</option>
                                    <option value="sincerity">Sincerity</option>
                                    <option value="sublimity">Sublimity</option>
                                    <option value="serendipity">Serendipity</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Role</label>
                                <select class="form-control" name="role">
                                    <option value="student">Student</option>
                                    <option value="teacher">Teacher</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" class="form-control" name="password" placeholder="1234" value="">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Student</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Student Modal -->
    <div class="modal fade" id="editStudentModal" tabindex="-1" aria-labelledby="editStudentTitle" data-bs-backdrop="true" data-bs-keyboard="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editStudentTitle">Edit Student</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit_student">
                        <input type="hidden" name="student_id" id="editStudentId">
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label class="form-label">Full Name</label>
                                <input type="text" class="form-control" name="name" id="editStudentName" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Username/Email</label>
                                <input type="email" class="form-control" name="username" id="editStudentUsername" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">RFID Number</label>
                                <input type="text" class="form-control" name="rfid_uid" id="editStudentRFID" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Course</label>
                                <input type="text" class="form-control" name="course" id="editStudentCourse">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Section</label>
                                <select class="form-control" name="section" id="editStudentSection" required>
                                    <option value="serenity">Serenity</option>
                                    <option value="sagacity">Sagacity</option>
                                    <option value="simplicity">Simplicity</option>
                                    <option value="solidarity">Solidarity</option>
                                    <option value="sincerity">Sincerity</option>
                                    <option value="sublimity">Sublimity</option>
                                    <option value="serendipity">Serendipity</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label class="form-label">Role</label>
                                <select class="form-control" name="role" id="editStudentRole">
                                    <option value="student">Student</option>
                                    <option value="teacher">Teacher</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Schedule Modal -->
    <div class="modal fade" id="addScheduleModal" tabindex="-1" aria-labelledby="addScheduleTitle" data-bs-backdrop="true" data-bs-keyboard="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addScheduleTitle">Add Schedule</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="admin_schedule_api.php">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Day of Week</label>
                            <select class="form-select" name="day_of_week" required>
                                <option value="">-- Select Day --</option>
                                <option value="Monday">Monday</option>
                                <option value="Tuesday">Tuesday</option>
                                <option value="Wednesday">Wednesday</option>
                                <option value="Thursday">Thursday</option>
                                <option value="Friday">Friday</option>
                                <option value="Saturday">Saturday</option>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Start Time</label>
                                <input type="time" class="form-control" name="start_time" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">End Time</label>
                                <input type="time" class="form-control" name="end_time" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Activity/Task</label>
                            <input type="text" class="form-control" name="activity" placeholder="e.g., Meetings, Reports Review" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Location</label>
                            <input type="text" class="form-control" name="location" placeholder="e.g., Office, Admin Room">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <textarea class="form-control" name="notes" rows="3" placeholder="Additional notes"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" name="action" value="add">Add Schedule</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Schedule Modal -->
    <div class="modal fade" id="editScheduleModal" tabindex="-1" aria-labelledby="editScheduleTitle" data-bs-backdrop="true" data-bs-keyboard="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editScheduleTitle">Edit Schedule</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="admin_schedule_api.php">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="editScheduleId">
                        <div class="mb-3">
                            <label class="form-label">Day of Week</label>
                            <select class="form-select" name="day_of_week" id="editScheduleDay" required>
                                <option value="">-- Select Day --</option>
                                <option value="Monday">Monday</option>
                                <option value="Tuesday">Tuesday</option>
                                <option value="Wednesday">Wednesday</option>
                                <option value="Thursday">Thursday</option>
                                <option value="Friday">Friday</option>
                                <option value="Saturday">Saturday</option>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Start Time</label>
                                <input type="time" class="form-control" name="start_time" id="editScheduleStart" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">End Time</label>
                                <input type="time" class="form-control" name="end_time" id="editScheduleEnd" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Activity/Task</label>
                            <input type="text" class="form-control" name="activity" id="editScheduleActivity" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Location</label>
                            <input type="text" class="form-control" name="location" id="editScheduleLocation">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <textarea class="form-control" name="notes" id="editScheduleNotes" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" name="action" value="edit">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Initialize all modals after page load
        document.addEventListener('DOMContentLoaded', function() {
            // Get all modal elements
            const modalIds = ['editTeacherModal', 'addTeacherModal', 'addStudentModal', 'editStudentModal', 'addSellerModal', 'editSellerModal', 'changeSellerPasswordModal', 'addScheduleModal', 'editScheduleModal'];
            
            modalIds.forEach(modalId => {
                const modalElement = document.getElementById(modalId);
                if (modalElement) {
                    // Pre-initialize the modal
                    try {
                        new bootstrap.Modal(modalElement, {
                            backdrop: true,
                            keyboard: true,
                            focus: true
                        });
                    } catch(e) {
                        console.warn('Modal initialization deferred:', modalId);
                    }
                }
            });
            
            // Add event delegation for modal triggers
            document.addEventListener('click', function(e) {
                const trigger = e.target.closest('[data-bs-toggle="modal"]');
                if (trigger) {
                    const targetId = trigger.getAttribute('data-bs-target');
                    if (targetId) {
                        const modalElement = document.querySelector(targetId);
                        if (modalElement) {
                            try {
                                const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
                                modal.show();
                            } catch(err) {
                                console.error('Error opening modal:', targetId, err);
                            }
                        }
                    }
                }
            }, true);
        });
        
        function editTeacher(id, name, email, subject, advisor) {
            document.getElementById('editTeacherId').value = id;
            document.getElementById('editTeacherName').value = name;
            document.getElementById('editTeacherEmail').value = email;
            document.getElementById('editTeacherSubject').value = subject;
            document.getElementById('editTeacherAdvisor').value = advisor || '';
        }

        function editSchedule(id, day, start, end, activity, location, notes) {
            document.getElementById('editScheduleId').value = id;
            document.getElementById('editScheduleDay').value = day;
            document.getElementById('editScheduleStart').value = start;
            document.getElementById('editScheduleEnd').value = end;
            document.getElementById('editScheduleActivity').value = activity;
            document.getElementById('editScheduleLocation').value = location;
            document.getElementById('editScheduleNotes').value = notes;
        }

        function deleteSchedule(id) {
            if (confirm('Are you sure you want to delete this schedule?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'admin_schedule_api.php';
                
                const idInput = document.createElement('input');
                idInput.type = 'hidden';
                idInput.name = 'id';
                idInput.value = id;
                
                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'delete';
                
                form.appendChild(idInput);
                form.appendChild(actionInput);
                document.body.appendChild(form);
                form.submit();
            }
        }

        function autofillLRN() {
            const studentId = document.getElementById('student_id').value;
            document.getElementById('lrn').value = studentId;
        }

        function autofillLRNModal() {
            const studentId = document.getElementById('modalStudentId').value;
            document.getElementById('modalLrn').value = studentId;
        }

        // Sidebar toggle with no glitch
        const sidebar = document.querySelector('.sidebar');
        const mainContent = document.querySelector('.main-content');
        const sidebarToggleBtn = document.getElementById('sidebarToggle');
        
        function toggleSidebar(e) {
            if (e) {
                e.preventDefault();
                e.stopPropagation();
            }
            sidebar.classList.toggle('collapsed');
            mainContent.classList.toggle('expanded');
            localStorage.setItem('adminSidebarCollapsed', sidebar.classList.contains('collapsed'));
        }
        
        // Add click event listener to toggle button
        if (sidebarToggleBtn) {
            sidebarToggleBtn.addEventListener('click', toggleSidebar);
        }
        
        // Expand sidebar when clicking a nav link while collapsed
        const navLinks = document.querySelectorAll('.nav-link');
        navLinks.forEach(link => {
            link.addEventListener('click', function() {
                if (sidebar.classList.contains('collapsed')) {
                    sidebar.classList.remove('collapsed');
                    mainContent.classList.remove('expanded');
                    localStorage.setItem('adminSidebarCollapsed', 'false');
                }
            });
        });
        
        // Restore state on load
        window.addEventListener('DOMContentLoaded', function() {
            if (localStorage.getItem('adminSidebarCollapsed') === 'true') {
                sidebar.classList.add('collapsed');
                mainContent.classList.add('expanded');
            }
        });

        function editStudent(id, name, username, rfid, course, section, role) {
            document.getElementById('editStudentId').value = id;
            document.getElementById('editStudentName').value = name;
            document.getElementById('editStudentUsername').value = username;
            document.getElementById('editStudentRFID').value = rfid;
            document.getElementById('editStudentCourse').value = course;
            document.getElementById('editStudentSection').value = section;
            document.getElementById('editStudentRole').value = role;
        }

        function editSeller(id, storeName, description, phone, email, isActive) {
            document.getElementById('editSellerId').value = id;
            document.getElementById('editStoreName').value = storeName;
            document.getElementById('editSellerDescription').value = description;
            document.getElementById('editSellerPhone').value = phone;
            document.getElementById('editSellerEmail').value = email;
            document.getElementById('editSellerStatus').checked = isActive;
        }

        function openChangePasswordModal(sellerId, storeName) {
            document.getElementById('changePasswordSellerId').value = sellerId;
            document.getElementById('changePasswordSellerName').textContent = 'Seller: ' + storeName + ' (' + sellerId + ')';
            document.getElementById('newSellerId').value = '';
            document.getElementById('newSellerPassword').value = '';
        }

        function downloadTemplate(type) {
            let csv = '';
            let filename = '';
            
            if (type === 'teachers') {
                csv = 'teacher_id,name,email,password,subject';
                filename = 'teachers_template.csv';
            } else if (type === 'students_simple') {
                csv = 'student_id,name,rfid_uid,password';
                filename = 'students_simple_template.csv';
            } else if (type === 'students') {
                csv = 'student_id,name,rfid_uid,course,section,password,email';
                filename = 'students_template.csv';
            }
            
            const blob = new Blob([csv], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(url);
            a.remove();
        }

        function downloadTeacherReport() {
            window.location.href = 'admin_panel.php?action=reports&export=users';
        }

        // Settings Modal Functions
        const settingsBtn = document.getElementById('settingsBtn');
        const settingsModal = document.getElementById('settingsModal');
        const closeSettings = document.getElementById('closeSettings');

        if (settingsBtn) {
            settingsBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                settingsModal.classList.add('active');
            });
        }

        if (closeSettings) {
            closeSettings.addEventListener('click', () => {
                settingsModal.classList.remove('active');
            });
        }

        window.addEventListener('click', (e) => {
            if (e.target === settingsModal) {
                settingsModal.classList.remove('active');
            }
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="theme.js"></script>
</body>
</html>
