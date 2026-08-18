<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/points_system.php';
require_login(['teacher']);
$user = current_user();

$student_id = (int)($_GET['student_id'] ?? 0);
$selected_student = null;

// Fetch students from teacher's department
$stmt = $mysqli->prepare('SELECT id, name, email, department FROM users WHERE role = "student" AND department = ? ORDER BY name');
$stmt->bind_param('s', $user['department']);
$stmt->execute();
$students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

if ($student_id) {
    // Fetch selected student details
    $stmt = $mysqli->prepare('SELECT * FROM users WHERE id = ? AND role = "student" AND department = ?');
    $stmt->bind_param('is', $student_id, $user['department']);
    $stmt->execute();
    $selected_student = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if ($selected_student) {
        // Fetch student's activities
        $stmt = $mysqli->prepare('SELECT * FROM activities WHERE student_id = ? ORDER BY created_at DESC');
        $stmt->bind_param('i', $student_id);
        $stmt->execute();
        $activities = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        
        // Calculate total points and get breakdown
        $total_points = get_student_total_points($mysqli, $student_id);
        $points_breakdown = get_student_points_breakdown($mysqli, $student_id);
        $ranking = get_student_ranking($mysqli, $student_id);
        
        // Fetch student's marks
        $stmt = $mysqli->prepare('SELECT sm.*, u.name as teacher_name FROM student_marks sm LEFT JOIN users u ON sm.teacher_id = u.id WHERE sm.student_id = ? ORDER BY sm.created_at DESC');
        $stmt->bind_param('i', $student_id);
        $stmt->execute();
        $marks = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        
        // Fetch student's certificates
        $stmt = $mysqli->prepare('SELECT * FROM student_certificates WHERE student_id = ? ORDER BY created_at DESC');
        $stmt->bind_param('i', $student_id);
        $stmt->execute();
        $certificates = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
}

$title = 'Student Portfolio';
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
    .student-avatar {
      width: 80px;
      height: 80px;
      border-radius: 50%;
      background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 2rem;
      color: white;
      margin-right: 1rem;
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
        <a href="/SIH/teacher/class_consolidate.php" class="nav-link">
          <i class="fas fa-users"></i> Class Consolidate
        </a>
      </li>
      <li class="nav-item">
        <a href="/SIH/teacher/post_marks.php" class="nav-link">
          <i class="fas fa-edit"></i> Post Marks
        </a>
      </li>
      <li class="nav-item">
        <a href="/SIH/teacher/portfolio.php" class="nav-link active">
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
      <div class="d-flex align-items-center justify-content-between">
        <div>
          <h1><i class="fas fa-folder-open me-3"></i>Student Portfolio</h1>
          <p class="text-muted">View comprehensive student performance and activities</p>
        </div>
        <div>
          <form method="GET" class="d-flex">
            <select class="form-select me-2" name="student_id" onchange="this.form.submit()">
              <option value="">Select Student</option>
              <?php foreach ($students as $student): ?>
                <option value="<?php echo $student['id']; ?>" <?php echo $student_id == $student['id'] ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($student['name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </form>
        </div>
      </div>
    </div>

    <?php if ($selected_student): ?>
      <!-- Student Profile -->
      <div class="card">
        <div class="card-header">
          <i class="fas fa-user-graduate"></i>
          <h3>Student Profile</h3>
        </div>
        <div class="d-flex align-items-center">
          <div class="student-avatar">
            <i class="fas fa-user"></i>
          </div>
          <div>
            <h4><?php echo htmlspecialchars($selected_student['name']); ?></h4>
            <p class="text-muted mb-1"><?php echo htmlspecialchars($selected_student['email']); ?></p>
            <p class="text-muted mb-0"><?php echo htmlspecialchars($selected_student['department']); ?> Department</p>
          </div>
        </div>
      </div>

      <!-- Activities -->
      <div class="card">
        <div class="card-header">
          <i class="fas fa-tasks"></i>
          <h3>Activities Portfolio</h3>
        </div>
        <?php if (empty($activities)): ?>
          <p class="text-muted">No activities submitted yet.</p>
        <?php else: ?>
          <div class="row">
            <?php foreach ($activities as $activity): ?>
              <div class="col-md-6 mb-3">
                <div class="card border">
                  <div class="card-body">
                    <h5 class="card-title"><?php echo htmlspecialchars($activity['title']); ?></h5>
                    <p class="card-text"><?php echo htmlspecialchars($activity['description']); ?></p>
                    <div class="d-flex justify-content-between align-items-center">
                      <small class="text-muted">
                        <i class="fas fa-calendar me-1"></i>
                        <?php echo htmlspecialchars($activity['created_at']); ?>
                      </small>
                      <span class="badge bg-<?php 
                        echo $activity['status'] === 'approved' ? 'success' : 
                             ($activity['status'] === 'rejected' ? 'danger' : 'warning'); 
                      ?>">
                        <?php echo ucfirst($activity['status']); ?>
                      </span>
                    </div>
                    <?php if ($activity['file_path']): ?>
                      <a href="<?php echo htmlspecialchars($activity['file_path']); ?>" class="btn btn-sm btn-outline-primary mt-2" target="_blank">
                        <i class="fas fa-download me-1"></i>View File
                      </a>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- Certificates -->
      <?php if (!empty($certificates)): ?>
        <div class="card">
          <div class="card-header">
            <i class="fas fa-certificate"></i>
            <h3>Certificates</h3>
          </div>
          <div class="row">
            <?php foreach ($certificates as $cert): ?>
              <div class="col-md-4 mb-3">
                <div class="card border">
                  <div class="card-body text-center">
                    <i class="fas fa-certificate fa-3x text-warning mb-3"></i>
                    <h6><?php echo htmlspecialchars($cert['title']); ?></h6>
                    <p class="text-muted small"><?php echo htmlspecialchars($cert['description']); ?></p>
                    <span class="badge bg-<?php 
                      echo $cert['status'] === 'approved' ? 'success' : 
                           ($cert['status'] === 'rejected' ? 'danger' : 'warning'); 
                    ?>">
                      <?php echo ucfirst($cert['status']); ?>
                    </span>
                    <br>
                    <small class="text-muted"><?php echo htmlspecialchars($cert['created_at']); ?></small>
                    <?php if ($cert['file_path']): ?>
                      <br>
                      <a href="<?php echo htmlspecialchars($cert['file_path']); ?>" class="btn btn-sm btn-outline-primary mt-2" target="_blank">
                        <i class="fas fa-eye me-1"></i>View
                      </a>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <!-- Academic Performance -->
      <?php if (!empty($marks)): ?>
        <div class="card">
          <div class="card-header">
            <i class="fas fa-chart-line"></i>
            <h3>Academic Performance</h3>
          </div>
          <div class="table-responsive">
            <table class="table table-striped">
              <thead>
                <tr>
                  <th>Subject</th>
                  <th>Marks</th>
                  <th>Percentage</th>
                  <th>Exam Type</th>
                  <th>Date</th>
                  <th>Teacher</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($marks as $mark): ?>
                  <tr>
                    <td><?php echo htmlspecialchars($mark['subject']); ?></td>
                    <td><?php echo $mark['marks_obtained']; ?>/<?php echo $mark['max_marks']; ?></td>
                    <td>
                      <?php 
                        $percentage = ($mark['marks_obtained'] / $mark['max_marks']) * 100;
                        $class = $percentage >= 75 ? 'success' : ($percentage >= 50 ? 'warning' : 'danger');
                      ?>
                      <span class="badge bg-<?php echo $class; ?>"><?php echo round($percentage, 2); ?>%</span>
                    </td>
                    <td><?php echo htmlspecialchars($mark['exam_type']); ?></td>
                    <td><?php echo htmlspecialchars($mark['exam_date']); ?></td>
                    <td><?php echo htmlspecialchars($mark['teacher_name'] ?: 'Unknown'); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endif; ?>

    <?php else: ?>
      <!-- No Student Selected -->
      <div class="card text-center">
        <div class="card-body">
          <i class="fas fa-user-graduate fa-5x text-muted mb-3"></i>
          <h3>Select a Student</h3>
          <p class="text-muted">Choose a student from the dropdown above to view their complete portfolio</p>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>