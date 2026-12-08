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

// Check if teacher is logged in
$teacher_id = $_SESSION['teacher_id'] ?? $_GET['teacher_id'] ?? null;

if (!$teacher_id) {
    header("Location: unified_login.html");
    exit;
}

// Get teacher info
$stmt = $conn->prepare("SELECT * FROM teachers WHERE teacher_id = ?");
$stmt->execute([$teacher_id]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$teacher) {
    header("Location: unified_login.html");
    exit;
}

// Check if teacher is a subject teacher or advisor
$is_subject_teacher = false;
$is_advisor = false;
$allowed_sections = [];

// Check if teacher is an advisor
if ($teacher['advisor_section']) {
    $is_advisor = true;
    $allowed_sections[] = $teacher['advisor_section'];
}

// Check if teacher is a subject teacher
$stmt_subject = $conn->prepare("SELECT DISTINCT section FROM section_subject_teachers WHERE teacher_id = ?");
$stmt_subject->execute([$teacher_id]);
$sections = $stmt_subject->fetchAll(PDO::FETCH_ASSOC);
if (count($sections) > 0) {
    $is_subject_teacher = true;
    foreach ($sections as $section) {
        if (!in_array($section['section'], $allowed_sections)) {
            $allowed_sections[] = $section['section'];
        }
    }
}

// If teacher is neither subject teacher nor advisor, redirect
if (!$is_subject_teacher && !$is_advisor) {
    // Teacher doesn't have permission to manage grades - redirect to dashboard
    header("Location: teacher_home.html");
    exit;
}

// Get students from allowed sections only
$placeholders = implode(',', array_fill(0, count($allowed_sections), '?'));
$stmt = $conn->prepare("SELECT student_id, name, course, section FROM student WHERE section IN ($placeholders) ORDER BY name");
$stmt->execute($allowed_sections);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

