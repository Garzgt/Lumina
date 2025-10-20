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

<div class="teacher-profile container-fluid py-4">
  <div class="row mb-4">
    <div class="col-12">
      <h2 class="fw-bold text-maroon mb-3"><i class="bi bi-person-circle me-2"></i>My Profile</h2>
    </div>
  </div>
  <div class="row g-4">
    <div class="col-12 col-md-4">
      <div class="card profile-card shadow-sm text-center p-4">
        <div class="profile-pic mb-3 mx-auto">
          <img src="profile_pic.php?id=<?= $user_id ?>" alt="Profile Picture" class="rounded-circle" width="110" height="110">
        </div>
        <div class="fw-bold fs-5 mb-1"><?= htmlspecialchars($user['full_name']) ?></div>
        <div class="text-muted small mb-2"><?= htmlspecialchars($user['email']) ?></div>
        <form id="profilePicForm" enctype="multipart/form-data">
          <input type="file" name="profile_picture" id="profile_picture" accept="image/*" class="form-control mb-2">
          <button type="submit" class="btn btn-sm btn-maroon w-100">Update Photo</button>
        </form>
      </div>
    </div>
    <div class="col-12 col-md-8">
      <div class="card shadow-sm p-4 mb-4">
        <h5 class="mb-3 text-maroon fw-semibold"><i class="bi bi-pencil-square me-2"></i>Edit Profile</h5>
        <form id="profileForm">
          <div class="mb-3">
            <label for="full_name" class="form-label">Full Name</label>
            <input type="text" class="form-control" id="full_name" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" required>
          </div>
          <div class="mb-3">
            <label for="email" class="form-label">Email (read-only)</label>
            <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" readonly>
          </div>
          <button type="submit" class="btn btn-maroon px-4">Save Changes</button>
        </form>
      </div>
      <div class="card shadow-sm p-4">
        <h5 class="mb-3 text-maroon fw-semibold"><i class="bi bi-key me-2"></i>Change Password</h5>
        <form id="passwordForm">
          <div class="mb-3">
            <label for="current_password" class="form-label">Current Password</label>
            <input type="password" class="form-control" id="current_password" name="current_password" required>
          </div>
          <div class="mb-3">
            <label for="new_password" class="form-label">New Password</label>
            <input type="password" class="form-control" id="new_password" name="new_password" required minlength="6">
          </div>
          <div class="mb-3">
            <label for="confirm_password" class="form-label">Confirm New Password</label>
            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="6">
          </div>
          <button type="submit" class="btn btn-maroon px-4">Change Password</button>
        </form>
      </div>
    </div>
  </div>
</div>