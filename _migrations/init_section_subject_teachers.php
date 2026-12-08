<?php
/**
 * Initialize section_subject_teachers table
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
                teacher_id VARCHAR(50) NOT NULL,
                assigned_by VARCHAR(50),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY unique_section_subject (section, subject),
                INDEX (section),
                INDEX (subject),
                INDEX (teacher_id)
            )
        ");
        echo "✓ Successfully created 'section_subject_teachers' table\n";
    } else {
        echo "✓ 'section_subject_teachers' table already exists\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
