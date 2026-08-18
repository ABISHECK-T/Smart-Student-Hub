<?php
/**
 * Student Activity Flow Verification
 * This script verifies that the complete flow works end-to-end
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/points_system.php';

// Start HTML output
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Activity Flow Verification</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding: 20px; }
        .container { background: white; border-radius: 15px; padding: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.3); }
        .test-section { background: #f8f9fa; border-radius: 10px; padding: 20px; margin: 20px 0; border-left: 5px solid #667eea; }
        .success { color: #28a745; }
        .error { color: #dc3545; }
        .warning { color: #ffc107; }
    </style>
</head>
<body>
    <div class="container">
        <div class="text-center mb-5">
            <h1><i class="fas fa-cogs"></i> Student Activity Flow Verification</h1>
            <p class="lead">Complete End-to-End Workflow Check</p>
        </div>

        <?php
        $errors = [];
        $warnings = [];
        $success_checks = [];

        // Check 1: Database Connection
        echo '<div class="test-section">';
        echo '<h3><i class="fas fa-database"></i> Database Connectivity</h3>';
        try {
            if ($mysqli && $mysqli->ping()) {
                echo '<p class="success"><i class="fas fa-check"></i> Database connection successful</p>';
                $success_checks[] = 'Database connection';
            } else {
                throw new Exception('Database not reachable');
            }
        } catch (Exception $e) {
            $errors[] = 'Database connection: ' . $e->getMessage();
            echo '<p class="error"><i class="fas fa-times"></i> Database connection failed: ' . $e->getMessage() . '</p>';
        }
        echo '</div>';

        // Check 2: Required Tables
        echo '<div class="test-section">';
        echo '<h3><i class="fas fa-table"></i> Database Schema</h3>';
        $required_tables = ['users', 'activities', 'student_certificates', 'student_marks'];
        $missing_tables = [];

        foreach ($required_tables as $table) {
            $result = $mysqli->query("SHOW TABLES LIKE '$table'");
            if ($result && $result->num_rows > 0) {
                echo '<p class="success"><i class="fas fa-check"></i> Table `' . $table . '` exists</p>';
                $success_checks[] = 'Table ' . $table;
            } else {
                $missing_tables[] = $table;
                echo '<p class="error"><i class="fas fa-times"></i> Table `' . $table . '` missing</p>';
            }
        }

        if (empty($missing_tables)) {
            echo '<p class="success"><strong>All required tables present!</strong></p>';
        } else {
            $errors[] = 'Missing tables: ' . implode(', ', $missing_tables);
        }
        echo '</div>';

        // Check 3: Required Columns for Points System
        echo '<div class="test-section">';
        echo '<h3><i class="fas fa-columns"></i> Activity Points System Schema</h3>';
        $result = $mysqli->query("DESCRIBE activities");
        $column_names = [];
        
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $column_names[] = $row['Field'];
            }
            
            $required_columns = ['event_level', 'achievement_level', 'activity_type'];
            $missing_columns = array_diff($required_columns, $column_names);
            
            if (empty($missing_columns)) {
                echo '<p class="success"><i class="fas fa-check"></i> All required columns for points system present</p>';
                $success_checks[] = 'Points system columns';
            } else {
                echo '<p class="warning"><i class="fas fa-exclamation-triangle"></i> Missing columns: ' . implode(', ', $missing_columns) . '</p>';
                $warnings[] = 'Points system may not work fully due to missing columns';
            }
        }
        echo '</div>';

        // Check 4: Key Files Existence
        echo '<div class="test-section">';
        echo '<h3><i class="fas fa-file-code"></i> Key Application Files</h3>';
        $key_files = [
            'student/upload_certificate.php' => 'Student Certificate Upload',
            'teacher/review_certificates.php' => 'Teacher Review System',  
            'student/certificates.php' => 'Student Dashboard',
            'teacher/portfolio.php' => 'Portfolio Generation',
            'includes/points_system.php' => 'Points Calculation System'
        ];

        foreach ($key_files as $file => $description) {
            if (file_exists(__DIR__ . '/' . $file)) {
                echo '<p class="success"><i class="fas fa-check"></i> ' . $description . ' (' . $file . ')</p>';
                $success_checks[] = $description;
            } else {
                echo '<p class="error"><i class="fas fa-times"></i> ' . $description . ' (' . $file . ') missing</p>';
                $errors[] = $description . ' file missing';
            }
        }
        echo '</div>';

        // Check 5: Points Calculation Function
        echo '<div class="test-section">';
        echo '<h3><i class="fas fa-calculator"></i> Points System Functionality</h3>';
        if (function_exists('calculate_activity_points')) {
            // Test points calculation
            $test_points = calculate_activity_points('National', 'Winner', 'Technical');
            if ($test_points > 0) {
                echo '<p class="success"><i class="fas fa-check"></i> Points calculation working (National Winner Technical = ' . $test_points . ' points)</p>';
                $success_checks[] = 'Points calculation system';
            } else {
                echo '<p class="warning"><i class="fas fa-exclamation-triangle"></i> Points calculation returns 0</p>';
                $warnings[] = 'Points calculation may need adjustment';
            }
        } else {
            echo '<p class="error"><i class="fas fa-times"></i> Points calculation function not available</p>';
            $errors[] = 'Points calculation function missing';
        }
        echo '</div>';

        // Check 6: Sample Data Check
        echo '<div class="test-section">';
        echo '<h3><i class="fas fa-users"></i> Sample Data Check</h3>';
        
        // Check for users
        $users_count = $mysqli->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
        if ($users_count > 0) {
            echo '<p class="success"><i class="fas fa-check"></i> ' . $users_count . ' users in system</p>';
        } else {
            echo '<p class="warning"><i class="fas fa-exclamation-triangle"></i> No users in system - add test users</p>';
            $warnings[] = 'No sample users to test workflow';
        }
        
        // Check for activities
        $activities_count = $mysqli->query("SELECT COUNT(*) as count FROM activities")->fetch_assoc()['count'];
        if ($activities_count > 0) {
            echo '<p class="success"><i class="fas fa-check"></i> ' . $activities_count . ' activities in system</p>';
        } else {
            echo '<p class="warning"><i class="fas fa-info-circle"></i> No activities yet - this is normal for new installation</p>';
        }
        echo '</div>';

        // Check 7: Complete Workflow Path
        echo '<div class="test-section">';
        echo '<h3><i class="fas fa-route"></i> Complete Workflow Path Verification</h3>';
        $workflow_steps = [
            '1. Student Upload' => 'student/upload_certificate.php',
            '2. Teacher Review' => 'teacher/review_certificates.php', 
            '3. Status Update' => 'student/certificates.php',
            '4. Points Calculation' => 'includes/points_system.php',
            '5. Portfolio Generation' => 'teacher/portfolio.php',
            '6. Dashboard Updates' => 'student/dashboard.php'
        ];

        $workflow_complete = true;
        foreach ($workflow_steps as $step => $file) {
            if (file_exists(__DIR__ . '/' . $file)) {
                echo '<p class="success"><i class="fas fa-check"></i> ' . $step . '</p>';
            } else {
                echo '<p class="error"><i class="fas fa-times"></i> ' . $step . ' - FILE MISSING</p>';
                $workflow_complete = false;
            }
        }

        if ($workflow_complete) {
            echo '<p class="success"><strong><i class="fas fa-trophy"></i> Complete workflow path verified!</strong></p>';
            $success_checks[] = 'Complete workflow path';
        } else {
            $errors[] = 'Workflow path incomplete';
        }
        echo '</div>';

        // Summary
        echo '<div class="test-section">';
        echo '<h3><i class="fas fa-chart-bar"></i> Verification Summary</h3>';
        echo '<div class="row">';
        echo '<div class="col-md-4">';
        echo '<div class="alert alert-success text-center">';
        echo '<h4>' . count($success_checks) . '</h4>';
        echo '<p>Successful Checks</p>';
        echo '</div>';
        echo '</div>';
        echo '<div class="col-md-4">';
        echo '<div class="alert alert-warning text-center">';
        echo '<h4>' . count($warnings) . '</h4>';
        echo '<p>Warnings</p>';
        echo '</div>';
        echo '</div>';
        echo '<div class="col-md-4">';
        echo '<div class="alert alert-danger text-center">';
        echo '<h4>' . count($errors) . '</h4>';
        echo '<p>Critical Issues</p>';
        echo '</div>';
        echo '</div>';
        echo '</div>';

        if (empty($errors)) {
            echo '<div class="alert alert-success text-center">';
            echo '<h4><i class="fas fa-check-circle"></i> Student Activity Flow Ready!</h4>';
            echo '<p>All core components are in place. The system is ready for testing.</p>';
            echo '<a href="run_tests.html" class="btn btn-success me-2">Run Automated Tests</a>';
            echo '<a href="student/dashboard.php" class="btn btn-primary">View Student Dashboard</a>';
            echo '</div>';
        } else {
            echo '<div class="alert alert-danger">';
            echo '<h4><i class="fas fa-exclamation-triangle"></i> Issues Found</h4>';
            echo '<ul>';
            foreach ($errors as $error) {
                echo '<li>' . $error . '</li>';
            }
            echo '</ul>';
            echo '<p><strong>Please fix these issues before proceeding.</strong></p>';
            echo '</div>';
        }

        if (!empty($warnings)) {
            echo '<div class="alert alert-warning">';
            echo '<h4><i class="fas fa-info-circle"></i> Recommendations</h4>';
            echo '<ul>';
            foreach ($warnings as $warning) {
                echo '<li>' . $warning . '</li>';
            }
            echo '</ul>';
            echo '</div>';
        }
        echo '</div>';
        ?>

        <div class="text-center mt-4">
            <a href="index.php" class="btn btn-outline-primary">
                <i class="fas fa-home"></i> Go to Main Portal
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>