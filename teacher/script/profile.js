// teacher/script/profile.js
// 🔐 UPDATED WITH PASSWORD SECURITY FEATURES

console.log('🔐 Teacher profile.js loaded with security features');

function attachProfileEventListeners() {
  
  // ============================================
  // PROFILE UPDATE
  // ============================================
  const profileForm = document.getElementById('profileForm');
  if (profileForm) {
    profileForm.onsubmit = function(e) {
      e.preventDefault();
      
      const submitBtn = this.querySelector('button[type="submit"]');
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
  // PROFILE PICTURE UPDATE
  // ============================================
  const profilePicForm = document.getElementById('profilePicForm');
  const profilePicInput = document.getElementById('profile_picture');
  const profileImagePreview = document.getElementById('profileImagePreview');
  
  if (profilePicInput) {
    profilePicInput.addEventListener('change', function(e) {
      const file = e.target.files[0];
      if (file) {
        const reader = new FileReader();
        reader.onload = (event) => profileImagePreview.src = event.target.result;
        reader.readAsDataURL(file);
        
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
          
          const img = document.querySelector('.teach-profile-pic-img');
          if (img) {
            const match = img.src.match(/id=(\d+)/);
            if (match) {
              img.src = 'profile_pic.php?id=' + match[1] + '&t=' + Date.now();
            }
          }
          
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
  // 🔐 PASSWORD TOGGLE (SHOW/HIDE)
  // ============================================
  document.querySelectorAll('.teach-profile-password-toggle').forEach(btn => {
    btn.onclick = function(e) {
      e.preventDefault();
      e.stopPropagation();
      
      const targetId = this.getAttribute('data-target');
      const input = document.getElementById(targetId);
      const icon = this.querySelector('i');
      
      if (!input || !icon) return;
      
      if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('bi-eye');
        icon.classList.add('bi-eye-slash');
      } else {
        input.type = 'password';
        icon.classList.remove('bi-eye-slash');
        icon.classList.add('bi-eye');
      }
    };
  });

  // ============================================
  // 🔐 PASSWORD STRENGTH CHECKER
  // ============================================
  const newPassword = document.getElementById('new_password');
  const confirmPassword = document.getElementById('confirm_password');
  const strengthBar = document.getElementById('teachStrengthBar');
  const strengthText = document.getElementById('teachStrengthText');
  const passwordMatch = document.getElementById('teachPasswordMatch');
  
  const reqLength = document.getElementById('teach-req-length');
  const reqUpper = document.getElementById('teach-req-upper');
  const reqNumber = document.getElementById('teach-req-number');
  const reqSpecial = document.getElementById('teach-req-special');

  function updateRequirement(element, isValid) {
    if (!element) return;
    const icon = element.querySelector('i');
    if (isValid) {
      element.classList.add('valid');
      if (icon) icon.className = 'bi bi-check-circle-fill';
    } else {
      element.classList.remove('valid');
      if (icon) icon.className = 'bi bi-circle';
    }
  }

  function checkPasswordStrength() {
    if (!newPassword || !strengthBar || !strengthText) return;
    
    const password = newPassword.value;
    const hasLength = password.length >= 6;
    const hasUpper = /[A-Z]/.test(password);
    const hasNumber = /[0-9]/.test(password);
    const hasSpecial = /[!@#$%^&*(),.?":{}|<>_\-+=\[\]\\\/`~]/.test(password);
    
    updateRequirement(reqLength, hasLength);
    updateRequirement(reqUpper, hasUpper);
    updateRequirement(reqNumber, hasNumber);
    updateRequirement(reqSpecial, hasSpecial);
    
    let strength = [hasLength, hasUpper, hasNumber, hasSpecial].filter(Boolean).length;
    
    strengthBar.className = 'teach-strength-fill';
    strengthText.className = 'teach-strength-text';
    
    if (password.length === 0) {
      strengthText.textContent = 'Enter a password';
      strengthText.classList.add('text-muted');
    } else if (strength <= 1) {
      strengthBar.classList.add('weak');
      strengthText.textContent = '😰 Weak - easily guessed';
      strengthText.classList.add('weak');
    } else if (strength === 2) {
      strengthBar.classList.add('fair');
      strengthText.textContent = '😐 Fair - could be stronger';
      strengthText.classList.add('fair');
    } else if (strength === 3) {
      strengthBar.classList.add('good');
      strengthText.textContent = '😊 Good - almost there!';
      strengthText.classList.add('good');
    } else {
      strengthBar.classList.add('strong');
      strengthText.textContent = '🔒 Strong - excellent!';
      strengthText.classList.add('strong');
    }
    
    checkPasswordMatch();
  }

  // ============================================
  // 🔐 PASSWORD MATCH CHECKER
  // ============================================
  function checkPasswordMatch() {
    if (!passwordMatch || !newPassword || !confirmPassword) return;
    
    const pass = newPassword.value;
    const confirm = confirmPassword.value;
    
    if (!confirm) {
      passwordMatch.classList.add('d-none');
      passwordMatch.classList.remove('match', 'no-match');
      return;
    }
    
    passwordMatch.classList.remove('d-none');
    
    if (pass === confirm) {
      passwordMatch.classList.add('match');
      passwordMatch.classList.remove('no-match');
      passwordMatch.innerHTML = '<i class="bi bi-check-circle-fill"></i> <span>Passwords match</span>';
    } else {
      passwordMatch.classList.add('no-match');
      passwordMatch.classList.remove('match');
      passwordMatch.innerHTML = '<i class="bi bi-x-circle-fill"></i> <span>Passwords do not match</span>';
    }
  }

  if (newPassword) {
    newPassword.addEventListener('input', checkPasswordStrength);
  }
  
  if (confirmPassword) {
    confirmPassword.addEventListener('input', checkPasswordMatch);
  }

  // ============================================
  // 🔐 PASSWORD FORM SUBMISSION (ENHANCED)
  // ============================================
  const passwordForm = document.getElementById('passwordForm');
  const changePasswordBtn = document.getElementById('changePasswordBtn');
  
  if (passwordForm) {
    passwordForm.onsubmit = function(e) {
      e.preventDefault();
      
      const currentPass = document.getElementById('current_password')?.value.trim() || '';
      const newPass = newPassword?.value.trim() || '';
      const confirmPass = confirmPassword?.value.trim() || '';
      
      // Validation: All fields required
      if (!currentPass || !newPass || !confirmPass) {
        Swal.fire({ 
          icon: 'warning', 
          title: 'Missing Fields',
          text: 'All password fields are required.',
          confirmButtonColor: '#A50000'
        });
        return;
      }
      
      // Validation: Check password strength
      const hasLength = newPass.length >= 6;
      const hasUpper = /[A-Z]/.test(newPass);
      const hasNumber = /[0-9]/.test(newPass);
      const hasSpecial = /[!@#$%^&*(),.?":{}|<>_\-+=\[\]\\\/`~]/.test(newPass);
      
      if (!hasLength || !hasUpper || !hasNumber || !hasSpecial) {
        Swal.fire({ 
          icon: 'warning', 
          title: 'Weak Password',
          html: 'Password must contain:<br>• At least 6 characters<br>• One uppercase letter<br>• One number<br>• One special character',
          confirmButtonColor: '#A50000'
        });
        return;
      }
      
      // Validation: Passwords match
      if (newPass !== confirmPass) {
        Swal.fire({ 
          icon: 'warning', 
          title: 'Mismatch',
          text: 'New passwords do not match.',
          confirmButtonColor: '#A50000'
        });
        return;
      }
      
      const submitBtn = changePasswordBtn || this.querySelector('button[type="submit"]');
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
        if (data.success) {
          Swal.fire({
            icon: 'success',
            title: '🔒 Password Changed!',
            text: data.message || 'Your password has been updated successfully.',
            confirmButtonColor: '#A50000'
          }).then(() => {
            // Reset form
            passwordForm.reset();
            
            // Reset strength indicators
            if (strengthBar) strengthBar.className = 'teach-strength-fill';
            if (strengthText) {
              strengthText.className = 'teach-strength-text text-muted';
              strengthText.textContent = 'Enter a password';
            }
            if (passwordMatch) {
              passwordMatch.classList.add('d-none');
              passwordMatch.classList.remove('match', 'no-match');
            }
            
            // Reset requirements
            [reqLength, reqUpper, reqNumber, reqSpecial].forEach(req => {
              if (req) {
                req.classList.remove('valid');
                const icon = req.querySelector('i');
                if (icon) icon.className = 'bi bi-circle';
              }
            });
          });
        } else {
          Swal.fire({
            icon: 'error',
            title: 'Change Failed',
            text: data.message || 'Please try again.',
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

  console.log('✅ Teacher profile events attached with security features');
}

// ===== INITIALIZATION =====
attachProfileEventListeners();

document.addEventListener('DOMContentLoaded', attachProfileEventListeners);

document.addEventListener('content-loaded', function(e) {
  if (e.detail && e.detail.includes('profile.php')) {
    setTimeout(attachProfileEventListeners, 50);
  }
});

window.attachProfileEventListeners = attachProfileEventListeners;