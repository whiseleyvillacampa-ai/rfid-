<?php
session_start();
require_once 'db.php';

// Security check: Only allow teachers and admins to access this page
// Deny access if student is logged in or if user is not logged in at all
if (!empty($_SESSION['student_id'])) {
    // Student is logged in - deny access
    header('Location: ./unified_login.html');
    exit;
}

// Check if user is logged in as teacher or admin
if (empty($_SESSION['teacher_id']) && empty($_SESSION['admin_id']) && empty($_SESSION['is_admin'])) {
    // User is not logged in - redirect to login
    header('Location: ./unified_login.html');
    exit;
}

$response = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rfid = trim($_POST['rfid'] ?? '');
    
    if (empty($rfid)) {
        echo json_encode(["status" => "error", "message" => "No RFID provided"]);
        exit;
    }
    
    // Check if student exists (trim whitespace from stored rfid_uid)
    $stmt = $conn->prepare("SELECT * FROM student WHERE TRIM(REPLACE(REPLACE(rfid_uid, '\r', ''), '\n', '')) = ?");
    $stmt->execute([$rfid]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        echo json_encode(["status" => "error", "message" => "Student not enrolled", "rfid" => $rfid]);
        exit;
    }
    
    // Update last login
    $update_stmt = $conn->prepare("UPDATE student SET last_login = NOW() WHERE rfid_uid = ?");
    $update_stmt->execute([$rfid]);
    
    $student_id = $user['student_id'];
    $today = date('Y-m-d');
    $current_time = date('H:i:s');
    
    // Check if already scanned today
    $stmt = $conn->prepare("SELECT * FROM attendance WHERE student_id = ? AND date = ?");
    $stmt->execute([$student_id, $today]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing) {
        // Update with latest scan time
        $stmt = $conn->prepare("UPDATE attendance SET time_in = ? WHERE student_id = ? AND date = ?");
        $stmt->execute([$current_time, $student_id, $today]);
        
        echo json_encode([
            "status" => "already_scanned",
            "name" => $user['name'],
            "student_id" => $student_id,
            "attendance_status" => $existing['status'],
            "time" => $current_time,
            "profile_picture" => $user['profile_picture'] ?? null,
            "message" => "Attendance already recorded today. Updated scan time."
        ]);
        exit;
    }
    
    // Determine Present or Late (cutoff time: 8:00 AM)
    $cutoff_hour = 8;
    $cutoff_minute = 0;
    $current_hour = (int) date('H');
    $current_minute = (int) date('i');
    
    $is_late = ($current_hour > $cutoff_hour) || 
               ($current_hour === $cutoff_hour && $current_minute > $cutoff_minute);
    
    $status = $is_late ? 'Late' : 'Present';
    
    // Insert attendance
    $stmt = $conn->prepare("
        INSERT INTO attendance (student_id, status, date, time_in) 
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$student_id, $status, $today, $current_time]);
    
    echo json_encode([
        "status" => "success",
        "name" => $user['name'],
        "student_id" => $student_id,
        "attendance_status" => $status,
        "time" => $current_time,
        "profile_picture" => $user['profile_picture'] ?? null,
        "message" => "Attendance recorded: " . $status
    ]);
    exit;
}

