<?php
require('includes/database.php');
session_start();
include('includes/auth.php');
// Dashboard should be available to Admin and Stocker
require_role(['Admin','Stocker','Manager','User']);

// Get quick statistics
$total_medicines = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM medicines"))['count'];
// low-stock threshold (units) — count items with stock between 1 and 50
$low_stock = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM medicines WHERE stock_quantity BETWEEN 1 AND 50"))['count'];

// Get expiring medicines (within 30 days, excluding today) and expired medicines (today or earlier)
$today = date('Y-m-d');
$thirty_days = date('Y-m-d', strtotime('+30 days'));
// Expiring: expiration_date > today AND <= thirty_days (exclude today so `today` is considered expired)
$expiring_q = "SELECT COUNT(*) as count FROM medicines WHERE STR_TO_DATE(expiration_date, '%Y-%m-%d') IS NOT NULL AND STR_TO_DATE(expiration_date, '%Y-%m-%d') > '$today' AND STR_TO_DATE(expiration_date, '%Y-%m-%d') <= '$thirty_days'";
$expiring = mysqli_fetch_assoc(mysqli_query($conn, $expiring_q))['count'];
$expired_q = "SELECT COUNT(*) as count FROM medicines WHERE STR_TO_DATE(expiration_date, '%Y-%m-%d') IS NOT NULL AND STR_TO_DATE(expiration_date, '%Y-%m-%d') <= '$today'";
$expired = mysqli_fetch_assoc(mysqli_query($conn, $expired_q))['count'];
error_log('[index.php] expiring_sql: '. $expiring_q . ' expired_sql: ' . $expired_q);

