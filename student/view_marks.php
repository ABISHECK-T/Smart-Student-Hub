<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/points_system.php';
require_login(['student']);
$user = current_user();

// Get all marks for the student
$stmt = $mysqli->prepare('
    SELECT sm.*, u.name as teacher_name 
    FROM student_marks sm 
    LEFT JOIN users u ON sm.teacher_id = u.id
    WHERE sm.student_id = ? 
    ORDER BY sm.semester DESC, sm.subject ASC, sm.created_at DESC
');
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$all_marks = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Calculate semester-wise performance
$semester_stats = [];
foreach ($all_marks as $mark) {
    $sem = $mark['semester'];
    if (!isset($semester_stats[$sem])) {
        $semester_stats[$sem] = [
            'total_marks' => 0,
            'total_max_marks' => 0,
            'subjects_count' => 0
        ];
    }
    $semester_stats[$sem]['total_marks'] += $mark['marks'];
    $semester_stats[$sem]['total_max_marks'] += $mark['max_marks'];
    $semester_stats[$sem]['subjects_count']++;
}

// Calculate overall academic performance
$academic_points = get_student_academic_points($mysqli, $user['id']);

$title = 'My Academic Marks';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $title; ?> - Student Activity Hub</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/SIH/assets/css/student-common.css">
    <style>
        .performance-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            border-left: 5px solid #3b82f6;
        }
        .semester-card {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1rem;
        }
        .grade-badge {
            padding: 0.5rem 1rem;
            border-radius: 25px;
            font-size: 0.875rem;
            font-weight: 600;
        }
        .marks-table {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        .percentage-circle {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.1rem;
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">
            <h5 class="mb-0">
                <div class="brand-icon">
                    <i class="fas fa-university"></i>
                </div>
                Student Hub
            </h5>
        </div>
        <nav class="nav nav-pills flex-column">
            <a class="nav-link" href="/SIH/student/dashboard.php">
                <i class="fas fa-tachometer-alt me-3"></i>Dashboard
            </a>
            <a class="nav-link" href="/SIH/student/certificates.php">
                <i class="fas fa-certificate me-3"></i>View Certificates
            </a>
            <a class="nav-link" href="/SIH/student/upload_certificate.php">
                <i class="fas fa-upload me-3"></i>Upload Certificate
            </a>
            <a class="nav-link" href="/SIH/student/my_activities.php">
                <i class="fas fa-tasks me-3"></i>Assessments
            </a>
            <a class="nav-link active" href="/SIH/student/view_marks.php">
                <i class="fas fa-chart-line me-3"></i>My Marks
            </a>
        </nav>
        <div class="sidebar-footer">
            <a href="/SIH/logout.php" class="btn btn-outline-light btn-sm w-100">
                <i class="fas fa-sign-out-alt me-2"></i>Logout
            </a>
        </div>
    </div>

    <div class="main-content">
        <div class="profile-header d-flex align-items-center mb-4">
            <div class="avatar">
                <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
            </div>
            <div>
                <h3 class="mb-1"><?php echo htmlspecialchars($user['name']); ?></h3>
                <p class="mb-1 opacity-75">Academic Performance Overview</p>
            </div>
        </div>

        <!-- Performance Summary -->
        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="stat-card text-center">
                    <div class="percentage-circle mx-auto" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                        <span><?php echo $academic_points; ?></span>
                    </div>
                    <div class="stat-label mt-3">Academic Points</div>
                    <small class="text-muted">Based on overall performance</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card text-center">
                    <div class="percentage-circle mx-auto" style="background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);">
                        <span><?php echo count($semester_stats); ?></span>
                    </div>
                    <div class="stat-label mt-3">Semesters</div>
                    <small class="text-muted">Academic terms</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card text-center">
                    <div class="percentage-circle mx-auto" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                        <span><?php echo count($all_marks); ?></span>
                    </div>
                    <div class="stat-label mt-3">Total Exams</div>
                    <small class="text-muted">All assessments</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card text-center">
                    <div class="percentage-circle mx-auto" style="background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);">
                        <?php 
                            $total_percentage = 0;
                            if (!empty($all_marks)) {
                                $total_obtained = array_sum(array_column($all_marks, 'marks'));
                                $total_max = array_sum(array_column($all_marks, 'max_marks'));
                                $total_percentage = ($total_max > 0) ? ($total_obtained / $total_max) * 100 : 0;
                            }
                        ?>
                        <span><?php echo number_format($total_percentage, 1); ?>%</span>
                    </div>
                    <div class="stat-label mt-3">Overall Average</div>
                    <small class="text-muted">All subjects combined</small>
                </div>
            </div>
        </div>

        <!-- Semester Performance Overview -->
        <?php if (!empty($semester_stats)): ?>
            <div class="performance-card">
                <h5 class="text-primary mb-4"><i class="fas fa-chart-bar me-2"></i>Semester-wise Performance</h5>
                <div class="row">
                    <?php foreach ($semester_stats as $sem => $stats): ?>
                    <?php 
                        $sem_percentage = ($stats['total_max_marks'] > 0) ? 
                            ($stats['total_marks'] / $stats['total_max_marks']) * 100 : 0;
                        
                        $sem_grade_class = '';
                        if ($sem_percentage >= 90) $sem_grade_class = 'bg-success';
                        elseif ($sem_percentage >= 80) $sem_grade_class = 'bg-primary';
                        elseif ($sem_percentage >= 70) $sem_grade_class = 'bg-info';
                        elseif ($sem_percentage >= 60) $sem_grade_class = 'bg-warning';
                        else $sem_grade_class = 'bg-danger';
                    ?>
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="semester-card">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h6 class="mb-0">Semester <?php echo $sem; ?></h6>
                                <span class="badge bg-light text-dark"><?php echo $stats['subjects_count']; ?> subjects</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="h4 mb-1"><?php echo number_format($sem_percentage, 1); ?>%</div>
                                    <small><?php echo $stats['total_marks']; ?>/<?php echo $stats['total_max_marks']; ?></small>
                                </div>
                                <div class="percentage-circle" style="background: rgba(255,255,255,0.2); width: 50px; height: 50px; font-size: 0.9rem;">
                                    <?php 
                                        if ($sem_percentage >= 90) echo 'A+';
                                        elseif ($sem_percentage >= 80) echo 'A';
                                        elseif ($sem_percentage >= 70) echo 'B';
                                        elseif ($sem_percentage >= 60) echo 'C';
                                        elseif ($sem_percentage >= 50) echo 'D';
                                        else echo 'F';
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Detailed Marks Table -->
        <?php if (!empty($all_marks)): ?>
            <div class="marks-table">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="fas fa-table me-2"></i>Detailed Marks Record</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Semester</th>
                                    <th>Subject</th>
                                    <th>Exam Type</th>
                                    <th>Marks Obtained</th>
                                    <th>Percentage</th>
                                    <th>Grade</th>
                                    <th>Teacher</th>
                                    <th>Date Added</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($all_marks as $mark): ?>
                                <?php 
                                    $percentage = ($mark['marks'] / $mark['max_marks']) * 100;
                                    $grade = '';
                                    $grade_class = '';
                                    
                                    if ($percentage >= 90) {
                                        $grade = 'A+';
                                        $grade_class = 'bg-success';
                                    } elseif ($percentage >= 80) {
                                        $grade = 'A';
                                        $grade_class = 'bg-primary';
                                    } elseif ($percentage >= 70) {
                                        $grade = 'B';
                                        $grade_class = 'bg-info';
                                    } elseif ($percentage >= 60) {
                                        $grade = 'C';
                                        $grade_class = 'bg-warning';
                                    } elseif ($percentage >= 50) {
                                        $grade = 'D';
                                        $grade_class = 'bg-secondary';
                                    } else {
                                        $grade = 'F';
                                        $grade_class = 'bg-danger';
                                    }
                                ?>
                                <tr>
                                    <td><strong>Sem <?php echo $mark['semester']; ?></strong></td>
                                    <td><?php echo htmlspecialchars($mark['subject']); ?></td>
                                    <td>
                                        <span class="badge bg-light text-dark">
                                            <?php echo htmlspecialchars($mark['exam_type']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <strong><?php echo $mark['marks']; ?></strong> / <?php echo $mark['max_marks']; ?>
                                    </td>
                                    <td>
                                        <div class="progress" style="height: 20px;">
                                            <div class="progress-bar <?php echo str_replace('bg-', '', $grade_class); ?>" 
                                                 style="width: <?php echo min($percentage, 100); ?>%"
                                                 aria-valuenow="<?php echo $percentage; ?>" 
                                                 aria-valuemin="0" aria-valuemax="100">
                                                <?php echo number_format($percentage, 1); ?>%
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="grade-badge <?php echo $grade_class; ?> text-white">
                                            <?php echo $grade; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small><?php echo htmlspecialchars($mark['teacher_name'] ?? 'Unknown'); ?></small>
                                    </td>
                                    <td>
                                        <small><?php echo date('M j, Y', strtotime($mark['created_at'])); ?></small>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-chart-line fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No Marks Available</h5>
                <p class="text-muted">Your teachers haven't uploaded any marks yet.</p>
                <a href="dashboard.php" class="btn btn-primary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                </a>
            </div>
        <?php endif; ?>

        <!-- Points Information -->
        <div class="performance-card mt-4">
            <h5 class="text-primary mb-4"><i class="fas fa-info-circle me-2"></i>Academic Points System</h5>
            <div class="row">
                <div class="col-md-6">
                    <h6>Points Based on Performance:</h6>
                    <ul class="list-unstyled">
                        <li><span class="badge bg-success me-2">90%+</span> 50 points (Excellent)</li>
                        <li><span class="badge bg-primary me-2">80-89%</span> 40 points (Very Good)</li>
                        <li><span class="badge bg-info me-2">70-79%</span> 30 points (Good)</li>
                        <li><span class="badge bg-warning me-2">60-69%</span> 20 points (Average)</li>
                        <li><span class="badge bg-secondary me-2">50-59%</span> 10 points (Below Average)</li>
                        <li><span class="badge bg-danger me-2">&lt;50%</span> 0 points (Needs Improvement)</li>
                    </ul>
                </div>
                <div class="col-md-6">
                    <h6>Your Current Status:</h6>
                    <div class="d-flex align-items-center mb-2">
                        <span class="badge bg-primary me-3" style="font-size: 1rem; padding: 0.5rem 1rem;">
                            <?php echo $academic_points; ?> Points
                        </span>
                        <span>from Academic Performance</span>
                    </div>
                    <small class="text-muted">
                        These points are added to your activity points for overall ranking.
                    </small>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/SIH/assets/js/student-common.js"></script>
</body>
</html>