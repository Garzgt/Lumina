<?php
require_once '../config/db.php';
session_start();

// Set timezone to Philippines
date_default_timezone_set('Asia/Manila');

$adminId = $_SESSION['user_id'];
$admin = $conn->prepare("SELECT full_name,email,profile_picture FROM users WHERE user_id=?");
$admin->execute([$adminId]);
$admin = $admin->fetch(PDO::FETCH_ASSOC);

// Get last login activity (optional - if you track this in database)
$lastLogin = date('h:i A'); // Current time in PH timezone
$lastUpdate = date('M d, Y', strtotime('-2 days')); // Example: 2 days ago
?>

<div class="set-container">
  
  <!-- Header -->
  <div class="set-header">
    <div class="set-title-section">
      <div class="set-icon">
        <i class="bi bi-gear-fill"></i>
      </div>
      <div class="set-title-text">
        <h2 class="set-main-title">Settings</h2>
        <p class="set-subtitle">Manage your admin profile and account settings</p>
      </div>
    </div>
  </div>

  <!-- Content Grid -->
  <div class="set-content-grid">
    
    <!-- Profile Card -->
    <div class="set-profile-card">
      <div class="set-profile-header">
        <i class="bi bi-person-circle"></i>
        Profile Information
      </div>
      <div class="set-profile-body">
        <div class="set-profile-image-wrapper">
          <img src="<?= $admin['profile_picture'] ?: '../img/default_user.png' ?>" 
               alt="Admin Photo" 
               class="set-profile-image" 
               id="profilePreview">
          <div class="set-profile-badge">
            <i class="bi bi-shield-fill-check"></i>
          </div>
        </div>
        
        <h3 class="set-profile-name"><?= htmlspecialchars($admin['full_name']) ?></h3>
        <p class="set-profile-email">
          <i class="bi bi-envelope"></i>
          <?= htmlspecialchars($admin['email']) ?>
        </p>
        
        <div class="set-profile-role">
          <span class="set-role-badge">
            <i class="bi bi-star-fill"></i>
            System Administrator
          </span>
        </div>

        <label class="set-upload-btn">
          <i class="bi bi-camera-fill"></i>
          Change Photo
          <input type="file" id="profileUpload" hidden accept="image/*">
        </label>
      </div>
    </div>

    <!-- Settings Form Card -->
    <div class="set-form-card">
      <div class="set-form-header">
        <i class="bi bi-pencil-square"></i>
        Account Settings
      </div>
      <div class="set-form-body">
        <form id="settingsForm">
          
          <!-- Personal Information Section -->
          <div class="set-form-section">
            <h4 class="set-section-title">
              <i class="bi bi-person-fill"></i>
              Personal Information
            </h4>
            
            <div class="set-form-group">
              <label class="set-form-label">
                <i class="bi bi-person"></i>
                Full Name
              </label>
              <input type="text" 
                     class="set-form-input" 
                     name="full_name"
                     value="<?= htmlspecialchars($admin['full_name']) ?>" 
                     placeholder="Enter your full name"
                     required>
            </div>

            <div class="set-form-group">
              <label class="set-form-label">
                <i class="bi bi-envelope"></i>
                Email Address
              </label>
              <input type="email" 
                     class="set-form-input" 
                     name="email"
                     value="<?= htmlspecialchars($admin['email']) ?>" 
                     placeholder="Enter your email address"
                     required>
            </div>
          </div>

          <!-- 🔐 Security Section with Password Strength -->
          <div class="set-form-section">
            <h4 class="set-section-title">
              <i class="bi bi-shield-lock-fill"></i>
              Security Settings
            </h4>
            
            <!-- Current Password -->
            <div class="set-form-group">
              <label class="set-form-label">
                <i class="bi bi-lock"></i>
                Current Password
              </label>
              <div class="set-input-group">
                <input type="password" 
                       class="set-form-input" 
                       name="current_password" 
                       id="currentPassword"
                       placeholder="Enter current password">
                <button type="button" class="set-toggle-password" id="toggleCurrentPassword">
                  <i class="bi bi-eye" id="toggleCurrentPasswordIcon"></i>
                </button>
              </div>
              <small class="set-form-hint">Required to change password</small>
            </div>

            <div class="set-form-row">
              <!-- New Password with Strength Indicator -->
              <div class="set-form-group">
                <label class="set-form-label">
                  <i class="bi bi-key"></i>
                  New Password
                </label>
                <div class="set-input-group">
                  <input type="password" 
                         class="set-form-input" 
                         name="password" 
                         id="newPassword"
                         placeholder="Leave blank to keep current">
                  <button type="button" class="set-toggle-password" id="toggleNewPassword">
                    <i class="bi bi-eye" id="toggleNewPasswordIcon"></i>
                  </button>
                </div>
                
                <!-- 🔐 Password Strength Bar -->
                <div class="set-password-strength-container" id="passwordStrengthContainer" style="display: none;">
                  <div class="set-password-strength-bar">
                    <div id="passwordStrengthBar" class="set-strength-fill"></div>
                  </div>
                  <small id="passwordStrengthText" class="set-strength-text">Enter a password</small>
                </div>
                
                <!-- 🔐 Password Requirements -->
                <div class="set-password-requirements" id="passwordRequirements" style="display: none;">
                  <small id="set-req-length" class="set-requirement">
                    <i class="bi bi-circle"></i> At least 6 characters
                  </small>
                  <small id="set-req-upper" class="set-requirement">
                    <i class="bi bi-circle"></i> One uppercase letter
                  </small>
                  <small id="set-req-number" class="set-requirement">
                    <i class="bi bi-circle"></i> One number
                  </small>
                  <small id="set-req-special" class="set-requirement">
                    <i class="bi bi-circle"></i> One special character
                  </small>
                </div>
              </div>

              <!-- Confirm Password -->
              <div class="set-form-group">
                <label class="set-form-label">
                  <i class="bi bi-key-fill"></i>
                  Confirm Password
                </label>
                <div class="set-input-group">
                  <input type="password" 
                         class="set-form-input" 
                         id="confirmPassword"
                         placeholder="Re-enter new password">
                  <button type="button" class="set-toggle-password" id="toggleConfirmPassword">
                    <i class="bi bi-eye" id="toggleConfirmPasswordIcon"></i>
                  </button>
                </div>
                
                <!-- 🔐 Password Match Indicator -->
                <small id="passwordMatch" class="set-password-match" style="display: none;"></small>
              </div>
            </div>
          </div>

          <!-- Action Buttons -->
          <div class="set-form-actions">
            <button type="submit" class="set-btn-save">
              <i class="bi bi-check-circle-fill"></i>
              Save Changes
            </button>
            <button type="button" class="set-btn-reset">
              <i class="bi bi-arrow-clockwise"></i>
              Reset Form
            </button>
          </div>

        </form>
      </div>
    </div>

  </div>

  <!-- Activity Section -->
  <div class="set-activity-card">
    <div class="set-activity-header">
      <i class="bi bi-clock-history"></i>
      Recent Activity
    </div>
    <div class="set-activity-body">
      <div class="set-activity-item">
        <div class="set-activity-icon">
          <i class="bi bi-box-arrow-in-right"></i>
        </div>
        <div class="set-activity-content">
          <p class="set-activity-text">Last login</p>
          <span class="set-activity-time">Today at <?= $lastLogin ?> (PH Time)</span>
        </div>
      </div>
      <div class="set-activity-item">
        <div class="set-activity-icon">
          <i class="bi bi-pencil"></i>
        </div>
        <div class="set-activity-content">
          <p class="set-activity-text">Profile updated</p>
          <span class="set-activity-time"><?= $lastUpdate ?></span>
        </div>
      </div>
      <div class="set-activity-item">
        <div class="set-activity-icon">
          <i class="bi bi-clock"></i>
        </div>
        <div class="set-activity-content">
          <p class="set-activity-text">Current Time</p>
          <span class="set-activity-time"><?= date('F d, Y - h:i:s A') ?> (PH Time)</span>
        </div>
      </div>
    </div>
  </div>

