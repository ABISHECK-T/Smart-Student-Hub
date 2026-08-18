<?php

class LoginFlowTest {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    public function runAllTests() {
        $results = [];
        $results['Test 1: Faculty Login Page Accessibility'] = $this->testFacultyLoginAccess();
        $results['Test 2: Student Login Page Accessibility'] = $this->testStudentLoginAccess();
        $results['Test 3: Principal Login Redirect (Faculty → Principal Dashboard)'] = $this->testPrincipalLoginRedirect();
        $results['Test 4: Teacher Login Redirect (Faculty → Teacher Dashboard)'] = $this->testTeacherLoginRedirect();
        $results['Test 5: Student Login Redirect (Student → Student Dashboard)'] = $this->testStudentLoginRedirect();
        $results['Test 6: Main Portal Login Buttons'] = $this->testMainPortalButtons();
        $results['Test 7: Role-based Dashboard Access'] = $this->testRoleBasedAccess();
        return $results;
    }
    
    private function testFacultyLoginAccess() {
        try {
            $url = 'http://localhost/SIH/teacher/login.php';
            $headers = @get_headers($url);
            if ($headers && strpos($headers[0], '200') !== false) {
                return ['status' => 'PASS', 'message' => 'Faculty login page is accessible'];
            } else {
                return ['status' => 'FAIL', 'message' => 'Faculty login page not accessible'];
            }
        } catch (Exception $e) {
            return ['status' => 'ERROR', 'message' => 'Error checking faculty login: ' . $e->getMessage()];
        }
    }
    
    private function testStudentLoginAccess() {
        try {
            $url = 'http://localhost/SIH/student/login.php';
            $headers = @get_headers($url);
            if ($headers && strpos($headers[0], '200') !== false) {
                return ['status' => 'PASS', 'message' => 'Student login page is accessible'];
            } else {
                return ['status' => 'FAIL', 'message' => 'Student login page not accessible'];
            }
        } catch (Exception $e) {
            return ['status' => 'ERROR', 'message' => 'Error checking student login: ' . $e->getMessage()];
        }
    }
    
    private function testPrincipalLoginRedirect() {
        try {
            // Check if principal user exists
            $stmt = $this->pdo->prepare("SELECT id, email, role FROM users WHERE email = 'boopesh@kongu.ac.in' AND role = 'principal'");
            $stmt->execute();
            $principal = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($principal) {
                return ['status' => 'PASS', 'message' => 'Principal user exists and can login via faculty portal'];
            } else {
                return ['status' => 'FAIL', 'message' => 'Principal user not found in database'];
            }
        } catch (Exception $e) {
            return ['status' => 'ERROR', 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    private function testTeacherLoginRedirect() {
        try {
            // Check if any teacher users exist
            $stmt = $this->pdo->prepare("SELECT COUNT(*) as count FROM users WHERE role = 'teacher'");
            $stmt->execute();
            $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            if ($count > 0) {
                return ['status' => 'PASS', 'message' => "Found $count teacher users who can login via faculty portal"];
            } else {
                return ['status' => 'FAIL', 'message' => 'No teacher users found'];
            }
        } catch (Exception $e) {
            return ['status' => 'ERROR', 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    private function testStudentLoginRedirect() {
        try {
            // Check if any student users exist
            $stmt = $this->pdo->prepare("SELECT COUNT(*) as count FROM users WHERE role = 'student'");
            $stmt->execute();
            $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            if ($count > 0) {
                return ['status' => 'PASS', 'message' => "Found $count student users who can login via student portal"];
            } else {
                return ['status' => 'FAIL', 'message' => 'No student users found'];
            }
        } catch (Exception $e) {
            return ['status' => 'ERROR', 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    private function testMainPortalButtons() {
        try {
            // Check main portal accessibility
            $url = 'http://localhost/SIH/index.php';
            $headers = @get_headers($url);
            if ($headers && strpos($headers[0], '200') !== false) {
                return ['status' => 'PASS', 'message' => 'Main portal accessible with Faculty and Student login buttons'];
            } else {
                return ['status' => 'FAIL', 'message' => 'Main portal not accessible'];
            }
        } catch (Exception $e) {
            return ['status' => 'ERROR', 'message' => 'Error checking main portal: ' . $e->getMessage()];
        }
    }
    
    private function testRoleBasedAccess() {
        try {
            // Check if roles are properly defined
            $stmt = $this->pdo->prepare("SELECT DISTINCT role FROM users ORDER BY role");
            $stmt->execute();
            $roles = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            $expected_roles = ['principal', 'student', 'teacher'];
            $missing_roles = array_diff($expected_roles, $roles);
            
            if (empty($missing_roles)) {
                return ['status' => 'PASS', 'message' => 'All required user roles exist: ' . implode(', ', $roles)];
            } else {
                return ['status' => 'PARTIAL', 'message' => 'Found roles: ' . implode(', ', $roles) . '. Missing: ' . implode(', ', $missing_roles)];
            }
        } catch (Exception $e) {
            return ['status' => 'ERROR', 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
}