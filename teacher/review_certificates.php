<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_login(['teacher']);
$user = current_user();

// Handle certificate approval/rejection
if ($_POST['action'] ?? '' === 'review_certificate') {
    $certificate_id = (int)($_POST['certificate_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $rejection_reason = $_POST['rejection_reason'] ?? '';
    
    if ($certificate_id && in_array($status, ['approved', 'rejected'])) {
        $stmt = $mysqli->prepare('UPDATE student_certificates SET status = ?, reviewer_id = ?, rejection_reason = ?, updated_at = NOW() WHERE id = ?');
        $stmt->bind_param('sisi', $status, $user['id'], $rejection_reason, $certificate_id);
        
        if ($stmt->execute()) {
            $success_msg = 'Certificate ' . $status . ' successfully!';
        } else {
            $error_msg = 'Failed to update certificate status.';
        }
        $stmt->close();
    }
}

// Fetch pending certificates from students in teacher's department
$stmt = $mysqli->prepare('
    SELECT sc.*, u.name as student_name, u.email as student_email 
    FROM student_certificates sc 
    JOIN users u ON sc.student_id = u.id 
    WHERE u.department = ? AND sc.status = "pending" 
    ORDER BY sc.created_at DESC
');
$stmt->bind_param('s', $user['department']);
$stmt->execute();
$pending_certificates = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch recently reviewed certificates
$stmt = $mysqli->prepare('
    SELECT sc.*, u.name as student_name, u.email as student_email 
    FROM student_certificates sc 
    JOIN users u ON sc.student_id = u.id 
    WHERE u.department = ? AND sc.reviewer_id = ? AND sc.status IN ("approved", "rejected")
    ORDER BY sc.updated_at DESC LIMIT 10
');
$stmt->bind_param('si', $user['department'], $user['id']);
$stmt->execute();
$reviewed_certificates = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$title = 'Review Certificates';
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
    .certificate-card {
      border: 1px solid #e5e7eb;
      border-radius: 12px;
      padding: 1.5rem;
      margin-bottom: 1.5rem;
      background: #fafbfc;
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
        <a href="/SIH/teacher/review_certificates.php" class="nav-link active">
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
      <h1><i class="fas fa-certificate me-3"></i>Review Student Certificates</h1>
      <p class="text-muted">Approve or reject certificates submitted by students</p>
    </div>

    <!-- Pending Certificates -->
    <div class="card">
      <div class="card-header">
        <i class="fas fa-clock"></i>
        <h3>Pending Certificates (<?php echo count($pending_certificates); ?>)</h3>
      </div>
      
      <?php if (empty($pending_certificates)): ?>
        <div class="text-center py-4">
          <i class="fas fa-certificate fa-4x text-muted mb-3"></i>
          <h5>No Pending Certificates</h5>
          <p class="text-muted">All certificates have been reviewed!</p>
        </div>
      <?php else: ?>
        <?php foreach ($pending_certificates as $cert): ?>
          <div class="certificate-card">
            <div class="row">
              <div class="col-md-8">
                <h5 class="mb-2"><?php echo htmlspecialchars($cert['title']); ?></h5>
                <p class="text-muted mb-2">
                  <strong>Student:</strong> <?php echo htmlspecialchars($cert['student_name']); ?> 
                  (<?php echo htmlspecialchars($cert['student_email']); ?>)
                </p>
                
                <?php if ($cert['certificate_type']): ?>
                  <p class="mb-2">
                    <span class="badge bg-info"><?php echo htmlspecialchars($cert['certificate_type']); ?></span>
                  </p>
                <?php endif; ?>
                
                <p class="mb-2"><?php echo htmlspecialchars($cert['description']); ?></p>
                
                <?php if ($cert['issuing_organization']): ?>
                  <p class="mb-2">
                    <strong>Organization:</strong> <?php echo htmlspecialchars($cert['issuing_organization']); ?>
                  </p>
                <?php endif; ?>
                
                <?php if ($cert['issue_date']): ?>
                  <p class="mb-2">
                    <strong>Issue Date:</strong> <?php echo date('M d, Y', strtotime($cert['issue_date'])); ?>
                  </p>
                <?php endif; ?>
                
                <p class="text-muted small">
                  <strong>Submitted:</strong> <?php echo date('M d, Y H:i', strtotime($cert['created_at'])); ?>
                </p>
              </div>
              
              <div class="col-md-4">
                <?php if ($cert['file_path']): ?>
                  <div class="mb-3">
                    <a href="<?php echo htmlspecialchars($cert['file_path']); ?>" class="btn btn-outline-primary btn-sm" target="_blank">
                      <i class="fas fa-eye me-1"></i>View Certificate
                    </a>
                  </div>
                <?php endif; ?>
                
                <form method="POST" class="mb-2">
                  <input type="hidden" name="action" value="review_certificate">
                  <input type="hidden" name="certificate_id" value="<?php echo $cert['id']; ?>">
                  <input type="hidden" name="status" value="approved">
                  <button type="submit" class="btn btn-success btn-sm w-100 mb-2">
                    <i class="fas fa-check me-1"></i>Approve
                  </button>
                </form>
                
                <!-- Reject Form -->
                <form method="POST" onsubmit="return confirmReject(this)">
                  <input type="hidden" name="action" value="review_certificate">
                  <input type="hidden" name="certificate_id" value="<?php echo $cert['id']; ?>">
                  <input type="hidden" name="status" value="rejected">
                  <div class="mb-2">
                    <textarea class="form-control form-control-sm" name="rejection_reason" placeholder="Reason for rejection (optional)" rows="2"></textarea>
                  </div>
                  <button type="submit" class="btn btn-danger btn-sm w-100">
                    <i class="fas fa-times me-1"></i>Reject
                  </button>
                </form>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <!-- Recently Reviewed -->
    <?php if (!empty($reviewed_certificates)): ?>
      <div class="card">
        <div class="card-header">
          <i class="fas fa-history"></i>
          <h3>Recently Reviewed</h3>
        </div>
        
        <div class="table-responsive">
          <table class="table table-striped">
            <thead>
              <tr>
                <th>Student</th>
                <th>Certificate Title</th>
                <th>Status</th>
                <th>Review Date</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($reviewed_certificates as $cert): ?>
                <tr>
                  <td><?php echo htmlspecialchars($cert['student_name']); ?></td>
                  <td><?php echo htmlspecialchars($cert['title']); ?></td>
                  <td>
                    <span class="badge bg-<?php echo $cert['status'] === 'approved' ? 'success' : 'danger'; ?>">
                      <?php echo ucfirst($cert['status']); ?>
                    </span>
                  </td>
                  <td><?php echo date('M d, Y H:i', strtotime($cert['updated_at'])); ?></td>
                  <td>
                    <?php if ($cert['file_path']): ?>
                      <a href="<?php echo htmlspecialchars($cert['file_path']); ?>" class="btn btn-sm btn-outline-primary" target="_blank">
                        <i class="fas fa-eye"></i>
                      </a>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    function confirmReject(form) {
      const reason = form.querySelector('textarea[name="rejection_reason"]').value;
      if (!reason.trim()) {
        return confirm('Are you sure you want to reject this certificate without providing a reason?');
      }
      return confirm('Are you sure you want to reject this certificate?');
    }
  </script>
</body>
</html>