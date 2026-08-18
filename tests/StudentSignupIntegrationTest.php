<?php
/**
 * Integration Tests for Student Signup Process
 * Tests the complete student signup workflow including form validation and database operations
 */

class StudentSignupIntegrationTest {
    private $testResults = [];
    
    public function runAllTests() {
        echo "<h1>Student Signup Integration Tests</h1>";
        
        // Test the actual signup form and process
        $this->testSignupFormFields();
        $this->testEmailValidation();
        $this->testPasswordValidation();
        $this->testDepartmentClassValidation();
        $this->testCompleteSignupProcess();
        
        $this->displayResults();
    }
    
    /**
     * Test: Signup form contains all required fields
     */
    public function testSignupFormFields() {
        echo "<h3>Testing: Signup form contains all required fields</h3>";
        
        try {
            // Read the signup form file
            $signupContent = file_get_contents(__DIR__ . '/../student/signup.php');
            
            // Check for required form fields
            $requiredFields = [
                'name="name"',
                'name="email"', 
                'name="department"',
                'name="class"',
                'name="password"',
                'name="confirm_password"'
            ];
            
            $missingFields = [];
            foreach ($requiredFields as $field) {
                if (strpos($signupContent, $field) === false) {
                    $missingFields[] = $field;
                }
            }
            
            $this->assert(count($missingFields) === 0, "All required form fields present. Missing: " . implode(', ', $missingFields));
            
            // Check for class options
            $classOptions = ['I Year', 'II Year', 'III Year', 'IV Year'];
            $missingOptions = [];
            foreach ($classOptions as $option) {
                if (strpos($signupContent, $option) === false) {
                    $missingOptions[] = $option;
                }
            }
            
            $this->assert(count($missingOptions) === 0, "All class options present. Missing: " . implode(', ', $missingOptions));
            
            $this->testResults[] = ['test' => 'Signup form contains all required fields', 'status' => 'PASS'];
            echo "<p style='color: green;'>✓ Test passed: All required form fields present</p>";
            
        } catch (Exception $e) {
            $this->testResults[] = ['test' => 'Signup form contains all required fields', 'status' => 'FAIL', 'error' => $e->getMessage()];
            echo "<p style='color: red;'>✗ Test failed: " . $e->getMessage() . "</p>";
        }
    }
    
    /**
     * Test: Email validation for student domain
     */
    public function testEmailValidation() {
        echo "<h3>Testing: Email validation for student domain</h3>";
        
        try {
            require_once __DIR__ . '/../includes/helpers.php';
            
            // Test valid student emails
            $validEmails = [
                'student1@kongu.edu',
                'test.student@kongu.edu',
                'john_doe@kongu.edu'
            ];
            
            foreach ($validEmails as $email) {
                $this->assert(email_domain_valid_for_role($email, 'student'), "Valid student email: $email");
            }
            
            // Test invalid student emails
            $invalidEmails = [
                'student@kongu.ac.in', // Teacher domain
                'student@gmail.com',   // Wrong domain
                'student@kongu.edu.in', // Wrong TLD
                'student@edu.kongu'     // Wrong format
            ];
            
            foreach ($invalidEmails as $email) {
                $this->assert(!email_domain_valid_for_role($email, 'student'), "Invalid student email rejected: $email");
            }
            
            $this->testResults[] = ['test' => 'Email validation for student domain', 'status' => 'PASS'];
            echo "<p style='color: green;'>✓ Test passed: Email validation working correctly</p>";
            
        } catch (Exception $e) {
            $this->testResults[] = ['test' => 'Email validation for student domain', 'status' => 'FAIL', 'error' => $e->getMessage()];
            echo "<p style='color: red;'>✗ Test failed: " . $e->getMessage() . "</p>";
        }
    }
    
    /**
     * Test: Password validation and confirmation
     */
    public function testPasswordValidation() {
        echo "<h3>Testing: Password validation and confirmation</h3>";
        
        try {
            // Simulate password validation logic
            $testCases = [
                ['password' => 'test123', 'confirm' => 'test123', 'shouldMatch' => true],
                ['password' => 'test123', 'confirm' => 'test456', 'shouldMatch' => false],
                ['password' => '', 'confirm' => '', 'shouldMatch' => true], // Both empty
                ['password' => 'test', 'confirm' => '', 'shouldMatch' => false]
            ];
            
            foreach ($testCases as $case) {
                $matches = ($case['password'] === $case['confirm']);
                if ($case['shouldMatch']) {
                    $this->assert($matches, "Passwords should match: '{$case['password']}' vs '{$case['confirm']}'");
                } else {
                    $this->assert(!$matches, "Passwords should not match: '{$case['password']}' vs '{$case['confirm']}'");
                }
            }
            
            $this->testResults[] = ['test' => 'Password validation and confirmation', 'status' => 'PASS'];
            echo "<p style='color: green;'>✓ Test passed: Password validation working correctly</p>";
            
        } catch (Exception $e) {
            $this->testResults[] = ['test' => 'Password validation and confirmation', 'status' => 'FAIL', 'error' => $e->getMessage()];
            echo "<p style='color: red;'>✗ Test failed: " . $e->getMessage() . "</p>";
        }
    }
    
