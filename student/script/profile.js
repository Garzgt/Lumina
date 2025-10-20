// student/script/profile.js

function attachProfileEvents() {
  const changeBtn = document.getElementById('changePhotoBtn');
  const photoInput = document.getElementById('profilePhotoInput');
  const photoForm = document.getElementById('profilePhotoForm');
  const photoPreview = document.getElementById('profilePhotoPreview');
  const passwordForm = document.getElementById('profilePasswordForm');
  const oldPassword = document.getElementById('oldPassword');
  const newPassword = document.getElementById('newPassword');
  const confirmPassword = document.getElementById('confirmPassword');

  if (changeBtn && photoInput) {
    changeBtn.onclick = function() {
      photoInput.click();
    };
  }

  if (photoInput && photoPreview) {
    photoInput.onchange = function() {
      const file = this.files[0];
      if (file && file.type.startsWith('image/')) {
        const reader = new FileReader();
        reader.onload = function(e) {
          photoPreview.src = e.target.result;
        };
        reader.readAsDataURL(file);
        // Auto-submit photo form
        if (photoForm) photoForm.dispatchEvent(new Event('submit'));
      }
    };
  }

  if (photoForm) {
    photoForm.onsubmit = function(e) {
      e.preventDefault();
      if (!photoInput.files[0]) return;
      const formData = new FormData();
      formData.append('profile_photo', photoInput.files[0]);
      formData.append('action', 'upload_photo');
      fetch('profile.php', {
        method: 'POST',
        body: formData
      })
      .then(res => res.json())
      .then(data => {
        Swal.fire({
          icon: data.success ? 'success' : 'error',
          title: data.success ? 'Photo updated!' : 'Upload failed',
          text: data.message || (data.success ? '' : 'Please try again.')
        });
      });
    };
  }

  if (passwordForm) {
    passwordForm.onsubmit = function(e) {
      e.preventDefault();
      const oldVal = oldPassword.value.trim();
      const newVal = newPassword.value.trim();
      const confirmVal = confirmPassword.value.trim();
      if (!oldVal || !newVal || !confirmVal) {
        Swal.fire({ icon: 'warning', title: 'All password fields are required.' });
        return;
      }
      fetch('profile.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'action=change_password'
          + '&old_password=' + encodeURIComponent(oldVal)
          + '&new_password=' + encodeURIComponent(newVal)
          + '&confirm_password=' + encodeURIComponent(confirmVal)
      })
      .then(res => res.json())
      .then(data => {
        Swal.fire({
          icon: data.success ? 'success' : 'error',
          title: data.success ? 'Password updated!' : 'Update failed',
          text: data.message || (data.success ? '' : 'Please try again.')
        });
        if (data.success) {
          oldPassword.value = '';
          newPassword.value = '';
          confirmPassword.value = '';
        }
      });
    };
  }
}

// For AJAX navigation: re-attach events every time profile.php is loaded
if (window.attachProfileEvents) window.attachProfileEvents = attachProfileEvents;
else document.addEventListener('DOMContentLoaded', attachProfileEvents);

document.addEventListener('content-loaded', function(e) {
  if (e.detail && e.detail.includes('profile.php')) {
    attachProfileEvents();
  }
});