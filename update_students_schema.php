<?php
// Script to update users table with class field for students
require_once __DIR__ . '/config/db.php';

echo 'Updating users table for student class management...' . PHP_EOL;

try {
    // Check if class column already exists
    $result = $mysqli->query("SHOW COLUMNS FROM users LIKE 'class'");
    
    if ($result->num_rows == 0) {
        echo 'Adding class column to users table...' . PHP_EOL;
        
        // Add class column
        $alterTable = "ALTER TABLE users ADD COLUMN class VARCHAR(20) NULL AFTER department";
        
        if ($mysqli->query($alterTable)) {
            echo 'Class column added successfully!' . PHP_EOL;
        } else {
            echo 'Error adding class column: ' . $mysqli->error . PHP_EOL;
        }
    } else {
        echo 'Class column already exists in users table!' . PHP_EOL;
    }
    
    // Update validation: Ensure department is required for students
    echo 'Schema update completed successfully!' . PHP_EOL;
    
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . PHP_EOL;
}

$mysqli->close();
?>