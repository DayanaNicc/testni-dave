<?php
include('includes/database.php');
session_start();

$error = '';
if (isset($_POST['login'])) {
  $u = mysqli_real_escape_string($conn, trim($_POST['username']));
  $p = isset($_POST['password']) ? $_POST['password'] : '';
  if ($u === '' || $p === '') {
    $error = 'Please enter your username and password.';
  } else {
    $sql = "SELECT user_id, username, full_name, role, password FROM Users WHERE username='$u' LIMIT 1";
    $res = mysqli_query($conn, $sql);
    if ($res && mysqli_num_rows($res) > 0) {
      $row = mysqli_fetch_assoc($res);
      // Passwords are stored as SHA-256 hashes in the DB (use SHA2())
      $hash = hash('sha256', $p);
      $password = $row['password'];
      if (hash_equals($password, $hash)) {
        // Set session and redirect based on role
        $_SESSION['user_id'] = $row['user_id'];
        $_SESSION['username'] = $row['username'];
        $_SESSION['full_name'] = $row['full_name'];
        $_SESSION['role'] = $row['role'];
        // Redirect based on role
        if ($row['role'] === 'Stocker') {
          header('Location: medicines.php');
        } else {
          header('Location: index.php');
        }
        exit;
      } else {
        $error = 'Invalid credentials. Please try again.';
      }
    } else {
      $error = 'Username not found. Please check and try again.';
    }
  }
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login - MedCare Pharmacy</title>
  <link rel="stylesheet" href="assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/css/fontawesome.min.css">
  <style>
    body{background:#f5f7fb;min-height:100vh}
    .container{width:100%;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:0 1rem}
    .login-card{max-width:420px;margin:0}
    .brand{background:#0d6efd;color:#fff;border-radius:8px;padding:10px 14px}
  </style>
</head>
<body>
  <div class="container">
    <div class="login-card">
      <div class="card shadow-sm">
        <div class="card-body">
          <div class="d-flex align-items-center mb-3">
            <div class="brand me-3"><i class="fas fa-clinic-medical fa-lg"></i></div>
            <div>
              <h4 class="mb-0">MedCare Pharmacy</h4>
              <small class="text-muted">Sign in to your account</small>
            </div>
          </div>

          <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
          <?php endif; ?>

          <form method="post">
            <div class="mb-3">
              <label class="form-label">Username</label>
              <input type="text" name="username" class="form-control" placeholder="Enter your username" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Password</label>
              <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
            </div>
            <div class="d-grid">
              <button name="login" class="btn btn-primary">Log in</button>
            </div>
          </form>

          <!-- Create account link removed -->
        </div>
      </div>
      <p class="text-center text-muted mt-3 small">© 2025 MedCare Pharmacy</p>
    </div>
  </div>

  <script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