// Fetch recent check-ins for display
$today = date('Y-m-d');
$stmt = $conn->prepare("
    SELECT a.student_id, s.name, a.status, a.time_in, a.date
    FROM attendance a
    JOIN student s ON a.student_id = s.student_id
    WHERE a.date = ?
    ORDER BY a.time_in DESC
    LIMIT 10
");
$stmt->execute([$today]);
$recent_checkins = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RFID Attendance Scanner - CPNHS Portal</title>
    <!-- Prevent theme flash by applying theme immediately -->
    <script>
        (function() {
            const THEME_KEY = 'cpnhs_theme_preference';
            const DARK_THEME = 'dark';
            const LIGHT_THEME = 'light';
            
            // Get stored theme or system preference
            let theme = localStorage.getItem(THEME_KEY);
            
            if (!theme) {
                // Check system preference
                if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                    theme = DARK_THEME;
                } else {
                    theme = LIGHT_THEME;
                }
            }
            
            // Apply theme immediately to prevent flash
            document.documentElement.setAttribute('data-theme', theme);
            if (document.body) {
                document.body.setAttribute('data-theme', theme);
            }
        })();
    </script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="theme.css" rel="stylesheet">
    <link href="assets/theme-styles.css" rel="stylesheet">
    <style>
        body {
            background: var(--primary-gradient-light, linear-gradient(135deg, #6AA1E2 0%, #7EAEF2 100%));
            min-height: 100vh;
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding: 20px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .scanner-container {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 50px 40px;
            box-shadow: 0 20px 60px var(--shadow-color-dark);
            text-align: center;
            width: 100%;
        }
        .scanner-icon {
            font-size: 4rem;
            color: #6AA1E2;
            margin-bottom: 20px;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.6; }
        }
        .scanner-title {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-text);
            margin-bottom: 10px;
        }
        .scanner-subtitle {
            color: var(--primary-text-light);
            font-size: 1.1rem;
            margin-bottom: 30px;
        }
        #rfidInput {
            font-size: 1.2rem;
            padding: 15px 20px;
            border: 3px solid var(--border-color);
            border-radius: 10px;
            text-align: center;
            transition: all 0.3s;
            background: var(--input-bg);
            color: var(--input-text);
        }
        #rfidInput:focus {
            border-color: #6AA1E2;
            box-shadow: 0 0 0 4px rgba(106, 161, 226, 0.15);
            outline: none;
        }
        .feedback {
            margin-top: 30px;
            min-height: 100px;
            display: none;
        }
        .feedback-card {
            background: var(--hover-bg);
            border-radius: 10px;
            padding: 20px;
            border-left: 5px solid;
        }
        .feedback-card.success {
            border-left-color: #28a745;
        }
        .feedback-card.success .feedback-icon {
            color: #28a745;
        }
        .feedback-card.error {
            border-left-color: #dc3545;
        }
        .feedback-card.error .feedback-icon {
            color: #dc3545;
        }
        .feedback-card.already {
            border-left-color: #ffc107;
        }
        .feedback-card.already .feedback-icon {
            color: #ffc107;
        }
        .feedback-icon {
            font-size: 2.5rem;
            margin-bottom: 10px;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100px;
        }
        .feedback-profile-pic {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #6AA1E2;
        }
        .feedback-name {
            font-size: 1.5rem;
            font-weight: 700;
            margin: 10px 0;
            color: var(--primary-text);
        }
        .feedback-status {
            font-size: 1.2rem;
            font-weight: 600;
            margin: 10px 0;
            color: var(--primary-text);
        }
        .feedback-time {
            font-size: 0.95rem;
            opacity: 0.8;
            color: var(--primary-text-light);
        }
        .status-badge {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            margin-top: 10px;
        }
        .status-badge.present {
            background: #d4edda;
            color: #155724;
        }
        .status-badge.late {
            background: #fff3cd;
            color: #856404;
        }
        .timestamp {
            font-size: 2rem;
            font-weight: 700;
            color: #6AA1E2;
            margin: 15px 0;
        }
        .info-section {
            background: var(--hover-bg);
            border-radius: 10px;
            padding: 20px;
            margin-top: 30px;
            text-align: left;
            font-size: 0.95rem;
            color: var(--primary-text-light);
        }
        .info-section h5 {
            color: var(--primary-text);
            margin-bottom: 10px;
            font-weight: 600;
        }
        .info-item {
            margin: 8px 0;
        }
        .info-item i {
            color: #6AA1E2;
            width: 20px;
        }
        .header-logo {
            text-align: center;
            margin-bottom: 30px;
            animation: slideDown 0.5s ease-out;
        }
        .header-logo img {
            height: 80px;
            width: auto;
        }
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .scanner-wrapper {
            display: flex;
            gap: 30px;
            max-width: 1600px;
            width: 100%;
            align-items: flex-start;
        }
        .scanner-main {
            flex: 0 0 500px;
            min-width: 500px;
        }
        .checkins-panel {
            flex: 2;
            background: var(--card-bg);
            border-radius: 20px;
            padding: 30px 20px;
            box-shadow: 0 20px 60px var(--shadow-color-dark);
            max-height: 800px;
            overflow-y: auto;
        }
        .checkins-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--primary-text);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .checkins-table {
            width: 100%;
            font-size: 0.9rem;
        }
        .checkins-table thead {
            background: var(--hover-bg);
            position: sticky;
            top: 0;
        }
        .checkins-table th {
            padding: 12px 8px;
            text-align: left;
            color: var(--primary-text);
            font-weight: 600;
            border-bottom: 2px solid var(--border-color);
        }
        .checkins-table td {
            padding: 12px 8px;
            color: var(--primary-text-light);
            border-bottom: 1px solid var(--border-color);
        }
        .checkins-table tr:hover {
            background: var(--hover-bg);
        }
        .status-badge-present {
            background: #d4edda;
            color: #155724;
            padding: 4px 8px;
            border-radius: 4px;
            font-weight: 600;
            font-size: 0.85rem;
        }
        .status-badge-late {
            background: #fff3cd;
            color: #856404;
            padding: 4px 8px;
            border-radius: 4px;
            font-weight: 600;
            font-size: 0.85rem;
        }
        .no-checkins {
            text-align: center;
            padding: 40px 20px;
            color: var(--primary-text-light);
        }
        @media (max-width: 900px) {
            .scanner-wrapper {
                flex-direction: column;
            }
            .scanner-main {
                min-width: auto;
            }
            .checkins-panel {
                width: 100%;
                max-height: 400px;
            }
        }
    </style>
