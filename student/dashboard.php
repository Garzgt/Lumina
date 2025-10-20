<?php
require_once "../auth.php";
require_once "../config/db.php";

$student_id = $_SESSION['user_id'];

/* ----- SUMMARY DATA ----- */
$gwa_stmt = $conn->query("SELECT gwa FROM submissions WHERE student_id = $student_id ORDER BY created_at DESC LIMIT 1");
$gwa = $gwa_stmt ? $gwa_stmt->fetchColumn() : null;

$status_stmt = $conn->query("
    SELECT status, created_at,
           certificate_of_registration,
           certificate_of_registration_blob,
           grade_screenshot,
           grade_screenshot_blob,
           student_id_card,
           student_id_card_blob,
           formal_picture,
           formal_picture_blob
    FROM submissions
    WHERE student_id = $student_id
    ORDER BY created_at DESC
    LIMIT 1
");

// Fetch latest 5 announcements (type='announcement')
$ann_stmt = $conn->prepare("SELECT message, sent_at FROM notifications WHERE type='announcement' ORDER BY sent_at DESC LIMIT 5");
$ann_stmt->execute();
$announcements = $ann_stmt->fetchAll(PDO::FETCH_ASSOC);

$status = $status_stmt ? $status_stmt->fetch(PDO::FETCH_ASSOC) : null;

$status_txt  = $status['status'] ?? 'No Submission';
$status_date = isset($status['created_at']) ? date('M d, Y', strtotime($status['created_at'])) : '—';

/* ----- Requirement Progress ----- */
$reqProgress = 0;
if ($status) {
  $filled = 0;
  $total  = 4;
  if (!empty($status['grade_screenshot']) || !empty($status['grade_screenshot_blob'])) $filled++;
  if (!empty($status['certificate_of_registration']) || !empty($status['certificate_of_registration_blob'])) $filled++;
  if (!empty($status['student_id_card']) || !empty($status['student_id_card_blob'])) $filled++;
  if (!empty($status['formal_picture']) || !empty($status['formal_picture_blob'])) $filled++;
  $reqProgress = round(($filled / $total) * 100);
}

/* ----- Rankings ----- */
$rank_dept_stmt   = $conn->query("SELECT rank_department FROM achievers WHERE student_id = $student_id ORDER BY published_at DESC LIMIT 1");
$rank_over_stmt   = $conn->query("SELECT rank_overall FROM achievers WHERE student_id = $student_id ORDER BY published_at DESC LIMIT 1");

$rank_dept    = $rank_dept_stmt ? $rank_dept_stmt->fetchColumn() : null;
$rank_overall = $rank_over_stmt ? $rank_over_stmt->fetchColumn() : null;
?>
<div class="dashboard-header mb-3">
  <h2 class="fw-bold text-maroon">Dashboard – Overview</h2>
  <p class="mb-0">Welcome back, <strong><?= htmlspecialchars($_SESSION['full_name']); ?></strong>!</p>
</div>

<!-- ===== SUMMARY CARDS ===== -->
<div class="dashboard-summary-grid mb-3">
  <!-- My GWA -->
  <div>
    <div class="dash-card position-relative">
      <div class="icon"><i class="bi bi-graph-up"></i></div>
      <div class="label">My GWA</div>
      <h2><?= $gwa ?: '—' ?></h2>
    </div>
  </div>
  <!-- Submission Status -->
  <div>
    <div class="dash-card position-relative">
      <div class="icon"><i class="bi bi-file-earmark-text"></i></div>
      <div class="label">Submission Status</div>
      <?php
        $badgeColor = 'secondary';
        switch (strtolower($status_txt)) {
          case 'approved': $badgeColor = 'success'; break;
          case 'pending':  $badgeColor = 'warning'; break;
          case 'rejected': $badgeColor = 'danger';  break;
        }
      ?>
      <span class="badge bg-<?= $badgeColor ?> px-3">
        <?= htmlspecialchars(ucfirst($status_txt)); ?>
      </span>
      <div class="small text-muted">(<?= $status_date; ?>)</div>
    </div>
  </div>
  <!-- Requirements Progress -->
  <div>
    <div class="dash-card position-relative">
      <div class="icon"><i class="bi bi-list-task"></i></div>
      <div class="label">Requirements Progress</div>
      <div class="progress rounded-pill my-2" style="height:8px;">
        <div class="progress-bar bg-maroon" style="width:<?= $reqProgress; ?>%;"></div>
      </div>
      <small class="text-muted"><?= $reqProgress; ?>% Complete</small>
    </div>
  </div>
  <!-- Department Rank -->
  <div>
    <div class="dash-card position-relative">
      <div class="icon"><i class="bi bi-mortarboard-fill"></i></div>
      <div class="label">Department Rank</div>
      <h5><?= $rank_dept ? "#{$rank_dept}" : '—'; ?></h5>
    </div>
  </div>
</div>

<!-- ===== SECOND ROW: 2 CARDS SIDE BY SIDE ===== -->
<div class="dashboard-row-2 mb-3">
  <!-- Overall Top 25 Status -->
  <div>
    <div class="dash-card position-relative h-100">
      <div class="icon"><i class="bi bi-stars"></i></div>
      <div class="label">Overall Top 25 Status</div>
      <h5><?= $rank_overall ? "#{$rank_overall}" : 'Not Listed'; ?></h5>
    </div>
  </div>
  <!-- Announcements -->
  <div>
    <div class="dash-card position-relative h-100">
      <div class="icon position-absolute end-0 top-0 m-3" style="opacity:0.3;">
        <i class="bi bi-megaphone fs-2"></i>
      </div>
      <div class="label mb-1 fw-semibold">Announcements</div>
      <ul class="dashboard-list mb-0 small">
        <?php if (count($announcements) > 0): ?>
          <?php foreach ($announcements as $a): ?>
            <li>
              <?= nl2br(htmlspecialchars($a['message'])) ?>
              <br>
              <span class="text-muted" style="font-size:0.95em;">
                <?= date('M d, Y h:i A', strtotime($a['sent_at'])) ?>
              </span>
            </li>
          <?php endforeach; ?>
        <?php else: ?>
          <li class="text-muted">No announcements at this time.</li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</div>

<!-- ===== NEXT STEPS / SHORTCUT BLOCKS ===== -->
<div class="row g-3 mt-4">
  <!-- 1️⃣ Submit Requirements  -->
  <div class="col-md-4">
    <a href="submission.php" class="next-link ajax-link">
      <div class="dash-card text-center py-4 h-100">
        <i class="bi bi-cloud-arrow-up text-maroon next-icon"></i>
        <h6 class="mt-2 fw-semibold">Submit Requirements</h6>
        <p class="small text-muted mb-0">
          Upload your grades and COR in the Submission section.
        </p>
      </div>
    </a>
  </div>
  <!-- 2️⃣ Track Your Progress -->
  <div class="col-md-4">
    <a href="achievers.php" class="next-link ajax-link">
      <div class="dash-card text-center py-4 h-100">
        <i class="bi bi-graph-up-arrow text-maroon next-icon"></i>
        <h6 class="mt-2 fw-semibold">Track Your Progress</h6>
        <p class="small text-muted mb-0">
          Monitor application approvals and rankings here.
        </p>
      </div>
    </a>
  </div>
  <!-- 3️⃣ Stay Informed -->
  <div class="col-md-4">
    <a href="notifications.php" class="next-link ajax-link">
      <div class="dash-card text-center py-4 h-100">
        <i class="bi bi-bell text-maroon next-icon"></i>
        <h6 class="mt-2 fw-semibold">Stay Informed</h6>
        <p class="small text-muted mb-0">
          Check announcements for deadlines and achievers.
        </p>
      </div>
    </a>
  </div>
</div>