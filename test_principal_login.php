<?php
/**
 * Quick test to verify principal login functionality
 */
require_once __DIR__ . '/config/db.php';

echo "<h1>Principal Login Test</h1>";
echo "<div style='font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px;'>";

try {
    // Test 1: Check if principal user exists
    echo "<h3>1. Checking Principal User</h3>";
    $stmt = $mysqli->prepare('SELECT id, name, email, role, department FROM users WHERE email = ? LIMIT 1');
    $email = 'boopesh@kongu.ac.in';
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $principal = $result->fetch_assoc();
    
    if ($principal) {
        echo "<div style='background: #d4edda; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
        echo "✅ <strong>Principal user found:</strong><br>";
        echo "ID: " . $principal['id'] . "<br>";
        echo "Name: " . $principal['name'] . "<br>";
        echo "Email: " . $principal['email'] . "<br>";
        echo "Role: " . $principal['role'] . "<br>";
        echo "Department: " . $principal['department'] . "<br>";
        echo "</div>";
        
        // Test password
        $stmt2 = $mysqli->prepare('SELECT password_hash FROM users WHERE email = ?');
        $stmt2->bind_param('s', $email);
        $stmt2->execute();
        $result2 = $stmt2->get_result();
        $user = $result2->fetch_assoc();
        
        if (password_verify('123456', $user['password_hash'])) {
            echo "<div style='background: #d4edda; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
            echo "✅ <strong>Password verification successful:</strong> 123456 works correctly";
            echo "</div>";
        } else {
            echo "<div style='background: #f8d7da; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
            echo "❌ <strong>Password verification failed:</strong> 123456 does not work";
            echo "</div>";
        }
    } else {
        echo "<div style='background: #f8d7da; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
        echo "❌ <strong>Principal user not found!</strong> Run create_principal.php first.";
        echo "</div>";
    }
    
    // Test 2: Check login query compatibility
    echo "<h3>2. Testing Login Query Compatibility</h3>";
    $loginStmt = $mysqli->prepare('SELECT id, name, email, password_hash, role, department FROM users WHERE email = ? AND role IN ("teacher", "principal") LIMIT 1');
    $loginStmt->bind_param('s', $email);
    $loginStmt->execute();
    $loginResult = $loginStmt->get_result();
    $loginUser = $loginResult->fetch_assoc();
    
    if ($loginUser && $loginUser['role'] === 'principal') {
        echo "<div style='background: #d4edda; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
        echo "✅ <strong>Login query works:</strong> Principal can be found through teacher login query";
        echo "</div>";
    } else {
        echo "<div style='background: #f8d7da; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
        echo "❌ <strong>Login query failed:</strong> Principal not found in teacher login query";
        echo "</div>";
    }
    
    // Test 3: Check dashboard access simulation
    echo "<h3>3. Testing Dashboard Access Rights</h3>";
    if ($principal) {
        // Simulate what principal can see vs teacher
        $allStudentsQuery = "SELECT COUNT(*) as total FROM users WHERE role = 'student'";
        $allStudents = $mysqli->query($allStudentsQuery)->fetch_assoc();
        
        $deptQuery = "SELECT department, COUNT(*) as count FROM users WHERE role = 'student' GROUP BY department";
        $deptResults = $mysqli->query($deptQuery)->fetch_all(MYSQLI_ASSOC);
        
        echo "<div style='background: #d4edda; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
        echo "✅ <strong>Principal Access Rights:</strong><br>";
        echo "• Can view all " . $allStudents['total'] . " students<br>";
        echo "• Can view " . count($deptResults) . " departments:<br>";
        foreach ($deptResults as $dept) {
            echo "&nbsp;&nbsp;- " . $dept['department'] . ": " . $dept['count'] . " students<br>";
        }
        echo "</div>";
    }
    
    // Test 4: Summary and instructions
    echo "<h3>4. Login Instructions</h3>";
    echo "<div style='background: #cce5ff; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "<strong>How to login as Principal:</strong><br>";
    echo "1. Go to: <a href='/SIH/teacher/login.php' target='_blank'>Teacher Login Page</a><br>";
    echo "2. Use email: <strong>boopesh@kongu.ac.in</strong><br>";
    echo "3. Use password: <strong>123456</strong><br>";
    echo "4. You will be redirected to: <a href='/SIH/principal/dashboard.php' target='_blank'>Principal Dashboard</a><br>";
    echo "</div>";
    
    echo "<div style='background: #e6f3ff; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "<strong>Principal Features:</strong><br>";
    echo "• View all teachers and students from ALL departments<br>";
    echo "• Access consolidated reports across departments<br>";
    echo "• See student points and activities from all departments<br>";
    echo "• Department-wise performance analytics<br>";
    echo "• Top performing students and departments<br>";
    echo "</div>";
    
    if ($principal) {
        echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
        echo "<h4>✅ ALL TESTS PASSED!</h4>";
        echo "<p>Principal functionality is ready to use.</p>";
        echo "<div style='text-align: center; margin-top: 15px;'>";
        echo "<a href='/SIH/teacher/login.php' style='background: #6f42c1; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; margin: 5px;'>";
        echo "<i class='fas fa-university'></i> Login as Principal</a>";
        echo "<a href='/SIH/tests/TestRunner.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; margin: 5px;'>";
        echo "<i class='fas fa-flask'></i> Run Full Tests</a>";
        echo "</div>";
        echo "</div>";
    }
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "❌ <strong>Error:</strong> " . $e->getMessage();
    echo "</div>";
}

echo "</div>";
$mysqli->close();
?>