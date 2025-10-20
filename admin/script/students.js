// =============================================================
// Students Module – campus→department→course dependent filters
// =============================================================

document.addEventListener('content-loaded', (e) => {
  if (!e.detail.includes('users/students.php')) return;
  initStudentsFilters();   // initialize when page first loads
});

// =============================================================
// Main filter initialization logic
// =============================================================
function initStudentsFilters() {
  const campusF = document.getElementById('campusFilter');
  const deptF   = document.getElementById('departmentFilter');
  const courseF = document.getElementById('courseFilter');
  const search  = document.getElementById('searchStudent');
  const refresh = document.getElementById('refreshStudents');

  if (!campusF || !deptF || !courseF || !search) return;

  // ---------- Cascade filters ----------
  campusF.addEventListener('change', async () => {
    const campusID = campusF.value;
    try {
      const res = await fetch(`../api/academics/get_academics.php?load=departments&campus=${campusID}`);
      const deps = await res.json();
      deptF.innerHTML = '<option value="all">All Departments</option>';
      deps.forEach(d => (deptF.innerHTML += `<option value="${d.id}">${d.name}</option>`));
    } catch {
      console.error('Failed to load departments');
    }
    courseF.innerHTML = '<option value="all">All Courses</option>';
    applyFilters();
  });

  deptF.addEventListener('change', async () => {
    const deptID = deptF.value;
    try {
      const res = await fetch(`../api/academics/get_academics.php?load=courses&department=${deptID}`);
      const courses = await res.json();
      courseF.innerHTML = '<option value="all">All Courses</option>';
      courses.forEach(c => (courseF.innerHTML += `<option value="${c.name}">${c.name}</option>`));
    } catch {
      console.error('Failed to load courses');
    }
    applyFilters();
  });

  // ---------- Filtering ----------
  function applyFilters() {
    // Always query current rows after reload
    const rows = document.querySelectorAll('#studentsBody tr');

    const term   = search.value.toLowerCase();
    const campus = campusF.options[campusF.selectedIndex]?.text;
    const dept   = deptF.options[deptF.selectedIndex]?.text;
    const course = courseF.options[courseF.selectedIndex]?.text;

    rows.forEach(row => {
      const txt = row.textContent.toLowerCase();
      const rc  = row.dataset.campus;
      const rd  = row.dataset.department;
      const rco = row.dataset.course;

      const matchSearch  = txt.includes(term);
      const matchCampus  = campus === 'All Campuses' || rc === campus;
      const matchDept    = dept === 'All Departments' || rd === dept;
      const matchCourse  = course === 'All Courses' || rco === course;

      row.style.display = (matchSearch && matchCampus && matchDept && matchCourse) ? '' : 'none';
    });
  }

  [search, campusF, deptF, courseF].forEach(el => {
    el.addEventListener('input', applyFilters);
    el.addEventListener('change', applyFilters);
  });

  refresh.addEventListener('click', reloadStudents);
}

// =============================================================
// Delegated Event Listeners (stay alive after reload)
// =============================================================

// ---------- Delegated Edit ----------
document.addEventListener('click', async (e) => {
  if (!e.target.closest('.editStudentBtn')) return;
  const btn = e.target.closest('.editStudentBtn');

  const id    = btn.dataset.id;
  const name  = btn.dataset.name;
  const email = btn.dataset.email;

  const { value: formValues } = await Swal.fire({
    title: 'Edit Student',
    html:
      `<input id="swal-name" class="swal2-input" placeholder="Full Name" value="${name}">` +
      `<input id="swal-email" class="swal2-input" placeholder="Email" value="${email}">`,
    focusConfirm: false,
    preConfirm: () => ({
      name: document.getElementById('swal-name').value.trim(),
      email: document.getElementById('swal-email').value.trim()
    }),
    confirmButtonText: 'Save',
    showCancelButton: true,
  });

  if (!formValues) return;

  const formData = new FormData();
  formData.append('action', 'update');
  formData.append('user_id', id);
  formData.append('full_name', formValues.name);
  formData.append('email', formValues.email);

  try {
    const res = await fetch('../api/users/student_crud.php', { method: 'POST', body: formData });
    const msg = await res.text();
    Swal.fire('Updated', msg, 'success');
    reloadStudents();
  } catch (err) {
    console.error('Update failed', err);
    Swal.fire('Error', 'Failed to update student.', 'error');
  }
});

// ---------- Delegated Delete ----------
document.addEventListener('click', async (e) => {
  if (!e.target.closest('.deleteStudentBtn')) return;
  const btn = e.target.closest('.deleteStudentBtn');
  const id = btn.dataset.id;

  const confirmDel = await Swal.fire({
    title: 'Delete Student?',
    text: 'This action cannot be undone.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#d33',
    confirmButtonText: 'Yes, delete it',
  });

  if (!confirmDel.isConfirmed) return;

  const formData = new FormData();
  formData.append('action', 'delete');
  formData.append('user_id', id);

  try {
    const res = await fetch('../api/users/student_crud.php', { method: 'POST', body: formData });
    const msg = await res.text();

    Swal.fire('Deleted', msg, 'success');
    reloadStudents();
  } catch (err) {
    console.error('Delete failed', err);
    Swal.fire('Error', 'Failed to delete student.', 'error');
  }
});






