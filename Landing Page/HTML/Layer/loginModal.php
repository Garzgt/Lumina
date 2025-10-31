<!-- LOGIN MODAL -->
<div class="modal fade" id="loginModal" tabindex="-1" aria-labelledby="loginModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content glassy-login-modal p-4">

      <!-- Close Button -->
      <div class="modal-header border-0 p-0 mb-3 justify-content-end">
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <!-- Brand Logo & Title -->
      <div class="text-center mb-4">
        <img src="Landing Page/assets/img/lumina_logo.png" alt="Lumina Logo" class="login-logo mb-2">
        <h2 class="fw-bold text-danger m-0">Lumina</h2>
        <p class="login-subtitle">Shining a Light on Academic Excellence</p>
      </div>

      <!-- Modal Body -->
      <div class="modal-body">
        <form id="loginForm" class="login-form" method="POST">

          <!-- Email -->
          <div class="mb-3">
            <input type="email" name="email" class="form-control glowing-input" placeholder="Email" required>
          </div>

          <!-- Password -->
          <div class="mb-2">
            <input type="password" name="password" id="passwordField" class="form-control glowing-input" placeholder="Password" required>
          </div>

          <!-- Show Password Checkbox -->
          <div class="form-check-row d-flex justify-content-between align-items-center mb-3">
            <div class="form-check m-0">
              <input type="checkbox" class="form-check-input" id="showPassword">
              <label class="form-check-label" for="showPassword">Show Password</label>
            </div>

            <div class="form-check m-0">
              <input type="checkbox" class="form-check-input" name="remember_me" id="remember_me" value="on">
              <label class="form-check-label" for="remember_me">Keep me logged in</label>
            </div>
          </div>

          <!-- Submit Button -->
          <div class="d-grid">
            <button type="submit" class="btn glowing-button">Login</button>
          </div>

          <!-- Links Section -->
          <div class="text-center mt-4">
            <a href="#" id="showForgot" class="login-link d-block mb-1">🔒 Forgot Password?</a>
          </div>
        </form>

        <!-- Forgot Password: Step 1 - Input email -->
        <div id="forgotFormStep1" class="d-none">
          <form id="forgotPasswordForm" method="POST">
            <div class="mb-3">
              <input type="email" name="forgot_email" class="form-control glowing-input" placeholder="Enter your registered email" required>
            </div>
            <div class="d-grid">
              <button type="submit" class="btn glowing-button">Send Verification Code</button>
            </div>
            <div class="d-grid mt-2">
              <button type="button" id="forgotBackBtn" class="btn btn-secondary back-btn">Back</button>
            </div>
          </form>
        </div>

        <!-- Forgot Password: Step 2 - Enter code -->
        <div id="forgotFormStep2" class="d-none mt-3">
          <form id="verifyCodeForm">
            <input type="text" name="verification_code" placeholder="Enter the code from email" class="form-control glowing-input mb-2" required>
            <div class="d-grid">
              <button type="submit" class="btn glowing-button">Verify Code</button>
            </div>
          </form>
        </div>

        <!-- Forgot Password: Step 3 - New password -->
        <div id="forgotFormStep3" class="d-none mt-3">
          <form id="resetPasswordForm">
            <input type="password" name="new_password" class="form-control glowing-input mb-2" placeholder="New password" required>
            <input type="password" name="confirm_password" class="form-control glowing-input mb-2" placeholder="Confirm password" required>
            <div class="d-grid">
              <button type="submit" class="btn glowing-button">Reset Password</button>
            </div>
          </form>
        </div>

      </div>

    </div>
  </div>
</div>

<!-- LOGIN & FORGOT PASSWORD SCRIPTS -->
<script>
// ========================================
// 🔐 LOGIN FORM HANDLER
// ========================================
document.getElementById('loginForm').addEventListener('submit', function(e) {
  e.preventDefault();

  const formData = new FormData(this);

  // Show loading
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
      // ✅ SUCCESS
      Swal.fire({
        icon: 'success',
        title: 'Welcome back!',
        html: `Hello, <strong>${data.name}</strong><br>Redirecting to your dashboard...`,
        timer: 2000,
        showConfirmButton: false,
        allowOutsideClick: false,
        confirmButtonColor: '#A50000'
      }).then(() => {
        window.location.href = data.redirect;
      });

    } else if (data.not_verified) {
      // ⚠️ ACCOUNT NOT VERIFIED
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
          // Call resend verification API
          resendVerification(data.email);
        }
      });

    } else if (data.banned) {
      // 🚫 BANNED ACCOUNT
      Swal.fire({
        icon: 'error',
        title: 'Account Banned',
        text: data.message,
        confirmButtonColor: '#A50000',
        allowOutsideClick: false
      });

    } else if (data.invalid_credentials) {
      // ❌ WRONG EMAIL/PASSWORD
      Swal.fire({
        icon: 'error',
        title: 'Login Failed',
        text: 'Incorrect email or password. Please try again.',
        confirmButtonColor: '#A50000'
      });

    } else {
      // ❌ GENERIC ERROR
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
// 👁️ SHOW/HIDE PASSWORD
// ========================================
document.getElementById('showPassword').addEventListener('change', function() {
  const passwordField = document.getElementById('passwordField');
  passwordField.type = this.checked ? 'text' : 'password';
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
// 🔒 FORGOT PASSWORD - SHOW FORM
// ========================================
document.getElementById('showForgot').addEventListener('click', function(e) {
  e.preventDefault();
  document.getElementById('loginForm').classList.add('d-none');
  document.getElementById('forgotFormStep1').classList.remove('d-none');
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
document.getElementById('forgotPasswordForm').addEventListener('submit', function(e) {
  e.preventDefault();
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
  .catch(() => {
    Swal.close();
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
        location.reload(); // Refresh to show login form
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