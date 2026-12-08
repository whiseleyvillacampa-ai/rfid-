<?php
session_start();
header('Content-Type: application/json');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Check if teacher is logged in
if (!isset($_SESSION['teacher_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false, 
        'error' => 'Not authenticated'
    ]);
    exit;
}

require_once 'db.php';

$action = $_GET['action'] ?? '';
$teacher_id = $_SESSION['teacher_id'];

try {
    if ($action === 'upload') {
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
        $upload_dir = $base_dir . '/uploads/teacher_pictures/';
        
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
        $filename = 'profile_' . $teacher_id . '_' . time() . '.' . $file_ext;
        $filepath = $upload_dir . $filename;

        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $filepath)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to save file. Please check server permissions.']);
            exit;
        }

        // Delete old profile picture if exists
        try {
            $stmt = $conn->prepare("SELECT profile_picture FROM teachers WHERE teacher_id = ?");
            $stmt->execute([$teacher_id]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result && isset($result['profile_picture']) && $result['profile_picture']) {
                // Extract just the filename if it's a full path
                $old_file = preg_match('/^uploads\//', $result['profile_picture']) ? $result['profile_picture'] : $result['profile_picture'];
                if (file_exists($base_dir . '/' . $old_file)) {
                    @unlink($base_dir . '/' . $old_file);
                } elseif (file_exists($old_file)) {
                    @unlink($old_file);
                }
            }
        } catch (Exception $e) {
            // Column doesn't exist yet, will be added below
        }

        // Store only the web-accessible relative path
        $web_path = 'uploads/teacher_pictures/' . $filename;

        // Check if profile_picture column exists and add it if needed
        try {
            $stmt = $conn->prepare("UPDATE teachers SET profile_picture = ? WHERE teacher_id = ?");
            $stmt->execute([$web_path, $teacher_id]);
        } catch (Exception $e) {
            // Column doesn't exist, add it
            try {
                $conn->exec("ALTER TABLE teachers ADD COLUMN profile_picture VARCHAR(255) NULL");
                $stmt = $conn->prepare("UPDATE teachers SET profile_picture = ? WHERE teacher_id = ?");
                $stmt->execute([$web_path, $teacher_id]);
            } catch (Exception $e2) {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to update profile picture in database']);
                exit;
            }
        }

        echo json_encode([
            'success' => true,
            'message' => 'Profile picture updated successfully',
            'profile_picture' => $web_path,
            'timestamp' => time()
        ]);
        exit;

    } elseif ($action === 'get') {
        // Get profile picture for teacher
        try {
            $stmt = $conn->prepare("SELECT profile_picture FROM teachers WHERE teacher_id = ?");
            $stmt->execute([$teacher_id]);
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
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'profile_picture' => null
            ]);
        }

    } elseif ($action === 'delete') {
        // Delete profile picture
        try {
            $stmt = $conn->prepare("SELECT profile_picture FROM teachers WHERE teacher_id = ?");
            $stmt->execute([$teacher_id]);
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

            $stmt = $conn->prepare("UPDATE teachers SET profile_picture = NULL WHERE teacher_id = ?");
            $stmt->execute([$teacher_id]);

            echo json_encode([
                'success' => true,
                'message' => 'Profile picture deleted successfully'
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to delete profile picture']);
        }
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'An error occurred: ' . $e->getMessage()
    ]);
}
