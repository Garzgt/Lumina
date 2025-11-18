/* ==========================================================
   LUMINA – Admin Student Management (COMPLETE FINAL VERSION)
   With all fixes and optimizations
   ========================================================== */

document.addEventListener('content-loaded', async e => {
  // Run only when students.php is injected by AJAX
  if (!e.detail || !e.detail.includes('users/students.php')) return;

  const campusSel = document.getElementById('campusFilter');
  const deptSel = document.getElementById('departmentFilter');
  const courseSel = document.getElementById('courseFilter');
  const searchInput = document.getElementById('searchStudent');
  const clearBtn = document.getElementById('clearFilters');
  
  // 📄 Pagination elements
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
  
  let currentPage = 1;
  let rowsPerPage = 25;
  let academicData = null;
  let allRows = [];
  let filteredRows = [];
  
  if (!campusSel || !deptSel || !courseSel) return;

  // ✅ Initially disable dependent dropdowns
  deptSel.disabled = true;
  courseSel.disabled = true;

  // ✅ OPTIMIZATION: Convert DOM rows to data array once
  function initializeRowsData() {
    const domRows = document.querySelectorAll('#studentsBody tr:not(.search-empty-state)');
    allRows = Array.from(domRows).map(row => ({
      element: row,
      id: row.dataset.id,
      campusId: row.dataset.campusId || '',
      deptId: row.dataset.deptId || '',
      courseId: row.dataset.courseId || '',
      status: row.dataset.status || '',
      studentName: row.querySelector('.stu-student-name')?.textContent.toLowerCase() || '',
      email: row.querySelector('.stu-email-text')?.textContent.toLowerCase() || '',
      course: row.querySelector('.stu-course-badge')?.textContent.toLowerCase() || '',
      department: row.querySelector('.stu-department-text')?.textContent.toLowerCase() || '',
      campus: row.querySelector('.stu-campus-text')?.textContent.toLowerCase() || '',
      visible: true
    }));
    filteredRows = [...allRows];
  }

  // ✅ Initialize data
  initializeRowsData();

  // ---------- Load academic structure ----------
  try {
    const res = await fetch('../api/get_academics.php');
    if (!res.ok) throw new Error(res.statusText);
    academicData = await res.json();

    // ✅ Populate Campuses
    campusSel.innerHTML = '<option value="">All Campuses</option>';
    academicData.forEach(c => {
      const option = new Option(c.campus_name, c.campus_id);
      campusSel.add(option);
    });

    // ✅ Attach event handlers
    campusSel.removeEventListener('change', handleCampusChange);
    campusSel.addEventListener('change', handleCampusChange);

    deptSel.removeEventListener('change', handleDeptChange);
    deptSel.addEventListener('change', handleDeptChange);

    courseSel.removeEventListener('change', handleCourseChange);
    courseSel.addEventListener('change', handleCourseChange);

  } catch (err) {
    console.error('Cannot load academic data:', err);
    campusSel.addEventListener('change', filterTable);
    deptSel.addEventListener('change', filterTable);
    courseSel.addEventListener('change', filterTable);
  }

  // ✅ FIXED: Campus Change Handler with Enable/Disable
  function handleCampusChange() {
    const campusId = campusSel.value;
    
    deptSel.innerHTML = '<option value="">All Departments</option>';
    courseSel.innerHTML = '<option value="">All Courses</option>';
    
    if (campusId && academicData) {
      const campus = academicData.find(c => c.campus_id == campusId);
      if (campus && campus.departments && campus.departments.length > 0) {
        campus.departments.forEach(d => {
          const option = new Option(d.department_name, d.department_id);
          deptSel.add(option);
        });
        deptSel.disabled = false;
      } else {
        deptSel.disabled = true;
      }
    } else {
      deptSel.disabled = true;
      courseSel.disabled = true;
    }
    
    courseSel.disabled = true;
    filterTable();
  }

  // ✅ FIXED: Department Change Handler with Enable/Disable
  function handleDeptChange() {
    const campusId = campusSel.value;
    const deptId = deptSel.value;
    
    courseSel.innerHTML = '<option value="">All Courses</option>';
    
    if (campusId && deptId && academicData) {
      const campus = academicData.find(c => c.campus_id == campusId);
      const dept = campus?.departments?.find(d => d.department_id == deptId);
      
      if (dept && dept.courses && dept.courses.length > 0) {
        dept.courses.forEach(k => {
          const option = new Option(`${k.course_code} – ${k.course_name}`, k.course_id);
          courseSel.add(option);
        });
        courseSel.disabled = false;
      } else {
        courseSel.disabled = true;
      }
    } else {
      courseSel.disabled = true;
    }
    
    filterTable();
  }

  // ✅ Course Change Handler
  function handleCourseChange() {
    filterTable();
  }

  // 🔍 Search Input with Debounce
  let searchTimeout;
  if (searchInput) {
    searchInput.addEventListener('input', () => {
      clearTimeout(searchTimeout);
      searchTimeout = setTimeout(() => {
        currentPage = 1;
        filterTable();
      }, 300);
    });
  }

  // ✅ Clear All Filters Button
  if (clearBtn) {
    clearBtn.addEventListener('click', () => {
      if (searchInput) searchInput.value = '';
      if (campusSel) {
        campusSel.value = '';
      }
      if (deptSel) {
        deptSel.value = '';
        deptSel.innerHTML = '<option value="">All Departments</option>';
        deptSel.disabled = true;
      }
      if (courseSel) {
        courseSel.value = '';
        courseSel.innerHTML = '<option value="">All Courses</option>';
        courseSel.disabled = true;
      }
      
      currentPage = 1;
      filteredRows = [...allRows];
      filterTable();
      
      clearBtn.innerHTML = '<i class="bi bi-check-circle"></i> Cleared!';
      clearBtn.classList.add('success');
      setTimeout(() => {
        clearBtn.innerHTML = '<i class="bi bi-x-circle"></i> Clear';
        clearBtn.classList.remove('success');
      }, 1000);
    });
  }

  // 📄 Pagination Controls
  if (rowsPerPageSelect) {
    rowsPerPageSelect.value = '25';
    rowsPerPageSelect.addEventListener('change', () => {
      rowsPerPage = parseInt(rowsPerPageSelect.value);
      currentPage = 1;
      filterTable();
    });
  }

  if (btnFirst) btnFirst.addEventListener('click', () => { 
    currentPage = 1; 
    filterTable(); 
  });

  if (btnPrev) btnPrev.addEventListener('click', () => { 
    if (currentPage > 1) { 
      currentPage--; 
      filterTable(); 
    } 
  });

  if (btnNext) btnNext.addEventListener('click', () => { 
    const totalPages = Math.ceil(filteredRows.length / rowsPerPage);
    if (currentPage < totalPages) { 
      currentPage++; 
      filterTable(); 
    } 
  });

  if (btnLast) btnLast.addEventListener('click', () => { 
    currentPage = Math.ceil(filteredRows.length / rowsPerPage) || 1;
    filterTable(); 
  });

  // ✅ OPTIMIZED: Filter data in memory
  function filterTable() {
    const campusId = campusSel.value;
    const deptId = deptSel.value;
    const courseId = courseSel.value;
    const searchTerm = searchInput ? searchInput.value.toLowerCase().trim() : '';

    filteredRows = allRows.filter(row => {
      const matchesSearch = !searchTerm || 
        row.studentName.includes(searchTerm) || 
        row.email.includes(searchTerm);

      const matchesFilters =
        (!campusId || row.campusId == campusId) &&
        (!deptId || row.deptId == deptId) &&
        (!courseId || row.courseId == courseId);

      return matchesSearch && matchesFilters;
    });

    renderTable();
  }

  // ✅ OPTIMIZED: Batch DOM updates
  function renderTable() {
    const totalRows = filteredRows.length;
    const totalPages = Math.ceil(totalRows / rowsPerPage) || 1;

    if (currentPage > totalPages) currentPage = totalPages;
    if (currentPage < 1) currentPage = 1;

    const startIndex = (currentPage - 1) * rowsPerPage;
    const endIndex = startIndex + rowsPerPage;

    requestAnimationFrame(() => {
      allRows.forEach(row => {
        row.element.style.display = 'none';
      });

      filteredRows.forEach((row, index) => {
        if (index >= startIndex && index < endIndex) {
          row.element.style.display = '';
          const rowNum = row.element.querySelector('.stu-row-number');
          if (rowNum) rowNum.textContent = index + 1;
        }
      });

      updatePaginationInfo(totalRows, totalPages, startIndex, endIndex);
      updateEmptyState(totalRows);
    });
  }

  // ✅ Update pagination UI
  function updatePaginationInfo(totalRows, totalPages, startIndex, endIndex) {
    if (totalRowsSpan) totalRowsSpan.textContent = totalRows;
    if (currentPageSpan) currentPageSpan.textContent = currentPage;
    if (totalPagesSpan) totalPagesSpan.textContent = totalPages;
    if (showingStartSpan) showingStartSpan.textContent = totalRows > 0 ? startIndex + 1 : 0;
    if (showingEndSpan) showingEndSpan.textContent = Math.min(endIndex, totalRows);

    const studentCountBadge = document.getElementById('studentCount');
    if (studentCountBadge) studentCountBadge.textContent = totalRows;

    if (btnFirst) btnFirst.disabled = currentPage === 1;
    if (btnPrev) btnPrev.disabled = currentPage === 1;
    if (btnNext) btnNext.disabled = currentPage === totalPages;
    if (btnLast) btnLast.disabled = currentPage === totalPages;
  }

  // 🔍 Show/hide empty state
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

  // ✅ Export CSV
  const exportCSV = document.getElementById('exportCSV');
  if (exportCSV) {
    exportCSV.addEventListener('click', () => {
      const csvData = filteredRows.map(row => {
        return [
          row.studentName,
          row.email,
          row.course,
          row.department,
          row.campus,
          row.status === '1' ? 'Active' : 'Inactive'
        ].join(',');
      });
      
      const csvContent = 'Student Name,Email,Course,Department,Campus,Status\n' + csvData.join('\n');
      const blob = new Blob([csvContent], { type: 'text/csv' });
      const url = window.URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `students_${new Date().toISOString().slice(0,10)}.csv`;
      a.click();
    });
  }

  // ✅ Print Table
  const printTable = document.getElementById('printTable');
  if (printTable) {
    printTable.addEventListener('click', () => {
      window.print();
    });
  }

  // ✅ Sort functionality
  document.querySelectorAll('.sort-icon').forEach(sortIcon => {
    sortIcon.addEventListener('click', function() {
      const sortBy = this.dataset.sort;
      let sortOrder = this.dataset.order === 'asc' ? 'desc' : 'asc';
      this.dataset.order = sortOrder;

      document.querySelectorAll('.sort-icon').forEach(icon => icon.classList.remove('active'));
      this.classList.add('active');

      filteredRows.sort((a, b) => {
        let aVal, bVal;
        
        switch(sortBy) {
          case 'name':
            aVal = a.studentName;
            bVal = b.studentName;
            break;
          case 'email':
            aVal = a.email;
            bVal = b.email;
            break;
          case 'status':
            aVal = a.status;
            bVal = b.status;
            break;
          default:
            return 0;
        }

        if (sortOrder === 'asc') {
          return aVal > bVal ? 1 : -1;
        } else {
          return aVal < bVal ? 1 : -1;
        }
      });

      currentPage = 1;
      renderTable();
    });
  });

  // Initial render
  filterTable();

}); // end content‑loaded listener

