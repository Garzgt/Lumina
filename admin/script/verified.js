/* ==========================================================
   LUMINA – Admin Verified Achievers (FULLY OPTIMIZED)
   COMPLETE VERSION WITH ALL FIXES
   ========================================================== */

document.addEventListener('content-loaded', async e => {
  // Run only when verified.php is injected by AJAX
  if (!e.detail || !e.detail.includes('submissions/verified.php')) return;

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
  let rowsPerPage = 25; // ✅ Changed default to 25 for better performance
  let academicData = null; // ✅ Store academic data globally
  let allRows = []; // ✅ Store all rows data in memory
  let filteredRows = []; // ✅ Store filtered results
  
  if (!campusSel || !deptSel || !courseSel) return;

  // ✅ Initially disable dependent dropdowns
  deptSel.disabled = true;
  courseSel.disabled = true;

  // ✅ OPTIMIZATION: Convert DOM rows to data array once
  function initializeRowsData() {
    const domRows = document.querySelectorAll('#verifiedTable tbody tr:not(.search-empty-state)');
    allRows = Array.from(domRows).map(row => ({
      element: row,
      id: row.dataset.id,
      campusId: row.dataset.campusId || '',
      deptId: row.dataset.deptId || '',
      courseId: row.dataset.courseId || '',
      studentName: row.querySelector('.verified-student-name')?.textContent.toLowerCase() || '',
      courseCode: row.querySelector('.verified-course-badge')?.textContent.toLowerCase() || '',
      semester: row.querySelector('.verified-semester-cell')?.textContent.toLowerCase() || '',
      gwa: row.querySelector('.verified-gwa-badge')?.textContent.toLowerCase() || '',
      dateText: row.querySelector('.verified-date-cell')?.getAttribute('data-date') || '',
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
    // ✅ Fallback: Enable filtering without cascade
    campusSel.addEventListener('change', filterTable);
    deptSel.addEventListener('change', filterTable);
    courseSel.addEventListener('change', filterTable);
  }

  // ✅ FIXED: Campus Change Handler with Enable/Disable
  function handleCampusChange() {
    const campusId = campusSel.value;
    
    // Reset department and course
    deptSel.innerHTML = '<option value="">All Departments</option>';
    courseSel.innerHTML = '<option value="">All Courses</option>';
    
    if (campusId && academicData) {
      const campus = academicData.find(c => c.campus_id == campusId);
      if (campus && campus.departments && campus.departments.length > 0) {
        campus.departments.forEach(d => {
          const option = new Option(d.department_name, d.department_id);
          deptSel.add(option);
        });
        // ✅ ENABLE department dropdown
        deptSel.disabled = false;
      } else {
        deptSel.disabled = true;
      }
    } else {
      // ✅ DISABLE both if no campus selected
      deptSel.disabled = true;
      courseSel.disabled = true;
    }
    
    // ✅ ALWAYS disable course when campus changes
    courseSel.disabled = true;
    
    filterTable();
  }

  // ✅ FIXED: Department Change Handler with Enable/Disable
  function handleDeptChange() {
    const campusId = campusSel.value;
    const deptId = deptSel.value;
    
    // Reset course
    courseSel.innerHTML = '<option value="">All Courses</option>';
    
    if (campusId && deptId && academicData) {
      const campus = academicData.find(c => c.campus_id == campusId);
      const dept = campus?.departments?.find(d => d.department_id == deptId);
      
      if (dept && dept.courses && dept.courses.length > 0) {
        dept.courses.forEach(k => {
          const option = new Option(`${k.course_code} – ${k.course_name}`, k.course_id);
          courseSel.add(option);
        });
        // ✅ ENABLE course dropdown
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
      // Reset all filter inputs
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
      
      // Reset pagination
      currentPage = 1;
      
      // Show all rows
      filteredRows = [...allRows];
      
      // Re-render table
      filterTable();
      
      // Visual feedback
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
    rowsPerPageSelect.value = '25'; // ✅ Set default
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

    // Filter in memory
    filteredRows = allRows.filter(row => {
      const matchesSearch = !searchTerm || 
        row.studentName.includes(searchTerm) || 
        row.courseCode.includes(searchTerm) || 
        row.semester.includes(searchTerm) ||
        row.gwa.includes(searchTerm);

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

    // Clamp current page
    if (currentPage > totalPages) currentPage = totalPages;
    if (currentPage < 1) currentPage = 1;

    const startIndex = (currentPage - 1) * rowsPerPage;
    const endIndex = startIndex + rowsPerPage;

    // ✅ Use requestAnimationFrame for smooth rendering
    requestAnimationFrame(() => {
      // Hide all rows first
      allRows.forEach(row => {
        row.element.style.display = 'none';
      });

      // Show only filtered rows for current page
      filteredRows.forEach((row, index) => {
        if (index >= startIndex && index < endIndex) {
          row.element.style.display = '';
          // Update row number
          const rowNum = row.element.querySelector('.verified-row-number');
          if (rowNum) rowNum.textContent = index + 1;
        }
      });

      // Update pagination info
      updatePaginationInfo(totalRows, totalPages, startIndex, endIndex);
      
      // Show empty state if needed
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

    // Update verified count badge
    const verifiedCountBadge = document.getElementById('verifiedCount');
    if (verifiedCountBadge) verifiedCountBadge.textContent = totalRows;

    // Disable/enable pagination buttons
    if (btnFirst) btnFirst.disabled = currentPage === 1;
    if (btnPrev) btnPrev.disabled = currentPage === 1;
    if (btnNext) btnNext.disabled = currentPage === totalPages;
    if (btnLast) btnLast.disabled = currentPage === totalPages;
  }

  // 🔍 Show/hide empty state message
  function updateEmptyState(visibleCount) {
    const tbody = document.querySelector('#verifiedTable tbody');
    let emptyRow = tbody.querySelector('.search-empty-state');

    if (visibleCount === 0) {
      if (!emptyRow) {
        emptyRow = document.createElement('tr');
        emptyRow.className = 'search-empty-state';
        emptyRow.innerHTML = `
          <td colspan="8" class="verified-empty-state">
            <div class="verified-empty-content">
              <div class="verified-empty-icon">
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
  const exportPDF = document.getElementById('exportPDF');
  const printTable = document.getElementById('printTable');

  if (exportCSV) {
    exportCSV.addEventListener('click', () => {
      const csvData = filteredRows.map(row => {
        return [
          row.element.querySelector('.verified-student-name')?.textContent || '',
          row.element.querySelector('.verified-course-badge')?.textContent || '',
          row.element.querySelector('.verified-semester-cell')?.textContent || '',
          row.element.querySelector('.verified-gwa-badge')?.textContent || '',
          row.element.querySelector('.verified-date-cell')?.textContent.trim() || ''
        ].join(',');
      });
      
      const csvContent = 'Student Name,Course,Semester,GWA,Date Verified\n' + csvData.join('\n');
      const blob = new Blob([csvContent], { type: 'text/csv' });
      const url = window.URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `verified_achievers_${new Date().toISOString().slice(0,10)}.csv`;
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

      // Remove active class from all sort icons
      document.querySelectorAll('.sort-icon').forEach(icon => icon.classList.remove('active'));
      this.classList.add('active');

      // Sort filtered rows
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
          case 'gwa':
            aVal = parseFloat(a.gwa);
            bVal = parseFloat(b.gwa);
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

  // ---------- View Details Modal ----------
  const modalEl = document.getElementById('viewModal');
  const modalBody = document.getElementById('viewBody');

  // ✅ Use event delegation for view buttons
  document.addEventListener('click', async (e) => {
    if (!e.target.closest('.view-btn')) return;
    
    const btn = e.target.closest('.view-btn');
    const id = btn.dataset.id;
    const modal = new bootstrap.Modal(modalEl);
    modal.show();
    
    modalBody.innerHTML = `
      <div class="text-center p-5">
        <div class="spinner-border text-success"></div>
        <p>Loading details...</p>
      </div>`;
      
    try {
      const res = await fetch(`../api/admin_compare_grades.php?submission_id=${id}&view=1`);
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

    } catch (err) {
      modalBody.innerHTML =
        `<div class="alert alert-danger">Error loading details: ${err.message}</div>`;
    }
  });

}); // end content‑loaded listener