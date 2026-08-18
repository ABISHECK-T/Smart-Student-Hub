<?php
/**
 * Script to create the default principal user
 * Principal: boopesh@kongu.ac.in, Password: 123456
 */

require_once __DIR__ . '/config/db.php';

echo "<h2>Creating Default Principal User</h2>";

$principalData = [
    'name' => 'Dr. Boopesh Kumar',
    'email' => 'boopesh@kongu.ac.in',
    'password' => '123456',
    'role' => 'principal',
    'department' => 'Administration' // Principal can see all departments
];

try {
    // Check if principal already exists
    $checkStmt = $mysqli->prepare('SELECT id FROM users WHERE email = ? OR role = "principal"');
    $checkStmt->bind_param('s', $principalData['email']);
    $checkStmt->execute();
    $checkStmt->store_result();
    
    if ($checkStmt->num_rows > 0) {
        echo "<div style='color: orange;'>⚠️ Principal user already exists. Updating password...</div>";
        
        $hash = password_hash($principalData['password'], PASSWORD_DEFAULT);
        $updateStmt = $mysqli->prepare('UPDATE users SET name = ?, password_hash = ?, role = ?, department = ? WHERE email = ?');
        $updateStmt->bind_param('sssss', 
            $principalData['name'], 
            $hash, 
            $principalData['role'], 
            $principalData['department'], 
            $principalData['email']
        );
        
        if ($updateStmt->execute()) {
            echo "<div style='color: green;'>✅ Principal user updated successfully!</div>";
        } else {
            throw new Exception("Failed to update principal user");
        }
        
    } else {
        echo "<div style='color: blue;'>ℹ️ Creating new principal user...</div>";
        
        $hash = password_hash($principalData['password'], PASSWORD_DEFAULT);
        $insertStmt = $mysqli->prepare('INSERT INTO users (name, email, password_hash, role, department) VALUES (?, ?, ?, ?, ?)');
        $insertStmt->bind_param('sssss', 
            $principalData['name'], 
            $principalData['email'], 
            $hash, 
            $principalData['role'], 
            $principalData['department']
        );
        
        if ($insertStmt->execute()) {
            echo "<div style='color: green;'>✅ Principal user created successfully!</div>";
            echo "<div style='color: blue;'>Principal ID: " . $mysqli->insert_id . "</div>";
        } else {
            throw new Exception("Failed to create principal user");
        }
    }
    
    // Verify the principal user
    $verifyStmt = $mysqli->prepare('SELECT id, name, email, role, department FROM users WHERE email = ?');
    $verifyStmt->bind_param('s', $principalData['email']);
    $verifyStmt->execute();
    $result = $verifyStmt->get_result()->fetch_assoc();
    
    if ($result) {
        echo "<h3>Principal User Details:</h3>";
        echo "<ul>";
        echo "<li><strong>ID:</strong> " . $result['id'] . "</li>";
        echo "<li><strong>Name:</strong> " . $result['name'] . "</li>";
        echo "<li><strong>Email:</strong> " . $result['email'] . "</li>";
        echo "<li><strong>Role:</strong> " . $result['role'] . "</li>";
        echo "<li><strong>Department:</strong> " . $result['department'] . "</li>";
        echo "</ul>";
        
        echo "<h3>Login Credentials:</h3>";
        echo "<ul>";
        echo "<li><strong>Email:</strong> boopesh@kongu.ac.in</li>";
        echo "<li><strong>Password:</strong> 123456</li>";
        echo "<li><strong>Login URL:</strong> <a href='/SIH/teacher/login.php'>/SIH/teacher/login.php</a></li>";
        echo "</ul>";
        
        echo "<div style='color: green; font-weight: bold; margin-top: 20px;'>
                ✅ Principal setup complete! You can now login through the teacher login page.
              </div>";
    } else {
        throw new Exception("Failed to verify principal user creation");
    }
    
} catch (Exception $e) {
    echo "<div style='color: red;'>❌ Error: " . $e->getMessage() . "</div>";
}

$mysqli->close();
?>

<div style="margin-top: 30px; padding: 15px; background-color: #f8f9fa; border-left: 4px solid #007bff;">
    <h4>Next Steps:</h4>
    <ol>
        <li>Go to <a href="/SIH/teacher/login.php">Teacher Login Page</a></li>
        <li>Login with: <strong>boopesh@kongu.ac.in</strong> / <strong>123456</strong></li>
        <li>You will be redirected to the Principal Dashboard</li>
        <li>Principal can view all departments and consolidated reports</li>
    </ol>
</div>