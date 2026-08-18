<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_login(['teacher']);
$user = current_user();

// Handle mark posting
if ($_POST['action'] ?? '' === 'post_marks') {
    $student_id = (int)($_POST['student_id'] ?? 0);
    $subject = $_POST['subject'] ?? '';
    $marks_obtained = (int)($_POST['marks_obtained'] ?? 0);
    $max_marks = (int)($_POST['max_marks'] ?? 0);
    $exam_type = $_POST['exam_type'] ?? '';
    $exam_date = $_POST['exam_date'] ?? '';
    
    if ($student_id && $subject && $marks_obtained >= 0 && $max_marks > 0) {
        $stmt = $mysqli->prepare('INSERT INTO student_marks (student_id, teacher_id, subject, marks_obtained, max_marks, exam_type, exam_date, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())');
        $stmt->bind_param('iisiiss', $student_id, $user['id'], $subject, $marks_obtained, $max_marks, $exam_type, $exam_date);
        
        if ($stmt->execute()) {
            $success_msg = 'Marks posted successfully!';
        } else {
            $error_msg = 'Failed to post marks.';
        }
        $stmt->close();
    } else {
        $error_msg = 'Please fill all required fields.';
    }
}

// Fetch students from teacher's department
$stmt = $mysqli->prepare('SELECT id, name, email, department FROM users WHERE role = "student" AND department = ? ORDER BY name');
$stmt->bind_param('s', $user['department']);
$stmt->execute();
$students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch recent marks posted by this teacher
$stmt = $mysqli->prepare('SELECT sm.*, u.name as student_name FROM student_marks sm JOIN users u ON sm.student_id = u.id WHERE sm.teacher_id = ? ORDER BY sm.created_at DESC LIMIT 20');
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$recent_marks = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$title = 'Post Marks';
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
    .btn-primary {
      background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
      border: none;
      border-radius: 10px;
      padding: 0.75rem 2rem;
      font-weight: 600;
      transition: all 0.3s;
    }
    .btn-primary:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(37, 99, 235, 0.4);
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
        <a href="/SIH/teacher/post_marks.php" class="nav-link active">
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
    <?php if (isset($success_msg)): ?>
      <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo $success_msg; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>
    
    <?php if (isset($error_msg)): ?>
      <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?php echo $error_msg; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <!-- Page Header -->
    <div class="page-header">
      <h1><i class="fas fa-edit me-3"></i>Post Student Marks</h1>
      <p class="text-muted">Enter marks for students in your department</p>
    </div>

    <!-- Post Marks Form -->
    <div class="card">
      <div class="card-header">
        <i class="fas fa-plus-circle"></i>
        <h3>Add New Marks</h3>
      </div>
      <form method="POST">
        <input type="hidden" name="action" value="post_marks">
        <div class="row">
          <div class="col-md-6">
            <div class="mb-3">
              <label class="form-label">Student</label>
              <select class="form-select" name="student_id" required>
                <option value="">Select Student</option>
                <?php foreach ($students as $student): ?>
                  <option value="<?php echo $student['id']; ?>">
                    <?php echo htmlspecialchars($student['name']); ?> (<?php echo htmlspecialchars($student['email']); ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="col-md-6">
            <div class="mb-3">
              <label class="form-label">Subject</label>
              <input type="text" class="form-control" name="subject" placeholder="e.g., Physics, Mathematics" required>
            </div>
          </div>
        </div>
        <div class="row">
          <div class="col-md-3">
            <div class="mb-3">
              <label class="form-label">Marks Obtained</label>
              <input type="number" class="form-control" name="marks_obtained" min="0" required>
            </div>
          </div>
          <div class="col-md-3">
            <div class="mb-3">
              <label class="form-label">Maximum Marks</label>
              <input type="number" class="form-control" name="max_marks" min="1" required>
            </div>
          </div>
          <div class="col-md-3">
            <div class="mb-3">
              <label class="form-label">Exam Type</label>
              <select class="form-select" name="exam_type" required>
                <option value="">Select Type</option>
                <option value="Internal">Internal Exam</option>
                <option value="Mid-term">Mid-term Exam</option>
                <option value="Final">Final Exam</option>
                <option value="Quiz">Quiz</option>
                <option value="Assignment">Assignment</option>
              </select>
            </div>
          </div>
          <div class="col-md-3">
            <div class="mb-3">
              <label class="form-label">Exam Date</label>
              <input type="date" class="form-control" name="exam_date" required>
            </div>
          </div>
        </div>
        <button type="submit" class="btn btn-primary">
          <i class="fas fa-save me-2"></i>Post Marks
        </button>
      </form>
    </div>

    <!-- Recent Marks -->
    <div class="card">
      <div class="card-header">
        <i class="fas fa-history"></i>
        <h3>Recently Posted Marks</h3>
      </div>
      <div class="table-responsive">
        <table class="table table-striped">
          <thead>
            <tr>
              <th>#</th>
              <th>Student</th>
              <th>Subject</th>
              <th>Marks</th>
              <th>Percentage</th>
              <th>Exam Type</th>
              <th>Exam Date</th>
              <th>Posted On</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($recent_marks)): ?>
              <tr>
                <td colspan="8" class="text-center">No marks posted yet.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($recent_marks as $i => $mark): ?>
                <tr>
                  <td><?php echo $i + 1; ?></td>
                  <td><?php echo htmlspecialchars($mark['student_name']); ?></td>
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
                  <td><?php echo htmlspecialchars($mark['created_at']); ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>