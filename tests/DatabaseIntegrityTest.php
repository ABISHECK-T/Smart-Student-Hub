<?php
/**
 * Database Integrity Test Suite
 * Tests database schema, relationships, and data consistency
 */

require_once __DIR__ . '/../config/db.php';

class DatabaseIntegrityTest {
    
    private $mysqli;
    private $test_results = [];
    
    public function __construct() {
        global $mysqli;
        $this->mysqli = $mysqli;
    }
    
    /**
     * Test database connection
     */
    public function testDatabaseConnection() {
        $test_name = "Database connection";
        
        try {
            $result = $this->mysqli->query("SELECT 1");
            $this->assertTest($test_name, $result !== false, "Database connection successful");
        } catch (Exception $e) {
            $this->assertTest($test_name, false, "Connection failed: " . $e->getMessage());
        }
    }
    
    /**
     * Test required tables exist
     */
    public function testRequiredTablesExist() {
        $test_name = "Required tables exist";
        
        try {
            $required_tables = ['users', 'activities', 'student_certificates', 'student_marks'];
            $missing_tables = [];
            
            foreach ($required_tables as $table) {
                $result = $this->mysqli->query("SHOW TABLES LIKE '$table'");
                if ($result->num_rows === 0) {
                    $missing_tables[] = $table;
                }
            }
            
            $this->assertTest($test_name, empty($missing_tables), 
                empty($missing_tables) ? "All required tables exist" : "Missing tables: " . implode(', ', $missing_tables));
                
        } catch (Exception $e) {
            $this->assertTest($test_name, false, "Error: " . $e->getMessage());
        }
    }
    
    /**
     * Test foreign key relationships
     */
    public function testForeignKeyRelationships() {
        $test_name = "Foreign key relationships";
        
        try {
            // Test activities table foreign keys
            $activities_fk = $this->mysqli->query("
                SELECT COUNT(*) as count FROM information_schema.KEY_COLUMN_USAGE 
                WHERE TABLE_NAME = 'activities' AND CONSTRAINT_NAME LIKE '%fk_%'
            ");
            $activities_fk_count = $activities_fk->fetch_assoc()['count'];
            
            // Test certificates table foreign keys
            $certificates_fk = $this->mysqli->query("
                SELECT COUNT(*) as count FROM information_schema.KEY_COLUMN_USAGE 
                WHERE TABLE_NAME = 'student_certificates' AND CONSTRAINT_NAME LIKE '%fk_%'
            ");
            $certificates_fk_count = $certificates_fk->fetch_assoc()['count'];
            
            $this->assertTest($test_name, $activities_fk_count >= 2 && $certificates_fk_count >= 2,
                "Foreign key constraints in place (Activities: $activities_fk_count, Certificates: $certificates_fk_count)");
                
        } catch (Exception $e) {
            $this->assertTest($test_name, false, "Error: " . $e->getMessage());
        }
    }
    
    /**
     * Test data consistency
     */
    public function testDataConsistency() {
        $test_name = "Data consistency checks";
        
        try {
            // Check for orphaned activities (activities without valid students)
            $orphaned_activities = $this->mysqli->query("
                SELECT COUNT(*) as count FROM activities a 
                LEFT JOIN users u ON a.student_id = u.id 
                WHERE u.id IS NULL
            ");
            $orphaned_count = $orphaned_activities->fetch_assoc()['count'];
            
            // Check for orphaned certificates
            $orphaned_certificates = $this->mysqli->query("
                SELECT COUNT(*) as count FROM student_certificates sc 
                LEFT JOIN users u ON sc.student_id = u.id 
                WHERE u.id IS NULL
            ");
            $orphaned_certs_count = $orphaned_certificates->fetch_assoc()['count'];
            
            // Check for invalid status values
            $invalid_statuses = $this->mysqli->query("
                SELECT COUNT(*) as count FROM activities 
                WHERE status NOT IN ('pending', 'approved', 'rejected')
            ");
            $invalid_status_count = $invalid_statuses->fetch_assoc()['count'];
            
            $consistency_issues = $orphaned_count + $orphaned_certs_count + $invalid_status_count;
            
            $this->assertTest($test_name, $consistency_issues === 0,
                $consistency_issues === 0 ? "No data consistency issues found" : 
                "Found issues: $orphaned_count orphaned activities, $orphaned_certs_count orphaned certificates, $invalid_status_count invalid statuses");
                
        } catch (Exception $e) {
            $this->assertTest($test_name, false, "Error: " . $e->getMessage());
        }
    }
    
    /**
     * Test schema updates (new columns)
     */
    public function testSchemaUpdates() {
        $test_name = "Schema updates and new columns";
        
        try {
            // Check if new activity columns exist
            $activity_columns = $this->mysqli->query("DESCRIBE activities");
            $column_names = [];
            while ($row = $activity_columns->fetch_assoc()) {
                $column_names[] = $row['Field'];
            }
            
            $required_new_columns = ['activity_type', 'event_level', 'achievement_level'];
            $missing_columns = array_diff($required_new_columns, $column_names);
            
            $this->assertTest($test_name, empty($missing_columns),
                empty($missing_columns) ? "All new columns present" : "Missing columns: " . implode(', ', $missing_columns));
                
        } catch (Exception $e) {
            $this->assertTest($test_name, false, "Error: " . $e->getMessage());
        }
    }
    
    /**
     * Test index performance
     */
    public function testDatabaseIndexes() {
        $test_name = "Database indexes for performance";
        
        try {
            // Check for indexes on commonly queried columns
            $indexes = $this->mysqli->query("
                SELECT TABLE_NAME, INDEX_NAME, COLUMN_NAME 
                FROM information_schema.STATISTICS 
                WHERE TABLE_SCHEMA = DATABASE() 
                AND TABLE_NAME IN ('activities', 'student_certificates', 'users')
                AND INDEX_NAME != 'PRIMARY'
            ");
            
            $index_count = $indexes->num_rows;
            
            $this->assertTest($test_name, $index_count >= 4,
                "Database has $index_count performance indexes");
                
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
     * Run all database tests
     */
    public function runAllTests() {
        echo "<h2>Database Integrity Test Suite</h2>";
        
        $this->testDatabaseConnection();
        $this->testRequiredTablesExist();
        $this->testForeignKeyRelationships();
        $this->testDataConsistency();
        $this->testSchemaUpdates();
        $this->testDatabaseIndexes();
        
        $this->displayResults();
    }
    
    /**
     * Display test results
     */
    private function displayResults() {
        $total_tests = count($this->test_results);
        $passed_tests = count(array_filter($this->test_results, fn($r) => $r['passed']));
        
        echo "<p><strong>Database Tests:</strong> $passed_tests/$total_tests passed</p>";
        
        foreach ($this->test_results as $result) {
            $status = $result['passed'] ? '✅' : '❌';
            echo "<p>$status <strong>" . htmlspecialchars($result['name']) . ":</strong> " . htmlspecialchars($result['message']) . "</p>";
        }
    }
}
?>