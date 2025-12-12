<!-- ========================= -->
<!-- LUMINA LOGIN MODAL - WITH SECURITY FEATURES -->
<!-- ========================= -->

<!-- 🔐 Google reCAPTCHA Script -->
<script src="https://www.google.com/recaptcha/api.js" async defer></script>

<div class="modal fade" id="loginModal" tabindex="-1" aria-labelledby="loginModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content login-modal">

      <div class="modal-header login-modal-header border-0 pb-0">
        <button type="button" class="btn-close login-close-btn ms-auto" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body login-modal-body pt-0">
        
        <!-- Login Form -->
        <form id="loginForm" class="login-form">
          
          <!-- Brand Logo & Title -->
          <div class="text-center mb-4">
            <div class="login-logo-wrapper">
              <img src="Landing Page/assets/img/lumina_logo.png" alt="Lumina Logo" class="login-logo">
            </div>
            <h2 class="login-title text-maroon fw-bold">Welcome to Lumina</h2>
            <p class="login-subtitle">Sign in to continue to LUMINA</p>
          </div>

          <!-- 🔴 Lockout Warning Alert (Hidden by default) -->
          <div id="lockoutAlert" class="alert alert-danger d-none" role="alert">
            <i class="bi bi-shield-exclamation me-2"></i>
            <span id="lockoutMessage">Account temporarily locked.</span>
            <div id="lockoutTimer" class="mt-2 fw-bold"></div>
          </div>

          <!-- 🟡 Attempts Warning Alert (Hidden by default) -->
          <div id="attemptsAlert" class="alert alert-warning d-none" role="alert">
            <i class="bi bi-exclamation-triangle me-2"></i>
            <span id="attemptsMessage"></span>
          </div>

          <!-- Email -->
          <div class="mb-3">
            <label for="login_email" class="login-label">Email Address</label>
            <input type="email" name="email" id="login_email" class="form-control login-input" placeholder="your.email@pampangastateu.edu.ph" required>
          </div>

          <!-- Password -->
          <div class="mb-3">
            <label for="login_password" class="login-label">Password</label>
            <div class="input-group login-input-group">
              <input type="password" name="password" id="login_password" class="form-control login-input" placeholder="Enter your password" required>
              <button class="btn btn-outline-secondary login-toggle-password" type="button" id="toggleLoginPassword">
                <i class="bi bi-eye" id="toggleLoginPasswordIcon"></i>
              </button>
            </div>
          </div>

          <!-- 🔐 reCAPTCHA Container (Hidden by default, shows after 3 failed attempts) -->
          <div id="captchaContainer" class="mb-3 d-none">
            <label class="login-label mb-2">
              <i class="bi bi-shield-check me-1"></i>Security Verification
            </label>
            <div class="g-recaptcha" data-sitekey="6Ldw7ygsAAAAAIx6wDJVfo01ssNQy7qM0_AW9xO2"></div>
            <small class="text-muted mt-1 d-block">Please verify you're not a robot</small>
          </div>

          <!-- Remember Me & Forgot Password -->
          <div class="login-options d-flex justify-content-between align-items-center mb-3">
            <div class="login-checkbox-wrapper">
              <input type="checkbox" class="form-check-input login-checkbox" name="remember_me" id="remember_me" value="on">
              <label class="login-checkbox-label" for="remember_me">
                Remember me
              </label>
            </div>
            <a href="#" id="showForgot" class="login-forgot-link">Forgot Password?</a>
          </div>

          <!-- Submit Button -->
          <button type="submit" id="loginSubmitBtn" class="btn login-submit-btn w-100">
            <i class="bi bi-box-arrow-in-right"></i>
            <span>Login</span>
          </button>

          <!-- Register Link -->
          <div class="login-footer text-center mt-3">
            <p class="login-footer-text">Don't have an account?
              <a href="#" class="login-link" data-bs-toggle="modal" data-bs-target="#registerModal" data-bs-dismiss="modal">
                Register Here
              </a>
            </p>
          </div>
        </form>

        <!-- Forgot Password: Step 1 - Input email -->
        <div id="forgotFormStep1" class="login-forgot-form d-none">
          <div class="text-center mb-3">
            <div class="login-forgot-icon">
              <i class="bi bi-key-fill"></i>
            </div>
            <h4 class="login-forgot-title">Forgot Password?</h4>
            <p class="login-forgot-text">Enter your email to receive a verification code</p>
          </div>
          
          <form id="forgotPasswordForm">
            <div class="mb-3">
              <label for="forgot_email" class="login-label">Email Address</label>
              <input type="email" name="forgot_email" id="forgot_email" class="form-control login-input" placeholder="your.email@pampangastateu.edu.ph" required>
            </div>

            <!-- 🔐 reCAPTCHA for Forgot Password -->
            <div class="mb-3">
              <div class="g-recaptcha" data-sitekey="6Ldw7ygsAAAAAIx6wDJVfo01ssNQy7qM0_AW9xO2" id="forgotCaptcha"></div>
            </div>

            <button type="submit" class="btn login-submit-btn w-100 mb-2">
              <i class="bi bi-envelope-fill"></i>
              Send Verification Code
            </button>
            <button type="button" id="forgotBackBtn" class="btn login-back-btn w-100">
              <i class="bi bi-arrow-left"></i>
              Back to Login
            </button>
          </form>
        </div>

        <!-- Forgot Password: Step 2 - Enter code -->
        <div id="forgotFormStep2" class="login-forgot-form d-none">
          <div class="text-center mb-3">
            <div class="login-forgot-icon">
              <i class="bi bi-shield-check"></i>
            </div>
            <h4 class="login-forgot-title">Verify Code</h4>
            <p class="login-forgot-text">Enter the 6-digit code sent to your email</p>
          </div>
          
          <form id="verifyCodeForm">
            <div class="mb-3">
              <input type="text" name="verification_code" class="form-control login-code-input text-center" placeholder="• • • • • •" maxlength="6" required>
            </div>
            <button type="submit" class="btn login-submit-btn w-100">
              <i class="bi bi-check-circle-fill"></i>
              Verify Code
            </button>
          </form>
        </div>

        <!-- Forgot Password: Step 3 - New password with Strength Indicator -->
        <div id="forgotFormStep3" class="login-forgot-form d-none">
          <div class="text-center mb-3">
            <div class="login-forgot-icon">
              <i class="bi bi-lock-fill"></i>
            </div>
            <h4 class="login-forgot-title">Reset Password</h4>
            <p class="login-forgot-text">Create a new password for your account</p>
          </div>
          
          <form id="resetPasswordForm">
            <div class="mb-3">
              <label for="new_password" class="login-label">New Password</label>
              <div class="input-group login-input-group">
                <input type="password" name="new_password" id="new_password" class="form-control login-input" placeholder="At least 6 characters" required>
                <button class="btn btn-outline-secondary login-toggle-password" type="button" id="toggleNewPassword">
                  <i class="bi bi-eye" id="toggleNewPasswordIcon"></i>
                </button>
              </div>
              
              <!-- 🔐 Password Strength Indicator -->
              <div class="password-strength-container mt-2">
                <div class="password-strength-bar">
                  <div id="strengthBar" class="strength-fill"></div>
                </div>
                <small id="strengthText" class="strength-text text-muted">Enter a password</small>
              </div>
              
              <!-- Password Requirements Checklist -->
              <div class="password-requirements mt-2">
                <small id="req-length" class="requirement text-muted">
                  <i class="bi bi-circle"></i> At least 6 characters
                </small>
                <small id="req-upper" class="requirement text-muted">
                  <i class="bi bi-circle"></i> One uppercase letter
                </small>
                <small id="req-number" class="requirement text-muted">
                  <i class="bi bi-circle"></i> One number
                </small>
                <small id="req-special" class="requirement text-muted">
                  <i class="bi bi-circle"></i> One special character
                </small>
              </div>
            </div>
            
            <div class="mb-3">
              <label for="confirm_password" class="login-label">Confirm Password</label>
              <div class="input-group login-input-group">
                <input type="password" name="confirm_password" id="confirm_password" class="form-control login-input" placeholder="Re-enter password" required>
                <button class="btn btn-outline-secondary login-toggle-password" type="button" id="toggleConfirmPassword">
                  <i class="bi bi-eye" id="toggleConfirmPasswordIcon"></i>
                </button>
              </div>
              <small id="passwordMatch" class="text-muted mt-1 d-none">
                <i class="bi bi-check-circle text-success"></i> Passwords match
              </small>
            </div>
            
            <button type="submit" class="btn login-submit-btn w-100">
              <i class="bi bi-check2-circle"></i>
              Reset Password
            </button>
          </form>
        </div>

      </div>
    </div>
  </div>
