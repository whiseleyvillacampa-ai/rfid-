<?php
require 'db.php';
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
            // Get today's attendance summary
            $today = date('Y-m-d');
            
            // Get all students assigned to this teacher
            $stmt = $conn->prepare("
                SELECT DISTINCT u.student_id, u.name
                FROM student u
                WHERE u.student_id IS NOT NULL
                ORDER BY u.name ASC
            ");
            $stmt->execute();
            $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $attendance_data = [];
            $stats = ['present' => 0, 'late' => 0, 'absent' => 0, 'not_recorded' => 0];
            
            foreach ($students as $student) {
                $student_id = $student['student_id'];
                $stmt = $conn->prepare("
                    SELECT * FROM attendance 
                    WHERE student_id = ? AND date = ?
                    LIMIT 1
                ");
                $stmt->execute([$student_id, $today]);
                $att = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($att) {
                    $status = $att['status'];
                    $stats[strtolower($status)]++;
                    $attendance_data[] = [
                        'student_id' => $student_id,
                        'name' => $student['name'],
                        'status' => $status,
                        'time_in' => $att['time_in'] ?? 'Not recorded',
                        'recorded' => true
                    ];
                } else {
                    $stats['not_recorded']++;
                    $attendance_data[] = [
                        'student_id' => $student_id,
                        'name' => $student['name'],
                        'status' => 'Not Recorded',
                        'time_in' => null,
                        'recorded' => false
                    ];
                }
            }
            
            echo json_encode([
                'attendance' => $attendance_data,
                'stats' => $stats,
                'date' => $today
            ]);
        } 
        else {
            echo json_encode(['error' => 'Invalid action']);
        }
    } catch (Exception $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
} else {
    echo json_encode(['error' => 'Invalid request method']);
}
?>
