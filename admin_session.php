<?php
session_start();
require_once 'db.php';
header('Content-Type: application/json');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

// Check if credentials are provided
$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';

if (empty($username) || empty($password)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Username and password required']);
    exit;
}

try {
    // Query database for admin/teacher with admin privileges
    $stmt = $conn->prepare("
        SELECT teacher_id, name, password 
        FROM teachers 
        WHERE teacher_id = ? AND role IN ('admin', 'head_admin')
        LIMIT 1
    ");
    $stmt->execute([$username]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$admin) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Invalid credentials']);
        exit;
    }
    
    // Verify password
    if (!password_verify($password, $admin['password'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Invalid credentials']);
        exit;
    }
    
    // Set secure session
    $_SESSION['admin_id'] = $admin['teacher_id'];
    $_SESSION['admin_name'] = $admin['name'];
    $_SESSION['user_type'] = 'admin';
    $_SESSION['session_start_time'] = time();
    
    // Log admin session
    $log_stmt = $conn->prepare("
        INSERT INTO audit_logs (user_id, action, details, created_at) 
        VALUES (?, 'admin_login', ?, NOW())
    ");
    $log_stmt->execute([$admin['teacher_id'], 'Admin session started']);
    
    echo json_encode(['success' => true, 'message' => 'Admin session established']);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
?>