// Get recent activity
$recent = mysqli_query($conn, "SELECT * FROM medicines ORDER BY medicine_id DESC LIMIT 5");
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard - Pharmacy Inventory</title>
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
            <a class="nav-link active px-3 rounded-pill" href="index.php">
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
            <a class="nav-link px-3 rounded-pill" href="users.php">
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
        <h2 class="h3 mb-4">Dashboard Overview</h2>
      </div>
    </div>

    <!-- Quick Stats Cards -->
    <div class="row mb-4">
      <div class="col-md-4 mb-3">
        <div class="card shadow-sm border-0 h-100">
          <div class="card-body">
              <div class="d-flex align-items-center">
              <div class="flex-shrink-0">
                <div class="bg-primary bg-opacity-10 p-3 rounded">
                  <i class="fas fa-pills fa-2x text-primary"></i>
                </div>
              </div>
              <div class="flex-grow-1 ms-3">
                <h6 class="text-muted mb-1">Total Medicines</h6>
                <h3 class="mb-0"><?= $total_medicines ?></h3>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-md-4 mb-3">
        <div class="card shadow-sm border-0 h-100">
          <div class="card-body">
            <div class="d-flex align-items-center">
              <div class="flex-shrink-0">
                <div class="bg-warning bg-opacity-10 p-3 rounded">
                  <i class="fas fa-exclamation-triangle fa-2x text-warning"></i>
                </div>
              </div>
              <div class="flex-grow-1 ms-3">
                <h6 class="text-muted mb-1">Low Stock Items</h6>
                <h3 class="mb-0"><?= $low_stock ?></h3>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-md-4 mb-3">
        <div class="card shadow-sm border-0 h-100">
          <div class="card-body">
            <div class="d-flex align-items-center">
              <div class="flex-shrink-0">
                <div class="bg-danger bg-opacity-10 p-3 rounded">
                  <i class="fas fa-calendar-times fa-2x text-danger"></i>
                </div>
              </div>
                <div class="flex-grow-1 ms-3">
                <h6 class="text-muted mb-1">Expired</h6>
                <h3 class="mb-0"><?= $expired ?></h3>
                <div class="small mt-1 text-warning">Expiring soon: <?= $expiring ?></div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Quick Actions and Recent Activity -->
    <div class="row mb-4">
      <div class="col-md-6 mb-3">
        <div class="card shadow-sm h-100">
          <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
              <i class="fas fa-bolt me-1"></i> Quick Actions
            </h6>
          </div>
          <div class="card-body">
            <div class="d-grid gap-2">
              <a href="medicines.php" class="btn btn-primary">
                <i class="fas fa-plus-circle me-1"></i> Add New Medicine
              </a>
              <a href="medicines.php?filter=low_stock" class="btn btn-warning">
                <i class="fas fa-exclamation-circle me-1"></i> View Low Stock Items
              </a>
              <a href="medicines.php?filter=expiring" class="btn btn-danger">
                <i class="fas fa-clock me-1"></i> View Expired & Expiring
              </a>
            </div>
          </div>
        </div>
      </div>
      <div class="col-md-6 mb-3">
        <div class="card shadow-sm h-100">
          <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
              <i class="fas fa-history me-1"></i> Recent Activity
            </h6>
          </div>
          <div class="card-body">
            <div class="list-group list-group-flush">
              <?php while($med = mysqli_fetch_assoc($recent)): ?>
              <div class="list-group-item px-0">
                <div class="d-flex w-100 justify-content-between">
                  <h6 class="mb-1"><?= htmlspecialchars($med['generic_name']) ?></h6>
                  <small class="text-muted">ID: <?= $med['medicine_id'] ?></small>
                </div>
                <p class="mb-1">
                  Stock: <?= $med['stock_quantity'] ?> | 
                  Price: $<?= number_format($med['unit_price'], 2) ?>
                </p>
              </div>
              <?php endwhile; ?>
            </div>
          </div>
        </div>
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

  <script src="assets/js/bootstrap.bundle.min.js"></script>
  <style>
    #drawerOverlay{position:fixed;inset:0;background:rgba(0,0,0,.35);opacity:0;visibility:hidden;transition:opacity .2s,visibility .2s;z-index:1038}
    #drawerOverlay.open{opacity:1;visibility:visible}
    #sideDrawer{position:fixed;right:-360px;top:0;height:100vh;width:320px;background:#fff;box-shadow:-8px 0 24px rgba(0,0,0,.12);transition:right .26s;z-index:1039;padding:1rem;display:flex;flex-direction:column}
    #sideDrawer.open{right:0}
    #sideDrawer .profile-avatar{width:56px;height:56px;border-radius:8px;background:#e9ecef;display:flex;align-items:center;justify-content:center;font-size:20px}
    @media (max-width:576px){#sideDrawer{width:100%}}
  </style>

  <!-- Profile Drawer -->
  <div id="drawerOverlay"></div>
  <aside id="sideDrawer" role="dialog" aria-hidden="true">
    <div class="drawer-header" style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;">
      <div style="display:flex;gap:.75rem;align-items:center;">
        <div class="profile-avatar"><i class="fas fa-user"></i></div>
        <div>
          <div class="fw-bold"><?php echo isset(
            $_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Guest User'; ?></div>
          <small class="text-muted"><?php echo isset($_SESSION['full_name']) ? htmlspecialchars($_SESSION['full_name']) : ''; ?></small>
        </div>
      </div>
      <button id="drawerClose" class="btn btn-sm btn-light" aria-label="Close"><i class="fas fa-times"></i></button>
    </div>
    <div class="flex-grow-1">
      <p class="text-muted">Account actions</p>
      <div class="d-grid">
        <button id="logoutBtn" class="btn btn-danger"><i class="fas fa-sign-out-alt me-2"></i> Log out</button>
      </div>
    </div>
    <div style="margin-top:1rem;font-size:12px;color:#6c757d;">Version 1.0 • MedCare</div>
  </aside>

  <script>
    (function(){
      function openDrawer(){document.getElementById('drawerOverlay').classList.add('open');document.getElementById('sideDrawer').classList.add('open');document.body.style.overflow='hidden'}
      function closeDrawer(){document.getElementById('drawerOverlay').classList.remove('open');document.getElementById('sideDrawer').classList.remove('open');document.body.style.overflow=''}
      var toggle=document.getElementById('profileToggle'); if(toggle){toggle.addEventListener('click',function(e){e.preventDefault();openDrawer();});}
      var overlay=document.getElementById('drawerOverlay'); if(overlay){overlay.addEventListener('click',closeDrawer);} 
      var closeBtn=document.getElementById('drawerClose'); if(closeBtn){closeBtn.addEventListener('click',closeDrawer);} 
      var logoutBtn=document.getElementById('logoutBtn'); if(logoutBtn){logoutBtn.addEventListener('click',function(e){e.preventDefault();var f=document.createElement('form');f.method='post';f.action='logout.php';document.body.appendChild(f);f.submit();});}
      document.addEventListener('keydown',function(e){if(e.key==='Escape')closeDrawer();});
    })();
  </script>
</body>
</html>
