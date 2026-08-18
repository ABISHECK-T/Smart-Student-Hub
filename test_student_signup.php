<?php
// Test script for student signup functionality
require_once __DIR__ . '/update_students_schema.php';

echo '<br><br>Testing Student Signup Functionality:<br>';

// Test database connection
require_once __DIR__ . '/config/db.php';

// Check if class column exists
$result = $mysqli->query("DESCRIBE users");
echo '<h3>Current Users Table Structure:</h3>';
echo '<table border="1"><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>';
while ($row = $result->fetch_assoc()) {
    echo '<tr><td>' . $row['Field'] . '</td><td>' . $row['Type'] . '</td><td>' . $row['Null'] . '</td><td>' . $row['Key'] . '</td><td>' . $row['Default'] . '</td><td>' . $row['Extra'] . '</td></tr>';
}
echo '</table><br>';

// Check current users by role
$result = $mysqli->query("SELECT role, COUNT(*) as count FROM users GROUP BY role");
echo '<h3>Current Users by Role:</h3>';
while ($row = $result->fetch_assoc()) {
    echo $row['role'] . ': ' . $row['count'] . ' users<br>';
}

// Test student with class
$result = $mysqli->query("SELECT id, name, email, role, department, class FROM users WHERE role = 'student' LIMIT 5");
echo '<h3>Sample Students (with class field):</h3>';
if ($result->num_rows > 0) {
    echo '<table border="1"><tr><th>ID</th><th>Name</th><th>Email</th><th>Department</th><th>Class</th></tr>';
    while ($row = $result->fetch_assoc()) {
        echo '<tr><td>' . $row['id'] . '</td><td>' . $row['name'] . '</td><td>' . $row['email'] . '</td><td>' . $row['department'] . '</td><td>' . ($row['class'] ?: 'Not Set') . '</td></tr>';
    }
    echo '</table>';
} else {
    echo 'No student records found.';
}

echo '<br><h3>System Links:</h3>';
echo '<a href="/SIH/student/signup.php">Student Signup</a><br>';
echo '<a href="/SIH/student/login.php">Student Login</a><br>';
echo '<a href="/SIH/teacher/login.php">Teacher Login</a><br>';
echo '<a href="/SIH/index.php">Main Portal</a><br>';

$mysqli->close();
?>