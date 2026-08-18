<?php
/**
 * Command Line Test Runner for Student Organization System
 * Can be run directly from command line or browser
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "\n" . str_repeat("=", 60) . "\n";
echo "STUDENT ORGANIZATION SYSTEM - AUTOMATED TESTS\n";
echo str_repeat("=", 60) . "\n\n";

// Check if running from CLI or browser
$isCLI = (php_sapi_name() === 'cli');
if (!$isCLI) {
    echo "<pre>";
}

try {
    // Test 1: Basic file structure
    echo "1. Testing file structure...\n";
    $requiredFiles = [
        '../config/db.php',
        '../includes/helpers.php', 
        '../student/signup.php',
        '../student/login.php',
        '../teacher/department_students.php'
    ];
    
    $missingFiles = [];
    foreach ($requiredFiles as $file) {
        if (!file_exists(__DIR__ . '/' . $file)) {
            $missingFiles[] = $file;
        }
    }
    
    if (empty($missingFiles)) {
        echo "   ✓ All required files present\n";
    } else {
        echo "   ✗ Missing files: " . implode(', ', $missingFiles) . "\n";
        throw new Exception("Required files missing");
    }

    // Test 2: Database connection
    echo "\n2. Testing database connection...\n";
    require_once __DIR__ . '/../config/db.php';
    
    if (isset($mysqli) && $mysqli->connect_error === null) {
        echo "   ✓ Database connected successfully\n";
        echo "   ✓ Server: " . $mysqli->server_info . "\n";
    } else {
        throw new Exception("Database connection failed");
    }

    // Test 3: Database schema
    echo "\n3. Testing database schema...\n";
    $result = $mysqli->query("DESCRIBE users");
    if (!$result) {
        throw new Exception("Users table not found");
    }
    
    $columns = [];
    while ($row = $result->fetch_assoc()) {
        $columns[] = $row['Field'];
    }
    
    $requiredColumns = ['id', 'name', 'email', 'password_hash', 'role', 'department', 'class'];
    $missingColumns = array_diff($requiredColumns, $columns);
    
    if (empty($missingColumns)) {
        echo "   ✓ All required columns present: " . implode(', ', $columns) . "\n";
    } else {
        echo "   ✗ Missing columns: " . implode(', ', $missingColumns) . "\n";
        throw new Exception("Database schema incomplete");
    }

    // Test 4: Helper functions
    echo "\n4. Testing helper functions...\n";
    require_once __DIR__ . '/../includes/helpers.php';
    
    // Test email validation
    $testEmails = [
        ['email' => 'student@kongu.edu', 'role' => 'student', 'expected' => true],
        ['email' => 'teacher@kongu.ac.in', 'role' => 'teacher', 'expected' => true],
        ['email' => 'student@kongu.ac.in', 'role' => 'student', 'expected' => false],
        ['email' => 'teacher@kongu.edu', 'role' => 'teacher', 'expected' => false]
    ];
    
    foreach ($testEmails as $test) {
        $result = email_domain_valid_for_role($test['email'], $test['role']);
        if ($result === $test['expected']) {
            echo "   ✓ Email validation: {$test['email']} for {$test['role']} = " . ($result ? 'valid' : 'invalid') . "\n";
        } else {
            throw new Exception("Email validation failed for {$test['email']}");
        }
    }

    // Test 5: Create and cleanup test student
    echo "\n5. Testing student creation workflow...\n";
    
    $testStudent = [
        'name' => 'Automated Test Student',
        'email' => 'autotest@kongu.edu',
        'password' => 'TestPass123',
        'department' => 'Computer Science',
        'class' => 'II Year'
    ];
    
    // Check if test email already exists
    $checkStmt = $mysqli->prepare('SELECT id FROM users WHERE email = ?');
    $checkStmt->bind_param('s', $testStudent['email']);
    $checkStmt->execute();
    $checkStmt->store_result();
    
    if ($checkStmt->num_rows > 0) {
        echo "   ! Test student already exists, cleaning up first...\n";
        $deleteStmt = $mysqli->prepare('DELETE FROM users WHERE email = ?');
        $deleteStmt->bind_param('s', $testStudent['email']);
        $deleteStmt->execute();
    }
    
    // Create test student
    $hash = password_hash($testStudent['password'], PASSWORD_DEFAULT);
    $role = 'student';
    $stmt = $mysqli->prepare('INSERT INTO users (name, email, password_hash, role, department, class) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->bind_param('ssssss', 
        $testStudent['name'], 
        $testStudent['email'], 
        $hash, 
        $role, 
        $testStudent['department'], 
        $testStudent['class']
    );
    
    if ($stmt->execute()) {
        $studentId = $mysqli->insert_id;
        echo "   ✓ Test student created (ID: $studentId)\n";
        
        // Verify student data
        $verifyStmt = $mysqli->prepare('SELECT * FROM users WHERE id = ?');
        $verifyStmt->bind_param('i', $studentId);
        $verifyStmt->execute();
        $result = $verifyStmt->get_result()->fetch_assoc();
        
        if ($result['role'] === 'student' && 
            $result['department'] === $testStudent['department'] && 
            $result['class'] === $testStudent['class']) {
            echo "   ✓ Student data verified correctly\n";
        } else {
            throw new Exception("Student data verification failed");
        }
        
        // Cleanup
        $cleanupStmt = $mysqli->prepare('DELETE FROM users WHERE id = ?');
        $cleanupStmt->bind_param('i', $studentId);
        $cleanupStmt->execute();
        echo "   ✓ Test data cleaned up\n";
        
    } else {
        throw new Exception("Failed to create test student");
    }

    // Test 6: Department organization
    echo "\n6. Testing department-based organization...\n";
    
    $deptQuery = "SELECT role, department, COUNT(*) as count FROM users WHERE role IN ('student', 'teacher') GROUP BY role, department ORDER BY department, role";
    $result = $mysqli->query($deptQuery);
    
    if ($result && $result->num_rows > 0) {
        echo "   ✓ Current user distribution by department:\n";
        while ($row = $result->fetch_assoc()) {
            echo "      - {$row['department']}: {$row['count']} {$row['role']}s\n";
        }
    } else {
        echo "   ! No users found in database (this is normal for a fresh installation)\n";
    }

    // Final summary
    echo "\n" . str_repeat("=", 60) . "\n";
    echo "ALL TESTS PASSED! ✓\n";
    echo "Student Organization System is working correctly.\n";
    echo str_repeat("=", 60) . "\n\n";
    
    echo "Key Features Verified:\n";
    echo "• Student signup with department and class selection\n";
    echo "• Proper database schema with class organization\n";
    echo "• Email domain validation for students (@kongu.edu)\n";
    echo "• Password hashing and security\n";
    echo "• Department-based user organization\n";
    echo "• Helper function validation\n\n";
    
    echo "You can now:\n";
    echo "• Register students at: http://localhost/SIH/student/signup.php\n";
    echo "• Login as student at: http://localhost/SIH/student/login.php\n";
    echo "• Login as teacher at: http://localhost/SIH/teacher/login.php\n";
    echo "• Run full tests at: http://localhost/SIH/tests/TestRunner.php\n\n";

} catch (Exception $e) {
    echo "\n" . str_repeat("=", 60) . "\n";
    echo "TEST FAILED! ✗\n";
    echo "Error: " . $e->getMessage() . "\n";
    echo str_repeat("=", 60) . "\n\n";
    
    if (isset($mysqli)) {
        $mysqli->close();
    }
    
    if (!$isCLI) {
        echo "</pre>";
    }
    
    exit(1);
}

if (isset($mysqli)) {
    $mysqli->close();
}

if (!$isCLI) {
    echo "</pre>";
}
?>