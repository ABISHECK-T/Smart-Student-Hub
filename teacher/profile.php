<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_login(['teacher']);
$user = current_user();

// Handle profile update
if ($_POST['action'] ?? '' === 'update_profile') {
    $faculty_id = $_POST['faculty_id'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $address = $_POST['address'] ?? '';
    $experience_years = (int)($_POST['experience_years'] ?? 0);
    $subjects_taught = $_POST['subjects_taught'] ?? '';
    $special_skills = $_POST['special_skills'] ?? '';
    $achievements = $_POST['achievements'] ?? '';
    
    $stmt = $mysqli->prepare('UPDATE users SET faculty_id = ?, phone = ?, address = ?, experience_years = ?, subjects_taught = ?, special_skills = ?, achievements = ? WHERE id = ?');
    $stmt->bind_param('sssisssi', $faculty_id, $phone, $address, $experience_years, $subjects_taught, $special_skills, $achievements, $user['id']);
    
    if ($stmt->execute()) {
        $success_msg = 'Profile updated successfully!';
        // Refresh user data
        $_SESSION['user'] = get_user_by_id($user['id']);
        $user = $_SESSION['user'];
    } else {
        $error_msg = 'Failed to update profile.';
    }
    $stmt->close();
}

$title = 'Teacher Profile';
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
    .profile-header {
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
    }
    .btn-primary:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(37, 99, 235, 0.4);
    }
    .btn-secondary {
      background: #64748b;
      border: none;
      border-radius: 10px;
      padding: 0.75rem 2rem;
      font-weight: 600;
    }
    @media (max-width: 768px) {
      .sidebar {
        transform: translateX(-100%);
      }
      .main-content {
        margin-left: 0;
        padding: 1rem;
      }
      .profile-header {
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
        <a href="/SIH/teacher/dashboard.php" class="nav-link">
          <i class="fas fa-home"></i> Dashboard
        </a>
      </li>
      <li class="nav-item">
        <a href="/SIH/teacher/profile.php" class="nav-link active">
          <i class="fas fa-user"></i> Profile
        </a>
      </li>
      <li class="nav-item">
        <a href="#" class="nav-link">
          <i class="fas fa-users"></i> Class Consolidate
        </a>
      </li>
      <li class="nav-item">
        <a href="#" class="nav-link">
          <i class="fas fa-edit"></i> Post Marks
        </a>
      </li>
      <li class="nav-item">
        <a href="#" class="nav-link">
          <i class="fas fa-calendar-check"></i> Attendance
        </a>
      </li>
      <li class="nav-item">
        <a href="#" class="nav-link">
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

    <!-- Profile Header -->
    <div class="profile-header">
      <div class="profile-avatar">
        <?php if (!empty($user['profile_image'])): ?>
          <img src="<?php echo htmlspecialchars($user['profile_image']); ?>" alt="Profile" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
        <?php else: ?>
          <i class="fas fa-user"></i>
        <?php endif; ?>
      </div>
      <div class="profile-info">
        <h1><?php echo htmlspecialchars($user['name']); ?></h1>
        <div class="profile-meta">
          <div><strong><?php echo htmlspecialchars($user['department'] ?? 'Department'); ?> Lecturer</strong> | Faculty ID: <?php echo htmlspecialchars($user['faculty_id'] ?? 'Not Set'); ?></div>
          <div><strong>Department:</strong> <?php echo htmlspecialchars($user['department'] ?? 'Not Set'); ?> | <strong>Experience:</strong> <?php echo ($user['experience_years'] ?? 0); ?> Years</div>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-12">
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
                <span class="info-value"><?php echo htmlspecialchars($user['phone'] ?? 'Not Set'); ?></span>
              </div>
            </div>
            <div>
              <div class="info-row">
                <span class="info-label">Address:</span>
                <span class="info-value"><?php echo htmlspecialchars($user['address'] ?? 'Not Set'); ?></span>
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
                <p class="text-muted">No subjects listed</p>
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
                <p class="text-muted">No special skills listed</p>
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
                <p class="text-muted">No achievements listed</p>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Action Buttons -->
        <div class="action-buttons">
          <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#editProfileModal">
            <i class="fas fa-edit me-2"></i>Edit Profile
          </button>
          <a href="/SIH/teacher/timetable.php" class="btn btn-primary">
            <i class="fas fa-calendar me-2"></i>View Timetable
          </a>
          <a href="/SIH/teacher/dashboard.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
          </a>
        </div>
      </div>
    </div>
  </div>

  <!-- Edit Profile Modal -->
  <div class="modal fade" id="editProfileModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Edit Profile</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form method="POST">
          <input type="hidden" name="action" value="update_profile">
          <div class="modal-body">
            <div class="row">
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="faculty_id" class="form-label">Faculty ID</label>
                  <input type="text" class="form-control" id="faculty_id" name="faculty_id" value="<?php echo htmlspecialchars($user['faculty_id'] ?? ''); ?>">
                </div>
              </div>
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="phone" class="form-label">Phone</label>
                  <input type="text" class="form-control" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                </div>
              </div>
            </div>
            <div class="mb-3">
              <label for="address" class="form-label">Address</label>
              <textarea class="form-control" id="address" name="address" rows="2"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
            </div>
            <div class="mb-3">
              <label for="experience_years" class="form-label">Experience (Years)</label>
              <input type="number" class="form-control" id="experience_years" name="experience_years" value="<?php echo ($user['experience_years'] ?? 0); ?>" min="0">
            </div>
            <div class="mb-3">
              <label for="subjects_taught" class="form-label">Subjects Taught (comma-separated)</label>
              <textarea class="form-control" id="subjects_taught" name="subjects_taught" rows="2" placeholder="Physics (B.Sc & M.Sc), Applied Mechanics"><?php echo htmlspecialchars($user['subjects_taught'] ?? ''); ?></textarea>
            </div>
            <div class="mb-3">
              <label for="special_skills" class="form-label">Special Skills (comma-separated)</label>
              <textarea class="form-control" id="special_skills" name="special_skills" rows="2" placeholder="Research in Quantum Mechanics, Mentoring Science Projects"><?php echo htmlspecialchars($user['special_skills'] ?? ''); ?></textarea>
            </div>
            <div class="mb-3">
              <label for="achievements" class="form-label">Achievements (comma-separated)</label>
              <textarea class="form-control" id="achievements" name="achievements" rows="2" placeholder="Best Faculty Award (2022), Published 5 International Research Papers"><?php echo htmlspecialchars($user['achievements'] ?? ''); ?></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">Save Changes</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>