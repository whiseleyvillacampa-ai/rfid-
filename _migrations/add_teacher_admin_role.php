<?php
/**
 * Migration script to add admin role to teachers table
 * This script adds the is_admin column if it doesn't exist
 */

require 'db.php';

try {
    // Check if column already exists
    $stmt = $conn->query("SHOW COLUMNS FROM teachers LIKE 'is_admin'");
    $column_exists = $stmt->rowCount() > 0;
    
    if (!$column_exists) {
        // Add the is_admin column to teachers table
        $conn->exec("ALTER TABLE teachers ADD COLUMN is_admin INT DEFAULT 0 AFTER password");
        echo "✓ Successfully added 'is_admin' column to teachers table<br>";
    } else {
        echo "✓ 'is_admin' column already exists<br>";
    }
    
    echo "<h3>Teachers with admin role access:</h3>";
    $stmt = $conn->query("SELECT teacher_id, name, is_admin FROM teachers WHERE is_admin = 1");
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($admins) > 0) {
        echo "<ul>";
        foreach ($admins as $admin) {
            echo "<li>{$admin['name']} (ID: {$admin['teacher_id']})</li>";
        }
        echo "</ul>";
    } else {
        echo "<p>No teachers with admin role yet.</p>";
    }
    
    echo "<hr>";
    echo "<h3>To add admin role to a teacher:</h3>";
    echo "<pre>UPDATE teachers SET is_admin = 1 WHERE teacher_id = 'T001';</pre>";
    echo "<hr>";
    echo "<p><a href='admin_panel.php'>Back to Admin Panel</a></p>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
