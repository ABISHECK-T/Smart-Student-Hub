<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Organization System - Test Runner</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .test-container {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin: 15px 0;
        }
        .test-pass { color: #28a745; }
        .test-fail { color: #dc3545; }
        .test-header {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
            padding: 2rem;
            border-radius: 10px;
            margin-bottom: 2rem;
        }
        .nav-pills .nav-link.active {
            background-color: #007bff;
        }
        .alert-custom {
            border-left: 4px solid #007bff;
            background-color: #f8f9fa;
        }
    </style>
</head>
<body>
    <div class="container-fluid py-3">
        <div class="test-header text-center">
            <h1><i class="fas fa-flask me-2"></i>Student Organization System Test Suite</h1>
            <p class="mb-0">Comprehensive testing for student signup, department/class organization, and teacher access control</p>
        </div>

        <div class="row">
            <div class="col-12">
                <ul class="nav nav-pills mb-4" id="testTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="unit-test-tab" data-bs-toggle="pill" 
                                data-bs-target="#unit-tests" type="button" role="tab">
                            <i class="fas fa-cogs me-1"></i>Unit Tests
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="integration-test-tab" data-bs-toggle="pill" 
                                data-bs-target="#integration-tests" type="button" role="tab">
                            <i class="fas fa-link me-1"></i>Integration Tests
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="principal-test-tab" data-bs-toggle="pill" 
                                data-bs-target="#principal-tests" type="button" role="tab">
                            <i class="fas fa-university me-1"></i>Principal Tests
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="login-flow-test-tab" data-bs-toggle="pill" 
                                data-bs-target="#login-flow-tests" type="button" role="tab">
                            <i class="fas fa-sign-in-alt me-1"></i>Login Flow Tests
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="system-info-tab" data-bs-toggle="pill" 
                                data-bs-target="#system-info" type="button" role="tab">
                            <i class="fas fa-info-circle me-1"></i>System Info
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="testTabsContent">
                    <!-- Unit Tests Tab -->
                    <div class="tab-pane fade show active" id="unit-tests" role="tabpanel">
                        <div class="test-container">
                            <h3><i class="fas fa-cogs me-2"></i>Unit Tests - Core Functionality</h3>
                            <p>Testing individual components of the student organization system</p>
                            
                            <?php
                            try {
                                require_once __DIR__ . '/../config/db.php';
                                require_once __DIR__ . '/StudentOrganizationTest.php';
                                
                                if (isset($mysqli)) {
                                    echo "<div class='alert alert-info alert-custom'>";
                                    echo "<i class='fas fa-info-circle me-2'></i>Running unit tests...";
                                    echo "</div>";
                                    
                                    $tester = new StudentOrganizationTest($mysqli);
                                    $tester->runAllTests();
                                } else {
                                    echo "<div class='alert alert-danger'>";
                                    echo "<i class='fas fa-exclamation-triangle me-2'></i>Database connection not available.";
                                    echo "</div>";
                                }
                            } catch (Exception $e) {
                                echo "<div class='alert alert-danger'>";
                                echo "<i class='fas fa-exclamation-triangle me-2'></i>Error running unit tests: " . $e->getMessage();
                                echo "</div>";
                            }
                            ?>
                        </div>
                    </div>

                    <!-- Integration Tests Tab -->
                    <div class="tab-pane fade" id="integration-tests" role="tabpanel">
                        <div class="test-container">
                            <h3><i class="fas fa-link me-2"></i>Integration Tests - End-to-End Workflow</h3>
                            <p>Testing complete user workflows and form interactions</p>
                            
                            <?php
                            try {
                                require_once __DIR__ . '/StudentSignupIntegrationTest.php';
                                
                                echo "<div class='alert alert-info alert-custom'>";
                                echo "<i class='fas fa-info-circle me-2'></i>Running integration tests...";
                                echo "</div>";
                                
                                $integrationTester = new StudentSignupIntegrationTest();
                                $integrationTester->runAllTests();
                            } catch (Exception $e) {
                                echo "<div class='alert alert-danger'>";
                                echo "<i class='fas fa-exclamation-triangle me-2'></i>Error running integration tests: " . $e->getMessage();
                                echo "</div>";
                            }
                            ?>
                        </div>
                    </div>

                    <!-- Principal Tests Tab -->
                    <div class="tab-pane fade" id="principal-tests" role="tabpanel">
                        <div class="test-container">
                            <h3><i class="fas fa-university me-2"></i>Principal Access Tests</h3>
                            <p>Testing principal login, all-department access, and consolidated reporting</p>
                            
                            <?php
                            try {
                                require_once __DIR__ . '/PrincipalAccessTest.php';
                                
                                echo "<div class='alert alert-info alert-custom'>";
                                echo "<i class='fas fa-info-circle me-2'></i>Running principal access tests...";
                                echo "</div>";
                                
                                if (isset($mysqli)) {
                                    $principalTester = new PrincipalAccessTest($mysqli);
                                    $principalTester->runAllTests();
                                } else {
                                    echo "<div class='alert alert-danger'>";
                                    echo "<i class='fas fa-exclamation-triangle me-2'></i>Database connection not available.";
                                    echo "</div>";
                                }
                            } catch (Exception $e) {
                                echo "<div class='alert alert-danger'>";
                                echo "<i class='fas fa-exclamation-triangle me-2'></i>Error running principal tests: " . $e->getMessage();
                                echo "</div>";
                            }
                            ?>
                        </div>
                    </div>

                    <!-- System Info Tab -->
                    <div class="tab-pane fade" id="system-info" role="tabpanel">
                        <div class="test-container">
                            <h3><i class="fas fa-info-circle me-2"></i>System Information</h3>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <h5>PHP Configuration</h5>
                                    <ul class="list-group list-group-flush">
                                        <li class="list-group-item">PHP Version: <?php echo PHP_VERSION; ?></li>
                                        <li class="list-group-item">PHP SAPI: <?php echo php_sapi_name(); ?></li>
                                        <li class="list-group-item">Memory Limit: <?php echo ini_get('memory_limit'); ?></li>
                                        <li class="list-group-item">Max Execution Time: <?php echo ini_get('max_execution_time'); ?> seconds</li>
                                    </ul>
                                </div>
                                
                                <div class="col-md-6">
                                    <h5>Database Information</h5>
                                    <?php if (isset($mysqli) && $mysqli->connect_error === null): ?>
                                        <ul class="list-group list-group-flush">
                                            <li class="list-group-item test-pass">
                                                <i class="fas fa-check me-2"></i>Database Connected
                                            </li>
                                            <li class="list-group-item">
                                                Server Version: <?php echo $mysqli->server_info; ?>
                                            </li>
                                            <li class="list-group-item">
                                                Host Info: <?php echo $mysqli->host_info; ?>
                                            </li>
                                        </ul>
                                    <?php else: ?>
                                        <div class="alert alert-danger">
                                            <i class="fas fa-times me-2"></i>Database connection failed
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <hr class="my-4">

                            <h5>File System Checks</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Core Files</h6>
                                    <?php
                                    $coreFiles = [
                                        'Database Config' => __DIR__ . '/../config/db.php',
                                        'Helper Functions' => __DIR__ . '/../includes/helpers.php',
                                        'Student Signup' => __DIR__ . '/../student/signup.php',
                                        'Student Login' => __DIR__ . '/../student/login.php',
                                        'Teacher Dashboard' => __DIR__ . '/../teacher/department_students.php'
                                    ];

                                    foreach ($coreFiles as $name => $file) {
                                        if (file_exists($file)) {
                                            echo "<p class='test-pass'><i class='fas fa-check me-2'></i>$name</p>";
                                        } else {
                                            echo "<p class='test-fail'><i class='fas fa-times me-2'></i>$name - Missing</p>";
                                        }
                                    }
                                    ?>
                                </div>
                                
                                <div class="col-md-6">
                                    <h6>Test Files</h6>
                                    <?php
                                    $testFiles = [
                                        'Unit Tests' => __DIR__ . '/StudentOrganizationTest.php',
                                        'Integration Tests' => __DIR__ . '/StudentSignupIntegrationTest.php',
                                        'Test Runner' => __DIR__ . '/TestRunner.php'
                                    ];

                                    foreach ($testFiles as $name => $file) {
                                        if (file_exists($file)) {
                                            echo "<p class='test-pass'><i class='fas fa-check me-2'></i>$name</p>";
                                        } else {
                                            echo "<p class='test-fail'><i class='fas fa-times me-2'></i>$name - Missing</p>";
                                        }
                                    }
                                    ?>
                                </div>
                            </div>

                            <hr class="my-4">

                            <h5>Quick System Test</h5>
                            <?php
                            if (isset($mysqli) && $mysqli->connect_error === null) {
                                echo "<div class='alert alert-info'>";
                                echo "<i class='fas fa-database me-2'></i>Testing database schema...";
                                echo "</div>";
                                
                                // Check users table structure
                                $result = $mysqli->query("DESCRIBE users");
                                if ($result) {
                                    $columns = [];
                                    while ($row = $result->fetch_assoc()) {
                                        $columns[] = $row['Field'];
                                    }
                                    
                                    $requiredColumns = ['id', 'name', 'email', 'password_hash', 'role', 'department', 'class'];
                                    $missingColumns = array_diff($requiredColumns, $columns);
                                    
                                    if (empty($missingColumns)) {
                                        echo "<div class='alert alert-success'>";
                                        echo "<i class='fas fa-check me-2'></i>All required database columns present: " . implode(', ', $columns);
                                        echo "</div>";
                                    } else {
                                        echo "<div class='alert alert-warning'>";
                                        echo "<i class='fas fa-exclamation-triangle me-2'></i>Missing columns: " . implode(', ', $missingColumns);
                                        echo "</div>";
                                    }
                                }
                                
                                // Check user counts by role
                                $result = $mysqli->query("SELECT role, COUNT(*) as count FROM users GROUP BY role");
                                if ($result) {
                                    echo "<h6>User Distribution</h6>";
                                    echo "<div class='table-responsive'>";
                                    echo "<table class='table table-sm'>";
                                    echo "<thead><tr><th>Role</th><th>Count</th></tr></thead><tbody>";
                                    while ($row = $result->fetch_assoc()) {
                                        echo "<tr><td>" . ucfirst($row['role']) . "</td><td>" . $row['count'] . "</td></tr>";
                                    }
                                    echo "</tbody></table></div>";
                                }
                            }
                            ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-body text-center">
                        <h5>Quick Actions</h5>
                        <div class="btn-group" role="group">
                            <a href="../student/signup.php" class="btn btn-success">
                                <i class="fas fa-user-plus me-1"></i>Test Student Signup
                            </a>
                            <a href="../student/login.php" class="btn btn-primary">
                                <i class="fas fa-sign-in-alt me-1"></i>Test Student Login
                            </a>
                            <a href="../teacher/login.php" class="btn btn-warning">
                                <i class="fas fa-chalkboard-teacher me-1"></i>Test Teacher Login
                            </a>
                            <a href="../teacher/login.php" class="btn btn-purple" style="background-color: #6f42c1; border-color: #6f42c1; color: white;">
                                <i class="fas fa-university me-1"></i>Test Principal Login
                            </a>
                            <a href="../index.php" class="btn btn-info">
                                <i class="fas fa-home me-1"></i>Main Portal
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>