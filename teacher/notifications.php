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

// Count unread
$unread_count = count(array_filter($notifications, fn($n) => !$n['is_read']));
?>

<!-- Notifications Page Header -->
<div class="teach-notif-page-header">
  <div class="teach-notif-header-left">
    <div class="teach-notif-bell-icon">
      <i class="bi bi-bell-fill"></i>
      <?php if ($unread_count > 0): ?>
        <span class="teach-notif-badge-count"><?= $unread_count ?></span>
      <?php endif; ?>
    </div>
    <div class="teach-notif-header-text">
      <h2 class="teach-notif-page-title">Notifications</h2>
      <p class="teach-notif-page-subtitle">
        Stay updated with system announcements and upload reminders
      </p>
    </div>
  </div>
  <?php if ($unread_count > 0): ?>
  <div class="teach-notif-header-right">
    <span class="teach-notif-unread-label">
      <i class="bi bi-circle-fill me-2"></i>
      <?= $unread_count ?> Unread
    </span>
  </div>
  <?php endif; ?>
</div>

<!-- Notifications Feed Container -->
<div class="teach-notif-container">
  <?php if (count($notifications) === 0): ?>
    <!-- Empty State -->
    <div class="teach-notif-empty-state">
      <div class="teach-notif-empty-icon">
        <i class="bi bi-inbox"></i>
      </div>
      <h4 class="teach-notif-empty-title">No Notifications Yet</h4>
      <p class="teach-notif-empty-text">
        You'll see updates about grade uploads and system announcements here.
      </p>
    </div>
  <?php else: ?>
    <!-- Notifications Timeline -->
    <div class="teach-notif-timeline">
      <?php foreach ($notifications as $index => $notif): ?>
        <div class="teach-notif-card <?= !$notif['is_read'] ? 'teach-notif-unread' : 'teach-notif-read' ?>">
          <!-- Timeline Dot -->
          <div class="teach-notif-timeline-dot"></div>
          
          <!-- Card Content -->
          <div class="teach-notif-card-wrapper">
            <!-- Icon Section -->
            <div class="teach-notif-icon-box">
              <i class="bi bi-<?= 
                $notif['type'] === 'announcement' ? 'megaphone-fill' : 
                ($notif['type'] === 'reminder' ? 'clock-fill' : 'file-earmark-check-fill')
              ?>"></i>
            </div>
            
            <!-- Content Section -->
            <div class="teach-notif-content-box">
              <!-- Type Badge -->
              <div class="teach-notif-type-badge teach-notif-type-<?= htmlspecialchars($notif['type']) ?>">
                <?= ucfirst(str_replace('_', ' ', htmlspecialchars($notif['type']))) ?>
              </div>
              
              <!-- Message -->
              <div class="teach-notif-message">
                <?= nl2br(htmlspecialchars($notif['message'])) ?>
              </div>
              
              <!-- Footer -->
              <div class="teach-notif-footer">
                <div class="teach-notif-timestamp">
                  <i class="bi bi-clock me-1"></i>
                  <?= date('M d, Y • h:i A', strtotime($notif['sent_at'])) ?>
                </div>
                
                <?php if (!$notif['is_read']): ?>
                  <button class="teach-notif-mark-btn notif-mark-read" 
                          data-id="<?= $notif['notification_id'] ?>" 
                          title="Mark as read">
                    <i class="bi bi-check-circle me-1"></i>
                    Mark as Read
                  </button>
                <?php else: ?>
                  <span class="teach-notif-read-label">
                    <i class="bi bi-check-all me-1"></i>Read
                  </span>
                <?php endif; ?>
              </div>
            </div>
            
            <!-- Unread Indicator -->
            <?php if (!$notif['is_read']): ?>
              <div class="teach-notif-unread-indicator">
                <i class="bi bi-circle-fill"></i>
              </div>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="script/notifications.js"></script>