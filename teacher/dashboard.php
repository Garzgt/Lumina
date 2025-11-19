<?php
session_start();
require_once "../config/db.php";
if ($_SESSION['role'] !== 'teacher') {
  header("Location: ../index.php");
  exit;
}
$user_id = $_SESSION['user_id'];

/* Grade Files Uploaded */
$gradeFilesUploaded = $conn->query("SELECT COUNT(*) FROM official_grades WHERE teacher_id=$user_id")->fetchColumn();

/* Recent Grade Uploads */
$recentUploads = $conn->query("
  SELECT grade_id, subject_name, grade_file, uploaded_at
  FROM official_grades
  WHERE teacher_id=$user_id
  ORDER BY uploaded_at DESC
  LIMIT 5
");

/* Last Upload */
$lastUpload = $conn->query("
  SELECT grade_id, subject_name, grade_file, uploaded_at
  FROM official_grades
  WHERE teacher_id=$user_id
  ORDER BY uploaded_at DESC
  LIMIT 1
")->fetch(PDO::FETCH_ASSOC);

/* ✅ FIXED: Announcements - Only for this teacher or broadcast to all */
$ann = $conn->prepare("
  SELECT message, sent_at 
  FROM notifications 
  WHERE type='announcement' 
    AND (recipient_id = :user_id OR recipient_id IS NULL)
  ORDER BY sent_at DESC 
  LIMIT 5
");
$ann->execute(['user_id' => $user_id]);
?>

<!-- Teacher Dashboard Container -->
<div class="teach-dash-container">
  
  <!-- Welcome Header -->
  <div class="teach-dash-header">
    <div class="teach-dash-header-content">
      <div class="teach-dash-greeting">
        <h1 class="teach-dash-title">Welcome Back, <?= htmlspecialchars($_SESSION['full_name'] ?? 'Teacher') ?>!</h1>
        <p class="teach-dash-subtitle">
          <i class="bi bi-info-circle me-2"></i>
          Upload and manage official grade files for the subjects you handle each semester.
        </p>
      </div>
      <div class="teach-dash-action">
        <a href="upload.php" class="teach-dash-upload-btn ajax-link">
          <i class="bi bi-cloud-upload me-2"></i>
          Upload Grade File
        </a>
      </div>
    </div>
  </div>

  <!-- Stats & Content Grid -->
  <div class="teach-dash-grid">
    
    <!-- Left Column: Stats Cards -->
    <div class="teach-dash-sidebar">
      
      <!-- Total Uploads Card -->
      <div class="teach-dash-stat-card">
        <div class="teach-dash-stat-icon">
          <i class="bi bi-file-earmark-spreadsheet"></i>
        </div>
        <div class="teach-dash-stat-content">
          <div class="teach-dash-stat-label">Grade Files Uploaded</div>
          <div class="teach-dash-stat-value"><?= $gradeFilesUploaded ?></div>
        </div>
      </div>

      <!-- Last Upload Card -->
      <div class="teach-dash-last-upload-card">
        <div class="teach-dash-card-header">
          <i class="bi bi-clock-history"></i>
          <h3 class="teach-dash-card-title">Your Last Upload</h3>
        </div>
        <div class="teach-dash-card-body">
          <?php if ($lastUpload): ?>
            <div class="teach-dash-upload-info">
              <div class="teach-dash-info-row">
                <span class="teach-dash-info-label">Subject:</span>
                <span class="teach-dash-info-value"><?= htmlspecialchars($lastUpload['subject_name']) ?></span>
              </div>
              <div class="teach-dash-info-row">
                <span class="teach-dash-info-label">Date:</span>
                <span class="teach-dash-info-value"><?= date('M d, Y', strtotime($lastUpload['uploaded_at'])) ?></span>
              </div>
              <div class="teach-dash-info-row">
                <span class="teach-dash-info-label">Time:</span>
                <span class="teach-dash-info-value"><?= date('h:i A', strtotime($lastUpload['uploaded_at'])) ?></span>
              </div>
            </div>
            <a href="../download_grade.php?id=<?= $lastUpload['grade_id'] ?>" 
               target="_blank" 
               class="teach-dash-view-btn">
              <i class="bi bi-eye me-2"></i>View File
            </a>
          <?php else: ?>
            <div class="teach-dash-empty-state">
              <i class="bi bi-inbox"></i>
              <p>No uploads yet</p>
            </div>
          <?php endif; ?>
        </div>
      </div>

    </div>

    <!-- Middle Column: Recent Uploads -->
    <div class="teach-dash-main-content">
      <div class="teach-dash-recent-card">
        <div class="teach-dash-card-header">
          <i class="bi bi-list-ul"></i>
          <h3 class="teach-dash-card-title">Recent Grade Uploads</h3>
        </div>
        <div class="teach-dash-card-body">
          <?php if ($recentUploads->rowCount() > 0): ?>
            <div class="teach-dash-upload-list">
              <?php $i=1; while($r = $recentUploads->fetch(PDO::FETCH_ASSOC)): ?>
                <div class="teach-dash-upload-item">
                  <div class="teach-dash-upload-number"><?= $i++ ?></div>
                  <div class="teach-dash-upload-details">
                    <div class="teach-dash-upload-subject"><?= htmlspecialchars($r['subject_name']) ?></div>
                    <div class="teach-dash-upload-date">
                      <i class="bi bi-calendar3 me-1"></i>
                      <?= date('M d, Y • h:i A', strtotime($r['uploaded_at'])) ?>
                    </div>
                  </div>
                  <div class="teach-dash-upload-actions">
                    <?php if ($r['grade_file']): ?>
                      <a href="../download_grade.php?id=<?= $r['grade_id'] ?>" 
                         target="_blank" 
                         class="teach-dash-view-link">
                        <i class="bi bi-eye"></i>
                        View
                      </a>
                    <?php else: ?>
                      <span class="teach-dash-na">N/A</span>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endwhile; ?>
            </div>
          <?php else: ?>
            <div class="teach-dash-empty-state">
              <i class="bi bi-folder2-open"></i>
              <p>No recent uploads found</p>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Right Column: Announcements -->
    <div class="teach-dash-announcements">
      <div class="teach-dash-ann-card">
        <div class="teach-dash-card-header">
          <i class="bi bi-megaphone"></i>
          <h3 class="teach-dash-card-title">Announcements</h3>
        </div>
        <div class="teach-dash-card-body">
          <?php if ($ann->rowCount() > 0): ?>
            <div class="teach-dash-ann-list">
              <?php while($a = $ann->fetch(PDO::FETCH_ASSOC)): ?>
                <div class="teach-dash-ann-item">
                  <div class="teach-dash-ann-icon">
                    <i class="bi bi-bell-fill"></i>
                  </div>
                  <div class="teach-dash-ann-content">
                    <div class="teach-dash-ann-message"><?= nl2br(htmlspecialchars($a['message'])) ?></div>
                    <div class="teach-dash-ann-date">
                      <i class="bi bi-clock me-1"></i>
                      <?= date('M d, Y', strtotime($a['sent_at'])) ?>
                    </div>
                  </div>
                </div>
              <?php endwhile; ?>
            </div>
          <?php else: ?>
            <div class="teach-dash-empty-state">
              <i class="bi bi-info-circle"></i>
              <p>No announcements available</p>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

  </div>
</div>