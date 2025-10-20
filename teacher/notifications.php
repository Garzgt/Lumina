<?php
session_start();
require_once "../config/db.php";
if ($_SESSION['role'] !== 'teacher') {
  header("Location: ../index.php");
  exit;
}
$user_id = $_SESSION['user_id'];

// Fetch notifications for this teacher (personal + global)
$stmt = $conn->prepare("
  SELECT notification_id, message, type, is_read, sent_at
  FROM notifications
  WHERE recipient_id = :uid OR recipient_id IS NULL
  ORDER BY sent_at DESC
  LIMIT 30
");
$stmt->execute(['uid' => $user_id]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="teacher-notifications container-fluid py-4">
  <div class="row mb-4">
    <div class="col-12">
      <h2 class="fw-bold text-maroon mb-3"><i class="bi bi-bell-fill me-2"></i>Notifications</h2>
    </div>
  </div>
  <div class="row">
    <div class="col-12">
      <?php if (count($notifications) > 0): ?>
        <ul class="list-group notification-list">
          <?php foreach ($notifications as $n): ?>
            <li class="list-group-item d-flex align-items-start justify-content-between flex-wrap notification-item <?= $n['is_read'] ? 'read' : 'unread' ?>" data-id="<?= $n['notification_id'] ?>">
              <div class="d-flex align-items-center">
                <span class="notif-icon me-3">
                  <?php if ($n['type'] === 'announcement'): ?>
                    <i class="bi bi-megaphone-fill text-maroon"></i>
                  <?php elseif ($n['type'] === 'reminder'): ?>
                    <i class="bi bi-calendar-event text-maroon"></i>
                  <?php else: ?>
                    <i class="bi bi-info-circle text-maroon"></i>
                  <?php endif; ?>
                </span>
                <div>
                  <div class="notif-message"><?= nl2br(htmlspecialchars($n['message'])) ?></div>
                  <div class="notif-meta text-muted small">
                    <?= date('M d, Y h:i A', strtotime($n['sent_at'])) ?>
                    <?php if (!$n['is_read']): ?>
                      <span class="badge bg-maroon ms-2">New</span>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
              <div class="d-flex flex-column align-items-end ms-3">
                <?php if (!$n['is_read']): ?>
                  <button class="btn btn-sm btn-outline-maroon mark-read-btn" title="Mark as read">
                    <i class="bi bi-check2-circle"></i>
                  </button>
                <?php endif; ?>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <div class="alert alert-info text-center mt-4">
          <i class="bi bi-bell-slash"></i> No notifications yet.
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>