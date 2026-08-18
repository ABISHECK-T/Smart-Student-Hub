<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/points_system.php';
require_login(['teacher']);
$user = current_user();

// Get students from teacher's department with their activity stats
$stmt = $mysqli->prepare('
    SELECT 
        u.id, u.name, u.email, u.phone, u.created_at, u.class,
        COUNT(a.id) as total_activities,
        COUNT(CASE WHEN a.status = "approved" THEN 1 END) as approved_activities,
        COUNT(CASE WHEN a.status = "pending" THEN 1 END) as pending_activities,
        COUNT(CASE WHEN a.status = "rejected" THEN 1 END) as rejected_activities,
        AVG(CASE WHEN sm.marks IS NOT NULL THEN sm.marks ELSE NULL END) as avg_marks
    FROM users u 
    LEFT JOIN activities a ON u.id = a.student_id 
    LEFT JOIN student_marks sm ON u.id = sm.student_id
    WHERE u.role = "student" AND u.department = ? 
    GROUP BY u.id, u.name, u.email, u.phone, u.created_at, u.class
    ORDER BY u.class ASC, u.name ASC
');
$stmt->bind_param('s', $user['department']);
$stmt->execute();
$students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Calculate points for each student
foreach ($students as &$student) {
    $student['total_points'] = get_student_total_points($mysqli, $student['id']);
}

$title = 'Department Students';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $title; ?> - Teacher Portal</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: 260px;
            background: white;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            z-index: 1000;
        }
        .sidebar-header {
            padding: 2rem 1.5rem;
            border-bottom: 1px solid #e2e8f0;
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: white;
            text-align: center;
        }
        .sidebar-nav {
            padding: 1rem 0;
        }
        .nav-item {
            list-style: none;
        }
        .nav-link {
            display: flex;
            align-items: center;
            padding: 0.75rem 1.5rem;
            color: #64748b;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        .nav-link:hover, .nav-link.active {
            background: #f1f5f9;
            color: #3b82f6;
            border-right: 3px solid #3b82f6;
        }
        .nav-link i {
            margin-right: 0.75rem;
            width: 16px;
        }
        .main-content {
            margin-left: 260px;
            padding: 2rem;
        }
        .page-header {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        .student-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
        }
        .student-card:hover {
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }
        .student-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.2rem;
        }
        .stats-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
        }
        .points-display {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h5 class="mb-0"><i class="fas fa-chalkboard-teacher me-2"></i>Teacher Portal</h5>
        </div>
        <ul class="sidebar-nav">
            <li class="nav-item">
                <a href="/SIH/teacher/dashboard.php" class="nav-link">
                    <i class="fas fa-home"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a href="/SIH/teacher/department_students.php" class="nav-link active">
                    <i class="fas fa-users"></i> Department Students
                </a>
            </li>
            <li class="nav-item">
                <a href="/SIH/teacher/marks_update.php" class="nav-link">
                    <i class="fas fa-edit"></i> Update Marks
                </a>
            </li>
            <li class="nav-item">
                <a href="/SIH/teacher/review_certificates.php" class="nav-link">
                    <i class="fas fa-certificate"></i> Review Certificates
                </a>
            </li>
            <li class="nav-item">
                <a href="/SIH/teacher/portfolio.php" class="nav-link">
                    <i class="fas fa-folder-open"></i> Student Portfolio
                </a>
            </li>
            <li class="nav-item">
                <a href="/SIH/logout.php" class="nav-link">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-2"><i class="fas fa-users me-3"></i><?php echo $user['department']; ?> Department Students</h2>
                    <p class="text-muted mb-0">Manage and view details of students in your department</p>
                </div>
                <div>
                    <span class="badge bg-primary fs-6"><?php echo count($students); ?> Students</span>
                </div>
            </div>
        </div>

        <!-- Department Statistics -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card text-center border-0 bg-gradient" style="background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);">
                    <div class="card-body text-white">
                        <i class="fas fa-users fa-2x mb-2"></i>
                        <h4><?php echo count($students); ?></h4>
                        <p class="mb-0">Total Students</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center border-0 bg-gradient" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                    <div class="card-body text-white">
                        <i class="fas fa-trophy fa-2x mb-2"></i>
                        <h4><?php echo array_sum(array_column($students, 'total_points')); ?></h4>
                        <p class="mb-0">Total Points</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center border-0 bg-gradient" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                    <div class="card-body text-white">
                        <i class="fas fa-clipboard-check fa-2x mb-2"></i>
                        <h4><?php echo array_sum(array_column($students, 'approved_activities')); ?></h4>
                        <p class="mb-0">Approved Activities</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center border-0 bg-gradient" style="background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);">
                    <div class="card-body text-white">
                        <i class="fas fa-clock fa-2x mb-2"></i>
                        <h4><?php echo array_sum(array_column($students, 'pending_activities')); ?></h4>
                        <p class="mb-0">Pending Reviews</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Class Filter -->
        <div class="row mb-3">
            <div class="col-md-4">
                <label for="classFilter" class="form-label">Filter by Class:</label>
                <select class="form-select" id="classFilter" onchange="filterByClass()">
                    <option value="">All Classes</option>
                    <option value="I Year">I Year</option>
                    <option value="II Year">II Year</option>
                    <option value="III Year">III Year</option>
                    <option value="IV Year">IV Year</option>
                </select>
            </div>
        </div>

        <!-- Students List -->
        <div class="card">
            <div class="card-header bg-light">
                <h5 class="card-title mb-0"><i class="fas fa-list me-2"></i>Students Details</h5>
                <small class="text-muted">Students organized by class and name</small>
            </div>
            <div class="card-body p-0">
                <?php if (empty($students)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-users fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No Students Found</h5>
                        <p class="text-muted">No students are currently assigned to your department.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th>Student</th>
                                    <th>Contact</th>
                                    <th>Activities</th>
                                    <th>Performance</th>
                                    <th>Points</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($students as $student): ?>
                                <tr data-class="<?php echo htmlspecialchars($student['class'] ?? ''); ?>">
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="student-avatar me-3">
                                                <?php echo strtoupper(substr($student['name'], 0, 2)); ?>
                                            </div>
                                            <div>
                                                <h6 class="mb-1"><?php echo htmlspecialchars($student['name']); ?></h6>
                                                <small class="text-muted">ID: <?php echo $student['id']; ?></small>
                                                <?php if ($student['class']): ?>
                                                <br><span class="badge bg-primary mt-1"><?php echo htmlspecialchars($student['class']); ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div>
                                            <i class="fas fa-envelope me-1"></i>
                                            <small><?php echo htmlspecialchars($student['email']); ?></small>
                                        </div>
                                        <?php if ($student['phone']): ?>
                                        <div>
                                            <i class="fas fa-phone me-1"></i>
                                            <small><?php echo htmlspecialchars($student['phone']); ?></small>
                                        </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-1">
                                            <span class="stats-badge bg-success text-white">
                                                ✓ <?php echo $student['approved_activities']; ?>
                                            </span>
                                            <span class="stats-badge bg-warning text-white">
                                                ⏳ <?php echo $student['pending_activities']; ?>
                                            </span>
                                            <span class="stats-badge bg-danger text-white">
                                                ✗ <?php echo $student['rejected_activities']; ?>
                                            </span>
                                        </div>
                                        <small class="text-muted">Total: <?php echo $student['total_activities']; ?></small>
                                    </td>
                                    <td>
                                        <?php if ($student['avg_marks'] !== null): ?>
                                            <div class="progress" style="height: 20px;">
                                                <div class="progress-bar" 
                                                     style="width: <?php echo min(($student['avg_marks']/100)*100, 100); ?>%"
                                                     aria-valuenow="<?php echo $student['avg_marks']; ?>" 
                                                     aria-valuemin="0" aria-valuemax="100">
                                                    <?php echo number_format($student['avg_marks'], 1); ?>%
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <small class="text-muted">No marks yet</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="points-display">
                                            <i class="fas fa-star me-1"></i>
                                            <?php echo number_format($student['total_points']); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="portfolio.php?student_id=<?php echo $student['id']; ?>" 
                                               class="btn btn-outline-primary" title="View Portfolio">
                                                <i class="fas fa-folder-open"></i>
                                            </a>
                                            <a href="marks_update.php?student_id=<?php echo $student['id']; ?>" 
                                               class="btn btn-outline-success" title="Update Marks">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="review_certificates.php?student_id=<?php echo $student['id']; ?>" 
                                               class="btn btn-outline-warning" title="Review Activities">
                                                <i class="fas fa-certificate"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card bg-light">
                    <div class="card-body text-center">
                        <h5 class="card-title">Quick Actions</h5>
                        <div class="btn-group" role="group">
                            <a href="marks_update.php" class="btn btn-success">
                                <i class="fas fa-edit me-2"></i>Update Student Marks
                            </a>
                            <a href="review_certificates.php" class="btn btn-warning">
                                <i class="fas fa-certificate me-2"></i>Review Pending Activities
                            </a>
                            <a href="portfolio.php" class="btn btn-primary">
                                <i class="fas fa-folder-open me-2"></i>Generate Portfolio
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>