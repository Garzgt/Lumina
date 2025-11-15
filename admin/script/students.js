// =============================================================
// Students Module – campus→department→course dependent filters + PAGINATION
// =============================================================

document.addEventListener('content-loaded', (e) => {
  if (!e.detail.includes('users/students.php')) return;
  initStudentsFilters();
});

// =============================================================
// Main filter initialization logic
// =============================================================
let currentPage = 1;
let rowsPerPage = 100;

function initStudentsFilters() {
  const campusF = document.getElementById('campusFilter');
  const deptF   = document.getElementById('departmentFilter');
  const courseF = document.getElementById('courseFilter');
  const search  = document.getElementById('searchStudent');
  
  // Pagination elements
  const rowsPerPageSelect = document.getElementById('rowsPerPage');
  const btnFirst = document.getElementById('btnFirst');
  const btnPrev = document.getElementById('btnPrev');
  const btnNext = document.getElementById('btnNext');
  const btnLast = document.getElementById('btnLast');
  const currentPageSpan = document.getElementById('currentPage');
  const totalPagesSpan = document.getElementById('totalPages');
  const showingStartSpan = document.getElementById('showingStart');
  const showingEndSpan = document.getElementById('showingEnd');
  const totalRowsSpan = document.getElementById('totalRows');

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
    currentPage = 1;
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
    currentPage = 1;
    applyFilters();
  });

  // Search with debounce
  let searchTimeout;
  search.addEventListener('input', () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
      currentPage = 1;
      applyFilters();
    }, 300);
  });

  courseF.addEventListener('change', () => {
    currentPage = 1;
    applyFilters();
  });

  // Pagination controls
  if (rowsPerPageSelect) {
    rowsPerPageSelect.addEventListener('change', () => {
      rowsPerPage = parseInt(rowsPerPageSelect.value);
      currentPage = 1;
      applyFilters();
    });
  }

  if (btnFirst) btnFirst.addEventListener('click', () => { currentPage = 1; applyFilters(); });
  if (btnPrev) btnPrev.addEventListener('click', () => { if (currentPage > 1) { currentPage--; applyFilters(); } });
  if (btnNext) btnNext.addEventListener('click', () => {
    const totalPages = Math.ceil(getVisibleRows().length / rowsPerPage);
    if (currentPage < totalPages) { currentPage++; applyFilters(); }
  });
  if (btnLast) btnLast.addEventListener('click', () => {
    currentPage = Math.ceil(getVisibleRows().length / rowsPerPage);
    applyFilters();
  });

  // Get visible rows based on filters
  function getVisibleRows() {
    const rows = Array.from(document.querySelectorAll('#studentsBody tr:not(.search-empty-state)'));
    const term = search.value.toLowerCase();
    const campus = campusF.options[campusF.selectedIndex]?.text;
    const dept = deptF.options[deptF.selectedIndex]?.text;
    const course = courseF.options[courseF.selectedIndex]?.text;

    return rows.filter(row => {
      const name = row.querySelector('.stu-student-name')?.textContent.toLowerCase() || '';
      const email = row.querySelector('.stu-email-text')?.textContent.toLowerCase() || '';
      const rc = row.dataset.campus;
      const rd = row.dataset.department;
      const rco = row.dataset.course;

      const matchSearch = !term || name.includes(term) || email.includes(term);
      const matchCampus = campus === 'All Campuses' || rc === campus;
      const matchDept = dept === 'All Departments' || rd === dept;
      const matchCourse = course === 'All Courses' || rco === course;

      return matchSearch && matchCampus && matchDept && matchCourse;
    });
  }

  // Apply filters with pagination
  function applyFilters() {
    const allRows = Array.from(document.querySelectorAll('#studentsBody tr:not(.search-empty-state)'));
    const visibleRows = getVisibleRows();
    const totalRows = visibleRows.length;
    const totalPages = Math.ceil(totalRows / rowsPerPage) || 1;

    // Clamp current page
    if (currentPage > totalPages) currentPage = totalPages;
    if (currentPage < 1) currentPage = 1;

    const startIndex = (currentPage - 1) * rowsPerPage;
    const endIndex = startIndex + rowsPerPage;

    // Hide all rows first
    allRows.forEach(r => r.style.display = 'none');

    // Show only rows for current page
    visibleRows.forEach((r, index) => {
      if (index >= startIndex && index < endIndex) {
        r.style.display = '';
        // Update row number
        const rowNum = r.querySelector('.stu-row-number');
        if (rowNum) rowNum.textContent = index + 1;
      }
    });

    // Update pagination info
    if (totalRowsSpan) totalRowsSpan.textContent = totalRows;
    if (currentPageSpan) currentPageSpan.textContent = currentPage;
    if (totalPagesSpan) totalPagesSpan.textContent = totalPages;
    if (showingStartSpan) showingStartSpan.textContent = totalRows > 0 ? startIndex + 1 : 0;
    if (showingEndSpan) showingEndSpan.textContent = Math.min(endIndex, totalRows);

    // Update count badge
    const countBadge = document.getElementById('studentCount');
    if (countBadge) countBadge.textContent = totalRows;

    // Disable/enable buttons
    if (btnFirst) btnFirst.disabled = currentPage === 1;
    if (btnPrev) btnPrev.disabled = currentPage === 1;
    if (btnNext) btnNext.disabled = currentPage === totalPages;
    if (btnLast) btnLast.disabled = currentPage === totalPages;

    // Show empty state if needed
    updateEmptyState(totalRows);
  }

  function updateEmptyState(visibleCount) {
    const tbody = document.getElementById('studentsBody');
    let emptyRow = tbody.querySelector('.search-empty-state');

    if (visibleCount === 0) {
      if (!emptyRow) {
        emptyRow = document.createElement('tr');
        emptyRow.className = 'search-empty-state';
        emptyRow.innerHTML = `
          <td colspan="8" class="stu-empty-state">
            <div class="stu-empty-content">
              <div class="stu-empty-icon">
                <i class="bi bi-search"></i>
              </div>
              <h4>No Students Found</h4>
              <p>Try adjusting your search or filters</p>
            </div>
          </td>
        `;
        tbody.appendChild(emptyRow);
      }
      emptyRow.style.display = '';
    } else if (emptyRow) {
      emptyRow.style.display = 'none';
    }
  }

  // Initial render
  applyFilters();
}

// =============================================================
// Delegated Event Listeners (stay alive after reload)
// =============================================================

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
    Swal.fire('Deleted', 'Student has been Deleted!', 'success');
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

  const reason = 'Violation of university policies';

  const fd = new FormData();
  fd.append('action', 'ban');
  fd.append('user_id', id);
  fd.append('reason', reason);

  try {
    const res = await fetch('../api/users/student_crud.php', { method: 'POST', body: fd });
    await Swal.fire({
      icon: 'success',
      title: 'Banned',
      text: 'Ban Student Success!',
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
    await Swal.fire({
      icon: 'success',
      title: 'Status Updated',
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
    
    Swal.fire('Done', 'Student Unban Complete', 'success');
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
      const event = new CustomEvent('content-loaded', { detail: 'users/students.php' });
      document.dispatchEvent(event);
    });
}