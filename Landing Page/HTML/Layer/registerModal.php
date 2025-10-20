<!-- ========================= -->
<!-- LUMINA REGISTER MODAL -->
<!-- ========================= -->
<div class="modal fade" id="registerModal" tabindex="-1" aria-labelledby="registerModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content register-modal">

      <div class="modal-header border-0 pb-0">
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body pt-0">
        <!-- Centered logo -->
        <div class="text-center mb-3">
          <img src="Landing Page/assets/img/lumina_logo.png" alt="Lumina Logo" class="modal-logo mb-2">
          <h3 class="modal-title text-maroon fw-bold" id="registerModalLabel">Create Your LUMINA Account</h3>
          <p class="tagline mb-4">Shining a Light on Academic Excellence</p>
        </div>

        <form id="registerForm" action="verifyAccount/register_process.php" method="POST" novalidate>
          <!-- Full Name -->
          <div class="mb-3">
            <label for="name" class="form-label">Full Name</label>
            <input type="text" name="full_name" class="form-control" id="name"
              placeholder="e.g., Maria Dela Cruz" required>
          </div>

          <!-- University Email -->
          <div class="mb-3">
            <label for="studentNo" class="form-label">University Email</label>
            <div class="input-group">
              <input type="text" name="student_no" id="studentNo" class="form-control"
                placeholder="Student Number (e.g., 2023309)" required>
              <span class="input-group-text">@pampangastateu.edu.ph</span>
            </div>
            <small class="text-muted">Enter your student number only.</small>
          </div>

          <!-- Password -->
          <div class="row">
            <div class="col-md-6 mb-3">
              <label for="password" class="form-label">Password</label>
              <input type="password" name="password" class="form-control" id="password"
                     minlength="6" required>
              <div class="invalid-feedback">Password must be at least 6 characters long.</div>
            </div>
            <div class="col-md-6 mb-3">
              <label for="confirm_password" class="form-label">Confirm Password</label>
              <input type="password" name="confirm_password" class="form-control" id="confirm_password" required>
              <div class="invalid-feedback">Passwords do not match.</div>
            </div>
          </div>

          <div class="mb-3">
            <label for="campus" class="form-label">Campus</label>
            <select id="campus" name="campus_id" class="form-select" required>
              <option value="">Select Campus</option>
            </select>
            <div class="invalid-feedback">Please select a campus.</div>
          </div>

          <div class="mb-3">
            <label for="department" class="form-label">Department</label>
            <select id="department" name="department_id" class="form-select" required>
              <option value="">Select Department</option>
            </select>
            <div class="invalid-feedback">Please select a department.</div>
          </div>

          <div class="mb-3">
            <label for="course" class="form-label">Course</label>
            <select id="course" name="course_id" class="form-select" required>
              <option value="">Select Course</option>
            </select>
            <div class="invalid-feedback">Please select a course.</div>
          </div>

          <div class="form-check mt-3 mb-4">
            <input class="form-check-input" type="checkbox" id="agree" required>
            <label class="form-check-label small text-muted" for="agree">
              I confirm that I am an enrolled student of Pampanga State University and
              that the information provided is correct.
            </label>
          </div>

          <button type="submit" class="btn btn-maroon w-100 fw-semibold">Register Account</button>
        </form>

        <div id="verificationBox" class="d-none"></div>

        <script>
          const form = document.getElementById('registerForm');

          form.addEventListener('submit', function (e) {
            e.preventDefault();

            const password = document.getElementById('password');
            const confirm  = document.getElementById('confirm_password');
            const campus   = document.getElementById('campus');
            const dept     = document.getElementById('department');
            const course   = document.getElementById('course');
            const minLen   = 6;

            let valid = true;

            // --- Password length check ---
            if (password.value.trim().length < minLen) {
              password.classList.add('is-invalid');
              valid = false;
            } else {
              password.classList.remove('is-invalid');
            }

            // --- Password match check ---
            if (password.value.trim() !== confirm.value.trim()) {
              confirm.classList.add('is-invalid');
              valid = false;
            } else {
              confirm.classList.remove('is-invalid');
            }

            // --- Campus selection check ---
            if (!campus.value) {
              campus.classList.add('is-invalid');
              valid = false;
            } else {
              campus.classList.remove('is-invalid');
            }

            // --- Department selection check ---
            if (!dept.value) {
              dept.classList.add('is-invalid');
              valid = false;
            } else {
              dept.classList.remove('is-invalid');
            }

            // --- Course selection check ---
            if (!course.value) {
              course.classList.add('is-invalid');
              valid = false;
            } else {
              course.classList.remove('is-invalid');
            }

            if (!valid) return; // stop submission if validation fails

            // --- Submit form via fetch ---
            const formData = new FormData(form);

            fetch('verifyAccount/register_process.php', {
              method: 'POST',
              body: formData
            })
              .then(res => res.json())
              .then(data => {
                if (data.success) {
                  form.classList.add('d-none');
                  showVerificationBox(data.email);
                } else {
                  alert(data.message || 'Registration failed');
                }
              })
              .catch(() => alert('An error occurred'));
          });

          function showVerificationBox(email) {
            const box = document.getElementById('verificationBox');
            box.innerHTML = `
              <div class="text-center">
                <h5 class="text-maroon fw-bold">Email Verification</h5>
                <p class="small mb-3">A 6‑digit code was sent to <strong>${email}</strong></p>
                <input type="text" id="codeInput" class="form-control mb-3 text-center" placeholder="Enter confirmation code">
                <button class="btn btn-maroon w-100" onclick="verifyCode('${email}')">Verify Code</button>
              </div>`;
            box.classList.remove('d-none');
          }

          function verifyCode(email) {
            const code = document.getElementById('codeInput').value;
            fetch('verifyAccount/verify_code.php', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ email, code })
            })
              .then(res => res.json())
              .then(data => {
                if (data.success) {
                  alert('Account verified! You may now log in.');
                  location.reload();
                } else {
                  alert(data.message || 'Invalid code');
                }
              });
          }
        </script>
      </div>

      <div class="modal-footer border-0 justify-content-center">
        <p class="small">Already have an account?
          <a href="#" class="link-maroon" data-bs-toggle="modal"
             data-bs-target="#loginModal" data-bs-dismiss="modal">Login Here</a>
        </p>
      </div>
    </div>
  </div>
</div>
<!-- ========================= -->
<!-- END REGISTER MODAL -->
<!-- ========================= -->