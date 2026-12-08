<?php
/**
 * Database Migration: Rename 'users' table to 'student'
 * This script renames the users table to student in the school_portal database
 */

require 'db.php';

try {
    // Check if old table exists
    $stmt = $conn->query("SHOW TABLES LIKE 'users'");
    $tableExists = $stmt->rowCount() > 0;
    
    if ($tableExists) {
        // Rename the table
        $conn->exec("RENAME TABLE users TO student");
        echo "<h3 style='color: green;'>✓ Successfully renamed 'users' table to 'student'</h3>";
    } else {
        // Check if new table already exists
        $stmt = $conn->query("SHOW TABLES LIKE 'student'");
        $newTableExists = $stmt->rowCount() > 0;
        
        if ($newTableExists) {
            echo "<h3 style='color: blue;'>ℹ 'student' table already exists</h3>";
        } else {
            echo "<h3 style='color: red;'>✗ Error: Neither 'users' nor 'student' table found!</h3>";
        }
    }
    
    // Verify the table structure
    echo "<h4>Current Student Table Structure:</h4>";
    $stmt = $conn->query("DESCRIBE student");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table style='border-collapse: collapse; width: 100%; margin: 20px 0;'>";
    echo "<thead style='background: #f0f0f0;'><tr>";
    echo "<th style='border: 1px solid #ccc; padding: 10px; text-align: left;'>Field</th>";
    echo "<th style='border: 1px solid #ccc; padding: 10px; text-align: left;'>Type</th>";
    echo "<th style='border: 1px solid #ccc; padding: 10px; text-align: left;'>Null</th>";
    echo "<th style='border: 1px solid #ccc; padding: 10px; text-align: left;'>Key</th>";
    echo "<th style='border: 1px solid #ccc; padding: 10px; text-align: left;'>Default</th>";
    echo "</tr></thead><tbody>";
    
    foreach ($columns as $col) {
        echo "<tr>";
        echo "<td style='border: 1px solid #ccc; padding: 10px;'><strong>{$col['Field']}</strong></td>";
        echo "<td style='border: 1px solid #ccc; padding: 10px;'>{$col['Type']}</td>";
        echo "<td style='border: 1px solid #ccc; padding: 10px;'>{$col['Null']}</td>";
        echo "<td style='border: 1px solid #ccc; padding: 10px;'>{$col['Key']}</td>";
        echo "<td style='border: 1px solid #ccc; padding: 10px;'>{$col['Default']}</td>";
        echo "</tr>";
    }
    
    echo "</tbody></table>";
    
    echo "<hr>";
    echo "<p><a href='admin_panel.php'>← Back to Admin Panel</a></p>";
    
} catch (Exception $e) {
    echo "<h3 style='color: red;'>✗ Error: " . $e->getMessage() . "</h3>";
    echo "<p>Make sure the database connection is working and the 'users' table exists.</p>";
}
?>
<!DOCTYPE html>
<html>
<head>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>body { font-family: Arial, sans-serif; margin: 20px; }</style>
</head>
<body></body>
</html>
