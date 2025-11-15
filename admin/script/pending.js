/* ==========================================================
   LUMINA – Admin Pending Filters & Comparison (AJAX aware)
   ========================================================== */

document.addEventListener('content-loaded', async e => {
  // Run only when pending.php is injected by AJAX
  if (!e.detail || !e.detail.includes('submissions/pending.php')) return;

  const campusSel = document.getElementById('filterCampus');
  const deptSel = document.getElementById('filterDepartment');
  const courseSel = document.getElementById('filterCourse');
  const searchInput = document.getElementById('searchInput');
  const rows = Array.from(document.querySelectorAll('#pendingTable tbody tr:not(.search-empty-state)'));
  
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
  let rowsPerPage = 100;
  
  if (!campusSel || !deptSel || !courseSel) return;

  // ---------- Load academic structure ----------
  try {
    const res = await fetch('../api/get_academics.php');
    if (!res.ok) throw new Error(res.statusText);
    const data = await res.json();

    // Populate Campuses
    data.forEach(c => campusSel.add(new Option(c.campus_name, c.campus_id)));

    // Campus → Departments
    campusSel.addEventListener('change', () => {
      const campus = data.find(c => c.campus_id === campusSel.value);
      deptSel.innerHTML = '<option value="">All Departments</option>';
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
      const dept = campus?.departments.find(d => d.department_id === deptSel.value);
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

  // 🔍 Search Input with Debounce
  let searchTimeout;
  if (searchInput) {
    searchInput.addEventListener('input', () => {
      clearTimeout(searchTimeout);
      searchTimeout = setTimeout(() => {
        currentPage = 1; // Reset to page 1 on search
        filterTable();
      }, 300);
    });
  }

  // 📄 Pagination Controls
  if (rowsPerPageSelect) {
    rowsPerPageSelect.addEventListener('change', () => {
      rowsPerPage = parseInt(rowsPerPageSelect.value);
      currentPage = 1;
      filterTable();
    });
  }

  if (btnFirst) btnFirst.addEventListener('click', () => { currentPage = 1; filterTable(); });
  if (btnPrev) btnPrev.addEventListener('click', () => { if (currentPage > 1) { currentPage--; filterTable(); } });
  if (btnNext) btnNext.addEventListener('click', () => { 
    const totalPages = Math.ceil(getVisibleRows().length / rowsPerPage);
    if (currentPage < totalPages) { currentPage++; filterTable(); } 
  });
  if (btnLast) btnLast.addEventListener('click', () => { 
    currentPage = Math.ceil(getVisibleRows().length / rowsPerPage);
    filterTable(); 
  });

  // ---------- Get Visible Rows (matches filters) ----------
  function getVisibleRows() {
    const campusId = campusSel.value;
    const deptId = deptSel.value;
    const courseId = courseSel.value;
    const searchTerm = searchInput ? searchInput.value.toLowerCase().trim() : '';

    return rows.filter(r => {
      const studentName = r.querySelector('.pending-student-name')?.textContent.toLowerCase() || '';
      const courseCode = r.querySelector('.pending-course-badge')?.textContent.toLowerCase() || '';
      const semester = r.querySelector('.pending-semester-cell')?.textContent.toLowerCase() || '';

      const matchesSearch = !searchTerm || 
        studentName.includes(searchTerm) || 
        courseCode.includes(searchTerm) || 
        semester.includes(searchTerm);

      const matchesFilters =
        (!campusId || r.dataset.campusId === campusId) &&
        (!deptId || r.dataset.deptId === deptId) &&
        (!courseId || r.dataset.courseId === courseId);

      return matchesSearch && matchesFilters;
    });
  }

  // ---------- Filter Table with Pagination ----------
  function filterTable() {
    const visibleRows = getVisibleRows();
    const totalRows = visibleRows.length;
    const totalPages = Math.ceil(totalRows / rowsPerPage) || 1;

    // Clamp current page
    if (currentPage > totalPages) currentPage = totalPages;
    if (currentPage < 1) currentPage = 1;

    const startIndex = (currentPage - 1) * rowsPerPage;
    const endIndex = startIndex + rowsPerPage;

    // Hide all rows first
    rows.forEach(r => r.style.display = 'none');

    // Show only rows for current page
    visibleRows.forEach((r, index) => {
      if (index >= startIndex && index < endIndex) {
        r.style.display = '';
        // Update row number
        const rowNum = r.querySelector('.pending-row-number');
        if (rowNum) rowNum.textContent = index + 1;
      }
    });

    // Update pagination info
    if (totalRowsSpan) totalRowsSpan.textContent = totalRows;
    if (currentPageSpan) currentPageSpan.textContent = currentPage;
    if (totalPagesSpan) totalPagesSpan.textContent = totalPages;
    if (showingStartSpan) showingStartSpan.textContent = totalRows > 0 ? startIndex + 1 : 0;
    if (showingEndSpan) showingEndSpan.textContent = Math.min(endIndex, totalRows);

    // Update pending count badge
    const pendingCountBadge = document.getElementById('pendingCount');
    if (pendingCountBadge) pendingCountBadge.textContent = totalRows;

    // Disable/enable buttons
    if (btnFirst) btnFirst.disabled = currentPage === 1;
    if (btnPrev) btnPrev.disabled = currentPage === 1;
    if (btnNext) btnNext.disabled = currentPage === totalPages;
    if (btnLast) btnLast.disabled = currentPage === totalPages;

    // Show empty state if needed
    updateEmptyState(totalRows);
  }

  // 🔍 Show/hide empty state message
  function updateEmptyState(visibleCount) {
    const tbody = document.querySelector('#pendingTable tbody');
    let emptyRow = tbody.querySelector('.search-empty-state');

    if (visibleCount === 0) {
      if (!emptyRow) {
        emptyRow = document.createElement('tr');
        emptyRow.className = 'search-empty-state';
        emptyRow.innerHTML = `
          <td colspan="7" class="pending-empty-state">
            <div class="pending-empty-content">
              <div class="pending-empty-icon">
                <i class="bi bi-search"></i>
              </div>
              <h4>No Results Found</h4>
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
  filterTable();

  // ---------- Grade Comparison Modal ----------
  const modalEl = document.getElementById('compareModal');
  const modalBody = document.getElementById('compareBody');

  document.querySelectorAll('.compare-btn').forEach(btn => {
    btn.addEventListener('click', async () => {
      const id = btn.dataset.id;
      const modal = new bootstrap.Modal(modalEl);
      modal.show();
      modalBody.innerHTML = `
        <div class="text-center p-5">
          <div class="spinner-border text-maroon"></div>
          <p>Loading comparison...</p>
        </div>`;
      try {
        const res = await fetch(`../api/admin_compare_grades.php?submission_id=${id}`);
        modalBody.innerHTML = await res.text();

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

        const btnApprove = modalBody.querySelector('#btnApprove');
        const btnReject = modalBody.querySelector('#btnReject');
        const btnResubmit = modalBody.querySelector('#btnResubmit');

        if (btnApprove) btnApprove.onclick = () => updateStatus('approved', id);
        if (btnReject) btnReject.onclick = () => updateStatus('rejected', id);
        if (btnResubmit) btnResubmit.onclick = () => {
          const modalInstance = bootstrap.Modal.getInstance(modalEl);
          if (modalInstance) modalInstance.hide();
          setTimeout(() => resubmitSubmission(id), 300);
        };

        async function updateStatus(newStatus, submissionId) {
          const confirm = await Swal.fire({
            title: (newStatus === 'approved' ? 'Accept' : 'Decline') + ' Submission?',
            icon: 'question', showCancelButton: true,
            confirmButtonColor: (newStatus === 'approved' ? '#198754' : '#dc3545'),
            confirmButtonText: 'Yes, continue'
          });
          if (!confirm.isConfirmed) return;
          try {
            const res = await fetch('../api/update_submission_status.php', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({
                submission_id: submissionId,
                status: newStatus
              })
            });
            const data = await res.json();
            if (data.success) {
              Swal.fire('Success!', data.message, 'success');
              const row = document.querySelector(`#pendingTable tbody tr[data-id="${submissionId}"]`);
              if (row) {
                const rowIndex = rows.indexOf(row);
                if (rowIndex > -1) rows.splice(rowIndex, 1);
                row.remove();
              }
              const modalInstance = bootstrap.Modal.getInstance(modalEl);
              if (modalInstance) modalInstance.hide();
              filterTable();
            } else {
              Swal.fire('Error', data.message, 'error');
            }
          } catch (err) {
            Swal.fire('Error', err.message, 'error');
          }
        }

        async function resubmitSubmission(submissionId) {
          const { value: reason } = await Swal.fire({
            title: 'Request Resubmission',
            input: 'textarea',
            inputLabel: 'Reason for resubmission',
            inputPlaceholder: 'Enter your reason here...',
            inputAttributes: { 'aria-label': 'Reason' },
            showCancelButton: true,
            confirmButtonText: 'Send & Delete Submission',
            confirmButtonColor: '#0d6efd'
          });
          if (!reason) return;
          try {
            const res = await fetch('../api/update_submission_status.php', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({
                submission_id: submissionId,
                status: 'resubmit',
                reason: reason
              })
            });
            const data = await res.json();
            if (data.success) {
              Swal.fire('Success!', data.message, 'success');
              const row = document.querySelector(`#pendingTable tbody tr[data-id="${submissionId}"]`);
              if (row) {
                const rowIndex = rows.indexOf(row);
                if (rowIndex > -1) rows.splice(rowIndex, 1);
                row.remove();
              }
              const modalInstance = bootstrap.Modal.getInstance(modalEl);
              if (modalInstance) modalInstance.hide();
              filterTable();
            } else {
              Swal.fire('Error', data.message, 'error');
            }
          } catch (err) {
            Swal.fire('Error', err.message, 'error');
          }
        }

      } catch (err) {
        modalBody.innerHTML =
          `<div class="alert alert-danger">Error loading comparison: ${err.message}</div>`;
      }
    });
  });

}); // end content‑loaded listener