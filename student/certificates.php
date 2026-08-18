<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_login(['student']);
$user = current_user();

// Fetch student's certificates
$stmt = $mysqli->prepare('SELECT * FROM student_certificates WHERE student_id = ? ORDER BY created_at DESC');
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$certificates = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get counts for statistics
$pending_count = count(array_filter($certificates, fn($c) => $c['status'] === 'pending'));
$approved_count = count(array_filter($certificates, fn($c) => $c['status'] === 'approved'));
$rejected_count = count(array_filter($certificates, fn($c) => $c['status'] === 'rejected'));

$title = 'My Certificates';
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
      <a class="nav-link" href="/SIH/student/dashboard.php">
        <i class="fas fa-home me-3"></i>Student Home
      </a>
      <a class="nav-link active" href="/SIH/student/certificates.php">
        <i class="fas fa-certificate me-3"></i>View Certificates
      </a>
      <a class="nav-link" href="/SIH/student/upload_certificate.php">
        <i class="fas fa-upload me-3"></i>Upload Certificate
      </a>
      <a class="nav-link" href="/SIH/student/my_activities.php">
        <i class="fas fa-tasks me-3"></i>Assessments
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
        <h3 class="mb-1">My Certificates</h3>
        <p class="mb-1 opacity-75">View and manage your uploaded certificates</p>
      </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row g-4 mb-4">
      <div class="col-md-3">
        <div class="stat-card">
          <div class="stat-icon" style="background: var(--gradient-primary);">
            <i class="fas fa-certificate text-white"></i>
          </div>
          <div class="stat-value"><?php echo count($certificates); ?></div>
          <div class="stat-label">Total Certificates</div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="stat-card">
          <div class="stat-icon" style="background: var(--gradient-success);">
            <i class="fas fa-check-circle text-white"></i>
          </div>
          <div class="stat-value"><?php echo $approved_count; ?></div>
          <div class="stat-label">Approved</div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="stat-card">
          <div class="stat-icon" style="background: var(--gradient-warning);">
            <i class="fas fa-clock text-white"></i>
          </div>
          <div class="stat-value"><?php echo $pending_count; ?></div>
          <div class="stat-label">Pending</div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="stat-card">
          <div class="stat-icon" style="background: var(--gradient-danger);">
            <i class="fas fa-times-circle text-white"></i>
          </div>
          <div class="stat-value"><?php echo $rejected_count; ?></div>
          <div class="stat-label">Rejected</div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-4">
          <h5 class="card-title text-primary mb-0">
            <i class="fas fa-certificate me-2"></i>Certificate Portfolio
          </h5>
          <a href="/SIH/student/upload_certificate.php" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i>Upload New Certificate
          </a>
        </div>

        <?php if (empty($certificates)): ?>
          <div class="text-center py-5">
            <i class="fas fa-certificate fa-5x text-muted mb-3"></i>
            <h4>No Certificates Yet</h4>
            <p class="text-muted">Start building your portfolio by uploading your first certificate!</p>
            <a href="/SIH/student/upload_certificate.php" class="btn btn-primary">
              <i class="fas fa-upload me-2"></i>Upload Certificate
            </a>
          </div>
        <?php else: ?>
          <div class="row">
            <?php foreach ($certificates as $cert): ?>
              <div class="col-lg-4 col-md-6 mb-4">
                <div class="card border h-100">
                  <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                      <div class="text-warning">
                        <i class="fas fa-certificate fa-2x"></i>
                      </div>
                      <span class="badge bg-<?php 
                        echo $cert['status'] === 'approved' ? 'success' : 
                             ($cert['status'] === 'rejected' ? 'danger' : 'warning'); 
                      ?>">
                        <?php echo ucfirst($cert['status']); ?>
                      </span>
                    </div>
                    
                    <h6 class="card-title"><?php echo htmlspecialchars($cert['title']); ?></h6>
                    
                    <?php if ($cert['certificate_type']): ?>
                      <div class="mb-2">
                        <small class="text-muted">
                          <i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($cert['certificate_type']); ?>
                        </small>
                      </div>
                    <?php endif; ?>
                    
                    <p class="card-text text-muted small">
                      <?php echo htmlspecialchars(substr($cert['description'], 0, 100)); ?>
                      <?php echo strlen($cert['description']) > 100 ? '...' : ''; ?>
                    </p>
                    
                    <?php if ($cert['issuing_organization']): ?>
                      <div class="mb-2">
                        <small class="text-muted">
                          <i class="fas fa-building me-1"></i><?php echo htmlspecialchars($cert['issuing_organization']); ?>
                        </small>
                      </div>
                    <?php endif; ?>
                    
                    <?php if ($cert['issue_date']): ?>
                      <div class="mb-3">
                        <small class="text-muted">
                          <i class="fas fa-calendar me-1"></i><?php echo date('M d, Y', strtotime($cert['issue_date'])); ?>
                        </small>
                      </div>
                    <?php endif; ?>
                    
                    <div class="d-flex justify-content-between align-items-center">
                      <?php if ($cert['file_path']): ?>
                        <a href="<?php echo htmlspecialchars($cert['file_path']); ?>" class="btn btn-sm btn-outline-primary" target="_blank">
                          <i class="fas fa-eye me-1"></i>View
                        </a>
                      <?php endif; ?>
                      <small class="text-muted">
                        Uploaded: <?php echo date('M d, Y', strtotime($cert['created_at'])); ?>
                      </small>
                    </div>
                    
                    <?php if ($cert['status'] === 'rejected' && $cert['rejection_reason']): ?>
                      <div class="mt-3">
                        <div class="alert alert-danger alert-sm" role="alert">
                          <strong>Rejection Reason:</strong><br>
                          <?php echo htmlspecialchars($cert['rejection_reason']); ?>
                        </div>
                      </div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <?php if (!empty($certificates)): ?>
      <div class="card">
        <div class="card-body">
          <h6 class="text-primary mb-3">
            <i class="fas fa-info-circle me-2"></i>Certificate Status Guide
          </h6>
          <div class="row">
            <div class="col-md-4">
              <div class="d-flex align-items-center mb-2">
                <span class="badge bg-warning me-2">Pending</span>
                <small class="text-muted">Awaiting teacher review</small>
              </div>
            </div>
            <div class="col-md-4">
              <div class="d-flex align-items-center mb-2">
                <span class="badge bg-success me-2">Approved</span>
                <small class="text-muted">Verified and added to portfolio</small>
              </div>
            </div>
            <div class="col-md-4">
              <div class="d-flex align-items-center mb-2">
                <span class="badge bg-danger me-2">Rejected</span>
                <small class="text-muted">Needs revision or correction</small>
              </div>
            </div>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="/SIH/assets/js/student-common.js"></script>
</body>
</html>