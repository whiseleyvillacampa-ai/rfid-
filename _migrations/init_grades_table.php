<?php
require 'db.php';

try {
    // Create grades and notes table
    $sql = "CREATE TABLE IF NOT EXISTS grades_notes (
        id INT PRIMARY KEY AUTO_INCREMENT,
        teacher_id VARCHAR(50) NOT NULL,
        student_id VARCHAR(50) NOT NULL,
        subject VARCHAR(100) NOT NULL,
        grade DECIMAL(5,2) DEFAULT NULL,
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (teacher_id) REFERENCES teachers(teacher_id) ON DELETE CASCADE,
        FOREIGN KEY (student_id) REFERENCES users(student_id) ON DELETE CASCADE,
        UNIQUE KEY unique_entry (teacher_id, student_id, subject)
    )";
    
    $conn->exec($sql);
    $success = true;
    $message = "✓ Grades and notes table created successfully!";
} catch (Exception $e) {
    $success = false;
    $message = "Error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Initialize Grades System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body style="background: linear-gradient(135deg, #063f54 0%, #0ca9c0 50%, #1fdbe4 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center;">
    <div style="background: white; border-radius: 15px; padding: 40px; box-shadow: 0 10px 40px rgba(0,0,0,0.2); max-width: 500px; text-align: center;">
        <?php if ($success): ?>
            <div style="font-size: 3rem; color: #28a745; margin-bottom: 20px;">
                <i class="fas fa-check-circle"></i>
            </div>
            <h2 style="color: #333; margin-bottom: 10px;">Success!</h2>
            <p style="color: #666; margin-bottom: 30px;"><?php echo $message; ?></p>
            <p style="color: #999; margin-bottom: 20px; font-size: 0.9rem;">The system is now ready to manage grades and notes for each teacher's subjects.</p>
            <a href="teacher_home.html" class="btn btn-primary" style="background: linear-gradient(135deg, #063f54 0%, #0ca9c0 50%, #1fdbe4 100%); border: none; padding: 12px 30px;">
                <i class="fas fa-home me-2"></i>Go to Teacher Home
            </a>
        <?php else: ?>
            <div style="font-size: 3rem; color: #dc3545; margin-bottom: 20px;">
                <i class="fas fa-exclamation-circle"></i>
            </div>
            <h2 style="color: #333; margin-bottom: 10px;">Error!</h2>
            <p style="color: #dc3545; margin-bottom: 30px;"><?php echo $message; ?></p>
            <a href="javascript:history.back()" class="btn btn-danger">
                <i class="fas fa-arrow-left me-2"></i>Go Back
            </a>
        <?php endif; ?>
    </div>
</body>
</html>
