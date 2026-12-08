<?php
session_start();
require 'db.php';
header('Content-Type: application/json');

// Check admin authentication
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$type = $_GET['type'] ?? ''; // students, teachers, attendance, grades
$search = $_GET['search'] ?? '';
$course = $_GET['course'] ?? '';
$section = $_GET['section'] ?? '';
$status = $_GET['status'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = intval($_GET['per_page'] ?? 20); // Default 20 items per page

$offset = ($page - 1) * $per_page;

try {
    if ($type === 'students') {
        searchAndPaginateStudents($conn, $search, $course, $section, $page, $per_page, $offset);
    }
    elseif ($type === 'teachers') {
        searchAndPaginateTeachers($conn, $search, $page, $per_page, $offset);
    }
    elseif ($type === 'attendance') {
        searchAndPaginateAttendance($conn, $search, $course, $status, $date_from, $date_to, $page, $per_page, $offset);
    }
    elseif ($type === 'grades') {
        searchAndPaginateGrades($conn, $search, $course, $page, $per_page, $offset);
    }
    else {
        echo json_encode(['error' => 'Invalid type']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

function searchAndPaginateStudents($conn, $search, $course, $section, $page, $per_page, $offset) {
    $query = "SELECT student_id, name, username, lrn, course, section, role FROM student WHERE 1=1";
    $count_query = "SELECT COUNT(*) as total FROM student WHERE 1=1";
    
    if ($search) {
        $query .= " AND (name LIKE ? OR student_id LIKE ? OR username LIKE ?)";
        $count_query .= " AND (name LIKE ? OR student_id LIKE ? OR username LIKE ?)";
    }
    if ($course) {
        $query .= " AND course = ?";
        $count_query .= " AND course = ?";
    }
    if ($section) {
        $query .= " AND section = ?";
        $count_query .= " AND section = ?";
    }
    
    $query .= " ORDER BY name ASC LIMIT ? OFFSET ?";
    
    $params = [];
    if ($search) {
        $params = ['%' . $search . '%', '%' . $search . '%', '%' . $search . '%'];
    }
    if ($course) $params[] = $course;
    if ($section) $params[] = $section;
    
    // Get total count
    $count_stmt = $conn->prepare($count_query);
    $count_params = array_slice($params, 0, count($params) - 0);
    $count_stmt->execute($count_params);
    $total = $count_stmt->fetch()['total'];
    
    // Get paginated data
    $stmt = $conn->prepare($query);
    $params[] = $per_page;
    $params[] = $offset;
    $stmt->execute($params);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'data' => $data,
        'pagination' => [
            'page' => (int)$_GET['page'] ?? 1,
            'per_page' => $per_page,
            'total' => $total,
            'pages' => ceil($total / $per_page)
        ]
    ]);
}

function searchAndPaginateTeachers($conn, $search, $page, $per_page, $offset) {
    $query = "SELECT teacher_id, name, email, subject FROM teachers WHERE 1=1";
    $count_query = "SELECT COUNT(*) as total FROM teachers WHERE 1=1";
    
    if ($search) {
        $query .= " AND (name LIKE ? OR teacher_id LIKE ? OR email LIKE ? OR subject LIKE ?)";
        $count_query .= " AND (name LIKE ? OR teacher_id LIKE ? OR email LIKE ? OR subject LIKE ?)";
    }
    
    $query .= " ORDER BY name ASC LIMIT ? OFFSET ?";
    
    $params = [];
    if ($search) {
        $search_param = '%' . $search . '%';
        $params = [$search_param, $search_param, $search_param, $search_param];
    }
    
    // Get total count
    $count_stmt = $conn->prepare($count_query);
    $count_stmt->execute($params);
    $total = $count_stmt->fetch()['total'];
    
    // Get paginated data
    $stmt = $conn->prepare($query);
    $params[] = $per_page;
    $params[] = $offset;
    $stmt->execute($params);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'data' => $data,
        'pagination' => [
            'page' => (int)$_GET['page'] ?? 1,
            'per_page' => $per_page,
            'total' => $total,
            'pages' => ceil($total / $per_page)
        ]
    ]);
}

