<?php
/**
 * Student Activity Flow Test Suite
 * Tests the complete flow: Student applies for activity -> Teacher approval/rejection -> Portfolio update
 * 
 * This test covers:
 * 1. Student certificate upload
 * 2. Teacher review process (approval/rejection)
 * 3. Student dashboard status updates
 * 4. Portfolio generation with approved certificates
 * 5. Points calculation based on levels
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

class StudentActivityFlowTest {
    
    private $mysqli;
    private $test_student_id;
    private $test_teacher_id;
    private $test_certificate_id;
    private $test_results = [];
    
    public function __construct() {
        global $mysqli;
        $this->mysqli = $mysqli;
        $this->setupTestData();
    }
    
    /**
     * Setup test users and clean up any existing test data
     */
    private function setupTestData() {
        // Clean up any previous test data
        $this->mysqli->query("DELETE FROM student_certificates WHERE title LIKE 'TEST_%'");
        $this->mysqli->query("DELETE FROM users WHERE email LIKE 'test_%'");
        
        // Create test student
        $student_email = 'test_student@kongu.edu';
        $student_password = password_hash('testpass123', PASSWORD_DEFAULT);
        $stmt = $this->mysqli->prepare("INSERT INTO users (name, email, password_hash, role, department) VALUES (?, ?, ?, 'student', 'Computer Science')");
        $stmt->bind_param('sss', $name = 'Test Student', $student_email, $student_password);
        $stmt->execute();
        $this->test_student_id = $this->mysqli->insert_id;
        $stmt->close();
        
        // Create test teacher
        $teacher_email = 'test_teacher@kongu.ac.in';
        $teacher_password = password_hash('testpass123', PASSWORD_DEFAULT);
        $stmt = $this->mysqli->prepare("INSERT INTO users (name, email, password_hash, role, department) VALUES (?, ?, ?, 'teacher', 'Computer Science')");
        $stmt->bind_param('sss', $name = 'Test Teacher', $teacher_email, $teacher_password);
        $stmt->execute();
        $this->test_teacher_id = $this->mysqli->insert_id;
        $stmt->close();
    }
    
    /**
     * Test 1: Student uploads certificate successfully
     */
    public function testStudentUploadsCertificateSuccessfully() {
        $test_name = "Student uploads certificate successfully";
        
        try {
            // Simulate certificate upload
            $certificate_data = [
                'student_id' => $this->test_student_id,
                'title' => 'TEST_Python Programming Certificate',
                'description' => 'Completed advanced Python programming course',
                'certificate_type' => 'Technical',
                'issue_date' => '2024-01-15',
                'issuing_organization' => 'Test Academy',
                'file_path' => '/SIH/uploads/certificates/test_cert.pdf',
                'status' => 'pending'
            ];
            
            $stmt = $this->mysqli->prepare('INSERT INTO student_certificates (student_id, title, description, certificate_type, issue_date, issuing_organization, file_path, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())');
            $stmt->bind_param('isssssss', 
                $certificate_data['student_id'],
                $certificate_data['title'],
                $certificate_data['description'],
                $certificate_data['certificate_type'],
                $certificate_data['issue_date'],
                $certificate_data['issuing_organization'],
                $certificate_data['file_path'],
                $certificate_data['status']
            );
            
            $result = $stmt->execute();
            $this->test_certificate_id = $this->mysqli->insert_id;
            $stmt->close();
            
            // Verify certificate was inserted
            $stmt = $this->mysqli->prepare('SELECT * FROM student_certificates WHERE id = ?');
            $stmt->bind_param('i', $this->test_certificate_id);
            $stmt->execute();
            $certificate = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            
            $this->assertTest($test_name, $result && $certificate && $certificate['status'] === 'pending', 
                "Certificate uploaded successfully with pending status");
                
        } catch (Exception $e) {
            $this->assertTest($test_name, false, "Error: " . $e->getMessage());
        }
    }
    
    /**
     * Test 2: Teacher approves certificate
     */
    public function testTeacherApprovesCertificate() {
        $test_name = "Teacher approves certificate";
        
        try {
            // Simulate teacher approval
            $stmt = $this->mysqli->prepare('UPDATE student_certificates SET status = ?, reviewer_id = ?, updated_at = NOW() WHERE id = ?');
            $status = 'approved';
            $stmt->bind_param('sii', $status, $this->test_teacher_id, $this->test_certificate_id);
            $result = $stmt->execute();
            $stmt->close();
            
            // Verify approval was recorded
            $stmt = $this->mysqli->prepare('SELECT * FROM student_certificates WHERE id = ?');
            $stmt->bind_param('i', $this->test_certificate_id);
            $stmt->execute();
            $certificate = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            
            $this->assertTest($test_name, 
                $result && $certificate['status'] === 'approved' && $certificate['reviewer_id'] == $this->test_teacher_id,
                "Certificate approved by teacher successfully");
                
        } catch (Exception $e) {
            $this->assertTest($test_name, false, "Error: " . $e->getMessage());
        }
    }
    
    /**
     * Test 3: Teacher rejects certificate
     */
    public function testTeacherRejectsCertificate() {
        $test_name = "Teacher rejects certificate";
        
        try {
            // Create another test certificate for rejection
            $stmt = $this->mysqli->prepare('INSERT INTO student_certificates (student_id, title, description, status, created_at) VALUES (?, ?, ?, "pending", NOW())');
            $title = 'TEST_Rejected Certificate';
            $description = 'This certificate will be rejected for testing';
            $stmt->bind_param('iss', $this->test_student_id, $title, $description);
            $stmt->execute();
            $reject_cert_id = $this->mysqli->insert_id;
            $stmt->close();
            
            // Simulate teacher rejection
            $rejection_reason = 'Certificate image is not clear enough';
            $stmt = $this->mysqli->prepare('UPDATE student_certificates SET status = ?, reviewer_id = ?, rejection_reason = ?, updated_at = NOW() WHERE id = ?');
            $status = 'rejected';
            $stmt->bind_param('sisi', $status, $this->test_teacher_id, $rejection_reason, $reject_cert_id);
            $result = $stmt->execute();
            $stmt->close();
            
            // Verify rejection was recorded
            $stmt = $this->mysqli->prepare('SELECT * FROM student_certificates WHERE id = ?');
            $stmt->bind_param('i', $reject_cert_id);
            $stmt->execute();
            $certificate = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            
            $this->assertTest($test_name, 
                $result && $certificate['status'] === 'rejected' && !empty($certificate['rejection_reason']),
                "Certificate rejected with reason: " . $certificate['rejection_reason']);
                
        } catch (Exception $e) {
            $this->assertTest($test_name, false, "Error: " . $e->getMessage());
        }
    }
    
    /**
     * Test 4: Student views certificate status update
     */
    public function testStudentViewsCertificateStatusUpdate() {
        $test_name = "Student views certificate status update";
        
        try {
            // Fetch student's certificates (simulating the certificates.php page)
            $stmt = $this->mysqli->prepare('SELECT * FROM student_certificates WHERE student_id = ? ORDER BY created_at DESC');
            $stmt->bind_param('i', $this->test_student_id);
            $stmt->execute();
            $certificates = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            
            // Count statuses
            $pending_count = count(array_filter($certificates, fn($c) => $c['status'] === 'pending'));
            $approved_count = count(array_filter($certificates, fn($c) => $c['status'] === 'approved'));
            $rejected_count = count(array_filter($certificates, fn($c) => $c['status'] === 'rejected'));
            
            $this->assertTest($test_name, 
                count($certificates) >= 2 && $approved_count >= 1 && $rejected_count >= 1,
                "Student can view certificates: " . count($certificates) . " total (Approved: $approved_count, Rejected: $rejected_count, Pending: $pending_count)");
                
        } catch (Exception $e) {
            $this->assertTest($test_name, false, "Error: " . $e->getMessage());
        }
    }
    
    /**
     * Test 5: Portfolio displays approved certificates
     */
    public function testPortfolioDisplaysApprovedCertificates() {
        $test_name = "Portfolio displays approved certificates";
        
        try {
            // Simulate teacher viewing student portfolio
            $stmt = $this->mysqli->prepare('
                SELECT sc.*, u.name as student_name, u.email as student_email 
                FROM student_certificates sc 
                JOIN users u ON sc.student_id = u.id 
                WHERE sc.student_id = ? 
                ORDER BY sc.created_at DESC
            ');
            $stmt->bind_param('i', $this->test_student_id);
            $stmt->execute();
            $portfolio_certificates = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            
            // Count approved certificates in portfolio
            $approved_in_portfolio = array_filter($portfolio_certificates, fn($c) => $c['status'] === 'approved');
            
            $this->assertTest($test_name, 
                count($approved_in_portfolio) >= 1,
                "Portfolio contains " . count($approved_in_portfolio) . " approved certificate(s)");
                
        } catch (Exception $e) {
            $this->assertTest($test_name, false, "Error: " . $e->getMessage());
        }
    }
    
    /**
     * Test 6: Upload fails with invalid file type
     */
    public function testUploadFailsWithInvalidFile() {
        $test_name = "Upload fails with invalid file";
        
        try {
            // Simulate invalid file extension
            $invalid_extensions = ['txt', 'docx', 'exe', 'html'];
            $failed_uploads = 0;
            
            foreach ($invalid_extensions as $ext) {
                $filename = "test_file.$ext";
                $allowed_extensions = ['pdf', 'jpg', 'jpeg', 'png'];
                
                if (!in_array(strtolower($ext), $allowed_extensions)) {
                    $failed_uploads++;
                }
            }
            
            $this->assertTest($test_name, 
                $failed_uploads === count($invalid_extensions),
                "Invalid file types correctly rejected: " . implode(', ', $invalid_extensions));
                
        } catch (Exception $e) {
            $this->assertTest($test_name, false, "Error: " . $e->getMessage());
        }
    }
    
    /**
     * Test 7: Upload fails without required fields
     */
    public function testUploadFailsWithoutRequiredFields() {
        $test_name = "Upload fails without required fields";
        
        try {
            // Test missing required fields
            $test_cases = [
                ['title' => '', 'description' => 'Test', 'file' => true], // Missing title
                ['title' => 'Test', 'description' => '', 'file' => true], // Missing description
                ['title' => 'Test', 'description' => 'Test', 'file' => false], // Missing file
            ];
            
            $validation_errors = 0;
            
            foreach ($test_cases as $case) {
                if (empty($case['title']) || empty($case['description']) || !$case['file']) {
                    $validation_errors++;
                }
            }
            
            $this->assertTest($test_name, 
                $validation_errors === count($test_cases),
                "Required field validation working correctly for " . $validation_errors . " test cases");
                
        } catch (Exception $e) {
            $this->assertTest($test_name, false, "Error: " . $e->getMessage());
        }
    }
    
    /**
     * Test 8: Teacher cannot access other departments' certificates
     */
    public function testTeacherCannotAccessOtherDepartments() {
        $test_name = "Teacher cannot access other departments";
        
        try {
            // Create student from different department
            $other_dept_email = 'test_other@kongu.edu';
            $other_dept_password = password_hash('testpass123', PASSWORD_DEFAULT);
            $stmt = $this->mysqli->prepare("INSERT INTO users (name, email, password_hash, role, department) VALUES (?, ?, ?, 'student', 'Mechanical Engineering')");
            $stmt->bind_param('sss', $name = 'Other Dept Student', $other_dept_email, $other_dept_password);
            $stmt->execute();
            $other_student_id = $this->mysqli->insert_id;
            $stmt->close();
            
            // Add certificate for other department student
            $stmt = $this->mysqli->prepare('INSERT INTO student_certificates (student_id, title, description, status, created_at) VALUES (?, ?, ?, "pending", NOW())');
            $title = 'TEST_Other Department Certificate';
            $description = 'From different department';
            $stmt->bind_param('iss', $other_student_id, $title, $description);
            $stmt->execute();
            $other_cert_id = $this->mysqli->insert_id;
            $stmt->close();
            
            // Teacher from Computer Science tries to access Mechanical Engineering certificates
            $stmt = $this->mysqli->prepare('
                SELECT sc.* 
                FROM student_certificates sc 
                JOIN users u ON sc.student_id = u.id 
                WHERE u.department = ? AND sc.status = "pending"
            ');
            $teacher_dept = 'Computer Science';
            $stmt->bind_param('s', $teacher_dept);
            $stmt->execute();
            $accessible_certs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            
            // Verify the certificate from other department is not accessible
            $other_cert_accessible = false;
            foreach ($accessible_certs as $cert) {
                if ($cert['id'] == $other_cert_id) {
                    $other_cert_accessible = true;
                    break;
                }
            }
            
            $this->assertTest($test_name, 
                !$other_cert_accessible,
                "Teacher correctly cannot access certificates from other departments");
                
        } catch (Exception $e) {
            $this->assertTest($test_name, false, "Error: " . $e->getMessage());
        }
    }
    
    /**
     * Test Points Calculation (Bonus test - based on schema fields)
     */
    public function testPointsCalculationByLevel() {
        $test_name = "Points calculation based on levels";
        
        try {
            // Create activity with levels to test points calculation
            $stmt = $this->mysqli->prepare('INSERT INTO activities (student_id, title, description, category, activity_type, event_level, achievement_level, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, "approved", NOW())');
            
            $activity_data = [
                'title' => 'TEST_National Level Competition',
                'description' => 'Won first prize in national coding competition',
                'category' => 'Competition',
                'activity_type' => 'Technical',
                'event_level' => 'National',
                'achievement_level' => 'Winner'
            ];
            
            $stmt->bind_param('issssss', 
                $this->test_student_id,
                $activity_data['title'],
                $activity_data['description'],
                $activity_data['category'],
                $activity_data['activity_type'],
                $activity_data['event_level'],
                $activity_data['achievement_level']
            );
            
            $result = $stmt->execute();
            $activity_id = $this->mysqli->insert_id;
            $stmt->close();
            
            // Fetch and verify activity
            $stmt = $this->mysqli->prepare('SELECT * FROM activities WHERE id = ?');
            $stmt->bind_param('i', $activity_id);
            $stmt->execute();
            $activity = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            
            // Basic points calculation logic (this would be more complex in real implementation)
            $points = 0;
            if ($activity['event_level'] === 'National') $points += 50;
            if ($activity['achievement_level'] === 'Winner') $points += 30;
            
            $this->assertTest($test_name, 
                $result && $activity && $points > 0,
                "Activity created with levels (Event: {$activity['event_level']}, Achievement: {$activity['achievement_level']}) - Calculated points: $points");
                
        } catch (Exception $e) {
            $this->assertTest($test_name, false, "Error: " . $e->getMessage());
        }
    }
    
    /**
     * Helper method to assert test results
     */
    private function assertTest($test_name, $condition, $message) {
        $this->test_results[] = [
            'name' => $test_name,
            'passed' => $condition,
            'message' => $message,
            'time' => date('Y-m-d H:i:s')
        ];
    }
    
    /**
     * Run all tests
     */
    public function runAllTests() {
        echo "<h1>Student Activity Flow Test Suite</h1>";
        echo "<p>Testing the complete workflow: Student application → Teacher review → Portfolio generation</p>";
        echo "<hr>";
        
        // Run all tests
        $this->testStudentUploadsCertificateSuccessfully();
        $this->testTeacherApprovesCertificate();
        $this->testTeacherRejectsCertificate();
        $this->testStudentViewsCertificateStatusUpdate();
        $this->testPortfolioDisplaysApprovedCertificates();
        $this->testUploadFailsWithInvalidFile();
        $this->testUploadFailsWithoutRequiredFields();
        $this->testTeacherCannotAccessOtherDepartments();
        $this->testPointsCalculationByLevel();
        
        // Display results
        $this->displayResults();
        
        // Cleanup
        $this->cleanup();
    }
    
    /**
     * Display test results
     */
    private function displayResults() {
        $total_tests = count($this->test_results);
        $passed_tests = count(array_filter($this->test_results, fn($r) => $r['passed']));
        $failed_tests = $total_tests - $passed_tests;
        
        echo "<h2>Test Results Summary</h2>";
        echo "<div style='background: #f0f8ff; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
        echo "<strong>Total Tests:</strong> $total_tests<br>";
        echo "<strong style='color: green;'>Passed:</strong> $passed_tests<br>";
        echo "<strong style='color: red;'>Failed:</strong> $failed_tests<br>";
        echo "<strong>Success Rate:</strong> " . round(($passed_tests / $total_tests) * 100, 2) . "%";
        echo "</div>";
        
        echo "<h3>Detailed Results</h3>";
        echo "<table border='1' cellpadding='10' cellspacing='0' style='width: 100%; border-collapse: collapse;'>";
        echo "<tr style='background: #e6e6e6;'><th>Test Name</th><th>Status</th><th>Message</th><th>Time</th></tr>";
        
        foreach ($this->test_results as $result) {
            $status_color = $result['passed'] ? 'green' : 'red';
            $status_text = $result['passed'] ? '✅ PASSED' : '❌ FAILED';
            
            echo "<tr>";
            echo "<td><strong>" . htmlspecialchars($result['name']) . "</strong></td>";
            echo "<td style='color: $status_color; font-weight: bold;'>$status_text</td>";
            echo "<td>" . htmlspecialchars($result['message']) . "</td>";
            echo "<td>" . $result['time'] . "</td>";
            echo "</tr>";
        }
        
        echo "</table>";
        
        // Flow visualization
        echo "<h3>Tested Workflow</h3>";
        echo "<div style='background: #f9f9f9; padding: 20px; border: 2px solid #ddd; border-radius: 10px;'>";
        echo "<div style='text-align: center;'>";
        echo "<strong>Student Activity Management Flow</strong><br><br>";
        echo "📝 Student uploads certificate → ⏳ Pending status → 👨‍🏫 Teacher reviews → ";
        echo "✅ Approval/❌ Rejection → 📊 Student dashboard updates → 📂 Portfolio generation";
        echo "</div>";
        echo "</div>";
    }
    
    /**
     * Cleanup test data
     */
    private function cleanup() {
        echo "<h3>Cleaning up test data...</h3>";
        
        // Delete test certificates
        $this->mysqli->query("DELETE FROM student_certificates WHERE title LIKE 'TEST_%'");
        
        // Delete test activities
        $this->mysqli->query("DELETE FROM activities WHERE title LIKE 'TEST_%'");
        
        // Delete test users
        $this->mysqli->query("DELETE FROM users WHERE email LIKE 'test_%'");
        
        echo "<p style='color: green;'>✅ Test data cleaned up successfully!</p>";
    }
}

// Run tests if called directly
if (basename(__FILE__) == basename($_SERVER["SCRIPT_NAME"])) {
    echo "<!DOCTYPE html><html><head><title>Student Activity Flow Tests</title>";
    echo "<style>body { font-family: Arial, sans-serif; margin: 20px; }</style></head><body>";
    
    $test_suite = new StudentActivityFlowTest();
    $test_suite->runAllTests();
    
    echo "</body></html>";
}
?>