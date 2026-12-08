<?php
/**
 * Migration: Create teacher_modules table
 * This table stores teacher-uploaded modules, files, and resources
 */

require_once __DIR__ . '/../db.php';

try {
    $sql = "
    CREATE TABLE IF NOT EXISTS teacher_modules (
        id INT PRIMARY KEY AUTO_INCREMENT,
        teacher_id VARCHAR(50),
        module_type VARCHAR(100),
        module_name VARCHAR(255),
        subject VARCHAR(100),
        description LONGTEXT,
        file_path VARCHAR(500),
        file_size INT,
        is_visible TINYINT(1) DEFAULT 1,
        item_type VARCHAR(50),
        upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (teacher_id) REFERENCES teachers(teacher_id)
    )
    ";
    
    $conn->exec($sql);
    echo "SUCCESS: teacher_modules table created!";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
?>
