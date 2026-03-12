<?php
include('includes/database.php');
session_start();
include('includes/auth.php');
// Admins and Managers can manage users
require_role(['Admin','Manager']);

// Create Users table if it doesn't exist
$create_table_sql = file_get_contents('sql/create_users_table.sql');
mysqli_query($conn, $create_table_sql);

// ADD
if (isset($_POST['add'])) {
    $u = mysqli_real_escape_string($conn, $_POST['username']);
    $f = mysqli_real_escape_string($conn, $_POST['full_name']);
    $r = mysqli_real_escape_string($conn, $_POST['role']);

  // Check for duplicate username to avoid SQL exceptions
  $check_sql = "SELECT user_id FROM users WHERE username='$u' LIMIT 1";
  $check_res = mysqli_query($conn, $check_sql);
  if ($check_res && mysqli_num_rows($check_res) > 0) {
    $error = "Username '" . htmlspecialchars($u) . "' already exists.";
  } else {
    // Hash password (SHA-256) if provided. Empty password will be stored as empty hash.
    $pw = isset($_POST['password']) ? $_POST['password'] : '';
    $pw_hash = $pw === '' ? '' : hash('sha256', $pw);
    $insert_sql = "INSERT INTO users (username, full_name, role, password, date_created)
            VALUES ('$u','$f','$r','$pw_hash', NOW())";
    if (mysqli_query($conn, $insert_sql)) {
      $success = 'User added successfully.';
    } else {
      $error = 'Failed to add user: ' . mysqli_error($conn);
    }
  }
}

// DELETE
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    mysqli_query($conn,"DELETE FROM users WHERE user_id=$id");
}

// UPDATE (inline edit)
if (isset($_POST['update'])) {
  $id = (int)$_POST['user_id'];
  $u = mysqli_real_escape_string($conn, $_POST['username']);
  $f = mysqli_real_escape_string($conn, $_POST['full_name']);
  $r = mysqli_real_escape_string($conn, $_POST['role']);

  // If password provided, hash it; otherwise leave existing password
  $pw = isset($_POST['password']) ? $_POST['password'] : '';
  $set_pw_sql = '';
  if ($pw !== '') {
    $pw_hash = hash('sha256', $pw);
    $set_pw_sql = ", password='$pw_hash'";
  }

  $update_sql = "UPDATE users SET username='$u', full_name='$f', role='$r' $set_pw_sql WHERE user_id=$id";
  if (mysqli_query($conn, $update_sql)) {
    header('Location: users.php');
    exit;
  } else {
    $error = 'Failed to update user: ' . mysqli_error($conn);
  }
}

// SEARCH
$keyword = '';
if (isset($_GET['q'])) {
    $keyword = mysqli_real_escape_string($conn,$_GET['q']);
    $sql = "SELECT * FROM users
            WHERE username LIKE '%$keyword%'
               OR full_name LIKE '%$keyword%'";
} else {
    $sql = "SELECT * FROM users";
}
$result = mysqli_query($conn,$sql);

