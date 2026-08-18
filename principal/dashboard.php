<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_login(['principal']);
$user = current_user();

// Consolidated counts by department
$sql = "SELECT u.department, 
               SUM(CASE WHEN a.status='approved' THEN 1 ELSE 0 END) AS approved,
               SUM(CASE WHEN a.status='pending' THEN 1 ELSE 0 END) AS pending,
               SUM(CASE WHEN a.status='rejected' THEN 1 ELSE 0 END) AS rejected
        FROM users u 
        LEFT JOIN activities a ON a.student_id = u.id
        WHERE u.role = 'student'
        GROUP BY u.department
        ORDER BY u.department";
$stats = $mysqli->query($sql)->fetch_all(MYSQLI_ASSOC);

// Get all teachers with department info
$teacherSql = "SELECT id, name, email, department, created_at 
               FROM users 
               WHERE role = 'teacher' 
               ORDER BY department, name";
$teachers = $mysqli->query($teacherSql)->fetch_all(MYSQLI_ASSOC);

// Get all students with their points and class info
$studentSql = "SELECT u.id, u.name, u.email, u.department, u.class, 
                      COALESCE(SUM(CASE WHEN a.status = 'approved' THEN p.points ELSE 0 END), 0) as total_points,
                      COUNT(CASE WHEN a.status = 'approved' THEN 1 END) as approved_activities,
                      COUNT(CASE WHEN a.status = 'pending' THEN 1 END) as pending_activities
               FROM users u
               LEFT JOIN activities a ON u.id = a.student_id
               LEFT JOIN points p ON a.id = p.activity_id
               WHERE u.role = 'student'
               GROUP BY u.id, u.name, u.email, u.department, u.class
               ORDER BY u.department, u.class, u.name";
$students = $mysqli->query($studentSql)->fetch_all(MYSQLI_ASSOC);

// Get department-wise student summary
$deptSummary = [];
foreach ($students as $student) {
    $dept = $student['department'] ?? 'Unknown';
    if (!isset($deptSummary[$dept])) {
        $deptSummary[$dept] = [
            'total_students' => 0,
            'total_points' => 0,
            'total_activities' => 0,
            'classes' => []
        ];
    }
    $deptSummary[$dept]['total_students']++;
    $deptSummary[$dept]['total_points'] += $student['total_points'];
    $deptSummary[$dept]['total_activities'] += $student['approved_activities'];
    
    $class = $student['class'] ?? 'No Class';
    if (!isset($deptSummary[$dept]['classes'][$class])) {
        $deptSummary[$dept]['classes'][$class] = 0;
    }
    $deptSummary[$dept]['classes'][$class]++;
}

$title = 'Principal Dashboard - All Departments View';
include __DIR__ . '/../includes/header.php';
?>
<?php
  // Prepare arrays for chart labels and data
  $deptLabels = [];
  $deptApproved = [];
  $deptPending = [];
  $deptRejected = [];
  if (!empty($stats)) {
    foreach ($stats as $row) {
      $deptLabels[] = $row['department'] ?? 'N/A';
      $deptApproved[] = (int)$row['approved'];
      $deptPending[] = (int)$row['pending'];
      $deptRejected[] = (int)$row['rejected'];
    }
  }
?>