$teacher_name = $teacher['name'];
$subject = $teacher['subject'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Grades & Notes - CPNHS Portal</title>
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
            background: var(--secondary-bg-light);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .navbar {
            background: linear-gradient(135deg, #6AA1E2 0%, #7EAEF2 100%);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.3);
        }

        .main-content {
            padding: 30px 20px;
        }

        .card-custom {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            color: var(--primary-text);
        }

        .header-section {
            margin-bottom: 30px;
        }

        .header-section h1 {
            color: var(--primary-text);
            font-weight: 700;
            margin-bottom: 5px;
        }

        .header-section p {
            color: var(--primary-text-light);
            margin: 0;
        }

        .subject-badge {
            display: inline-block;
            background: linear-gradient(135deg, #6AA1E2 0%, #7EAEF2 100%);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: 600;
            margin-top: 10px;
        }

        .student-select-section {
            margin-bottom: 30px;
        }

        .student-card {
            background: #f8f9fa;
            border-left: 4px solid #6AA1E2;
            padding: 15px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 12px;
        }

        .student-card:hover {
            background: #e9ecef;
            transform: translateX(5px);
        }

        .student-card.active {
            background: #e7f0ff;
            border-left-color: #28a745;
        }

        .grade-entry {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 15px;
            color: var(--primary-text);
        }

        .grade-entry-header {
            font-weight: 600;
            color: var(--primary-text);
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--border-color);
        }

        .form-group-custom {
            margin-bottom: 15px;
        }

        .form-group-custom label {
            font-weight: 600;
            color: var(--primary-text);
            margin-bottom: 8px;
            font-size: 0.95rem;
        }

        .form-group-custom input,
        .form-group-custom textarea {
            border: 1px solid var(--border-color);
            border-radius: 6px;
            padding: 10px 12px;
            font-size: 0.95rem;
            background: var(--input-bg);
            color: var(--input-text);
        }

        .form-group-custom input:focus,
        .form-group-custom textarea:focus {
            border-color: #6AA1E2;
            box-shadow: 0 0 0 3px rgba(106, 161, 226, 0.15);
        }

        textarea {
            resize: vertical;
            min-height: 80px;
        }

        .btn-save {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border: none;
            color: white;
            font-weight: 600;
            padding: 10px 20px;
            border-radius: 6px;
            transition: all 0.3s ease;
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
            color: white;
        }

        .btn-clear {
            background: var(--hover-bg);
            border: 1px solid var(--border-color);
            color: var(--primary-text-light);
            font-weight: 600;
            padding: 10px 20px;
            border-radius: 6px;
            transition: all 0.3s ease;
        }

        .btn-clear:hover {
            background: var(--border-color);
            color: var(--primary-text);
        }

        .no-student-selected {
            text-align: center;
            color: var(--primary-text-light);
            padding: 40px 20px;
        }

        .no-student-selected i {
            font-size: 3rem;
            color: #ddd;
            margin-bottom: 20px;
        }

        .alert-custom {
            border-radius: 8px;
            border-left: 4px solid;
            padding: 15px;
            margin-bottom: 20px;
        }

        .alert-success-custom {
            background: #d4edda;
            border-left-color: #28a745;
            color: #155724;
        }

        .alert-danger-custom {
            background: #f8d7da;
            border-left-color: #dc3545;
            color: #721c24;
        }

        .nav-link {
            color: rgba(255, 255, 255, 0.85) !important;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .nav-link:hover {
            color: white !important;
        }

        .nav-link.active {
            color: white !important;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 6px;
        }

        .two-col-layout {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 25px;
        }

        @media (max-width: 768px) {
            .two-col-layout {
                grid-template-columns: 1fr;
            }
        }

        .grade-input {
            max-width: 150px;
        }

        .note-label {
            color: #999;
            font-size: 0.85rem;
            font-weight: normal;
            margin-top: 5px;
        }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="teacher_home.html">
            <i class="fas fa-chalkboard-user me-2"></i>ProAttend
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link" href="teacher_home.html">
                        <i class="fas fa-home me-1"></i>Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#" onclick="goToModules(); return false;">
                        <i class="fas fa-book me-1"></i>Modules
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="teacher_grades.php">
                        <i class="fas fa-star me-1"></i>Grades & Notes
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="scan_rfid_attendance.php">
                        <i class="fas fa-rfid me-1"></i>Scanner
                    </a>
                </li>
                <li class="nav-item">
                    <span class="navbar-text text-white me-3">
                        <i class="fas fa-user-circle me-2"></i><span id="teacherName"><?php echo htmlspecialchars($teacher_name); ?></span>
                    </span>
                </li>
                <li class="nav-item">
                    <button class="btn btn-logout" onclick="logout()">
                        <i class="fas fa-sign-out-alt me-2"></i>Logout
                    </button>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="container-fluid main-content">
    <div class="card-custom">
        <div class="header-section">
            <h1><i class="fas fa-star me-2"></i>Manage Grades & Notes</h1>
            <p>Add grades and private notes for your students in <strong><?php echo htmlspecialchars($subject); ?></strong></p>
            <div class="subject-badge">
                <i class="fas fa-book me-2"></i><?php echo htmlspecialchars($subject); ?>
            </div>
        </div>
    </div>

    <div class="two-col-layout">
        <!-- Students List -->
        <div>
            <div class="card-custom">
                <h5 class="mb-3"><i class="fas fa-users me-2"></i>Students</h5>
                <div class="student-select-section">
                    <?php foreach ($students as $student): ?>
                    <div class="student-card" onclick="selectStudent(this, '<?php echo htmlspecialchars($student['student_id']); ?>', '<?php echo htmlspecialchars($student['name']); ?>')">
                        <div style="font-weight: 600; color: #333;">
                            <i class="fas fa-user-circle me-2"></i><?php echo htmlspecialchars($student['name']); ?>
                        </div>
                        <div style="font-size: 0.85rem; color: #999; margin-top: 5px;">
                            ID: <?php echo htmlspecialchars($student['student_id']); ?>
                            <?php if (!empty($student['section'])): ?>
                            <span class="badge bg-info" style="margin-left: 8px;">Section <?php echo htmlspecialchars($student['section']); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Grades & Notes Form -->
        <div>
            <div class="card-custom">
                <div id="noStudentSelected" class="no-student-selected">
                    <i class="fas fa-arrow-left"></i>
                    <h5>Select a Student</h5>
                    <p>Choose a student from the list to manage their grades and notes</p>
                </div>

                <div id="gradeForm" style="display: none;">
                    <div style="margin-bottom: 20px; padding-bottom: 20px; border-bottom: 2px solid #f0f0f0;">
                        <h5 class="mb-0"><i class="fas fa-user me-2"></i><span id="selectedStudentName"></span></h5>
                        <small style="color: #999;">ID: <span id="selectedStudentId"></span></small>
                    </div>

                    <div id="alertContainer"></div>

                    <form id="gradeFormElement">
                        <div class="form-group-custom">
                            <label for="gradeInput"><i class="fas fa-percent me-2"></i>Grade (0-100)</label>
                            <input type="number" id="gradeInput" class="form-control grade-input" 
                                   min="0" max="100" step="0.1" placeholder="e.g., 85.5">
                            <small class="note-label">Leave empty if not yet graded</small>
                        </div>

                        <div class="form-group-custom">
                            <label for="notesInput"><i class="fas fa-sticky-note me-2"></i>Private Notes</label>
                            <textarea id="notesInput" class="form-control" 
                                     placeholder="Add private notes about this student's performance (not visible to student)..."></textarea>
                            <small class="note-label"><i class="fas fa-lock me-1"></i>These notes are private and only visible to teachers</small>
                        </div>

                        <div style="display: flex; gap: 10px; margin-top: 20px;">
                            <button type="button" class="btn-save" onclick="saveGrade()">
                                <i class="fas fa-save me-2"></i>Save Grade & Notes
                            </button>
                            <button type="button" class="btn-clear" onclick="clearForm()">
                                <i class="fas fa-redo me-2"></i>Clear
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const teacher_id = '<?php echo htmlspecialchars($teacher_id); ?>';
    let selectedStudentId = null;
    let selectedStudentName = null;

    function selectStudent(element, studentId, studentName) {
        // Update UI
        document.querySelectorAll('.student-card').forEach(el => el.classList.remove('active'));
        element.classList.add('active');

        selectedStudentId = studentId;
        selectedStudentName = studentName;

        // Show form and hide placeholder
        document.getElementById('noStudentSelected').style.display = 'none';
        document.getElementById('gradeForm').style.display = 'block';
        document.getElementById('selectedStudentName').textContent = studentName;
        document.getElementById('selectedStudentId').textContent = studentId;

        // Load existing grades
        loadStudentGrades();
        clearForm();
    }

    function loadStudentGrades() {
        fetch(`grades_api.php?action=get_student_grades&teacher_id=${teacher_id}&student_id=${selectedStudentId}`)
            .then(res => res.json())
            .then(data => {
                if (data.grades && data.grades.length > 0) {
                    const grade = data.grades[0];
                    document.getElementById('gradeInput').value = grade.grade || '';
                    document.getElementById('notesInput').value = grade.notes || '';
                }
            })
            .catch(err => console.error('Error loading grades:', err));
    }

    function saveGrade() {
        const grade = document.getElementById('gradeInput').value;
        const notes = document.getElementById('notesInput').value;

        if (!selectedStudentId) {
            showAlert('Please select a student', 'danger');
            return;
        }

        // Validate grade format if provided
        if (grade && (isNaN(grade) || grade < 0 || grade > 100)) {
            showAlert('Grade must be a number between 0 and 100', 'danger');
            return;
        }

        const formData = new FormData();
        formData.append('action', 'save_grade');
        formData.append('teacher_id', teacher_id);
        formData.append('student_id', selectedStudentId);
        formData.append('subject', '<?php echo htmlspecialchars($subject); ?>');
        // Only append grade if it has a value (don't send 'null' string)
        if (grade) {
            formData.append('grade', parseFloat(grade));
        } else {
            formData.append('grade', ''); // Empty string will be converted to NULL in PHP
        }
        formData.append('notes', notes);

        fetch('grades_api.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                console.log('Save grade response:', data);
                if (data.success) {
                    showAlert('Grade and notes saved successfully!', 'success');
                    loadStudentGrades(); // Reload the data
                } else if (data.error) {
                    showAlert('Error: ' + data.error, 'danger');
                } else {
                    showAlert(data.message || 'Error saving grade', 'danger');
                }
            })
            .catch(err => {
                console.error('Fetch error:', err);
                showAlert('Error saving grade: ' + err.message, 'danger');
            });
    }

    function clearForm() {
        document.getElementById('gradeInput').value = '';
        document.getElementById('notesInput').value = '';
        document.getElementById('alertContainer').innerHTML = '';
    }

    function showAlert(message, type) {
        const alertClass = type === 'success' ? 'alert-success-custom' : 'alert-danger-custom';
        const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
        const html = `
            <div class="alert-custom ${alertClass}">
                <i class="fas ${icon} me-2"></i>${message}
            </div>
        `;
        document.getElementById('alertContainer').innerHTML = html;
        
        if (type === 'success') {
            setTimeout(() => {
                document.getElementById('alertContainer').innerHTML = '';
            }, 3000);
        }
    }

    function goToModules() {
        window.location.href = 'teacher_modules.php?teacher_id=' + teacher_id;
    }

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
<script src="theme.js"></script>
</body>
</html>
