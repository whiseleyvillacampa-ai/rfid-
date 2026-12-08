<?php
/**
 * Migration script to add section_subject_teachers table
 * Allows advisors to assign subject teachers to their sections
 */

require 'db.php';

try {
    // Check if table already exists
    $stmt = $conn->query("SHOW TABLES LIKE 'section_subject_teachers'");
    $table_exists = $stmt->rowCount() > 0;
    
    if (!$table_exists) {
        // Create the section_subject_teachers table
        $conn->exec("
            CREATE TABLE section_subject_teachers (
                id INT AUTO_INCREMENT PRIMARY KEY,
                section VARCHAR(50) NOT NULL,
                subject VARCHAR(100) NOT NULL,
                teacher_id VARCHAR(20) NOT NULL,
                assigned_by VARCHAR(20),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY unique_section_subject (section, subject),
                FOREIGN KEY (teacher_id) REFERENCES teachers(teacher_id) ON DELETE SET NULL,
                FOREIGN KEY (assigned_by) REFERENCES teachers(teacher_id) ON DELETE SET NULL,
                INDEX (section),
                INDEX (subject),
                INDEX (teacher_id)
            )
        ");
        echo "✓ Successfully created 'section_subject_teachers' table<br>";
    } else {
        echo "✓ 'section_subject_teachers' table already exists<br>";
    }
    
    echo "<h3>Setup Complete!</h3>";
    echo "<p>Advisor teachers can now assign subject teachers to their sections.</p>";
    echo "<hr>";
    echo "<p><a href='teacher_home.html'>Back to Teacher Home</a></p>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
