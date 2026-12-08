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

        // Get current student data using direct query to avoid PDO statement caching
        $student = null;
        $rawStudent = $conn->query("SELECT password, new_password FROM student WHERE student_id = '" . addslashes($student_id) . "'")->fetch(PDO::FETCH_ASSOC);
        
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

        // Verify current password
        if ($current_password !== $currentActivePassword) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'error' => 'Current password is incorrect'
            ]);
            exit;
        }

        // Prevent using same password
        if ($new_password === $currentActivePassword) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'New password cannot be the same as current password'
            ]);
            exit;
        }

        // Update password: move current active password to password column, new password to new_password column
        $stmt = $conn->prepare("UPDATE student SET password = ?, new_password = ? WHERE student_id = ?");
        $stmt->execute([$currentActivePassword, $new_password, $student_id]);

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