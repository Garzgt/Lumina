<?php
require_once "../auth.php";
require_once "../config/db.php";

$student_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM notifications WHERE recipient_id = :id OR recipient_id IS NULL ORDER BY sent_at DESC");
$stmt->execute(['id' => $student_id]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="notif-header mb-4 d-flex align-items-center">
  <i class="bi bi-bell-fill fs-1 text-maroon me-2"></i>
  <h2 class="fw-bold text-maroon mb-0">Notifications</h2>
</div>
<div class="notif-list">
  <?php if (count($notifications) === 0): ?>
    <div class="notif-item text-center text-muted py-5">
      <i class="bi bi-inbox fs-2"></i><br>
      No notifications yet.
    </div>
  <?php endif; ?>
  <?php foreach ($notifications as $notif): ?>
    <div class="notif-item<?= !$notif['is_read'] ? ' notif-new' : '' ?>">
      <div class="notif-icon">
        <i class="bi bi-megaphone-fill"></i>
      </div>
      <div class="notif-content">
        <div class="notif-message<?= !$notif['is_read'] ? ' text-maroon fw-semibold' : ' text-secondary' ?>">
          <?= htmlspecialchars($notif['message']) ?>
          <?php if (!$notif['is_read']): ?>
            <span class="badge bg-maroon ms-2">New</span>
          <?php endif; ?>
        </div>
        <div class="notif-date">
          <?= date('M d, Y h:i A', strtotime($notif['sent_at'])) ?>
        </div>
      </div>
      <?php if (!$notif['is_read']): ?>
        <button class="notif-mark-read" data-id="<?= $notif['notification_id'] ?>" title="Mark as read">
          <i class="bi bi-check2"></i>
        </button>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>
<link rel="stylesheet" href="css/notifications.css">
<!-- Do NOT include the JS here if you use the AJAX loader! -->