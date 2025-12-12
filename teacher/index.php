<?php
require_once "../auth.php";
require_once "../config/role_check.php";
requireAdmin();
// Only allow teachers in this section
if ($_SESSION['role'] !== 'teacher') {
  header("Location: ../index.php");
  exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>LUMINA – Teacher Portal</title>

  <!-- Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

  <!-- Bootstrap & Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

  <!-- Custom CSS -->
  <link rel="stylesheet" href="css/index.css">
  <link rel="stylesheet" href="css/upload.css">
  <link rel="stylesheet" href="css/notifications.css">
  <link rel="stylesheet" href="css/dashboard.css">
  <link rel="stylesheet" href="css/profile.css">
</head>

<body class="lumina-teacher-portal">

  <!-- ===== HEADER (Fixed) ===== -->
  <nav class="navbar navbar-dark bg-maroon lumina-header fixed-top shadow-sm py-0">
    <div class="container-fluid d-flex align-items-center justify-content-between h-100 px-3">
      <div class="d-flex align-items-center h-100 flex-shrink-1">
        <button id="headerSidebarToggle" class="btn btn-toggle-inside d-lg-none me-2" type="button" aria-label="Open sidebar">
          <i class="bi bi-list"></i>
        </button>

        <!-- Logo Container -->
        <div class="logo-container">
          <img src="../admin/img/psu_logo.png" alt="PSU Logo" class="navbar-logo">
          <div class="logo-shine"></div>
        </div>

        <div class="brand-box ms-2">
          <span class="navbar-brand fw-semibold fs-6 mb-0 lh-1 text-truncate brand-text d-block">
            LUMINA
            <span class="brand-separator">•</span>
            <span class="brand-subtitle">Teacher Portal</span>
          </span>
          <small class="text-light fst-italic d-none d-sm-inline-block brand-tagline">
            Pampanga State University <span class="brand-dot">•</span> Excellence in Education
          </small>
        </div>
      </div>

      <div class="d-flex align-items-center text-white gap-3">
        <div id="headerClock" class="small fw-semibold clock-display">
          <i class="bi bi-clock-fill me-1 clock-icon"></i>
          <span class="clock-text"></span>
        </div>

        <a href="profile.php" class="text-white ajax-link icon-btn" title="Profile">
          <i class="bi bi-person-circle fs-5"></i>
        </a>

        <a href="../logout.php" class="text-white icon-btn" id="headerLogout" title="Logout">
          <i class="bi bi-box-arrow-right fs-5"></i>
        </a>
      </div>
    </div>
  </nav>

  <!-- ===== OVERLAY ===== -->
  <div id="sidebarOverlay" class="sidebar-overlay"></div>

  <!-- ===== SIDEBAR ===== -->
  <nav id="sidebarMenu" class="sidebar text-white pt-3">
    <div class="sidebar-toggle-box text-center mb-3">
      <button id="sidebarToggle" class="btn btn-toggle-inside rounded-circle" title="Toggle Sidebar">
        <i class="bi bi-chevron-left"></i>
      </button>
    </div>

    <ul class="nav flex-column" id="accordionSidebar">
      <li>
        <a href="dashboard.php" class="nav-link text-white d-flex align-items-center ajax-link" title="Dashboard">
          <span class="nav-icon-wrapper">
            <i class="bi bi-speedometer2"></i>
          </span>
          <span class="nav-text">Dashboard</span>
        </a>
      </li>

      <li>
        <a href="upload.php" class="nav-link text-white d-flex align-items-center ajax-link" title="Upload Grade File">
          <span class="nav-icon-wrapper">
            <i class="bi bi-upload"></i>
          </span>
          <span class="nav-text">Upload Grade File</span>
        </a>
      </li>

      <li>
        <a href="notifications.php" class="nav-link text-white d-flex align-items-center ajax-link" title="Notifications">
          <span class="nav-icon-wrapper">
            <i class="bi bi-bell"></i>
          </span>
          <span class="nav-text">Notifications</span>
        </a>
      </li>

      <li>
        <a href="profile.php" class="nav-link text-white d-flex align-items-center ajax-link" title="Profile">
          <span class="nav-icon-wrapper">
            <i class="bi bi-person"></i>
          </span>
          <span class="nav-text">Profile</span>
        </a>
      </li>

      <div class="sidebar-divider"></div>

      <li>
        <a href="../logout.php" class="nav-link text-white d-flex align-items-center logout-link" title="Logout">
          <span class="nav-icon-wrapper">
            <i class="bi bi-box-arrow-right"></i>
          </span>
          <span class="nav-text">Logout</span>
        </a>
      </li>
    </ul>
  </nav>

  <!-- ===== MAIN CONTENT AREA ===== -->
  <main class="main-content p-4" id="main-content">
    <div class="text-center py-5">
      <div class="spinner-border text-maroon" role="status"></div>
    </div>
  </main>

  <!-- ===== LIBRARIES ===== -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <!-- ===== COMMON SCRIPTS ===== -->
  <script src="../admin/script/ajax.js"></script>
  <script src="script/script.js"></script>
  <script src="script/upload.js"></script>
  <script src="script/notifications.js"></script>
  <script src="script/profile.js"></script>

  <script>
    // Header clock
    setInterval(() => {
      const el = document.querySelector('#headerClock .clock-text');
      if (el) el.textContent = new Date().toLocaleString('en-PH', {
        dateStyle: 'medium',
        timeStyle: 'short'
      });
    }, 1000);

    // Logout confirmation (all logout links)
    document.querySelectorAll('a[href="../logout.php"]').forEach(el => {
      el.addEventListener('click', e => {
        e.preventDefault();
        Swal.fire({
          title: 'Logout?',
          text: 'You will be signed out of the Teacher Portal.',
          icon: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#A50000',
          confirmButtonText: 'Yes, logout'
        }).then(result => {
          if (result.isConfirmed) {
            window.location.href = '../logout.php';
          }
        });
      });
    });

    // Toggle sidebar collapsed state icon
    document.getElementById('sidebarToggle')?.addEventListener('click', function() {
      const icon = this.querySelector('i');
      const sidebar = document.getElementById('sidebarMenu');
      const mainContent = document.querySelector('.main-content');
      
      if(sidebar.classList.contains('collapsed')) {
        icon.className = 'bi bi-chevron-left';
        mainContent.classList.remove('sidebar-collapsed');
      } else {
        icon.className = 'bi bi-chevron-right';
        mainContent.classList.add('sidebar-collapsed');
      }
    });

    // Initialize tooltips for collapsed sidebar
    function initTooltips() {
      const sidebar = document.getElementById('sidebarMenu');
      if(sidebar && sidebar.classList.contains('collapsed')) {
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('.sidebar.collapsed [title]'));
        tooltipTriggerList.map(function (tooltipTriggerEl) {
          return new bootstrap.Tooltip(tooltipTriggerEl, {
            placement: 'right',
            boundary: 'viewport'
          });
        });
      }
    }

    // Initialize on sidebar toggle
    document.getElementById('sidebarToggle')?.addEventListener('click', function() {
      setTimeout(initTooltips, 300);
    });
  </script>
  <script src="../js/session-timeout.js"></script>
</body>

</html>