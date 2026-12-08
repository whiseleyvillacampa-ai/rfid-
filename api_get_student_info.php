<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['student_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

require 'db.php';

try {
    $student_id = $_SESSION['student_id'];
    
    // Try to get from session first
    if (!empty($_SESSION['student_name'])) {
        echo json_encode([
            'student_id' => $student_id,
            'student_name' => $_SESSION['student_name'],
            'lrn' => $_SESSION['lrn'] ?? '',
            'username' => $_SESSION['username'] ?? '',
            'source' => 'session'
        ]);
        exit;
    }
    
    // If not in session, fetch from database
    $stmt = $conn->prepare("SELECT name, lrn, username FROM student WHERE student_id = ?");
    $stmt->execute([$student_id]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($student) {
        $_SESSION['student_name'] = $student['name'];
        $_SESSION['lrn'] = $student['lrn'];
        $_SESSION['username'] = $student['username'];
        
        echo json_encode([
            'student_id' => $student_id,
            'student_name' => $student['name'],
            'lrn' => $student['lrn'],
            'username' => $student['username'],
            'source' => 'database'
        ]);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Student not found']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>
