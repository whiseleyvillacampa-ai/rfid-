<?php
session_start();
require 'db.php';

// Deny access if another user type is logged in
if (!empty($_SESSION['student_id']) || !empty($_SESSION['admin_id']) || !empty($_SESSION['is_admin']) || !empty($_SESSION['seller_id'])) {
    // Another user type is logged in, redirect them away
    if (!empty($_SESSION['student_id'])) {
        header('Location: student_home.html');
    } elseif (!empty($_SESSION['seller_id'])) {
        header('Location: seller_dashboard.php');
    } else {
        header('Location: admin_panel.php');
    }
    exit;
}

// Get teacher_id from session or query parameter
$teacher_id = $_SESSION['teacher_id'] ?? $_GET['teacher_id'] ?? null;

if (!$teacher_id) {
    header("Location: unified_login.html");
    exit();
}

// Get teacher info
$stmt = $conn->prepare("SELECT * FROM teachers WHERE teacher_id = ?");
$stmt->execute([$teacher_id]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);

$today = date('Y-m-d');
$date_display = date('l, F d, Y');

// Get all students and their today's attendance
$stmt = $conn->prepare("
    SELECT DISTINCT u.student_id, u.name
    FROM student u
    ORDER BY u.name ASC
");
$stmt->execute();
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

$attendance_list = [];
$stats = ['present' => 0, 'late' => 0, 'absent' => 0, 'not_recorded' => 0];

foreach ($students as $student) {
    $stmt = $conn->prepare("
        SELECT * FROM attendance 
        WHERE student_id = ? AND date = ?
        LIMIT 1
    ");
    $stmt->execute([$student['student_id'], $today]);
    $att = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($att) {
        $status = $att['status'];
        $stats[strtolower($status)]++;
        $attendance_list[] = [
            'student_id' => $student['student_id'],
            'name' => $student['name'],
            'status' => $status,
            'time_in' => $att['time_in'],
            'recorded' => true
        ];
    } else {
        $stats['not_recorded']++;
        $attendance_list[] = [
            'student_id' => $student['student_id'],
            'name' => $student['name'],
            'status' => 'Not Recorded',
            'time_in' => null,
            'recorded' => false
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance - CPNHS Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #063f54 0%, #0ca9c0 50%, #1fdbe4 100%);
            min-height: 100vh;
            padding: 20px 0;
        }
        .navbar {
            background: rgba(0, 0, 0, 0.3) !important;
            backdrop-filter: blur(10px);
        }
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
        }
        .container-main {
            margin-top: 30px;
            margin-bottom: 30px;
        }
        .header-card {
            background: var(--card-bg);
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            
            color: var(--primary-text);
        }
        .page-title {
            color: white;
            font-weight: 700;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-box {
            background: var(--card-bg);
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            
            color: var(--primary-text);
        }
        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 5px;
        }
        .stat-label {
            color: var(--primary-text-light);
            font-size: 0.9rem;
        }
        .stat-present { color: #28a745; }
        .stat-late { color: #ffc107; }
        .stat-absent { color: #dc3545; }
        .stat-not-recorded { color: #6c757d; }
        .attendance-card {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            
            transition: transform 0.2s;
            color: var(--primary-text);
        }
        .attendance-card:hover {
            transform: translateY(-2px);
        }
        .attendance-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px;
            border-bottom: 1px solid var(--border-color);
        }
        .attendance-row:last-child {
            border-bottom: none;
        }
        .student-info {
            flex: 1;
        }
        .student-name {
            font-weight: 600;
            color: var(--primary-text);
            margin-bottom: 3px;
        }
        .student-id {
            font-size: 0.85rem;
            color: var(--primary-text-light);
        }
        .status-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
            text-align: center;
            min-width: 120px;
        }
        .badge-present {
            background: #d4edda;
            color: #155724;
        }
        .badge-late {
            background: #fff3cd;
            color: #856404;
        }
        .badge-absent {
            background: #f8d7da;
            color: #721c24;
        }
        .badge-not-recorded {
            background: #e2e3e5;
            color: #383d41;
        }
        .time-in {
            text-align: right;
            min-width: 100px;
            color: #666;
            font-size: 0.95rem;
        }
        .section-title {
            color: white;
            font-weight: 700;
            margin-top: 30px;
            margin-bottom: 20px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
        }
        .filter-buttons {
            margin-bottom: 20px;
        }
        .filter-buttons button {
            margin-right: 10px;
            margin-bottom: 10px;
        }
        .btn-filter {
            background: white;
            color: #1fdbe4;
            border: 2px solid #1fdbe4;
            font-weight: 600;
        }
        .btn-filter.active {
            background: #1fdbe4;
            color: white;
        }
        .btn-filter:hover {
            background: #1fdbe4;
            color: white;
        }
        .section-header {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        .section-header h2 {
            margin: 0;
            color: #333;
        }
        .header-actions {
            display: flex;
            gap: 10px;
        }
        .btn-custom {
            background: linear-gradient(135deg, #063f54 0%, #0ca9c0 50%, #1fdbe4 100%);
            border: none;
            color: white;
            font-weight: 600;
            border-radius: 8px;
            padding: 10px 20px;
        }
        .btn-custom:hover {
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(6, 63, 84, 0.3);
        }
        @media (max-width: 768px) {
            .attendance-row {
                flex-direction: column;
                align-items: flex-start;
            }
            .status-badge {
                width: 100%;
                margin: 10px 0;
            }
            .time-in {
                width: 100%;
                text-align: left;
            }
            .section-header {
                flex-direction: column;
                align-items: flex-start;
            }
            .header-actions {
                width: 100%;
                margin-top: 15px;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="teacher_home.html">
                <i class="fas fa-book-open me-2"></i>CPNHS Portal
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="teacher_home.html">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="teacher_attendance.php">Attendance</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" onclick="logout(); return false;">Logout</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="scan_rfid_attendance.php">Scanner</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="unified_login.html" onclick="sessionStorage.clear()">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid container-main">
        <div class="container" style="max-width: 1000px;">
            <!-- Header -->
            <h1 class="page-title">
                <i class="fas fa-calendar-check me-2"></i>Attendance Report
            </h1>
            <p style="color: #ddd; margin-bottom: 20px;">
                <i class="fas fa-calendar me-2"></i><?php echo $date_display; ?>
            </p>

            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-box">
                    <div class="stat-number stat-present"><?php echo $stats['present']; ?></div>
                    <div class="stat-label">✓ Present</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number stat-late"><?php echo $stats['late']; ?></div>
                    <div class="stat-label">⚠ Late</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number stat-absent"><?php echo $stats['absent']; ?></div>
                    <div class="stat-label">✕ Absent</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number stat-not-recorded"><?php echo $stats['not_recorded']; ?></div>
                    <div class="stat-label">? Not Recorded</div>
                </div>
            </div>

            <!-- Filter Buttons -->
            <div class="filter-buttons" style="text-align: center; margin-bottom: 30px;">
                <button class="btn btn-filter active" onclick="filterAttendance('all')">All Students</button>
                <button class="btn btn-filter" onclick="filterAttendance('present')">Present</button>
                <button class="btn btn-filter" onclick="filterAttendance('late')">Late</button>
                <button class="btn btn-filter" onclick="filterAttendance('absent')">Absent</button>
                <button class="btn btn-filter" onclick="filterAttendance('not-recorded')">Not Recorded</button>
            </div>

            <!-- Attendance List -->
            <div class="section-header">
                <h2>Students Attendance</h2>
                <div class="header-actions">
                    <a href="scan_rfid_attendance.php" class="btn btn-custom">
                        <i class="fas fa-rfid me-2"></i>Open Scanner
                    </a>
                    <a href="teacher_home.html" class="btn btn-custom" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                        <i class="fas fa-arrow-left me-2"></i>Back
                    </a>
                </div>
            </div>

            <div id="attendanceList">
                <?php foreach ($attendance_list as $att): ?>
                    <div class="attendance-card" data-status="<?php echo strtolower(str_replace(' ', '-', $att['status'])); ?>">
                        <div class="attendance-row">
                            <div class="student-info">
                                <div class="student-name"><?php echo htmlspecialchars($att['name']); ?></div>
                                <div class="student-id">ID: <?php echo htmlspecialchars($att['student_id']); ?></div>
                            </div>
                            <div class="status-badge badge-<?php echo strtolower(str_replace(' ', '-', $att['status'])); ?>">
                                <?php if ($att['status'] === 'Present'): ?>
                                    <i class="fas fa-check-circle me-2"></i>
                                <?php elseif ($att['status'] === 'Late'): ?>
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                <?php elseif ($att['status'] === 'Absent'): ?>
                                    <i class="fas fa-times-circle me-2"></i>
                                <?php else: ?>
                                    <i class="fas fa-question-circle me-2"></i>
                                <?php endif; ?>
                                <?php echo $att['status']; ?>
                            </div>
                            <div class="time-in">
                                <?php if ($att['time_in']): ?>
                                    <strong><?php echo $att['time_in']; ?></strong>
                                <?php else: ?>
                                    <span style="color: #999;">--:--:--</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <script>
        function goToModules() {
            const teacherId = sessionStorage.getItem('teacher_id');
            if (teacherId) {
                window.location.href = 'teacher_modules.php?teacher_id=' + encodeURIComponent(teacherId);
            }
        }

        function filterAttendance(filter) {
            // Update button states
            document.querySelectorAll('.btn-filter').forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');

            // Filter cards
            const cards = document.querySelectorAll('.attendance-card');
            cards.forEach(card => {
                if (filter === 'all') {
                    card.style.display = 'block';
                } else {
                    const status = card.getAttribute('data-status');
                    if (status === filter) {
                        card.style.display = 'block';
                    } else {
                        card.style.display = 'none';
                    }
                }
            });
        }

        // Auto-refresh attendance every 30 seconds
        setInterval(() => {
            location.reload();
        }, 30000);

        // Logout function
        async function logout() {
            try {
                // Call server to destroy session
                await fetch('login_api.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'action=logout',
                    credentials: 'include' // Include cookies
                });
            } catch (error) {
                console.error('Logout error:', error);
            }
            
            // Clear client-side storage
            sessionStorage.clear();
            localStorage.clear();
            
            // Redirect to login
            window.location.href = 'unified_login.html';
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
