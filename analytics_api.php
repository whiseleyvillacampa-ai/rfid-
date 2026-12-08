<?php
session_start();
require 'db.php';
header('Content-Type: application/json');

// Check if user is authenticated (admin or teacher-admin) - STRICT TYPE VALIDATION
if (!isset($_SESSION['admin_id']) && !(isset($_SESSION['teacher_id']) && isset($_SESSION['teacher_is_admin']) && 
    $_SESSION['teacher_is_admin'] === 1 && is_int($_SESSION['teacher_is_admin']))) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

$action = $_GET['action'] ?? '';

try {
    // Handle verification request
    if ($action === 'verify_auth') {
        echo json_encode(['authenticated' => true]);
    }
    elseif ($action === 'stats') {
        getBasicStats($conn);
    }
    elseif ($action === 'attendance_today') {
        getAttendanceToday($conn);
    }
    elseif ($action === 'course_distribution') {
        getCourseDistribution($conn);
    }
    elseif ($action === 'grade_distribution') {
        getGradeDistribution($conn);
    }
    elseif ($action === 'attendance_trend') {
        getAttendanceTrend($conn);
    }
    else {
        echo json_encode(['error' => 'Invalid action']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

function getBasicStats($conn) {
    // Total students
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM student");
    $stmt->execute();
    $total_students = $stmt->fetch()['count'];
    
    // Today's attendance
    $today = date('Y-m-d');
    $stmt = $conn->prepare("SELECT status, COUNT(*) as count FROM attendance WHERE date = ? GROUP BY status");
    $stmt->execute([$today]);
    $attendance = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $present = 0;
    $late = 0;
    $absent = 0;
    
    foreach ($attendance as $record) {
        switch ($record['status']) {
            case 'Present':
                $present = $record['count'];
                break;
            case 'Late':
                $late = $record['count'];
                break;
            case 'Absent':
                $absent = $record['count'];
                break;
        }
    }
    
    echo json_encode([
        'total_students' => $total_students,
        'present_today' => $present,
        'late_today' => $late,
        'absent_today' => $absent
    ]);
}

function getAttendanceToday($conn) {
    $today = date('Y-m-d');
    $stmt = $conn->prepare("SELECT status, COUNT(*) as count FROM attendance WHERE date = ? GROUP BY status");
    $stmt->execute([$today]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $data = [
        'present' => 0,
        'late' => 0,
        'absent' => 0
    ];
    
    foreach ($results as $record) {
        switch ($record['status']) {
            case 'Present':
                $data['present'] = $record['count'];
                break;
            case 'Late':
                $data['late'] = $record['count'];
                break;
            case 'Absent':
                $data['absent'] = $record['count'];
                break;
        }
    }
    
    echo json_encode($data);
}

function getCourseDistribution($conn) {
    $stmt = $conn->prepare("SELECT course, COUNT(*) as count FROM student WHERE course IS NOT NULL GROUP BY course ORDER BY count DESC");
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $courses = [];
    $counts = [];
    
    foreach ($results as $record) {
        $courses[] = $record['course'];
        $counts[] = $record['count'];
    }
    
    echo json_encode([
        'courses' => $courses,
        'counts' => $counts
    ]);
}

function getGradeDistribution($conn) {
    $stmt = $conn->prepare("SELECT grade FROM grades_notes WHERE grade IS NOT NULL");
    $stmt->execute();
    $grades = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $distribution = [0, 0, 0, 0, 0]; // 0-25, 26-50, 51-75, 76-90, 91-100
    
    foreach ($grades as $record) {
        $grade = floatval($record['grade']);
        if ($grade <= 25) $distribution[0]++;
        elseif ($grade <= 50) $distribution[1]++;
        elseif ($grade <= 75) $distribution[2]++;
        elseif ($grade <= 90) $distribution[3]++;
        else $distribution[4]++;
    }
    
    echo json_encode([
        'distribution' => $distribution
    ]);
}

function getAttendanceTrend($conn) {
    // Get last 7 days
    $dates = [];
    $present_counts = [];
    $late_counts = [];
    $absent_counts = [];
    
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $dates[] = date('M d', strtotime($date));
        
        // Get counts for this date
        $stmt = $conn->prepare("SELECT status, COUNT(*) as count FROM attendance WHERE date = ? GROUP BY status");
        $stmt->execute([$date]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $present = 0;
        $late = 0;
        $absent = 0;
        
        foreach ($results as $record) {
            switch ($record['status']) {
                case 'Present':
                    $present = $record['count'];
                    break;
                case 'Late':
                    $late = $record['count'];
                    break;
                case 'Absent':
                    $absent = $record['count'];
                    break;
            }
        }
        
        $present_counts[] = $present;
        $late_counts[] = $late;
        $absent_counts[] = $absent;
    }
    
    echo json_encode([
        'dates' => $dates,
        'present' => $present_counts,
        'late' => $late_counts,
        'absent' => $absent_counts
    ]);
}
?>
