// =============================================================
// LUMINA – Courses Page (Add / Edit / Delete + Campus & Dept Filters)
// =============================================================

// ==== FILTERS =================================================
document.addEventListener('change', async (e) => {
  const rows = document.querySelectorAll('#courseBody tr');
  const campusSelect = document.getElementById('campusFilter');
  const deptSelect = document.getElementById('departmentFilter');
  const campusID = campusSelect?.value || 'all';

  /* ---- Filter by Campus ---- */
  if (e.target.id === 'campusFilter') {
    const selectedCampus = campusID;

    // Update Department dropdown for selected campus
    const res = await fetch(`../api/academics/get_academics.php?load=departments&campus=${selectedCampus}`);
    const departments = await res.json();
    deptSelect.innerHTML = '<option value="all">All Departments</option>';
    departments.forEach(d => {
      deptSelect.innerHTML += `<option value="${d.id}">${d.name}</option>`;
    });

    // Filter visible rows by campus (department handled later)
    rows.forEach(row => {
      const rowCampus = row.dataset.campus;
      row.style.display = selectedCampus === 'all' || selectedCampus === rowCampus ? '' : 'none';
    });
  }

  /* ---- Filter by Department ---- */
  if (e.target.id === 'departmentFilter') {
    const deptID = deptSelect.value;
    const selectedCampus = campusID;  // still the current selected campus

    rows.forEach(row => {
      const rowCampus = row.dataset.campus;
      const rowDept = row.dataset.department;

      // show if campus matches and (department matches or "All Departments")
      const campusMatch = selectedCampus === 'all' || selectedCampus === rowCampus;
      const deptMatch = deptID === 'all' || deptID === rowDept;
      row.style.display = campusMatch && deptMatch ? '' : 'none';
    });
  }
});

// ==== BUTTONS =================================================
document.addEventListener('click', async (e) => {

  /* ---- ADD COURSE ---- */
  if (e.target.closest('#addCourseBtn')) {

    const campusID = document.getElementById('campusFilter')?.value || 'all';
    const res = await fetch(`../api/academics/get_academics.php?load=departments&campus=${campusID}`);
    const depts = await res.json();
    const options = depts.map(d => `<option value="${d.id}">${d.name}</option>`).join('') || '<option value="">No departments available</option>';

    const { value: form } = await Swal.fire({
      title: 'Add Course',
      html: `
        <input id="cCode" class="swal2-input" placeholder="Course code">
        <input id="cName" class="swal2-input" placeholder="Course name">
        <select id="cDept" class="swal2-select">${options}</select>
      `,
      focusConfirm: false,
      showCancelButton: true,
      confirmButtonText: 'Add',
      confirmButtonColor: '#A50000',
      preConfirm: () => ({
        code: document.getElementById('cCode').value.trim(),
        name: document.getElementById('cName').value.trim(),
        dept: document.getElementById('cDept').value
      })
    });

    if (form && form.dept) {
      fetch('../api/academics/course_crud.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
          action: 'add',
          course_code: form.code,
          course_name: form.name,
          department_id: form.dept
        })
      })
        .then(r => r.text())
        .then(msg => {
          Swal.fire('Added!', msg, 'success');
          reloadCourses();
        });
    }
  }

  /* ---- EDIT COURSE ---- */
  if (e.target.closest('.editCourseBtn')) {
    const btn = e.target.closest('.editCourseBtn');
    const id = btn.dataset.id;
    const code = btn.dataset.code;
    const name = btn.dataset.name;
    const campusID = document.getElementById('campusFilter')?.value || 'all';

    // Get dept list filtered by current campus
    const res = await fetch(`../api/academics/get_academics.php?load=departments&campus=${campusID}`);
    const depts = await res.json();
    const options = depts
      .map(d =>
        `<option value="${d.id}" ${+btn.dataset.dept === d.id ? 'selected' : ''}>${d.name}</option>`
      )
      .join('') || '<option value="">No departments available</option>';

    const { value: form } = await Swal.fire({
      title: 'Edit Course',
      html: `
        <input id="cCode" class="swal2-input" value="${code}" placeholder="Course code">
        <input id="cName" class="swal2-input" value="${name}" placeholder="Course name">
        <select id="cDept" class="swal2-select">${options}</select>
      `,
      focusConfirm: false,
      showCancelButton: true,
      confirmButtonText: 'Update',
      confirmButtonColor: '#A50000',
      preConfirm: () => ({
        code: document.getElementById('cCode').value.trim(),
        name: document.getElementById('cName').value.trim(),
        dept: document.getElementById('cDept').value
      })
    });

    if (form && form.dept) {
      fetch('../api/academics/course_crud.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
          action: 'edit',
          course_id: id,
          course_code: form.code,
          course_name: form.name,
          department_id: form.dept
        })
      })
        .then(r => r.text())
        .then(msg => {
          Swal.fire('Updated!', msg, 'success');
          reloadCourses();
        });
    }
  }

  /* ---- DELETE COURSE ---- */
  if (e.target.closest('.deleteCourseBtn')) {
    const id = e.target.closest('.deleteCourseBtn').dataset.id;
    const confirm = await Swal.fire({
      title: 'Delete this course?',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Yes, delete',
      confirmButtonColor: '#A50000'
    });

    if (confirm.isConfirmed) {
      fetch('../api/academics/course_delete.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ course_id: id })
      })
        .then(r => r.text())
        .then(msg => {
          Swal.fire('Deleted!', msg, 'success');
          reloadCourses();
        });
    }
  }
});

// ==== RELOAD FUNCTION =========================================
function reloadCourses() {
  const main = document.getElementById('main-content');
  main.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-maroon"></div></div>';
  fetch('academics/courses.php')
    .then(r => r.text())
    .then(html => (main.innerHTML = html));
}