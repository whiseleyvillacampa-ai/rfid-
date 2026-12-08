<?php
/**
 * Migration script to add advisor role to teachers table
 * This script adds the advisor_section column if it doesn't exist
 */

require 'db.php';

try {
    // Check if column already exists
    $stmt = $conn->query("SHOW COLUMNS FROM teachers LIKE 'advisor_section'");
    $column_exists = $stmt->rowCount() > 0;
    
    if (!$column_exists) {
        // Add the advisor_section column to teachers table
        $conn->exec("ALTER TABLE teachers ADD COLUMN advisor_section VARCHAR(50) DEFAULT NULL AFTER is_admin");
        echo "✓ Successfully added 'advisor_section' column to teachers table<br>";
    } else {
        echo "✓ 'advisor_section' column already exists<br>";
    }
    
    echo "<h3>Teachers with advisor roles:</h3>";
    $stmt = $conn->query("SELECT teacher_id, name, advisor_section FROM teachers WHERE advisor_section IS NOT NULL ORDER BY advisor_section");
    $advisors = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($advisors) > 0) {
        echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
        echo "<tr style='background: #ddd;'><th>Teacher ID</th><th>Name</th><th>Advisor Section</th></tr>";
        foreach ($advisors as $advisor) {
            echo "<tr>";
            echo "<td>{$advisor['teacher_id']}</td>";
            echo "<td>{$advisor['name']}</td>";
            echo "<td><strong>" . strtoupper($advisor['advisor_section']) . "</strong></td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No teachers with advisor role yet.</p>";
    }
    
    echo "<hr>";
    echo "<h3>Available Sections:</h3>";
    echo "<ul>";
    $sections = ['serenity', 'sagacity', 'simplicity', 'solidarity', 'sincerity', 'sublimity', 'serendipity'];
    foreach ($sections as $section) {
        echo "<li>" . ucfirst($section) . "</li>";
    }
    echo "</ul>";
    
    echo "<hr>";
    echo "<h3>To add advisor role to a teacher:</h3>";
    echo "<pre>UPDATE teachers SET advisor_section = 'section_name' WHERE teacher_id = 'T001';</pre>";
    echo "<p>Where section_name is one of: " . implode(', ', $sections) . "</p>";
    echo "<hr>";
    echo "<p><a href='admin_panel.php?action=teachers'>Back to Teachers Management</a></p>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
