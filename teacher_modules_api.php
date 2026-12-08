<?php
/**
 * Teacher Modules API
 * Handles module uploads, deletions, and visibility toggles
 */

session_start();
require_once 'db.php';
header('Content-Type: application/json');

$response = ['success' => false, 'message' => '', 'data' => null];

try {
    if (!isset($_SESSION['teacher_id'])) {
        throw new Exception('Unauthorized: Teacher not logged in');
    }
    
    $teacher_id = $_SESSION['teacher_id'];
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    
    // Get all modules
    if ($action === 'get_modules') {
        $stmt = $conn->prepare("
            SELECT tm.*, t.name as teacher_name 
            FROM teacher_modules tm
            LEFT JOIN teachers t ON tm.teacher_id = t.teacher_id
            ORDER BY tm.upload_date DESC
        ");
        $stmt->execute();
        $allModules = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Separate into my modules and others
        $myModules = [];
        $otherModules = [];
        
        foreach ($allModules as $module) {
            if ($module['teacher_id'] === $teacher_id) {
                $myModules[] = $module;
            } else if ($module['is_visible']) {
                $otherModules[] = $module;
            }
        }
        
        $response['success'] = true;
        $response['data'] = [
            'my_modules' => $myModules,
            'other_modules' => $otherModules
        ];
    }
    
    // Add module with file upload
    else if ($action === 'add_module') {
        $module_name = trim($_POST['module_name'] ?? '');
        $module_type = $_POST['module_type'] ?? '';
        $subject = trim($_POST['subject'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $is_visible = isset($_POST['is_visible']) ? 1 : 0;
        $item_type = $_POST['item_type'] ?? 'module';
        
        if (empty($module_name) || empty($module_type)) {
            throw new Exception('Module name and type are required');
        }
        
        $file_path = null;
        $file_size = null;
        
        // Handle file upload
        if (isset($_FILES['module_file']) && $_FILES['module_file']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['module_file'];
            $allowed_types = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'text/plain', 'image/jpeg', 'image/png', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
            $max_size = 50 * 1024 * 1024; // 50MB
            
            if (!in_array($file['type'], $allowed_types)) {
                throw new Exception('Invalid file type. Allowed: PDF, DOC, DOCX, TXT, image, XLS, XLSX');
            }
            if ($file['size'] > $max_size) {
                throw new Exception('File is too large. Maximum size: 50MB');
            }
            
            $upload_dir = __DIR__ . '/uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            } else {
                // Ensure directory is writable
                if (!is_writable($upload_dir)) {
                    chmod($upload_dir, 0777);
                }
            }
            
            $file_ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $unique_filename = $teacher_id . '_' . time() . '_' . uniqid() . '.' . $file_ext;
            $file_path_full = $upload_dir . $unique_filename;
            
            if (move_uploaded_file($file['tmp_name'], $file_path_full)) {
                $file_path = 'uploads/' . $unique_filename;
                $file_size = $file['size'];
            } else {
                throw new Exception('Error uploading file. Please try again.');
            }
        }
        
        $stmt = $conn->prepare("
            INSERT INTO teacher_modules (teacher_id, module_type, module_name, subject, description, file_path, file_size, is_visible, item_type, upload_date)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$teacher_id, $module_type, $module_name, $subject, $description, $file_path, $file_size, $is_visible, $item_type]);
        
        $response['success'] = true;
        $response['message'] = 'Module added successfully!';
    }
    
    // Toggle visibility
    else if ($action === 'toggle_visibility') {
        $module_id = $_POST['module_id'] ?? '';
        
        if (empty($module_id)) {
            throw new Exception('Module ID is required');
        }
        
        // Check if user owns this module
        $stmt = $conn->prepare("SELECT teacher_id, is_visible FROM teacher_modules WHERE id = ?");
        $stmt->execute([$module_id]);
        $module = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$module || $module['teacher_id'] !== $teacher_id) {
            throw new Exception('Unauthorized: You can only modify your own modules');
        }
        
        $new_visibility = $module['is_visible'] ? 0 : 1;
        $stmt = $conn->prepare("UPDATE teacher_modules SET is_visible = ? WHERE id = ?");
        $stmt->execute([$new_visibility, $module_id]);
        
        $response['success'] = true;
        $response['message'] = 'Visibility updated!';
        $response['data'] = ['is_visible' => $new_visibility];
    }
    
    // Delete module
    else if ($action === 'delete_module') {
        $module_id = $_POST['module_id'] ?? '';
        
        if (empty($module_id)) {
            throw new Exception('Module ID is required');
        }
        
        // Check if user owns this module
        $stmt = $conn->prepare("SELECT teacher_id, file_path FROM teacher_modules WHERE id = ?");
        $stmt->execute([$module_id]);
        $module = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$module || $module['teacher_id'] !== $teacher_id) {
            throw new Exception('Unauthorized: You can only delete your own modules');
        }
        
        // Delete file if exists
        if ($module['file_path'] && file_exists($module['file_path'])) {
            unlink($module['file_path']);
        }
        
        // Delete from database
        $stmt = $conn->prepare("DELETE FROM teacher_modules WHERE id = ?");
        $stmt->execute([$module_id]);
        
        $response['success'] = true;
        $response['message'] = 'Module deleted successfully!';
    }
    
    else {
        throw new Exception('Invalid action');
    }
    
} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>
