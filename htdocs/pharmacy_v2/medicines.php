<?php
include('includes/database.php');
session_start();
include('includes/auth.php');
// Allow Admins and Stockers to access medicines
require_role(['Admin','Stocker','Manager','User']);

// ADD
if (isset($_POST['add'])) {
    $g = mysqli_real_escape_string($conn, $_POST['generic_name']);
    $b = mysqli_real_escape_string($conn, $_POST['brand_name']);
    $f = mysqli_real_escape_string($conn, $_POST['dosage_form']);
    $s = mysqli_real_escape_string($conn, $_POST['strength']);
    $e = $_POST['expiration_date'];
    $p = $_POST['unit_price'];
    $q = $_POST['stock_quantity'];
    $r = $_POST['reorder_level'];

  $sql = "INSERT INTO medicines
            (generic_name, brand_name, dosage_form, strength,
             expiration_date, unit_price, stock_quantity, reorder_level)
            VALUES ('$g','$b','$f','$s','$e','$p','$q','$r')";
    mysqli_query($conn,$sql);
}

// DELETE
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
  mysqli_query($conn,"DELETE FROM medicines WHERE medicine_id=$id");
}

// Manual "mark low" removed: low-stock is detected automatically when stock is 1-50.

// UPDATE
if (isset($_POST['update'])) {
    $id = (int)$_POST['medicine_id'];
    $g = mysqli_real_escape_string($conn, $_POST['generic_name']);
    $b = mysqli_real_escape_string($conn, $_POST['brand_name']);
    $f = mysqli_real_escape_string($conn, $_POST['dosage_form']);
    $s = mysqli_real_escape_string($conn, $_POST['strength']);
    $e = $_POST['expiration_date'];
    $p = $_POST['unit_price'];
    $q = $_POST['stock_quantity'];
    $r = $_POST['reorder_level'];

    $sql = "UPDATE medicines SET
                generic_name='$g', brand_name='$b', dosage_form='$f', strength='$s',
                expiration_date='$e', unit_price='$p', stock_quantity='$q', reorder_level='$r'
             WHERE medicine_id=$id";
    mysqli_query($conn, $sql);
    header('Location: medicines.php');
    exit;
}

// SEARCH
$keyword = '';
$filter = isset($_GET['filter']) ? $_GET['filter'] : '';
$keyword = '';
if (isset($_GET['q'])) {
  $keyword = mysqli_real_escape_string($conn,$_GET['q']);
}

// Base select
$sql = "SELECT * FROM medicines";

// Build conditions safely so multiple filters combine correctly
$conditions = [];
if ($filter === 'low_stock') {
  // low-stock defined as stock between 1 and 50 (inclusive)
  $conditions[] = "stock_quantity BETWEEN 1 AND 50";
}
if ($filter === 'expiring') {
  // include expired items (<= today) and items expiring within next 30 days
  $today = date('Y-m-d');
  $thirty = date('Y-m-d', strtotime('+30 days'));
  // parse expiration_date safely and compare using STR_TO_DATE to avoid errors on invalid values
  $conditions[] = "STR_TO_DATE(expiration_date, '%Y-%m-%d') IS NOT NULL AND STR_TO_DATE(expiration_date, '%Y-%m-%d') <= '$thirty'";
}
if ($keyword !== '') {
  $conditions[] = "(generic_name LIKE '%$keyword%' OR brand_name LIKE '%$keyword%')";
}

if (count($conditions) > 0) {
  $sql .= ' WHERE ' . implode(' AND ', $conditions);
}

// Log final SQL for debugging (check PHP error log)
error_log('[medicines.php] SQL: ' . $sql);

$result = mysqli_query($conn, $sql);
if (!$result) {
  die('Database query failed: ' . mysqli_error($conn));
}

