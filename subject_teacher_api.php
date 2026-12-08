<?php
/**
 * API Endpoint: Subject Teacher Management
 * Allows advisor teachers to manage subject teachers for their section
 */

header('Content-Type: application/json');
session_start();
require_once 'db.php';

$response = ['success' => false, 'message' => '', 'data' => null];

try {
    // Verify teacher is logged in
    if (!isset($_SESSION['teacher_id'])) {
        throw new Exception('Unauthorized: Teacher not logged in');
    }
    
    $teacher_id = $_SESSION['teacher_id'];
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    
    // Verify teacher is an advisor
    $stmt = $conn->prepare("SELECT advisor_section FROM teachers WHERE teacher_id = ?");
    $stmt->execute([$teacher_id]);
    $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$teacher || !$teacher['advisor_section']) {
        throw new Exception('Access denied: You are not an advisor for any section');
    }
    
    $advisor_section = $teacher['advisor_section'];
    
    // Get all subject teachers for this section
    if ($action === 'get_section_subjects') {
        $stmt = $conn->prepare("
            SELECT sst.*, t.name as teacher_name 
            FROM section_subject_teachers sst
            LEFT JOIN teachers t ON sst.teacher_id = t.teacher_id
            WHERE sst.section = ?
            ORDER BY sst.subject ASC
        ");
        $stmt->execute([$advisor_section]);
        $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $response['success'] = true;
        $response['data'] = $subjects;
    }
    
    // Get all available teachers for assignment
    else if ($action === 'get_available_teachers') {
        $stmt = $conn->prepare("
            SELECT teacher_id, name, subject 
            FROM teachers 
            WHERE teacher_id != ?
            ORDER BY name ASC
        ");
        $stmt->execute([$teacher_id]);
        $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $response['success'] = true;
        $response['data'] = $teachers;
    }
    
    // Assign a subject teacher to the section
    else if ($action === 'assign_subject_teacher') {
        $subject = $_POST['subject'] ?? '';
        $assigned_teacher_id = $_POST['teacher_id'] ?? '';
        
        if (!$subject || !$assigned_teacher_id) {
            throw new Exception('Subject and teacher ID are required');
        }
        
        // Try to insert, or update if exists
        $stmt = $conn->prepare("
            INSERT INTO section_subject_teachers (section, subject, teacher_id, assigned_by)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
            teacher_id = VALUES(teacher_id), 
            assigned_by = VALUES(assigned_by),
            updated_at = CURRENT_TIMESTAMP
        ");
        $stmt->execute([$advisor_section, $subject, $assigned_teacher_id, $teacher_id]);
        
        $response['success'] = true;
        $response['message'] = 'Subject teacher assigned successfully';
        
        // Log activity if admin action log exists
        try {
            $stmt = $conn->prepare("
                INSERT INTO admin_activity_log (admin_id, action, status, details, timestamp) 
                VALUES (?, ?, ?, ?, NOW())
            ");
            $stmt->execute(['T:' . $teacher_id, 'Assign subject teacher', 'SUCCESS', "Section: $advisor_section, Subject: $subject, Teacher: $assigned_teacher_id"]);
        } catch (Exception $e) {
            // Log table might not exist, ignore
        }
    }
    
    // Remove a subject teacher from the section
    else if ($action === 'remove_subject_teacher') {
        $subject = $_POST['subject'] ?? '';
        
        if (!$subject) {
            throw new Exception('Subject is required');
        }
        
        $stmt = $conn->prepare("
            DELETE FROM section_subject_teachers 
            WHERE section = ? AND subject = ?
        ");
        $stmt->execute([$advisor_section, $subject]);
        
        $response['success'] = true;
        $response['message'] = 'Subject teacher removed successfully';
        
        // Log activity if admin action log exists
        try {
            $stmt = $conn->prepare("
                INSERT INTO admin_activity_log (admin_id, action, status, details, timestamp) 
                VALUES (?, ?, ?, ?, NOW())
            ");
            $stmt->execute(['T:' . $teacher_id, 'Remove subject teacher', 'SUCCESS', "Section: $advisor_section, Subject: $subject"]);
        } catch (Exception $e) {
            // Log table might not exist, ignore
        }
    }
    
    // Get subjects for a specific section (admin endpoint)
    else if ($action === 'get_section_subject_teachers') {
        $section = $_GET['section'] ?? '';
        
        if (!$section) {
            throw new Exception('Section is required');
        }
        
        $stmt = $conn->prepare("
            SELECT sst.*, t.name as teacher_name 
            FROM section_subject_teachers sst
            LEFT JOIN teachers t ON sst.teacher_id = t.teacher_id
            WHERE sst.section = ?
            ORDER BY sst.subject ASC
        ");
        $stmt->execute([$section]);
        $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $response['success'] = true;
        $response['data'] = $subjects;
    }
    
    else {
        throw new Exception('Invalid action: ' . $action);
    }
    
} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>
