(function() {
  // Helper: Get lister type and badge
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

  // Populate departments based on campus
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

  // Load Top 25 data
  async function loadTop25() {
    const semesterId = document.getElementById('filterSemester').value;
    const campusId = document.getElementById('filterCampus').value;
    const deptId = document.getElementById('filterDepartment').value;
    const lister = document.getElementById('filterLister').value;

    const res = await fetch(apiPath('get_top25.php') + '?semester_id=' + semesterId +
      '&campus_id=' + campusId + '&department_id=' + deptId + '&lister=' + lister);
    const data = await res.json();

    // Top 3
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

    // 4-25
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

  // Event listeners
  document.getElementById('filterCampus').addEventListener('change', () => {
    loadDepartments();
    setTimeout(loadTop25, 200);
  });
  document.getElementById('filterDepartment').addEventListener('change', loadTop25);
  document.getElementById('filterSemester').addEventListener('change', loadTop25);
  document.getElementById('filterLister').addEventListener('change', loadTop25);

  // Initial load
  loadDepartments();
  loadTop25();
})();