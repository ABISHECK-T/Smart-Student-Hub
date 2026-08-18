<?php
// Database setup script
try {
    // Connect to MySQL without specifying database
    $mysqli = new mysqli('localhost', 'root', '');
    if ($mysqli->connect_error) {
        echo 'Connection failed: ' . $mysqli->connect_error . PHP_EOL;
        exit(1);
    }
    
    // Create database if it doesn't exist
    $createDb = "CREATE DATABASE IF NOT EXISTS sih_activity_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
    if ($mysqli->query($createDb)) {
        echo 'Database created/verified successfully!' . PHP_EOL;
    } else {
        echo 'Error creating database: ' . $mysqli->error . PHP_EOL;
        exit(1);
    }
    
    // Use the database
    $mysqli->select_db('sih_activity_portal');
    
    // Create users table
    $createUsers = "CREATE TABLE IF NOT EXISTS users (
      id INT AUTO_INCREMENT PRIMARY KEY,
      name VARCHAR(120) NOT NULL,
      email VARCHAR(190) NOT NULL UNIQUE,
      password_hash VARCHAR(255) NOT NULL,
      role ENUM('student','teacher','principal') NOT NULL,
      department VARCHAR(50) NULL,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    if ($mysqli->query($createUsers)) {
        echo 'Users table created/verified successfully!' . PHP_EOL;
    } else {
        echo 'Error creating users table: ' . $mysqli->error . PHP_EOL;
    }
    
    // Create activities table with new columns
    $createActivities = "CREATE TABLE IF NOT EXISTS activities (
      id INT AUTO_INCREMENT PRIMARY KEY,
      student_id INT NOT NULL,
      title VARCHAR(150) NOT NULL,
      description TEXT,
      category VARCHAR(100) NULL,
      activity_type VARCHAR(50) NULL,
      event_level VARCHAR(50) NULL,
      achievement_level VARCHAR(50) NULL,
      activity_date DATE NULL,
      file_path VARCHAR(255) NULL,
      status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
      reviewer_id INT NULL,
      review_comment VARCHAR(255) NULL,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
      CONSTRAINT fk_activities_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
      CONSTRAINT fk_activities_reviewer FOREIGN KEY (reviewer_id) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    if ($mysqli->query($createActivities)) {
        echo 'Activities table created/verified successfully!' . PHP_EOL;
    } else {
        echo 'Error creating activities table: ' . $mysqli->error . PHP_EOL;
    }
    
    // Check if we need to add the new columns to existing table
    $checkColumns = "SHOW COLUMNS FROM activities LIKE 'activity_type'";
    $result = $mysqli->query($checkColumns);
    
    if ($result->num_rows == 0) {
        // Add the new columns
        $alterTable = "ALTER TABLE activities 
                       ADD COLUMN activity_type VARCHAR(50) NULL AFTER category,
                       ADD COLUMN event_level VARCHAR(50) NULL AFTER activity_type,
                       ADD COLUMN achievement_level VARCHAR(50) NULL AFTER event_level";
        
        if ($mysqli->query($alterTable)) {
            echo 'New columns added to activities table successfully!' . PHP_EOL;
        } else {
            echo 'Error adding new columns: ' . $mysqli->error . PHP_EOL;
        }
    } else {
        echo 'New columns already exist in activities table!' . PHP_EOL;
    }
    
    $mysqli->close();
    echo 'Database setup completed successfully!' . PHP_EOL;
    
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . PHP_EOL;
}
?>