<!-- ========================= -->
<!-- LUMINA REGISTER MODAL - WITH PASSWORD STRENGTH -->
<!-- ========================= -->
<div class="modal fade" id="registerModal" tabindex="-1" aria-labelledby="registerModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content register-modal">

      <div class="modal-header register-modal-header border-0 pb-0">
        <button type="button" class="btn-close register-close-btn ms-auto" data-bs-dismiss="modal" aria-label="Close" id="registerModalCloseBtn"></button>
      </div>

      <div class="modal-body register-modal-body pt-0">
        <!-- Centered logo -->
        <div class="text-center mb-3">
          <img src="Landing Page/assets/img/lumina_logo.png" alt="Lumina Logo" class="register-logo mb-2">
          <h3 class="register-title text-maroon fw-bold" id="registerModalLabel">Create Your LUMINA Account</h3>
          <p class="register-tagline mb-4">Shining a Light on Academic Excellence</p>
        </div>

        <!-- REGISTRATION FORM -->
        <form id="registerForm" class="register-form" novalidate>
          
          <!-- First Name, Middle Name, Last Name -->
          <div class="row">
            <div class="col-md-4 mb-3">
              <label for="first_name" class="register-label">First Name</label>
              <input type="text" name="first_name" class="form-control register-input" id="first_name"
                placeholder="e.g., Maria" required>
              <div class="register-error invalid-feedback">First name is required.</div>
            </div>
            <div class="col-md-4 mb-3">
              <label for="middle_name" class="register-label">Middle Name</label>
              <input type="text" name="middle_name" class="form-control register-input" id="middle_name"
                placeholder="e.g., Santos">
              <small class="register-hint text-muted">Optional</small>
            </div>
            <div class="col-md-4 mb-3">
              <label for="last_name" class="register-label">Last Name</label>
              <input type="text" name="last_name" class="form-control register-input" id="last_name"
                placeholder="e.g., Dela Cruz" required>
              <div class="register-error invalid-feedback">Last name is required.</div>
            </div>
          </div>

          <!-- University Email -->
          <div class="mb-3">
            <label for="studentNo" class="register-label">University Email</label>
            <div class="input-group register-input-group">
              <input type="text" name="student_no" id="studentNo" class="form-control register-input"
                placeholder="Student Number (e.g., 2023309)" required>
              <span class="input-group-text register-input-addon">@pampangastateu.edu.ph</span>
            </div>
            <small class="register-hint text-muted">Enter your student number only.</small>
          </div>

          <!-- 🔐 PASSWORD WITH STRENGTH INDICATOR -->
          <div class="row">
            <div class="col-md-6 mb-3">
              <label for="register_password" class="register-label">
                <i class="bi bi-lock-fill me-1"></i>Password
              </label>
              <div class="input-group register-input-group">
                <input type="password" name="password" class="form-control register-input" id="register_password"
                       minlength="6" placeholder="Create a strong password" required>
                <button class="btn btn-outline-secondary register-toggle-password" type="button" id="toggleRegisterPassword">
                  <i class="bi bi-eye" id="toggleRegisterPasswordIcon"></i>
                </button>
              </div>
              
              <!-- 🔐 PASSWORD STRENGTH BAR -->
              <div class="password-strength-container mt-2">
                <div class="password-strength-bar">
                  <div id="registerStrengthBar" class="strength-fill"></div>
                </div>
                <small id="registerStrengthText" class="strength-text text-muted">Enter a password</small>
              </div>
              
              <!-- 🔐 PASSWORD REQUIREMENTS CHECKLIST -->
              <div class="password-requirements mt-2">
                <small id="reg-req-length" class="requirement text-muted">
                  <i class="bi bi-circle"></i> At least 6 characters
                </small>
                <small id="reg-req-upper" class="requirement text-muted">
                  <i class="bi bi-circle"></i> One uppercase letter
                </small>
                <small id="reg-req-number" class="requirement text-muted">
                  <i class="bi bi-circle"></i> One number
                </small>
                <small id="reg-req-special" class="requirement text-muted">
                  <i class="bi bi-circle"></i> One special character
                </small>
              </div>
              
              <div class="register-error invalid-feedback">Password must be at least 6 characters long.</div>
            </div>
            
            <div class="col-md-6 mb-3">
              <label for="register_confirm_password" class="register-label">
                <i class="bi bi-check-circle-fill me-1"></i>Confirm Password
              </label>
              <div class="input-group register-input-group">
                <input type="password" name="confirm_password" class="form-control register-input" id="register_confirm_password" 
                       placeholder="Re-enter password" required>
                <button class="btn btn-outline-secondary register-toggle-password" type="button" id="toggleRegisterConfirmPassword">
                  <i class="bi bi-eye" id="toggleRegisterConfirmPasswordIcon"></i>
                </button>
              </div>
              
              <!-- 🔐 PASSWORD MATCH INDICATOR -->
              <small id="registerPasswordMatch" class="text-muted mt-1 d-none">
                <i class="bi bi-check-circle-fill text-success"></i> Passwords match
              </small>
              
              <div class="register-error invalid-feedback">Passwords do not match.</div>
            </div>
          </div>

          <div class="mb-3">
            <label for="campus" class="register-label">Campus</label>
            <select id="campus" name="campus_id" class="form-select register-select" required>
              <option value="">Select Campus</option>
            </select>
            <div class="register-error invalid-feedback">Please select a campus.</div>
          </div>

          <div class="mb-3">
            <label for="department" class="register-label">Department</label>
            <select id="department" name="department_id" class="form-select register-select" required>
              <option value="">Select Department</option>
            </select>
            <div class="register-error invalid-feedback">Please select a department.</div>
          </div>

          <div class="mb-3">
            <label for="course" class="register-label">Course</label>
            <select id="course" name="course_id" class="form-select register-select" required>
              <option value="">Select Course</option>
            </select>
            <div class="register-error invalid-feedback">Please select a course.</div>
          </div>

          <div class="register-checkbox-wrapper mt-3 mb-4">
            <input class="form-check-input register-checkbox" type="checkbox" id="agree" required>
            <label class="form-check-label register-checkbox-label small text-muted" for="agree">
              I confirm that I am an enrolled student of Pampanga State University and
              that the information provided is correct.
            </label>
          </div>

          <button type="submit" class="btn register-submit-btn w-100 fw-semibold">
            <i class="bi bi-person-plus-fill me-2"></i>Register Account
          </button>
        </form>

        <!-- VERIFICATION BOX (initially hidden) -->
        <div id="verificationBox" class="register-verification-box d-none"></div>

      </div>

      <div class="modal-footer register-modal-footer border-0 justify-content-center">
        <p class="register-footer-text small">Already have an account?
          <a href="#" class="register-link link-maroon" data-bs-toggle="modal"
             data-bs-target="#loginModal" data-bs-dismiss="modal">Login Here</a>
        </p>
      </div>
    </div>
  </div>
