/* ==========================================================
   LUMINA – Admin Pending Filters & Comparison (AJAX aware)
   ========================================================== */

document.addEventListener('content-loaded', async e => {
  // Run only when pending.php is injected by AJAX
  if (!e.detail || !e.detail.includes('submissions/pending.php')) return;

  const campusSel = document.getElementById('filterCampus');
  const deptSel = document.getElementById('filterDepartment');
  const courseSel = document.getElementById('filterCourse');
  const rows = document.querySelectorAll('#pendingTable tbody tr');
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
      deptSel.innerHTML = '<option value="">All Departments</option>';
      courseSel.innerHTML = '<option value="">All Courses</option>';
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
      courseSel.innerHTML = '<option value="">All Courses</option>';
      if (dept) {
        dept.courses.forEach(k =>
          courseSel.add(new Option(`${k.course_code} – ${k.course_name}`, k.course_id))
        );
      }
      filterTable();
    });

    courseSel.addEventListener('change', filterTable);

  } catch (err) {
    console.error('Cannot load academic data:', err);
  }

  // ---------- Filter Table ----------
  function filterTable() {
    const campusId = campusSel.value;
    const deptId = deptSel.value;
    const courseId = courseSel.value;

    rows.forEach(r => {
      const show =
        (!campusId || r.dataset.campusId === campusId) &&
        (!deptId || r.dataset.deptId === deptId) &&
        (!courseId || r.dataset.courseId === courseId);
      r.style.display = show ? '' : 'none';
    });
  }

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
          <p>Loading comparison...</p>
        </div>`;
      try {
        const res = await fetch(`../api/admin_compare_grades.php?submission_id=${id}`);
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

        // --- Attach event listeners for Accept/Decline/Resubmit ---
        const btnApprove = modalBody.querySelector('#btnApprove');
        const btnReject = modalBody.querySelector('#btnReject');
        const btnResubmit = modalBody.querySelector('#btnResubmit');

        if (btnApprove) btnApprove.onclick = () => updateStatus('approved', id);
        if (btnReject) btnReject.onclick = () => updateStatus('rejected', id);
        if (btnResubmit) btnResubmit.onclick = () => {
          // Hide the Bootstrap modal first
          const modalInstance = bootstrap.Modal.getInstance(modalEl);
          if (modalInstance) modalInstance.hide();
          setTimeout(() => resubmitSubmission(id), 300); // Wait for modal to hide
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
              if (row) row.remove();
              const modalInstance = bootstrap.Modal.getInstance(modalEl);
              if (modalInstance) modalInstance.hide();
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
              if (row) row.remove();
              const modalInstance = bootstrap.Modal.getInstance(modalEl);
              if (modalInstance) modalInstance.hide();
            } else {
              Swal.fire('Error', data.message, 'error');
            }
          } catch (err) {
            Swal.fire('Error', err.message, 'error');
          }
        }

      } catch (err) {
        modalBody.innerHTML =
          `<div class="alert alert-danger">Error loading comparison: ${err.message}</div>`;
      }
    });
  });

}); // end content‑loaded listener