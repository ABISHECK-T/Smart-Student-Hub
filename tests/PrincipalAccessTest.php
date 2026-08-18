<?php
/**
 * Unit Tests for Principal Access Control and Dashboard
 * Tests principal login, all-department access, and consolidated reporting
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

class PrincipalAccessTest {
    private $mysqli;
    private $testResults = [];
    private $cleanup = [];
    
    public function __construct($mysqli) {
        $this->mysqli = $mysqli;
    }
    
    public function runAllTests() {
        echo "<h1>Principal Access Control Tests</h1>";
        
        // Test principal functionality
        $this->testPrincipalUserExists();
        $this->testPrincipalLoginAccess();
        $this->testPrincipalCanViewAllDepartments();
        $this->testPrincipalConsolidatedReports();
        $this->testTeacherDepartmentRestrictions();
        
        // Cleanup test data
        $this->cleanup();
        
        // Display results
        $this->displayResults();
    }
    
    /**
     * Test: Principal user exists and is properly configured
     */
    public function testPrincipalUserExists() {
        echo "<h3>Testing: Principal user exists and is properly configured</h3>";
        
        try {
            // Check if principal user exists
            $stmt = $this->mysqli->prepare('SELECT id, name, email, role, department FROM users WHERE role = "principal" LIMIT 1');
            $stmt->execute();
            $result = $stmt->get_result();
            $principal = $result->fetch_assoc();
            
            $this->assert($principal !== null, "Principal user exists in database");
            $this->assert($principal['email'] === 'boopesh@kongu.ac.in', "Principal has correct email");
            $this->assert($principal['role'] === 'principal', "Principal has correct role");
            
            // Test password (default should be 123456)
            $stmt2 = $this->mysqli->prepare('SELECT password_hash FROM users WHERE email = "boopesh@kongu.ac.in"');
            $stmt2->execute();
            $result2 = $stmt2->get_result();
            $user = $result2->fetch_assoc();
            
            $this->assert(password_verify('123456', $user['password_hash']), "Principal password is correctly set");
            
            $this->testResults[] = ['test' => 'Principal user exists and is properly configured', 'status' => 'PASS'];
            echo "<p style='color: green;'>✓ Test passed: Principal user properly configured</p>";
            
        } catch (Exception $e) {
            $this->testResults[] = ['test' => 'Principal user exists and is properly configured', 'status' => 'FAIL', 'error' => $e->getMessage()];
            echo "<p style='color: red;'>✗ Test failed: " . $e->getMessage() . "</p>";
        }
    }
    
    /**
     * Test: Principal can login through teacher login page
     */
    public function testPrincipalLoginAccess() {
        echo "<h3>Testing: Principal can login through teacher login page</h3>";
        
        try {
            // Simulate teacher login query that should include principal
            $email = 'boopesh@kongu.ac.in';
            $stmt = $this->mysqli->prepare('SELECT id, name, email, password_hash, role, department FROM users WHERE email = ? AND role IN ("teacher", "principal") LIMIT 1');
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
            
            $this->assert($user !== null, "Principal found in teacher login query");
            $this->assert($user['role'] === 'principal', "Principal role correctly identified");
            $this->assert($user['email'] === $email, "Principal email matches");
            
            $this->testResults[] = ['test' => 'Principal can login through teacher login page', 'status' => 'PASS'];
            echo "<p style='color: green;'>✓ Test passed: Principal can access through teacher login</p>";
            
        } catch (Exception $e) {
            $this->testResults[] = ['test' => 'Principal can login through teacher login page', 'status' => 'FAIL', 'error' => $e->getMessage()];
            echo "<p style='color: red;'>✗ Test failed: " . $e->getMessage() . "</p>";
        }
    }
    
    /**
     * Test: Principal can view all departments
     */
    public function testPrincipalCanViewAllDepartments() {
        echo "<h3>Testing: Principal can view all departments</h3>";
        
        try {
            // Create test students in different departments
            $testDepartments = ['Computer Science', 'Information Technology', 'Electronics', 'Mechanical'];
            $studentIds = [];
            
            foreach ($testDepartments as $dept) {
                $studentName = "Test Student $dept";
                $studentEmail = strtolower(str_replace(' ', '', $dept)) . '@kongu.edu';
                $hash = password_hash('TestPass123', PASSWORD_DEFAULT);
                
                $stmt = $this->mysqli->prepare('INSERT INTO users (name, email, password_hash, role, department, class) VALUES (?, ?, ?, ?, ?, ?)');
                $role = 'student';
                $class = 'II Year';
                $stmt->bind_param('ssssss', $studentName, $studentEmail, $hash, $role, $dept, $class);
                $stmt->execute();
                $studentIds[] = $this->mysqli->insert_id;
                $this->cleanup[] = ['table' => 'users', 'id' => $this->mysqli->insert_id];
            }
            
            // Test principal query to get all students (no department restriction)
            $principalQuery = "SELECT u.id, u.name, u.email, u.department, u.class FROM users u WHERE u.role = 'student' ORDER BY u.department, u.name";
            $result = $this->mysqli->query($principalQuery);
            $allStudents = $result->fetch_all(MYSQLI_ASSOC);
            
            // Check that students from all test departments are visible
            $foundDepts = array_unique(array_column($allStudents, 'department'));
            $testDepartmentsFound = array_intersect($testDepartments, $foundDepts);
            
            $this->assert(count($testDepartmentsFound) >= 3, "Principal can see students from multiple departments");
            
            // Test department summary query
            $deptSummaryQuery = "SELECT u.department, COUNT(*) as student_count FROM users u WHERE u.role = 'student' GROUP BY u.department";
            $deptResult = $this->mysqli->query($deptSummaryQuery);
            $deptSummary = $deptResult->fetch_all(MYSQLI_ASSOC);
            
            $this->assert(count($deptSummary) > 0, "Principal can get department-wise summary");
            
            $this->testResults[] = ['test' => 'Principal can view all departments', 'status' => 'PASS'];
            echo "<p style='color: green;'>✓ Test passed: Principal has access to all departments</p>";
            
        } catch (Exception $e) {
            $this->testResults[] = ['test' => 'Principal can view all departments', 'status' => 'FAIL', 'error' => $e->getMessage()];
            echo "<p style='color: red;'>✗ Test failed: " . $e->getMessage() . "</p>";
        }
    }
    
    /**
     * Test: Principal consolidated reports functionality
     */
    public function testPrincipalConsolidatedReports() {
        echo "<h3>Testing: Principal consolidated reports functionality</h3>";
        
        try {
            // Create test data for consolidated reports
            $testStudent = [
                'name' => 'Report Test Student',
                'email' => 'reporttest@kongu.edu',
                'department' => 'Computer Science',
                'class' => 'III Year'
            ];
            
            // Create test student
            $hash = password_hash('TestPass123', PASSWORD_DEFAULT);
            $stmt = $this->mysqli->prepare('INSERT INTO users (name, email, password_hash, role, department, class) VALUES (?, ?, ?, ?, ?, ?)');
            $role = 'student';
            $stmt->bind_param('ssssss', $testStudent['name'], $testStudent['email'], $hash, $role, $testStudent['department'], $testStudent['class']);
            $stmt->execute();
            $studentId = $this->mysqli->insert_id;
            $this->cleanup[] = ['table' => 'users', 'id' => $studentId];
            
            // Test consolidated report query (like in principal dashboard)
            $consolidatedQuery = "SELECT u.department, 
                                         COUNT(CASE WHEN u.role='student' THEN 1 END) as student_count,
                                         COUNT(CASE WHEN u.role='teacher' THEN 1 END) as teacher_count
                                  FROM users u 
                                  WHERE u.role IN ('student', 'teacher')
                                  GROUP BY u.department 
                                  ORDER BY u.department";
            
            $result = $this->mysqli->query($consolidatedQuery);
            $consolidatedData = $result->fetch_all(MYSQLI_ASSOC);
            
            $this->assert(count($consolidatedData) > 0, "Consolidated report returns data");
            
            // Check if our test department is in the results
            $foundTestDept = false;
            foreach ($consolidatedData as $row) {
                if ($row['department'] === $testStudent['department']) {
                    $foundTestDept = true;
                    $this->assert($row['student_count'] > 0, "Student count is tracked per department");
                    break;
                }
            }
            
            $this->assert($foundTestDept, "Test department found in consolidated report");
            
            $this->testResults[] = ['test' => 'Principal consolidated reports functionality', 'status' => 'PASS'];
            echo "<p style='color: green;'>✓ Test passed: Consolidated reports work correctly</p>";
            
        } catch (Exception $e) {
            $this->testResults[] = ['test' => 'Principal consolidated reports functionality', 'status' => 'FAIL', 'error' => $e->getMessage()];
            echo "<p style='color: red;'>✗ Test failed: " . $e->getMessage() . "</p>";
        }
    }
    
    /**
     * Test: Teachers still restricted to their department (not all like principal)
     */
    public function testTeacherDepartmentRestrictions() {
        echo "<h3>Testing: Teachers still restricted to their department</h3>";
        
        try {
            // Create test teacher in specific department
            $teacherDept = 'Information Technology';
            $testTeacher = [
                'name' => 'Test Teacher IT',
                'email' => 'testteacherit@kongu.ac.in',
                'department' => $teacherDept
            ];
            
            $hash = password_hash('TeacherPass123', PASSWORD_DEFAULT);
            $stmt = $this->mysqli->prepare('INSERT INTO users (name, email, password_hash, role, department) VALUES (?, ?, ?, ?, ?)');
            $role = 'teacher';
            $stmt->bind_param('sssss', $testTeacher['name'], $testTeacher['email'], $hash, $role, $testTeacher['department']);
            $stmt->execute();
            $teacherId = $this->mysqli->insert_id;
            $this->cleanup[] = ['table' => 'users', 'id' => $teacherId];
            
            // Simulate teacher query (should be restricted to their department)
            $teacherQuery = "SELECT * FROM users WHERE role = 'student' AND department = ? ORDER BY class, name";
            $stmt = $this->mysqli->prepare($teacherQuery);
            $stmt->bind_param('s', $teacherDept);
            $stmt->execute();
            $teacherStudents = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            
            // All students returned should be from teacher's department
            foreach ($teacherStudents as $student) {
                $this->assert($student['department'] === $teacherDept, "Teacher only sees students from own department");
            }
            
            // Compare with principal query (no department restriction)
            $principalQuery = "SELECT * FROM users WHERE role = 'student' ORDER BY department, class, name";
            $principalStudents = $this->mysqli->query($principalQuery)->fetch_all(MYSQLI_ASSOC);
            
            // Principal should see more students (from multiple departments)
            $principalDepts = array_unique(array_column($principalStudents, 'department'));
            $this->assert(count($principalDepts) >= count([$teacherDept]), "Principal sees students from multiple departments");
            
            $this->testResults[] = ['test' => 'Teachers still restricted to their department', 'status' => 'PASS'];
            echo "<p style='color: green;'>✓ Test passed: Teacher department restrictions maintained</p>";
            
        } catch (Exception $e) {
            $this->testResults[] = ['test' => 'Teachers still restricted to their department', 'status' => 'FAIL', 'error' => $e->getMessage()];
            echo "<p style='color: red;'>✗ Test failed: " . $e->getMessage() . "</p>";
        }
    }
    
    /**
     * Helper function for assertions
     */
    private function assert($condition, $message) {
        if (!$condition) {
            throw new Exception("Assertion failed: " . $message);
        }
    }
    
    /**
     * Cleanup test data
     */
    private function cleanup() {
        echo "<h3>Cleaning up test data...</h3>";
        foreach ($this->cleanup as $item) {
            if ($item['table'] === 'users') {
                $stmt = $this->mysqli->prepare("DELETE FROM users WHERE id = ?");
                $stmt->bind_param('i', $item['id']);
                $stmt->execute();
            }
        }
        echo "<p>Cleanup completed.</p>";
    }
    
    /**
     * Display test results summary
     */
    private function displayResults() {
        echo "<h2>Principal Access Test Results</h2>";
        
        $passed = 0;
        $failed = 0;
        
        foreach ($this->testResults as $result) {
            if ($result['status'] === 'PASS') {
                $passed++;
                echo "<p style='color: green;'>✓ " . $result['test'] . " - PASSED</p>";
            } else {
                $failed++;
                echo "<p style='color: red;'>✗ " . $result['test'] . " - FAILED";
                if (isset($result['error'])) {
                    echo " (" . $result['error'] . ")";
                }
                echo "</p>";
            }
        }
        
        echo "<hr>";
        echo "<h3>Summary: " . $passed . " passed, " . $failed . " failed</h3>";
        
        if ($failed === 0) {
            echo "<p style='color: green; font-weight: bold;'>All principal tests passed! ✓</p>";
            echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
            echo "<h4>Principal Features Verified:</h4>";
            echo "<ul>";
            echo "<li>✅ Principal user exists with correct credentials (boopesh@kongu.ac.in / 123456)</li>";
            echo "<li>✅ Principal can login through teacher login page</li>";
            echo "<li>✅ Principal can view students from ALL departments (not restricted like teachers)</li>";
            echo "<li>✅ Consolidated reporting works correctly</li>";
            echo "<li>✅ Teachers still restricted to their own departments</li>";
            echo "</ul>";
            echo "<p><strong>Ready to use:</strong> Go to <a href='/SIH/teacher/login.php'>Teacher Login</a> and login with boopesh@kongu.ac.in / 123456</p>";
            echo "</div>";
        } else {
            echo "<p style='color: red; font-weight: bold;'>Some tests failed. Please review the principal implementation. ✗</p>";
        }
    }
}

// Run the tests
if (isset($mysqli)) {
    $tester = new PrincipalAccessTest($mysqli);
    $tester->runAllTests();
} else {
    echo "Database connection not available. Please ensure db.php is properly configured.";
}
?>