</div>

<!-- 🔐 PASSWORD STRENGTH STYLES -->
<style>
/* Password Strength Bar */
.password-strength-container {
  padding: 5px 0;
}

.password-strength-bar {
  height: 6px;
  background-color: #e9ecef;
  border-radius: 3px;
  overflow: hidden;
  margin-bottom: 5px;
}

.strength-fill {
  height: 100%;
  width: 0%;
  transition: all 0.3s ease;
  border-radius: 3px;
}

.strength-fill.weak { 
  width: 25%; 
  background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
}

.strength-fill.fair { 
  width: 50%; 
  background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%);
}

.strength-fill.good { 
  width: 75%; 
  background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
}

.strength-fill.strong { 
  width: 100%; 
  background: linear-gradient(135deg, #28a745 0%, #218838 100%);
}

.strength-text {
  font-size: 12px;
  display: block;
  margin-top: 5px;
  font-weight: 600;
}

.strength-text.weak { color: #dc3545 !important; }
.strength-text.fair { color: #ffc107 !important; }
.strength-text.good { color: #17a2b8 !important; }
.strength-text.strong { color: #28a745 !important; }

/* Password Requirements */
.password-requirements {
  display: flex;
  flex-direction: column;
  gap: 4px;
  margin-top: 8px;
}

.password-requirements .requirement {
  display: block;
  font-size: 11px;
  transition: all 0.2s ease;
  padding-left: 2px;
}

.password-requirements .requirement.valid {
  color: #28a745 !important;
  font-weight: 600;
}

.password-requirements .requirement.valid i {
  color: #28a745;
}

.password-requirements .requirement i {
  font-size: 8px;
  margin-right: 6px;
}

/* Password Match Indicator */
#registerPasswordMatch {
  display: block !important;
  font-size: 12px;
  margin-top: 5px;
  font-weight: 600;
}

#registerPasswordMatch.match {
  color: #28a745 !important;
}

#registerPasswordMatch.no-match {
  color: #dc3545 !important;
}

/* Input Focus States */
.register-input:focus {
  border-color: #A50000;
  box-shadow: 0 0 0 0.2rem rgba(165, 0, 0, 0.15);
}
</style>

<script>
// ===============================
// 🔧 LUMINA REGISTER MODAL SCRIPT - WITH PASSWORD STRENGTH
// ===============================
(function() {
  'use strict';

  console.log('🚀 Register Modal Script Loaded (with Password Strength)');

  // ===== 🔐 PASSWORD STRENGTH INDICATOR =====
  const registerPassword = document.getElementById('register_password');
  const registerConfirmPassword = document.getElementById('register_confirm_password');
  const strengthBar = document.getElementById('registerStrengthBar');
  const strengthText = document.getElementById('registerStrengthText');
  const passwordMatch = document.getElementById('registerPasswordMatch');

  // Requirements elements
  const reqLength = document.getElementById('reg-req-length');
  const reqUpper = document.getElementById('reg-req-upper');
  const reqNumber = document.getElementById('reg-req-number');
  const reqSpecial = document.getElementById('reg-req-special');

  // Password strength checker
  if (registerPassword) {
    registerPassword.addEventListener('input', function() {
      const password = this.value;
      
      // Check requirements
      const hasLength = password.length >= 6;
      const hasUpper = /[A-Z]/.test(password);
      const hasNumber = /[0-9]/.test(password);
      const hasSpecial = /[!@#$%^&*(),.?":{}|<>_\-+=\[\]\\\/`~]/.test(password);
      
      // Update requirement indicators
      updateRequirement(reqLength, hasLength);
      updateRequirement(reqUpper, hasUpper);
      updateRequirement(reqNumber, hasNumber);
      updateRequirement(reqSpecial, hasSpecial);
      
      // Calculate strength
      let strength = 0;
      if (hasLength) strength++;
      if (hasUpper) strength++;
      if (hasNumber) strength++;
      if (hasSpecial) strength++;
      
      // Update strength bar
      strengthBar.className = 'strength-fill';
      strengthText.className = 'strength-text';
      
      if (password.length === 0) {
        strengthText.textContent = 'Enter a password';
        strengthText.classList.add('text-muted');
      } else if (strength <= 1) {
        strengthBar.classList.add('weak');
        strengthText.textContent = '😰 Weak password - easily guessed';
        strengthText.classList.add('weak');
      } else if (strength === 2) {
        strengthBar.classList.add('fair');
        strengthText.textContent = '😐 Fair password - could be stronger';
        strengthText.classList.add('fair');
      } else if (strength === 3) {
        strengthBar.classList.add('good');
        strengthText.textContent = '😊 Good password - almost there!';
        strengthText.classList.add('good');
      } else {
        strengthBar.classList.add('strong');
        strengthText.textContent = '🔒 Strong password - excellent!';
        strengthText.classList.add('strong');
      }
      
      // Check password match
      checkPasswordMatch();
    });
  }

  // Update requirement indicator
  function updateRequirement(element, isValid) {
    if (isValid) {
      element.classList.add('valid');
      element.querySelector('i').className = 'bi bi-check-circle-fill';
    } else {
      element.classList.remove('valid');
      element.querySelector('i').className = 'bi bi-circle';
    }
  }

  // Password match checker
  if (registerConfirmPassword) {
    registerConfirmPassword.addEventListener('input', checkPasswordMatch);
  }

  function checkPasswordMatch() {
    const password = registerPassword ? registerPassword.value : '';
    const confirmPass = registerConfirmPassword ? registerConfirmPassword.value : '';
    
    if (!confirmPass) {
      passwordMatch.classList.add('d-none');
      passwordMatch.classList.remove('match', 'no-match');
      return;
    }
    
    passwordMatch.classList.remove('d-none');
    
    if (password === confirmPass) {
      passwordMatch.classList.add('match');
      passwordMatch.classList.remove('no-match');
      passwordMatch.innerHTML = '<i class="bi bi-check-circle-fill text-success"></i> Passwords match';
    } else {
      passwordMatch.classList.add('no-match');
      passwordMatch.classList.remove('match');
      passwordMatch.innerHTML = '<i class="bi bi-x-circle-fill text-danger"></i> Passwords do not match';
    }
  }

  // ===== SHOW/HIDE PASSWORD TOGGLE =====
  const toggleRegisterPassword = document.getElementById('toggleRegisterPassword');
  const toggleRegisterPasswordIcon = document.getElementById('toggleRegisterPasswordIcon');

  if (toggleRegisterPassword && registerPassword && toggleRegisterPasswordIcon) {
    toggleRegisterPassword.addEventListener('click', function () {
      const type = registerPassword.getAttribute('type') === 'password' ? 'text' : 'password';
      registerPassword.setAttribute('type', type);
      
      if (type === 'text') {
        toggleRegisterPasswordIcon.classList.remove('bi-eye');
        toggleRegisterPasswordIcon.classList.add('bi-eye-slash');
      } else {
        toggleRegisterPasswordIcon.classList.remove('bi-eye-slash');
        toggleRegisterPasswordIcon.classList.add('bi-eye');
      }
    });
  }

  const toggleRegisterConfirmPassword = document.getElementById('toggleRegisterConfirmPassword');
  const toggleRegisterConfirmPasswordIcon = document.getElementById('toggleRegisterConfirmPasswordIcon');

  if (toggleRegisterConfirmPassword && registerConfirmPassword && toggleRegisterConfirmPasswordIcon) {
    toggleRegisterConfirmPassword.addEventListener('click', function () {
      const type = registerConfirmPassword.getAttribute('type') === 'password' ? 'text' : 'password';
      registerConfirmPassword.setAttribute('type', type);
      
      if (type === 'text') {
        toggleRegisterConfirmPasswordIcon.classList.remove('bi-eye');
        toggleRegisterConfirmPasswordIcon.classList.add('bi-eye-slash');
      } else {
        toggleRegisterConfirmPasswordIcon.classList.remove('bi-eye-slash');
        toggleRegisterConfirmPasswordIcon.classList.add('bi-eye');
      }
    });
  }

  // ===== FORM VALIDATION AND SUBMISSION =====
  const form = document.getElementById('registerForm');
  const verificationBox = document.getElementById('verificationBox');
  const registerModal = document.getElementById('registerModal');
  const modalCloseBtn = document.getElementById('registerModalCloseBtn');

  let isVerificationMode = false;

  // Prevent modal from closing during verification
  if (registerModal && modalCloseBtn) {
    modalCloseBtn.addEventListener('click', function(e) {
      if (isVerificationMode) {
        e.preventDefault();
        e.stopPropagation();
        Swal.fire({
          icon: 'warning',
          title: 'Verification in Progress',
          text: 'Please complete the verification process or refresh the page to cancel.',
          confirmButtonColor: '#A50000'
        });
      }
    });
  }

  if (!form) {
    console.error('❌ registerForm not found!');
    return;
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    console.log('📝 Form submitted');

    const firstName = document.getElementById('first_name');
    const lastName = document.getElementById('last_name');
    const campus = document.getElementById('campus');
    const dept = document.getElementById('department');
    const course = document.getElementById('course');
    const agree = document.getElementById('agree');
    const minLen = 6;

    let valid = true;

    // First Name check
    if (!firstName.value.trim()) {
      firstName.classList.add('is-invalid');
      valid = false;
      console.log('❌ First name invalid');
    } else {
      firstName.classList.remove('is-invalid');
    }

    // Last Name check
    if (!lastName.value.trim()) {
      lastName.classList.add('is-invalid');
      valid = false;
      console.log('❌ Last name invalid');
    } else {
      lastName.classList.remove('is-invalid');
    }

    // Password length check
    if (registerPassword.value.trim().length < minLen) {
      registerPassword.classList.add('is-invalid');
      valid = false;
      console.log('❌ Password too short');
    } else {
      registerPassword.classList.remove('is-invalid');
    }

    // Password match check
    if (registerPassword.value.trim() !== registerConfirmPassword.value.trim()) {
      registerConfirmPassword.classList.add('is-invalid');
      valid = false;
      console.log('❌ Passwords do not match');
    } else {
      registerConfirmPassword.classList.remove('is-invalid');
    }

    // Campus selection check
    if (!campus.value) {
      campus.classList.add('is-invalid');
      valid = false;
      console.log('❌ Campus not selected');
    } else {
      campus.classList.remove('is-invalid');
    }

    // Department selection check
    if (!dept.value) {
      dept.classList.add('is-invalid');
      valid = false;
      console.log('❌ Department not selected');
    } else {
      dept.classList.remove('is-invalid');
    }

    // Course selection check
    if (!course.value) {
      course.classList.add('is-invalid');
      valid = false;
      console.log('❌ Course not selected');
    } else {
      course.classList.remove('is-invalid');
    }

    // Agreement checkbox validation
    if (!agree.checked) {
      Swal.fire({
        icon: 'warning',
        title: 'Agreement Required',
        html: 'You must confirm that you are an enrolled student of Pampanga State University<br>and that the information provided is correct.',
        confirmButtonColor: '#A50000'
      });
      agree.focus();
      valid = false;
      console.log('❌ Agreement checkbox not checked');
      return;
    }

    if (!valid) {
      console.log('❌ Form validation failed');
      return;
    }

    console.log('✅ Form validation passed');

    // Submit form via fetch
    const formData = new FormData(form);

    Swal.fire({
      title: 'Processing...',
      html: 'Please wait while we create your account',
      allowOutsideClick: false,
      didOpen: () => {
        Swal.showLoading();
      }
    });

    console.log('🌐 Sending registration request...');

    fetch('verifyAccount/register_process.php', {
      method: 'POST',
      body: formData
    })
      .then(res => {
        console.log('📡 Response received:', res.status);
        return res.json();
      })
      .then(data => {
        console.log('📦 Response data:', data);
        Swal.close();
        
        if (data.success) {
          console.log('✅ Registration successful!');
          console.log('📧 Email:', data.email);
          
          form.classList.add('d-none');
          console.log('🙈 Form hidden');

          showVerificationBox(data.email);
          isVerificationMode = true;

          Swal.fire({
            icon: 'success',
            title: 'Registration Successful!',
            html: `A verification code has been sent to<br><strong>${data.email}</strong><br><br>Please check your email and enter the code below.`,
            confirmButtonText: 'OK',
            confirmButtonColor: '#A50000',
            allowOutsideClick: false
          });

        } else {
          console.log('❌ Registration failed:', data.message);
          Swal.fire({
            icon: 'error',
            title: 'Registration Failed',
            text: data.message || 'Something went wrong. Please try again.',
            confirmButtonColor: '#A50000'
          });
        }
      })
      .catch(err => {
        console.error('❌ Fetch error:', err);
        Swal.close();
        Swal.fire({
          icon: 'error',
          title: 'Connection Error',
          text: 'Unable to connect to the server. Please check your internet connection and try again.',
          confirmButtonColor: '#A50000'
        });
      });
  });

  // ===== SHOW VERIFICATION BOX =====
  function showVerificationBox(email) {
    console.log('📧 showVerificationBox called');
    console.log('📧 Email:', email);

    const box = document.getElementById('verificationBox');
    
    if (!box) {
      console.error('❌ verificationBox element not found!');
      return;
    }

    console.log('📦 Verification box found:', box);

    box.innerHTML = `
      <div class="text-center">
        <h5 class="text-maroon fw-bold mb-3">📧 Email Verification</h5>
        <p class="small mb-3">A 6‑digit code was sent to<br><strong>${email}</strong></p>
        <input type="text" id="codeInput" class="form-control register-code-input mb-3 text-center" 
               placeholder="Enter 6-digit code" maxlength="6" autocomplete="off">
        <button class="btn register-submit-btn w-100 mb-2" onclick="verifyCode('${email}')">
          <i class="bi bi-check-circle"></i> Verify Code
        </button>
        <button class="btn btn-outline-secondary register-resend-btn w-100" onclick="resendCode('${email}')">
          <i class="bi bi-arrow-clockwise"></i> Resend Code
        </button>
      </div>`;

    box.classList.remove('d-none');
    console.log('✅ Verification box displayed');

    setTimeout(() => {
      const codeInput = document.getElementById('codeInput');
      if (codeInput) {
        codeInput.focus();
        console.log('✅ Code input focused');
      }
    }, 300);
  }

  // ===== VERIFY CODE =====
  window.verifyCode = function(email) {
    console.log('🔍 verifyCode called');
    const code = document.getElementById('codeInput').value.trim();
    
    if (!code || code.length !== 6) {
      Swal.fire({
        icon: 'warning',
        title: 'Invalid Code',
        text: 'Please enter the 6-digit verification code.',
        confirmButtonColor: '#A50000'
      });
      console.log('❌ Invalid code format');
      return;
    }

    console.log('🔍 Verifying code:', code);

    Swal.fire({
      title: 'Verifying...',
      html: 'Please wait',
      allowOutsideClick: false,
      didOpen: () => {
        Swal.showLoading();
      }
    });

    fetch('verifyAccount/verify_code.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ email, code })
    })
      .then(res => {
        console.log('📡 Verify response received:', res.status);
        return res.json();
      })
      .then(data => {
        console.log('📦 Verify response data:', data);
        Swal.close();
        
        if (data.success) {
          console.log('✅ Verification successful!');
          Swal.fire({
            icon: 'success',
            title: '✅ Account Verified!',
            html: 'Your account has been successfully created.<br>You can now log in to LUMINA.',
            confirmButtonText: 'Login Now',
            confirmButtonColor: '#A50000',
            allowOutsideClick: false
          }).then(() => {
            console.log('🔄 Reloading page...');
            location.reload();
          });
        } else {
          console.log('❌ Verification failed:', data.message);
          Swal.fire({
            icon: 'error',
            title: 'Verification Failed',
            text: data.message || 'Invalid or expired code. Please try again.',
            confirmButtonColor: '#A50000'
          });
        }
      })
      .catch(err => {
        console.error('❌ Verify fetch error:', err);
        Swal.close();
        Swal.fire({
          icon: 'error',
          title: 'Connection Error',
          text: 'Unable to verify code. Please try again.',
          confirmButtonColor: '#A50000'
        });
      });
  };

  // ===== RESEND CODE =====
  window.resendCode = function(email) {
    console.log('🔄 resendCode called');
    Swal.fire({
      title: 'Resend Verification Code?',
      text: 'A new code will be sent to your email.',
      icon: 'question',
      showCancelButton: true,
      confirmButtonColor: '#A50000',
      cancelButtonColor: '#6c757d',
      confirmButtonText: 'Yes, send it',
      cancelButtonText: 'Cancel'
    }).then((result) => {
      if (result.isConfirmed) {
        console.log('📤 Resending code...');
        Swal.fire({
          title: 'Sending...',
          html: 'Please wait',
          allowOutsideClick: false,
          didOpen: () => {
            Swal.showLoading();
          }
        });

        fetch('verifyAccount/resend_code.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ email })
        })
          .then(res => {
            console.log('📡 Resend response received:', res.status);
            return res.json();
          })
          .then(data => {
            console.log('📦 Resend response data:', data);
            Swal.close();
            if (data.success) {
              console.log('✅ Code resent successfully');
              Swal.fire({
                icon: 'success',
                title: 'Code Sent!',
                text: 'A new verification code has been sent to your email.',
                confirmButtonColor: '#A50000'
              });
            } else {
              console.log('❌ Resend failed:', data.message);
              Swal.fire({
                icon: 'error',
                title: 'Failed',
                text: data.message || 'Unable to resend code.',
                confirmButtonColor: '#A50000'
              });
            }
          })
          .catch(err => {
            console.error('❌ Resend fetch error:', err);
            Swal.close();
            Swal.fire({
              icon: 'error',
              title: 'Connection Error',
              text: 'Unable to resend code. Please try again.',
              confirmButtonColor: '#A50000'
            });
          });
      }
    });
  };

  console.log('✅ Register Modal Script Initialized with Password Strength');

})();
</script>

<!-- ========================= -->
<!-- END REGISTER MODAL -->
<!-- ========================= -->