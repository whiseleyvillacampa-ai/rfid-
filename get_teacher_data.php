<?php
require_once 'db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    $teacher_id = $_GET['teacher_id'] ?? '';

    if (empty($teacher_id)) {
        echo json_encode(['error' => 'Teacher ID is required']);
        exit;
    }

    try {
        if ($action === 'attendance') {
            // Get all students with late or absent status today
            $today = date('Y-m-d');
            $stmt = $conn->prepare("
                SELECT DISTINCT u.student_id, u.name, a.status
                FROM student u
                LEFT JOIN attendance a ON u.student_id = a.student_id AND a.date = ?
                WHERE a.status IN ('Late', 'Absent') OR a.status IS NULL
                ORDER BY a.status DESC, u.name ASC
            ");
            $stmt->execute([$today]);
            $attendance = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(['attendance' => $attendance]);
        } 
        elseif ($action === 'schedule') {
            // Get today's schedule for teacher
            $dayOfWeek = date('l'); // Full day name like 'Monday'
            $stmt = $conn->prepare("
                SELECT * FROM teacher_schedule 
                WHERE teacher_id = ? AND day_of_week = ?
                ORDER BY start_time ASC
            ");
            $stmt->execute([$teacher_id, $dayOfWeek]);
            $schedule = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(['schedule' => $schedule]);
        }
        else {
            echo json_encode(['error' => 'Invalid action']);
        }
    } catch (Exception $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
} else {
    echo json_encode(['error' => 'Only GET requests are allowed']);
}
?>
