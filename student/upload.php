<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_login(['student']);
$user = current_user();

$errors = [];
$success = null;

if (is_post()) {
    $title = sanitize_string($_POST['title'] ?? '');
    $description = sanitize_string($_POST['description'] ?? '');
    $activity_type = sanitize_string($_POST['activity_type'] ?? '');
    $event_level = sanitize_string($_POST['event_level'] ?? '');
    $achievement_level = sanitize_string($_POST['achievement_level'] ?? '');
    $activity_date = sanitize_string($_POST['activity_date'] ?? '');

    if ($title === '') $errors[] = 'Title is required.';
    if ($activity_type === '') $errors[] = 'Activity type is required.';

    // Create category from activity type and event level
    $category = $activity_type;
    if (!empty($event_level)) {
        $category .= ' - ' . $event_level;
    }
    if (!empty($achievement_level)) {
        $category .= ' (' . $achievement_level . ')';
    }

    $file_path = null;
    if (isset($_FILES['certificate']) && $_FILES['certificate']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['certificate']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['pdf','jpg','jpeg','png'];
            $ext = strtolower(pathinfo($_FILES['certificate']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed, true)) {
                $errors[] = 'Invalid file type. Allowed: pdf, jpg, jpeg, png';
            } else {
                $newName = 'cert_' . $user['id'] . '_' . time() . '.' . $ext;
                $dest = __DIR__ . '/../uploads/certificates/' . $newName;
                if (!move_uploaded_file($_FILES['certificate']['tmp_name'], $dest)) {
                    $errors[] = 'File upload failed.';
                } else {
                    $file_path = '/SIH/uploads/certificates/' . $newName;
                }
            }
        } else {
            $errors[] = 'File upload error.';
        }
    }

    if (empty($errors)) {
        $stmt = $mysqli->prepare('INSERT INTO activities (student_id, title, description, category, activity_date, file_path, activity_type, event_level, achievement_level) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('issssssss', $user['id'], $title, $description, $category, $activity_date, $file_path, $activity_type, $event_level, $achievement_level);
        if ($stmt->execute()) {
            $success = 'Activity submitted for approval.';
        } else {
            $errors[] = 'Failed to submit activity.';
        }
        $stmt->close();
    }
}

