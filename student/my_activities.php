<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_login(['student']);
$user = current_user();

$stmt = $mysqli->prepare('SELECT id, title, description, category, activity_type, event_level, achievement_level, activity_date, file_path, status, created_at, review_comment FROM activities WHERE student_id = ? ORDER BY created_at DESC');
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$result = $stmt->get_result();
$rows = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$title = 'My Activities';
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
  <style>
    body {
      font-family: 'Inter', sans-serif;
      background-color: #f8f9fa;
    }
    .sidebar {
      background: linear-gradient(180deg, #007bff 0%, #0056b3 100%);
      min-height: 100vh;
      position: fixed;
      top: 0;
      left: 0;
      width: 250px;
      z-index: 1000;
    }
    .sidebar .nav-link {
      color: white;
      padding: 15px 20px;
      border-radius: 0;
      margin: 2px 0;
      transition: all 0.3s ease;
    }
    .sidebar .nav-link:hover {
      background-color: rgba(255,255,255,0.1);
      color: white;
    }
    .sidebar .nav-link.active {
      background-color: rgba(255,255,255,0.2);
      color: white;
    }
    .main-content {
      margin-left: 250px;
      padding: 20px;
    }
    .card {
      border: none;
      border-radius: 12px;
      box-shadow: 0 4px 6px rgba(0,0,0,0.07);
    }
    .activity-card {
      border: 1px solid #e9ecef;
      border-radius: 12px;
      padding: 20px;
      margin-bottom: 20px;
      transition: all 0.3s ease;
    }
    .activity-card:hover {
      box-shadow: 0 4px 12px rgba(0,0,0,0.1);
      transform: translateY(-2px);
    }
    .activity-type-badge {
      background: linear-gradient(45deg, #007bff, #0056b3);
      color: white;
      padding: 5px 12px;
      border-radius: 20px;
      font-size: 0.8rem;
      font-weight: 500;
    }
    .achievement-badge {
      background: linear-gradient(45deg, #28a745, #20c997);
      color: white;
      padding: 4px 10px;
      border-radius: 15px;
      font-size: 0.75rem;
    }
  </style>
</head>
<body>
  <div class="sidebar">
    <div class="p-3 border-bottom border-light border-opacity-25">
      <h5 class="text-white mb-0">
        <i class="fas fa-university me-2"></i>Student Hub
      </h5>
    </div>
    <nav class="nav nav-pills flex-column">
      <a class="nav-link" href="/SIH/student/dashboard.php">
        <i class="fas fa-tachometer-alt me-3"></i>Dashboard
      </a>
      <a class="nav-link" href="/SIH/student/dashboard.php">
        <i class="fas fa-home me-3"></i>Student Home
      </a>
      <a class="nav-link active" href="/SIH/student/my_activities.php">
        <i class="fas fa-certificate me-3"></i>View Certificates
      </a>
      <a class="nav-link" href="/SIH/student/upload.php">
        <i class="fas fa-upload me-3"></i>Upload Certificate
      </a>
      <a class="nav-link" href="/SIH/student/my_activities.php">
        <i class="fas fa-tasks me-3"></i>Assessments
      </a>
    </nav>
    <div class="mt-auto p-3">
      <a href="/SIH/logout.php" class="btn btn-outline-light btn-sm w-100">
        <i class="fas fa-sign-out-alt me-2"></i>Logout
      </a>
    </div>
  </div>

  <div class="main-content">
    <div class="d-flex align-items-center mb-4">
      <i class="fas fa-certificate text-primary me-3 fs-4"></i>
      <h4 class="mb-0">My Activity Certificates</h4>
    </div>

    <?php if (empty($rows)): ?>
      <div class="card text-center">
        <div class="card-body py-5">
          <i class="fas fa-folder-open text-muted" style="font-size: 4rem;"></i>
          <h5 class="mt-4 text-muted">No Activities Yet</h5>
          <p class="text-muted mb-4">You haven't uploaded any certificates yet.</p>
          <a href="/SIH/student/upload.php" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i>Upload Your First Certificate
          </a>
        </div>
      </div>
    <?php else: ?>
      <div class="row">
        <?php foreach ($rows as $i => $r): ?>
          <div class="col-md-6 mb-4">
            <div class="activity-card">
              <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                  <h6 class="mb-2"><?php echo htmlspecialchars($r['title']); ?></h6>
                  <?php if ($r['activity_type']): ?>
                    <span class="activity-type-badge me-2"><?php echo ucfirst(str_replace('_', ' ', $r['activity_type'])); ?></span>
                  <?php endif; ?>
                  <?php if ($r['achievement_level']): ?>
                    <span class="achievement-badge"><?php echo ucfirst($r['achievement_level']); ?></span>
                  <?php endif; ?>
                </div>
                <div>
                  <?php if ($r['status'] === 'approved'): ?>
                    <span class="badge bg-success"><i class="fas fa-check me-1"></i>Approved</span>
                  <?php elseif ($r['status'] === 'rejected'): ?>
                    <span class="badge bg-danger"><i class="fas fa-times me-1"></i>Rejected</span>
                  <?php else: ?>
                    <span class="badge bg-warning text-dark"><i class="fas fa-clock me-1"></i>Pending</span>
                  <?php endif; ?>
                </div>
              </div>

              <?php if ($r['description']): ?>
                <p class="text-muted small mb-3"><?php echo htmlspecialchars($r['description']); ?></p>
              <?php endif; ?>

              <div class="row text-muted small mb-3">
                <?php if ($r['activity_date']): ?>
                  <div class="col-6">
                    <i class="fas fa-calendar me-2"></i><?php echo date('M d, Y', strtotime($r['activity_date'])); ?>
                  </div>
                <?php endif; ?>
                <?php if ($r['event_level']): ?>
                  <div class="col-6">
                    <i class="fas fa-trophy me-2"></i><?php echo ucfirst($r['event_level']); ?> Level
                  </div>
                <?php endif; ?>
              </div>

              <div class="d-flex justify-content-between align-items-center">
                <small class="text-muted">
                  <i class="fas fa-clock me-1"></i>
                  Submitted <?php echo date('M d, Y', strtotime($r['created_at'])); ?>
                </small>
                <?php if ($r['file_path']): ?>
                  <a href="<?php echo htmlspecialchars($r['file_path']); ?>" target="_blank" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-eye me-1"></i>View
                  </a>
                <?php endif; ?>
              </div>

              <?php if ($r['review_comment']): ?>
                <div class="mt-3 p-3 bg-light rounded">
                  <small class="text-muted">
                    <i class="fas fa-comment me-2"></i><strong>Review Comment:</strong><br>
                    <?php echo htmlspecialchars($r['review_comment']); ?>
                  </small>
                </div>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>