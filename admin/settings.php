<?php
require_once '../config/db.php';
session_start();
$adminId = $_SESSION['user_id'];
$admin = $conn->prepare("SELECT full_name,email,profile_picture FROM users WHERE user_id=?");
$admin->execute([$adminId]);
$admin = $admin->fetch(PDO::FETCH_ASSOC);
?>

<section id="settings-section" class="py-3">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h3 class="fw-bold text-maroon mb-0">
      <i class="bi bi-gear-fill me-2"></i> Settings
    </h3>
  </div>

  <div class="row g-3">
    <!-- ===== Profile Card ===== -->
    <div class="col-lg-4 col-md-5">
      <div class="card shadow-sm h-100">
        <div class="card-body text-center">
          <img src="<?= $admin['profile_picture'] ?: 'img/default_user.png' ?>" 
               alt="Admin Photo" 
               class="profile-img rounded-circle mb-3" id="profilePreview">
          <h5 class="fw-bold"><?= htmlspecialchars($admin['full_name']) ?></h5>
          <p class="text-muted small mb-3"><?= htmlspecialchars($admin['email']) ?></p>
          <label class="btn btn-outline-maroon btn-sm">
            <i class="bi bi-upload me-1"></i>Change Photo
            <input type="file" id="profileUpload" hidden accept="image/*">
          </label>
        </div>
      </div>
    </div>

    <!-- ===== Form Card ===== -->
    <div class="col-lg-8 col-md-7">
      <div class="card shadow-sm">
        <div class="card-body">
          <form id="settingsForm">
            <div class="row g-3">
              <div class="col-12">
                <label class="form-label fw-semibold">Full Name</label>
                <input type="text" class="form-control" name="full_name"
                       value="<?= htmlspecialchars($admin['full_name']) ?>" required>
              </div>
              <div class="col-12">
                <label class="form-label fw-semibold">Email</label>
                <input type="email" class="form-control" name="email"
                       value="<?= htmlspecialchars($admin['email']) ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">New Password</label>
                <input type="password" class="form-control" name="password" placeholder="Leave blank to keep current">
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">Confirm Password</label>
                <input type="password" class="form-control" id="confirmPass">
              </div>
            </div>

            <div class="mt-4 d-flex justify-content-end">
              <button class="btn btn-maroon" type="submit">
                <i class="bi bi-save me-1"></i>Save Changes
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>