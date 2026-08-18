<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_login(['teacher']);
$user = current_user();

// Fetch students from teacher's department with their activities and marks
$stmt = $mysqli->prepare('
    SELECT 
        u.id, u.name, u.email, u.department,
        COUNT(DISTINCT a.id) as total_activities,
        COUNT(CASE WHEN a.status = "approved" THEN 1 END) as approved_activities,
        COUNT(CASE WHEN a.status = "pending" THEN 1 END) as pending_activities,
        COUNT(CASE WHEN a.status = "rejected" THEN 1 END) as rejected_activities,
        AVG(CASE WHEN sm.marks_obtained IS NOT NULL THEN (sm.marks_obtained / sm.max_marks * 100) END) as avg_marks
    FROM users u 
    LEFT JOIN activities a ON u.id = a.student_id 
    LEFT JOIN student_marks sm ON u.id = sm.student_id AND sm.teacher_id = ?
    WHERE u.role = "student" AND u.department = ? 
    GROUP BY u.id, u.name, u.email, u.department
    ORDER BY u.name
');
$stmt->bind_param('is', $user['id'], $user['department']);
$stmt->execute();
$students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch department statistics
$stmt = $mysqli->prepare('SELECT COUNT(*) as total_students FROM users WHERE role = "student" AND department = ?');
$stmt->bind_param('s', $user['department']);
$stmt->execute();
$dept_stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

$title = 'Class Consolidate';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo $title; ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    body {
      font-family: 'Inter', sans-serif;
      background: #f8f9fa;
      margin: 0;
    }
    .sidebar {
      background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
      min-height: 100vh;
      width: 260px;
      position: fixed;
      left: 0;
      top: 0;
      z-index: 1000;
      color: white;
      overflow-y: auto;
    }
    .sidebar-header {
      padding: 1.5rem;
      border-bottom: 1px solid rgba(255,255,255,0.1);
    }
    .sidebar-brand {
      color: white;
      text-decoration: none;
      font-size: 1.25rem;
      font-weight: 700;
    }
    .sidebar-nav {
      list-style: none;
      margin: 0;
      padding: 0;
    }
    .sidebar-nav .nav-item {
      border-bottom: 1px solid rgba(255,255,255,0.05);
    }
    .sidebar-nav .nav-link {
      color: rgba(255,255,255,0.85);
      text-decoration: none;
      padding: 1rem 1.5rem;
      display: flex;
      align-items: center;
      transition: all 0.3s;
    }
    .sidebar-nav .nav-link:hover,
    .sidebar-nav .nav-link.active {
      background: rgba(255,255,255,0.1);
      color: white;
    }
    .sidebar-nav .nav-link i {
      margin-right: 0.75rem;
      width: 20px;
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
      text-align: center;
    }
    .page-header h1 {
      color: #2563eb;
      font-size: 2.5rem;
      font-weight: 700;
      margin-bottom: 0.5rem;
    }
    .card {
      background: white;
      border-radius: 16px;
      padding: 2rem;
      margin-bottom: 2rem;
      box-shadow: 0 4px 6px rgba(0,0,0,0.05);
      border-left: 4px solid #3b82f6;
    }
    .card-header {
      display: flex;
      align-items: center;
      margin-bottom: 1.5rem;
      color: #2563eb;
    }
    .card-header i {
      margin-right: 0.75rem;
      font-size: 1.25rem;
    }
    .card-header h3 {
      margin: 0;
      font-size: 1.5rem;
      font-weight: 600;
    }
    .stat-card {
      background: white;
      border-radius: 12px;
      padding: 1.5rem;
      box-shadow: 0 4px 6px rgba(0,0,0,0.05);
      text-align: center;
      margin-bottom: 1rem;
    }
    .stat-number {
      font-size: 2.5rem;
      font-weight: 700;
      margin-bottom: 0.5rem;
      color: #2563eb;
    }
    .stat-label {
      color: #64748b;
      font-size: 1rem;
    }
    .progress-bar-custom {
      height: 8px;
      border-radius: 4px;
      background: #e5e7eb;
      overflow: hidden;
      margin: 0.5rem 0;
    }
    .progress-fill {
      height: 100%;
      transition: width 0.3s ease;
    }
    @media (max-width: 768px) {
      .sidebar { transform: translateX(-100%); }
      .main-content { margin-left: 0; padding: 1rem; }
    }
  </style>
</head>
<body>
  <!-- Sidebar -->
  <div class="sidebar">
    <div class="sidebar-header">
      <a href="#" class="sidebar-brand">
        <i class="fas fa-chalkboard-teacher"></i> Faculty Portal
      </a>
    </div>
    <ul class="sidebar-nav">
      <li class="nav-item">
        <a href="/SIH/teacher/dashboard.php" class="nav-link">
          <i class="fas fa-home"></i> Dashboard
        </a>
      </li>
      <li class="nav-item">
        <a href="/SIH/teacher/profile.php" class="nav-link">
          <i class="fas fa-user"></i> Profile
        </a>
      </li>
      <li class="nav-item">
        <a href="/SIH/teacher/class_consolidate.php" class="nav-link active">
          <i class="fas fa-users"></i> Class Consolidate
        </a>
      </li>
      <li class="nav-item">
        <a href="/SIH/teacher/post_marks.php" class="nav-link">
          <i class="fas fa-edit"></i> Post Marks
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
    <!-- Page Header -->
    <div class="page-header">
      <h1><i class="fas fa-users me-3"></i>Class Consolidation</h1>
      <p class="text-muted"><?php echo htmlspecialchars($user['department']); ?> Department Overview</p>
    </div>

    <!-- Department Statistics -->
    <div class="row mb-4">
      <div class="col-md-4">
        <div class="stat-card">
          <div class="stat-number"><?php echo $dept_stats['total_students']; ?></div>
          <div class="stat-label">Total Students</div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="stat-card">
          <div class="stat-number"><?php echo array_sum(array_column($students, 'total_activities')); ?></div>
          <div class="stat-label">Total Activities</div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="stat-card">
          <div class="stat-number"><?php echo array_sum(array_column($students, 'approved_activities')); ?></div>
          <div class="stat-label">Approved Activities</div>
        </div>
      </div>
    </div>

    <!-- Student Performance Overview -->
    <div class="card">
      <div class="card-header">
        <i class="fas fa-chart-bar"></i>
        <h3>Student Performance Overview</h3>
      </div>
      <div class="table-responsive">
        <table class="table table-striped">
          <thead>
            <tr>
              <th>#</th>
              <th>Student Name</th>
              <th>Email</th>
              <th>Activities</th>
              <th>Avg. Marks</th>
              <th>Performance</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($students)): ?>
              <tr>
                <td colspan="7" class="text-center">No students found in your department.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($students as $i => $student): ?>
                <tr>
                  <td><?php echo $i + 1; ?></td>
                  <td>
                    <strong><?php echo htmlspecialchars($student['name']); ?></strong>
                  </td>
                  <td><?php echo htmlspecialchars($student['email']); ?></td>
                  <td>
                    <div class="d-flex justify-content-between">
                      <span class="badge bg-success me-1"><?php echo $student['approved_activities']; ?> Approved</span>
                      <span class="badge bg-warning me-1"><?php echo $student['pending_activities']; ?> Pending</span>
                      <span class="badge bg-danger"><?php echo $student['rejected_activities']; ?> Rejected</span>
                    </div>
                    <small class="text-muted">Total: <?php echo $student['total_activities']; ?></small>
                  </td>
                  <td>
                    <?php if ($student['avg_marks']): ?>
                      <?php 
                        $avg = round($student['avg_marks'], 2);
                        $class = $avg >= 75 ? 'success' : ($avg >= 50 ? 'warning' : 'danger');
                      ?>
                      <span class="badge bg-<?php echo $class; ?>"><?php echo $avg; ?>%</span>
                    <?php else: ?>
                      <span class="text-muted">No marks</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php
                      $total_score = ($student['approved_activities'] * 10) + ($student['avg_marks'] ?: 0);
                      $performance = $total_score >= 80 ? 'Excellent' : ($total_score >= 60 ? 'Good' : ($total_score >= 40 ? 'Average' : 'Needs Improvement'));
                      $perf_class = $total_score >= 80 ? 'success' : ($total_score >= 60 ? 'primary' : ($total_score >= 40 ? 'warning' : 'danger'));
                    ?>
                    <span class="badge bg-<?php echo $perf_class; ?>"><?php echo $performance; ?></span>
                    <div class="progress-bar-custom">
                      <div class="progress-fill bg-<?php echo $perf_class; ?>" style="width: <?php echo min(100, $total_score); ?>%"></div>
                    </div>
                  </td>
                  <td>
                    <a href="/SIH/teacher/portfolio.php?student_id=<?php echo $student['id']; ?>" class="btn btn-sm btn-primary">
                      <i class="fas fa-folder-open me-1"></i>View Portfolio
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Performance Summary -->
    <div class="card">
      <div class="card-header">
        <i class="fas fa-analytics"></i>
        <h3>Performance Summary</h3>
      </div>
      <div class="row">
        <?php
          $excellent = $good = $average = $needs_improvement = 0;
          foreach ($students as $student) {
            $total_score = ($student['approved_activities'] * 10) + ($student['avg_marks'] ?: 0);
            if ($total_score >= 80) $excellent++;
            elseif ($total_score >= 60) $good++;
            elseif ($total_score >= 40) $average++;
            else $needs_improvement++;
          }
        ?>
        <div class="col-md-3">
          <div class="stat-card">
            <div class="stat-number text-success"><?php echo $excellent; ?></div>
            <div class="stat-label">Excellent Performance</div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="stat-card">
            <div class="stat-number text-primary"><?php echo $good; ?></div>
            <div class="stat-label">Good Performance</div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="stat-card">
            <div class="stat-number text-warning"><?php echo $average; ?></div>
            <div class="stat-label">Average Performance</div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="stat-card">
            <div class="stat-number text-danger"><?php echo $needs_improvement; ?></div>
            <div class="stat-label">Needs Improvement</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>