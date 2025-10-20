/* ==========================================================
   LUMINA – Admin Verified Achievers Filters & View (AJAX aware)
   ========================================================== */

document.addEventListener('content-loaded', async e => {
  if (!e.detail || !e.detail.includes('submissions/verified.php')) return;

  const campusSel = document.getElementById('filterCampus');
  const deptSel   = document.getElementById('filterDepartment');
  const courseSel = document.getElementById('filterCourse');
  const rows      = document.querySelectorAll('#verifiedTable tbody tr');
  if (!campusSel || !deptSel || !courseSel) return;

  // ---------- Load academic structure ----------
  try {
    const res  = await fetch('../api/get_academics.php');
    if (!res.ok) throw new Error(res.statusText);
    const data = await res.json();

    // Populate Campuses
    data.forEach(c => campusSel.add(new Option(c.campus_name, c.campus_id)));

    // Campus → Departments
    campusSel.addEventListener('change', () => {
      const campus = data.find(c => c.campus_id === campusSel.value);
      deptSel.innerHTML   = '<option value="">All Departments</option>';
      courseSel.innerHTML = '<option value="">All Courses</option>';
      if (campus) {
        campus.departments.forEach(d =>
          deptSel.add(new Option(d.department_name, d.department_id))
        );
      }
      filterTable();
    });

    // Department → Courses
    deptSel.addEventListener('change', () => {
      const campus = data.find(c => c.campus_id === campusSel.value);
      const dept   = campus?.departments.find(d => d.department_id === deptSel.value);
      courseSel.innerHTML = '<option value="">All Courses</option>';
      if (dept) {
        dept.courses.forEach(k =>
          courseSel.add(new Option(`${k.course_code} – ${k.course_name}`, k.course_id))
        );
      }
      filterTable();
    });

    courseSel.addEventListener('change', filterTable);

  } catch (err) {
    console.error('Cannot load academic data:', err);
  }

  // ---------- Filter Table ----------
  function filterTable() {
    const campusId = campusSel.value;
    const deptId   = deptSel.value;
    const courseId = courseSel.value;

    rows.forEach(r => {
      const show =
        (!campusId || r.dataset.campusId === campusId) &&
        (!deptId   || r.dataset.deptId   === deptId) &&
        (!courseId || r.dataset.courseId === courseId);
      r.style.display = show ? '' : 'none';
    });
  }

  // ---------- View Details Modal ----------
  const modalEl   = document.getElementById('viewModal');
  const modalBody = document.getElementById('viewBody');

  document.querySelectorAll('.view-btn').forEach(btn => {
    btn.addEventListener('click', async () => {
      const id = btn.dataset.id;
      const modal = new bootstrap.Modal(modalEl);
      modal.show();
      modalBody.innerHTML = `
        <div class="text-center p-5">
          <div class="spinner-border text-maroon"></div>
          <p>Loading details...</p>
        </div>`;
      try {
        const res = await fetch(`../api/admin_compare_grades.php?submission_id=${id}&view=1`);
        modalBody.innerHTML = await res.text();

        // Re-run any <script> tags in the loaded modal content
        modalBody.querySelectorAll('script').forEach(script => {
          const newScript = document.createElement('script');
          if (script.src) {
            newScript.src = script.src;
          } else {
            newScript.textContent = script.textContent;
          }
          document.body.appendChild(newScript);
          setTimeout(() => newScript.remove(), 1000);
        });

      } catch (err) {
        modalBody.innerHTML =
          `<div class="alert alert-danger">Error loading details: ${err.message}</div>`;
      }
    });
  });

});