<style>
.principal-header {
    background: linear-gradient(135deg, #6f42c1, #e83e8c);
    color: white;
    padding: 2rem;
    border-radius: 10px;
    margin-bottom: 2rem;
}
.stats-card {
    border-left: 4px solid #6f42c1;
    background: linear-gradient(45deg, #f8f9fa, #ffffff);
}
.nav-pills .nav-link.active {
    background-color: #6f42c1;
}
.table-hover tbody tr:hover {
    background-color: #f5f3ff;
}
.points-badge {
    font-size: 0.9em;
    padding: 0.4em 0.8em;
}
</style>

<div class="principal-header text-center">
    <h1><i class="fas fa-university me-2"></i>Principal Dashboard</h1>
    <p class="mb-0">Comprehensive view of all departments, teachers, and student activities</p>
    <div class="row mt-3">
        <div class="col-md-3">
            <div class="text-center">
                <h4><?php echo count($teachers); ?></h4>
                <small>Total Teachers</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="text-center">
                <h4><?php echo count($students); ?></h4>
                <small>Total Students</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="text-center">
                <h4><?php echo count($deptSummary); ?></h4>
                <small>Departments</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="text-center">
                <h4><?php echo array_sum(array_column($deptSummary, 'total_points')); ?></h4>
                <small>Total Points</small>
            </div>
        </div>
    </div>
</div>

<!-- Navigation Tabs -->
<ul class="nav nav-pills mb-4" id="principalTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" id="overview-tab" data-bs-toggle="pill" data-bs-target="#overview" type="button" role="tab">
            <i class="fas fa-chart-bar me-1"></i>Overview
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="departments-tab" data-bs-toggle="pill" data-bs-target="#departments" type="button" role="tab">
            <i class="fas fa-building me-1"></i>Departments
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="teachers-tab" data-bs-toggle="pill" data-bs-target="#teachers" type="button" role="tab">
            <i class="fas fa-chalkboard-teacher me-1"></i>Teachers
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="students-tab" data-bs-toggle="pill" data-bs-target="#students" type="button" role="tab">
            <i class="fas fa-users me-1"></i>Students
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="reports-tab" data-bs-toggle="pill" data-bs-target="#reports" type="button" role="tab">
            <i class="fas fa-file-alt me-1"></i>Reports
        </button>
    </li>
</ul>

<div class="tab-content" id="principalTabContent">
    <!-- Overview Tab -->
    <div class="tab-pane fade show active" id="overview" role="tabpanel">
        <div class="row g-4">
            <div class="col-12">
                <div class="card shadow-sm stats-card">
                    <div class="card-body">
                        <h5 class="card-title"><i class="fas fa-chart-line me-2"></i>Department Activity Trends</h5>
                        <canvas id="principalDeptChart" height="120"></canvas>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title"><i class="fas fa-trophy me-2"></i>Top Performing Departments</h5>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Department</th>
                                        <th>Students</th>
                                        <th>Total Points</th>
                                        <th>Avg Points</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $sortedDepts = $deptSummary;
                                    uasort($sortedDepts, function($a, $b) {
                                        $avgA = $a['total_students'] > 0 ? $a['total_points'] / $a['total_students'] : 0;
                                        $avgB = $b['total_students'] > 0 ? $b['total_points'] / $b['total_students'] : 0;
                                        return $avgB <=> $avgA;
                                    });
                                    $rank = 1;
                                    foreach ($sortedDepts as $dept => $data):
                                        $avgPoints = $data['total_students'] > 0 ? round($data['total_points'] / $data['total_students'], 1) : 0;
                                        if ($rank <= 5): // Show top 5
                                    ?>
                                        <tr>
                                            <td>
                                                <?php if ($rank <= 3): ?>
                                                    <i class="fas fa-medal text-warning me-1"></i>
                                                <?php endif; ?>
                                                <?php echo htmlspecialchars($dept); ?>
                                            </td>
                                            <td><?php echo $data['total_students']; ?></td>
                                            <td><span class="badge bg-success"><?php echo number_format($data['total_points']); ?></span></td>
                                            <td><span class="badge bg-info"><?php echo $avgPoints; ?></span></td>
                                        </tr>
                                    <?php 
                                        endif;
                                        $rank++;
                                    endforeach; 
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title"><i class="fas fa-star me-2"></i>Top Performing Students</h5>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Rank</th>
                                        <th>Student</th>
                                        <th>Department</th>
                                        <th>Points</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    usort($students, function($a, $b) {
                                        return $b['total_points'] <=> $a['total_points'];
                                    });
                                    for ($i = 0; $i < min(10, count($students)); $i++):
                                        $student = $students[$i];
                                        $rank = $i + 1;
                                    ?>
                                        <tr>
                                            <td>
                                                <?php if ($rank <= 3): ?>
                                                    <i class="fas fa-trophy text-warning"></i>
                                                <?php endif; ?>
                                                #<?php echo $rank; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($student['name']); ?></td>
                                            <td><small><?php echo htmlspecialchars($student['department']); ?></small></td>
                                            <td><span class="badge bg-primary points-badge"><?php echo number_format($student['total_points']); ?></span></td>
                                        </tr>
                                    <?php endfor; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Departments Tab -->
    <div class="tab-pane fade" id="departments" role="tabpanel">
        <div class="row">
            <?php foreach ($deptSummary as $dept => $data): ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-body">
                            <h5 class="card-title">
                                <i class="fas fa-building me-2 text-primary"></i>
                                <?php echo htmlspecialchars($dept); ?>
                            </h5>
                            <div class="row text-center">
                                <div class="col-6">
                                    <div class="border-end">
                                        <h4 class="text-primary"><?php echo $data['total_students']; ?></h4>
                                        <small class="text-muted">Students</small>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <h4 class="text-success"><?php echo number_format($data['total_points']); ?></h4>
                                    <small class="text-muted">Points</small>
                                </div>
                            </div>
                            <hr>
                            <h6>Class Distribution:</h6>
                            <?php foreach ($data['classes'] as $class => $count): ?>
                                <div class="d-flex justify-content-between">
                                    <span><?php echo htmlspecialchars($class); ?>:</span>
                                    <span class="badge bg-secondary"><?php echo $count; ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Teachers Tab -->
    <div class="tab-pane fade" id="teachers" role="tabpanel">
        <div class="card shadow-sm">
            <div class="card-body">
                <h5 class="card-title"><i class="fas fa-chalkboard-teacher me-2"></i>All Teachers (<?php echo count($teachers); ?>)</h5>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Department</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($teachers)): ?>
                                <tr><td colspan="6" class="text-center text-muted">No teachers found</td></tr>
                            <?php else: ?>
                                <?php foreach ($teachers as $teacher): ?>
                                    <tr>
                                        <td><?php echo $teacher['id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($teacher['name']); ?></strong>
                                        </td>
                                        <td>
                                            <a href="mailto:<?php echo htmlspecialchars($teacher['email']); ?>">
                                                <?php echo htmlspecialchars($teacher['email']); ?>
                                            </a>
                                        </td>
                                        <td>
                                            <span class="badge bg-info">
                                                <?php echo htmlspecialchars($teacher['department']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <small class="text-muted">
                                                <?php echo date('M Y', strtotime($teacher['created_at'])); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="/SIH/teacher/profile.php?id=<?php echo $teacher['id']; ?>" 
                                                   class="btn btn-outline-primary" title="View Profile">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Students Tab -->
    <div class="tab-pane fade" id="students" role="tabpanel">
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-users me-2"></i>All Students (<?php echo count($students); ?>)
                    </h5>
                    <div>
                        <select class="form-select form-select-sm" id="departmentFilter">
                            <option value="">All Departments</option>
                            <?php foreach (array_keys($deptSummary) as $dept): ?>
                                <option value="<?php echo htmlspecialchars($dept); ?>">
                                    <?php echo htmlspecialchars($dept); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover" id="studentsTable">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Department</th>
                                <th>Class</th>
                                <th>Points</th>
                                <th>Activities</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($students)): ?>
                                <tr><td colspan="8" class="text-center text-muted">No students found</td></tr>
                            <?php else: ?>
                                <?php foreach ($students as $student): ?>
                                    <tr data-department="<?php echo htmlspecialchars($student['department']); ?>">
                                        <td><?php echo $student['id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($student['name']); ?></strong>
                                        </td>
                                        <td>
                                            <a href="mailto:<?php echo htmlspecialchars($student['email']); ?>">
                                                <small><?php echo htmlspecialchars($student['email']); ?></small>
                                            </a>
                                        </td>
                                        <td>
                                            <span class="badge bg-info">
                                                <?php echo htmlspecialchars($student['department']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($student['class']): ?>
                                                <span class="badge bg-secondary">
                                                    <?php echo htmlspecialchars($student['class']); ?>
                                                </span>
                                            <?php else: ?>
                                                <small class="text-muted">Not Set</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-success points-badge">
                                                <i class="fas fa-star me-1"></i>
                                                <?php echo number_format($student['total_points']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <span class="badge bg-primary" title="Approved Activities">
                                                    <?php echo $student['approved_activities']; ?>
                                                </span>
                                                <?php if ($student['pending_activities'] > 0): ?>
                                                    <span class="badge bg-warning" title="Pending Activities">
                                                        <?php echo $student['pending_activities']; ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($student['total_points'] >= 100): ?>
                                                <span class="badge bg-success">Excellent</span>
                                            <?php elseif ($student['total_points'] >= 50): ?>
                                                <span class="badge bg-primary">Good</span>
                                            <?php elseif ($student['total_points'] > 0): ?>
                                                <span class="badge bg-warning">Average</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Reports Tab -->
    <div class="tab-pane fade" id="reports" role="tabpanel">
        <div class="row g-4">
            <div class="col-12">
                <div class="card shadow-sm stats-card">
                    <div class="card-body">
                        <h5 class="card-title"><i class="fas fa-file-alt me-2"></i>Consolidated Report</h5>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Department</th>
                                        <th>Students</th>
                                        <th>Teachers</th>
                                        <th>Total Points</th>
                                        <th>Approved Activities</th>
                                        <th>Pending Activities</th>
                                        <th>Rejected Activities</th>
                                        <th>Performance</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($stats)): ?>
                                        <tr><td colspan="8" class="text-center">No data available</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($stats as $row): 
                                            $dept = $row['department'] ?? 'N/A';
                                            $deptData = $deptSummary[$dept] ?? ['total_students' => 0, 'total_points' => 0];
                                            $teacherCount = count(array_filter($teachers, function($t) use ($dept) {
                                                return $t['department'] === $dept;
                                            }));
                                            $performance = 'Low';
                                            if ($deptData['total_points'] >= 1000) $performance = 'Excellent';
                                            elseif ($deptData['total_points'] >= 500) $performance = 'Good';
                                            elseif ($deptData['total_points'] >= 200) $performance = 'Average';
                                        ?>
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($dept); ?></strong></td>
                                                <td>
                                                    <span class="badge bg-primary">
                                                        <?php echo $deptData['total_students']; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-info">
                                                        <?php echo $teacherCount; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-success">
                                                        <?php echo number_format($deptData['total_points']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-success">
                                                        <?php echo (int)$row['approved']; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-warning text-dark">
                                                        <?php echo (int)$row['pending']; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-danger">
                                                        <?php echo (int)$row['rejected']; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php
                                                    $badgeClass = 'bg-danger';
                                                    if ($performance === 'Excellent') $badgeClass = 'bg-success';
                                                    elseif ($performance === 'Good') $badgeClass = 'bg-primary';
                                                    elseif ($performance === 'Average') $badgeClass = 'bg-warning text-dark';
                                                    ?>
                                                    <span class="badge <?php echo $badgeClass; ?>">
                                                        <?php echo $performance; ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Chart
const pctx = document.getElementById('principalDeptChart');
if (pctx) {
  new Chart(pctx, {
    type: 'bar',
    data: {
      labels: <?php echo json_encode($deptLabels); ?>,
      datasets: [
        { label: 'Approved', backgroundColor: '#28a745', data: <?php echo json_encode($deptApproved); ?> },
        { label: 'Pending', backgroundColor: '#ffc107', data: <?php echo json_encode($deptPending); ?> },
        { label: 'Rejected', backgroundColor: '#dc3545', data: <?php echo json_encode($deptRejected); ?> }
      ]
    },
    options: {
      responsive: true,
      plugins: { legend: { position: 'bottom' } },
      scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
    }
  });
}

// Department filter for students table
document.getElementById('departmentFilter').addEventListener('change', function() {
    const selectedDept = this.value;
    const rows = document.querySelectorAll('#studentsTable tbody tr');
    
    rows.forEach(row => {
        if (selectedDept === '' || row.getAttribute('data-department') === selectedDept) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>