</div>

<!-- 🔐 Password Strength Styles -->
<style>
/* Input Group for Password Toggle */
.set-input-group {
  position: relative;
  display: flex;
  align-items: center;
}

.set-input-group .set-form-input {
  padding-right: 45px;
}

.set-toggle-password {
  position: absolute;
  right: 0;
  top: 0;
  bottom: 0;
  padding: 0 15px;
  background: transparent;
  border: none;
  cursor: pointer;
  color: #6c757d;
  transition: color 0.3s ease;
}

.set-toggle-password:hover {
  color: #A50000;
}

.set-form-hint {
  display: block;
  font-size: 11px;
  color: #6c757d;
  margin-top: 5px;
}

/* Password Strength Styles */
.set-password-strength-container {
  margin-top: 8px;
}

.set-password-strength-bar {
  height: 6px;
  background-color: #e9ecef;
  border-radius: 3px;
  overflow: hidden;
  margin-bottom: 5px;
}

.set-strength-fill {
  height: 100%;
  width: 0%;
  transition: all 0.3s ease;
  border-radius: 3px;
}

.set-strength-fill.weak {
  width: 25%;
  background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
}

.set-strength-fill.fair {
  width: 50%;
  background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%);
}

.set-strength-fill.good {
  width: 75%;
  background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
}