function searchAndPaginateAttendance($conn, $search, $course, $status, $date_from, $date_to, $page, $per_page, $offset) {
    $query = "SELECT a.id, u.student_id, u.name, u.course, a.date, a.status 
              FROM attendance a
              LEFT JOIN users u ON a.student_id = u.student_id
              WHERE 1=1";
    
    $count_query = "SELECT COUNT(*) as total FROM attendance a
                    LEFT JOIN users u ON a.student_id = u.student_id
                    WHERE 1=1";
    
    $params = [];
    
    if ($search) {
        $query .= " AND (u.name LIKE ? OR u.student_id LIKE ?)";
        $count_query .= " AND (u.name LIKE ? OR u.student_id LIKE ?)";
        $params[] = '%' . $search . '%';
        $params[] = '%' . $search . '%';
    }
    if ($course) {
        $query .= " AND u.course = ?";
        $count_query .= " AND u.course = ?";
        $params[] = $course;
    }
    if ($status) {
        $query .= " AND a.status = ?";
        $count_query .= " AND a.status = ?";
        $params[] = $status;
    }
    if ($date_from) {
        $query .= " AND a.date >= ?";
        $count_query .= " AND a.date >= ?";
        $params[] = $date_from;
    }
    if ($date_to) {
        $query .= " AND a.date <= ?";
        $count_query .= " AND a.date <= ?";
        $params[] = $date_to;
    }
    
    $query .= " ORDER BY a.date DESC, u.name ASC LIMIT ? OFFSET ?";
    
    // Get total count
    $count_stmt = $conn->prepare($count_query);
    $count_stmt->execute($params);
    $total = $count_stmt->fetch()['total'];
    
    // Get paginated data
    $stmt = $conn->prepare($query);
    $params[] = $per_page;
    $params[] = $offset;
    $stmt->execute($params);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'data' => $data,
        'pagination' => [
            'page' => (int)$_GET['page'] ?? 1,
            'per_page' => $per_page,
            'total' => $total,
            'pages' => ceil($total / $per_page)
        ]
    ]);
}

function searchAndPaginateGrades($conn, $search, $course, $page, $per_page, $offset) {
    $query = "SELECT gn.id, u.student_id, u.name, u.course, t.name as teacher_name, gn.subject, gn.grade
              FROM grades_notes gn
              LEFT JOIN users u ON gn.student_id = u.student_id
              LEFT JOIN teachers t ON gn.teacher_id = t.teacher_id
              WHERE 1=1";
    
    $count_query = "SELECT COUNT(*) as total FROM grades_notes gn
                    LEFT JOIN users u ON gn.student_id = u.student_id
                    LEFT JOIN teachers t ON gn.teacher_id = t.teacher_id
                    WHERE 1=1";
    
    $params = [];
    
    if ($search) {
        $query .= " AND (u.name LIKE ? OR u.student_id LIKE ? OR gn.subject LIKE ?)";
        $count_query .= " AND (u.name LIKE ? OR u.student_id LIKE ? OR gn.subject LIKE ?)";
        $params[] = '%' . $search . '%';
        $params[] = '%' . $search . '%';
        $params[] = '%' . $search . '%';
    }
    if ($course) {
        $query .= " AND u.course = ?";
        $count_query .= " AND u.course = ?";
        $params[] = $course;
    }
    
    $query .= " ORDER BY u.name ASC, gn.subject ASC LIMIT ? OFFSET ?";
    
    // Get total count
    $count_stmt = $conn->prepare($count_query);
    $count_stmt->execute($params);
    $total = $count_stmt->fetch()['total'];
    
    // Get paginated data
    $stmt = $conn->prepare($query);
    $params[] = $per_page;
    $params[] = $offset;
    $stmt->execute($params);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'data' => $data,
        'pagination' => [
            'page' => (int)$_GET['page'] ?? 1,
            'per_page' => $per_page,
            'total' => $total,
            'pages' => ceil($total / $per_page)
        ]
    ]);
}
?>
