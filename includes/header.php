<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$user = $_SESSION['user'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo $title ?? 'Student Activity Hub'; ?></title>
  <!-- Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- FontAwesome Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <!-- App Styles -->
  <link href="/SIH/assets/css/styles.css" rel="stylesheet">
  <!-- Charts -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container">
    <a class="navbar-brand" href="/SIH/index.php">
      <i class="fas fa-university me-2"></i>Student Activity Hub
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarsExample" aria-controls="navbarsExample" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarsExample">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <?php if ($user): ?>
          <?php if ($user['role'] === 'student'): ?>
            <li class="nav-item"><a class="nav-link" href="/SIH/student/dashboard.php">Dashboard</a></li>
            <li class="nav-item"><a class="nav-link" href="/SIH/student/upload.php">Upload Activity</a></li>
            <li class="nav-item"><a class="nav-link" href="/SIH/student/my_activities.php">My Activities</a></li>
          <?php elseif ($user['role'] === 'teacher'): ?>
            <li class="nav-item"><a class="nav-link" href="/SIH/teacher/dashboard.php">Dashboard</a></li>
            <li class="nav-item"><a class="nav-link" href="/SIH/teacher/profile.php">Profile</a></li>
          <?php elseif ($user['role'] === 'principal'): ?>
            <li class="nav-item"><a class="nav-link" href="/SIH/principal/dashboard.php">Dashboard</a></li>
          <?php endif; ?>
        <?php endif; ?>
      </ul>
      <ul class="navbar-nav ms-auto">
        <?php if ($user): ?>
          <li class="nav-item"><span class="navbar-text me-3"><?php echo htmlspecialchars($user['name']); ?> (<?php echo $user['role']; ?>)</span></li>
          <li class="nav-item"><a class="btn btn-outline-light" href="/SIH/logout.php">Logout</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="btn btn-outline-light" href="/SIH/index.php">Home</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<div class="container py-4">