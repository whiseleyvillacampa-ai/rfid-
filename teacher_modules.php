<?php
session_start();
require 'db.php';
require 'security_helpers.php';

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
    // Redirect to login if no teacher_id found
    header("Location: unified_login.html");
    exit();
}

// Get teacher info
$stmt = $conn->prepare("SELECT * FROM teachers WHERE teacher_id = ?");
$stmt->execute([$teacher_id]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);

// Get all modules shared by all teachers
$stmt = $conn->prepare("
    SELECT tm.*, t.name as teacher_name, t.subject 
    FROM teacher_modules tm
    LEFT JOIN teachers t ON tm.teacher_id = t.teacher_id
    ORDER BY tm.upload_date DESC
");
$stmt->execute();
$allModules = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get modules by current teacher
$myModules = array_filter($allModules, function($m) use ($teacher_id) {
    return $m['teacher_id'] === $teacher_id;
});

// Handle module upload/creation with file
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_module') {
    // SECURITY: Validate CSRF token
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!validateCSRFToken($csrf_token)) {
        http_response_code(403);
        echo "CSRF token validation failed";
        exit;
    }
    
    $module_name = trim($_POST['module_name']);
    $module_type = $_POST['module_type'];
    $subject = trim($_POST['subject']);
    $description = trim($_POST['description']);
    $is_visible = isset($_POST['is_visible']) ? 1 : 0;
    $item_type = $_POST['item_type'] ?? 'module';
    
    $file_path = null;
    $file_size = null;
    
    // Handle file upload
    if (isset($_FILES['module_file']) && $_FILES['module_file']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['module_file'];
        
        // Validate file
        $allowed_types = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'text/plain', 'image/jpeg', 'image/png', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
        $max_size = 50 * 1024 * 1024; // 50MB
        
        if (!in_array($file['type'], $allowed_types)) {
            $error_msg = "Invalid file type. Allowed: PDF, DOC, DOCX, TXT, image, XLS, XLSX";
        } elseif ($file['size'] > $max_size) {
            $error_msg = "File is too large. Maximum size: 50MB";
        } else {
            // Create unique filename
            $upload_dir = __DIR__ . '/uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            } else {
                // Ensure directory is writable
                if (!is_writable($upload_dir)) {
                    chmod($upload_dir, 0777);
                }
            }
            
            $file_ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $unique_filename = $teacher_id . '_' . time() . '_' . uniqid() . '.' . $file_ext;
            $file_path_full = $upload_dir . $unique_filename;
            
            if (move_uploaded_file($file['tmp_name'], $file_path_full)) {
                $file_path = 'uploads/' . $unique_filename;
                $file_size = $file['size'];
            } else {
                $error_msg = "Error uploading file. Please try again.";
            }
        }
    }
    
    if (!empty($module_name) && !empty($module_type) && !isset($error_msg)) {
        try {
            $stmt = $conn->prepare("
                INSERT INTO teacher_modules (teacher_id, module_type, module_name, subject, description, file_path, file_size, is_visible, item_type, upload_date)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$teacher_id, $module_type, $module_name, $subject, $description, $file_path, $file_size, $is_visible, $item_type]);
            $success_msg = "Item added successfully!";
            // Refresh modules
            header("Location: teacher_modules.php?teacher_id=" . urlencode($teacher_id));
            exit();
        } catch (Exception $e) {
            $error_msg = "Error adding item: " . $e->getMessage();
        }
    } else {
        $error_msg = "Please fill in required fields";
    }
}

// Handle visibility toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_visibility') {
    // SECURITY: Validate CSRF token
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!validateCSRFToken($csrf_token)) {
        http_response_code(403);
        echo "CSRF token validation failed";
        exit;
    }
    
    $module_id = $_POST['module_id'];
    $current_visibility = $_POST['current_visibility'];
    try {
        $new_visibility = $current_visibility ? 0 : 1;
        $stmt = $conn->prepare("UPDATE teacher_modules SET is_visible = ? WHERE id = ? AND teacher_id = ?");
        $stmt->execute([$new_visibility, $module_id, $teacher_id]);
        header("Location: teacher_modules.php?teacher_id=" . urlencode($teacher_id));
        exit();
    } catch (Exception $e) {
        $error_msg = "Error updating visibility";
    }
}