</head>
<body>
    <div class="scanner-wrapper">
        <div class="scanner-main">
            <div class="scanner-container">
                <div class="header-logo">
                    <img src="assets/cpnhs-logo.png" alt="CPNHS Logo">
                </div>
                <h1 class="scanner-title">RFID Scanner</h1>
                <p class="scanner-subtitle">Attendance Check-in</p>
                
                <form id="scanForm">
                    <input 
                        type="text" 
                        id="rfidInput" 
                        name="rfid" 
                        placeholder="Tap your card here..." 
                        autofocus
                        autocomplete="off"
                    >
                </form>
                
                <div id="feedback" class="feedback">
                    <div id="feedbackCard" class="feedback-card">
                        <div class="feedback-icon">
                            <img id="feedbackProfilePic" class="feedback-profile-pic" style="display: none;" alt="Profile">
                            <i id="feedbackIcon" class="fas fa-check-circle"></i>
                        </div>
                        <div class="feedback-name" id="feedbackName"></div>
                        <div class="timestamp" id="feedbackTime"></div>
                        <div class="feedback-status" id="feedbackStatus"></div>
                        <div id="feedbackMessage" class="feedback-time"></div>
                    </div>
                </div>
                
                <div class="info-section">
                    <h5><i class="fas fa-info-circle me-2"></i>Information</h5>
                    <div class="info-item">
                        <i class="fas fa-clock"></i>
                        <strong>Present:</strong> Before 8:00 AM
                    </div>
                    <div class="info-item">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>Late:</strong> After 8:00 AM
                    </div>
                    <div class="info-item">
                        <i class="fas fa-id-card"></i>
                        <strong>Action:</strong> Tap your RFID card to check in
                    </div>
                    <div class="info-item">
                        <i class="fas fa-home"></i>
                        <a href="#" onclick="goBackToDashboard(); return false;" style="text-decoration: none; color: #6AA1E2;">Back to Dashboard</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="checkins-panel">
            <div class="checkins-title">
                <i class="fas fa-clock"></i>
                Recent Check-ins
            </div>
            <?php if (!empty($recent_checkins)): ?>
                <table class="checkins-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Time</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_checkins as $checkin): ?>
                            <tr>
                                <td><?php echo htmlspecialchars(strtoupper($checkin['name'])); ?></td>
                                <td><?php echo htmlspecialchars($checkin['time_in']); ?></td>
                                <td>
                                    <?php 
                                    $status_class = strtolower($checkin['status']) === 'present' ? 'status-badge-present' : 'status-badge-late';
                                    echo '<span class="' . $status_class . '">' . htmlspecialchars($checkin['status']) . '</span>';
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-checkins">
                    <i class="fas fa-inbox" style="font-size: 2rem; margin-bottom: 10px; opacity: 0.5;"></i>
                    <p>No check-ins yet today</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        const form = document.getElementById('scanForm');
        const input = document.getElementById('rfidInput');
        const feedback = document.getElementById('feedback');
        const feedbackCard = document.getElementById('feedbackCard');
        const feedbackIcon = document.getElementById('feedbackIcon');
        const feedbackProfilePic = document.getElementById('feedbackProfilePic');
        const feedbackName = document.getElementById('feedbackName');
        const feedbackTime = document.getElementById('feedbackTime');
        const feedbackStatus = document.getElementById('feedbackStatus');
        const feedbackMessage = document.getElementById('feedbackMessage');

        form.addEventListener('submit', (e) => {
            e.preventDefault();
            
            if (input.value.trim().length === 0) {
                return;
            }
            
            const rfidValue = input.value.trim();
            
            fetch('<?php echo $_SERVER['PHP_SELF']; ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'rfid=' + encodeURIComponent(rfidValue)
            })
            .then(response => response.json())
            .then(data => {
                displayFeedback(data);
                input.value = '';
                input.focus();
            })
            .catch(error => {
                console.error('Error:', error);
                displayError('Connection error. Please try again.');
            });
        });

        function displayFeedback(data) {
            feedback.style.display = 'block';
            feedbackCard.className = 'feedback-card';
            
            // Handle profile picture
            if (data.profile_picture) {
                feedbackProfilePic.src = data.profile_picture;
                feedbackProfilePic.style.display = 'block';
                feedbackIcon.style.display = 'none';
            } else {
                feedbackProfilePic.style.display = 'none';
                feedbackIcon.style.display = 'inline-block';
            }
            
            if (data.status === 'success') {
                feedbackCard.classList.add('success');
                feedbackIcon.className = 'fas fa-check-circle';
                feedbackStatus.innerHTML = `<span class="status-badge present">✓ ${data.attendance_status}</span>`;
                feedbackMessage.textContent = data.message;
            } else if (data.status === 'already_scanned') {
                feedbackCard.classList.add('already');
                feedbackIcon.className = 'fas fa-sync-alt';
                feedbackStatus.innerHTML = `<span class="status-badge ${data.attendance_status.toLowerCase()}">${data.attendance_status}</span>`;
                feedbackMessage.textContent = 'Attendance already recorded today. Updated scan time.';
            } else {
                feedbackCard.classList.add('error');
                feedbackIcon.className = 'fas fa-exclamation-circle';
                feedbackName.textContent = '';
                feedbackTime.textContent = '';
                feedbackStatus.textContent = '';
                feedbackMessage.textContent = data.message || 'Error recording attendance.';
                return;
            }
            
            feedbackName.textContent = data.name;
            feedbackTime.textContent = data.time;
        }

        function displayError(message) {
            feedback.style.display = 'block';
            feedbackCard.className = 'feedback-card error';
            feedbackIcon.className = 'fas fa-exclamation-circle';
            feedbackIcon.style.display = 'inline-block';
            feedbackProfilePic.style.display = 'none';
            feedbackName.textContent = '';
            feedbackTime.textContent = '';
            feedbackStatus.textContent = '';
            feedbackMessage.textContent = message;
        }

        // Navigate back to appropriate dashboard
        function goBackToDashboard() {
            const userType = sessionStorage.getItem('user_type');
            if (userType === 'admin') {
                window.location.href = './admin_panel.php';
            } else {
                window.location.href = './teacher_home.html';
            }
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="theme.js"></script>
</body>
</html>
