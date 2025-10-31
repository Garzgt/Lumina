// teacher/script/profile.js
console.log('teacher profile.js loaded');

function attachProfileEventListeners() {
  // ============================================
  // PROFILE UPDATE
  // ============================================
  const profileForm = document.getElementById('profileForm');
  if (profileForm) {
    profileForm.onsubmit = function(e) {
      e.preventDefault();
      
      const submitBtn = this.querySelector('button[type="submit"]');
      
      // Show loading state
      submitBtn.classList.add('teach-profile-loading');
      submitBtn.disabled = true;
      const originalText = submitBtn.innerHTML;
      submitBtn.innerHTML = '<i class="bi bi-hourglass-split me-2"></i>Saving...';
      
      const formData = new FormData(this);
      
      fetch('../api/users/teacher_crud.php', {
        method: 'POST',
        body: formData
      })
      .then(res => res.json())
      .then(data => {
        Swal.fire({
          icon: data.success ? 'success' : 'error',
          title: data.success ? 'Profile Updated!' : 'Update Failed',
          text: data.message,
          confirmButtonColor: '#A50000'
        }).then(() => {
          if (data.success) location.reload();
        });
      })
      .catch(() => {
        Swal.fire({
          icon: 'error',
          title: 'Error',
          text: 'Network or server error.',
          confirmButtonColor: '#A50000'
        });
      })
      .finally(() => {
        submitBtn.classList.remove('teach-profile-loading');
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
      });
    };
  }

  // ============================================
  // PROFILE PICTURE UPDATE (BLOB, no page reload)
  // ============================================
  const profilePicForm = document.getElementById('profilePicForm');
  const profilePicInput = document.getElementById('profile_picture');
  const profileImagePreview = document.getElementById('profileImagePreview');
  
  // Preview image on file select
  if (profilePicInput) {
    profilePicInput.addEventListener('change', function(e) {
      const file = e.target.files[0];
      if (file) {
        const reader = new FileReader();
        reader.onload = function(event) {
          profileImagePreview.src = event.target.result;
        };
        reader.readAsDataURL(file);
        
        // Update file label text
        const fileLabel = document.querySelector('.teach-profile-file-label');
        if (fileLabel) {
          fileLabel.innerHTML = `<i class="bi bi-image-fill me-2"></i>${file.name}`;
        }
      }
    });
  }
  
  if (profilePicForm) {
    profilePicForm.onsubmit = function(e) {
      e.preventDefault();
      
      const submitBtn = this.querySelector('button[type="submit"]');
      
      // Show loading state
      submitBtn.classList.add('teach-profile-loading');
      submitBtn.disabled = true;
      const originalText = submitBtn.innerHTML;
      submitBtn.innerHTML = '<i class="bi bi-hourglass-split me-2"></i>Uploading...';
      
      const formData = new FormData(this);
      formData.append('action', 'update_picture');
      
      fetch('../api/users/teacher_crud.php', {
        method: 'POST',
        body: formData
      })
      .then(res => res.text())
      .then(text => {
        let data;
        try {
          data = JSON.parse(text);
        } catch (e) {
          Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Server error: ' + text,
            confirmButtonColor: '#A50000'
          });
          return;
        }
        if (data.success) {
          Swal.fire({
            icon: 'success',
            title: 'Photo Updated!',
            text: data.message,
            confirmButtonColor: '#A50000'
          });
          
          // Instantly update the image (no reload)
          const img = document.querySelector('.teach-profile-pic-img');
          if (img) {
            // Use the same PHP endpoint with a cache-busting timestamp
            const match = img.src.match(/id=(\d+)/);
            if (match) {
              img.src = 'profile_pic.php?id=' + match[1] + '&t=' + Date.now();
            }
          }
          
          // Reset file label
          const fileLabel = document.querySelector('.teach-profile-file-label');
          if (fileLabel) {
            fileLabel.innerHTML = '<i class="bi bi-cloud-upload-fill me-2"></i>Choose Photo';
          }
        } else {
          Swal.fire({
            icon: 'error',
            title: 'Update Failed',
            text: data.message,
            confirmButtonColor: '#A50000'
          });
        }
      })
      .catch(() => {
        Swal.fire({
          icon: 'error',
          title: 'Error',
          text: 'Network or server error.',
          confirmButtonColor: '#A50000'
        });
      })
      .finally(() => {
        submitBtn.classList.remove('teach-profile-loading');
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
      });
    };
  }

  // ============================================
  // PASSWORD CHANGE
  // ============================================
  const passwordForm = document.getElementById('passwordForm');
  if (passwordForm) {
    passwordForm.onsubmit = function(e) {
      e.preventDefault();
      
      const newPass = document.getElementById('new_password').value;
      const confirmPass = document.getElementById('confirm_password').value;
      
      if (newPass !== confirmPass) {
        Swal.fire({
          icon: 'error',
          title: 'Error',
          text: 'New passwords do not match.',
          confirmButtonColor: '#A50000'
        });
        return;
      }
      
      const submitBtn = this.querySelector('button[type="submit"]');
      
      // Show loading state
      submitBtn.classList.add('teach-profile-loading');
      submitBtn.disabled = true;
      const originalText = submitBtn.innerHTML;
      submitBtn.innerHTML = '<i class="bi bi-hourglass-split me-2"></i>Changing...';
      
      const formData = new FormData(this);
      formData.append('action', 'change_password');
      
      fetch('../api/users/teacher_crud.php', {
        method: 'POST',
        body: formData
      })
      .then(res => res.json())
      .then(data => {
        Swal.fire({
          icon: data.success ? 'success' : 'error',
          title: data.success ? 'Password Changed!' : 'Change Failed',
          text: data.message,
          confirmButtonColor: '#A50000'
        }).then(() => {
          if (data.success) passwordForm.reset();
        });
      })
      .catch(() => {
        Swal.fire({
          icon: 'error',
          title: 'Error',
          text: 'Network or server error.',
          confirmButtonColor: '#A50000'
        });
      })
      .finally(() => {
        submitBtn.classList.remove('teach-profile-loading');
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
      });
    };
  }

  // ============================================
  // PASSWORD TOGGLE VISIBILITY
  // ============================================
  document.querySelectorAll('.teach-profile-password-toggle').forEach(btn => {
    btn.addEventListener('click', function() {
      const targetId = this.getAttribute('data-target');
      const input = document.getElementById(targetId);
      const icon = this.querySelector('i');
      
      if (input.type === 'password') {
        input.type = 'text';
        this.classList.add('active');
        icon.className = 'bi bi-eye-slash-fill';
      } else {
        input.type = 'password';
        this.classList.remove('active');
        icon.className = 'bi bi-eye-fill';
      }
    });
  });
}

// Call this after profile.php is loaded (especially if using AJAX)
attachProfileEventListeners();