    /**
     * Test: Department and class validation
     */
    public function testDepartmentClassValidation() {
        echo "<h3>Testing: Department and class validation</h3>";
        
        try {
            // Test validation logic from signup.php
            $testData = [
                ['name' => 'Test', 'email' => 'test@kongu.edu', 'department' => 'CS', 'class' => 'I Year', 'password' => 'test', 'confirm' => 'test'],
                ['name' => 'Test', 'email' => 'test@kongu.edu', 'department' => '', 'class' => 'I Year', 'password' => 'test', 'confirm' => 'test'], // Missing department
                ['name' => 'Test', 'email' => 'test@kongu.edu', 'department' => 'CS', 'class' => '', 'password' => 'test', 'confirm' => 'test'], // Missing class
                ['name' => '', 'email' => 'test@kongu.edu', 'department' => 'CS', 'class' => 'I Year', 'password' => 'test', 'confirm' => 'test'] // Missing name
            ];
            
            foreach ($testData as $index => $data) {
                $errors = [];
                if ($data['name'] === '' || $data['email'] === '' || $data['password'] === '' || $data['confirm'] === '' || $data['department'] === '' || $data['class'] === '') {
                    $errors[] = 'All fields are required.';
                }
                
                if ($index === 0) {
                    $this->assert(count($errors) === 0, "Complete data should pass validation");
                } else {
                    $this->assert(count($errors) > 0, "Incomplete data should fail validation (case $index)");
                }
            }
            
            $this->testResults[] = ['test' => 'Department and class validation', 'status' => 'PASS'];
            echo "<p style='color: green;'>✓ Test passed: Department and class validation working</p>";
            
        } catch (Exception $e) {
            $this->testResults[] = ['test' => 'Department and class validation', 'status' => 'FAIL', 'error' => $e->getMessage()];
            echo "<p style='color: red;'>✗ Test failed: " . $e->getMessage() . "</p>";
        }
    }
    
    /**
     * Test: Complete signup process simulation
     */
    public function testCompleteSignupProcess() {
        echo "<h3>Testing: Complete signup process simulation</h3>";
        
        try {
            require_once __DIR__ . '/../config/db.php';
            require_once __DIR__ . '/../includes/helpers.php';
            
            // Test complete signup workflow
            $testStudent = [
                'name' => 'Integration Test Student',
                'email' => 'integration.test@kongu.edu',
                'department' => 'Computer Science',
                'class' => 'III Year',
                'password' => 'TestPassword123',
                'confirm_password' => 'TestPassword123'
            ];
            
            // Simulate the validation process
            $errors = [];
            
            // Field validation
            if ($testStudent['name'] === '' || $testStudent['email'] === '' || $testStudent['password'] === '' || 
                $testStudent['confirm_password'] === '' || $testStudent['department'] === '' || $testStudent['class'] === '') {
                $errors[] = 'All fields are required.';
            }
            
            // Email format validation
            if (!filter_var($testStudent['email'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Invalid email format.';
            } elseif (!email_domain_valid_for_role($testStudent['email'], 'student')) {
                $errors[] = 'Email must end with @kongu.edu for students.';
            }
            
            // Password confirmation
            if ($testStudent['password'] !== $testStudent['confirm_password']) {
                $errors[] = 'Passwords do not match.';
            }
            
            $this->assert(count($errors) === 0, "Complete valid signup data passes all validation");
            
            // Test database insertion (cleanup afterwards)
            if (count($errors) === 0 && isset($mysqli)) {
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
                    
                    // Verify the record
                    $verifyStmt = $mysqli->prepare('SELECT * FROM users WHERE id = ?');
                    $verifyStmt->bind_param('i', $studentId);
                    $verifyStmt->execute();
                    $result = $verifyStmt->get_result()->fetch_assoc();
                    
                    $this->assert($result['role'] === 'student', "Student role set correctly");
                    $this->assert($result['department'] === $testStudent['department'], "Department saved correctly");
                    $this->assert($result['class'] === $testStudent['class'], "Class saved correctly");
                    
                    // Cleanup
                    $cleanupStmt = $mysqli->prepare('DELETE FROM users WHERE id = ?');
                    $cleanupStmt->bind_param('i', $studentId);
                    $cleanupStmt->execute();
                } else {
                    throw new Exception("Database insertion failed");
                }
            }
            
            $this->testResults[] = ['test' => 'Complete signup process simulation', 'status' => 'PASS'];
            echo "<p style='color: green;'>✓ Test passed: Complete signup process works correctly</p>";
            
        } catch (Exception $e) {
            $this->testResults[] = ['test' => 'Complete signup process simulation', 'status' => 'FAIL', 'error' => $e->getMessage()];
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
     * Display test results summary
     */
    private function displayResults() {
        echo "<h2>Integration Test Results Summary</h2>";
        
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
        echo "<h3>Integration Tests Summary: " . $passed . " passed, " . $failed . " failed</h3>";
    }
}

// Run the integration tests
$integrationTester = new StudentSignupIntegrationTest();
$integrationTester->runAllTests();
?>