// ═══════════════════════════════════════════════════════════
// ✅ STUDENT ACTION BUTTONS (OUTSIDE - PREVENTS DUPLICATES)
// ═══════════════════════════════════════════════════════════

// ---------- Delete Student ----------
document.addEventListener('click', async (e) => {
  if (!e.target.closest('.deleteStudentBtn')) return;
  if (!document.getElementById('studentsTable')) return;
  
  e.stopPropagation();
  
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
    const data = await res.json();
    
    if (data.success) {
      Swal.fire('Deleted', 'Student has been deleted!', 'success');
      
      // Remove from DOM
      const row = document.querySelector(`#studentsBody tr[data-id="${id}"]`);
      if (row) row.remove();
      
      // Trigger re-filter
      const event = new CustomEvent('content-loaded', { detail: 'users/students.php' });
      document.dispatchEvent(event);
    } else {
      Swal.fire('Error', data.message || 'Failed to delete student.', 'error');
    }
  } catch (err) {
    console.error('Delete failed', err);
    Swal.fire('Error', 'Failed to delete student.', 'error');
  }
});

// ---------- Ban Student ----------
document.addEventListener('click', async (e) => {
  if (!e.target.closest('.banStudentBtn')) return;
  if (!document.getElementById('studentsTable')) return;
  
  e.stopPropagation();
  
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
    const data = await res.json();
    
    if (data.success) {
      await Swal.fire({
        icon: 'success',
        title: 'Banned',
        text: 'Student has been banned successfully!',
        confirmButtonColor: '#A50000',
      });
      
      // Remove from DOM
      const row = document.querySelector(`#studentsBody tr[data-id="${id}"]`);
      if (row) row.remove();
      
      // Trigger re-filter
      const event = new CustomEvent('content-loaded', { detail: 'users/students.php' });
      document.dispatchEvent(event);
    } else {
      Swal.fire('Error', data.message || 'Failed to ban student.', 'error');
    }
  } catch (err) {
    console.error('Ban failed', err);
    Swal.fire('Error', 'Failed to ban student.', 'error');
  }
});

