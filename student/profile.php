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
    $profile_img = '../admin/img/psu_logo.png'; // fallback image
}
?>
<div class="profile-header-container">
  <div class="profile-header mb-4 d-flex align-items-center justify-content-center">
    <i class="bi bi-person-circle fs-1 text-maroon me-2"></i>
    <h2 class="fw-bold text-maroon mb-0">My Profile</h2>
  </div>
</div>
<div class="profile-card">
  <div class="profile-avatar">
    <img src="<?= htmlspecialchars($profile_img) ?>" alt="Profile Photo" id="profilePhotoPreview">
    <form id="profilePhotoForm" enctype="multipart/form-data">
      <input type="file" name="profile_photo" id="profilePhotoInput" accept="image/*" hidden>
      <button type="button" class="btn btn-outline-maroon mt-2" id="changePhotoBtn">
        <i class="bi bi-camera"></i> Change Photo
      </button>
    </form>
  </div>
  <form class="profile-info" id="profilePasswordForm" autocomplete="off">
    <div class="mb-3">
      <label class="form-label">Full Name</label>
      <input type="text" class="form-control" value="<?= htmlspecialchars($user['full_name']) ?>" readonly>
    </div>
    <div class="mb-3">
      <label class="form-label">Email</label>
      <input type="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" readonly>
    </div>
    <div class="mb-3">
      <label class="form-label">Course</label>
      <input type="text" class="form-control" value="<?= htmlspecialchars($course) ?>" readonly>
    </div>
    <div class="mb-2 mt-4">
      <label class="form-label">Change Password</label>
    </div>
    <div class="row g-2">
      <div class="col-md-4 mb-2">
        <input type="password" class="form-control" id="oldPassword" placeholder="Old password" autocomplete="off">
      </div>
      <div class="col-md-4 mb-2">
        <input type="password" class="form-control" id="newPassword" placeholder="New password" autocomplete="off">
      </div>
      <div class="col-md-4 mb-2">
        <input type="password" class="form-control" id="confirmPassword" placeholder="Confirm new password" autocomplete="off">
      </div>
    </div>
    <button type="submit" class="btn btn-maroon mt-3" id="saveProfileBtn">
      <i class="bi bi-save"></i> Save Changes
    </button>
  </form>
</div>