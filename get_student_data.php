<?php
require 'db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    $student_id = $_GET['student_id'] ?? '';

    if (empty($student_id)) {
        echo json_encode(['error' => 'Student ID is required']);
        exit;
    }

    try {
        if ($action === 'attendance') {
            // Get today's attendance for student
            $today = date('Y-m-d');
            $stmt = $conn->prepare("
                SELECT * FROM attendance 
                WHERE student_id = ? AND date = ?
                LIMIT 1
            ");
            $stmt->execute([$student_id, $today]);
            $attendance = $stmt->fetch(PDO::FETCH_ASSOC);

            echo json_encode(['attendance' => $attendance]);
        } 
        elseif ($action === 'schedule') {
            // Get weekly schedule for student from section_schedule
            
            // First get student's section
            $stmt = $conn->prepare("SELECT section FROM student WHERE student_id = ?");
            $stmt->execute([$student_id]);
            $student = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$student) {
                echo json_encode(['schedule' => []]);
                exit;
            }
            
            // Get full week schedule for student's section
            $stmt = $conn->prepare("
                SELECT id, section, day_of_week, time_slot, subject, teacher_id, teacher_name 
                FROM section_schedule 
                WHERE section = ?
                ORDER BY FIELD(day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'), time_slot ASC
            ");
            $stmt->execute([$student['section']]);
            $schedule = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(['schedule' => $schedule]);
        } 
        elseif ($action === 'stats') {
            // Get attendance statistics
            $stmt = $conn->prepare("
                SELECT 
                    SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present,
                    SUM(CASE WHEN status = 'Late' THEN 1 ELSE 0 END) as late,
                    SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) as absent
                FROM attendance 
                WHERE student_id = ?
            ");
            $stmt->execute([$student_id]);
            $stats = $stmt->fetch(PDO::FETCH_ASSOC);

            echo json_encode(['stats' => $stats]);
        }
        elseif ($action === 'history') {
            // Get attendance history
            $stmt = $conn->prepare("
                SELECT * FROM attendance 
                WHERE student_id = ?
                ORDER BY date DESC, time_in DESC
                LIMIT 15
            ");
            $stmt->execute([$student_id]);
            $history = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(['history' => $history]);
        }
        elseif ($action === 'subjects') {
            // Get student's section first
            $stmt = $conn->prepare("SELECT section FROM student WHERE student_id = ?");
            $stmt->execute([$student_id]);
            $student = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$student) {
                echo json_encode(['subjects' => []]);
                exit;
            }
            
            $section = $student['section'];
            
            // Get all subjects assigned by advisor for this section
            $stmt = $conn->prepare("
                SELECT sst.subject, t.name as teacher_name, t.teacher_id
                FROM section_subject_teachers sst
                LEFT JOIN teachers t ON sst.teacher_id = t.teacher_id
                WHERE sst.section = ?
                ORDER BY sst.subject ASC
            ");
            $stmt->execute([$section]);
            $subjectRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $subjects = [];
            
            // Format the response
            foreach ($subjectRows as $row) {
                // Check if profile picture exists
                $profilePicture = null;
                if ($row['teacher_id']) {
                    $uploadDir = 'uploads/teacher_pictures/';
                    $possibleFiles = glob($uploadDir . 'profile_' . $row['teacher_id'] . '_*');
                    if (!empty($possibleFiles)) {
                        $profilePicture = $possibleFiles[0];
                    }
                }
                
                $subjects[] = [
                    'name' => $row['subject'],
                    'teacher' => $row['teacher_name'] ?: 'Not assigned',
                    'teacher_id' => $row['teacher_id'],
                    'profile_picture' => $profilePicture
                ];
            }
            
            echo json_encode(['subjects' => $subjects]);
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
