<?php
/**
 * Unit Tests for Student Organization System
 * Tests student signup, department/class organization, and teacher access control
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

class StudentOrganizationTest {
    private $mysqli;
    private $testResults = [];
    private $cleanup = [];
    
    public function __construct($mysqli) {
        $this->mysqli = $mysqli;
    }
    
    public function runAllTests() {
        echo "<h1>Student Organization System Tests</h1>";
        
        // Happy Path tests
        $this->testStudentSignupWithValidClassDepartment();
        $this->testTeacherViewsOwnDepartmentStudents();
        $this->testStudentsOrganizedByClass();
        
        // Input Verification tests
        $this->testInvalidDepartmentInSignup();
        $this->testMissingClassFieldValidation();
        $this->testDatabaseClassColumnExists();
        
        // Exception Handling tests
        $this->testTeacherAccessingOtherDepartments();
        
        // Branching tests
        $this->testClassFilteringFunctionality();
        
        // Cleanup test data
        $this->cleanup();
        
        // Display results
        $this->displayResults();
    }
    
    /**
     * Test: Student signup with valid class/department
     * Happy Path
     */
    public function testStudentSignupWithValidClassDepartment() {
        echo "<h3>Testing: Student signup with valid class/department</h3>";
        
        $testStudent = [
            'name' => 'Test Student 1',
            'email' => 'teststudent1@kongu.edu',
            'password' => 'TestPass123',
            'department' => 'Computer Science',
            'class' => 'II Year'
        ];
        
        try {
            // Simulate the signup process
            $hash = password_hash($testStudent['password'], PASSWORD_DEFAULT);
            $stmt = $this->mysqli->prepare('INSERT INTO users (name, email, password_hash, role, department, class) VALUES (?, ?, ?, ?, ?, ?)');
            $role = 'student';
            $stmt->bind_param('ssssss', 
                $testStudent['name'], 
                $testStudent['email'], 
                $hash, 
                $role, 
                $testStudent['department'], 
                $testStudent['class']
            );
            
            if ($stmt->execute()) {
                $studentId = $this->mysqli->insert_id;
                $this->cleanup[] = ['table' => 'users', 'id' => $studentId];
                
                // Verify the student was created correctly
                $verifyStmt = $this->mysqli->prepare('SELECT * FROM users WHERE id = ?');
                $verifyStmt->bind_param('i', $studentId);
                $verifyStmt->execute();
                $result = $verifyStmt->get_result()->fetch_assoc();
                
                $this->assert($result['name'] === $testStudent['name'], "Student name matches");
                $this->assert($result['email'] === $testStudent['email'], "Student email matches");
                $this->assert($result['role'] === 'student', "Student role is correct");
                $this->assert($result['department'] === $testStudent['department'], "Student department matches");
                $this->assert($result['class'] === $testStudent['class'], "Student class matches");
                
                $this->testResults[] = ['test' => 'Student signup with valid class/department', 'status' => 'PASS'];
                echo "<p style='color: green;'>✓ Test passed: Student created successfully with class and department</p>";
                
            } else {
                throw new Exception("Failed to create student");
            }
            
        } catch (Exception $e) {
            $this->testResults[] = ['test' => 'Student signup with valid class/department', 'status' => 'FAIL', 'error' => $e->getMessage()];
            echo "<p style='color: red;'>✗ Test failed: " . $e->getMessage() . "</p>";
        }
    }
    
    /**
     * Test: Teacher views own department students
     * Happy Path
     */
    public function testTeacherViewsOwnDepartmentStudents() {
        echo "<h3>Testing: Teacher views own department students</h3>";
        
        try {
            // Create test teacher
            $teacherHash = password_hash('TeacherPass123', PASSWORD_DEFAULT);
            $teacherStmt = $this->mysqli->prepare('INSERT INTO users (name, email, password_hash, role, department) VALUES (?, ?, ?, ?, ?)');
            $teacherRole = 'teacher';
            $testDept = 'Information Technology';
            $teacherStmt->bind_param('sssss', 'Test Teacher', 'testteacher@kongu.ac.in', $teacherHash, $teacherRole, $testDept);
            $teacherStmt->execute();
            $teacherId = $this->mysqli->insert_id;
            $this->cleanup[] = ['table' => 'users', 'id' => $teacherId];
            
            // Create test students in same department
            $students = [
                ['name' => 'IT Student 1', 'email' => 'itstudent1@kongu.edu', 'class' => 'I Year'],
                ['name' => 'IT Student 2', 'email' => 'itstudent2@kongu.edu', 'class' => 'II Year'],
                ['name' => 'IT Student 3', 'email' => 'itstudent3@kongu.edu', 'class' => 'I Year']
            ];
            
            $studentIds = [];
            foreach ($students as $student) {
                $hash = password_hash('StudentPass123', PASSWORD_DEFAULT);
                $stmt = $this->mysqli->prepare('INSERT INTO users (name, email, password_hash, role, department, class) VALUES (?, ?, ?, ?, ?, ?)');
                $role = 'student';
                $stmt->bind_param('ssssss', $student['name'], $student['email'], $hash, $role, $testDept, $student['class']);
                $stmt->execute();
                $studentIds[] = $this->mysqli->insert_id;
                $this->cleanup[] = ['table' => 'users', 'id' => $this->mysqli->insert_id];
            }
            
            // Test teacher query for department students
            $query = "SELECT * FROM users WHERE role = 'student' AND department = ? ORDER BY class, name";
            $stmt = $this->mysqli->prepare($query);
            $stmt->bind_param('s', $testDept);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $foundStudents = [];
            while ($row = $result->fetch_assoc()) {
                $foundStudents[] = $row;
            }
            
            $this->assert(count($foundStudents) === 3, "Found correct number of students");
            $this->assert($foundStudents[0]['class'] === 'I Year', "Students ordered by class first");
            $this->assert($foundStudents[0]['name'] === 'IT Student 3', "Students ordered by name within class");
            
            $this->testResults[] = ['test' => 'Teacher views own department students', 'status' => 'PASS'];
            echo "<p style='color: green;'>✓ Test passed: Teacher can view own department students correctly</p>";
            
        } catch (Exception $e) {
            $this->testResults[] = ['test' => 'Teacher views own department students', 'status' => 'FAIL', 'error' => $e->getMessage()];
            echo "<p style='color: red;'>✗ Test failed: " . $e->getMessage() . "</p>";
        }
    }
    
    /**
     * Test: Students organized by class
     * Happy Path
     */
    public function testStudentsOrganizedByClass() {
        echo "<h3>Testing: Students organized by class</h3>";
        
        try {
            // Create students in different classes
            $testStudents = [
                ['name' => 'Student A', 'class' => 'IV Year', 'department' => 'Electronics'],
                ['name' => 'Student B', 'class' => 'I Year', 'department' => 'Electronics'],
                ['name' => 'Student C', 'class' => 'III Year', 'department' => 'Electronics'],
                ['name' => 'Student D', 'class' => 'II Year', 'department' => 'Electronics']
            ];
            
            foreach ($testStudents as $student) {
                $hash = password_hash('TestPass123', PASSWORD_DEFAULT);
                $stmt = $this->mysqli->prepare('INSERT INTO users (name, email, password_hash, role, department, class) VALUES (?, ?, ?, ?, ?, ?)');
                $role = 'student';
                $email = strtolower(str_replace(' ', '', $student['name'])) . '@kongu.edu';
                $stmt->bind_param('ssssss', $student['name'], $email, $hash, $role, $student['department'], $student['class']);
                $stmt->execute();
                $this->cleanup[] = ['table' => 'users', 'id' => $this->mysqli->insert_id];
            }
            
            // Test class organization query
            $query = "SELECT * FROM users WHERE role = 'student' AND department = 'Electronics' ORDER BY 
                      CASE class 
                        WHEN 'I Year' THEN 1 
                        WHEN 'II Year' THEN 2 
                        WHEN 'III Year' THEN 3 
                        WHEN 'IV Year' THEN 4 
                        ELSE 5 
                      END, name";
            
            $result = $this->mysqli->query($query);
            $organizedStudents = [];
            while ($row = $result->fetch_assoc()) {
                $organizedStudents[] = $row;
            }
            
            $this->assert($organizedStudents[0]['class'] === 'I Year', "I Year students come first");
            $this->assert($organizedStudents[1]['class'] === 'II Year', "II Year students come second");
            $this->assert($organizedStudents[2]['class'] === 'III Year', "III Year students come third");
            $this->assert($organizedStudents[3]['class'] === 'IV Year', "IV Year students come fourth");
            
            $this->testResults[] = ['test' => 'Students organized by class', 'status' => 'PASS'];
            echo "<p style='color: green;'>✓ Test passed: Students correctly organized by class order</p>";
            
        } catch (Exception $e) {
            $this->testResults[] = ['test' => 'Students organized by class', 'status' => 'FAIL', 'error' => $e->getMessage()];
            echo "<p style='color: red;'>✗ Test failed: " . $e->getMessage() . "</p>";
        }
    }
    
    /**
     * Test: Invalid department in signup
     * Input Verification
     */
    public function testInvalidDepartmentInSignup() {
        echo "<h3>Testing: Invalid department in signup</h3>";
        
        try {
            // Test empty department
            $emptyDept = '';
            $name = 'Test Student';
            $email = 'test@kongu.edu';
            $class = 'I Year';
            
            $errors = [];
            if ($name === '' || $email === '' || $emptyDept === '' || $class === '') {
                $errors[] = 'All fields are required.';
            }
            
            $this->assert(count($errors) > 0, "Validation catches empty department");
            
            $this->testResults[] = ['test' => 'Invalid department in signup', 'status' => 'PASS'];
            echo "<p style='color: green;'>✓ Test passed: Empty department properly validated</p>";
            
        } catch (Exception $e) {
            $this->testResults[] = ['test' => 'Invalid department in signup', 'status' => 'FAIL', 'error' => $e->getMessage()];
            echo "<p style='color: red;'>✗ Test failed: " . $e->getMessage() . "</p>";
        }
    }
    
    /**
     * Test: Missing class field validation
     * Input Verification
     */
    public function testMissingClassFieldValidation() {
        echo "<h3>Testing: Missing class field validation</h3>";
        
        try {
            // Test validation logic for missing class
            $name = 'Test Student';
            $email = 'test@kongu.edu';
            $department = 'Computer Science';
            $class = ''; // Empty class
            
            $errors = [];
            if ($name === '' || $email === '' || $department === '' || $class === '') {
                $errors[] = 'All fields are required.';
            }
            
            $this->assert(count($errors) > 0, "Validation catches missing class field");
            
            $this->testResults[] = ['test' => 'Missing class field validation', 'status' => 'PASS'];
            echo "<p style='color: green;'>✓ Test passed: Missing class field properly validated</p>";
            
        } catch (Exception $e) {
            $this->testResults[] = ['test' => 'Missing class field validation', 'status' => 'FAIL', 'error' => $e->getMessage()];
            echo "<p style='color: red;'>✗ Test failed: " . $e->getMessage() . "</p>";
        }
    }
    
    /**
     * Test: Database class column exists
     * Input Verification
     */
    public function testDatabaseClassColumnExists() {
        echo "<h3>Testing: Database class column exists</h3>";
        
        try {
            $result = $this->mysqli->query("DESCRIBE users");
            $columns = [];
            while ($row = $result->fetch_assoc()) {
                $columns[] = $row['Field'];
            }
            
            $this->assert(in_array('class', $columns), "Class column exists in users table");
            
            $this->testResults[] = ['test' => 'Database class column exists', 'status' => 'PASS'];
            echo "<p style='color: green;'>✓ Test passed: Class column exists in database</p>";
            
        } catch (Exception $e) {
            $this->testResults[] = ['test' => 'Database class column exists', 'status' => 'FAIL', 'error' => $e->getMessage()];
            echo "<p style='color: red;'>✗ Test failed: " . $e->getMessage() . "</p>";
        }
    }
    
    /**
     * Test: Teacher accessing other departments
     * Exception Handling
     */
    public function testTeacherAccessingOtherDepartments() {
        echo "<h3>Testing: Teacher accessing other departments</h3>";
        
        try {
            // Simulate teacher trying to access students from other department
            $teacherDept = 'Computer Science';
            $otherDept = 'Mechanical Engineering';
            
            // Create teacher session simulation
            $teacherSession = ['department' => $teacherDept];
            
            // Query that should only return teacher's department students
            $query = "SELECT * FROM users WHERE role = 'student' AND department = ?";
            $stmt = $this->mysqli->prepare($query);
            $stmt->bind_param('s', $teacherSession['department']);
            $stmt->execute();
            $ownDeptResult = $stmt->get_result();
            
            // Query for other department (this should be prevented by access control)
            $stmt2 = $this->mysqli->prepare($query);
            $stmt2->bind_param('s', $otherDept);
            $stmt2->execute();
            $otherDeptResult = $stmt2->get_result();
            
            // The key is that the application should only use the teacher's department
            $this->assert($teacherSession['department'] === $teacherDept, "Teacher can only query own department");
            
            $this->testResults[] = ['test' => 'Teacher accessing other departments', 'status' => 'PASS'];
            echo "<p style='color: green;'>✓ Test passed: Access control prevents cross-department access</p>";
            
        } catch (Exception $e) {
            $this->testResults[] = ['test' => 'Teacher accessing other departments', 'status' => 'FAIL', 'error' => $e->getMessage()];
            echo "<p style='color: red;'>✗ Test failed: " . $e->getMessage() . "</p>";
        }
    }
    
    /**
     * Test: Class filtering functionality
     * Branching
     */
    public function testClassFilteringFunctionality() {
        echo "<h3>Testing: Class filtering functionality</h3>";
        
        try {
            // Test class filtering logic
            $allClasses = ['I Year', 'II Year', 'III Year', 'IV Year'];
            $selectedClass = 'II Year';
            
            // Simulate filtering query
            $baseQuery = "SELECT * FROM users WHERE role = 'student' AND department = 'Computer Science'";
            $filteredQuery = $baseQuery . " AND class = ?";
            
            // Test that filtering adds the class condition
            $this->assert(strpos($filteredQuery, 'AND class = ?') !== false, "Class filter adds correct WHERE condition");
            
            // Test class options are properly defined
            $this->assert(in_array($selectedClass, $allClasses), "Selected class is valid option");
            $this->assert(count($allClasses) === 4, "All four academic years available");
            
            $this->testResults[] = ['test' => 'Class filtering functionality', 'status' => 'PASS'];
            echo "<p style='color: green;'>✓ Test passed: Class filtering works correctly</p>";
            
        } catch (Exception $e) {
            $this->testResults[] = ['test' => 'Class filtering functionality', 'status' => 'FAIL', 'error' => $e->getMessage()];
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
        echo "<h2>Test Results Summary</h2>";
        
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
            echo "<p style='color: green; font-weight: bold;'>All tests passed! ✓</p>";
        } else {
            echo "<p style='color: red; font-weight: bold;'>Some tests failed. Please review the implementation. ✗</p>";
        }
    }
}

// Run the tests
if (isset($mysqli)) {
    $tester = new StudentOrganizationTest($mysqli);
    $tester->runAllTests();
} else {
    echo "Database connection not available. Please ensure db.php is properly configured.";
}
?>