document.addEventListener('content-loaded', e => {
  if (!e.detail.includes('settings.php')) return;
  initSettings();
});

function initSettings() {
  const form = document.getElementById('settingsForm');
  const upload = document.getElementById('profileUpload');
  const preview = document.getElementById('profilePreview');
  const resetBtn = document.querySelector('.set-btn-reset');

  // Preview profile pic
  upload?.addEventListener('change', () => {
    const f = upload.files[0];
    if (!f) return;
    
    const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    if (!validTypes.includes(f.type)) {
      Swal.fire({
        icon: 'error',
        title: 'Invalid File Type',
        text: 'Please upload a valid image file (JPG, PNG, GIF)',
        confirmButtonColor: '#A50000'
      });
      upload.value = '';
      return;
    }
    
    if (f.size > 2 * 1024 * 1024) {
      Swal.fire({
        icon: 'error',
        title: 'File Too Large',
        text: 'Image must be less than 2MB',
        confirmButtonColor: '#A50000'
      });
      upload.value = '';
      return;
    }
    
    const reader = new FileReader();
    reader.onload = e => preview.src = e.target.result;
    reader.readAsDataURL(f);
  });

  // Reset Form Button
  resetBtn?.addEventListener('click', () => {
    Swal.fire({
      title: 'Reset Form?',
      text: 'This will discard all unsaved changes',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#A50000',
      cancelButtonColor: '#6c757d',
      confirmButtonText: 'Yes, reset it',
      cancelButtonText: 'Cancel'
    }).then((result) => {
      if (result.isConfirmed) {
        form.reset();
        document.getElementById('passwordStrengthContainer').style.display = 'none';
        document.getElementById('passwordRequirements').style.display = 'none';
        document.getElementById('passwordMatch').style.display = 'none';
        $('#main-content').load('settings.php');
      }
    });
  });

  // Save settings form
  form?.addEventListener('submit', async e => {
    e.preventDefault();

    const currentPassword = document.getElementById('currentPassword')?.value.trim();
    const newPassword = document.getElementById('newPassword')?.value.trim();
    const confirmPass = document.getElementById('confirmPass')?.value.trim();

    // Check if trying to change password
    const isPasswordChange = newPassword || confirmPass || currentPassword;

    if (isPasswordChange) {
      if (!currentPassword) {
        Swal.fire({
          icon: 'warning',
          title: 'Current Password Required',
          text: 'Please enter your current password to change it',
          confirmButtonColor: '#A50000'
        });
        document.getElementById('currentPassword').focus();
        return;
      }
      
      if (!newPassword) {
        Swal.fire({
          icon: 'warning',
          title: 'New Password Required',
          text: 'Please enter a new password',
          confirmButtonColor: '#A50000'
        });
        return;
      }
      
      if (newPassword !== confirmPass) {
        Swal.fire({
          icon: 'error',
          title: 'Passwords Do Not Match',
          text: 'Please make sure both password fields are the same',
          confirmButtonColor: '#A50000'
        });
        return;
      }
      
      if (newPassword.length < 6) {
        Swal.fire({
          icon: 'warning',
          title: 'Password Too Short',
          text: 'Password must be at least 6 characters long',
          confirmButtonColor: '#A50000'
        });
        return;
      }
    }

    const fd = new FormData(form);
    if (upload?.files[0]) fd.append('profile_picture', upload.files[0]);
    
    // Add passwords to form data
    if (currentPassword) fd.append('current_password', currentPassword);
    if (newPassword) fd.append('new_password', newPassword);
    
    fd.append('action', 'update');

    Swal.fire({
      title: 'Saving Changes...',
      html: 'Please wait',
      allowOutsideClick: false,
      didOpen: () => {
        Swal.showLoading();
      }
    });

    try {
      const r = await fetch('../api/settings/update_settings.php', {
        method: 'POST',
        body: fd
      });
      
      const text = await r.text();
      let data;
      
      try {
        data = JSON.parse(text);
      } catch {
        data = { success: false, message: text };
      }

      Swal.close();

      if (data.success) {
        if (isPasswordChange) {
          Swal.fire({
            icon: 'success',
            title: '🔒 Password Changed!',
            text: 'Your password has been updated successfully',
            confirmButtonColor: '#A50000'
          }).then(() => {
            document.getElementById('currentPassword').value = '';
            document.getElementById('newPassword').value = '';
            document.getElementById('confirmPass').value = '';
            document.getElementById('passwordStrengthContainer').style.display = 'none';
            document.getElementById('passwordRequirements').style.display = 'none';
            document.getElementById('passwordMatch').style.display = 'none';
            $('#main-content').load('settings.php');
          });
        } else {
          Swal.fire({
            icon: 'success',
            title: 'Profile Updated!',
            text: data.message || 'Your profile has been updated successfully',
            confirmButtonColor: '#A50000',
            timer: 2000
          }).then(() => {
            $('#main-content').load('settings.php');
          });
        }
      } else {
        if (data.message?.includes('Current password is incorrect')) {
          Swal.fire({
            icon: 'error',
            title: 'Incorrect Current Password',
            text: 'The current password you entered is incorrect',
            confirmButtonColor: '#A50000'
          }).then(() => {
            document.getElementById('currentPassword').value = '';
            document.getElementById('currentPassword').focus();
          });
        } else {
          Swal.fire({
            icon: 'error',
            title: 'Update Failed',
            text: data.message || 'Unable to save settings',
            confirmButtonColor: '#A50000'
          });
        }
      }
    } catch (err) {
      Swal.close();
      console.error(err);
      Swal.fire({
        icon: 'error',
        title: 'Connection Error',
        text: 'Unable to save settings. Please try again.',
        confirmButtonColor: '#A50000'
      });
    }
  });
}