function attachProfileEventListeners() {
  // Profile update
  const profileForm = document.getElementById('profileForm');
  if (profileForm) {
    profileForm.onsubmit = function(e) {
      e.preventDefault();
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
          text: data.message
        }).then(() => {
          if (data.success) location.reload();
        });
      })
      .catch(() => {
        Swal.fire('Error', 'Network or server error.', 'error');
      });
    };
  }

  // Profile picture update (BLOB, no page reload)
  const profilePicForm = document.getElementById('profilePicForm');
  if (profilePicForm) {
    profilePicForm.onsubmit = function(e) {
      e.preventDefault();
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
          Swal.fire('Error', 'Server error: ' + text, 'error');
          return;
        }
        if (data.success) {
          Swal.fire({
            icon: 'success',
            title: 'Photo Updated!',
            text: data.message
          });
          // Instantly update the image (no reload)
          const img = document.querySelector('.profile-pic img');
          if (img) {
            // Use the same PHP endpoint with a cache-busting timestamp
            img.src = 'profile_pic.php?id=' + img.src.match(/id=(\d+)/)[1] + '&t=' + Date.now();
          }
        } else {
          Swal.fire('Update Failed', data.message, 'error');
        }
      })
      .catch(() => {
        Swal.fire('Error', 'Network or server error.', 'error');
      });
    };
  }

  // Password change
  const passwordForm = document.getElementById('passwordForm');
  if (passwordForm) {
    passwordForm.onsubmit = function(e) {
      e.preventDefault();
      const newPass = document.getElementById('new_password').value;
      const confirmPass = document.getElementById('confirm_password').value;
      if (newPass !== confirmPass) {
        Swal.fire('Error', 'New passwords do not match.', 'error');
        return;
      }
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
          text: data.message
        }).then(() => {
          if (data.success) passwordForm.reset();
        });
      })
      .catch(() => {
        Swal.fire('Error', 'Network or server error.', 'error');
      });
    };
  }
}

// Call this after profile.php is loaded (especially if using AJAX)
attachProfileEventListeners();