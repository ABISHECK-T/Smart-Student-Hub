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
        $stmt = $mysqli->prepare('SELECT id, name, email, password_hash, role, department FROM users WHERE email = ? AND role = "principal" LIMIT 1');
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
            header('Location: /SIH/principal/dashboard.php');
            exit;
        } else {
            $errors[] = 'Invalid credentials.';
        }
        $stmt->close();
    }
}

$title = 'Principal Login';
include __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-5">
    <div class="card shadow-sm">
      <div class="card-body">
        <h5 class="card-title">Principal Login</h5>
        <?php if (!empty($errors)): ?>
          <div class="alert alert-danger">
            <ul class="mb-0">
              <?php foreach ($errors as $e): ?><li><?php echo $e; ?></li><?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>
        <form method="post">
          <div class="mb-3">
            <label class="form-label"><i class="fas fa-envelope me-2"></i>Email (@kongu.ac.in)</label>
            <input type="email" name="email" class="form-control" required placeholder="principal@kongu.ac.in">
          </div>
          <div class="mb-3">
            <label class="form-label"><i class="fas fa-lock me-2"></i>Password</label>
            <input type="password" name="password" class="form-control" required placeholder="Enter your password">
          </div>
          <div class="d-grid">
            <button class="btn btn-dark" type="submit"><i class="fas fa-sign-in-alt me-2"></i>Login</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>