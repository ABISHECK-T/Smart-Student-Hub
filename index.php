 time<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$user = $_SESSION['user'] ?? null;
if ($user) {
    if ($user['role'] === 'student') {
        header('Location: /SIH/student/dashboard.php');
        exit;
    } elseif ($user['role'] === 'teacher') {
        header('Location: /SIH/teacher/dashboard.php');
        exit;
    } elseif ($user['role'] === 'principal') {
        header('Location: /SIH/principal/dashboard.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Student Activity Hub</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    body {
      font-family: 'Inter', sans-serif;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 2rem;
    }
    .portal-container {
      background: white;
      border-radius: 24px;
      box-shadow: 0 25px 50px rgba(0,0,0,0.15);
      overflow: hidden;
      max-width: 500px;
      width: 100%;
      position: relative;
    }
    .portal-header {
      background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
      color: white;
      padding: 3rem 2rem;
      text-align: center;
      position: relative;
      overflow: hidden;
    }
    .portal-header::before {
      content: '';
      position: absolute;
      top: 0;
      right: 0;
      bottom: 0;
      left: 0;
      background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grid" width="8" height="8" patternUnits="userSpaceOnUse"><path d="M 8 0 L 0 0 0 8" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="0.5"/></pattern></defs><rect width="100" height="100" fill="url(%23grid)"/></svg>');
      opacity: 0.3;
    }
    .header-content {
      position: relative;
      z-index: 2;
    }
    .logo-icon {
      width: 100px;
      height: 100px;
      background: rgba(255,255,255,0.15);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 3rem;
      margin: 0 auto 1.5rem;
      backdrop-filter: blur(10px);
      border: 2px solid rgba(255,255,255,0.2);
    }
    .portal-title {
      font-size: 2.5rem;
      font-weight: 800;
      margin-bottom: 0.5rem;
      letter-spacing: -0.02em;
    }
    .portal-subtitle {
      font-size: 1.2rem;
      opacity: 0.9;
      margin-bottom: 0;
      font-weight: 400;
    }
    .portal-body {
      padding: 3rem 2rem;
      background: #f8fafc;
    }
    .portal-intro {
      text-align: center;
      margin-bottom: 2.5rem;
    }
    .intro-title {
      color: #1e293b;
      font-size: 1.3rem;
      font-weight: 600;
      margin-bottom: 0.5rem;
    }
    .intro-text {
      color: #64748b;
      font-size: 1rem;
      line-height: 1.6;
    }
    .login-btn {
      border-radius: 16px;
      padding: 1.2rem 2rem;
      font-weight: 600;
      font-size: 1.1rem;
      text-decoration: none;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-bottom: 1.5rem;
      transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
      position: relative;
      overflow: hidden;
    }
    .login-btn::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
      transition: left 0.8s;
    }
    .login-btn:hover::before {
      left: 100%;
    }
    .login-btn:hover {
      transform: translateY(-3px);
      box-shadow: 0 15px 35px rgba(0,0,0,0.2);
    }
    .login-btn i {
      font-size: 1.3rem;
      margin-right: 1rem;
    }
    .btn-faculty {
      background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%);
      color: white;
      border: 2px solid transparent;
    }
    .btn-faculty:hover {
      background: linear-gradient(135deg, #6d28d9 0%, #5b21b6 100%);
      color: white;
      box-shadow: 0 15px 35px rgba(124, 58, 237, 0.4);
    }
    .btn-student {
      background: linear-gradient(135deg, #10b981 0%, #059669 100%);
      color: white;
      border: 2px solid transparent;
    }
    .btn-student:hover {
      background: linear-gradient(135deg, #059669 0%, #047857 100%);
      color: white;
      box-shadow: 0 15px 35px rgba(16, 185, 129, 0.4);
    }
    .portal-footer {
      text-align: center;
      padding-top: 1.5rem;
      border-top: 1px solid #e2e8f0;
    }
    .footer-text {
      color: #64748b;
      font-size: 0.9rem;
      margin-bottom: 0.5rem;
    }
    .footer-links a {
      color: #2563eb;
      text-decoration: none;
      font-weight: 500;
      transition: color 0.3s;
    }
    .footer-links a:hover {
      color: #1d4ed8;
      text-decoration: underline;
    }
    @media (max-width: 768px) {
      .portal-container { margin: 1rem; }
      .portal-header { padding: 2rem 1.5rem; }
      .portal-body { padding: 2rem 1.5rem; }
      .portal-title { font-size: 2rem; }
      .logo-icon { width: 80px; height: 80px; font-size: 2.5rem; }
    }
  </style>
</head>
<body>
  <div class="portal-container">
    <div class="portal-header">
      <div class="header-content">
        <div class="logo-icon">
          <i class="fas fa-university"></i>
        </div>
        <h1 class="portal-title">Student Activity Hub</h1>
        <p class="portal-subtitle">Comprehensive Digital Platform for Higher Education</p>
      </div>
    </div>
    <div class="portal-body">
      <div class="portal-intro">
        <h2 class="intro-title">Welcome to Your Academic Portal</h2>
        <p class="intro-text">Select your login type to access your personalized dashboard and manage your academic activities</p>
      </div>
      
      <a href="/SIH/teacher/login.php" class="login-btn btn-faculty">
        <i class="fas fa-chalkboard-teacher"></i>
        <span>Faculty Login</span>
      </a>
      
      <a href="/SIH/student/login.php" class="login-btn btn-student">
        <i class="fas fa-user-graduate"></i>
        <span>Student Login</span>
      </a>
      
      <div class="portal-footer">
        <p class="footer-text">© 2025 College Portal</p>
        <div class="footer-links">
          <a href="#" class="me-3">Support</a>
          <a href="#" class="me-3">Privacy</a>
          <a href="#">Terms</a>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>