// Get total users count
$total_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users"))['count'];
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>User Management - Pharmacy Inventory</title>
  <link rel="stylesheet" href="assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/css/fontawesome.min.css">
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm sticky-top">
    <div class="container">
      <a class="navbar-brand d-flex align-items-center" href="index.php">
        <i class="fas fa-clinic-medical fa-lg me-2"></i>
        <span class="fw-bold">Pharmacy Inventory</span>
      </a>
      <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" 
              aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav ms-auto">
          <li class="nav-item mx-1">
            <a class="nav-link px-3 rounded-pill" href="index.php">
              <i class="fas fa-home me-1"></i> Dashboard
            </a>
          </li>
          <li class="nav-item mx-1">
            <a class="nav-link px-3 rounded-pill" href="medicines.php">
              <i class="fas fa-pills me-1"></i> Medicines
            </a>
          </li>
          <?php if (isset($_SESSION['role']) && in_array($_SESSION['role'], ['Admin','Manager'])): ?>
          <li class="nav-item mx-1">
            <a class="nav-link active px-3 rounded-pill" href="users.php">
              <i class="fas fa-users me-1"></i> Users
            </a>
          </li>
          <?php endif; ?>
          <li class="nav-item mx-1 d-none d-lg-block">
            <div class="vr bg-light opacity-25 h-100 mx-2"></div>
          </li>
          <li class="nav-item mx-1">
            <a id="profileToggle" class="nav-link px-3 rounded-pill" href="#">
              <i class="fas fa-user-circle me-1"></i> Profile
            </a>
          </li>
        </ul>
      </div>
    </div>
  </nav>


  <div class="container mt-4">
    <div class="row mb-4">
      <div class="col">
        <h2 class="h3 mb-4">User Management</h2>
        <form method="get" class="mb-4">
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-search"></i></span>
            <input type="text" class="form-control" name="q" placeholder="Search users..." 
                   value="<?= htmlspecialchars($keyword) ?>">
            <button type="submit" class="btn btn-primary">Search</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Quick Stats Card -->
    <div class="row mb-4">
      <div class="col-md-4 mb-3">
        <div class="card shadow-sm border-0 h-100">
          <div class="card-body">
            <div class="d-flex align-items-center">
              <div class="flex-shrink-0">
                <div class="bg-primary bg-opacity-10 p-3 rounded">
                  <i class="fas fa-users fa-2x text-primary"></i>
                </div>
              </div>
              <div class="flex-grow-1 ms-3">
                <h6 class="text-muted mb-1">Total Users</h6>
                <h3 class="mb-0"><?= $total_users ?></h3>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Add User Form -->
    <div class="card shadow-sm mb-4">
      <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">
          <i class="fas fa-user-plus me-1"></i> Add New User
        </h6>
      </div>
      <div class="card-body">
        <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php elseif (isset($success)): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form method="post">
          <div class="row">
            <div class="col-md-4 mb-3">
              <label class="form-label">
                <i class="fas fa-user me-1"></i> Username
              </label>
              <input type="text" class="form-control" name="username" 
                     placeholder="Enter username" required>
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label">
                <i class="fas fa-id-card me-1"></i> Full Name
              </label>
              <input type="text" class="form-control" name="full_name" 
                     placeholder="Enter full name" required>
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label">
                <i class="fas fa-user-tag me-1"></i> Role
              </label>
              <select class="form-select" name="role">
                <option value="User">User</option>
                <option value="Admin">Admin</option>
                <option value="Manager">Manager</option>
                <option value="Stocker">Stocker</option>
              </select>
            </div>
          </div>
          <div class="row">
            <div class="col-md-4 mb-3">
              <label class="form-label">
                <i class="fas fa-key me-1"></i> Password
              </label>
              <input type="password" class="form-control" name="password" placeholder="Set a password (required)" required>
            </div>
          </div>
          <div class="text-end">
            <button type="submit" name="add" class="btn btn-primary">
              <i class="fas fa-plus-circle me-1"></i> Add User
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Users Table -->
      <!-- Edit User Form (hidden until edit clicked) -->
      <div id="editUserCard" class="card shadow-sm mb-4" style="display:none;">
        <div class="card-header py-3">
          <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-edit"></i> Edit User</h6>
        </div>
        <div class="card-body">
          <form method="post" id="editUserForm">
            <input type="hidden" name="user_id" id="edit_user_id">
            <div class="row">
              <div class="col-md-4 mb-3">
                <label class="form-label">Username</label>
                <input type="text" class="form-control" name="username" id="edit_username" required>
              </div>
              <div class="col-md-4 mb-3">
                <label class="form-label">Full Name</label>
                <input type="text" class="form-control" name="full_name" id="edit_full_name" required>
              </div>
              <div class="col-md-4 mb-3">
                <label class="form-label">Role</label>
                <select class="form-select" name="role" id="edit_role">
                  <option value="User">User</option>
                  <option value="Admin">Admin</option>
                  <option value="Manager">Manager</option>
                  <option value="Stocker">Stocker</option>
                </select>
              </div>
            </div>
            <div class="row">
              <div class="col-md-4 mb-3">
                <label class="form-label">Password</label>
                <input type="password" class="form-control" name="password" id="edit_password" placeholder="Leave blank to keep current password">
              </div>
            </div>
            <div class="text-end">
              <button type="submit" name="update" class="btn btn-success"><i class="fas fa-save me-1"></i> Save</button>
              <button type="button" id="editUserCancel" class="btn btn-secondary">Cancel</button>
            </div>
          </form>
        </div>
      </div>
    <div class="card shadow-sm mb-4">
      <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">
          <i class="fas fa-users me-1"></i> Users List
        </h6>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-bordered table-hover">
            <thead class="table-light">
              <tr>
                <th><i class="fas fa-hashtag me-1"></i> ID</th>
                <th><i class="fas fa-user me-1"></i> Username</th>
                <th><i class="fas fa-id-card me-1"></i> Full Name</th>
                <th><i class="fas fa-user-tag me-1"></i> Role</th>
                <th><i class="fas fa-calendar me-1"></i> Date Created</th>
                <th><i class="fas fa-cogs me-1"></i> Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php while($row = mysqli_fetch_assoc($result)): ?>
              <tr>
                <td><?= $row['user_id'] ?></td>
                <td><?= htmlspecialchars($row['username']) ?></td>
                <td><?= htmlspecialchars($row['full_name']) ?></td>
                <td>
                  <span class="badge bg-<?= $row['role'] === 'Admin' ? 'danger' : 
                                         ($row['role'] === 'Manager' ? 'warning' : 'primary') ?>">
                    <?= htmlspecialchars($row['role']) ?>
                  </span>
                </td>
                <td><?= $row['date_created'] ?></td>
                <td>
                  <div class="btn-group" role="group" style="margin-right: 10px;">
                    <a href="#" 
                       class="btn btn-sm btn-primary btn-edit" title="Edit"
                       data-id="<?= $row['user_id'] ?>"
                       data-username="<?= htmlspecialchars($row['username'], ENT_QUOTES) ?>"
                       data-full_name="<?= htmlspecialchars($row['full_name'], ENT_QUOTES) ?>"
                       data-role="<?= htmlspecialchars($row['role'], ENT_QUOTES) ?>">
                      <i class="fas fa-edit"></i>
                    </a>
                    <a href="?delete=<?= $row['user_id'] ?>" 
                       onclick="return confirm('Are you sure you want to delete this user?')" 
                       class="btn btn-sm btn-danger" title="Delete">
                      <i class="fas fa-trash"></i>
                    </a>
                  </div>
                  <label class="switch">
                    <input type="checkbox">
                    <span class="slider round"></span>
                  </label>
                </td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <footer class="footer bg-light mt-auto py-3">
      <div class="container">
        <div class="text-center">
          <span class="text-muted">&copy; 2025 Pharmacy Inventory System. All rights reserved.</span>
          <div class="mt-2">
            <a href="#" class="text-decoration-none text-muted mx-2">Privacy Policy</a>
            <a href="#" class="text-decoration-none text-muted mx-2">Terms of Service</a>
            <a href="#" class="text-decoration-none text-muted mx-2">Contact Us</a>
          </div>
        </div>
      </div>
    </footer>
  </div>

  <script src="assets/js/bootstrap.bundle.min.js"></script>
  <style>
    .profile-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.4);z-index:1050}
    .profile-overlay.show{display:block}
    .profile-drawer{position:fixed;top:0;right:-360px;width:360px;height:100%;background:#fff;z-index:1060;box-shadow:-4px 0 18px rgba(0,0,0,.12);transition:right .25s ease}
    .profile-drawer.open{right:0}
    .profile-drawer .avatar{width:64px;height:64px;border-radius:50%;background:#e9f5ff;display:flex;align-items:center;justify-content:center;font-size:28px;color:#0d6efd}
    
    .switch {
      position: relative;
      display: inline-block;
      width: 60px;
      height: 34px;
    }

    .switch input { 
      opacity: 0;
      width: 0;
      height: 0;
    }

    .slider {
      position: absolute;
      cursor: pointer;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background-color: #ccc;
      -webkit-transition: .4s;
      transition: .4s;
    }

    .slider:before {
      position: absolute;
      content: "";
      height: 26px;
      width: 26px;
      left: 4px;
      bottom: 4px;
      background-color: white;
      -webkit-transition: .4s;
      transition: .4s;
    }

    input:checked + .slider {
      background-color: #2196F3;
    }

    input:focus + .slider {
      box-shadow: 0 0 1px #2196F3;
    }

    input:checked + .slider:before {
      -webkit-transform: translateX(26px);
      -ms-transform: translateX(26px);
      transform: translateX(26px);
    }

    .slider.round {
      border-radius: 34px;
    }

    .slider.round:before {
      border-radius: 50%;
    }
  </style>

  <!-- Profile Drawer -->
  <div id="profileOverlay" class="profile-overlay"></div>
  <div id="profileDrawer" class="profile-drawer">
    <div class="p-3 d-flex justify-content-between align-items-center border-bottom">
      <h5 class="m-0">Account</h5>
      <button id="profileClose" class="btn btn-sm btn-light">&times;</button>
    </div>
    <div class="p-3">
      <div class="d-flex align-items-center mb-3">
        <div class="avatar me-3"> <i class="fas fa-user"></i> </div>
        <div>
          <div class="fw-bold mb-0"><?php echo isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Guest User'; ?></div>
          <div class="text-muted small"><?php echo isset($_SESSION['email']) ? htmlspecialchars($_SESSION['email']) : ''; ?></div>
        </div>
      </div>
      <div class="d-grid">
        <a href="logout.php" class="btn btn-danger">Log out</a>
      </div>
    </div>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function(){
      var toggle = document.getElementById('profileToggle');
      var drawer = document.getElementById('profileDrawer');
      var overlay = document.getElementById('profileOverlay');
      var closeBtn = document.getElementById('profileClose');
      function openDrawer(){ drawer.classList.add('open'); overlay.classList.add('show'); document.body.style.overflow='hidden'; }
      function closeDrawer(){ drawer.classList.remove('open'); overlay.classList.remove('show'); document.body.style.overflow=''; }
      if (toggle) toggle.addEventListener('click', function(e){ e.preventDefault(); openDrawer(); });
      if (overlay) overlay.addEventListener('click', closeDrawer);
      if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
    });
    // Inline edit behavior for users
    (function(){
      document.addEventListener('click', function(e){
        var el = e.target.closest && e.target.closest('.btn-edit');
        if (!el) return;
        e.preventDefault();
        // populate form
        document.getElementById('edit_user_id').value = el.getAttribute('data-id');
        document.getElementById('edit_username').value = el.getAttribute('data-username');
        document.getElementById('edit_full_name').value = el.getAttribute('data-full_name');
        document.getElementById('edit_role').value = el.getAttribute('data-role');
        document.getElementById('edit_password').value = '';
        document.getElementById('editUserCard').style.display = 'block';
        window.scrollTo({ top: document.getElementById('editUserCard').offsetTop - 80, behavior: 'smooth' });
      });

      var cancel = document.getElementById('editUserCancel');
      if (cancel) cancel.addEventListener('click', function(){
        document.getElementById('editUserCard').style.display = 'none';
      });
    })();
  </script>
</body>
</html>
