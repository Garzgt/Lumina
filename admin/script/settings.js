document.addEventListener('content-loaded', e => {
  if (!e.detail.includes('settings.php')) return;
  initSettings();
});

function initSettings() {
  const form = document.getElementById('settingsForm');
  const upload = document.getElementById('profileUpload');
  const preview = document.getElementById('profilePreview');
  const resetBtn = document.querySelector('.set-btn-reset');

  // --- Preview profile pic
  upload?.addEventListener('change', () => {
    const f = upload.files[0];
    if (!f) return;
    
    // Validate file type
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
    
    // Validate file size (max 2MB)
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

  // --- Reset Form Button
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
        // Reset form fields
        form.reset();
        
        // Hide password strength indicators
        document.getElementById('passwordStrengthContainer').style.display = 'none';
        document.getElementById('passwordRequirements').style.display = 'none';
        document.getElementById('passwordMatch').style.display = 'none';
        
        // Reload settings page content
        $('#main-content').load('settings.php');
      }
    });
  });

  // --- Save settings form
  form?.addEventListener('submit', async e => {
    e.preventDefault();

    const currentPassword = document.getElementById('currentPassword')?.value.trim();
    const newPassword = document.getElementById('newPassword')?.value.trim();
    const confirmPassword = document.getElementById('confirmPassword')?.value.trim();

    // Determine if this is a password change or just profile update
    const isPasswordChange = newPassword || confirmPassword || currentPassword;

    // === PASSWORD VALIDATION (only if changing password) ===
    if (isPasswordChange) {
      
      // Check if current password is provided
      if (!currentPassword) {
        Swal.fire({
          icon: 'warning',
          title: 'Current Password Required',
          text: 'Please enter your current password to change it',
          confirmButtonColor: '#A50000',
          customClass: {
            confirmButton: 'swal-btn-pulse'
          }
        });
        document.getElementById('currentPassword').focus();
        return;
      }
      
      // Check if new password is provided
      if (!newPassword) {
        Swal.fire({
          icon: 'warning',
          title: 'New Password Required',
          text: 'Please enter a new password',
          confirmButtonColor: '#A50000'
        });
        document.getElementById('newPassword').focus();
        return;
      }
      
      // Check if passwords match
      if (newPassword !== confirmPassword) {
        Swal.fire({
          icon: 'error',
          title: 'Passwords Do Not Match',
          html: '<p>Please make sure both password fields are the same</p>',
          confirmButtonColor: '#A50000',
          footer: '<span style="color: #dc3545;">⚠️ New Password and Confirm Password must match</span>'
        });
        document.getElementById('confirmPassword').focus();
        return;
      }
      
      // Check password length
      if (newPassword.length < 6) {
        Swal.fire({
          icon: 'warning',
          title: 'Password Too Short',
          text: 'Password must be at least 6 characters long',
          confirmButtonColor: '#A50000'
        });
        document.getElementById('newPassword').focus();
        return;
      }
      
      // Check password strength requirements
      const hasUpper = /[A-Z]/.test(newPassword);
      const hasNumber = /[0-9]/.test(newPassword);
      const hasSpecial = /[!@#$%^&*(),.?":{}|<>_\-+=\[\]\\\/`~]/.test(newPassword);
      
      if (!hasUpper || !hasNumber || !hasSpecial) {
        Swal.fire({
          icon: 'warning',
          title: 'Weak Password',
          html: `
            <div style="text-align: left; padding: 10px;">
              <p style="margin-bottom: 15px;">Password must contain:</p>
              <ul style="list-style: none; padding: 0;">
                <li style="margin: 8px 0; ${hasUpper ? 'color: #28a745;' : 'color: #dc3545;'}">
                  <i class="bi bi-${hasUpper ? 'check-circle-fill' : 'x-circle-fill'}"></i>
                  At least one uppercase letter (A-Z)
                </li>
                <li style="margin: 8px 0; ${hasNumber ? 'color: #28a745;' : 'color: #dc3545;'}">
                  <i class="bi bi-${hasNumber ? 'check-circle-fill' : 'x-circle-fill'}"></i>
                  At least one number (0-9)
                </li>
                <li style="margin: 8px 0; ${hasSpecial ? 'color: #28a745;' : 'color: #dc3545;'}">
                  <i class="bi bi-${hasSpecial ? 'check-circle-fill' : 'x-circle-fill'}"></i>
                  At least one special character (!@#$%...)
                </li>
              </ul>
            </div>
          `,
          confirmButtonColor: '#A50000'
        });
        document.getElementById('newPassword').focus();
        return;
      }
    }

    // === BUILD FORM DATA ===
    const fd = new FormData(form);
    
    // Add profile picture if uploaded
    if (upload?.files[0]) {
      fd.append('profile_picture', upload.files[0]);
    }
    
    // Add current password if provided
    if (currentPassword) {
      fd.append('current_password', currentPassword);
    }
    
    // Add new password if provided
    if (newPassword) {
      fd.append('new_password', newPassword);
    }
    
    fd.append('action', 'update');

    // === SUBMIT WITH LOADING ===
    Swal.fire({
      title: 'Saving Changes...',
      html: '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div><p style="margin-top: 15px;">Please wait while we update your settings</p>',
      allowOutsideClick: false,
      showConfirmButton: false,
      didOpen: () => {
        Swal.showLoading();
      }
    });

    try {
      const response = await fetch('../api/settings/update_settings.php', {
        method: 'POST',
        body: fd
      });
      
      // Get response as JSON
      let data;
      const contentType = response.headers.get('content-type');
      
      if (contentType && contentType.includes('application/json')) {
        data = await response.json();
      } else {
        // If not JSON, try to parse as text
        const text = await response.text();
        console.error('Non-JSON response:', text);
        data = { 
          success: false, 
          message: 'Server returned an unexpected response. Please try again.' 
        };
      }

      // Close loading dialog
      Swal.close();

      // === HANDLE SUCCESS ===
      if (data.success) {
        
        if (isPasswordChange) {
          // === PASSWORD CHANGE SUCCESS ===
          Swal.fire({
            icon: 'success',
            title: '🔒 Password Changed Successfully!',
            html: `
              <div style="text-align: left; padding: 20px;">
                <p style="margin-bottom: 15px; text-align: center;"><strong>Your password has been securely updated.</strong></p>
                <div style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); padding: 20px; border-radius: 10px; border-left: 5px solid #28a745;">
                  <p style="margin: 0 0 15px 0; font-size: 15px; font-weight: 600;">
                    <i class="bi bi-shield-check" style="color: #28a745; font-size: 20px;"></i> Security Tips:
                  </p>
                  <ul style="margin: 0; padding-left: 25px; font-size: 14px; line-height: 2;">
                    <li><strong>Never share</strong> your password with anyone</li>
                    <li><strong>Use a unique</strong> password for this account</li>
                    <li><strong>Change regularly</strong> (every 3-6 months)</li>
                    <li><strong>Always log out</strong> when using shared devices</li>
                    <li><strong>Enable 2FA</strong> if available for extra security</li>
                  </ul>
                </div>
                <div style="margin-top: 15px; padding: 12px; background: #fff3cd; border-radius: 8px; text-align: center;">
                  <small style="color: #856404;">
                    <i class="bi bi-info-circle"></i> 
                    You may need to log in again on other devices
                  </small>
                </div>
              </div>
            `,
            confirmButtonText: 'Got it!',
            confirmButtonColor: '#28a745',
            allowOutsideClick: false,
            width: '600px',
            customClass: {
              popup: 'animated-popup',
              confirmButton: 'swal-btn-success'
            }
          }).then(() => {
            // Clear password fields
            document.getElementById('currentPassword').value = '';
            document.getElementById('newPassword').value = '';
            document.getElementById('confirmPassword').value = '';
            
            // Hide strength indicators
            document.getElementById('passwordStrengthContainer').style.display = 'none';
            document.getElementById('passwordRequirements').style.display = 'none';
            document.getElementById('passwordMatch').style.display = 'none';
            
            // Reload settings page content
            $('#main-content').load('settings.php');
          });
          
        } else {
          // === PROFILE UPDATE SUCCESS ===
          Swal.fire({
            icon: 'success',
            title: '✅ Profile Updated!',
            text: data.message || 'Your profile information has been updated successfully',
            confirmButtonColor: '#A50000',
            timer: 2500,
            showConfirmButton: true,
            timerProgressBar: true
          }).then(() => {
            // Reload settings page content
            $('#main-content').load('settings.php');
          });
        }
        
      } else {
        // === HANDLE ERRORS ===
        
        // Special handling for wrong current password
        if (data.error_type === 'wrong_current_password' || data.message.includes('Current password is incorrect')) {
          Swal.fire({
            icon: 'error',
            title: '🔐 Incorrect Current Password',
            html: `
              <div style="text-align: center; padding: 15px;">
                <p style="font-size: 16px; margin-bottom: 15px; color: #dc3545;">
                  <strong>The current password you entered is incorrect.</strong>
                </p>
                <div style="background: #f8d7da; padding: 15px; border-radius: 8px; border-left: 4px solid #dc3545; text-align: left;">
                  <p style="margin: 0 0 10px 0; font-size: 14px; color: #721c24;">
                    <i class="bi bi-exclamation-triangle-fill"></i> <strong>Security Notice:</strong>
                  </p>
                  <ul style="margin: 0; padding-left: 20px; font-size: 13px; color: #721c24; line-height: 1.8;">
                    <li>Make sure CAPS LOCK is off</li>
                    <li>Check for typing errors</li>
                    <li>Passwords are case-sensitive</li>
                  </ul>
                </div>
                <p style="margin-top: 15px; font-size: 13px; color: #6c757d;">
                  Forgot your password? 
                  <a href="#" style="color: #A50000; font-weight: 600;">Reset it here</a>
                </p>
              </div>
            `,
            confirmButtonText: 'Try Again',
            confirmButtonColor: '#A50000',
            allowOutsideClick: false,
            customClass: {
              popup: 'error-shake'
            },
            didOpen: () => {
              // Add shake animation
              const popup = Swal.getPopup();
              popup.classList.add('swal2-shake');
            }
          }).then(() => {
            // Focus on current password field
            document.getElementById('currentPassword').value = '';
            document.getElementById('currentPassword').focus();
          });
          
        } else {
          // Generic error
          Swal.fire({
            icon: 'error',
            title: 'Update Failed',
            html: `
              <div style="text-align: center;">
                <p style="font-size: 16px; margin-bottom: 10px;">${data.message || 'Unable to save settings'}</p>
                <small style="color: #6c757d;">Please try again or contact support if the issue persists.</small>
              </div>
            `,
            confirmButtonColor: '#A50000',
            footer: '<span style="color: #999;">Error occurred while processing your request</span>'
          });
        }
      }
      
    } catch (err) {
      // === CONNECTION ERROR ===
      Swal.close();
      console.error('Settings update error:', err);
      
      Swal.fire({
        icon: 'error',
        title: '⚠️ Connection Error',
        html: `
          <div style="text-align: center; padding: 15px;">
            <p style="font-size: 16px; margin-bottom: 15px;">
              Unable to connect to the server
            </p>
            <div style="background: #fff3cd; padding: 15px; border-radius: 8px;">
              <p style="margin: 0; font-size: 14px; color: #856404;">
                <i class="bi bi-wifi-off"></i> Please check your internet connection and try again
              </p>
            </div>
          </div>
        `,
        confirmButtonText: 'Retry',
        confirmButtonColor: '#A50000',
        showCancelButton: true,
        cancelButtonText: 'Cancel',
        cancelButtonColor: '#6c757d'
      }).then((result) => {
        if (result.isConfirmed) {
          // Retry submission
          form.dispatchEvent(new Event('submit'));
        }
      });
    }
  });
}