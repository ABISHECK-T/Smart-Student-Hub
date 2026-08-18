<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_login(['teacher']);
$user = current_user();

// Fetch pending and approved for teacher's department only
$dept = $user['department'];

// Pending
$stmt = $mysqli->prepare('SELECT a.id, a.title, a.created_at, u.name AS student_name FROM activities a JOIN users u ON a.student_id = u.id WHERE u.department = ? AND a.status = "pending" ORDER BY a.created_at DESC');
$stmt->bind_param('s', $dept);
$stmt->execute();
$pending = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Approved/Rejected
$stmt = $mysqli->prepare('SELECT a.id, a.title, a.status, a.updated_at, u.name AS student_name FROM activities a JOIN users u ON a.student_id = u.id WHERE u.department = ? AND a.status IN ("approved","rejected") ORDER BY a.updated_at DESC');
$stmt->bind_param('s', $dept);
$stmt->execute();
$processed = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$title = 'Teacher Dashboard';
?>
<?php
  $pendingCount = isset($pending) ? count($pending) : 0;
  $approvedCount = 0;
  $rejectedCount = 0;
  if (isset($processed)) {
    foreach ($processed as $row) {
      if ($row['status'] === 'approved') $approvedCount++;
      elseif ($row['status'] === 'rejected') $rejectedCount++;
    }
  }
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
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
    .dashboard-header {
      background: white;
      border-radius: 16px;
      padding: 2rem;
      margin-bottom: 2rem;
      box-shadow: 0 4px 6px rgba(0,0,0,0.05);
      display: flex;
      align-items: center;
    }
    .profile-avatar {
      width: 120px;
      height: 120px;
      border-radius: 50%;
      background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
      border: 4px solid white;
      box-shadow: 0 4px 8px rgba(0,0,0,0.1);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 3rem;
      color: white;
      margin-right: 2rem;
    }
    .profile-info h1 {
      color: #2563eb;
      font-size: 2.5rem;
      font-weight: 700;
      margin-bottom: 0.5rem;
    }
    .profile-meta {
      color: #64748b;
      font-size: 1.1rem;
      line-height: 1.6;
    }
    .info-card {
      background: white;
      border-radius: 16px;
      padding: 1.5rem;
      margin-bottom: 2rem;
      box-shadow: 0 4px 6px rgba(0,0,0,0.05);
      border-left: 4px solid #3b82f6;
    }
    .info-card-header {
      display: flex;
      align-items: center;
      margin-bottom: 1.5rem;
      color: #2563eb;
    }
    .info-card-header i {
      margin-right: 0.75rem;
      font-size: 1.25rem;
    }
    .info-card-header h3 {
      margin: 0;
      font-size: 1.5rem;
      font-weight: 600;
    }
    .info-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 1.5rem;
    }
    .info-row {
      display: flex;
      justify-content: space-between;
      margin-bottom: 1rem;
      padding-bottom: 1rem;
      border-bottom: 1px solid #e5e7eb;
    }
    .info-row:last-child {
      margin-bottom: 0;
      padding-bottom: 0;
      border-bottom: none;
    }
    .info-label {
      font-weight: 600;
      color: #374151;
    }
    .info-value {
      color: #64748b;
      text-align: right;
      flex: 1;
      margin-left: 1rem;
    }
    .list-items {
      list-style: none;
      padding: 0;
      margin: 0;
    }
    .list-items li {
      margin-bottom: 0.5rem;
      position: relative;
      padding-left: 1.5rem;
      color: #64748b;
    }
    .list-items li:before {
      content: '•';
      color: #3b82f6;
      position: absolute;
      left: 0;
    }
    .action-buttons {
      display: flex;
      gap: 1rem;
      margin-top: 2rem;
    }
    .btn-primary {
      background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
      border: none;
      border-radius: 10px;
      padding: 0.75rem 2rem;
      font-weight: 600;
      transition: all 0.3s;
      color: white;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
    }
    .btn-primary:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(37, 99, 235, 0.4);
      color: white;
    }
    .btn-secondary {
      background: #64748b;
      border: none;
      border-radius: 10px;
      padding: 0.75rem 2rem;
      font-weight: 600;
      color: white;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
    }
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 1.5rem;
      margin-bottom: 2rem;
    }
    .stat-card {
      background: white;
      border-radius: 12px;
      padding: 1.5rem;
      box-shadow: 0 4px 6px rgba(0,0,0,0.05);
      text-align: center;
    }
    .stat-number {
      font-size: 2.5rem;
      font-weight: 700;
      margin-bottom: 0.5rem;
    }
    .stat-label {
      color: #64748b;
      font-size: 1rem;
    }
    .stat-pending { color: #f59e0b; }
    .stat-approved { color: #10b981; }
    .stat-rejected { color: #ef4444; }
    @media (max-width: 768px) {
      .sidebar {
        transform: translateX(-100%);
      }
      .main-content {
        margin-left: 0;
        padding: 1rem;
      }
      .dashboard-header {
        flex-direction: column;
        text-align: center;
      }
      .profile-avatar {
        margin-right: 0;
        margin-bottom: 1rem;
      }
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
        <a href="/SIH/teacher/dashboard.php" class="nav-link active">
          <i class="fas fa-home"></i> Dashboard
        </a>
      </li>
      <li class="nav-item">
        <a href="/SIH/teacher/profile.php" class="nav-link">
          <i class="fas fa-user"></i> Profile
        </a>
      </li>
      <li class="nav-item">
        <a href="/SIH/teacher/department_students.php" class="nav-link">
          <i class="fas fa-users"></i> Department Students
        </a>
      </li>
      <li class="nav-item">
        <a href="/SIH/teacher/marks_update.php" class="nav-link">
          <i class="fas fa-edit"></i> Update Marks
        </a>
      </li>
      <li class="nav-item">
        <a href="/SIH/teacher/class_consolidate.php" class="nav-link">
          <i class="fas fa-clipboard-list"></i> Class Consolidate
        </a>
      </li>
      <li class="nav-item">
        <a href="/SIH/teacher/post_marks.php" class="nav-link">
          <i class="fas fa-clipboard-check"></i> Post Marks
        </a>
      </li>
      <li class="nav-item">
        <a href="/SIH/teacher/portfolio.php" class="nav-link">
          <i class="fas fa-folder-open"></i> Student Portfolio
        </a>
      </li>
      <li class="nav-item">
        <a href="/SIH/teacher/review_certificates.php" class="nav-link">
          <i class="fas fa-certificate"></i> Review Certificates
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
    <!-- Dashboard Header -->
    <div class="dashboard-header">
      <div class="profile-avatar">
        <?php if (!empty($user['profile_image'])): ?>
          <img src="<?php echo htmlspecialchars($user['profile_image']); ?>" alt="Profile" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
        <?php else: ?>
          <i class="fas fa-user"></i>
        <?php endif; ?>
      </div>
      <div class="profile-info">
        <h1>Mr. <?php echo htmlspecialchars($user['name']); ?></h1>
        <div class="profile-meta">
          <div><strong><?php echo htmlspecialchars($user['department'] ?? 'Department'); ?> Lecturer</strong> | Faculty ID: <?php echo htmlspecialchars($user['faculty_id'] ?? 'TCH' . $user['id']); ?></div>
          <div><strong>Department:</strong> <?php echo htmlspecialchars($user['department'] ?? 'Not Set'); ?> | <strong>Experience:</strong> <?php echo ($user['experience_years'] ?? 0); ?> Years</div>
        </div>
      </div>
    </div>

    <!-- Stats Grid -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-number stat-pending"><?php echo $pendingCount; ?></div>
        <div class="stat-label">Pending Reviews</div>
      </div>
      <div class="stat-card">
        <div class="stat-number stat-approved"><?php echo $approvedCount; ?></div>
        <div class="stat-label">Approved Activities</div>
      </div>
      <div class="stat-card">
        <div class="stat-number stat-rejected"><?php echo $rejectedCount; ?></div>
        <div class="stat-label">Rejected Activities</div>
      </div>
    </div>

    <!-- Personal Information -->
    <div class="info-card">
      <div class="info-card-header">
        <i class="fas fa-info-circle"></i>
        <h3>Personal Information</h3>
      </div>
      <div class="info-grid">
        <div>
          <div class="info-row">
            <span class="info-label">Email:</span>
            <span class="info-value"><?php echo htmlspecialchars($user['email']); ?></span>
          </div>
          <div class="info-row">
            <span class="info-label">Phone:</span>
            <span class="info-value"><?php echo htmlspecialchars($user['phone'] ?? '+91 98765 43210'); ?></span>
          </div>
        </div>
        <div>
          <div class="info-row">
            <span class="info-label">Address:</span>
            <span class="info-value"><?php echo htmlspecialchars($user['address'] ?? 'Chennai, Tamil Nadu'); ?></span>
          </div>
        </div>
      </div>
    </div>

    <!-- Professional Information -->
    <div class="info-card">
      <div class="info-card-header">
        <i class="fas fa-briefcase"></i>
        <h3>Professional Information</h3>
      </div>
      <div class="info-grid">
        <div>
          <h5 class="mb-3">Subjects Taught:</h5>
          <?php if (!empty($user['subjects_taught'])): ?>
            <ul class="list-items">
              <?php foreach (explode(',', $user['subjects_taught']) as $subject): ?>
                <li><?php echo htmlspecialchars(trim($subject)); ?></li>
              <?php endforeach; ?>
            </ul>
          <?php else: ?>
            <ul class="list-items">
              <li>Physics (B.Sc & M.Sc)</li>
              <li>Applied Mechanics</li>
            </ul>
          <?php endif; ?>
        </div>
        <div>
          <h5 class="mb-3">Special Skills:</h5>
          <?php if (!empty($user['special_skills'])): ?>
            <ul class="list-items">
              <?php foreach (explode(',', $user['special_skills']) as $skill): ?>
                <li><?php echo htmlspecialchars(trim($skill)); ?></li>
              <?php endforeach; ?>
            </ul>
          <?php else: ?>
            <ul class="list-items">
              <li>Research in Quantum Mechanics</li>
              <li>Mentoring Science Projects</li>
            </ul>
          <?php endif; ?>
        </div>
        <div>
          <h5 class="mb-3">Achievements:</h5>
          <?php if (!empty($user['achievements'])): ?>
            <ul class="list-items">
              <?php foreach (explode(',', $user['achievements']) as $achievement): ?>
                <li><?php echo htmlspecialchars(trim($achievement)); ?></li>
              <?php endforeach; ?>
            </ul>
          <?php else: ?>
            <ul class="list-items">
              <li>Best Faculty Award (2022)</li>
              <li>Published 5 International Research Papers</li>
            </ul>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Action Buttons -->
    <div class="action-buttons">
      <a href="/SIH/teacher/timetable.php" class="btn-primary">
        <i class="fas fa-calendar-alt me-2"></i>View Timetable
      </a>
      <a href="/SIH/teacher/dashboard.php" class="btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
      </a>
    </div>

    <!-- Recent Activities -->
    <?php if (!empty($pending) || !empty($processed)): ?>
      <div class="info-card">
        <div class="info-card-header">
          <i class="fas fa-tasks"></i>
          <h3>Recent Activities</h3>
        </div>
        
        <?php if (!empty($pending)): ?>
          <h5 class="mb-3">Pending Approvals:</h5>
          <div class="table-responsive mb-4">
            <table class="table table-striped">
              <thead><tr><th>#</th><th>Title</th><th>Student</th><th>Submitted</th><th>Actions</th></tr></thead>
              <tbody>
                <?php foreach (array_slice($pending, 0, 5) as $i => $p): ?>
                  <tr>
                    <td><?php echo $i+1; ?></td>
                    <td><?php echo htmlspecialchars($p['title']); ?></td>
                    <td><?php echo htmlspecialchars($p['student_name']); ?></td>
                    <td><?php echo htmlspecialchars($p['created_at']); ?></td>
                    <td>
                      <a class="btn btn-sm btn-success" href="/SIH/teacher/review.php?id=<?php echo $p['id']; ?>">Review</a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>

        <?php if (!empty($processed)): ?>
          <h5 class="mb-3">Recent Processed:</h5>
          <div class="table-responsive">
            <table class="table table-striped">
              <thead><tr><th>#</th><th>Title</th><th>Student</th><th>Status</th><th>Updated</th></tr></thead>
              <tbody>
                <?php foreach (array_slice($processed, 0, 5) as $i => $p): ?>
                  <tr>
                    <td><?php echo $i+1; ?></td>
                    <td><?php echo htmlspecialchars($p['title']); ?></td>
                    <td><?php echo htmlspecialchars($p['student_name']); ?></td>
                    <td>
                      <?php if ($p['status'] === 'approved'): ?>
                        <span class="badge bg-success">Approved</span>
                      <?php else: ?>
                        <span class="badge bg-danger">Rejected</span>
                      <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($p['updated_at']); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>