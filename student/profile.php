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
    
    // 🔐 Additional strength validation (server-side)
    $hasUpper = preg_match('/[A-Z]/', $new);
    $hasNumber = preg_match('/[0-9]/', $new);
    $hasSpecial = preg_match('/[!@#$%^&*(),.?":{}|<>_\-+=\[\]\\\\\/`~]/', $new);
    
    if (!$hasUpper || !$hasNumber || !$hasSpecial) {
        echo json_encode(['success' => false, 'message' => 'Password must contain at least one uppercase letter, one number, and one special character.']);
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

// === 🔐 Fetch Recent Login Activity ===
$loginHistory = [];
try {
    $stmt = $conn->prepare("
        SELECT ip_address, user_agent, login_at 
        FROM login_history 
        WHERE user_id = ? 
        ORDER BY login_at DESC 
        LIMIT 10
    ");
    $stmt->execute([$student_id]);
    $loginHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Silently fail if table doesn't exist
}

// === Helper Function: Parse User Agent ===
function parseUserAgent($userAgent) {
    $browser = 'Unknown Browser';
    $os = 'Unknown OS';
    $device = 'desktop';
    
    // Detect Browser
    if (preg_match('/Firefox\/([\d.]+)/', $userAgent, $matches)) {
        $browser = 'Firefox ' . explode('.', $matches[1])[0];
    } elseif (preg_match('/Edg\/([\d.]+)/', $userAgent)) {
        $browser = 'Edge';
    } elseif (preg_match('/Chrome\/([\d.]+)/', $userAgent, $matches)) {
        $browser = 'Chrome ' . explode('.', $matches[1])[0];
    } elseif (preg_match('/Safari\/([\d.]+)/', $userAgent)) {
        if (!preg_match('/Chrome/', $userAgent)) {
            $browser = 'Safari';
        }
    } elseif (preg_match('/MSIE|Trident/', $userAgent)) {
        $browser = 'Internet Explorer';
    }
    
    // Detect OS
    if (preg_match('/Windows NT ([\d.]+)/', $userAgent, $matches)) {
        $version = $matches[1];
        if ($version == '10.0') $os = 'Windows 10/11';
        elseif ($version == '6.3') $os = 'Windows 8.1';
        elseif ($version == '6.2') $os = 'Windows 8';
        elseif ($version == '6.1') $os = 'Windows 7';
        else $os = 'Windows';
    } elseif (preg_match('/Mac OS X ([\d_]+)/', $userAgent, $matches)) {
        $os = 'macOS';
    } elseif (preg_match('/Linux/', $userAgent)) {
        $os = 'Linux';
    } elseif (preg_match('/Android ([\d.]+)/', $userAgent, $matches)) {
        $os = 'Android ' . explode('.', $matches[1])[0];
        $device = 'mobile';
    } elseif (preg_match('/iPhone|iPad|iPod/', $userAgent)) {
        $os = preg_match('/iPad/', $userAgent) ? 'iPad' : 'iPhone';
        $device = 'mobile';
    }
    
    return [
        'browser' => $browser,
        'os' => $os,
        'device' => $device,
        'icon' => $device === 'mobile' ? 'phone' : 'laptop'
    ];
}

// === Helper Function: Get Browser Icon ===
function getBrowserIcon($browser) {
    if (stripos($browser, 'Chrome') !== false) return '🌐';
    if (stripos($browser, 'Firefox') !== false) return '🦊';
    if (stripos($browser, 'Safari') !== false) return '🧭';
    if (stripos($browser, 'Edge') !== false) return '🔷';
    return '🌍';
}

// === Get Current Session IP ===
$currentIP = $_SERVER['REMOTE_ADDR'];
if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
    $currentIP = $_SERVER['HTTP_CLIENT_IP'];
} elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    $currentIP = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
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

      <!-- 🔐 Security / Password Card -->
      <div class="stud-prof-card stud-prof-security-card">
        <div class="stud-prof-card-header">
          <i class="bi bi-shield-lock-fill"></i>
          <h2 class="stud-prof-card-title">Security Settings</h2>
        </div>
        <div class="stud-prof-card-body">
          <form id="profilePasswordForm" autocomplete="off">
            
            <!-- Current Password -->
            <div class="stud-prof-form-row">
              <div class="stud-prof-form-group">
                <label class="stud-prof-input-label">
                  <i class="bi bi-key"></i>
                  Current Password
                </label>
                <div class="stud-password-input-wrapper">
                  <input type="password" 
                         class="stud-prof-input stud-password-field" 
                         id="oldPassword" 
                         placeholder="Enter current password" 
                         autocomplete="off">
                  <button type="button" class="stud-password-toggle-btn" data-target="oldPassword" tabindex="-1">
                    <i class="bi bi-eye"></i>
                  </button>
                </div>
              </div>
            </div>

            <!-- New Password & Confirm Password -->
            <div class="stud-prof-form-row stud-prof-two-cols">
              
              <!-- New Password -->
              <div class="stud-prof-form-group">
                <label class="stud-prof-input-label">
                  <i class="bi bi-lock"></i>
                  New Password
                </label>
                <div class="stud-password-input-wrapper">
                  <input type="password" 
                         class="stud-prof-input stud-password-field" 
                         id="newPassword" 
                         placeholder="Create a strong password" 
                         autocomplete="off">
                  <button type="button" class="stud-password-toggle-btn" data-target="newPassword" tabindex="-1">
                    <i class="bi bi-eye"></i>
                  </button>
                </div>
                
                <!-- 🔐 Password Strength Bar -->
                <div class="stud-password-strength-container">
                  <div class="stud-password-strength-bar">
                    <div id="studStrengthBar" class="stud-strength-fill"></div>
                  </div>
                  <small id="studStrengthText" class="stud-strength-text text-muted">Enter a password</small>
                </div>
                
                <!-- 🔐 Password Requirements Checklist -->
                <div class="stud-password-requirements">
                  <div id="stud-req-length" class="stud-requirement">
                    <i class="bi bi-circle"></i>
                    <span>At least 6 characters</span>
                  </div>
                  <div id="stud-req-upper" class="stud-requirement">
                    <i class="bi bi-circle"></i>
                    <span>One uppercase letter</span>
                  </div>
                  <div id="stud-req-number" class="stud-requirement">
                    <i class="bi bi-circle"></i>
                    <span>One number</span>
                  </div>
                  <div id="stud-req-special" class="stud-requirement">
                    <i class="bi bi-circle"></i>
                    <span>One special character</span>
                  </div>
                </div>
              </div>

              <!-- Confirm Password -->
              <div class="stud-prof-form-group">
                <label class="stud-prof-input-label">
                  <i class="bi bi-check-circle"></i>
                  Confirm Password
                </label>
                <div class="stud-password-input-wrapper">
                  <input type="password" 
                         class="stud-prof-input stud-password-field" 
                         id="confirmPassword" 
                         placeholder="Re-enter new password" 
                         autocomplete="off">
                  <button type="button" class="stud-password-toggle-btn" data-target="confirmPassword" tabindex="-1">
                    <i class="bi bi-eye"></i>
                  </button>
                </div>
                
                <!-- 🔐 Password Match Indicator -->
                <div id="studPasswordMatch" class="stud-password-match d-none">
                  <i class="bi bi-check-circle-fill"></i>
                  <span>Passwords match</span>
                </div>
              </div>
            </div>

            <div class="stud-prof-form-actions">
              <button type="submit" class="stud-prof-save-btn" id="updatePasswordBtn">
                <i class="bi bi-shield-check me-2"></i>
                Update Password
              </button>
            </div>

          </form>
        </div>
      </div>

      <!-- 🔐 Recent Login Activity Card -->
      <div class="stud-prof-card stud-prof-activity-card">
        <div class="stud-prof-card-header">
          <i class="bi bi-clock-history"></i>
          <h2 class="stud-prof-card-title">Recent Login Activity</h2>
        </div>
        <div class="stud-prof-card-body">
          
          <?php if (empty($loginHistory)): ?>
            <!-- No Activity State -->
            <div class="stud-prof-no-activity">
              <div class="stud-prof-no-activity-icon">
                <i class="bi bi-shield-check"></i>
              </div>
              <p class="stud-prof-no-activity-text">No recent login activity found</p>
            </div>
          <?php else: ?>
            
            <?php 
            $first = true;
            foreach ($loginHistory as $index => $login): 
              $agentInfo = parseUserAgent($login['user_agent']);
              $browserEmoji = getBrowserIcon($agentInfo['browser']);
              $isCurrent = $first && $login['ip_address'] === $currentIP;
              $first = false;
            ?>
            
            <div class="stud-prof-activity-item <?= $isCurrent ? 'current-session' : '' ?>">
              
              <!-- Device Icon -->
              <div class="stud-prof-activity-icon <?= $agentInfo['device'] ?>">
                <i class="bi bi-<?= $agentInfo['icon'] ?>"></i>
              </div>

              <!-- Activity Details -->
              <div class="stud-prof-activity-details">
                <div class="stud-prof-activity-header">
                  <h4 class="stud-prof-activity-title">
                    <?= $browserEmoji ?> <?= htmlspecialchars($agentInfo['browser']) ?> on <?= htmlspecialchars($agentInfo['os']) ?>
                    <?php if ($isCurrent): ?>
                      <span class="stud-prof-current-badge">
                        <i class="bi bi-check-circle-fill"></i> Current Session
                      </span>
                    <?php endif; ?>
                  </h4>
                </div>
                
                <div class="stud-prof-activity-meta">
                  <span class="stud-prof-activity-ip">
                    <i class="bi bi-geo-alt-fill"></i>
                    <?= htmlspecialchars($login['ip_address']) ?>
                  </span>
                  <span class="stud-prof-activity-time">
                    <i class="bi bi-clock-fill"></i>
                    <?php
                    $loginTime = new DateTime($login['login_at']);
                    $now = new DateTime();
                    $diff = $now->diff($loginTime);
                    
                    if ($diff->days == 0 && $diff->h == 0 && $diff->i < 1) {
                        echo 'Just now';
                    } elseif ($diff->days == 0 && $diff->h == 0) {
                        echo $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
                    } elseif ($diff->days == 0) {
                        echo $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
                    } elseif ($diff->days == 1) {
                        echo 'Yesterday at ' . $loginTime->format('g:i A');
                    } else {
                        echo $loginTime->format('M j, Y \a\t g:i A');
                    }
                    ?>
                  </span>
                </div>
              </div>

              <!-- Security Indicator -->
              <div class="stud-prof-activity-status">
                <?php if ($isCurrent): ?>
                  <span class="stud-prof-status-badge success">
                    <i class="bi bi-shield-check"></i>
                  </span>
                <?php else: ?>
                  <span class="stud-prof-status-badge neutral">
                    <i class="bi bi-shield"></i>
                  </span>
                <?php endif; ?>
              </div>

            </div>
            
            <?php endforeach; ?>

            <!-- Security Notice -->
            <div class="stud-prof-security-notice">
              <i class="bi bi-info-circle-fill"></i>
              <span>
                If you notice any unfamiliar activity, please change your password immediately and contact support.
              </span>
            </div>

          <?php endif; ?>

        </div>
      </div>

    </div>

  </div>
</div>