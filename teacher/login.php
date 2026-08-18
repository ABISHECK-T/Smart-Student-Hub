<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

$errors = [];
if (is_post()) {
    $email = sanitize_string($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($email === '' || $password === '') {
        $errors[] = 'Email and password are required.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format';
    }
    if (empty($errors)) {
        $stmt = $mysqli->prepare('SELECT id, name, email, password_hash, role, department FROM users WHERE email = ? AND role IN ("teacher", "principal") LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        if ($user && password_verify($password, $user['password_hash'])) {
            if (session_status() !== PHP_SESSION_ACTIVE) session_start();
            $_SESSION['user'] = [
                'id' => (int)$user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role'],
                'department' => $user['department']
            ];
            
            // Redirect based on role
            if ($user['role'] === 'principal') {
                header('Location: /SIH/principal/dashboard.php');
            } else {
                header('Location: /SIH/teacher/dashboard.php');
            }
            exit;
        } else {
            $errors[] = 'Invalid credentials.';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Faculty Login - Student Activity Hub</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="/SIH/assets/css/student-common.css">
  <style>
    body {
      font-family: 'Inter', sans-serif;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 2rem;
      margin: 0;
    }
    .portal-container {
      background: white;
      border-radius: 24px;
      box-shadow: 0 25px 50px rgba(0,0,0,0.15);
      overflow: hidden;
      max-width: 450px;
      width: 100%;
      position: relative;
    }
    .portal-header {
      background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%);
      color: white;
      padding: 2.5rem 2rem;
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
      width: 80px;
      height: 80px;
      background: rgba(255,255,255,0.15);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 2.5rem;
      margin: 0 auto 1rem;
      backdrop-filter: blur(10px);
      border: 2px solid rgba(255,255,255,0.2);
    }
    .portal-title {
      font-size: 1.8rem;
      font-weight: 800;
      margin-bottom: 0.3rem;
      letter-spacing: -0.02em;
    }
    .portal-subtitle {
      font-size: 1rem;
      opacity: 0.9;
      margin-bottom: 0;
      font-weight: 400;
    }
    .portal-body {
      padding: 2.5rem 2rem;
      background: white;
    }
    .portal-intro {
      text-align: center;
      margin-bottom: 2rem;
    }
    .intro-title {
      color: #1e293b;
      font-size: 1.1rem;
      font-weight: 600;
      margin-bottom: 0.5rem;
    }
    .form-control {
      border: 2px solid #e2e8f0;
      border-radius: 12px;
      padding: 0.875rem 1rem;
      font-size: 1rem;
      background: white;
      transition: all 0.3s ease;
      margin-bottom: 1.2rem;
    }
    .form-control:focus {
      border-color: #7c3aed;
      box-shadow: 0 0 0 0.2rem rgba(124, 58, 237, 0.25);
      background: white;
    }
    .btn-login {
      background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%);
      border: none;
      border-radius: 12px;
      padding: 0.875rem 2rem;
      font-weight: 600;
      font-size: 1rem;
      color: white;
      width: 100%;
      transition: all 0.3s ease;
      margin-bottom: 1.5rem;
    }
    .btn-login:hover {
      transform: translateY(-2px);
      box-shadow: 0 10px 25px rgba(124, 58, 237, 0.3);
      background: linear-gradient(135deg, #6d28d9 0%, #5b21b6 100%);
      color: white;
    }
    .footer-links {
      text-align: center;
      padding-top: 1rem;
      border-top: 1px solid #e2e8f0;
    }
    .footer-links a {
      color: #7c3aed;
      text-decoration: none;
      font-weight: 500;
      transition: color 0.3s;
    }
    .footer-links a:hover {
      color: #6d28d9;
      text-decoration: underline;
    }
    @media (max-width: 768px) {
      .portal-container { margin: 1rem; }
      .portal-header { padding: 2rem 1.5rem; }
      .portal-body { padding: 2rem 1.5rem; }
      .portal-title { font-size: 1.6rem; }
      .logo-icon { width: 70px; height: 70px; font-size: 2.2rem; }
    }
  </style>
</head>
<body>
  <div class="portal-container">
    <div class="portal-header">
      <div class="header-content">
        <div class="logo-icon">
          <i class="fas fa-chalkboard-teacher"></i>
        </div>
        <h1 class="portal-title">Student Activity Hub</h1>
        <p class="portal-subtitle">Comprehensive Digital Platform for Higher Education</p>
      </div>
    </div>
    <div class="portal-body">
      <div class="portal-intro">
        <h2 class="intro-title">Faculty & Administrative Login</h2>
        <p style="color: #64748b; font-size: 0.9rem; margin-bottom: 0;">For Teachers, Principals & Administrative Staff</p>
      </div>
      
      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger mb-3">
          <i class="fas fa-exclamation-circle me-2"></i>
          <ul class="mb-0 ms-3">
            <?php foreach ($errors as $e): ?><li><?php echo $e; ?></li><?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="post" id="loginForm" novalidate>
        <input type="email" name="email" class="form-control" 
               placeholder="Enter your @kongu.ac.in email" required 
               value="<?php echo $_POST['email'] ?? ''; ?>">
        
        <div class="position-relative">
          <input type="password" name="password" id="password" class="form-control" 
                 placeholder="Enter your password" required>
          <button type="button" class="btn btn-link position-absolute end-0 top-50 translate-middle-y" 
                  onclick="togglePassword()" style="z-index: 5; margin-top: -0.6rem;">
            <i class="fas fa-eye" id="toggleIcon"></i>
          </button>
        </div>
        
        <button class="btn btn-login" type="submit" id="loginBtn">
          <i class="fas fa-sign-in-alt me-2"></i>Faculty Login
        </button>
      </form>
      
      <div class="footer-links">
        <p class="mb-2" style="color: #64748b; font-size: 0.9rem;">Don't have an account? 
          <a href="/SIH/teacher/signup.php">Sign up here</a>
        </p>
        <p style="color: #64748b; font-size: 0.85rem; margin-bottom: 0;">© 2025 College Portal | <a href="/SIH/index.php">Back to Home</a></p>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="/SIH/assets/js/student-common.js"></script>
  
  <script>
    function togglePassword() {
      const passwordField = document.getElementById('password');
      const toggleIcon = document.getElementById('toggleIcon');
      
      if (passwordField.type === 'password') {
        passwordField.type = 'text';
        toggleIcon.classList.remove('fa-eye');
        toggleIcon.classList.add('fa-eye-slash');
      } else {
        passwordField.type = 'password';
        toggleIcon.classList.remove('fa-eye-slash');
        toggleIcon.classList.add('fa-eye');
      }
    }
  </script>
</body>
</html>