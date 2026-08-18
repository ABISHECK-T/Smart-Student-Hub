<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

$errors = [];
$success = null;

if (is_post()) {
    $name = sanitize_string($_POST['name'] ?? '');
    $email = sanitize_string($_POST['email'] ?? '');
    $department = sanitize_string($_POST['department'] ?? '');
    $class = sanitize_string($_POST['class'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($name === '' || $email === '' || $password === '' || $confirm === '' || $department === '' || $class === '') {
        $errors[] = 'All fields are required.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format.';
    } elseif (!email_domain_valid_for_role($email, 'student')) {
        $errors[] = 'Email must end with @kongu.edu for students.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }
    if (empty($errors)) {
        // Check if email exists
        $stmt = $mysqli->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $errors[] = 'Email already registered.';
        }
        $stmt->close();
    }
    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $role = 'student';
        $stmt = $mysqli->prepare('INSERT INTO users (name, email, password_hash, role, department, class) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('ssssss', $name, $email, $hash, $role, $department, $class);
        if ($stmt->execute()) {
            $success = 'Registration successful. You can now login.';
        } else {
            $errors[] = 'Registration failed.';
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
  <title>Student Registration - Student Activity Hub</title>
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
      max-width: 550px;
      width: 100%;
      position: relative;
    }
    .portal-header {
      background: linear-gradient(135deg, #10b981 0%, #059669 100%);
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
    .form-control, .form-select {
      border: 2px solid #e2e8f0;
      border-radius: 12px;
      padding: 0.75rem 1rem;
      font-size: 0.95rem;
      background: white;
      transition: all 0.3s ease;
      margin-bottom: 1rem;
    }
    .form-control:focus, .form-select:focus {
      border-color: #10b981;
      box-shadow: 0 0 0 0.2rem rgba(16, 185, 129, 0.25);
      background: white;
    }
    .btn-signup {
      background: linear-gradient(135deg, #10b981 0%, #059669 100%);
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
    .btn-signup:hover {
      transform: translateY(-2px);
      box-shadow: 0 10px 25px rgba(16, 185, 129, 0.3);
      background: linear-gradient(135deg, #059669 0%, #047857 100%);
      color: white;
    }
    .footer-links {
      text-align: center;
      padding-top: 1rem;
      border-top: 1px solid #e2e8f0;
    }
    .footer-links a {
      color: #10b981;
      text-decoration: none;
      font-weight: 500;
      transition: color 0.3s;
    }
    .footer-links a:hover {
      color: #059669;
      text-decoration: underline;
    }
    .row {
      margin: 0 -0.5rem;
    }
    .row > div {
      padding: 0 0.5rem;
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
          <i class="fas fa-user-graduate"></i>
        </div>
        <h1 class="portal-title">Student Activity Hub</h1>
        <p class="portal-subtitle">Comprehensive Digital Platform for Higher Education</p>
      </div>
    </div>
    <div class="portal-body">
      <div class="portal-intro">
        <h2 class="intro-title">Create your student account</h2>
      </div>
      
      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger mb-3">
          <i class="fas fa-exclamation-circle me-2"></i>
          <ul class="mb-0 ms-3">
            <?php foreach ($errors as $e): ?><li><?php echo $e; ?></li><?php endforeach; ?>
          </ul>
        </div>
      <?php elseif ($success): ?>
        <div class="alert alert-success mb-3">
          <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
          <div class="mt-2">
            <a href="/SIH/student/login.php" class="btn btn-sm btn-success">
              <i class="fas fa-sign-in-alt me-1"></i>Login Now
            </a>
          </div>
        </div>
      <?php endif; ?>

      <?php if (!$success): ?>
      <form method="post" id="signupForm" novalidate>
        <input type="text" name="name" class="form-control" 
               placeholder="Enter your full name" required 
               value="<?php echo $_POST['name'] ?? ''; ?>">
        
        <input type="email" name="email" class="form-control" 
               placeholder="your.email@kongu.edu" required 
               value="<?php echo $_POST['email'] ?? ''; ?>">
        
        <div class="row">
          <div class="col-md-8">
            <select name="department" class="form-select" required>
              <option value="">Select Department</option>
              <option value="Computer Science and Engineering" <?php echo ($_POST['department'] ?? '') === 'Computer Science and Engineering' ? 'selected' : ''; ?>>Computer Science & Engineering</option>
              <option value="Information Technology" <?php echo ($_POST['department'] ?? '') === 'Information Technology' ? 'selected' : ''; ?>>Information Technology</option>
              <option value="Electronics and Communication Engineering" <?php echo ($_POST['department'] ?? '') === 'Electronics and Communication Engineering' ? 'selected' : ''; ?>>Electronics & Communication</option>
              <option value="Mechanical Engineering" <?php echo ($_POST['department'] ?? '') === 'Mechanical Engineering' ? 'selected' : ''; ?>>Mechanical Engineering</option>
              <option value="Civil Engineering" <?php echo ($_POST['department'] ?? '') === 'Civil Engineering' ? 'selected' : ''; ?>>Civil Engineering</option>
              <option value="Electrical and Electronics Engineering" <?php echo ($_POST['department'] ?? '') === 'Electrical and Electronics Engineering' ? 'selected' : ''; ?>>Electrical & Electronics</option>
              <option value="Mathematics" <?php echo ($_POST['department'] ?? '') === 'Mathematics' ? 'selected' : ''; ?>>Mathematics</option>
              <option value="Physics" <?php echo ($_POST['department'] ?? '') === 'Physics' ? 'selected' : ''; ?>>Physics</option>
              <option value="Chemistry" <?php echo ($_POST['department'] ?? '') === 'Chemistry' ? 'selected' : ''; ?>>Chemistry</option>
              <option value="English" <?php echo ($_POST['department'] ?? '') === 'English' ? 'selected' : ''; ?>>English</option>
            </select>
          </div>
          <div class="col-md-4">
            <select name="class" class="form-select" required>
              <option value="">Class</option>
              <option value="I Year" <?php echo ($_POST['class'] ?? '') === 'I Year' ? 'selected' : ''; ?>>I Year</option>
              <option value="II Year" <?php echo ($_POST['class'] ?? '') === 'II Year' ? 'selected' : ''; ?>>II Year</option>
              <option value="III Year" <?php echo ($_POST['class'] ?? '') === 'III Year' ? 'selected' : ''; ?>>III Year</option>
              <option value="IV Year" <?php echo ($_POST['class'] ?? '') === 'IV Year' ? 'selected' : ''; ?>>IV Year</option>
            </select>
          </div>
        </div>
        
        <div class="row">
          <div class="col-md-6">
            <div class="position-relative">
              <input type="password" name="password" id="password" class="form-control" 
                     placeholder="Create strong password" required minlength="6">
              <button type="button" class="btn btn-link position-absolute end-0 top-50 translate-middle-y" 
                      onclick="togglePassword('password', 'toggleIcon1')" style="z-index: 5; margin-top: -0.6rem;">
                <i class="fas fa-eye" id="toggleIcon1"></i>
              </button>
            </div>
          </div>
          <div class="col-md-6">
            <div class="position-relative">
              <input type="password" name="confirm_password" id="confirmPassword" class="form-control" 
                     placeholder="Confirm password" required minlength="6">
              <button type="button" class="btn btn-link position-absolute end-0 top-50 translate-middle-y" 
                      onclick="togglePassword('confirmPassword', 'toggleIcon2')" style="z-index: 5; margin-top: -0.6rem;">
                <i class="fas fa-eye" id="toggleIcon2"></i>
              </button>
            </div>
          </div>
        </div>
        
        <button class="btn btn-signup" type="submit" id="signupBtn">
          <i class="fas fa-user-plus me-2"></i>Create Student Account
        </button>
      </form>
      <?php endif; ?>
      
      <div class="footer-links">
        <p class="mb-2" style="color: #64748b; font-size: 0.9rem;">Already have an account? 
          <a href="/SIH/student/login.php">Sign in here</a>
        </p>
        <p style="color: #64748b; font-size: 0.85rem; margin-bottom: 0;">© 2025 College Portal | <a href="/SIH/index.php">Back to Home</a></p>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="/SIH/assets/js/student-common.js"></script>
  
  <script>
    function togglePassword(fieldId, iconId) {
      const passwordField = document.getElementById(fieldId);
      const toggleIcon = document.getElementById(iconId);
      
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

    // Password confirmation validation
    document.getElementById('confirmPassword').addEventListener('input', function() {
      const password = document.getElementById('password').value;
      const confirmPassword = this.value;
      
      if (password !== confirmPassword) {
        this.setCustomValidity('Passwords do not match');
        this.classList.add('is-invalid');
      } else {
        this.setCustomValidity('');
        this.classList.remove('is-invalid');
      }
    });
  </script>
</body>
</html>