// Handle module deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_module') {
    // SECURITY: Validate CSRF token
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!validateCSRFToken($csrf_token)) {
        http_response_code(403);
        echo "CSRF token validation failed";
        exit;
    }
    
    $module_id = $_POST['module_id'];
    try {
        $stmt = $conn->prepare("DELETE FROM teacher_modules WHERE id = ? AND teacher_id = ?");
        $stmt->execute([$module_id, $teacher_id]);
        $success_msg = "Module deleted!";
        header("Location: teacher_modules.php");
        exit();
    } catch (Exception $e) {
        $error_msg = "Error deleting module";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shared Modules - CPNHS Portal</title>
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
    <script src="theme.js"></script>
    <style>
        body {
            background: var(--secondary-bg-light);
            min-height: 100vh;
            padding: 20px 0;
            color: var(--primary-text);
        }
        .navbar {
            background: linear-gradient(135deg, #6AA1E2 0%, #7EAEF2 100%) !important;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.3);
        }
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            color: white !important;
        }
        .nav-link {
            color: white !important;
        }
        .container-main {
            margin-top: 30px;
            margin-bottom: 30px;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.3);
        }
        .module-type-badge {
            display: inline-block;
            padding: 8px 14px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-right: 8px;
        }
        .type-lesson {
            background-color: #cce5ff;
            color: #004499;
        }
        .type-assignment {
            background-color: #ffe8cc;
            color: #cc6600;
        }
        .type-grade {
            background-color: #f0d9f5;
            color: #6b00a8;
        }
        .type-announcement {
            background-color: #d4f1d4;
            color: #2d7a2d;
        }
        .module-card {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            border-left: 5px solid var(--accent-color);
            border: 1px solid var(--border-color);
            color: var(--primary-text);
            
        }
        .module-card.my-module {
            border-left-color: var(--accent-color);
            border-left: 5px solid var(--accent-color);
            background: var(--card-bg);
            color: var(--primary-text);
        }
        .btn-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0;
        }
        .section-title {
            color: var(--primary-text);
            font-weight: 700;
            margin-bottom: 30px;
        }
        .form-card {
            background: var(--card-bg);
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            color: var(--primary-text);
            
            border: 1px solid var(--border-color);
        }
        .form-label {
            font-weight: 600;
            color: var(--primary-text);
            margin-bottom: 8px;
        }
        }
        .form-control, .form-select {
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 12px;
            transition: border-color 0.3s;
            background: var(--input-bg);
            color: var(--input-text);
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 0.2rem rgba(106, 161, 226, 0.25);
            background: var(--input-bg);
            color: var(--input-text);
        }
        .btn-primary-custom {
            background: linear-gradient(135deg, #6AA1E2 0%, #7EAEF2 100%);
            border: none;
            color: white;
            font-weight: 600;
            padding: 12px 30px;
            border-radius: 8px;
            transition: transform 0.2s;
        }
        .btn-primary-custom:hover {
            transform: translateY(-2px);
            color: white;
            box-shadow: 0 8px 15px rgba(106, 161, 226, 0.3);
        }
        .alert-custom {
            background: var(--card-bg);
            border-left: 5px solid var(--accent-color);
            border-radius: 8px;
            margin-bottom: 20px;
            color: var(--primary-text);
        }
        .stats-container {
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
            
            border: 1px solid var(--border-color);
            color: var(--primary-text);
        }
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--accent-color);
        }
        .stat-label {
            color: var(--primary-text-light);
            font-size: 0.9rem;
            margin-top: 8px;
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
                        <a class="nav-link active" href="teacher_modules.php">Modules</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" onclick="logout(); return false;">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid container-main">
        <div class="container" style="max-width: 1200px;">
            <!-- Header -->
            <div class="row mb-4">
                <div class="col-md-12">
                    <h1 class="section-title">
                        <i class="fas fa-book me-2"></i>Shared Modules & Resources
                    </h1>
                    <p class="text-white mb-0">
                        <small>Welcome, <?php echo htmlspecialchars($teacher['name']); ?> (<?php echo $teacher['role']; ?>)</small>
                    </p>
                </div>
            </div>

            <!-- Stats -->
            <div class="stats-container">
                <div class="stat-box">
                    <div class="stat-number"><?php echo count($myModules); ?></div>
                    <div class="stat-label">My Modules</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?php echo count($allModules); ?></div>
                    <div class="stat-label">Total Shared</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?php echo count(array_filter($allModules, fn($m) => $m['module_type'] === 'Lesson Material')); ?></div>
                    <div class="stat-label">Lesson Materials</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?php echo count(array_filter($allModules, fn($m) => $m['module_type'] === 'Assignment')); ?></div>
                    <div class="stat-label">Assignments</div>
                </div>
            </div>

            <!-- Success/Error Messages -->
            <?php if (isset($success_msg)): ?>
                <div class="alert alert-custom alert-success" role="alert">
                    <i class="fas fa-check-circle me-2"></i><?php echo $success_msg; ?>
                </div>
            <?php endif; ?>
            <?php if (isset($error_msg)): ?>
                <div class="alert alert-custom alert-danger" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_msg; ?>
                </div>
            <?php endif; ?>

            <!-- Add Module Form -->
            <div class="form-card">
                <h4 class="mb-4"><i class="fas fa-plus-circle me-2"></i>Add New Module/File</h4>
                <form method="POST" enctype="multipart/form-data">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="action" value="add_module">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="item_type">Type *</label>
                            <select class="form-select" id="item_type" name="item_type" required>
                                <option value="module">📚 Module (Course Material)</option>
                                <option value="file">📁 File (General Upload)</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="module_name">Name *</label>
                            <input type="text" class="form-control" id="module_name" name="module_name" 
                                   placeholder="e.g., Chapter 1: Introduction" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="module_type">Category *</label>
                            <select class="form-select" id="module_type" name="module_type" required>
                                <option value="">Select category...</option>
                                <option value="Lesson Material">Lesson Material</option>
                                <option value="Assignment">Assignment</option>
                                <option value="Grade">Grade Sheet</option>
                                <option value="Announcement">Announcement</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="subject">Subject (Optional)</label>
                            <input type="text" class="form-control" id="subject" name="subject" 
                                   value="<?php echo htmlspecialchars($teacher['subject'] ?? ''); ?>"
                                   placeholder="e.g., Programming, Mathematics">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="module_file">Upload File (Optional)</label>
                            <input type="file" class="form-control" id="module_file" name="module_file"
                                   accept=".pdf,.doc,.docx,.txt,.jpg,.jpeg,.png,.xls,.xlsx">
                            <small class="text-muted">Max 50MB. Allowed: PDF, DOC, DOCX, TXT, JPG, PNG, XLS, XLSX</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">&nbsp;</label>
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" id="is_visible" name="is_visible" checked>
                                <label class="form-check-label" for="is_visible">
                                    <i class="fas fa-eye me-2"></i>Visible to Students
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="description">Description (Optional)</label>
                        <textarea class="form-control" id="description" name="description" rows="3"
                                  placeholder="Brief description..."></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary-custom">
                        <i class="fas fa-upload me-2"></i>Add Item
                    </button>
                </form>
            </div>

            <!-- My Modules -->
            <div>
                <h4 class="section-title">My Modules (<?php echo count($myModules); ?>)</h4>
                
                <?php if (empty($myModules)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        You haven't shared any modules yet. Create one to get started!
                    </div>
                <?php else: ?>
                    <?php foreach ($myModules as $module): ?>
                        <div class="module-card my-module">
                            <div class="row align-items-start">
                                <div class="col-md-9">
                                    <div class="mb-2">
                                        <span class="module-type-badge type-<?php echo strtolower(str_replace(' ', '-', $module['module_type'])); ?>">
                                            <i class="fas fa-tag me-1"></i><?php echo $module['module_type']; ?>
                                        </span>
                                        <?php if ($module['item_type'] === 'file'): ?>
                                            <span style="display: inline-block; padding: 6px 12px; background: #e3f2fd; color: #1976d2; border-radius: 15px; font-weight: 600; font-size: 0.85rem; margin-left: 8px;">
                                                <i class="fas fa-file me-1"></i>File Upload
                                            </span>
                                        <?php endif; ?>
                                        <span style="display: inline-block; padding: 6px 12px; <?php echo $module['is_visible'] ? 'background: #e8f5e9; color: #388e3c;' : 'background: #ffebee; color: #d32f2f;'; ?> border-radius: 15px; font-weight: 600; font-size: 0.85rem; margin-left: 8px;">
                                            <i class="fas <?php echo $module['is_visible'] ? 'fa-eye' : 'fa-eye-slash'; ?> me-1"></i><?php echo $module['is_visible'] ? 'Visible' : 'Hidden'; ?>
                                        </span>
                                    </div>
                                    <h5 class="mb-2"><?php echo htmlspecialchars($module['module_name']); ?></h5>
                                    <?php if ($module['subject']): ?>
                                        <p class="text-muted mb-2">
                                            <i class="fas fa-book me-1"></i><?php echo htmlspecialchars($module['subject']); ?>
                                        </p>
                                    <?php endif; ?>
                                    <?php if ($module['description']): ?>
                                        <p class="mb-0 text-secondary"><?php echo htmlspecialchars($module['description']); ?></p>
                                    <?php endif; ?>
                                    <?php if ($module['file_path']): ?>
                                        <div class="mt-3 p-3" style="background: var(--hover-bg); border-radius: 8px; border-left: 4px solid var(--accent-color); color: var(--primary-text);">
                                            <a href="<?php echo htmlspecialchars($module['file_path']); ?>" download class="btn btn-sm btn-outline-primary me-2">
                                                <i class="fas fa-download me-1"></i>Download File
                                            </a>
                                            <small class="d-block mt-2" style="color: var(--primary-text-light);">
                                                Size: <?php echo number_format($module['file_size'] / 1024, 2); ?> KB
                                            </small>
                                        </div>
                                    <?php endif; ?>
                                    <small class="text-muted d-block mt-2">
                                        <i class="fas fa-calendar me-1"></i>
                                        <?php echo date('M d, Y H:i', strtotime($module['upload_date'])); ?>
                                    </small>
                                </div>
                                <div class="col-md-3 text-end">
                                    <form method="POST" style="display: inline; margin-bottom: 8px;">
                                        <?php echo csrfField(); ?>
                                        <input type="hidden" name="action" value="toggle_visibility">
                                        <input type="hidden" name="module_id" value="<?php echo $module['id']; ?>">
                                        <input type="hidden" name="current_visibility" value="<?php echo $module['is_visible']; ?>">
                                        <button type="submit" class="btn <?php echo $module['is_visible'] ? 'btn-outline-success' : 'btn-outline-danger'; ?> btn-sm">
                                            <i class="fas <?php echo $module['is_visible'] ? 'fa-eye' : 'fa-eye-slash'; ?> me-1"></i><?php echo $module['is_visible'] ? 'Hide' : 'Show'; ?>
                                        </button>
                                    </form>
                                    <form method="POST" style="display: inline;">
                                        <?php echo csrfField(); ?>
                                        <input type="hidden" name="action" value="delete_module">
                                        <input type="hidden" name="module_id" value="<?php echo $module['id']; ?>">
                                        <button type="submit" class="btn btn-danger btn-sm" 
                                                onclick="return confirm('Delete this item?')">
                                            <i class="fas fa-trash me-1"></i>Delete
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- All Modules -->
            <div style="margin-top: 50px;">
                <h4 class="section-title">All Shared Modules (<?php echo count($allModules); ?>)</h4>
                
                <?php if (empty($allModules)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        No modules have been shared yet.
                    </div>
                <?php else: ?>
                    <?php foreach ($allModules as $module): ?>
                        <div class="module-card">
                            <div class="row align-items-start">
                                <div class="col-md-9">
                                    <div class="mb-2">
                                        <span class="module-type-badge type-<?php echo strtolower(str_replace(' ', '-', $module['module_type'])); ?>">
                                            <i class="fas fa-tag me-1"></i><?php echo $module['module_type']; ?>
                                        </span>
                                    </div>
                                    <h5 class="mb-2"><?php echo htmlspecialchars($module['module_name']); ?></h5>
                                    <p class="text-muted mb-2">
                                        <i class="fas fa-chalkboard-user me-1"></i>
                                        <strong><?php echo htmlspecialchars($module['teacher_name'] ?? 'Unknown'); ?></strong>
                                    </p>
                                    <?php if ($module['subject']): ?>
                                        <p class="text-muted mb-2">
                                            <i class="fas fa-book me-1"></i><?php echo htmlspecialchars($module['subject']); ?>
                                        </p>
                                    <?php endif; ?>
                                    <?php if ($module['description']): ?>
                                        <p class="mb-0 text-secondary"><?php echo htmlspecialchars($module['description']); ?></p>
                                    <?php endif; ?>
                                    <?php if ($module['file_path']): ?>
                                        <div class="mt-3 p-3" style="background: var(--hover-bg); border-radius: 8px; border-left: 4px solid var(--accent-color); color: var(--primary-text);">
                                            <a href="<?php echo htmlspecialchars($module['file_path']); ?>" download class="btn btn-sm btn-outline-primary me-2">
                                                <i class="fas fa-download me-1"></i>Download File
                                            </a>
                                            <small class="d-block mt-2" style="color: var(--primary-text-light);">
                                                Size: <?php echo number_format($module['file_size'] / 1024, 2); ?> KB
                                            </small>
                                        </div>
                                    <?php endif; ?>
                                    <small class="text-muted d-block mt-2">
                                        <i class="fas fa-calendar me-1"></i>
                                        <?php echo date('M d, Y H:i', strtotime($module['upload_date'])); ?>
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
</body>
</html>
