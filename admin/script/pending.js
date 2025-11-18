/* ==========================================================
   LUMINA – Admin Pending Submissions (COMPLETE FINAL VERSION)
   Fixed: Modal opening multiple times issue
   ========================================================== */

document.addEventListener('content-loaded', async e => {
  // Run only when pending.php is injected by AJAX
  if (!e.detail || !e.detail.includes('submissions/pending.php')) return;

  const campusSel = document.getElementById('filterCampus');
  const deptSel = document.getElementById('filterDepartment');
  const courseSel = document.getElementById('filterCourse');
  const searchInput = document.getElementById('searchInput');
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
    const domRows = document.querySelectorAll('#pendingTable tbody tr:not(.search-empty-state)');
    allRows = Array.from(domRows).map(row => ({
      element: row,
      id: row.dataset.id,
      campusId: row.dataset.campusId || '',
      deptId: row.dataset.deptId || '',
      courseId: row.dataset.courseId || '',
      studentName: row.querySelector('.pending-student-name')?.textContent.toLowerCase() || '',
      courseCode: row.querySelector('.pending-course-badge')?.textContent.toLowerCase() || '',
      semester: row.querySelector('.pending-semester-cell')?.textContent.toLowerCase() || '',
      dateText: row.querySelector('.pending-date-cell')?.getAttribute('data-date') || '',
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

    // ✅ FIXED: Use event delegation for better performance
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

  // ✅ OPTIMIZED: Filter data in memory instead of DOM manipulation
  function filterTable() {
    const campusId = campusSel.value;
    const deptId = deptSel.value;
    const courseId = courseSel.value;
    const searchTerm = searchInput ? searchInput.value.toLowerCase().trim() : '';

    filteredRows = allRows.filter(row => {
      const matchesSearch = !searchTerm || 
        row.studentName.includes(searchTerm) || 
        row.courseCode.includes(searchTerm) || 
        row.semester.includes(searchTerm);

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
          const rowNum = row.element.querySelector('.pending-row-number');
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

    const pendingCountBadge = document.getElementById('pendingCount');
    if (pendingCountBadge) pendingCountBadge.textContent = totalRows;

    if (btnFirst) btnFirst.disabled = currentPage === 1;
    if (btnPrev) btnPrev.disabled = currentPage === 1;
    if (btnNext) btnNext.disabled = currentPage === totalPages;
    if (btnLast) btnLast.disabled = currentPage === totalPages;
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

  // ✅ Export functionality
  const exportCSV = document.getElementById('exportCSV');
  const printTable = document.getElementById('printTable');

  if (exportCSV) {
    exportCSV.addEventListener('click', () => {
      const csvData = filteredRows.map(row => {
        return [
          row.element.querySelector('.pending-student-name')?.textContent || '',
          row.element.querySelector('.pending-course-badge')?.textContent || '',
          row.element.querySelector('.pending-semester-cell')?.textContent || '',
          row.element.querySelector('.pending-date-cell')?.textContent || ''
        ].join(',');
      });
      
      const csvContent = 'Student Name,Course,Semester,Date Submitted\n' + csvData.join('\n');
      const blob = new Blob([csvContent], { type: 'text/csv' });
      const url = window.URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `pending_submissions_${new Date().toISOString().slice(0,10)}.csv`;
      a.click();
    });
  }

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
          case 'course':
            aVal = a.courseCode;
            bVal = b.courseCode;
            break;
          case 'semester':
            aVal = a.semester;
            bVal = b.semester;
            break;
          case 'date':
            aVal = new Date(a.dateText);
            bVal = new Date(b.dateText);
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
// ✅ FIXED: GRADE COMPARISON MODAL (OUTSIDE EVENT LISTENER)
// Prevents duplicate modal opens
// ═══════════════════════════════════════════════════════════

let isModalProcessing = false; // ✅ Flag to prevent multiple opens

document.addEventListener('click', async (e) => {
  // Only proceed if compare button was clicked
  if (!e.target.closest('.compare-btn')) return;
  
  // Only proceed if we're on pending page
  if (!document.getElementById('pendingTable')) return;
  
  // ✅ Prevent multiple simultaneous opens
  if (isModalProcessing) {
    console.log('Modal is already processing');
    return;
  }
  
  e.stopPropagation();
  e.preventDefault();
  
  const btn = e.target.closest('.compare-btn');
  const id = btn.dataset.id;
  const modalEl = document.getElementById('compareModal');
  const modalBody = document.getElementById('compareBody');
  
  if (!modalEl || !modalBody) return;
  
  // ✅ Check if modal is already open
  if (modalEl.classList.contains('show')) {
    console.log('Modal already open');
    return;
  }
  
  // ✅ Set processing flag
  isModalProcessing = true;
  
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

    // Execute any inline scripts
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

    // Attach button handlers
    const btnApprove = modalBody.querySelector('#btnApprove');
    const btnReject = modalBody.querySelector('#btnReject');
    const btnResubmit = modalBody.querySelector('#btnResubmit');

    if (btnApprove) btnApprove.onclick = () => updateStatus('approved', id, modalEl);
    if (btnReject) btnReject.onclick = () => updateStatus('rejected', id, modalEl);
    if (btnResubmit) btnResubmit.onclick = () => {
      const modalInstance = bootstrap.Modal.getInstance(modalEl);
      if (modalInstance) modalInstance.hide();
      setTimeout(() => resubmitSubmission(id, modalEl), 300);
    };

  } catch (err) {
    modalBody.innerHTML =
      `<div class="alert alert-danger">Error loading comparison: ${err.message}</div>`;
  } finally {
    // ✅ Reset processing flag after 1 second
    setTimeout(() => {
      isModalProcessing = false;
    }, 1000);
  }
});

// ✅ Reset flag when modal is closed
document.addEventListener('hidden.bs.modal', (e) => {
  if (e.target.id === 'compareModal') {
    isModalProcessing = false;
  }
});

// ═══════════════════════════════════════════════════════════
// HELPER FUNCTIONS FOR MODAL ACTIONS
// ═══════════════════════════════════════════════════════════

async function updateStatus(newStatus, submissionId, modalEl) {
  const confirm = await Swal.fire({
    title: (newStatus === 'approved' ? 'Accept' : 'Decline') + ' Submission?',
    icon: 'question', 
    showCancelButton: true,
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
      
      // Remove row from table
      const row = document.querySelector(`#pendingTable tbody tr[data-id="${submissionId}"]`);
      if (row) {
        row.remove();
      }
      
      const modalInstance = bootstrap.Modal.getInstance(modalEl);
      if (modalInstance) modalInstance.hide();
      
      // Trigger re-filter to update counts
      const event = new CustomEvent('content-loaded', { detail: 'submissions/pending.php' });
      document.dispatchEvent(event);
    } else {
      Swal.fire('Error', data.message, 'error');
    }
  } catch (err) {
    Swal.fire('Error', err.message, 'error');
  }
}

async function resubmitSubmission(submissionId, modalEl) {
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
        row.remove();
      }
      
      const modalInstance = bootstrap.Modal.getInstance(modalEl);
      if (modalInstance) modalInstance.hide();
      
      const event = new CustomEvent('content-loaded', { detail: 'submissions/pending.php' });
      document.dispatchEvent(event);
    } else {
      Swal.fire('Error', data.message, 'error');
    }
  } catch (err) {
    Swal.fire('Error', err.message, 'error');
  }
}