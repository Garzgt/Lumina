// student/script/profile.js
// 🔐 PASSWORD SECURITY FEATURES

function attachProfileEvents() {
  console.log('🔐 Attaching profile events...');
  
  // ===== ELEMENTS =====
  const changeBtn = document.getElementById('changePhotoBtn');
  const photoInput = document.getElementById('profilePhotoInput');
  const photoForm = document.getElementById('profilePhotoForm');
  const photoPreview = document.getElementById('profilePhotoPreview');
  const passwordForm = document.getElementById('profilePasswordForm');
  const oldPassword = document.getElementById('oldPassword');
  const newPassword = document.getElementById('newPassword');
  const confirmPassword = document.getElementById('confirmPassword');
  const updatePasswordBtn = document.getElementById('updatePasswordBtn');
  
  // Password strength elements
  const strengthBar = document.getElementById('studStrengthBar');
  const strengthText = document.getElementById('studStrengthText');
  const passwordMatch = document.getElementById('studPasswordMatch');
  
  // Requirement elements
  const reqLength = document.getElementById('stud-req-length');
  const reqUpper = document.getElementById('stud-req-upper');
  const reqNumber = document.getElementById('stud-req-number');
  const reqSpecial = document.getElementById('stud-req-special');

  // ===== PHOTO UPLOAD =====
  if (changeBtn && photoInput) {
    changeBtn.onclick = () => photoInput.click();
  }

  if (photoInput && photoPreview) {
    photoInput.onchange = function() {
      const file = this.files[0];
      if (file && file.type.startsWith('image/')) {
        const reader = new FileReader();
        reader.onload = (e) => photoPreview.src = e.target.result;
        reader.readAsDataURL(file);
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
      
      Swal.fire({
        title: 'Uploading...',
        html: 'Please wait',
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading()
      });
      
      fetch('profile.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
          Swal.fire({
            icon: data.success ? 'success' : 'error',
            title: data.success ? 'Photo Updated!' : 'Upload Failed',
            text: data.message || '',
            confirmButtonColor: '#A50000'
          });
        })
        .catch(() => {
          Swal.fire({
            icon: 'error',
            title: 'Upload Failed',
            text: 'Please try again.',
            confirmButtonColor: '#A50000'
          });
        });
    };
  }

  // ===== 🔐 PASSWORD TOGGLE (SHOW/HIDE) =====
  document.querySelectorAll('.stud-password-toggle-btn').forEach(btn => {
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

  // ===== 🔐 PASSWORD STRENGTH CHECKER =====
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
    
    strengthBar.className = 'stud-strength-fill';
    strengthText.className = 'stud-strength-text';
    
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

  // ===== 🔐 PASSWORD MATCH CHECKER =====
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

  // ===== 🔐 PASSWORD FORM SUBMISSION =====
  if (passwordForm) {
    passwordForm.onsubmit = function(e) {
      e.preventDefault();
      
      const oldVal = oldPassword?.value.trim() || '';
      const newVal = newPassword?.value.trim() || '';
      const confirmVal = confirmPassword?.value.trim() || '';
      
      if (!oldVal || !newVal || !confirmVal) {
        Swal.fire({ 
          icon: 'warning', 
          title: 'Missing Fields',
          text: 'All password fields are required.',
          confirmButtonColor: '#A50000'
        });
        return;
      }
      
      const hasLength = newVal.length >= 6;
      const hasUpper = /[A-Z]/.test(newVal);
      const hasNumber = /[0-9]/.test(newVal);
      const hasSpecial = /[!@#$%^&*(),.?":{}|<>_\-+=\[\]\\\/`~]/.test(newVal);
      
      if (!hasLength || !hasUpper || !hasNumber || !hasSpecial) {
        Swal.fire({ 
          icon: 'warning', 
          title: 'Weak Password',
          html: 'Password must contain:<br>• At least 6 characters<br>• One uppercase letter<br>• One number<br>• One special character',
          confirmButtonColor: '#A50000'
        });
        return;
      }
      
      if (newVal !== confirmVal) {
        Swal.fire({ 
          icon: 'warning', 
          title: 'Mismatch',
          text: 'Passwords do not match.',
          confirmButtonColor: '#A50000'
        });
        return;
      }
      
      if (updatePasswordBtn) {
        updatePasswordBtn.disabled = true;
        updatePasswordBtn.innerHTML = '<i class="bi bi-hourglass-split me-2"></i> Updating...';
      }
      
      Swal.fire({
        title: 'Updating...',
        html: 'Please wait',
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading()
      });
      
      fetch('profile.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `action=change_password&old_password=${encodeURIComponent(oldVal)}&new_password=${encodeURIComponent(newVal)}&confirm_password=${encodeURIComponent(confirmVal)}`
      })
      .then(res => res.json())
      .then(data => {
        if (updatePasswordBtn) {
          updatePasswordBtn.disabled = false;
          updatePasswordBtn.innerHTML = '<i class="bi bi-shield-check me-2"></i> Update Password';
        }
        
        if (data.success) {
          Swal.fire({
            icon: 'success',
            title: '🔒 Password Updated!',
            text: 'Your password has been changed.',
            confirmButtonColor: '#A50000'
          });
          
          // Reset form
          if (oldPassword) oldPassword.value = '';
          if (newPassword) newPassword.value = '';
          if (confirmPassword) confirmPassword.value = '';
          
          if (strengthBar) strengthBar.className = 'stud-strength-fill';
          if (strengthText) {
            strengthText.className = 'stud-strength-text text-muted';
            strengthText.textContent = 'Enter a password';
          }
          if (passwordMatch) {
            passwordMatch.classList.add('d-none');
            passwordMatch.classList.remove('match', 'no-match');
          }
          
          [reqLength, reqUpper, reqNumber, reqSpecial].forEach(req => {
            if (req) {
              req.classList.remove('valid');
              const icon = req.querySelector('i');
              if (icon) icon.className = 'bi bi-circle';
            }
          });
          
        } else {
          Swal.fire({
            icon: 'error',
            title: 'Failed',
            text: data.message || 'Please try again.',
            confirmButtonColor: '#A50000'
          });
        }
      })
      .catch(() => {
        if (updatePasswordBtn) {
          updatePasswordBtn.disabled = false;
          updatePasswordBtn.innerHTML = '<i class="bi bi-shield-check me-2"></i> Update Password';
        }
        Swal.fire({
          icon: 'error',
          title: 'Error',
          text: 'Connection failed. Please try again.',
          confirmButtonColor: '#A50000'
        });
      });
    };
  }

  console.log('✅ Profile events attached');
}

// ===== INITIALIZATION =====
document.addEventListener('DOMContentLoaded', attachProfileEvents);

document.addEventListener('content-loaded', function(e) {
  if (e.detail && e.detail.includes('profile.php')) {
    setTimeout(attachProfileEvents, 50);
  }
});

window.attachProfileEvents = attachProfileEvents;

if (document.readyState === 'complete' || document.readyState === 'interactive') {
  setTimeout(attachProfileEvents, 100);
}