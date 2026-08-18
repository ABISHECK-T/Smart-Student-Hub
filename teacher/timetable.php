<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_login(['teacher']);
$user = current_user();

$title = 'Teacher Timetable';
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
    .timetable-header {
      background: white;
      border-radius: 16px;
      padding: 2rem;
      margin-bottom: 2rem;
      box-shadow: 0 4px 6px rgba(0,0,0,0.05);
      text-align: center;
    }
    .timetable-header h1 {
      color: #2563eb;
      font-size: 2.5rem;
      font-weight: 700;
      margin-bottom: 0.5rem;
    }
    .timetable-card {
      background: white;
      border-radius: 16px;
      padding: 2rem;
      margin-bottom: 2rem;
      box-shadow: 0 4px 6px rgba(0,0,0,0.05);
    }
    .timetable-table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 1rem;
    }
    .timetable-table th,
    .timetable-table td {
      padding: 1rem;
      text-align: center;
      border: 1px solid #e5e7eb;
    }
    .timetable-table th {
      background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
      color: white;
      font-weight: 600;
    }
    .timetable-table td {
      background: #f8fafc;
    }
    .subject-slot {
      background: #e0f2fe;
      color: #0277bd;
      padding: 0.5rem;
      border-radius: 8px;
      font-weight: 500;
    }
    .break-slot {
      background: #fff3e0;
      color: #f57c00;
      padding: 0.5rem;
      border-radius: 8px;
      font-weight: 500;
    }
    .free-slot {
      background: #f3e5f5;
      color: #7b1fa2;
      padding: 0.5rem;
      border-radius: 8px;
      font-weight: 500;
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
    <!-- Timetable Header -->
    <div class="timetable-header">
      <h1><i class="fas fa-calendar-alt me-3"></i>Weekly Timetable</h1>
      <p class="text-muted">Academic Week Schedule for <?php echo htmlspecialchars($user['name']); ?></p>
    </div>

    <!-- Timetable Card -->
    <div class="timetable-card">
      <h3 class="mb-4">
        <i class="fas fa-clock me-2"></i>Class Schedule
      </h3>
      
      <table class="timetable-table">
        <thead>
          <tr>
            <th>Time</th>
            <th>Monday</th>
            <th>Tuesday</th>
            <th>Wednesday</th>
            <th>Thursday</th>
            <th>Friday</th>
            <th>Saturday</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td><strong>9:00 - 10:00</strong></td>
            <td><div class="subject-slot">Physics I<br>B.Sc I Year</div></td>
            <td><div class="subject-slot">Applied Mechanics<br>B.Sc III Year</div></td>
            <td><div class="subject-slot">Physics I<br>B.Sc I Year</div></td>
            <td><div class="subject-slot">Quantum Physics<br>M.Sc I Year</div></td>
            <td><div class="subject-slot">Physics I<br>B.Sc I Year</div></td>
            <td><div class="free-slot">Free Period</div></td>
          </tr>
          <tr>
            <td><strong>10:00 - 11:00</strong></td>
            <td><div class="subject-slot">Quantum Physics<br>M.Sc I Year</div></td>
            <td><div class="subject-slot">Physics Lab<br>B.Sc II Year</div></td>
            <td><div class="subject-slot">Applied Mechanics<br>B.Sc III Year</div></td>
            <td><div class="subject-slot">Physics I<br>B.Sc I Year</div></td>
            <td><div class="subject-slot">Quantum Physics<br>M.Sc I Year</div></td>
            <td><div class="subject-slot">Physics Lab<br>B.Sc I Year</div></td>
          </tr>
          <tr>
            <td><strong>11:00 - 11:15</strong></td>
            <td colspan="6"><div class="break-slot">Tea Break</div></td>
          </tr>
          <tr>
            <td><strong>11:15 - 12:15</strong></td>
            <td><div class="subject-slot">Applied Mechanics<br>B.Sc III Year</div></td>
            <td><div class="subject-slot">Physics I<br>B.Sc I Year</div></td>
            <td><div class="subject-slot">Quantum Physics<br>M.Sc I Year</div></td>
            <td><div class="subject-slot">Applied Mechanics<br>B.Sc III Year</div></td>
            <td><div class="subject-slot">Physics Lab<br>B.Sc II Year</div></td>
            <td><div class="subject-slot">Research Work</div></td>
          </tr>
          <tr>
            <td><strong>12:15 - 1:15</strong></td>
            <td><div class="subject-slot">Physics Lab<br>B.Sc II Year</div></td>
            <td><div class="free-slot">Free Period</div></td>
            <td><div class="subject-slot">Physics Lab<br>B.Sc I Year</div></td>
            <td><div class="subject-slot">Physics Lab<br>B.Sc II Year</div></td>
            <td><div class="subject-slot">Applied Mechanics<br>B.Sc III Year</div></td>
            <td><div class="subject-slot">Research Work</div></td>
          </tr>
          <tr>
            <td><strong>1:15 - 2:00</strong></td>
            <td colspan="6"><div class="break-slot">Lunch Break</div></td>
          </tr>
          <tr>
            <td><strong>2:00 - 3:00</strong></td>
            <td><div class="free-slot">Free Period</div></td>
            <td><div class="subject-slot">Quantum Physics<br>M.Sc I Year</div></td>
            <td><div class="free-slot">Faculty Meeting</div></td>
            <td><div class="free-slot">Free Period</div></td>
            <td><div class="free-slot">Free Period</div></td>
            <td><div class="free-slot">Free Period</div></td>
          </tr>
          <tr>
            <td><strong>3:00 - 4:00</strong></td>
            <td><div class="subject-slot">Tutorial<br>Physics Doubts</div></td>
            <td><div class="subject-slot">Tutorial<br>Applied Mechanics</div></td>
            <td><div class="subject-slot">Tutorial<br>Quantum Physics</div></td>
            <td><div class="subject-slot">Tutorial<br>Physics Doubts</div></td>
            <td><div class="subject-slot">Tutorial<br>General</div></td>
            <td><div class="free-slot">Free Period</div></td>
          </tr>
        </tbody>
      </table>
      
      <div class="mt-4">
        <h5>Legend:</h5>
        <div class="d-flex flex-wrap gap-3">
          <div class="d-flex align-items-center">
            <div class="subject-slot me-2" style="width: 20px; height: 20px;"></div>
            <span>Regular Classes</span>
          </div>
          <div class="d-flex align-items-center">
            <div class="break-slot me-2" style="width: 20px; height: 20px;"></div>
            <span>Break Time</span>
          </div>
          <div class="d-flex align-items-center">
            <div class="free-slot me-2" style="width: 20px; height: 20px;"></div>
            <span>Free/Tutorial Period</span>
          </div>
        </div>
      </div>
      
      <div class="mt-4 text-center">
        <a href="/SIH/teacher/profile.php" class="btn btn-primary me-3">
          <i class="fas fa-arrow-left me-2"></i>Back to Profile
        </a>
        <a href="/SIH/teacher/dashboard.php" class="btn btn-secondary">
          <i class="fas fa-home me-2"></i>Dashboard
        </a>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>