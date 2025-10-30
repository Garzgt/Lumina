<?php
include '../config/db.php';
$notifications = $conn->query("
  SELECT n.notification_id, 
         IFNULL(u.full_name,'All Recipients') AS recipient,
         n.type, n.message, n.sent_at
  FROM notifications n
  LEFT JOIN users u ON n.recipient_id=u.user_id
  ORDER BY n.sent_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

$users = $conn->query("
  SELECT user_id, full_name 
  FROM users 
  WHERE role IN('teacher','student') ORDER BY full_name
")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="not-container">
  
  <!-- Header -->
  <div class="not-header">
    <div class="not-title-section">
      <div class="not-icon">
        <i class="bi bi-megaphone-fill"></i>
      </div>
      <div class="not-title-text">
        <h2 class="not-main-title">Notifications</h2>
        <p class="not-subtitle">Send announcements and updates to users</p>
      </div>
    </div>
    <div class="not-header-actions">
      <button class="not-btn-new" id="newNotifBtn" type="button">
        <i class="bi bi-plus-circle-fill"></i>
        New Notification
      </button>
    </div>
  </div>

  <!-- Stats Cards -->
  <div class="not-stats-grid">
    
    <div class="not-stat-card not-card-total">
      <div class="not-stat-icon">
        <i class="bi bi-bell-fill"></i>
      </div>
      <div class="not-stat-content">
        <h3 class="not-stat-value"><?= count($notifications) ?></h3>
        <p class="not-stat-label">Total Notifications</p>
      </div>
    </div>

    <div class="not-stat-card not-card-announcement">
      <div class="not-stat-icon">
        <i class="bi bi-megaphone-fill"></i>
      </div>
      <div class="not-stat-content">
        <h3 class="not-stat-value">
          <?= count(array_filter($notifications, function($n) { return $n['type'] == 'announcement'; })) ?>
        </h3>
        <p class="not-stat-label">Announcements</p>
      </div>
    </div>

    <div class="not-stat-card not-card-reminder">
      <div class="not-stat-icon">
        <i class="bi bi-alarm-fill"></i>
      </div>
      <div class="not-stat-content">
        <h3 class="not-stat-value">
          <?= count(array_filter($notifications, function($n) { return $n['type'] == 'reminder'; })) ?>
        </h3>
        <p class="not-stat-label">Reminders</p>
      </div>
    </div>

    <div class="not-stat-card not-card-status">
      <div class="not-stat-icon">
        <i class="bi bi-info-circle-fill"></i>
      </div>
      <div class="not-stat-content">
        <h3 class="not-stat-value">
          <?= count(array_filter($notifications, function($n) { return $n['type'] == 'submission_status'; })) ?>
        </h3>
        <p class="not-stat-label">Status Updates</p>
      </div>
    </div>

  </div>

  <!-- Table Card -->
  <div class="not-table-card">
    <div class="not-table-wrapper">
      <table class="not-data-table">
        <thead>
          <tr>
            <th class="not-col-num">#</th>
            <th class="not-col-recipient">Recipient</th>
            <th class="not-col-type">Type</th>
            <th class="not-col-message">Message</th>
            <th class="not-col-date">Sent At</th>
            <th class="not-col-action">Actions</th>
          </tr>
        </thead>
        <tbody id="notifBody">
          <?php if ($notifications): ?>
            <?php $i=1; foreach ($notifications as $n): ?>
              <tr class="not-table-row" data-id="<?= $n['notification_id'] ?>">
                <td class="not-number-cell">
                  <span class="not-row-number"><?= $i++ ?></span>
                </td>
                <td class="not-recipient-cell">
                  <div class="not-recipient-info">
                    <div class="not-recipient-avatar">
                      <i class="bi bi-person-fill"></i>
                    </div>
                    <span class="not-recipient-name"><?= htmlspecialchars($n['recipient']) ?></span>
                  </div>
                </td>
                <td class="not-type-cell">
                  <?php 
                    $typeClass = '';
                    $typeIcon = '';
                    switch($n['type']) {
                      case 'announcement':
                        $typeClass = 'not-type-announcement';
                        $typeIcon = 'bi-megaphone-fill';
                        break;
                      case 'reminder':
                        $typeClass = 'not-type-reminder';
                        $typeIcon = 'bi-alarm-fill';
                        break;
                      case 'submission_status':
                        $typeClass = 'not-type-status';
                        $typeIcon = 'bi-info-circle-fill';
                        break;
                    }
                  ?>
                  <span class="not-type-badge <?= $typeClass ?>">
                    <i class="bi <?= $typeIcon ?>"></i>
                    <?= ucfirst(str_replace('_', ' ', $n['type'])) ?>
                  </span>
                </td>
                <td class="not-message-cell">
                  <div class="not-message-preview">
                    <?= htmlspecialchars(substr($n['message'], 0, 50)) ?><?= strlen($n['message']) > 50 ? '...' : '' ?>
                  </div>
                </td>
                <td class="not-date-cell">
                  <i class="bi bi-calendar-event"></i>
                  <?= date('M d, Y H:i', strtotime($n['sent_at'])) ?>
                </td>
                <td class="not-action-cell">
                  <div class="not-action-group">
                    <button class="not-action-btn not-btn-edit editNotifBtn" title="Edit">
                      <i class="bi bi-pencil-square"></i>
                    </button>
                    <button class="not-action-btn not-btn-delete deleteNotifBtn" title="Delete">
                      <i class="bi bi-trash"></i>
                    </button>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="6" class="not-empty-state">
                <div class="not-empty-content">
                  <div class="not-empty-icon">
                    <i class="bi bi-bell-slash"></i>
                  </div>
                  <h4>No Notifications</h4>
                  <p>Start sending notifications to users</p>
                </div>
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<!-- Modal -->
<div class="modal fade" id="notifModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content not-modal-content">
      <form id="notifForm">
        <input type="hidden" name="notification_id" id="notificationId">
        <div class="modal-header not-modal-header">
          <h5 class="modal-title not-modal-title">
            <i class="bi bi-megaphone-fill"></i>
            <span id="notifModalTitle">New</span> Notification
          </h5>
          <button type="button" class="btn-close not-modal-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body not-modal-body">
          
          <div class="not-form-group">
            <label class="not-form-label">
              <i class="bi bi-people"></i>
              Recipient
            </label>
            <select class="not-form-select" name="recipient_id" id="recipient_id">
              <option value="">📢 All Recipients</option>
              <?php foreach($users as $u): ?>
                <option value="<?= $u['user_id'] ?>">👤 <?= htmlspecialchars($u['full_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="not-form-group">
            <label class="not-form-label">
              <i class="bi bi-tag"></i>
              Type
            </label>
            <select class="not-form-select" name="type" id="type" required>
              <option value="announcement">📢 Announcement</option>
              <option value="reminder">⏰ Reminder</option>
              <option value="submission_status">📊 Submission Status</option>
            </select>
          </div>

          <div class="not-form-group">
            <label class="not-form-label">
              <i class="bi bi-chat-text"></i>
              Message
            </label>
            <textarea class="not-form-textarea" 
                      name="message" 
                      id="message" 
                      rows="4" 
                      placeholder="Enter your message here..."
                      required></textarea>
            <div class="not-char-count">
              <span id="charCount">0</span> / 500 characters
            </div>
          </div>

        </div>
        <div class="modal-footer not-modal-footer">
          <button type="submit" class="not-btn-save">
            <i class="bi bi-send-fill"></i>
            Send Notification
          </button>
          <button type="button" class="not-btn-cancel" data-bs-dismiss="modal">
            <i class="bi bi-x-circle-fill"></i>
            Cancel
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="script/notifications.js"></script>