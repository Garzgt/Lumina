

// ========== Table-only AJAX reload ==========
function reloadRecentUploadsTable() {

  fetch('upload.php?table_only=1')
    .then(res => res.text())
    .then(html => {
      document.getElementById('recentUploadsTable').innerHTML = html;
  
      attachUploadEventListeners(); // Re-attach listeners after table reload
    });
}

// ========== Attach All Event Listeners ==========
function attachUploadEventListeners() {
  // Grade Upload Form Submission
  const form = document.getElementById('gradeUploadForm');
  if (!form) {

  } else {

    form.onsubmit = function(e) {
      e.preventDefault();

      const formData = new FormData(form);
      const fileInput = document.getElementById('grade_file');
      if (fileInput.files.length === 0) {
        Swal.fire('No file selected', 'Please select a grade file to upload.', 'warning');
        return;
      }
      const file = fileInput.files[0];
      if (file.size > 5 * 1024 * 1024) {
        Swal.fire('File too large', 'Maximum file size is 5MB.', 'error');
        return;
      }
      Swal.fire({ title: 'Uploading...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
      fetch('../api/official_grades/upload.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
          Swal.close();
          if (data.success) {
            Swal.fire('Success', data.message, 'success').then(() => {
              reloadRecentUploadsTable();
            });
          } else {
            Swal.fire('Upload Failed', data.message || 'An error occurred.', 'error');
          }
        })
        .catch((err) => {
          Swal.close();
    
          Swal.fire('Upload Failed', 'A network error occurred or invalid response.', 'error');
        });
    };
  }

  // Edit Button (open modal)
  document.querySelectorAll('.edit-btn').forEach(btn => {
    btn.onclick = function() {
      const gradeId = btn.dataset.id;
     
      fetch(`../api/official_grades/upload.php?action=get&id=${gradeId}`)
        .then(res => res.json())
        .then(data => {
          if (data.success) {
            document.getElementById('edit_grade_id').value = data.grade.grade_id;
            document.getElementById('edit_subject').value = data.grade.subject_name;
            document.getElementById('edit_section').value = data.grade.section;
            document.getElementById('edit_semester').value = data.grade.semester_id;
            new bootstrap.Modal(document.getElementById('editGradeModal')).show();
          } else {
            Swal.fire('Error', 'Could not fetch grade details.', 'error');
          }
        });
    };
  });

  // Delete Button
  document.querySelectorAll('.delete-btn').forEach(btn => {
    btn.onclick = function() {
      const gradeId = btn.dataset.id;
      
      Swal.fire({
        title: 'Delete this file?',
        text: 'This action cannot be undone.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#A50000',
        confirmButtonText: 'Yes, delete'
      }).then(result => {
        if (result.isConfirmed) {
          fetch('../api/official_grades/upload.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `action=delete&id=${gradeId}`
          })
          .then(res => res.json())
          .then(data => {
            if (data.success) {
              Swal.fire('Deleted!', data.message, 'success').then(() => {
                reloadRecentUploadsTable();
              });
            } else {
              Swal.fire('Error', data.message, 'error');
            }
          });
        }
      });
    };
  });

  // Edit Form Submission
  const editForm = document.getElementById('editGradeForm');
  if (!editForm) {
   
  } else {
   
    editForm.onsubmit = function(e) {
      e.preventDefault();

      const formData = new FormData(editForm);
      formData.append('action', 'update');
      fetch('../api/official_grades/upload.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
          if (data.success) {
            Swal.fire({
              title: 'Saved!',
              text: data.message,
              icon: 'success',
              confirmButtonColor: '#A50000'
            }).then(() => {
              // Close modal FIRST
              const modalEl = document.getElementById('editGradeModal');
              const modal = bootstrap.Modal.getInstance(modalEl);
              if (modal) modal.hide();

              // Wait for modal to fully hide before reloading table
              modalEl.addEventListener('hidden.bs.modal', function handler() {
                reloadRecentUploadsTable();
                modalEl.removeEventListener('hidden.bs.modal', handler);
              });
            });
          } else {
            Swal.fire('Error', data.message, 'error');
          }
        });
    };
  }
}

// ========== Initial Attach ==========
attachUploadEventListeners();