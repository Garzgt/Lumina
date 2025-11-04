// ========== Dynamic Course Loading Based on Department ==========
function loadCoursesByDepartment(departmentId, targetSelectId, selectedCourseId = null) {
  const courseSelect = document.getElementById(targetSelectId);
  
  if (!departmentId) {
    courseSelect.innerHTML = '<option value="">Select Department First</option>';
    courseSelect.disabled = true;
    return;
  }

  courseSelect.disabled = true;
  courseSelect.innerHTML = '<option value="">Loading courses...</option>';

  fetch(`../api/get_academics.php?type=courses&department_id=${departmentId}`)
    .then(res => res.json())
    .then(data => {
      if (data.success && data.data.length > 0) {
        courseSelect.innerHTML = '<option value="">Select Course</option>';
        data.data.forEach(course => {
          const option = document.createElement('option');
          option.value = course.course_id;
          option.textContent = `${course.course_code} - ${course.course_name}`;
          if (selectedCourseId && course.course_id == selectedCourseId) {
            option.selected = true;
          }
          courseSelect.appendChild(option);
        });
        courseSelect.disabled = false;
      } else {
        courseSelect.innerHTML = '<option value="">No courses available</option>';
        courseSelect.disabled = true;
      }
    })
    .catch(err => {
      console.error('Error loading courses:', err);
      courseSelect.innerHTML = '<option value="">Error loading courses</option>';
      courseSelect.disabled = true;
    });
}

// ========== Table-only AJAX reload ==========
function reloadRecentUploadsTable() {
  fetch('upload.php?table_only=1')
    .then(res => res.text())
    .then(html => {
      document.getElementById('recentUploadsTable').innerHTML = html;
      attachUploadEventListeners();
    });
}

// ========== Attach All Event Listeners ==========
function attachUploadEventListeners() {
  // Department Change Listener (Main Form)
  const departmentSelect = document.getElementById('department');
  if (departmentSelect) {
    departmentSelect.addEventListener('change', function() {
      loadCoursesByDepartment(this.value, 'course');
    });
  }

  // Department Change Listener (Edit Modal)
  const editDepartmentSelect = document.getElementById('edit_department');
  if (editDepartmentSelect) {
    editDepartmentSelect.addEventListener('change', function() {
      loadCoursesByDepartment(this.value, 'edit_course');
    });
  }

  // File Input Display Name
  const fileInput = document.getElementById('grade_file');
  if (fileInput) {
    fileInput.addEventListener('change', function() {
      const fileName = this.files[0]?.name || 'Choose file';
      const label = document.querySelector('.teacher-upload-file-text');
      if (label) label.textContent = fileName;
    });
  }

  const editFileInput = document.getElementById('edit_grade_file');
  if (editFileInput) {
    editFileInput.addEventListener('change', function() {
      const fileName = this.files[0]?.name || 'Choose new file';
      const label = this.parentElement.querySelector('.teacher-upload-file-text');
      if (label) label.textContent = fileName;
    });
  }

  // Grade Upload Form Submission
  const form = document.getElementById('gradeUploadForm');
  if (form) {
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

      Swal.fire({ 
        title: 'Uploading...', 
        allowOutsideClick: false, 
        didOpen: () => Swal.showLoading() 
      });

      fetch('../api/official_grades/upload.php', { 
        method: 'POST', 
        body: formData 
      })
      .then(res => res.json())
      .then(data => {
        Swal.close();
        if (data.success) {
          Swal.fire('Success', data.message, 'success').then(() => {
            form.reset();
            document.querySelector('.teacher-upload-file-text').textContent = 'Choose file';
            document.getElementById('course').innerHTML = '<option value="">Select Department First</option>';
            document.getElementById('course').disabled = true;
            reloadRecentUploadsTable();
          });
        } else {
          Swal.fire('Upload Failed', data.message || 'An error occurred.', 'error');
        }
      })
      .catch((err) => {
        Swal.close();
        console.error('Upload error:', err);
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
            document.getElementById('edit_course_code').value = data.grade.course_code || '';
            document.getElementById('edit_section').value = data.grade.section;
            document.getElementById('edit_semester').value = data.grade.semester_id;
            document.getElementById('edit_department').value = data.grade.department_id || '';
            
            // Load courses for selected department, then select the course
            if (data.grade.department_id) {
              loadCoursesByDepartment(data.grade.department_id, 'edit_course', data.grade.course_id);
            }
            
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
  if (editForm) {
    editForm.onsubmit = function(e) {
      e.preventDefault();

      const formData = new FormData(editForm);
      formData.append('action', 'update');
      
      fetch('../api/official_grades/upload.php', { 
        method: 'POST', 
        body: formData 
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          Swal.fire({
            title: 'Saved!',
            text: data.message,
            icon: 'success',
            confirmButtonColor: '#A50000'
          }).then(() => {
            const modalEl = document.getElementById('editGradeModal');
            const modal = bootstrap.Modal.getInstance(modalEl);
            if (modal) modal.hide();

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