.set-strength-fill.strong {
  width: 100%;
  background: linear-gradient(135deg, #28a745 0%, #218838 100%);
}

.set-strength-text {
  font-size: 12px;
  display: block;
  font-weight: 600;
  margin-top: 5px;
}

.set-strength-text.weak { color: #dc3545; }
.set-strength-text.fair { color: #ffc107; }
.set-strength-text.good { color: #17a2b8; }
.set-strength-text.strong { color: #28a745; }

/* Password Requirements */
.set-password-requirements {
  display: flex;
  flex-direction: column;
  gap: 4px;
  margin-top: 8px;
}

.set-requirement {
  font-size: 11px;
  color: #6c757d;
  transition: all 0.2s ease;
}

.set-requirement.valid {
  color: #28a745 !important;
  font-weight: 600;
}

.set-requirement.valid i {
  color: #28a745;
}

.set-requirement i {
  font-size: 8px;
  margin-right: 6px;
}

/* Password Match */
.set-password-match {
  display: block;
  font-size: 12px;
  margin-top: 5px;
  font-weight: 600;
}

.set-password-match.match {
  color: #28a745;
}

.set-password-match.no-match {
  color: #dc3545;
}
</style>

<!-- 🔐 Password Strength Script -->
<script>
// ========================================
// 🔐 PASSWORD STRENGTH INDICATOR
// ========================================
(function() {
  'use strict';

  const newPassword = document.getElementById('newPassword');
  const confirmPassword = document.getElementById('confirmPassword');
  const strengthContainer = document.getElementById('passwordStrengthContainer');
  const strengthBar = document.getElementById('passwordStrengthBar');
  const strengthText = document.getElementById('passwordStrengthText');
  const requirementsContainer = document.getElementById('passwordRequirements');
  const passwordMatch = document.getElementById('passwordMatch');

  // Requirements elements
  const reqLength = document.getElementById('set-req-length');
  const reqUpper = document.getElementById('set-req-upper');
  const reqNumber = document.getElementById('set-req-number');
  const reqSpecial = document.getElementById('set-req-special');

  // Show/Hide Password Toggles
  setupPasswordToggle('toggleCurrentPassword', 'currentPassword', 'toggleCurrentPasswordIcon');
  setupPasswordToggle('toggleNewPassword', 'newPassword', 'toggleNewPasswordIcon');
  setupPasswordToggle('toggleConfirmPassword', 'confirmPassword', 'toggleConfirmPasswordIcon');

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

  // Password strength checker
  if (newPassword) {
    newPassword.addEventListener('input', function() {
      const password = this.value;
      
      // Show/hide strength indicators
      if (password.length > 0) {
        strengthContainer.style.display = 'block';
        requirementsContainer.style.display = 'flex';
      } else {
        strengthContainer.style.display = 'none';
        requirementsContainer.style.display = 'none';
      }
      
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
      strengthBar.className = 'set-strength-fill';
      strengthText.className = 'set-strength-text';
      
      if (password.length === 0) {
        strengthText.textContent = 'Enter a password';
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
      
      // Check password match
      checkPasswordMatch();
    });
  }

  // Update requirement indicator
  function updateRequirement(element, isValid) {
    if (!element) return;
    
    if (isValid) {
      element.classList.add('valid');
      element.querySelector('i').className = 'bi bi-check-circle-fill';
    } else {
      element.classList.remove('valid');
      element.querySelector('i').className = 'bi bi-circle';
    }
  }

  // Password match checker
  if (confirmPassword) {
    confirmPassword.addEventListener('input', checkPasswordMatch);
  }

  function checkPasswordMatch() {
    const newPass = newPassword ? newPassword.value : '';
    const confirmPass = confirmPassword ? confirmPassword.value : '';
    
    if (!confirmPass) {
      passwordMatch.style.display = 'none';
      return;
    }
    
    passwordMatch.style.display = 'block';
    
    if (newPass === confirmPass) {
      passwordMatch.classList.add('match');
      passwordMatch.classList.remove('no-match');
      passwordMatch.innerHTML = '<i class="bi bi-check-circle-fill"></i> Passwords match';
    } else {
      passwordMatch.classList.add('no-match');
      passwordMatch.classList.remove('match');
      passwordMatch.innerHTML = '<i class="bi bi-x-circle-fill"></i> Passwords do not match';
    }
  }

})();
</script>

<script>
// Live clock for current time
function updateClock() {
    const now = new Date();
    const options = {
        timeZone: 'Asia/Manila',
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: true
    };
    const phTime = now.toLocaleString('en-PH', options);
    
    // Update the current time display if exists
    const currentTimeElement = document.querySelector('.set-activity-item:last-child .set-activity-time');
    if (currentTimeElement) {
        currentTimeElement.textContent = phTime + ' (PH Time)';
    }
}

// Update clock every second
setInterval(updateClock, 1000);
updateClock(); // Initial call
</script>

<script src="script/settings.js"></script>