$title = 'Upload Activity';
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
    .activity-type-card {
      border: 2px solid #e9ecef;
      border-radius: 12px;
      padding: 20px;
      margin: 10px 0;
      cursor: pointer;
      transition: all 0.3s ease;
    }
    .activity-type-card:hover {
      border-color: #007bff;
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(0,123,255,0.15);
    }
    .activity-type-card.selected {
      border-color: #007bff;
      background-color: rgba(0,123,255,0.05);
    }
    .level-badge {
      display: inline-block;
      padding: 5px 15px;
      border: 2px solid #dee2e6;
      border-radius: 20px;
      margin: 5px;
      cursor: pointer;
      transition: all 0.3s ease;
    }
    .level-badge:hover {
      border-color: #007bff;
      background-color: rgba(0,123,255,0.1);
    }
    .level-badge.selected {
      border-color: #007bff;
      background-color: #007bff;
      color: white;
    }
    .upload-zone {
      border: 3px dashed #dee2e6;
      border-radius: 12px;
      padding: 40px;
      text-align: center;
      cursor: pointer;
      transition: all 0.3s ease;
    }
    .upload-zone:hover {
      border-color: #007bff;
      background-color: rgba(0,123,255,0.05);
    }
    .upload-zone.dragover {
      border-color: #007bff;
      background-color: rgba(0,123,255,0.1);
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
      <a class="nav-link" href="/SIH/student/my_activities.php">
        <i class="fas fa-certificate me-3"></i>View Certificates
      </a>
      <a class="nav-link active" href="/SIH/student/upload.php">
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
    <div class="row justify-content-center">
      <div class="col-md-10">
        <div class="card">
          <div class="card-body">
            <div class="d-flex align-items-center mb-4">
              <i class="fas fa-upload text-primary me-3 fs-4"></i>
              <h4 class="card-title mb-0">Upload Activity Certificate</h4>
            </div>

            <?php if (!empty($errors)): ?>
              <div class="alert alert-danger">
                <ul class="mb-0">
                  <?php foreach ($errors as $e): ?><li><?php echo $e; ?></li><?php endforeach; ?>
                </ul>
              </div>
            <?php elseif ($success): ?>
              <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data" id="uploadForm">
              <!-- Step 1: Basic Information -->
              <div class="mb-4">
                <h6 class="text-primary mb-3"><i class="fas fa-info-circle me-2"></i>Basic Information</h6>
                <div class="row">
                  <div class="col-md-6 mb-3">
                    <label class="form-label">Activity Title</label>
                    <input type="text" class="form-control" name="title" required placeholder="Enter activity title">
                  </div>
                  <div class="col-md-6 mb-3">
                    <label class="form-label">Activity Date</label>
                    <input type="date" class="form-control" name="activity_date" required>
                  </div>
                </div>
                <div class="mb-3">
                  <label class="form-label">Description</label>
                  <textarea class="form-control" name="description" rows="3" placeholder="Describe your activity..."></textarea>
                </div>
              </div>

              <!-- Step 2: Activity Type Selection -->
              <div class="mb-4">
                <h6 class="text-primary mb-3"><i class="fas fa-tags me-2"></i>Select Activity Type</h6>
                <div class="row">
                  <div class="col-md-6">
                    <div class="activity-type-card" data-type="intracurricular">
                      <h6 class="mb-2"><i class="fas fa-graduation-cap me-2"></i>Intracurricular Activities</h6>
                      <small class="text-muted">Activities within the academic curriculum</small>
                    </div>
                    <div class="activity-type-card" data-type="cocurricular">
                      <h6 class="mb-2"><i class="fas fa-users me-2"></i>Co-curricular Activities</h6>
                      <small class="text-muted">Activities that complement academic curriculum</small>
                    </div>
                    <div class="activity-type-card" data-type="nss">
                      <h6 class="mb-2"><i class="fas fa-hands-helping me-2"></i>NSS</h6>
                      <small class="text-muted">National Service Scheme activities</small>
                    </div>
                    <div class="activity-type-card" data-type="ncc">
                      <h6 class="mb-2"><i class="fas fa-shield-alt me-2"></i>NCC</h6>
                      <small class="text-muted">National Cadet Corps activities</small>
                    </div>
                    <div class="activity-type-card" data-type="hackathon">
                      <h6 class="mb-2"><i class="fas fa-code me-2"></i>Hackathons</h6>
                      <small class="text-muted">Coding competitions and tech events</small>
                    </div>
                    <div class="activity-type-card" data-type="club">
                      <h6 class="mb-2"><i class="fas fa-users-cog me-2"></i>Club Events</h6>
                      <small class="text-muted">College club activities and events</small>
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="activity-type-card" data-type="presentation">
                      <h6 class="mb-2"><i class="fas fa-presentation me-2"></i>Presentations</h6>
                      <small class="text-muted">Paper presentations and seminars</small>
                    </div>
                    <div class="activity-type-card" data-type="courses">
                      <h6 class="mb-2"><i class="fas fa-laptop me-2"></i>Non-formal Courses</h6>
                      <small class="text-muted">Online courses and certifications</small>
                    </div>
                    <div class="activity-type-card" data-type="nptel">
                      <h6 class="mb-2"><i class="fas fa-video me-2"></i>NPTEL</h6>
                      <small class="text-muted">NPTEL online course certifications</small>
                    </div>
                    <div class="activity-type-card" data-type="international">
                      <h6 class="mb-2"><i class="fas fa-globe me-2"></i>International Events</h6>
                      <small class="text-muted">Global level competitions and events</small>
                    </div>
                    <div class="activity-type-card" data-type="national">
                      <h6 class="mb-2"><i class="fas fa-flag me-2"></i>National Events</h6>
                      <small class="text-muted">National level competitions and events</small>
                    </div>
                    <div class="activity-type-card" data-type="state">
                      <h6 class="mb-2"><i class="fas fa-map me-2"></i>State Events</h6>
                      <small class="text-muted">State level competitions and events</small>
                    </div>
                  </div>
                </div>
                <input type="hidden" name="activity_type" id="activity_type" required>
              </div>

              <!-- Step 3: Event Level (Show only for events) -->
              <div class="mb-4" id="event_level_section" style="display: none;">
                <h6 class="text-primary mb-3"><i class="fas fa-trophy me-2"></i>Event Level</h6>
                <div>
                  <span class="level-badge" data-level="college">College Level</span>
                  <span class="level-badge" data-level="state">State Level</span>
                  <span class="level-badge" data-level="national">National Level</span>
                  <span class="level-badge" data-level="international">International Level</span>
                </div>
                <input type="hidden" name="event_level" id="event_level">
              </div>

              <!-- Step 4: Achievement Level (Show only for competitions) -->
              <div class="mb-4" id="achievement_section" style="display: none;">
                <h6 class="text-primary mb-3"><i class="fas fa-medal me-2"></i>Achievement Level</h6>
                <div>
                  <span class="level-badge" data-achievement="first">1st Position</span>
                  <span class="level-badge" data-achievement="second">2nd Position</span>
                  <span class="level-badge" data-achievement="third">3rd Position</span>
                  <span class="level-badge" data-achievement="participant">Participant</span>
                </div>
                <input type="hidden" name="achievement_level" id="achievement_level">
              </div>

              <!-- Step 5: Certificate Upload -->
              <div class="mb-4">
                <h6 class="text-primary mb-3"><i class="fas fa-file-upload me-2"></i>Upload Certificate</h6>
                <div class="upload-zone" onclick="document.getElementById('certificate').click()">
                  <i class="fas fa-cloud-upload-alt fs-1 text-muted mb-3"></i>
                  <p class="mb-2">Click to select or drag and drop your certificate</p>
                  <small class="text-muted">Supported formats: PDF, JPG, JPEG, PNG (Max 10MB)</small>
                  <input type="file" class="d-none" id="certificate" name="certificate" accept=".pdf,.jpg,.jpeg,.png">
                </div>
                <div id="file-preview" class="mt-3"></div>
              </div>

              <div class="d-grid">
                <button class="btn btn-primary btn-lg" type="submit">
                  <i class="fas fa-paper-plane me-2"></i>Submit Activity
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Activity type selection
    document.querySelectorAll('.activity-type-card').forEach(card => {
      card.addEventListener('click', function() {
        // Remove selected class from all cards
        document.querySelectorAll('.activity-type-card').forEach(c => c.classList.remove('selected'));
        
        // Add selected class to clicked card
        this.classList.add('selected');
        
        // Set hidden input value
        const activityType = this.getAttribute('data-type');
        document.getElementById('activity_type').value = activityType;
        
        // Show/hide additional sections based on activity type
        const eventLevelSection = document.getElementById('event_level_section');
        const achievementSection = document.getElementById('achievement_section');
        
        // Show event level for certain activities
        const eventTypes = ['hackathon', 'presentation', 'international', 'national', 'state'];
        if (eventTypes.includes(activityType)) {
          eventLevelSection.style.display = 'block';
          achievementSection.style.display = 'block';
        } else {
          eventLevelSection.style.display = 'none';
          achievementSection.style.display = 'none';
          document.getElementById('event_level').value = '';
          document.getElementById('achievement_level').value = '';
        }
      });
    });
    
    // Event level selection
    document.querySelectorAll('.level-badge[data-level]').forEach(badge => {
      badge.addEventListener('click', function() {
        // Remove selected class from level badges
        document.querySelectorAll('.level-badge[data-level]').forEach(b => b.classList.remove('selected'));
        
        // Add selected class to clicked badge
        this.classList.add('selected');
        
        // Set hidden input value
        document.getElementById('event_level').value = this.getAttribute('data-level');
      });
    });
    
    // Achievement level selection
    document.querySelectorAll('.level-badge[data-achievement]').forEach(badge => {
      badge.addEventListener('click', function() {
        // Remove selected class from achievement badges
        document.querySelectorAll('.level-badge[data-achievement]').forEach(b => b.classList.remove('selected'));
        
        // Add selected class to clicked badge
        this.classList.add('selected');
        
        // Set hidden input value
        document.getElementById('achievement_level').value = this.getAttribute('data-achievement');
      });
    });
    
    // File upload handling
    const uploadZone = document.querySelector('.upload-zone');
    const fileInput = document.getElementById('certificate');
    const filePreview = document.getElementById('file-preview');
    
    // Drag and drop functionality
    uploadZone.addEventListener('dragover', function(e) {
      e.preventDefault();
      this.classList.add('dragover');
    });
    
    uploadZone.addEventListener('dragleave', function(e) {
      e.preventDefault();
      this.classList.remove('dragover');
    });
    
    uploadZone.addEventListener('drop', function(e) {
      e.preventDefault();
      this.classList.remove('dragover');
      
      const files = e.dataTransfer.files;
      if (files.length > 0) {
        fileInput.files = files;
        showFilePreview(files[0]);
      }
    });
    
    fileInput.addEventListener('change', function() {
      if (this.files.length > 0) {
        showFilePreview(this.files[0]);
      }
    });
    
    function showFilePreview(file) {
      const fileName = file.name;
      const fileSize = (file.size / 1024 / 1024).toFixed(2);
      
      filePreview.innerHTML = `
        <div class="alert alert-success d-flex align-items-center">
          <i class="fas fa-file-check me-3 fs-4"></i>
          <div>
            <strong>${fileName}</strong><br>
            <small>Size: ${fileSize} MB</small>
          </div>
        </div>
      `;
    }
  </script>
</body>
</html>