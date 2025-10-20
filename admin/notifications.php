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

<section id="notifications-section" class="py-3">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h3 class="fw-bold text-maroon mb-0">
      <i class="bi bi-megaphone-fill me-2"></i> Notifications
    </h3>
    <button class="btn btn-maroon" id="newNotifBtn">
      <i class="bi bi-plus-circle me-1"></i>New Notification
    </button>
  </div>

  <div class="table-responsive shadow-sm bg-white rounded">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light text-maroon">
        <tr>
          <th>#</th>
          <th>Recipient</th>
          <th>Type</th>
          <th>Message</th>
          <th>Sent At</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="notifBody">
        <?php if ($notifications): $i=1; foreach ($notifications as $n): ?>
          <tr data-id="<?= $n['notification_id'] ?>">
            <td><?= $i++ ?></td>
            <td><?= htmlspecialchars($n['recipient']) ?></td>
            <td><?= ucfirst($n['type']) ?></td>
            <td><?= htmlspecialchars(substr($n['message'],0,50)) ?>...</td>
            <td><?= $n['sent_at'] ?></td>
            <td>
              <button class="btn btn-sm btn-outline-primary editNotifBtn">
                <i class="bi bi-pencil-square"></i>
              </button>
              <button class="btn btn-sm btn-outline-danger deleteNotifBtn">
                <i class="bi bi-trash"></i>
              </button>
            </td>
          </tr>
        <?php endforeach; else: ?>
          <tr><td colspan="6" class="text-center text-muted py-3">No notifications yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- ===== Modal: Add/Edit ===== -->
  <div class="modal fade" id="notifModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <form id="notifForm">
          <input type="hidden" name="notification_id" id="notificationId" />
          <div class="modal-header bg-maroon text-white">
            <h5 class="modal-title">
              <i class="bi bi-megaphone me-2"></i><span id="notifModalTitle">New</span> Notification
            </h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="mb-2">
              <label class="form-label fw-semibold">Recipient</label>
              <select class="form-select" name="recipient_id" id="recipient_id">
                <option value="">All Recipients</option>
                <?php foreach($users as $u): ?>
                  <option value="<?= $u['user_id'] ?>"><?= htmlspecialchars($u['full_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-2">
              <label class="form-label fw-semibold">Type</label>
              <select class="form-select" name="type" id="type" required>
                <option value="announcement">Announcement</option>
                <option value="reminder">Reminder</option>
                <option value="submission_status">Submission Status</option>
              </select>
            </div>
            <div class="mb-2">
              <label class="form-label fw-semibold">Message</label>
              <textarea class="form-control" name="message" id="message" rows="3" required></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="submit" class="btn btn-maroon"><i class="bi bi-save me-1"></i>Save</button>
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</section>