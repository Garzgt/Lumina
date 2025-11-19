<!-- ========================= -->
<!-- LUMINA LOGIN MODAL - FINAL -->
<!-- ========================= -->
<div class="modal fade" id="loginModal" tabindex="-1" aria-labelledby="loginModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content login-modal">

      <div class="modal-header login-modal-header border-0 pb-0">
        <button type="button" class="btn-close login-close-btn ms-auto" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body login-modal-body pt-0">
        
        <!-- Login Form -->
        <form id="loginForm" class="login-form">
          
          <!-- Brand Logo & Title (Only visible during login) -->
          <div class="text-center mb-4">
            <div class="login-logo-wrapper">
              <img src="Landing Page/assets/img/lumina_logo.png" alt="Lumina Logo" class="login-logo">
            </div>
            <h2 class="login-title text-maroon fw-bold">Welcome to Lumina</h2>
            <p class="login-subtitle">Sign in to continue to LUMINA</p>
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
          <button type="submit" class="btn login-submit-btn w-100">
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

        <!-- Forgot Password: Step 3 - New password -->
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
            </div>
            <div class="mb-3">
              <label for="confirm_password" class="login-label">Confirm Password</label>
              <div class="input-group login-input-group">
                <input type="password" name="confirm_password" id="confirm_password" class="form-control login-input" placeholder="Re-enter password" required>
                <button class="btn btn-outline-secondary login-toggle-password" type="button" id="toggleConfirmPassword">
                  <i class="bi bi-eye" id="toggleConfirmPasswordIcon"></i>
                </button>
              </div>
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
<!-- LOGIN & FORGOT PASSWORD SCRIPTS -->
<!-- ========================= -->
<script>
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

// Initialize all password toggles
setupPasswordToggle('toggleLoginPassword', 'login_password', 'toggleLoginPasswordIcon');
setupPasswordToggle('toggleNewPassword', 'new_password', 'toggleNewPasswordIcon');
setupPasswordToggle('toggleConfirmPassword', 'confirm_password', 'toggleConfirmPasswordIcon');

// ========================================
// 🔐 LOGIN FORM HANDLER
// ========================================
document.getElementById('loginForm').addEventListener('submit', function(e) {
  e.preventDefault();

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
      Swal.fire({
        icon: 'error',
        title: 'Login Failed',
        text: 'Incorrect email or password. Please try again.',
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
});

document.getElementById('forgotBackBtn').addEventListener('click', function() {
  document.getElementById('loginForm').classList.remove('d-none');
  document.getElementById('forgotFormStep1').classList.add('d-none');
  document.getElementById('forgotFormStep2').classList.add('d-none');
  document.getElementById('forgotFormStep3').classList.add('d-none');
});

// ========================================
// 📧 FORGOT PASSWORD - STEP 1: SEND CODE (FIXED - Prevents Duplicate)
// ========================================
let isSubmittingForgot = false;

document.getElementById('forgotPasswordForm').addEventListener('submit', function(e) {
  e.preventDefault();
  
  // Prevent duplicate submissions
  if (isSubmittingForgot) {
    console.log('Already submitting, please wait...');
    return;
  }
  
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
    isSubmittingForgot = false; // Reset flag
    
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
      Swal.fire({
        icon: 'error',
        title: 'Failed',
        text: data.message || 'Unable to send verification code.',
        confirmButtonColor: '#A50000'
      });
    }
  })
  .catch((err) => {
    Swal.close();
    isSubmittingForgot = false; // Reset flag on error
    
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
</script>
<!-- ========================= -->
<!-- END LOGIN MODAL -->
<!-- ========================= -->