</div>

<!-- ========================= -->
<!-- SECURITY STYLES -->
<!-- ========================= -->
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
}

.strength-fill {
  height: 100%;
  width: 0%;
  transition: all 0.3s ease;
  border-radius: 3px;
}

.strength-fill.weak { width: 25%; background-color: #dc3545; }
.strength-fill.fair { width: 50%; background-color: #ffc107; }
.strength-fill.good { width: 75%; background-color: #17a2b8; }
.strength-fill.strong { width: 100%; background-color: #28a745; }

.strength-text {
  font-size: 12px;
  display: block;
  margin-top: 5px;
}

.strength-text.weak { color: #dc3545 !important; }
.strength-text.fair { color: #ffc107 !important; }
.strength-text.good { color: #17a2b8 !important; }
.strength-text.strong { color: #28a745 !important; }

/* Password Requirements */
.password-requirements {
  display: flex;
  flex-wrap: wrap;
  gap: 5px;
}

.password-requirements .requirement {
  display: block;
  width: 100%;
  font-size: 11px;
  transition: all 0.2s ease;
}

.password-requirements .requirement.valid {
  color: #28a745 !important;
}

.password-requirements .requirement.valid i {
  color: #28a745;
}

.password-requirements .requirement i {
  font-size: 8px;
  margin-right: 5px;
}

/* Lockout Alert Styling */
#lockoutAlert {
  border-left: 4px solid #dc3545;
  background-color: #f8d7da;
}

#attemptsAlert {
  border-left: 4px solid #ffc107;
  background-color: #fff3cd;
}

/* reCAPTCHA centering */
.g-recaptcha {
  display: flex;
  justify-content: center;
}

@media (max-width: 400px) {
  .g-recaptcha {
    transform: scale(0.85);
    transform-origin: center;
  }
}
</style>

<!-- ========================= -->
<!-- LOGIN & SECURITY SCRIPTS -->
<!-- ========================= -->
<script>
// ========================================
// 🔐 SECURITY VARIABLES
// ========================================
let showCaptcha = false;
let isLockedOut = false;
let lockoutEndTime = null;
let lockoutInterval = null;

// ========================================
// 👁️ SHOW/HIDE PASSWORD TOGGLES
// ========================================
function setupPasswordToggle(buttonId, inputId, iconId) {
  const button = document.getElementById(buttonId);
  const input = document.getElementById(inputId);
  const icon = document.getElementById(iconId);
  
  if (button && input && icon) {
    button.addEventListener('click', function() {
      const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
      input.setAttribute('type', type);
      
      if (type === 'text') {
        icon.classList.remove('bi-eye');
        icon.classList.add('bi-eye-slash');
      } else {
        icon.classList.remove('bi-eye-slash');
        icon.classList.add('bi-eye');
      }
    });
  }
}

setupPasswordToggle('toggleLoginPassword', 'login_password', 'toggleLoginPasswordIcon');
setupPasswordToggle('toggleNewPassword', 'new_password', 'toggleNewPasswordIcon');
setupPasswordToggle('toggleConfirmPassword', 'confirm_password', 'toggleConfirmPasswordIcon');

// ========================================
// 🔐 PASSWORD STRENGTH INDICATOR
// ========================================
document.getElementById('new_password')?.addEventListener('input', function() {
  const password = this.value;
  const strengthBar = document.getElementById('strengthBar');
  const strengthText = document.getElementById('strengthText');
  
  // Requirements
  const reqLength = document.getElementById('req-length');
  const reqUpper = document.getElementById('req-upper');
  const reqNumber = document.getElementById('req-number');
  const reqSpecial = document.getElementById('req-special');
  
  // Check requirements
  const hasLength = password.length >= 6;
  const hasUpper = /[A-Z]/.test(password);
  const hasNumber = /[0-9]/.test(password);
  const hasSpecial = /[!@#$%^&*(),.?":{}|<>]/.test(password);
  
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
    strengthText.textContent = 'Weak password';
    strengthText.classList.add('weak');
  } else if (strength === 2) {
    strengthBar.classList.add('fair');
    strengthText.textContent = 'Fair password';
    strengthText.classList.add('fair');
  } else if (strength === 3) {
    strengthBar.classList.add('good');
    strengthText.textContent = 'Good password';
    strengthText.classList.add('good');
  } else {
    strengthBar.classList.add('strong');
    strengthText.textContent = 'Strong password';
    strengthText.classList.add('strong');
  }
  
  // Check password match
  checkPasswordMatch();
});

function updateRequirement(element, isValid) {
  if (isValid) {
    element.classList.add('valid');
    element.querySelector('i').className = 'bi bi-check-circle-fill';
  } else {
    element.classList.remove('valid');
    element.querySelector('i').className = 'bi bi-circle';
  }
}

// ========================================
// 🔄 PASSWORD MATCH CHECKER
// ========================================
document.getElementById('confirm_password')?.addEventListener('input', checkPasswordMatch);

function checkPasswordMatch() {
  const newPass = document.getElementById('new_password')?.value;
  const confirmPass = document.getElementById('confirm_password')?.value;
  const matchIndicator = document.getElementById('passwordMatch');
  
  if (confirmPass && newPass === confirmPass) {
    matchIndicator.classList.remove('d-none');
    matchIndicator.innerHTML = '<i class="bi bi-check-circle-fill text-success"></i> Passwords match';
  } else if (confirmPass) {
    matchIndicator.classList.remove('d-none');
    matchIndicator.innerHTML = '<i class="bi bi-x-circle-fill text-danger"></i> Passwords do not match';
  } else {
    matchIndicator.classList.add('d-none');
  }
}

// ========================================
// ⏱️ LOCKOUT TIMER
// ========================================
function startLockoutTimer(seconds) {
  isLockedOut = true;
  lockoutEndTime = Date.now() + (seconds * 1000);
  
  document.getElementById('lockoutAlert').classList.remove('d-none');
  document.getElementById('attemptsAlert').classList.add('d-none');
  document.getElementById('loginSubmitBtn').disabled = true;
  
  updateLockoutDisplay();
  
  lockoutInterval = setInterval(() => {
    const remaining = Math.ceil((lockoutEndTime - Date.now()) / 1000);
    
    if (remaining <= 0) {
      clearInterval(lockoutInterval);
      isLockedOut = false;
      document.getElementById('lockoutAlert').classList.add('d-none');
      document.getElementById('loginSubmitBtn').disabled = false;
      document.getElementById('captchaContainer').classList.remove('d-none');
      showCaptcha = true;
      
      if (typeof grecaptcha !== 'undefined') {
        grecaptcha.reset();
      }
    } else {
      updateLockoutDisplay();
    }
  }, 1000);
}

function updateLockoutDisplay() {
  const remaining = Math.ceil((lockoutEndTime - Date.now()) / 1000);
  const minutes = Math.floor(remaining / 60);
  const seconds = remaining % 60;
  
  document.getElementById('lockoutTimer').textContent = 
    `Time remaining: ${minutes}:${seconds.toString().padStart(2, '0')}`;
}

// ========================================
// 🔐 LOGIN FORM HANDLER
// ========================================
document.getElementById('loginForm').addEventListener('submit', function(e) {
  e.preventDefault();

  if (isLockedOut) {
    Swal.fire({
      icon: 'warning',
      title: 'Account Locked',
      text: 'Please wait until the lockout period ends.',
      confirmButtonColor: '#A50000'
    });
    return;
  }

  const formData = new FormData(this);

  Swal.fire({
    title: 'Logging in...',
    html: 'Please wait',
    allowOutsideClick: false,
    didOpen: () => {
      Swal.showLoading();
    }
  });

  fetch('login.php', {
    method: 'POST',
    body: formData
  })
  .then(res => res.json())
  .then(data => {
    Swal.close();

    if (data.success) {
      // Hide any alerts
      document.getElementById('lockoutAlert').classList.add('d-none');
      document.getElementById('attemptsAlert').classList.add('d-none');
      
      Swal.fire({
        icon: 'success',
        title: 'Login Complete!',
        html: `Hello, <strong>${data.name}</strong><br>Redirecting to your dashboard...`,
        timer: 2000,
        showConfirmButton: false,
        allowOutsideClick: false,
        confirmButtonColor: '#A50000'
      }).then(() => {
        window.location.href = data.redirect;
      });

    } else if (data.locked_out) {
      // Start lockout timer
      startLockoutTimer(data.remaining_seconds);
      
      Swal.fire({
        icon: 'error',
        title: 'Account Temporarily Locked',
        html: `Too many failed login attempts.<br>Please try again in <strong>${Math.ceil(data.remaining_seconds / 60)} minute(s)</strong>.`,
        confirmButtonColor: '#A50000'
      });

    } else if (data.captcha_required) {
      // Show CAPTCHA
      document.getElementById('captchaContainer').classList.remove('d-none');
      showCaptcha = true;
      
      if (typeof grecaptcha !== 'undefined') {
        grecaptcha.reset();
      }
      
      Swal.fire({
        icon: 'warning',
        title: 'Verification Required',
        text: data.message || 'Please complete the CAPTCHA verification.',
        confirmButtonColor: '#A50000'
      });

    } else if (data.not_verified) {
      Swal.fire({
        icon: 'warning',
        title: 'Account Not Verified',
        html: 'Your account is not yet verified.<br>Please check your email for the verification code.',
        confirmButtonText: 'Resend Code',
        showCancelButton: true,
        confirmButtonColor: '#A50000',
        cancelButtonColor: '#6c757d'
      }).then((result) => {
        if (result.isConfirmed) {
          resendVerification(data.email);
        }
      });

    } else if (data.banned) {
      Swal.fire({
        icon: 'error',
        title: 'Account Banned',
        text: data.message,
        confirmButtonColor: '#A50000',
        allowOutsideClick: false
      });

    } else if (data.invalid_credentials) {
      // Show attempts warning
      if (data.attempts_remaining !== undefined && data.attempts_remaining <= 2) {
        document.getElementById('attemptsAlert').classList.remove('d-none');
        document.getElementById('attemptsMessage').textContent = 
          `${data.attempts_remaining} attempt(s) remaining before account lockout.`;
      }
      
      // Show CAPTCHA if required
      if (data.captcha_required) {
        document.getElementById('captchaContainer').classList.remove('d-none');
        showCaptcha = true;
      }
      
      // Reset CAPTCHA
      if (typeof grecaptcha !== 'undefined' && showCaptcha) {
        grecaptcha.reset();
      }
      
      Swal.fire({
        icon: 'error',
        title: 'Login Failed',
        text: data.message || 'Incorrect email or password. Please try again.',
        confirmButtonColor: '#A50000'
      });

    } else {
      Swal.fire({
        icon: 'error',
        title: 'Login Failed',
        text: data.message || 'An error occurred. Please try again.',
        confirmButtonColor: '#A50000'
      });
    }
  })
  .catch(err => {
    Swal.close();
    Swal.fire({
      icon: 'error',
      title: 'Connection Error',
      text: 'Unable to connect to the server. Please check your internet connection.',
      confirmButtonColor: '#A50000'
    });
  });
});

// ========================================
// 🔄 RESEND VERIFICATION CODE
// ========================================
function resendVerification(email) {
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
  .then(res => res.json())
  .then(data => {
    Swal.close();
    if (data.success) {
      Swal.fire({
        icon: 'success',
        title: 'Code Sent!',
        text: 'A new verification code has been sent to your email.',
        confirmButtonColor: '#A50000'
      });
    } else {
      Swal.fire({
        icon: 'error',
        title: 'Failed',
        text: data.message || 'Unable to resend code.',
        confirmButtonColor: '#A50000'
      });
    }
  });
}

// ========================================
// 🔒 FORGOT PASSWORD - NAVIGATION
// ========================================
document.getElementById('showForgot').addEventListener('click', function(e) {
  e.preventDefault();
  document.getElementById('loginForm').classList.add('d-none');
  document.getElementById('forgotFormStep1').classList.remove('d-none');
  document.getElementById('forgotFormStep2').classList.add('d-none');
  document.getElementById('forgotFormStep3').classList.add('d-none');
  
  // Reset CAPTCHA for forgot password
  if (typeof grecaptcha !== 'undefined') {
    setTimeout(() => grecaptcha.reset(), 100);
  }
});

document.getElementById('forgotBackBtn').addEventListener('click', function() {
  document.getElementById('loginForm').classList.remove('d-none');
  document.getElementById('forgotFormStep1').classList.add('d-none');
  document.getElementById('forgotFormStep2').classList.add('d-none');
  document.getElementById('forgotFormStep3').classList.add('d-none');
});

// ========================================
// 📧 FORGOT PASSWORD - STEP 1: SEND CODE
// ========================================
let isSubmittingForgot = false;

document.getElementById('forgotPasswordForm').addEventListener('submit', function(e) {
  e.preventDefault();
  
  if (isSubmittingForgot) return;
  
  isSubmittingForgot = true;
  const formData = new FormData(this);

  Swal.fire({
    title: 'Sending code...',
    html: 'Please wait',
    allowOutsideClick: false,
    didOpen: () => {
      Swal.showLoading();
    }
  });

  fetch('forgot/send_verification.php', {
    method: 'POST',
    body: formData
  })
  .then(res => res.json())
  .then(data => {
    Swal.close();
    isSubmittingForgot = false;
    
    if (data.success) {
      Swal.fire({
        icon: 'success',
        title: 'Code Sent!',
        text: 'A verification code has been sent to your email.',
        confirmButtonColor: '#A50000'
      }).then(() => {
        document.getElementById('forgotFormStep1').classList.add('d-none');
        document.getElementById('forgotFormStep2').classList.remove('d-none');
      });
    } else {
      if (typeof grecaptcha !== 'undefined') {
        grecaptcha.reset();
      }
      Swal.fire({
        icon: 'error',
        title: 'Failed',
        text: data.message || 'Unable to send verification code.',
        confirmButtonColor: '#A50000'
      });
    }
  })
  .catch(() => {
    Swal.close();
    isSubmittingForgot = false;
    
    Swal.fire({
      icon: 'error',
      title: 'Connection Error',
      text: 'Unable to connect to server.',
      confirmButtonColor: '#A50000'
    });
  });
});

// ========================================
// ✅ FORGOT PASSWORD - STEP 2: VERIFY CODE
// ========================================
document.getElementById('verifyCodeForm').addEventListener('submit', function(e) {
  e.preventDefault();
  const formData = new FormData(this);

  Swal.fire({
    title: 'Verifying...',
    html: 'Please wait',
    allowOutsideClick: false,
    didOpen: () => {
      Swal.showLoading();
    }
  });

  fetch('forgot/verify_code.php', {
    method: 'POST',
    body: formData
  })
  .then(res => res.json())
  .then(data => {
    Swal.close();
    if (data.success) {
      Swal.fire({
        icon: 'success',
        title: 'Code Verified!',
        text: 'Please enter your new password.',
        confirmButtonColor: '#A50000'
      }).then(() => {
        document.getElementById('forgotFormStep2').classList.add('d-none');
        document.getElementById('forgotFormStep3').classList.remove('d-none');
      });
    } else {
      Swal.fire({
        icon: 'error',
        title: 'Invalid Code',
        text: data.message || 'The code you entered is incorrect or expired.',
        confirmButtonColor: '#A50000'
      });
    }
  })
  .catch(() => {
    Swal.close();
    Swal.fire({
      icon: 'error',
      title: 'Connection Error',
      text: 'Unable to verify code.',
      confirmButtonColor: '#A50000'
    });
  });
});

// ========================================
// 🔑 FORGOT PASSWORD - STEP 3: RESET PASSWORD
// ========================================
document.getElementById('resetPasswordForm').addEventListener('submit', function(e) {
  e.preventDefault();

  const newPass = this.querySelector('[name="new_password"]').value;
  const confirmPass = this.querySelector('[name="confirm_password"]').value;

  if (newPass !== confirmPass) {
    Swal.fire({
      icon: 'warning',
      title: 'Passwords Do Not Match',
      text: 'Please make sure both passwords are the same.',
      confirmButtonColor: '#A50000'
    });
    return;
  }

  if (newPass.length < 6) {
    Swal.fire({
      icon: 'warning',
      title: 'Password Too Short',
      text: 'Password must be at least 6 characters long.',
      confirmButtonColor: '#A50000'
    });
    return;
  }

  const formData = new FormData(this);

  Swal.fire({
    title: 'Resetting password...',
    html: 'Please wait',
    allowOutsideClick: false,
    didOpen: () => {
      Swal.showLoading();
    }
  });

  fetch('forgot/reset_password.php', {
    method: 'POST',
    body: formData
  })
  .then(res => res.json())
  .then(data => {
    Swal.close();
    if (data.success) {
      Swal.fire({
        icon: 'success',
        title: '✅ Password Reset Successful!',
        text: 'You can now log in with your new password.',
        confirmButtonColor: '#A50000',
        allowOutsideClick: false
      }).then(() => {
        location.reload();
      });
    } else {
      Swal.fire({
        icon: 'error',
        title: 'Reset Failed',
        text: data.message || 'Unable to reset password.',
        confirmButtonColor: '#A50000'
      });
    }
  })
  .catch(() => {
    Swal.close();
    Swal.fire({
      icon: 'error',
      title: 'Connection Error',
      text: 'Unable to reset password.',
      confirmButtonColor: '#A50000'
    });
  });
});

// ========================================
// 🔄 RESET ALERTS WHEN MODAL OPENS
// ========================================
document.getElementById('loginModal')?.addEventListener('show.bs.modal', function() {
  document.getElementById('lockoutAlert')?.classList.add('d-none');
  document.getElementById('attemptsAlert')?.classList.add('d-none');
  
  // Don't reset captcha visibility if user was previously required to show it
  if (!showCaptcha) {
    document.getElementById('captchaContainer')?.classList.add('d-none');
  }
});
</script>
<!-- ========================= -->
<!-- END LOGIN MODAL -->
<!-- ========================= -->