?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Medicines Management - Pharmacy Inventory</title>
  <link rel="stylesheet" href="assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/css/fontawesome.min.css">
  <link rel="stylesheet" href="assets/css/dataTables.bootstrap5.min.css">
  <link rel="stylesheet" href="assets/css/buttons.bootstrap5.min.css">
  <link rel="stylesheet" href="assets/css/fixedHeader.bootstrap5.min.css">
  <style>
    .dt-buttons .btn { margin-right: 5px; }
    .table tbody tr.low-stock { background-color: rgba(255, 193, 7, 0.1) !important; }
    .text-expiring { color: #fd7e14 !important; }
    .text-expired { color: #dc3545 !important; font-weight:600; }
    .dataTables_wrapper .dataTables_paginate .page-item.active .page-link {
      background-color: var(--bs-primary);
      border-color: var(--bs-primary);
    }
    .btn-group-sm > .btn { padding: 0.25rem 0.5rem; }
    /* Side drawer styles */
    #drawerOverlay {
      position: fixed;
      inset: 0;
      background: rgba(0,0,0,0.35);
      opacity: 0;
      visibility: hidden;
      transition: opacity 200ms ease, visibility 200ms ease;
      z-index: 1038;
    }
    #drawerOverlay.open { opacity: 1; visibility: visible; }

    #sideDrawer {
      position: fixed;
      right: -360px;
      top: 0;
      height: 100vh;
      width: 320px;
      background: #fff;
      box-shadow: -8px 0 24px rgba(0,0,0,0.12);
      transition: right 260ms cubic-bezier(.2,.8,.2,1);
      z-index: 1039;
      padding: 1rem;
      display: flex;
      flex-direction: column;
    }
    #sideDrawer.open { right: 0; }
    #sideDrawer .drawer-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:1rem; }
    #sideDrawer .profile-avatar { width:56px; height:56px; border-radius:8px; background:#e9ecef; display:flex; align-items:center; justify-content:center; font-size:20px; }
    #sideDrawer .logout-btn { width:100%; }
    @media (max-width:576px){ #sideDrawer{ width:100%; } }
  </style>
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
            <a class="nav-link active px-3 rounded-pill" href="medicines.php">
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
        <h2 class="h3 mb-4">Medicines Management</h2>
        <form method="get" class="mb-4">
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-search"></i></span>
            <input type="text" class="form-control" name="q" placeholder="Search medicines..." value="<?= htmlspecialchars($keyword) ?>">
            <button type="submit" class="btn btn-primary">Search</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Add Medicine Form -->
    <div class="card shadow mb-4">
      <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-plus-circle"></i> Add New Medicine</h6>
      </div>
      <div class="card-body">
        <form method="post">
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label"><i class="fas fa-prescription-bottle-medical"></i> Generic Name</label>
              <input type="text" class="form-control" name="generic_name" placeholder="Enter generic name" required>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label"><i class="fas fa-trademark"></i> Brand Name</label>
              <input type="text" class="form-control" name="brand_name" placeholder="Enter brand name">
            </div>
          </div>

          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label"><i class="fas fa-tablets"></i> Dosage Form</label>
              <input type="text" class="form-control" name="dosage_form" placeholder="Enter dosage form">
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label"><i class="fas fa-weight"></i> Strength</label>
              <input type="text" class="form-control" name="strength" placeholder="Enter strength">
            </div>
          </div>

          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label"><i class="fas fa-calendar"></i> Expiration Date</label>
              <input type="date" class="form-control" name="expiration_date">
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label"><i class="fas fa-tag"></i> Unit Price</label>
              <input type="number" step="0.01" class="form-control" name="unit_price" placeholder="Enter price">
            </div>
          </div>

          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label"><i class="fas fa-boxes"></i> Stock Quantity</label>
              <input type="number" class="form-control" name="stock_quantity" placeholder="Enter stock quantity">
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label"><i class="fas fa-level-down-alt"></i> Reorder Level</label>
              <input type="number" class="form-control" name="reorder_level" placeholder="Enter reorder level">
            </div>
          </div>

          <div class="text-end">
            <button type="submit" name="add" class="btn btn-primary">
              <i class="fas fa-plus me-2"></i> Add Medicine
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Edit Medicine Form (hidden until edit clicked) -->
    <div id="editCard" class="card shadow mb-4" style="display:none;">
      <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-edit"></i> Edit Medicine</h6>
      </div>
      <div class="card-body">
        <form method="post" id="editForm">
          <input type="hidden" name="medicine_id" id="edit_id">
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Generic Name</label>
              <input type="text" class="form-control" name="generic_name" id="edit_generic" required>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Brand Name</label>
              <input type="text" class="form-control" name="brand_name" id="edit_brand">
            </div>
          </div>

          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Dosage Form</label>
              <input type="text" class="form-control" name="dosage_form" id="edit_form">
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Strength</label>
              <input type="text" class="form-control" name="strength" id="edit_strength">
            </div>
          </div>

          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Expiration Date</label>
              <input type="date" class="form-control" name="expiration_date" id="edit_expiration">
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Unit Price</label>
              <input type="number" step="0.01" class="form-control" name="unit_price" id="edit_price">
            </div>
          </div>

          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Stock Quantity</label>
              <input type="number" class="form-control" name="stock_quantity" id="edit_stock">
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Reorder Level</label>
              <input type="number" class="form-control" name="reorder_level" id="edit_reorder">
            </div>
          </div>

          <div class="text-end">
            <button type="submit" name="update" class="btn btn-success">
              <i class="fas fa-save me-2"></i> Save Changes
            </button>
            <button type="button" id="editCancel" class="btn btn-secondary">Cancel</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Medicines Table -->
    <div class="card shadow mb-4">
      <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-list"></i> Medicines List</h6>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table id="medicinesTable" class="table table-bordered table-hover">
            <thead class="table-light">
              <tr>
                <th class="text-center"><i class="fas fa-hashtag"></i> ID</th>
                <th><i class="fas fa-prescription-bottle-medical"></i> Generic Name</th>
                <th><i class="fas fa-trademark"></i> Brand Name</th>
                <th><i class="fas fa-pills"></i> Form</th>
                <th><i class="fas fa-weight"></i> Strength</th>
                <th><i class="fas fa-calendar"></i> Expiration</th>
                <th><i class="fas fa-tag"></i> Price</th>
                <th><i class="fas fa-boxes"></i> Stock</th>
                <th><i class="fas fa-level-down-alt"></i> Reorder</th>
                <th class="text-center"><i class="fas fa-cogs"></i> Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php while($row = mysqli_fetch_assoc($result)): 
                $stock_class = '';
                // Low stock threshold (units)
                $low_stock_threshold = 50;
                $qty = (int)$row['stock_quantity'];
                // mark low only when stock is between 1 and threshold (inclusive)
                if ($qty >= 1 && $qty <= $low_stock_threshold) {
                  $stock_class = 'low-stock';
                }

                $expiry_class = '';
                if (!empty($row['expiration_date'])) {
                  $today = new DateTime();
                  $today->setTime(0,0,0);
                  $expiry = new DateTime($row['expiration_date']);
                  $expiry->setTime(0,0,0);
                  if ($expiry <= $today) {
                    // expired (today or past)
                    $expiry_class = 'text-expired';
                  } else {
                    // expiring within 30 days
                    $interval = $today->diff($expiry);
                    if ($interval->days <= 30) {
                      $expiry_class = 'text-expiring';
                    }
                  }
                }
              ?>
              <tr class="<?= $stock_class ?>">
                <td class="text-center"><?= $row['medicine_id'] ?></td>
                <td><?= htmlspecialchars($row['generic_name']) ?></td>
                <td><?= htmlspecialchars($row['brand_name']) ?></td>
                <td><?= htmlspecialchars($row['dosage_form']) ?></td>
                <td><?= htmlspecialchars($row['strength']) ?></td>
                <td class="<?= $expiry_class ?>"><?= $row['expiration_date'] ?></td>
                <td data-order="<?= $row['unit_price'] ?>">$<?= number_format($row['unit_price'], 2) ?></td>
                <td data-order="<?= $row['stock_quantity'] ?>"><?= $row['stock_quantity'] ?></td>
                <td><?= $row['reorder_level'] ?></td>
                <td class="text-center">
                  <div class="btn-group btn-group-sm" role="group">
                    <a href="#" 
                       class="btn btn-primary btn-edit" title="Edit"
                       data-id="<?= $row['medicine_id'] ?>"
                       data-generic="<?= htmlspecialchars($row['generic_name'], ENT_QUOTES) ?>"
                       data-brand="<?= htmlspecialchars($row['brand_name'], ENT_QUOTES) ?>"
                       data-form="<?= htmlspecialchars($row['dosage_form'], ENT_QUOTES) ?>"
                       data-strength="<?= htmlspecialchars($row['strength'], ENT_QUOTES) ?>"
                       data-expiration="<?= $row['expiration_date'] ?>"
                       data-price="<?= $row['unit_price'] ?>"
                       data-stock="<?= $row['stock_quantity'] ?>"
                       data-reorder="<?= $row['reorder_level'] ?>">
                      <i class="fas fa-edit"></i>
                    </a>
                    <a href="?delete=<?= $row['medicine_id'] ?>" 
                       onclick="return confirm('Are you sure you want to delete this medicine?')" 
                       class="btn btn-danger" title="Delete">
                      <i class="fas fa-trash"></i>
                    </a>
                    <?php if ($qty >= 1 && $qty <= $low_stock_threshold): ?>
                      <button class="btn btn-sm btn-warning" title="Low stock">
                        <i class="fas fa-exclamation-triangle"></i>
                      </button>
                    <?php endif; ?>
                  </div>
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

    <!-- Side Drawer / Logout -->
    <div id="drawerOverlay"></div>
    <aside id="sideDrawer" role="dialog" aria-hidden="true">
      <div class="drawer-header">
        <div style="display:flex; gap:.75rem; align-items:center;">
          <div class="profile-avatar"><i class="fas fa-user"></i></div>
          <div>
            <div class="fw-bold"><?php echo isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Guest User'; ?></div>
            <small class="text-muted"><?php echo isset($_SESSION['full_name']) ? htmlspecialchars($_SESSION['full_name']) : ''; ?></small>
          </div>
        </div>
        <button id="drawerClose" class="btn btn-sm btn-light" aria-label="Close"><i class="fas fa-times"></i></button>
      </div>
      <div class="flex-grow-1">
        <p class="text-muted">Account actions</p>
        <div class="d-grid">
          <button id="logoutBtn" class="btn btn-danger logout-btn"><i class="fas fa-sign-out-alt me-2"></i> Log out</button>
        </div>
      </div>
      <div style="margin-top:1rem; font-size:12px; color:#6c757d;">Version 1.0 • MedCare</div>
    </aside>

  <!-- Scripts -->
  <script src="assets/js/jquery.min.js"></script>
  <script src="assets/js/bootstrap.bundle.min.js"></script>
  <script src="assets/js/jquery.dataTables.min.js"></script>
  <script src="assets/js/dataTables.bootstrap5.min.js"></script>
  <script src="assets/js/dataTables.buttons.min.js"></script>
  <script src="assets/js/buttons.bootstrap5.min.js"></script>
  <script src="assets/js/jszip.min.js"></script>
  <script src="assets/js/pdfmake.min.js"></script>
  <script src="assets/js/vfs_fonts.js"></script>
  <script src="assets/js/buttons.html5.min.js"></script>
  <script src="assets/js/buttons.print.min.js"></script>
  <script src="assets/js/buttons.colVis.min.js"></script>
  <script src="assets/js/dataTables.fixedHeader.min.js"></script>
  
  <script>
    $(document).ready(function() {
      var table = $('#medicinesTable').DataTable({
        pageLength: 10,
        dom: "<'row'<'col-sm-12 col-md-6'B><'col-sm-12 col-md-6'f>>" +
             "<'row'<'col-sm-12'tr>>" +
             "<'row align-items-center'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
        buttons: [
          {
            extend: 'collection',
            text: '<i class="fas fa-download me-1"></i> Export',
            className: 'btn-primary btn-sm',
            buttons: [
              {
                extend: 'excel',
                text: '<i class="fas fa-file-excel me-1"></i> Excel',
                className: 'btn-sm',
                exportOptions: { columns: ':not(:last-child)' }
              },
              {
                extend: 'pdf',
                text: '<i class="fas fa-file-pdf me-1"></i> PDF',
                className: 'btn-sm',
                exportOptions: { columns: ':not(:last-child)' }
              },
              {
                extend: 'print',
                text: '<i class="fas fa-print me-1"></i> Print',
                className: 'btn-sm',
                exportOptions: { columns: ':not(:last-child)' }
              }
            ]
          },
          {
            extend: 'colvis',
            text: '<i class="fas fa-columns me-1"></i> Columns',
            className: 'btn-primary btn-sm'
          }
        ],
        fixedHeader: {
          header: true,
          headerOffset: $('.navbar').height()
        },
        language: {
          search: "_INPUT_",
          searchPlaceholder: "Search medicines...",
          lengthMenu: "_MENU_ per page",
          info: "Showing _START_ to _END_ of _TOTAL_ medicines",
          paginate: {
            first: '<i class="fas fa-angle-double-left"></i>',
            previous: '<i class="fas fa-angle-left"></i>',
            next: '<i class="fas fa-angle-right"></i>',
            last: '<i class="fas fa-angle-double-right"></i>'
          }
        },
        columnDefs: [
          { orderable: false, targets: -1 },
          { className: "text-center", targets: [0, -1] }
        ],
        order: [[0, 'asc']]
      });

      // Move the search box to the existing search form
      $('#medicinesTable_filter').hide();
      $('.input-group input[name="q"]').on('keyup', function() {
        table.search(this.value).draw();
      });

      // Make the table header fixed on scroll
      $(window).scroll(function() {
        table.fixedHeader.adjust();
      });

      // Edit button behavior - populate and show edit form
      $(document).on('click', '.btn-edit', function(e){
        e.preventDefault();
        var btn = $(this);
        $('#edit_id').val(btn.data('id'));
        $('#edit_generic').val(btn.data('generic'));
        $('#edit_brand').val(btn.data('brand'));
        $('#edit_form').val(btn.data('form'));
        $('#edit_strength').val(btn.data('strength'));
        $('#edit_expiration').val(btn.data('expiration'));
        $('#edit_price').val(btn.data('price'));
        $('#edit_stock').val(btn.data('stock'));
        $('#edit_reorder').val(btn.data('reorder'));
        $('#editCard').slideDown();
        $('html, body').animate({ scrollTop: $('#editCard').offset().top - 80 }, 300);
      });

      $('#editCancel').on('click', function(){
        $('#editCard').slideUp();
      });

      // Side-drawer toggle for profile / logout
      function openDrawer(){
        $('#drawerOverlay').addClass('open');
        $('#sideDrawer').addClass('open');
      }
      function closeDrawer(){
        $('#drawerOverlay').removeClass('open');
        $('#sideDrawer').removeClass('open');
      }
      $('#profileToggle').on('click', function(e){
        e.preventDefault();
        openDrawer();
      });
      $('#drawerOverlay').on('click', function(){ closeDrawer(); });
      $(document).on('keydown', function(e){ if(e.key === 'Escape'){ closeDrawer(); } });

      // Logout behavior: send POST to logout.php to destroy session then redirect
      $('#logoutBtn').on('click', function(e){
        e.preventDefault();
        // use form POST to logout.php
        $('<form method="post" action="logout.php"></form>').appendTo('body').submit();
      });
    });
  </script>
</body>
</html>
