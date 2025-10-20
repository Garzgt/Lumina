<?php
require_once "../auth.php";
// Only allow students in this section
if ($_SESSION['role'] !== 'student') {
  header("Location: ../index.php");
  exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>LUMINA – Student Portal</title>

  <!-- Bootstrap & Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js" defer></script>

  <!-- Custom CSS -->
  <link rel="stylesheet" href="../student/css/index.css">
  <link rel="stylesheet" href="../student/css/dashboard.css">
  <link rel="stylesheet" href="../student/css/submission.css">
  <link rel="stylesheet" href="../student/css/achievers.css">
  <link rel="stylesheet" href="../student/css/profile.css">
    <link rel="stylesheet" href="../student/css/notifications.css">
        <link rel="stylesheet" href="../student/css/help.css">

  <style>
    .navbar::after{
      content:'';
      position:absolute;right:0;bottom:0;width:260px;height:60px;
      background:url('../admin/img/header_bg.png') right/contain no-repeat;
      opacity:.15;pointer-events:none;
    }
  </style>
</head>

<body>

<!-- ===== HEADER ===== -->
<nav class="navbar navbar-dark bg-maroon fixed-top shadow-sm py-0" style="height:60px;">
  <div class="container-fluid d-flex align-items-center justify-content-between h-100 px-3">
    <div class="d-flex align-items-center">
      <button id="headerSidebarToggle" class="btn btn-toggle-inside d-lg-none me-2" type="button">
        <i class="bi bi-list"></i>
      </button>
      <img src="../admin/img/psu_logo.png" alt="PSU Logo" class="navbar-logo me-2">
      <div class="brand-box">
        <span class="navbar-brand fw-semibold fs-6 mb-0 lh-1">LUMINA – Student</span><br>
        <small class="text-light fst-italic d-none d-sm-inline-block">
          Pampanga State University • Quality – Service – Excellence
        </small>
      </div>
    </div>

    <div class="d-flex align-items-center text-white gap-3">
      <div id="headerClock" class="small fw-semibold"></div>
      <a href="profile.php" class="text-white ajax-link" title="Profile"><i class="bi bi-person-circle fs-5"></i></a>
      <a href="../logout.php" class="text-white" id="headerLogout" title="Logout"><i class="bi bi-box-arrow-right fs-5"></i></a>
    </div>
  </div>
</nav>

<!-- ===== OVERLAY ===== -->
<div id="sidebarOverlay" class="sidebar-overlay"></div>

<!-- ===== SIDEBAR ===== -->
<nav id="sidebarMenu" class="sidebar text-white pt-3">
  <div class="sidebar-toggle-box text-center mb-3">
    <button id="sidebarToggle" class="btn btn-toggle-inside rounded-circle"><i class="bi bi-list"></i></button>
  </div>

  <ul class="nav flex-column" id="accordionSidebar">
    <li><a href="dashboard.php" class="nav-link text-white d-flex align-items-center ajax-link">
        <i class="bi bi-speedometer2 me-2"></i><span>Dashboard</span></a></li>

    <li><a href="submission.php" class="nav-link text-white d-flex align-items-center ajax-link">
        <i class="bi bi-upload me-2"></i><span>Submission</span></a></li>

   <li><a href="../admin/rankings/top25.php" target="_blank" class="nav-link text-white"><i class="bi bi-star me-2"></i>Top 25</a></li>



    <li><a href="notifications.php" class="nav-link text-white d-flex align-items-center ajax-link">
        <i class="bi bi-bell me-2"></i><span>Notifications</span></a></li>

    <li><a href="profile.php" class="nav-link text-white d-flex align-items-center ajax-link">
        <i class="bi bi-person me-2"></i><span>Profile</span></a></li>

    <li><a href="help.php" class="nav-link text-white d-flex align-items-center ajax-link">
        <i class="bi bi-question-circle me-2"></i><span>Help</span></a></li>

    <hr class="text-white opacity-50">
    <li><a href="../logout.php" class="nav-link text-white d-flex align-items-center">
        <i class="bi bi-box-arrow-right me-2"></i><span>Logout</span></a></li>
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

<!-- ===== COMMON SCRIPTs ===== -->
<script src="../admin/script/ajax.js"></script> <!-- same loader works perfectly -->
<script src="../student/script/script.js"></script>
<script src="../student/script/dashboard.js"></script>
<script src="../student/script/submission.js"></script>
<script src="../student/script/achievers.js"></script>
<script src="../student/script/profile.js"></script>
<script src="../student/script/notifications.js"></script>
<script src="../student/script/help.js"></script>


<script>
// Header clock + logout confirm
setInterval(() => {
  const el = document.getElementById('headerClock');
  if (el) el.textContent = new Date().toLocaleString('en-PH',{dateStyle:'medium',timeStyle:'short'});
}, 1000);

document.getElementById('headerLogout')?.addEventListener('click', e=>{
  e.preventDefault();
  Swal.fire({
    title:'Logout?',
    text:'You will be signed out of the Student Portal.',
    icon:'warning',
    showCancelButton:true,
    confirmButtonColor:'#A50000',
    confirmButtonText:'Yes, logout'
  }).then(r=>{ if(r.isConfirmed) window.location='../logout.php';});
});
</script>
<script>
/* ==========================================================
   Student Logout Confirmation (same style as Admin)
   ========================================================== */
document.querySelectorAll('a[href="../logout.php"]').forEach(el => {
  el.addEventListener('click', e => {
    e.preventDefault();
    Swal.fire({
      title: 'Logout?',
      text: 'You will be signed out of the Student Portal.',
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
</script>
</body>
</html>