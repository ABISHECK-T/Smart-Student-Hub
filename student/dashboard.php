<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/points_system.php';
require_login(['student']);
$user = current_user();

// Get student statistics
$stmt = $mysqli->prepare('
    SELECT 
        COUNT(*) as total_activities,
        COUNT(CASE WHEN status = "approved" THEN 1 END) as approved_activities,
        COUNT(CASE WHEN status = "pending" THEN 1 END) as pending_activities,
        COUNT(CASE WHEN status = "rejected" THEN 1 END) as rejected_activities
    FROM activities 
    WHERE student_id = ?
');
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get recent activities
$stmt = $mysqli->prepare('
    SELECT title, status, created_at, event_level, achievement_level, activity_type
    FROM activities 
    WHERE student_id = ? 
    ORDER BY created_at DESC 
    LIMIT 5
');
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$recent_activities = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Calculate total points (including academic marks)
$total_points = get_student_total_points($mysqli, $user['id']);
$activity_points = $total_points - get_student_academic_points($mysqli, $user['id']);
$academic_points = get_student_academic_points($mysqli, $user['id']);

// Get ranking
$ranking = get_student_ranking($mysqli, $user['id']);

// Get recent marks
$stmt = $mysqli->prepare('
    SELECT sm.*, u.name as teacher_name 
    FROM student_marks sm 
    LEFT JOIN users u ON sm.teacher_id = u.id
    WHERE sm.student_id = ? 
    ORDER BY sm.created_at DESC 
    LIMIT 5
');
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$recent_marks = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Calculate overall academic performance
$stmt = $mysqli->prepare('
    SELECT AVG((marks/max_marks)*100) as avg_percentage
    FROM student_marks 
    WHERE student_id = ?
');
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$academic_avg = $stmt->get_result()->fetch_assoc()['avg_percentage'] ?? 0;
$stmt->close();

$title = 'Student Dashboard';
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
    .process-step {
      text-align: center;
    }
    .step-number {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-weight: bold;
      margin-bottom: 10px;
    }
    .step-title {
      font-weight: bold;
      margin-bottom: 5px;
    }
    .step-desc {
      font-size: 12px;
      color: #6c757d;
    }
    :root {
      --gradient-warning: linear-gradient(135deg, #ff9a56 0%, #ff6b35 100%);
      --gradient-info: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
      <a class="nav-link active" href="/SIH/student/dashboard.php">
        <i class="fas fa-tachometer-alt me-3"></i>Dashboard
      </a>
      <a class="nav-link" href="/SIH/student/dashboard.php">
        <i class="fas fa-home me-3"></i>Student Home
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
      <a class="nav-link" href="/SIH/student/view_marks.php">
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
    <div class="profile-header d-flex align-items-center">
      <div class="avatar">
        <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
      </div>
      <div>
        <h3 class="mb-1"><?php echo htmlspecialchars($user['name']); ?></h3>
        <p class="mb-1 opacity-75">Roll No: <?php echo htmlspecialchars($user['email']); ?></p>
      </div>
    </div>

    <div class="row g-4 mb-4">
      <div class="col-md-3">
        <div class="stat-card">
          <div class="stat-icon" style="background: var(--gradient-success);">
            <i class="fas fa-trophy text-white"></i>
          </div>
          <div class="stat-value"><?php echo number_format($total_points); ?></div>
          <div class="stat-label">Total Points</div>
          <small class="text-muted">Activities: <?php echo $activity_points; ?> + Academic: <?php echo $academic_points; ?></small>
        </div>
      </div>
      <div class="col-md-3">
        <div class="stat-card">
          <div class="stat-icon" style="background: var(--gradient-primary);">
            <i class="fas fa-medal text-white"></i>
          </div>
          <div class="stat-value"><?php echo $stats['approved_activities']; ?></div>
          <div class="stat-label">Approved Activities</div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="stat-card">
          <div class="stat-icon" style="background: var(--gradient-warning);">
            <i class="fas fa-graduation-cap text-white"></i>
          </div>
          <div class="stat-value"><?php echo number_format($academic_avg, 1); ?>%</div>
          <div class="stat-label">Academic Average</div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="stat-card">
          <div class="stat-icon" style="background: var(--gradient-info);">
            <i class="fas fa-chart-line text-white"></i>
          </div>
          <div class="stat-value"><?php echo $ranking['rank']; ?>/<?php echo $ranking['total_students']; ?></div>
          <div class="stat-label">Department Rank</div>
        </div>
      </div>
    </div>

    <!-- Activity Flow Status -->
    <div class="row mb-4">
      <div class="col-12">
        <div class="card">
          <div class="card-body">
            <h5 class="card-title text-primary mb-4">
              <i class="fas fa-clipboard-list me-2"></i>Recent Activity Status
            </h5>
            <?php if (!empty($recent_activities)): ?>
              <div class="table-responsive">
                <table class="table table-hover">
                  <thead class="table-light">
                    <tr>
                      <th>Activity</th>
                      <th>Type/Level</th>
                      <th>Status</th>
                      <th>Points</th>
                      <th>Submitted</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($recent_activities as $activity): ?>
                    <?php 
                      $points = 0;
                      if ($activity['status'] === 'approved') {
                        $points = calculate_activity_points(
                          $activity['event_level'], 
                          $activity['achievement_level'], 
                          $activity['activity_type']
                        );
                      }
                      $status_class = match($activity['status']) {
                        'approved' => 'success',
                        'pending' => 'warning', 
                        'rejected' => 'danger',
                        default => 'secondary'
                      };
                      $status_icon = match($activity['status']) {
                        'approved' => 'fa-check-circle',
                        'pending' => 'fa-clock',
                        'rejected' => 'fa-times-circle',
                        default => 'fa-question-circle'
                      };
                    ?>
                    <tr>
                      <td>
                        <strong><?php echo htmlspecialchars($activity['title']); ?></strong>
                      </td>
                      <td>
                        <small class="text-muted">
                          <?php if ($activity['activity_type']): ?>
                            <span class="badge bg-light text-dark me-1"><?php echo $activity['activity_type']; ?></span>
                          <?php endif; ?>
                          <?php if ($activity['event_level']): ?>
                            <span class="badge bg-info"><?php echo $activity['event_level']; ?></span>
                          <?php endif; ?>
                          <?php if ($activity['achievement_level']): ?>
                            <span class="badge bg-warning"><?php echo $activity['achievement_level']; ?></span>
                          <?php endif; ?>
                        </small>
                      </td>
                      <td>
                        <span class="badge bg-<?php echo $status_class; ?>">
                          <i class="fas <?php echo $status_icon; ?> me-1"></i>
                          <?php echo ucfirst($activity['status']); ?>
                        </span>
                      </td>
                      <td>
                        <?php if ($points > 0): ?>
                          <span class="badge bg-success"><?php echo $points; ?> pts</span>
                        <?php else: ?>
                          <span class="text-muted">-</span>
                        <?php endif; ?>
                      </td>
                      <td>
                        <small class="text-muted">
                          <?php echo date('M j, Y', strtotime($activity['created_at'])); ?>
                        </small>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
              <div class="text-center mt-3">
                <a href="certificates.php" class="btn btn-outline-primary">
                  <i class="fas fa-list me-2"></i>View All Activities
                </a>
              </div>
            <?php else: ?>
              <div class="text-center py-4">
                <i class="fas fa-clipboard-list fa-3x text-muted mb-3"></i>
                <p class="text-muted">No activities submitted yet</p>
                <a href="upload_certificate.php" class="btn btn-primary">
                  <i class="fas fa-plus me-2"></i>Submit Your First Activity
                </a>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

    <!-- Recent Academic Performance -->
    <?php if (!empty($recent_marks)): ?>
    <div class="row mb-4">
      <div class="col-12">
        <div class="card">
          <div class="card-body">
            <h5 class="card-title text-primary mb-4">
              <i class="fas fa-chart-line me-2"></i>Recent Academic Performance
            </h5>
            <div class="table-responsive">
              <table class="table table-sm">
                <thead class="table-light">
                  <tr>
                    <th>Subject</th>
                    <th>Semester</th>
                    <th>Exam Type</th>
                    <th>Marks</th>
                    <th>Grade</th>
                    <th>Teacher</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($recent_marks as $mark): ?>
                  <?php 
                    $percentage = ($mark['marks'] / $mark['max_marks']) * 100;
                    $grade_class = '';
                    if ($percentage >= 90) $grade_class = 'bg-success';
                    elseif ($percentage >= 80) $grade_class = 'bg-primary'; 
                    elseif ($percentage >= 70) $grade_class = 'bg-info';
                    elseif ($percentage >= 60) $grade_class = 'bg-warning';
                    else $grade_class = 'bg-danger';
                  ?>
                  <tr>
                    <td><strong><?php echo htmlspecialchars($mark['subject']); ?></strong></td>
                    <td>Sem <?php echo $mark['semester']; ?></td>
                    <td>
                      <span class="badge bg-light text-dark"><?php echo htmlspecialchars($mark['exam_type']); ?></span>
                    </td>
                    <td><?php echo $mark['marks']; ?>/<?php echo $mark['max_marks']; ?></td>
                    <td>
                      <span class="badge <?php echo $grade_class; ?> text-white">
                        <?php echo number_format($percentage, 1); ?>%
                      </span>
                    </td>
                    <td><small><?php echo htmlspecialchars($mark['teacher_name'] ?? 'Unknown'); ?></small></td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <div class="text-center mt-3">
              <a href="view_marks.php" class="btn btn-outline-primary">
                <i class="fas fa-list me-2"></i>View All Marks
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <!-- Activity Flow Guide -->
    <div class="row mb-4">
      <div class="col-12">
        <div class="card bg-light">
          <div class="card-body">
            <h5 class="card-title text-primary mb-4">
              <i class="fas fa-route me-2"></i>How the Activity Process Works
            </h5>
            <div class="row">
              <div class="col-md-2 text-center mb-3">
                <div class="process-step">
                  <div class="step-number bg-primary text-white">1</div>
                  <div class="step-title">Submit</div>
                  <div class="step-desc">Upload activity certificate</div>
                </div>
              </div>
              <div class="col-md-2 text-center mb-3">
                <div class="process-step">
                  <div class="step-number bg-warning text-white">2</div>
                  <div class="step-title">Review</div>
                  <div class="step-desc">Teacher reviews submission</div>
                </div>
              </div>
              <div class="col-md-2 text-center mb-3">
                <div class="process-step">
                  <div class="step-number bg-success text-white">3</div>
                  <div class="step-title">Approve</div>
                  <div class="step-desc">Activity gets approved</div>
                </div>
              </div>
              <div class="col-md-2 text-center mb-3">
                <div class="process-step">
                  <div class="step-number bg-info text-white">4</div>
                  <div class="step-title">Points</div>
                  <div class="step-desc">Points are calculated</div>
                </div>
              </div>
              <div class="col-md-2 text-center mb-3">
                <div class="process-step">
                  <div class="step-number bg-secondary text-white">5</div>
                  <div class="step-title">Portfolio</div>
                  <div class="step-desc">Added to portfolio</div>
                </div>
              </div>
              <div class="col-md-2 text-center mb-3">
                <div class="process-step">
                  <div class="step-number bg-dark text-white">6</div>
                  <div class="step-title">Ranking</div>
                  <div class="step-desc">Updates your rank</div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-body">
        <h5 class="card-title text-primary mb-4">Personal Information</h5>
        <div class="row">
          <div class="col-md-6">
            <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
            <p><strong>Department:</strong> <?php echo htmlspecialchars($user['department']); ?></p>
          </div>
          <div class="col-md-6">
            <p><strong>Year of Study:</strong> 2nd Year</p>
            <p><strong>Contact Number:</strong> +91-7339550013</p>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="/SIH/assets/js/student-common.js"></script>
</body>
</html>