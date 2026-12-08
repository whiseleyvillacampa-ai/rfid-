<?php
/**
 * Autocomplete API - Provides suggestions for various searchable entities
 * Supports: students, teachers, courses, sections
 */

session_start();
require_once 'db.php';
header('Content-Type: application/json');

$type = $_GET['type'] ?? ''; // students, teachers, courses, sections
$q = $_GET['q'] ?? ''; // search query
$limit = intval($_GET['limit'] ?? 10); // max suggestions

// Ensure limit is reasonable
$limit = min($limit, 50);

if (!$type || !$q || strlen($q) < 2) {
    echo json_encode([]);
    exit;
}

try {
    $suggestions = [];

    if ($type === 'students') {
        // Search for students by name, ID, or email
        $query = "
            SELECT DISTINCT 
                student_id as id,
                name as label,
                CONCAT(name, ' (', student_id, ')') as display,
                'student' as type,
                student_id as meta
            FROM student 
            WHERE name LIKE ? OR student_id LIKE ? OR email LIKE ?
            ORDER BY name ASC
            LIMIT " . intval($limit) . "
        ";
        
        $search_term = '%' . $q . '%';
        
        $stmt = $conn->prepare($query);
        $stmt->execute([$search_term, $search_term, $search_term]);
        $suggestions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } elseif ($type === 'teachers') {
        // Search for teachers by name or ID
        $query = "
            SELECT DISTINCT 
                teacher_id as id,
                name as label,
                CONCAT(name, ' (', teacher_id, ')') as display,
                'teacher' as type,
                teacher_id as meta
            FROM teachers 
            WHERE name LIKE ? OR teacher_id LIKE ? OR email LIKE ?
            ORDER BY name ASC
            LIMIT " . intval($limit) . "
        ";
        
        $search_term = '%' . $q . '%';
        
        $stmt = $conn->prepare($query);
        $stmt->execute([$search_term, $search_term, $search_term]);
        $suggestions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } elseif ($type === 'courses') {
        // Search for courses
        $query = "
            SELECT DISTINCT 
                course as id,
                course as label,
                course as display,
                'course' as type,
                course as meta
            FROM student 
            WHERE course LIKE ?
            ORDER BY course ASC
            LIMIT " . intval($limit) . "
        ";
        
        $search_term = $q . '%';
        
        $stmt = $conn->prepare($query);
        $stmt->execute([$search_term]);
        $suggestions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } elseif ($type === 'sections') {
        // Search for sections
        $query = "
            SELECT DISTINCT 
                section as id,
                section as label,
                section as display,
                'section' as type,
                section as meta
            FROM student 
            WHERE section LIKE ?
            ORDER BY section ASC
            LIMIT " . intval($limit) . "
        ";
        
        $search_term = $q . '%';
        
        $stmt = $conn->prepare($query);
        $stmt->execute([$search_term]);
        $suggestions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    echo json_encode($suggestions);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>

