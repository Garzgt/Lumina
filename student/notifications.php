<?php
require_once "../auth.php";
require_once "../config/db.php";

$student_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM notifications WHERE recipient_id = :id OR recipient_id IS NULL ORDER BY sent_at DESC");
$stmt->execute(['id' => $student_id]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Notifications Page Header -->
<div class="stud-notif-page-header">
  <div class="stud-notif-header-left">
    <div class="stud-notif-bell-icon">
      <i class="bi bi-bell-fill"></i>
      <?php 
        $unread_count = count(array_filter($notifications, fn($n) => !$n['is_read']));
        if ($unread_count > 0):
      ?>
        <span class="stud-notif-badge-count"><?= $unread_count ?></span>
      <?php endif; ?>
    </div>
    <div class="stud-notif-header-text">
      <h2 class="stud-notif-page-title">Notifications</h2>
      <p class="stud-notif-page-subtitle">
        Stay updated with your submission status and announcements
      </p>
    </div>
  </div>
  <?php if ($unread_count > 0): ?>
  <div class="stud-notif-header-right">
    <span class="stud-notif-unread-label">
      <i class="bi bi-circle-fill me-2"></i>
      <?= $unread_count ?> Unread
    </span>
  </div>
  <?php endif; ?>
</div>

<!-- Notifications Feed Container -->
<div class="stud-notif-container">
  <?php if (count($notifications) === 0): ?>
    <!-- Empty State -->
    <div class="stud-notif-empty-state">
      <div class="stud-notif-empty-icon">
        <i class="bi bi-inbox"></i>
      </div>
      <h4 class="stud-notif-empty-title">No Notifications Yet</h4>
      <p class="stud-notif-empty-text">
        You'll see updates about your submissions and announcements here.
      </p>
    </div>
  <?php else: ?>
    <!-- Notifications Timeline -->
    <div class="stud-notif-timeline">
      <?php foreach ($notifications as $index => $notif): ?>
        <div class="stud-notif-card <?= !$notif['is_read'] ? 'stud-notif-unread' : 'stud-notif-read' ?>">
          <!-- Timeline Dot -->
          <div class="stud-notif-timeline-dot"></div>
          
          <!-- Card Content -->
          <div class="stud-notif-card-wrapper">
            <!-- Icon Section -->
            <div class="stud-notif-icon-box">
              <i class="bi bi-<?= 
                $notif['type'] === 'announcement' ? 'megaphone-fill' : 
                ($notif['type'] === 'reminder' ? 'clock-fill' : 'file-earmark-check-fill')
              ?>"></i>
            </div>
            
            <!-- Content Section -->
            <div class="stud-notif-content-box">
              <!-- Type Badge -->
              <div class="stud-notif-type-badge stud-notif-type-<?= htmlspecialchars($notif['type']) ?>">
                <?= ucfirst(str_replace('_', ' ', htmlspecialchars($notif['type']))) ?>
              </div>
              
              <!-- Message -->
              <div class="stud-notif-message">
                <?= nl2br(htmlspecialchars($notif['message'])) ?>
              </div>
              
              <!-- Footer -->
              <div class="stud-notif-footer">
                <div class="stud-notif-timestamp">
                  <i class="bi bi-clock me-1"></i>
                  <?= date('M d, Y • h:i A', strtotime($notif['sent_at'])) ?>
                </div>
                
                <?php if (!$notif['is_read']): ?>
                  <button class="stud-notif-mark-btn notif-mark-read" 
                          data-id="<?= $notif['notification_id'] ?>" 
                          title="Mark as read">
                    <i class="bi bi-check-circle me-1"></i>
                    Mark as Read
                  </button>
                <?php else: ?>
                  <span class="stud-notif-read-label">
                    <i class="bi bi-check-all me-1"></i>Read
                  </span>
                <?php endif; ?>
              </div>
            </div>
            
            <!-- Unread Indicator -->
            <?php if (!$notif['is_read']): ?>
              <div class="stud-notif-unread-indicator">
                <i class="bi bi-circle-fill"></i>
              </div>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>