// ---------- Toggle Student Status ----------
document.addEventListener('click', async (e) => {
  if (!e.target.closest('.toggleStatusBtn')) return;
  if (!document.getElementById('studentsTable')) return;
  
  e.stopPropagation();
  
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
    const data = await res.json();
    
    if (data.success) {
      await Swal.fire({
        icon: 'success',
        title: 'Status Updated',
        text: current ? 'Student deactivated' : 'Student activated',
        confirmButtonColor: '#A50000'
      });
      
      // Update row status
      const row = document.querySelector(`#studentsBody tr[data-id="${id}"]`);
      if (row) {
        row.dataset.status = current ? '0' : '1';
        const statusCell = row.querySelector('.stu-status-cell');
        const toggleBtn = row.querySelector('.toggleStatusBtn');
        
        if (!current) {
          // Now active
          statusCell.innerHTML = `
            <span class="stu-status-badge stu-status-active">
              <i class="bi bi-check-circle-fill"></i>
              Active
            </span>`;
          toggleBtn.dataset.status = '1';
          toggleBtn.innerHTML = '<i class="bi bi-toggle-on"></i>';
          toggleBtn.title = 'Deactivate Student';
        } else {
          // Now inactive
          statusCell.innerHTML = `
            <span class="stu-status-badge stu-status-inactive">
              <i class="bi bi-x-circle-fill"></i>
              Inactive
            </span>`;
          toggleBtn.dataset.status = '0';
          toggleBtn.innerHTML = '<i class="bi bi-toggle-off"></i>';
          toggleBtn.title = 'Activate Student';
        }
      }
    } else {
      Swal.fire('Error', data.message || 'Failed to update status.', 'error');
    }
  } catch (err) {
    console.error('Toggle failed', err);
    Swal.fire('Error', 'Failed to update status.', 'error');
  }
});

