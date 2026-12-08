<?php
session_start();
require 'db.php';

// Deny access if another user type is logged in
if (!empty($_SESSION['teacher_id']) || !empty($_SESSION['admin_id']) || !empty($_SESSION['is_admin']) || !empty($_SESSION['seller_id'])) {
    // Another user type is logged in, redirect them away
    if (!empty($_SESSION['teacher_id'])) {
        header('Location: teacher_home.html');
    } elseif (!empty($_SESSION['seller_id'])) {
        header('Location: seller_dashboard.php');
    } else {
        header('Location: admin_panel.php');
    }
    exit;
}

// Get student_id from session or query parameter
$student_id = $_SESSION['student_id'] ?? $_GET['student_id'] ?? null;

if (!$student_id) {
    // Redirect to login if no student_id found
    header("Location: unified_login.html");
    exit();
}

// Get student info with section name
$stmt = $conn->prepare("
    SELECT s.*, sec.section_name 
    FROM student s
    LEFT JOIN sections sec ON s.section = sec.section_id
    WHERE s.student_id = ?
");
$stmt->execute([$student_id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    header("Location: student_login.html");
    exit();
}

$student_section = $student['section'];

// Get all modules shared by teachers in the student's section (only visible ones)
// A module is visible to a student if uploaded by:
// 1. Their advisor teacher (advisor_section matches their section)
// 2. A subject teacher assigned to their section
$stmt = $conn->prepare("
    SELECT tm.*, t.name as teacher_name, t.subject 
    FROM teacher_modules tm
    LEFT JOIN teachers t ON tm.teacher_id = t.teacher_id
    WHERE tm.is_visible = 1 AND tm.item_type = 'module'
    AND (
        t.advisor_section = ? 
        OR tm.teacher_id IN (
            SELECT teacher_id FROM section_subject_teachers 
            WHERE section = ?
        )
    )
    ORDER BY tm.upload_date DESC
");
$stmt->execute([$student_section, $student_section]);
$allModules = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group modules by type
$modules_by_type = [
    'Lesson Material' => [],
    'Assignment' => [],
    'Grade' => [],
    'Announcement' => []
];

// Extract unique subjects and teachers for filtering
$unique_subjects = [];
$unique_teachers = [];
foreach ($allModules as $module) {
    $modules_by_type[$module['module_type']][] = $module;
    if ($module['subject'] && !in_array($module['subject'], $unique_subjects)) {
        $unique_subjects[] = $module['subject'];
    }
    if ($module['teacher_name'] && !in_array($module['teacher_name'], $unique_teachers)) {
        $unique_teachers[] = $module['teacher_name'];
    }
}
sort($unique_subjects);
sort($unique_teachers);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Learning Materials - CPNHS Portal</title>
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
    <link href="assets/theme-styles.css" rel="stylesheet">
    <link href="theme.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: var(--secondary-bg-light);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            padding: 20px 0;
            color: var(--primary-text);
        }

        .navbar {
            background: var(--primary-bg) !important;
            backdrop-filter: blur(10px);
        }

        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            color: var(--navbar-text) !important;
        }

        .nav-link {
            color: var(--navbar-text) !important;
        }

        .nav-link:hover, .nav-link.active {
            opacity: 0.8;
        }

        .container-main {
            margin-top: 30px;
            margin-bottom: 30px;
        }

        .section-title {
            color: var(--primary-text);
            font-weight: 700;
            margin-bottom: 25px;
        }

        .module-type-badge {
            display: inline-block;
            padding: 8px 14px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .type-lesson-material {
            background-color: #e7f3ff;
            color: #0066cc;
        }

        .type-assignment {
            background-color: #fff3e0;
            color: #ff8c00;
        }

        .type-grade {
            background-color: #f3e5f5;
            color: #9c27b0;
        }

        .type-announcement {
            background-color: #e8f5e9;
            color: #4caf50;
        }

        .module-card {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            border-left: 5px solid var(--accent-color-light);
            transition: transform 0.3s, box-shadow 0.3s;
            cursor: pointer;
            color: var(--primary-text);
            box-shadow: var(--card-shadow);
        }

        .module-card:hover {
            transform: translateX(5px);
            box-shadow: 0 10px 25px var(--shadow-color-dark);
        }

        .type-section {
            margin-bottom: 40px;
        }

        .type-header {
            background: white;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            color: white;
            font-weight: 600;
        }

        .type-header.lesson-section {
            background: linear-gradient(135deg, #0066cc 0%, #0080ff 100%);
        }

        .type-header.assignment-section {
            background: linear-gradient(135deg, #ff8c00 0%, #ffb347 100%);
        }

        .type-header.grade-section {
            background: linear-gradient(135deg, #9c27b0 0%, #e91e63 100%);
        }

        .type-header.announcement-section {
            background: linear-gradient(135deg, #4caf50 0%, #66bb6a 100%);
        }

        .info-card {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: var(--card-shadow);
            color: var(--primary-text);
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--primary-text-light);
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        .filter-section {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: var(--card-shadow);
        }

        .filter-section h5 {
            margin-bottom: 20px;
            color: var(--primary-text);
            font-weight: 600;
        }

        .filter-group {
            margin-bottom: 15px;
        }

        .filter-group label {
            font-weight: 500;
            color: var(--primary-text);
            margin-bottom: 8px;
            display: block;
        }

        .filter-group select, .filter-group input {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            font-size: 0.95rem;
            background: var(--input-bg);
            color: var(--input-text);
        }

        .filter-group select:focus, .filter-group input:focus {
            outline: none;
            border-color: var(--accent-color-light);
            box-shadow: 0 0 0 3px rgba(123, 163, 232, 0.1);
        }

        .filter-btn-group {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .filter-btn-group button {
            flex: 1;
            padding: 10px 16px;
            border: none;
            border-radius: 6px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-apply-filter {
            background: var(--accent-color);
            color: white;
        }

        .btn-apply-filter:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px var(--shadow-color-dark);
        }

        .btn-clear-filter {
            background: var(--secondary-bg);
            color: var(--primary-text);
        }

        .btn-clear-filter:hover {
            background: var(--secondary-bg-light);
        }

        .module-card[data-hidden="true"] {
            display: none;
        }

        .no-results {
            grid-column: 1 / -1;
            text-align: center;
            padding: 40px 20px;
            color: var(--primary-text-light);
        }

        .text-muted {
            color: var(--primary-text-light) !important;
        }

        .text-secondary {
            color: var(--primary-text-light) !important;
        }

        .download-box {
            background: var(--secondary-bg-light);
            border-left-color: var(--accent-color-light);
        }

        .btn-primary {
            background: var(--accent-color) !important;
            border-color: var(--accent-color) !important;
        }

        .btn-primary:hover {
            background: var(--accent-color-light) !important;
            border-color: var(--accent-color-light) !important;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="student_home.html">
                <i class="fas fa-book-open me-2"></i>CPNHS Portal
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="student_home.html">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="student_modules.php">Materials</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" onclick="logout(); return false;">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid container-main">
        <div class="container" style="max-width: 1000px;">
            <!-- Header -->
            <div class="row mb-4">
                <div class="col-md-12">
                    <h1 class="section-title">
                        <i class="fas fa-book me-2"></i>Learning Materials & Resources
                    </h1>
                </div>
            </div>

            <!-- Student Info -->
            <div class="info-card">
                <div class="row">
                    <div class="col-md-6">
                        <p class="mb-0"><strong>Name:</strong> <?php echo htmlspecialchars($student['name']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <p class="mb-0"><strong>Section:</strong> <?php echo htmlspecialchars($student['section_name'] ?? 'Not assigned'); ?></p>
                    </div>
                </div>
            </div>

            <!-- Filter Section -->
            <div class="filter-section">
                <h5><i class="fas fa-filter me-2"></i>Filter Materials</h5>
                <div class="row">
                    <div class="col-md-4">
                        <div class="filter-group">
                            <label for="filterSubject">Subject</label>
                            <select id="filterSubject">
                                <option value="">All Subjects</option>
                                <?php foreach ($unique_subjects as $subject): ?>
                                    <option value="<?php echo htmlspecialchars($subject); ?>"><?php echo htmlspecialchars($subject); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="filter-group">
                            <label for="filterTeacher">Teacher</label>
                            <select id="filterTeacher">
                                <option value="">All Teachers</option>
                                <?php foreach ($unique_teachers as $teacher): ?>
                                    <option value="<?php echo htmlspecialchars($teacher); ?>"><?php echo htmlspecialchars($teacher); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="filter-group">
                            <label for="filterDate">Date From</label>
                            <input type="date" id="filterDate">
                        </div>
                    </div>
                </div>
                <div class="filter-btn-group">
                    <button class="btn-apply-filter" onclick="applyFilters()"><i class="fas fa-search me-2"></i>Apply Filters</button>
                    <button class="btn-clear-filter" onclick="clearFilters()"><i class="fas fa-redo me-2"></i>Clear Filters</button>
                </div>
            </div>

            <!-- Lesson Materials -->
            <div class="type-section">
                <div class="type-header lesson-section">
                    <i class="fas fa-book me-2"></i>Lesson Materials (<?php echo count($modules_by_type['Lesson Material']); ?>)
                </div>
                <?php if (empty($modules_by_type['Lesson Material'])): ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>No lesson materials available yet</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($modules_by_type['Lesson Material'] as $module): ?>
                        <div class="module-card" data-subject="<?php echo htmlspecialchars($module['subject'] ?? ''); ?>" data-teacher="<?php echo htmlspecialchars($module['teacher_name'] ?? ''); ?>" data-date="<?php echo htmlspecialchars($module['upload_date']); ?>">
                            <div class="row align-items-start">
                                <div class="col-md-10">
                                    <h5 class="mb-2"><?php echo htmlspecialchars($module['module_name']); ?></h5>
                                    <p class="text-muted mb-2">
                                        <i class="fas fa-chalkboard-user me-1"></i>
                                        <strong><?php echo htmlspecialchars($module['teacher_name'] ?? 'Unknown'); ?></strong>
                                    </p>
                                    <?php if ($module['subject']): ?>
                                        <p class="text-muted mb-2">
                                            <i class="fas fa-book-bookmark me-1"></i><?php echo htmlspecialchars($module['subject']); ?>
                                        </p>
                                    <?php endif; ?>
                                    <?php if ($module['description']): ?>
                                        <p class="mb-0 text-secondary"><?php echo htmlspecialchars($module['description']); ?></p>
                                    <?php endif; ?>
                                    <?php if ($module['file_path']): ?>
                                        <div style="margin-top: 15px; padding: 12px; background: var(--secondary-bg-light); border-radius: 8px; border-left: 4px solid var(--accent-color-light);" class="download-box">
                                            <a href="<?php echo htmlspecialchars($module['file_path']); ?>" download class="btn btn-sm btn-primary">
                                                <i class="fas fa-download me-1"></i>Download
                                            </a>
                                            <small class="text-muted d-block mt-2">📁 <?php echo htmlspecialchars(basename($module['file_path'])); ?> • <?php echo number_format($module['file_size'] / 1024, 2); ?> KB</small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-2 text-end">
                                    <small class="text-muted">
                                        <i class="fas fa-calendar me-1"></i>
                                        <?php echo date('M d', strtotime($module['upload_date'])); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Assignments -->
            <div class="type-section">
                <div class="type-header assignment-section">
                    <i class="fas fa-tasks me-2"></i>Assignments (<?php echo count($modules_by_type['Assignment']); ?>)
                </div>
                <?php if (empty($modules_by_type['Assignment'])): ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>No assignments yet</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($modules_by_type['Assignment'] as $module): ?>
                        <div class="module-card" data-subject="<?php echo htmlspecialchars($module['subject'] ?? ''); ?>" data-teacher="<?php echo htmlspecialchars($module['teacher_name'] ?? ''); ?>" data-date="<?php echo htmlspecialchars($module['upload_date']); ?>">
                            <div class="row align-items-start">
                                <div class="col-md-10">
                                    <h5 class="mb-2"><?php echo htmlspecialchars($module['module_name']); ?></h5>
                                    <p class="text-muted mb-2">
                                        <i class="fas fa-chalkboard-user me-1"></i>
                                        <strong><?php echo htmlspecialchars($module['teacher_name'] ?? 'Unknown'); ?></strong>
                                    </p>
                                    <?php if ($module['subject']): ?>
                                        <p class="text-muted mb-2">
                                            <i class="fas fa-book-bookmark me-1"></i><?php echo htmlspecialchars($module['subject']); ?>
                                        </p>
                                    <?php endif; ?>
                                    <?php if ($module['description']): ?>
                                        <p class="mb-0 text-secondary"><?php echo htmlspecialchars($module['description']); ?></p>
                                    <?php endif; ?>
                                    <?php if ($module['file_path']): ?>
                                        <div style="margin-top: 15px; padding: 12px; background: var(--secondary-bg-light); border-radius: 8px; border-left: 4px solid var(--accent-color-light);" class="download-box">
                                            <a href="<?php echo htmlspecialchars($module['file_path']); ?>" download class="btn btn-sm btn-primary">
                                                <i class="fas fa-download me-1"></i>Download
                                            </a>
                                            <small class="text-muted d-block mt-2">📁 <?php echo htmlspecialchars(basename($module['file_path'])); ?> • <?php echo number_format($module['file_size'] / 1024, 2); ?> KB</small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-2 text-end">
                                    <small class="text-muted">
                                        <i class="fas fa-calendar me-1"></i>
                                        <?php echo date('M d', strtotime($module['upload_date'])); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Grades -->
            <div class="type-section">
                <div class="type-header grade-section">
                    <i class="fas fa-chart-bar me-2"></i>Grade Sheets (<?php echo count($modules_by_type['Grade']); ?>)
                </div>
                <?php if (empty($modules_by_type['Grade'])): ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>No grade sheets available</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($modules_by_type['Grade'] as $module): ?>
                        <div class="module-card" data-subject="<?php echo htmlspecialchars($module['subject'] ?? ''); ?>" data-teacher="<?php echo htmlspecialchars($module['teacher_name'] ?? ''); ?>" data-date="<?php echo htmlspecialchars($module['upload_date']); ?>">
                            <div class="row align-items-start">
                                <div class="col-md-10">
                                    <h5 class="mb-2"><?php echo htmlspecialchars($module['module_name']); ?></h5>
                                    <p class="text-muted mb-2">
                                        <i class="fas fa-chalkboard-user me-1"></i>
                                        <strong><?php echo htmlspecialchars($module['teacher_name'] ?? 'Unknown'); ?></strong>
                                    </p>
                                    <?php if ($module['subject']): ?>
                                        <p class="text-muted mb-2">
                                            <i class="fas fa-book-bookmark me-1"></i><?php echo htmlspecialchars($module['subject']); ?>
                                        </p>
                                    <?php endif; ?>
                                    <?php if ($module['description']): ?>
                                        <p class="mb-0 text-secondary"><?php echo htmlspecialchars($module['description']); ?></p>
                                    <?php endif; ?>
                                    <?php if ($module['file_path']): ?>
                                        <div style="margin-top: 15px; padding: 12px; background: var(--secondary-bg-light); border-radius: 8px; border-left: 4px solid var(--accent-color-light);" class="download-box">
                                            <a href="<?php echo htmlspecialchars($module['file_path']); ?>" download class="btn btn-sm btn-primary">
                                                <i class="fas fa-download me-1"></i>Download
                                            </a>
                                            <small class="text-muted d-block mt-2">📁 <?php echo htmlspecialchars(basename($module['file_path'])); ?> • <?php echo number_format($module['file_size'] / 1024, 2); ?> KB</small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-2 text-end">
                                    <small class="text-muted">
                                        <i class="fas fa-calendar me-1"></i>
                                        <?php echo date('M d', strtotime($module['upload_date'])); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Announcements -->
            <div class="type-section">
                <div class="type-header announcement-section">
                    <i class="fas fa-bullhorn me-2"></i>Announcements (<?php echo count($modules_by_type['Announcement']); ?>)
                </div>
                <?php if (empty($modules_by_type['Announcement'])): ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>No announcements</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($modules_by_type['Announcement'] as $module): ?>
                        <div class="module-card" data-subject="<?php echo htmlspecialchars($module['subject'] ?? ''); ?>" data-teacher="<?php echo htmlspecialchars($module['teacher_name'] ?? ''); ?>" data-date="<?php echo htmlspecialchars($module['upload_date']); ?>">
                            <div class="row align-items-start">
                                <div class="col-md-10">
                                    <h5 class="mb-2"><?php echo htmlspecialchars($module['module_name']); ?></h5>
                                    <p class="text-muted mb-2">
                                        <i class="fas fa-chalkboard-user me-1"></i>
                                        <strong><?php echo htmlspecialchars($module['teacher_name'] ?? 'Unknown'); ?></strong>
                                    </p>
                                    <?php if ($module['description']): ?>
                                        <p class="mb-0 text-secondary"><?php echo htmlspecialchars($module['description']); ?></p>
                                    <?php endif; ?>
                                    <?php if ($module['file_path']): ?>
                                        <div style="margin-top: 15px; padding: 12px; background: var(--secondary-bg-light); border-radius: 8px; border-left: 4px solid var(--accent-color-light);" class="download-box">
                                            <a href="<?php echo htmlspecialchars($module['file_path']); ?>" download class="btn btn-sm btn-primary">
                                                <i class="fas fa-download me-1"></i>Download
                                            </a>
                                            <small class="text-muted d-block mt-2">📁 <?php echo htmlspecialchars(basename($module['file_path'])); ?> • <?php echo number_format($module['file_size'] / 1024, 2); ?> KB</small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-2 text-end">
                                    <small class="text-muted">
                                        <i class="fas fa-calendar me-1"></i>
                                        <?php echo date('M d', strtotime($module['upload_date'])); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function applyFilters() {
            const subject = document.getElementById('filterSubject').value.toLowerCase();
            const teacher = document.getElementById('filterTeacher').value.toLowerCase();
            const dateFrom = document.getElementById('filterDate').value;
            
            const cards = document.querySelectorAll('.module-card');
            let visibleCount = 0;
            
            cards.forEach(card => {
                let matches = true;
                
                // Filter by subject
                if (subject) {
                    const cardSubject = card.getAttribute('data-subject').toLowerCase();
                    if (!cardSubject.includes(subject)) {
                        matches = false;
                    }
                }
                
                // Filter by teacher
                if (teacher) {
                    const cardTeacher = card.getAttribute('data-teacher').toLowerCase();
                    if (!cardTeacher.includes(teacher)) {
                        matches = false;
                    }
                }
                
                // Filter by date
                if (dateFrom) {
                    const cardDate = card.getAttribute('data-date').split(' ')[0]; // Get just the date part
                    if (cardDate < dateFrom) {
                        matches = false;
                    }
                }
                
                if (matches) {
                    card.setAttribute('data-hidden', 'false');
                    card.style.display = '';
                    visibleCount++;
                } else {
                    card.setAttribute('data-hidden', 'true');
                    card.style.display = 'none';
                }
            });
            
            // Show message if no results
            if (visibleCount === 0) {
                showNoResults();
            } else {
                hideNoResults();
            }
        }
        
        function clearFilters() {
            document.getElementById('filterSubject').value = '';
            document.getElementById('filterTeacher').value = '';
            document.getElementById('filterDate').value = '';
            
            const cards = document.querySelectorAll('.module-card');
            cards.forEach(card => {
                card.setAttribute('data-hidden', 'false');
                card.style.display = '';
            });
            
            hideNoResults();
        }
        
        function showNoResults() {
            let noResultsMsg = document.getElementById('filterNoResults');
            if (!noResultsMsg) {
                noResultsMsg = document.createElement('div');
                noResultsMsg.id = 'filterNoResults';
                noResultsMsg.className = 'alert alert-info mt-4';
                noResultsMsg.innerHTML = '<i class="fas fa-search me-2"></i>No materials match the selected filters.';
                document.querySelector('.container').appendChild(noResultsMsg);
            }
        }
        
        function hideNoResults() {
            const noResultsMsg = document.getElementById('filterNoResults');
            if (noResultsMsg) {
                noResultsMsg.remove();
            }
        }
        
        // Allow filtering when pressing Enter in the date field
        document.getElementById('filterDate').addEventListener('keypress', (e) => {
            if (e.key === 'Enter') applyFilters();
        });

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

        // Theme toggle functionality
        (function() {
            const THEME_KEY = 'cpnhs_theme_preference';
            const DARK_THEME = 'dark';
            const LIGHT_THEME = 'light';

            window.toggleTheme = function() {
                const html = document.documentElement;
                const body = document.body;
                const currentTheme = html.getAttribute('data-theme') || LIGHT_THEME;
                const newTheme = currentTheme === LIGHT_THEME ? DARK_THEME : LIGHT_THEME;
                
                html.setAttribute('data-theme', newTheme);
                body.setAttribute('data-theme', newTheme);
                localStorage.setItem(THEME_KEY, newTheme);
            };

            window.getCurrentTheme = function() {
                return localStorage.getItem(THEME_KEY) || LIGHT_THEME;
            };
        })();
    </script>
</body>
</html>
