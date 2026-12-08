<?php
session_start();
header('Content-Type: application/json');

// Check if student is logged in (from session or parameter)
if (!isset($_SESSION['student_id']) && !isset($_GET['student_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false, 
        'error' => 'Not authenticated'
    ]);
    exit;
}

require_once 'db.php';

$action = $_GET['action'] ?? '';
$student_id = $_SESSION['student_id'] ?? $_GET['student_id'] ?? null;

try {
    if ($action === 'upload') {
        // Validate student ID first
        if (!$student_id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid student ID']);
            exit;
        }

        // Handle file upload
        if (!isset($_FILES['profile_picture'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'No file provided']);
            exit;
        }

        if ($_FILES['profile_picture']['error'] !== UPLOAD_ERR_OK) {
            $upload_errors = [
                UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize',
                UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE',
                UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
                UPLOAD_ERR_NO_FILE => 'No file was uploaded',
                UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
                UPLOAD_ERR_CANT_WRITE => 'Failed to write file',
                UPLOAD_ERR_EXTENSION => 'Extension rejected by server'
            ];
            $error_code = $_FILES['profile_picture']['error'];
            $error_msg = $upload_errors[$error_code] ?? 'Unknown upload error';
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $error_msg]);
            exit;
        }

        $file = $_FILES['profile_picture'];
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $max_size = 5 * 1024 * 1024; // 5MB

        // Validate file type by MIME type and extension
        if (!in_array($file['type'], $allowed_types)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid file type. Only JPG, PNG, GIF, and WebP are allowed']);
            exit;
        }

        // Additional validation: check file extension
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (!in_array($file_ext, $allowed_ext)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid file extension']);
            exit;
        }

        // Validate file size
        if ($file['size'] > $max_size) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'File size exceeds 5MB limit']);
            exit;
        }

        // Validate file size is not zero
        if ($file['size'] === 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'File is empty']);
            exit;
        }

        // Create uploads directory if it doesn't exist (use absolute path)
        $base_dir = dirname(__FILE__);
        $upload_dir = $base_dir . '/uploads/profile_pictures/';
        
        if (!is_dir($upload_dir)) {
            if (!mkdir($upload_dir, 0777, true)) {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to create uploads directory']);
                exit;
            }
        }
        
        // Ensure directory permissions are correct (777)
        if (!is_writable($upload_dir)) {
            // Try to fix permissions
            if (!chmod($upload_dir, 0777)) {
                error_log("Warning: Could not chmod uploads directory, attempting to create test file to verify writability");
            }
            
            // Verify writeability one more time
            if (!is_writable($upload_dir)) {
                // Try a different approach - use temp directory if available
                $temp_check = $upload_dir . '.write_test_' . time();
                if (!@file_put_contents($temp_check, 'test')) {
                    http_response_code(500);
                    echo json_encode(['success' => false, 'error' => 'Upload directory is not writable. Please contact administrator.', 'debug' => $upload_dir]);
                    exit;
                } else {
                    @unlink($temp_check);
                }
            }
        }

        // Generate unique filename
        $filename = 'profile_' . $student_id . '_' . time() . '.' . $file_ext;
        $filepath = $upload_dir . $filename;

        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $filepath)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to save file. Please check server permissions.']);
            exit;
        }

        // Delete old profile picture if exists
        $stmt = $conn->prepare("SELECT profile_picture FROM student WHERE student_id = ?");
        $stmt->execute([$student_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result && $result['profile_picture']) {
            // Handle both old and new path formats
            $old_file = preg_match('/^uploads\//', $result['profile_picture']) ? $result['profile_picture'] : $result['profile_picture'];
            if (file_exists($base_dir . '/' . $old_file)) {
                @unlink($base_dir . '/' . $old_file);
            } elseif (file_exists($old_file)) {
                @unlink($old_file);
            }
        }

        // Store only the web-accessible relative path
        $web_path = 'uploads/profile_pictures/' . $filename;

        // Update database
        $stmt = $conn->prepare("UPDATE student SET profile_picture = ? WHERE student_id = ?");
        $stmt->execute([$web_path, $student_id]);

        echo json_encode([
            'success' => true,
            'message' => 'Profile picture updated successfully',
            'profile_picture' => $web_path,
            'timestamp' => time()
        ]);
        exit;

    } elseif ($action === 'get') {
        // Get profile picture for student
        if (!$student_id) {
            echo json_encode(['success' => false, 'profile_picture' => null]);
            exit;
        }

        $stmt = $conn->prepare("SELECT profile_picture FROM student WHERE student_id = ?");
        $stmt->execute([$student_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($result && $result['profile_picture']) {
            echo json_encode([
                'success' => true,
                'profile_picture' => $result['profile_picture'],
                'timestamp' => time()
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'profile_picture' => null
            ]);
        }

    } elseif ($action === 'delete') {
        // Delete profile picture
        if (!$student_id) {
            echo json_encode(['success' => false, 'error' => 'Invalid student']);
            exit;
        }

        $stmt = $conn->prepare("SELECT profile_picture FROM student WHERE student_id = ?");
        $stmt->execute([$student_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($result && $result['profile_picture']) {
            // Handle both old and new path formats
            $pic_path = preg_match('/^uploads\//', $result['profile_picture']) ? $result['profile_picture'] : $result['profile_picture'];
            $full_path = $base_dir . '/' . $pic_path;
            
            if (file_exists($full_path)) {
                @unlink($full_path);
            } elseif (file_exists($pic_path)) {
                @unlink($pic_path);
            }
        }

        $stmt = $conn->prepare("UPDATE student SET profile_picture = NULL WHERE student_id = ?");
        $stmt->execute([$student_id]);

        echo json_encode([
            'success' => true,
            'message' => 'Profile picture deleted'
        ]);

    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