// ═══════════════════════════════════════════════════════════
// VIEW & UNBAN BANNED EMAILS
// ═══════════════════════════════════════════════════════════

document.addEventListener('click', async (e) => {
  if (e.target.id !== 'seeBanEmails' && !e.target.closest('#seeBanEmails')) return;

  try {
    const res = await fetch('../api/users/ban_emails.php?action=list');
    const bans = await res.json();

    if (!Array.isArray(bans) || !bans.length) {
      Swal.fire('Ban List', 'No banned emails found.', 'info');
      return;
    }

    let html = `
      <div style="max-height:400px; overflow-y:auto;">
      <table class="table table-bordered table-hover text-start">
        <thead class="table-dark">
          <tr class="text-center">
            <th style="width:10%">#</th>
            <th style="width:50%">Email</th>
            <th style="width:20%">Banned Date</th>
            <th style="width:20%">Action</th>
          </tr>
        </thead>
        <tbody>
    `;
    bans.forEach((b, i) => {
      const banDate = b.created_at ? new Date(b.created_at).toLocaleDateString() : 'N/A';
      html += `
        <tr>
          <td class="text-center">${i + 1}</td>
          <td>${b.email}</td>
          <td class="text-center">${banDate}</td>
          <td class="text-center">
            <button class="btn btn-sm btn-success unbanBtn" data-email="${b.email}">
              <i class="bi bi-unlock"></i> Unban
            </button>
          </td>
        </tr>`;
    });
    html += '</tbody></table></div>';

    await Swal.fire({
      title: '<i class="bi bi-ban"></i> Banned Emails',
      html: html,
      width: 700,
      showConfirmButton: false,
      showCloseButton: true,
      customClass: {
        container: 'ban-emails-modal'
      }
    });

  } catch (err) {
    console.error(err);
    Swal.fire('Error', 'Failed to load banned emails.', 'error');
  }
});

// ---------- UNBAN BUTTON ----------
document.addEventListener('click', async (e) => {
  if (!e.target.classList.contains('unbanBtn') && !e.target.closest('.unbanBtn')) return;
  
  e.stopPropagation();
  
  const btn = e.target.closest('.unbanBtn') || e.target;
  const email = btn.dataset.email;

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
    
    const data = await res.json();
    
    if (data.success) {
      Swal.fire('Done', 'Student unbanned successfully!', 'success');
      // Re-open the ban list to show updated data
      setTimeout(() => {
        document.getElementById('seeBanEmails').click();
      }, 500);
    } else {
      Swal.fire('Error', data.message || 'Failed to unban email.', 'error');
    }
  } catch (err) {
    console.error(err);
    Swal.fire('Error', 'Failed to unban email.', 'error');
  }
});