// ---------- Delegated Ban ----------
document.addEventListener('click', async (e) => {
  if (!e.target.closest('.banStudentBtn')) return;
  const btn = e.target.closest('.banStudentBtn');
  const id = btn.dataset.id;
  const email = btn.dataset.email;

  const confirmBan = await Swal.fire({
    title: 'Ban this student?',
    html: `⚠️ <strong>${email}</strong><br>
           This will permanently block this email from registering again.`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#d33',
    confirmButtonText: 'Yes, ban student',
    cancelButtonText: 'Cancel'
  });

  if (!confirmBan.isConfirmed) return;

  const reason = 'Violation of university policies'; // or later add an input

  const fd = new FormData();
  fd.append('action', 'ban');
  fd.append('user_id', id);
  fd.append('reason', reason);

  try {
    const res = await fetch('../api/users/student_crud.php', { method: 'POST', body: fd });
    const msg = await res.text();

    await Swal.fire({
      icon: 'success',
      title: 'Banned',
      text: msg,
      confirmButtonColor: '#A50000',
    });

    reloadStudents();
  } catch (err) {
    console.error('Ban failed', err);
    Swal.fire('Error', 'Failed to ban student.', 'error');
  }
});

// ---------- Delegated Toggle Status ----------
document.addEventListener('click', async (e) => {
  if (!e.target.closest('.toggleStatusBtn')) return;
  const btn = e.target.closest('.toggleStatusBtn');
  const id = btn.dataset.id;
  const current = btn.dataset.status === '1';

  const confirmToggle = await Swal.fire({
    title: current ? 'Deactivate Student?' : 'Activate Student?',
    text: current
      ? 'This will mark the student as Inactive (cannot submit achievers).'
      : 'This will mark the student as Active again.',
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: current ? 'Yes, Deactivate' : 'Yes, Activate',
    confirmButtonColor: '#A50000'
  });

  if (!confirmToggle.isConfirmed) return;

  const fd = new FormData();
  fd.append('action', 'toggle_status');
  fd.append('user_id', id);

  try {
    const res = await fetch('../api/users/student_crud.php', { method: 'POST', body: fd });
    const msg = await res.text();

    await Swal.fire({
      icon: 'success',
      title: 'Status Updated',
      text: msg,
      confirmButtonColor: '#A50000'
    });

    reloadStudents();
  } catch (err) {
    console.error('Toggle failed', err);
    Swal.fire('Error', 'Failed to update status.', 'error');
  }
});

// =============================================================
//  SEE BAN EMAILS  –  VIEW & UNBAN
// =============================================================
document.addEventListener('click', async (e) => {
  if (e.target.id !== 'seeBanEmails') return;

  try {
    const res = await fetch('../api/users/ban_emails.php?action=list');
    const bans = await res.json();

    if (!Array.isArray(bans) || !bans.length) {
      Swal.fire('Ban List', 'No banned emails found.', 'info');
      return;
    }

    // --- Build HTML table for the modal (no reason column) ---
let html = `
  <div style="max-height:300px; overflow-y:auto;">
  <table class="table table-bordered text-start">
    <thead>
      <tr class="table-light text-center">
        <th style="width:10%">#</th>
        <th>Email</th>
        <th style="width:20%">Action</th>
      </tr>
    </thead>
    <tbody>
`;
bans.forEach((b, i) => {
  html += `
    <tr>
      <td class="text-center">${i + 1}</td>
      <td>${b.email}</td>
      <td class="text-center">
        <button class="btn btn-sm btn-success unbanBtn" data-email="${b.email}">
          Unban
        </button>
      </td>
    </tr>`;
});
html += '</tbody></table></div>';

    await Swal.fire({
      title: 'Banned Emails',
      html: html,
      width: 600,
      showConfirmButton: false,
    });

  } catch (err) {
    console.error(err);
    Swal.fire('Error', 'Failed to load banned emails.', 'error');
  }
});

// ---------- UNBAN BUTTON INSIDE SWEETALERT ----------
document.addEventListener('click', async (e) => {
  if (!e.target.classList.contains('unbanBtn')) return;
  const email = e.target.dataset.email;

  const confirm = await Swal.fire({
    title: 'Unban this email?',
    text: email,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Yes, unban',
    confirmButtonColor: '#28a745',
  });
  if (!confirm.isConfirmed) return;

  try {
    const res = await fetch('../api/users/ban_emails.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({ action: 'unban', email })
    });
    const msg = await res.text();
    Swal.fire('Done', msg, 'success');
    // reload the ban list for updated view
    document.getElementById('seeBanEmails').click();
  } catch (err) {
    console.error(err);
    Swal.fire('Error', 'Failed to unban email.', 'error');
  }
});


// =============================================================
// Reload Helper
// =============================================================
function reloadStudents() {
  const main = document.getElementById('main-content');
  main.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-maroon"></div></div>';
  fetch('users/students.php')
    .then(r => r.text())
    .then(html => {
      main.innerHTML = html;
      initStudentsFilters();  // reinitialize filters after reload
    });
}