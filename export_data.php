<?php
session_start();
require 'db.php';

// Check admin authentication
if ((!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin')) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$export_type = $_GET['type'] ?? '';
$format = $_GET['format'] ?? 'csv'; // csv or json
$date_range = $_GET['date_range'] ?? ''; // all, this_month, this_week
$course_filter = $_GET['course'] ?? '';
$section_filter = $_GET['section'] ?? '';

// Helper function to convert array to CSV line
function arrayToCSV($array) {
    $output = fopen('php://memory', 'w');
    fputcsv($output, $array);
    rewind($output);
    $csv = trim(stream_get_contents($output));
    fclose($output);
    return $csv;
}

// Set response headers
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $export_type . '_' . date('Y-m-d_H-i-s') . '.csv"');

try {
    if ($export_type === 'students') {
        exportStudents($conn, $course_filter, $section_filter);
    } 
    elseif ($export_type === 'attendance') {
        exportAttendance($conn, $date_range, $course_filter);
    }
    elseif ($export_type === 'grades') {
        exportGrades($conn, $course_filter);
    }
    elseif ($export_type === 'teachers') {
        exportTeachers($conn);
    }
    else {
        http_response_code(400);
        echo "Invalid export type";
    }
} catch (Exception $e) {
    http_response_code(500);
    echo "Error: " . $e->getMessage();
}

// Export students
function exportStudents($conn, $course_filter = '', $section_filter = '') {
    $query = "SELECT student_id, name, username, lrn, course, section, role, rfid_tag, created_at 
              FROM student WHERE 1=1";
    
    if ($course_filter) {
        $query .= " AND course = '" . $conn->quote($course_filter) . "'";
    }
    if ($section_filter) {
        $query .= " AND section = '" . $conn->quote($section_filter) . "'";
    }
    
    $query .= " ORDER BY name ASC";
    
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Output headers
    echo implode(',', ['ID', 'Name', 'Username', 'LRN', 'Course', 'Section', 'Role', 'RFID Tag', 'Created Date']) . "\n";
    
    // Output data
    foreach ($students as $student) {
        echo implode(',', [
            '"' . $student['student_id'] . '"',
            '"' . $student['name'] . '"',
            '"' . $student['username'] . '"',
            '"' . $student['lrn'] . '"',
            '"' . $student['course'] . '"',
            '"' . $student['section'] . '"',
            '"' . $student['role'] . '"',
            '"' . $student['rfid_tag'] . '"',
            '"' . $student['created_at'] . '"'
        ]) . "\n";
    }
}

// Export attendance
function exportAttendance($conn, $date_range = '', $course_filter = '') {
    $query = "SELECT a.id, u.student_id, u.name, u.course, u.section, a.date, a.time_in, a.time_out, a.status
              FROM attendance a
              LEFT JOIN users u ON a.student_id = u.student_id
              WHERE 1=1";
    
    if ($date_range === 'this_week') {
        $query .= " AND a.date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
    } elseif ($date_range === 'this_month') {
        $query .= " AND MONTH(a.date) = MONTH(NOW()) AND YEAR(a.date) = YEAR(NOW())";
    }
    
    if ($course_filter) {
        $query .= " AND u.course = '" . $conn->quote($course_filter) . "'";
    }
    
    $query .= " ORDER BY a.date DESC, u.name ASC";
    
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Output headers
    echo implode(',', ['Record ID', 'Student ID', 'Name', 'Course', 'Section', 'Date', 'Time In', 'Time Out', 'Status']) . "\n";
    
    // Output data
    foreach ($records as $record) {
        echo implode(',', [
            '"' . $record['id'] . '"',
            '"' . $record['student_id'] . '"',
            '"' . $record['name'] . '"',
            '"' . $record['course'] . '"',
            '"' . $record['section'] . '"',
            '"' . $record['date'] . '"',
            '"' . $record['time_in'] . '"',
            '"' . $record['time_out'] . '"',
            '"' . $record['status'] . '"'
        ]) . "\n";
    }
}

// Export grades
function exportGrades($conn, $course_filter = '') {
    $query = "SELECT gn.id, u.student_id, u.name, u.course, t.teacher_id, t.name as teacher_name, 
                     gn.subject, gn.grade, gn.notes, gn.updated_at
              FROM grades_notes gn
              LEFT JOIN users u ON gn.student_id = u.student_id
              LEFT JOIN teachers t ON gn.teacher_id = t.teacher_id
              WHERE 1=1";
    
    if ($course_filter) {
        $query .= " AND u.course = '" . $conn->quote($course_filter) . "'";
    }
    
    $query .= " ORDER BY u.name ASC, gn.subject ASC";
    
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Output headers
    echo implode(',', ['Record ID', 'Student ID', 'Student Name', 'Course', 'Teacher ID', 'Teacher Name', 'Subject', 'Grade', 'Notes', 'Updated Date']) . "\n";
    
    // Output data
    foreach ($records as $record) {
        echo implode(',', [
            '"' . $record['id'] . '"',
            '"' . $record['student_id'] . '"',
            '"' . $record['name'] . '"',
            '"' . $record['course'] . '"',
            '"' . $record['teacher_id'] . '"',
            '"' . $record['teacher_name'] . '"',
            '"' . $record['subject'] . '"',
            '"' . ($record['grade'] ?? 'N/A') . '"',
            '"' . addslashes($record['notes'] ?? '') . '"',
            '"' . $record['updated_at'] . '"'
        ]) . "\n";
    }
}

// Export teachers
function exportTeachers($conn) {
    $query = "SELECT teacher_id, name, email, subject, created_at FROM teachers ORDER BY name ASC";
    
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Output headers
    echo implode(',', ['ID', 'Name', 'Email', 'Subject', 'Created Date']) . "\n";
    
    // Output data
    foreach ($teachers as $teacher) {
        echo implode(',', [
            '"' . $teacher['teacher_id'] . '"',
            '"' . $teacher['name'] . '"',
            '"' . $teacher['email'] . '"',
            '"' . $teacher['subject'] . '"',
            '"' . $teacher['created_at'] . '"'
        ]) . "\n";
    }
}
?>
