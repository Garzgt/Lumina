<?php
require_once "../auth.php";
require_once "../config/db.php";

$student_id = $_SESSION['user_id'];

// === AJAX: Photo Upload ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_photo') {
    if (!empty($_FILES['profile_photo']['tmp_name'])) {
        $imgData = file_get_contents($_FILES['profile_photo']['tmp_name']);
        $imgMime = mime_content_type($_FILES['profile_photo']['tmp_name']);
        $stmt = $conn->prepare("UPDATE users SET profile_picture_blob = ?, profile_picture_mime = ? WHERE user_id = ?");
        $stmt->execute([$imgData, $imgMime, $student_id]);
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'No file uploaded.']);
    }
    exit;
}

// === AJAX: Password Change ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $old = trim($_POST['old_password'] ?? '');
    $new = trim($_POST['new_password'] ?? '');
    $confirm = trim($_POST['confirm_password'] ?? '');

    $stmt = $conn->prepare("SELECT password FROM users WHERE user_id = ?");
    $stmt->execute([$student_id]);
    $hash = $stmt->fetchColumn();

    if (!$old || !$new || !$confirm) {
        echo json_encode(['success' => false, 'message' => 'All password fields are required.']);
        exit;
    }
    if (!password_verify($old, $hash)) {
        echo json_encode(['success' => false, 'message' => 'Old password is incorrect.']);
        exit;
    }
    if (strlen($new) < 6) {
        echo json_encode(['success' => false, 'message' => 'New password must be at least 6 characters.']);
        exit;
    }
    if ($new !== $confirm) {
        echo json_encode(['success' => false, 'message' => 'New passwords do not match.']);
        exit;
    }
    $newHash = password_hash($new, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
    $stmt->execute([$newHash, $student_id]);
    echo json_encode(['success' => true]);
    exit;
}

