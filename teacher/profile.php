<?php
session_start();
require_once "../config/db.php";
if ($_SESSION['role'] !== 'teacher') {
  header("Location: ../index.php");
  exit;
}
$user_id = $_SESSION['user_id'];

// Fetch user info
$stmt = $conn->prepare("SELECT full_name, email FROM users WHERE user_id=?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!-- Profile Page Header -->
<div class="teach-profile-page-header">
  <div class="teach-profile-header-icon">
    <i class="bi bi-person-circle"></i>
  </div>
  <div class="teach-profile-header-text">
    <h2 class="teach-profile-page-title">My Profile</h2>
    <p class="teach-profile-page-subtitle">Manage your account information and security settings</p>
  </div>
</div>

<!-- Profile Content -->
<div class="teach-profile-container">
  <div class="teach-profile-grid">
    
    <!-- Left Column: Profile Picture Card -->
    <div class="teach-profile-sidebar">
      <div class="teach-profile-card teach-profile-pic-card">
        <div class="teach-profile-pic-wrapper">
          <div class="teach-profile-pic-frame">
            <img src="profile_pic.php?id=<?= $user_id ?>" 
                 alt="Profile Picture" 
                 class="teach-profile-pic-img" 
                 id="profileImagePreview">
            <div class="teach-profile-pic-overlay">
              <i class="bi bi-camera-fill"></i>
            </div>
          </div>
        </div>
        
        <div class="teach-profile-user-info">
          <h4 class="teach-profile-user-name"><?= htmlspecialchars($user['full_name']) ?></h4>
          <p class="teach-profile-user-email"><?= htmlspecialchars($user['email']) ?></p>
          <div class="teach-profile-role-badge">
            <i class="bi bi-briefcase-fill me-1"></i>Teacher
          </div>
        </div>

        <form id="profilePicForm" enctype="multipart/form-data" class="teach-profile-pic-form">
          <div class="teach-profile-file-input-wrapper">
            <input type="file" 
                   name="profile_picture" 
                   id="profile_picture" 
                   accept="image/*" 
                   class="teach-profile-file-input">
            <label for="profile_picture" class="teach-profile-file-label">
              <i class="bi bi-cloud-upload-fill me-2"></i>
              Choose Photo
            </label>
          </div>
          <button type="submit" class="teach-profile-btn teach-profile-btn-upload">
            <i class="bi bi-check-circle-fill me-2"></i>
            Update Photo
          </button>
        </form>
      </div>
    </div>

    <!-- Right Column: Edit Forms -->
    <div class="teach-profile-main">
      
<!-- Change Password Card (UPDATED WITH SECURITY FEATURES) -->
<div class="teach-profile-card teach-profile-form-card">
  <div class="teach-profile-card-header">
    <div class="teach-profile-card-icon teach-profile-icon-security">
      <i class="bi bi-shield-lock-fill"></i>
    </div>
    <h5 class="teach-profile-card-title">Change Password</h5>
  </div>
  
  <form id="passwordForm" class="teach-profile-form">
    
    <!-- Current Password -->
    <div class="teach-profile-form-group">
      <label for="current_password" class="teach-profile-label">
        <i class="bi bi-key-fill me-2"></i>Current Password
      </label>
      <div class="teach-profile-password-wrapper">
        <input type="password" 
               class="teach-profile-input teach-profile-password-field" 
               id="current_password" 
               name="current_password" 
               required 
               placeholder="Enter current password">
        <button type="button" class="teach-profile-password-toggle" data-target="current_password">
          <i class="bi bi-eye"></i>
        </button>
      </div>
    </div>
    
    <!-- New Password -->
    <div class="teach-profile-form-group">
      <label for="new_password" class="teach-profile-label">
        <i class="bi bi-lock-fill me-2"></i>New Password
      </label>
      <div class="teach-profile-password-wrapper">
        <input type="password" 
               class="teach-profile-input teach-profile-password-field" 
               id="new_password" 
               name="new_password" 
               required 
               minlength="6" 
               placeholder="Create a strong password">
        <button type="button" class="teach-profile-password-toggle" data-target="new_password">
          <i class="bi bi-eye"></i>
        </button>
      </div>
      
      <!-- 🔐 Password Strength Bar -->
      <div class="teach-password-strength-container">
        <div class="teach-password-strength-bar">
          <div id="teachStrengthBar" class="teach-strength-fill"></div>
        </div>
        <small id="teachStrengthText" class="teach-strength-text text-muted">Enter a password</small>
      </div>
      
      <!-- 🔐 Password Requirements Checklist -->
      <div class="teach-password-requirements">
        <div id="teach-req-length" class="teach-requirement">
          <i class="bi bi-circle"></i>
          <span>At least 6 characters</span>
        </div>
        <div id="teach-req-upper" class="teach-requirement">
          <i class="bi bi-circle"></i>
          <span>One uppercase letter</span>
        </div>
        <div id="teach-req-number" class="teach-requirement">
          <i class="bi bi-circle"></i>
          <span>One number</span>
        </div>
        <div id="teach-req-special" class="teach-requirement">
          <i class="bi bi-circle"></i>
          <span>One special character</span>
        </div>
      </div>
    </div>
    
    <!-- Confirm Password -->
    <div class="teach-profile-form-group">
      <label for="confirm_password" class="teach-profile-label">
        <i class="bi bi-check2-circle me-2"></i>Confirm New Password
      </label>
      <div class="teach-profile-password-wrapper">
        <input type="password" 
               class="teach-profile-input teach-profile-password-field" 
               id="confirm_password" 
               name="confirm_password" 
               required 
               minlength="6" 
               placeholder="Re-enter new password">
        <button type="button" class="teach-profile-password-toggle" data-target="confirm_password">
          <i class="bi bi-eye"></i>
        </button>
      </div>
      
      <!-- 🔐 Password Match Indicator -->
      <div id="teachPasswordMatch" class="teach-password-match d-none">
        <i class="bi bi-check-circle-fill"></i>
        <span>Passwords match</span>
      </div>
    </div>
    
    <div class="teach-profile-form-actions">
      <button type="submit" class="teach-profile-btn teach-profile-btn-primary" id="changePasswordBtn">
        <i class="bi bi-shield-check me-2"></i>
        Change Password
      </button>
    </div>
  </form>
</div>

      <!-- Change Password Card -->
      <div class="teach-profile-card teach-profile-form-card">
        <div class="teach-profile-card-header">
          <div class="teach-profile-card-icon teach-profile-icon-security">
            <i class="bi bi-shield-lock-fill"></i>
          </div>
          <h5 class="teach-profile-card-title">Change Password</h5>
        </div>
        
        <form id="passwordForm" class="teach-profile-form">
          <div class="teach-profile-form-group">
            <label for="current_password" class="teach-profile-label">
              <i class="bi bi-key-fill me-2"></i>Current Password
            </label>
            <div class="teach-profile-password-wrapper">
              <input type="password" 
                     class="teach-profile-input" 
                     id="current_password" 
                     name="current_password" 
                     required 
                     placeholder="Enter current password">
              <button type="button" class="teach-profile-password-toggle" data-target="current_password">
                <i class="bi bi-eye-fill"></i>
              </button>
            </div>
          </div>
          
          <div class="teach-profile-form-group">
            <label for="new_password" class="teach-profile-label">
              <i class="bi bi-lock-fill me-2"></i>New Password
            </label>
            <div class="teach-profile-password-wrapper">
              <input type="password" 
                     class="teach-profile-input" 
                     id="new_password" 
                     name="new_password" 
                     required 
                     minlength="6" 
                     placeholder="Enter new password">
              <button type="button" class="teach-profile-password-toggle" data-target="new_password">
                <i class="bi bi-eye-fill"></i>
              </button>
            </div>
            <small class="teach-profile-hint">
              <i class="bi bi-info-circle me-1"></i>Minimum 6 characters
            </small>
          </div>
          
          <div class="teach-profile-form-group">
            <label for="confirm_password" class="teach-profile-label">
              <i class="bi bi-check2-circle me-2"></i>Confirm New Password
            </label>
            <div class="teach-profile-password-wrapper">
              <input type="password" 
                     class="teach-profile-input" 
                     id="confirm_password" 
                     name="confirm_password" 
                     required 
                     minlength="6" 
                     placeholder="Re-enter new password">
              <button type="button" class="teach-profile-password-toggle" data-target="confirm_password">
                <i class="bi bi-eye-fill"></i>
              </button>
            </div>
          </div>
          
          <div class="teach-profile-form-actions">
            <button type="submit" class="teach-profile-btn teach-profile-btn-primary">
              <i class="bi bi-shield-check me-2"></i>
              Change Password
            </button>
          </div>
        </form>
      </div>

    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="script/profile.js"></script>