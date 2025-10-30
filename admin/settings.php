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

          <!-- Security Section -->
          <div class="set-form-section">
            <h4 class="set-section-title">
              <i class="bi bi-shield-lock-fill"></i>
              Security Settings
            </h4>
            
            <div class="set-form-row">
              <div class="set-form-group">
                <label class="set-form-label">
                  <i class="bi bi-key"></i>
                  New Password
                </label>
                <input type="password" 
                       class="set-form-input" 
                       name="password" 
                       id="newPassword"
                       placeholder="Leave blank to keep current">
                <div class="set-password-strength" id="passwordStrength"></div>
              </div>

              <div class="set-form-group">
                <label class="set-form-label">
                  <i class="bi bi-key-fill"></i>
                  Confirm Password
                </label>
                <input type="password" 
                       class="set-form-input" 
                       id="confirmPass"
                       placeholder="Re-enter new password">
                <div class="set-password-match" id="passwordMatch"></div>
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