// === Fetch Student Info ===
$stmt = $conn->prepare("SELECT full_name, email, profile_picture_blob, profile_picture_mime, course_id FROM users WHERE user_id = ?");
$stmt->execute([$student_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// === Fetch Course Name ===
$course = '';
if ($user && $user['course_id']) {
    $cstmt = $conn->prepare("SELECT course_name FROM courses WHERE course_id = ?");
    $cstmt->execute([$user['course_id']]);
    $course = $cstmt->fetchColumn();
}

// === Prepare Profile Image (BLOB) ===
$profile_img = '';
if ($user && $user['profile_picture_blob']) {
    $mime = $user['profile_picture_mime'] ?: 'image/png';
    $profile_img = 'data:' . $mime . ';base64,' . base64_encode($user['profile_picture_blob']);
} else {
    $profile_img = '../admin/img/psu_logo.png';
}
?>

<!-- Profile Page Container -->
<div class="stud-prof-container">
  
  <!-- Page Header -->
  <div class="stud-prof-header">
    <div class="stud-prof-header-content">
      <div class="stud-prof-header-icon">
        <i class="bi bi-person-circle"></i>
      </div>
      <div>
        <h1 class="stud-prof-title">My Profile</h1>
        <p class="stud-prof-subtitle">Manage your personal information and account security</p>
      </div>
    </div>
  </div>

  <!-- Main Content Grid -->
  <div class="stud-prof-grid">
    
    <!-- LEFT COLUMN: Profile Card -->
    <div class="stud-prof-sidebar">
      <div class="stud-prof-card stud-prof-avatar-card">
        
        <!-- Avatar Section -->
        <div class="stud-prof-avatar-section">
          <div class="stud-prof-avatar-frame">
            <img src="<?= htmlspecialchars($profile_img) ?>" 
                 alt="Profile Photo" 
                 id="profilePhotoPreview" 
                 class="stud-prof-avatar-img">
            <div class="stud-prof-avatar-badge">
              <i class="bi bi-camera-fill"></i>
            </div>
          </div>
          
          <form id="profilePhotoForm" enctype="multipart/form-data">
            <input type="file" 
                   name="profile_photo" 
                   id="profilePhotoInput" 
                   accept="image/*" 
                   hidden>
            <button type="button" 
                    class="stud-prof-upload-btn" 
                    id="changePhotoBtn">
              <i class="bi bi-cloud-upload me-2"></i>
              Change Photo
            </button>
          </form>
        </div>

        <!-- User Info -->
        <div class="stud-prof-user-info">
          <h3 class="stud-prof-user-name"><?= htmlspecialchars($user['full_name']) ?></h3>
          <p class="stud-prof-user-email">
            <i class="bi bi-envelope-fill me-2"></i>
            <?= htmlspecialchars($user['email']) ?>
          </p>
          <p class="stud-prof-user-course">
            <i class="bi bi-mortarboard-fill me-2"></i>
            <?= htmlspecialchars($course ?: 'No Course Assigned') ?>
          </p>
        </div>
      </div>
    </div>

    <!-- RIGHT COLUMN: Info & Password -->
    <div class="stud-prof-main-content">
      
      <!-- Personal Information Card -->
      <div class="stud-prof-card stud-prof-info-card">
        <div class="stud-prof-card-header">
          <i class="bi bi-person-vcard-fill"></i>
          <h2 class="stud-prof-card-title">Personal Information</h2>
        </div>
        <div class="stud-prof-card-body">
          <div class="stud-prof-info-grid">
            
            <div class="stud-prof-info-item">
              <label class="stud-prof-label">
                <i class="bi bi-person"></i>
                Full Name
              </label>
              <div class="stud-prof-value">
                <?= htmlspecialchars($user['full_name']) ?>
              </div>
            </div>

            <div class="stud-prof-info-item">
              <label class="stud-prof-label">
                <i class="bi bi-envelope"></i>
                Email Address
              </label>
              <div class="stud-prof-value">
                <?= htmlspecialchars($user['email']) ?>
              </div>
            </div>

            <div class="stud-prof-info-item stud-prof-full-width">
              <label class="stud-prof-label">
                <i class="bi bi-book"></i>
                Course/Program
              </label>
              <div class="stud-prof-value">
                <?= htmlspecialchars($course ?: 'Not Assigned') ?>
              </div>
            </div>

          </div>
        </div>
      </div>

      <!-- Security / Password Card -->
      <div class="stud-prof-card stud-prof-security-card">
        <div class="stud-prof-card-header">
          <i class="bi bi-shield-lock-fill"></i>
          <h2 class="stud-prof-card-title">Security Settings</h2>
        </div>
        <div class="stud-prof-card-body">
          <form id="profilePasswordForm" autocomplete="off">
            
            <div class="stud-prof-form-row">
              <div class="stud-prof-form-group">
                <label class="stud-prof-input-label">
                  <i class="bi bi-key"></i>
                  Current Password
                </label>
                <input type="password" 
                       class="stud-prof-input" 
                       id="oldPassword" 
                       placeholder="Enter current password" 
                       autocomplete="off">
              </div>
            </div>

            <div class="stud-prof-form-row stud-prof-two-cols">
              <div class="stud-prof-form-group">
                <label class="stud-prof-input-label">
                  <i class="bi bi-lock"></i>
                  New Password
                </label>
                <input type="password" 
                       class="stud-prof-input" 
                       id="newPassword" 
                       placeholder="Min. 6 characters" 
                       autocomplete="off">
              </div>

              <div class="stud-prof-form-group">
                <label class="stud-prof-input-label">
                  <i class="bi bi-check-circle"></i>
                  Confirm Password
                </label>
                <input type="password" 
                       class="stud-prof-input" 
                       id="confirmPassword" 
                       placeholder="Re-enter new password" 
                       autocomplete="off">
              </div>
            </div>

            <div class="stud-prof-form-actions">
              <button type="submit" class="stud-prof-save-btn">
                <i class="bi bi-shield-check me-2"></i>
                Update Password
              </button>
            </div>

          </form>
        </div>
      </div>

    </div>

  </div>
</div>