<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>LUMINA – Top 25 Achievers</title>
  <!-- Bootstrap & Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet" />
  <!-- Top 25 CSS -->
  <link rel="stylesheet" href="../css/top25.css" />
  <style>
    body { background: #f7f7f7; }
  </style>
</head>
<body>
<!-- LUMINA Public Header -->
<header class="lumina-header py-3 px-2 mb-4">
  <div class="container-fluid d-flex flex-wrap align-items-center justify-content-between">
    <div class="d-flex align-items-center gap-3">
      <img src="../../Landing Page/assets/img/lumina_logo.png" alt="Lumina Logo" class="header-logo" />
      <div>
        <span class="fs-1 fw-bold text-maroon" style="letter-spacing:0.04em;">LUMINA</span><br>
        <span class="fs-5 fw-semibold text-maroon" style="letter-spacing:0.01em;">Top 25 Academic Achievers</span><br>
        <span class="text-secondary small" style="margin-top:-0.2em;">Pampanga State University</span>
      </div>
    </div>
    <div class="d-flex align-items-center gap-3">
      <img src="../../Landing Page/assets/img/psu_logo.png" alt="PSU Logo" class="header-partner-logo" />
      <img src="../../Landing Page/assets/img/bagong_logo.png" alt="Bagong Pilipinas Logo" class="header-partner-logo" />
    </div>
  </div>
</header>


<?php
require_once "../../config/db.php";
$semesters = $conn->query("SELECT semester_id, semester_name FROM semesters ORDER BY semester_id DESC")->fetchAll(PDO::FETCH_ASSOC);
$campuses = $conn->query("SELECT campus_id, campus_name FROM campuses ORDER BY campus_name")->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="standalone-top25">
  <div class="top25-filters row g-2 mb-4">
    <div class="col-12 col-md-3">
      <label class="form-label fw-semibold text-maroon small mb-1">Semester</label>
      <select id="filterSemester" class="form-select form-select-sm">
        <?php foreach ($semesters as $s): ?>
          <option value="<?= $s['semester_id'] ?>"><?= htmlspecialchars($s['semester_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-12 col-md-3">
      <label class="form-label fw-semibold text-maroon small mb-1">Campus</label>
      <select id="filterCampus" class="form-select form-select-sm">
        <option value="">All Campuses</option>
        <?php foreach ($campuses as $c): ?>
          <option value="<?= $c['campus_id'] ?>"><?= htmlspecialchars($c['campus_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-12 col-md-3">
      <label class="form-label fw-semibold text-maroon small mb-1">Department</label>
      <select id="filterDepartment" class="form-select form-select-sm">
        <option value="">All Departments</option>
      </select>
    </div>
    <div class="col-12 col-md-3">
      <label class="form-label fw-semibold text-maroon small mb-1">Lister Type</label>
      <select id="filterLister" class="form-select form-select-sm">
        <option value="">All</option>
        <option value="president">President's Lister</option>
        <option value="dean">Dean's Lister</option>
      </select>
    </div>
  </div>

  <!-- Top 3 Diamond Layout -->
  <div class="top25-diamond row justify-content-center align-items-end mb-4">
    <div class="col-4 col-md-3 text-center top25-card top25-2nd">
      <div class="top25-rank">2</div>
      <div class="top25-img-wrap"><img id="top2-img" src="" alt="2nd" class="top25-img"></div>
      <div class="top25-name" id="top2-name"></div>
      <div class="top25-gwa" id="top2-gwa"></div>
      <div class="top25-course" id="top2-course"></div>
      <div class="top25-badge" id="top2-badge"></div>
    </div>
    <div class="col-4 col-md-3 text-center top25-card top25-1st">
      <div class="top25-rank gold">1</div>
      <div class="top25-img-wrap"><img id="top1-img" src="" alt="1st" class="top25-img"></div>
      <div class="top25-name" id="top1-name"></div>
      <div class="top25-gwa" id="top1-gwa"></div>
      <div class="top25-course" id="top1-course"></div>
      <div class="top25-badge" id="top1-badge"></div>
    </div>
    <div class="col-4 col-md-3 text-center top25-card top25-3rd">
      <div class="top25-rank">3</div>
      <div class="top25-img-wrap"><img id="top3-img" src="" alt="3rd" class="top25-img"></div>
      <div class="top25-name" id="top3-name"></div>
      <div class="top25-gwa" id="top3-gwa"></div>
      <div class="top25-course" id="top3-course"></div>
      <div class="top25-badge" id="top3-badge"></div>
    </div>
  </div>

  <!-- Top 4-25 Table -->
  <div class="table-responsive">
    <table class="table table-hover align-middle top25-table">
      <thead class="table-maroon text-white">
        <tr>
          <th>#</th>
          <th>Photo</th>
          <th>Name</th>
          <th>GWA</th>
          <th>Course</th>
          <th>Lister</th>
        </tr>
      </thead>
      <tbody id="top25-list">
        <!-- Filled by JS -->
      </tbody>
    </table>
  </div>
</div>





<!-- LUMINA Public Footer -->
<footer class="lumina-footer mt-5 py-3">
  <div class="container text-center">
    <span class="text-secondary small">
      &copy; <?= date('Y') ?> Pampanga State University &bull; LUMINA Achiever System
    </span>
  </div>
</footer>







<!-- SweetAlert2 (for popups, if used in JS) -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<!-- Top 25 JS (universal path handling) -->
<script>
(function() {
  function getListerType(gwa) {
    if (gwa <= 1.25) return { type: "President's Lister", badge: '<span class="badge badge-president">President\'s Lister</span>' };
    if (gwa <= 1.75) return { type: "Dean's Lister", badge: '<span class="badge badge-dean">Dean\'s Lister</span>' };
    return { type: "", badge: "" };
  }
  function apiPath(rel) {
    let base = '/Lumina/api/';
    if (window.location.pathname.includes('/admin/')) base = '../../api/';
    if (window.location.pathname.includes('/Landing Page/')) base = '/Lumina/api/';
    return base + rel;
  }
  async function loadDepartments() {
    const campusId = document.getElementById('filterCampus').value;
    const deptSel = document.getElementById('filterDepartment');
    deptSel.innerHTML = '<option value="">All Departments</option>';
    if (!campusId) return;
    const res = await fetch(apiPath('get_academics.php'));
    const data = await res.json();
    const campus = data.find(c => c.campus_id === campusId);
    if (campus) {
      campus.departments.forEach(d => {
        deptSel.add(new Option(d.department_name, d.department_id));
      });
    }
  }
  async function loadTop25() {
    const semesterId = document.getElementById('filterSemester').value;
    const campusId = document.getElementById('filterCampus').value;
    const deptId = document.getElementById('filterDepartment').value;
    const lister = document.getElementById('filterLister').value;
    const res = await fetch(apiPath('get_top25.php') + '?semester_id=' + semesterId +
      '&campus_id=' + campusId + '&department_id=' + deptId + '&lister=' + lister);
    const data = await res.json();
    for (let i = 1; i <= 3; i++) {
      const elImg = document.getElementById(`top${i}-img`);
      const elName = document.getElementById(`top${i}-name`);
      const elGwa = document.getElementById(`top${i}-gwa`);
      const elCourse = document.getElementById(`top${i}-course`);
      const elBadge = document.getElementById(`top${i}-badge`);
      if (data[i - 1]) {
        elImg.src = data[i - 1].user_id
          ? apiPath('file_blob.php') + '?type=profile&id=' + data[i - 1].user_id
          : '../img/default_user.png';
        elName.textContent = data[i - 1].name;
        elGwa.textContent = 'GWA: ' + data[i - 1].gwa;
        elCourse.textContent = data[i - 1].course;
        elBadge.innerHTML = getListerType(data[i - 1].gwa).badge;
      } else {
        elImg.src = '../img/default_user.png';
        elName.textContent = '';
        elGwa.textContent = '';
        elCourse.textContent = '';
        elBadge.innerHTML = '';
      }
    }
    const tbody = document.getElementById('top25-list');
    tbody.innerHTML = '';
    data.slice(3).forEach((row, idx) => {
      const lister = getListerType(row.gwa);
      tbody.innerHTML += `
        <tr>
          <td>${idx + 4}</td>
          <td><img src="${row.user_id ? apiPath('file_blob.php') + '?type=profile&id=' + row.user_id : '../img/default_user.png'}" alt="Photo"></td>
          <td>${row.name}</td>
          <td>${row.gwa}</td>
          <td>${row.course}</td>
          <td>${lister.badge}</td>
        </tr>
      `;
    });
  }
  document.getElementById('filterCampus').addEventListener('change', () => {
    loadDepartments();
    setTimeout(loadTop25, 200);
  });
  document.getElementById('filterDepartment').addEventListener('change', loadTop25);
  document.getElementById('filterSemester').addEventListener('change', loadTop25);
  document.getElementById('filterLister').addEventListener('change', loadTop25);
  loadDepartments();
  loadTop25();
})();
</script>
</body>
</html>