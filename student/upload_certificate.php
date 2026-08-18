<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_login(['student']);
$user = current_user();

// Handle certificate upload
if ($_POST['action'] ?? '' === 'upload_certificate') {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $certificate_type = $_POST['certificate_type'] ?? '';
    $issue_date = $_POST['issue_date'] ?? '';
    $issuing_organization = $_POST['issuing_organization'] ?? '';
    
    if ($title && $description && $_FILES['certificate_file']['name']) {
        $upload_dir = __DIR__ . '/../uploads/certificates/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_extension = pathinfo($_FILES['certificate_file']['name'], PATHINFO_EXTENSION);
        $allowed_extensions = ['pdf', 'jpg', 'jpeg', 'png'];
        
        if (in_array(strtolower($file_extension), $allowed_extensions)) {
            $filename = 'cert_' . $user['id'] . '_' . time() . '.' . $file_extension;
            $file_path = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['certificate_file']['tmp_name'], $file_path)) {
                $relative_path = '/SIH/uploads/certificates/' . $filename;
                
                $stmt = $mysqli->prepare('INSERT INTO student_certificates (student_id, title, description, certificate_type, issue_date, issuing_organization, file_path, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, "pending", NOW())');
                $stmt->bind_param('issssss', $user['id'], $title, $description, $certificate_type, $issue_date, $issuing_organization, $relative_path);
                
                if ($stmt->execute()) {
                    $success_msg = 'Certificate uploaded successfully and is pending teacher approval!';
                } else {
                    $error_msg = 'Failed to save certificate details.';
                }
                $stmt->close();
            } else {
                $error_msg = 'Failed to upload file.';
            }
        } else {
            $error_msg = 'Only PDF, JPG, JPEG, and PNG files are allowed.';
        }
    } else {
        $error_msg = 'Please fill all required fields and select a file.';
    }
}

$title = 'Upload Certificate';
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
      <a class="nav-link" href="/SIH/student/certificates.php">
        <i class="fas fa-certificate me-3"></i>View Certificates
      </a>
      <a class="nav-link active" href="/SIH/student/upload_certificate.php">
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
        <h3 class="mb-1">Upload Certificate</h3>
        <p class="mb-1 opacity-75">Add a new certificate to your portfolio</p>
      </div>
    </div>

    <?php if (isset($success_msg)): ?>
      <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i><?php echo $success_msg; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>
    
    <?php if (isset($error_msg)): ?>
      <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error_msg; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <div class="card">
      <div class="card-body">
        <div class="d-flex align-items-center mb-4">
          <div class="text-primary me-3">
            <i class="fas fa-certificate fa-2x"></i>
          </div>
          <div>
            <h5 class="card-title text-primary mb-1">Certificate Upload</h5>
            <p class="text-muted mb-0">Please fill in the certificate details and upload the file</p>
          </div>
        </div>

        <form method="POST" enctype="multipart/form-data">
          <input type="hidden" name="action" value="upload_certificate">
          
          <div class="row">
            <div class="col-md-6">
              <div class="mb-3">
                <label class="form-label">Certificate Title <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="title" placeholder="e.g., Python Programming Certificate" required>
              </div>
            </div>
            <div class="col-md-6">
              <div class="mb-3">
                <label class="form-label">Certificate Type</label>
                <select class="form-select" name="certificate_type">
                  <option value="">Select Type</option>
                  <option value="Academic">Academic Course</option>
                  <option value="Technical">Technical Skill</option>
                  <option value="Workshop">Workshop/Seminar</option>
                  <option value="Competition">Competition</option>
                  <option value="Achievement">Achievement/Award</option>
                  <option value="Internship">Internship</option>
                  <option value="Other">Other</option>
                </select>
              </div>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label">Description <span class="text-danger">*</span></label>
            <textarea class="form-control" name="description" rows="3" placeholder="Describe what you learned or achieved..." required></textarea>
          </div>

          <div class="row">
            <div class="col-md-6">
              <div class="mb-3">
                <label class="form-label">Issuing Organization</label>
                <input type="text" class="form-control" name="issuing_organization" placeholder="e.g., Coursera, Udemy, University">
              </div>
            </div>
            <div class="col-md-6">
              <div class="mb-3">
                <label class="form-label">Issue Date</label>
                <input type="date" class="form-control" name="issue_date">
              </div>
            </div>
          </div>

          <div class="mb-4">
            <label class="form-label">Certificate File <span class="text-danger">*</span></label>
            <input type="file" class="form-control" name="certificate_file" accept=".pdf,.jpg,.jpeg,.png" required>
            <div class="form-text">
              <i class="fas fa-info-circle me-1"></i>
              Supported formats: PDF, JPG, JPEG, PNG (Max size: 10MB)
            </div>
          </div>

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">
              <i class="fas fa-upload me-2"></i>Upload Certificate
            </button>
            <a href="/SIH/student/certificates.php" class="btn btn-outline-secondary">
              <i class="fas fa-eye me-2"></i>View My Certificates
            </a>
          </div>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-body">
        <h6 class="text-primary mb-3">
          <i class="fas fa-lightbulb me-2"></i>Tips for Certificate Upload
        </h6>
        <ul class="list-unstyled mb-0">
          <li class="mb-2">
            <i class="fas fa-check-circle text-success me-2"></i>
            Ensure the certificate file is clear and readable
          </li>
          <li class="mb-2">
            <i class="fas fa-check-circle text-success me-2"></i>
            Include relevant details in the description
          </li>
          <li class="mb-2">
            <i class="fas fa-check-circle text-success me-2"></i>
            Use descriptive titles for easy identification
          </li>
          <li class="mb-0">
            <i class="fas fa-check-circle text-success me-2"></i>
            Upload certificates as soon as you receive them
          </li>
        </ul>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="/SIH/assets/js/student-common.js"></script>
</body>
</html>