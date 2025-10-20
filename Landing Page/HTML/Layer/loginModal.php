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

          <!-- Dynamic error container for AJAX -->


          <!-- Email -->
          <div class="mb-3">
            <input type="email" name="email" class="form-control glowing-input" placeholder="Email" required>
          </div>

          <!-- Password -->
          <div class="mb-2">
            <input type="password" name="password" id="passwordField" class="form-control glowing-input" placeholder="Password" required>
          </div>
          <div id="loginError" class="alert alert-danger text-center py-2 d-none"></div>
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
    <div id="forgotStep1Error" class="alert alert-danger text-center py-2 d-none"></div>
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
    <div id="forgotStep2Error" class="alert alert-danger text-center py-2 d-none"></div>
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
    <div id="forgotStep3Error" class="alert alert-danger text-center py-2 d-none"></div>
    <div id="resetSuccess" class="alert alert-success text-center py-2 d-none"></div>
    <div class="d-grid">
      <button type="submit" class="btn glowing-button">Reset Password</button>
    </div>
  </form>
</div>






















      </div>

    </div>
  </div>
</div>