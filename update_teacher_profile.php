<?php
// Script to update users table with teacher profile fields
try {
    require_once __DIR__ . '/config/db.php';
    
    // Check if the new columns already exist
    $checkColumns = "SHOW COLUMNS FROM users LIKE 'faculty_id'";
    $result = $mysqli->query($checkColumns);
    
    if ($result->num_rows == 0) {
        echo 'Adding new columns to users table...' . PHP_EOL;
        
        // Add the new columns
        $alterQueries = [
            "ALTER TABLE users ADD COLUMN faculty_id VARCHAR(20) NULL AFTER department",
            "ALTER TABLE users ADD COLUMN phone VARCHAR(15) NULL AFTER faculty_id",
            "ALTER TABLE users ADD COLUMN address TEXT NULL AFTER phone",
            "ALTER TABLE users ADD COLUMN experience_years INT NULL DEFAULT 0 AFTER address",
            "ALTER TABLE users ADD COLUMN subjects_taught TEXT NULL AFTER experience_years",
            "ALTER TABLE users ADD COLUMN special_skills TEXT NULL AFTER subjects_taught",
            "ALTER TABLE users ADD COLUMN achievements TEXT NULL AFTER special_skills",
            "ALTER TABLE users ADD COLUMN profile_image VARCHAR(255) NULL AFTER achievements"
        ];
        
        foreach ($alterQueries as $query) {
            if ($mysqli->query($query)) {
                echo 'Column added successfully: ' . $query . PHP_EOL;
            } else {
                echo 'Error adding column: ' . $mysqli->error . PHP_EOL;
            }
        }
        
        echo 'Teacher profile columns added successfully!' . PHP_EOL;
        
        // Add sample data for existing teacher (if any)
        $sampleUpdate = "UPDATE users SET 
                         faculty_id = 'TCH12345',
                         phone = '+91 98765 43210',
                         address = 'Chennai, Tamil Nadu',
                         experience_years = 8,
                         subjects_taught = 'Physics (B.Sc & M.Sc), Applied Mechanics',
                         special_skills = 'Research in Quantum Mechanics, Mentoring Science Projects',
                         achievements = 'Best Faculty Award (2022), Published 5 International Research Papers'
                         WHERE role = 'teacher' LIMIT 1";
        
        if ($mysqli->query($sampleUpdate)) {
            echo 'Sample teacher data updated successfully!' . PHP_EOL;
        } else {
            echo 'Note: No teacher found to update with sample data (this is fine if no teachers exist yet).' . PHP_EOL;
        }
        
    } else {
        echo 'Teacher profile columns already exist in users table!' . PHP_EOL;
    }
    
    $mysqli->close();
    echo 'Update completed successfully!' . PHP_EOL;
    
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . PHP_EOL;
}
?>
<br>
<a href="/SIH/teacher/profile.php">Go to Teacher Profile</a> |
<a href="/SIH/teacher/dashboard.php">Go to Teacher Dashboard</a> |
<a href="/SIH/index.php">Go to Home</a>