<?php
require_once "../auth.php";
// Ensure only the admin can access
if ($_SESSION['role'] !== 'admin') {
  header("Location: ../index.php");
  exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>LUMINA – Admin Panel</title>

  <style>
    .navbar::after {
      content: '';
      position: absolute;
      right: 0;
      bottom: 0;
      width: 260px;
      height: 60px;
      background: url('img/header_bg.png') right/contain no-repeat;
      opacity: .15;

      pointer-events: none;
    }
  </style>
  <!-- ===== Frameworks & Libraries ===== -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet" />

  <!-- Chart.js can stay deferred -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js" defer></script>

  <!-- ===== Custom Styles ===== -->
  <link rel="stylesheet" href="../admin/css/index.css" />
  <link rel="stylesheet" href="../admin/css/dashboard.css" />
  <link rel="stylesheet" href="../admin/css/campuses.css" />
  <link rel="stylesheet" href="../admin/css/departments.css" />
  <link rel="stylesheet" href="../admin/css/courses.css" />
  <link rel="stylesheet" href="../admin/css/students.css" />
  <link rel="stylesheet" href="../admin/css/teachers.css" />
  <link rel="stylesheet" href="../admin/css/add_teacher.css" />
  <link rel="stylesheet" href="../admin/css/semesters.css" />
  <link rel="stylesheet" href="../admin/css/notifications.css" />
  <link rel="stylesheet" href="../admin/css/reports.css" />
  <link rel="stylesheet" href="../admin/css/settings.css" />
  <link rel="stylesheet" href="../admin/css/pending.css" />
  <link rel="stylesheet" href="../admin/css/generate.css" />
  <link rel="stylesheet" href="../admin/css/verified.css" />
  <link rel="stylesheet" href="../admin/css/top25.css" />
  <link rel="stylesheet" href="../admin/css/sweetalert-custom.css" />





  <!-- ===== Bootstrap JS first (needed for Collapse / Tooltips) ===== -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>



</head>

<body>

  <!-- ===== HEADER (Maroon) ===== -->
  <nav class="navbar navbar-dark bg-maroon fixed-top shadow-sm py-0" style="height:60px;">
    <div class="container-fluid d-flex align-items-center justify-content-between h-100 px-3">
      <!-- Left: Hamburger + Logo + Title -->
      <div class="d-flex align-items-center h-100 flex-shrink-1">
        <button id="headerSidebarToggle" class="btn btn-toggle-inside d-lg-none me-2" type="button" aria-label="Open sidebar">
          <i class="bi bi-list"></i>
        </button>

        <!-- Logo -->
        <img src="img/psu_logo.png" alt="PSU Logo" class="navbar-logo me-2" />

        <div class="brand-box ms-2">
          <span class="navbar-brand fw-semibold fs-6 mb-0 lh-1 text-truncate brand-text d-block">
            LUMINA – PSU_Admin

          </span>
          <small class="text-light fst-italic d-none d-sm-inline-block brand-tagline">
            Pampanga State University • Quality – Service – Excellence
          </small>
        </div>
      </div>

      <div class="d-flex align-items-center text-white gap-3">
        <div id="headerClock" class="small fw-semibold"></div>

        <!-- Settings -->
        <a href="settings.php" class="text-white ajax-link" title="Settings">
          <i class="bi bi-gear-fill fs-5"></i>
        </a>

        <a href="../logout.php" class="text-white" id="headerLogout" title="Logout">
          <i class="bi bi-box-arrow-right fs-5"></i>
        </a>

        <script>
          document.getElementById('headerLogout')?.addEventListener('click', e => {
            e.preventDefault();
            Swal.fire({
              title: 'Logout?',
              text: 'You will be signed out of the Admin Panel.',
              icon: 'warning',
              showCancelButton: true,
              confirmButtonColor: '#A50000',
              confirmButtonText: 'Yes, logout'
            }).then(r => {
              if (r.isConfirmed) window.location.href = '../logout.php';
            });
          });
        </script>
      </div>

      <script>
        setInterval(() => {
          const el = document.getElementById('headerClock');
          el.textContent = new Date().toLocaleString('en-PH', {
            dateStyle: 'medium',
            timeStyle: 'short'
          });
        }, 1000);
      </script>

  </nav>

  <!-- ===== OVERLAY (Mobile) ===== -->
  <div id="sidebarOverlay" class="sidebar-overlay"></div>

  <!-- ===== SIDEBAR ===== -->
  <nav id="sidebarMenu" class="sidebar text-white pt-3">
    <div class="sidebar-toggle-box text-center mb-3">
      <button id="sidebarToggle" class="btn btn-toggle-inside rounded-circle">
        <i class="bi bi-list"></i>
      </button>
    </div>

    <ul class="nav flex-column" id="accordionSidebar">
      <!-- Dashboard -->
      <li class="nav-item">
        <a class="nav-link text-white d-flex align-items-center ajax-link" href="dashboard.php" title="Dashboard">
          <i class="bi bi-speedometer2 me-2"></i><span>Dashboard</span>
        </a>
      </li>

      <!-- Academics -->
      <li class="nav-item">
        <a class="nav-link dropdown-toggle text-white d-flex align-items-center"
          data-bs-toggle="collapse" href="#acadDropdown" role="button"
          aria-expanded="false" aria-controls="acadDropdown" title="Academics">
          <i class="bi bi-mortarboard me-2"></i><span>Academics</span>
        </a>
        <div class="collapse" id="acadDropdown" data-bs-parent="#accordionSidebar">
          <ul class="list-unstyled ms-4">
            <li><a href="academics/campuses.php" class="nav-link text-white ajax-link"><i class="bi bi-building me-2"></i>Campuses</a></li>
            <li><a href="academics/departments.php" class="nav-link text-white ajax-link"><i class="bi bi-diagram-3 me-2"></i>Departments</a></li>
            <li><a href="academics/courses.php" class="nav-link text-white ajax-link"><i class="bi bi-journal-bookmark me-2"></i>Courses</a></li>
          </ul>
        </div>
      </li>

      <!-- Submissions -->
      <li class="nav-item">
        <a class="nav-link dropdown-toggle text-white d-flex align-items-center"
          data-bs-toggle="collapse" href="#subsDropdown" role="button"
          aria-expanded="false" aria-controls="subsDropdown" title="Submissions">
          <i class="bi bi-upload me-2"></i><span>Submissions</span>
        </a>
        <div class="collapse" id="subsDropdown" data-bs-parent="#accordionSidebar">
          <ul class="list-unstyled ms-4">
            <li><a href="submissions/pending.php" class="nav-link text-white ajax-link"><i class="bi bi-hourglass-split me-2"></i>Pending Approvals</a></li>
            <li><a href="submissions/verified.php" class="nav-link text-white ajax-link"><i class="bi bi-check2-square me-2"></i>Verified Achievers</a></li>
          </ul>
        </div>
      </li>

      <!-- Rankings -->
      <li class="nav-item">
        <a class="nav-link dropdown-toggle text-white d-flex align-items-center"
          data-bs-toggle="collapse" href="#rankDropdown" role="button"
          aria-expanded="false" aria-controls="rankDropdown" title="Rankings">
          <i class="bi bi-trophy me-2"></i><span>Rankings</span>
        </a>
        <div class="collapse" id="rankDropdown" data-bs-parent="#accordionSidebar">
          <ul class="list-unstyled ms-4">
            <li><a href="rankings/generate.php" class="nav-link text-white ajax-link"><i class="bi bi-sort-numeric-down me-2"></i>Generate</a></li>
            <li><a href="../admin/rankings/top25.php" target="_blank" class="nav-link text-white"><i class="bi bi-star me-2"></i>Top 25</a></li>
          </ul>
        </div>
      </li>

      <!-- Users -->
      <li class="nav-item">
        <a class="nav-link dropdown-toggle text-white d-flex align-items-center"
          data-bs-toggle="collapse" href="#userDropdown" role="button"
          aria-expanded="false" aria-controls="userDropdown" title="Users">
          <i class="bi bi-people me-2"></i><span>Users</span>
        </a>
        <div class="collapse" id="userDropdown" data-bs-parent="#accordionSidebar">
          <ul class="list-unstyled ms-4">
            <li><a href="users/students.php" class="nav-link text-white ajax-link"><i class="bi bi-person-badge me-2"></i>Students</a></li>
            <li><a href="users/teachers.php" class="nav-link text-white ajax-link"><i class="bi bi-person-workspace me-2"></i>Teachers</a></li>
            <li><a href="users/add_teacher.php" class="nav-link text-white ajax-link"><i class="bi bi-person-plus me-2"></i>Add Teacher</a></li>
          </ul>
        </div>
      </li>

      <hr class="text-white opacity-50" />

      <!-- Other Single Links -->
      <li><a href="semesters.php" class="nav-link text-white d-flex align-items-center ajax-link"><i class="bi bi-calendar3 me-2"></i><span>Semesters</span></a></li>
      <li><a href="notifications.php" class="nav-link text-white d-flex align-items-center ajax-link"><i class="bi bi-megaphone me-2"></i><span>Notifications</span></a></li>
      <li><a href="reports.php" class="nav-link text-white d-flex align-items-center ajax-link"><i class="bi bi-file-earmark-text me-2"></i><span>Reports</span></a></li>
      <li><a href="settings.php" class="nav-link text-white d-flex align-items-center ajax-link"><i class="bi bi-gear me-2"></i><span>Settings</span></a></li>
      <!-- Logout -->
      <li class="mt-2">
        <a href="../logout.php" class="nav-link text-white d-flex align-items-center">
          <i class="bi bi-box-arrow-right me-2"></i><span>Logout</span>
        </a>
      </li>
    </ul>
  </nav>

  <!-- ===== MAIN CONTENT ===== -->
  <main class="main-content p-4" id="main-content">
    <div class="text-center py-5">
      <div class="spinner-border text-maroon" role="status"></div>
    </div>
  </main>

  <!-- ===== Bootstrap ===== -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

  <!-- ===== SweetAlert2 (needed for Swal.fire) ===== -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <script src="../admin/script/script.js"></script>
  <script src="../admin/script/ajax.js"></script>
  <script src="../admin/script/dashboard.js"></script>
  <script src="../admin/script/campuses.js"></script>
  <script src="../admin/script/departments.js"></script>
  <script src="../admin/script/courses.js"></script>
  <script src="../admin/script/students.js"></script>
  <script src="../admin/script/teachers.js"></script>
  <script src="../admin/script/add_teacher.js"></script>
  <script src="../admin/script/semesters.js"></script>
  <script src="../admin/script/notifications.js"></script>
  <script src="../admin/script/reports.js"></script>
  <script src="../admin/script/settings.js"></script>
  <script src="../admin/script/pending.js"></script>
  <script src="../admin/script/verified.js"></script>
  <script src="../admin/script/generate.js"></script>
  <script src="../admin/script/top25.js"></script>



  <script>
    // ‑‑ Confirm Logout (top icon and sidebar)
    document.querySelectorAll('a[href="../logout.php"]').forEach(el => {
      el.addEventListener('click', e => {
        e.preventDefault();
        Swal.fire({
          title: 'Logout?',
          text: 'You will be signed out of the Admin Panel.',
          icon: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#A50000',
          confirmButtonText: 'Yes, logout'
        }).then(r => {
          if (r.isConfirmed) window.location.href = '../logout.php';
        });
      });
    });

    // keep clock ticking
    setInterval(() => {
      const el = document.getElementById('headerClock');
      if (el) el.textContent = new Date().toLocaleString('en-PH', {
        dateStyle: 'medium',
        timeStyle: 'short'
      });
    }, 1000);
  </script>

</body>

</html>