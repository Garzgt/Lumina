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

<!-- Dashboard Header -->
<div class="stud-dash-header">
    <h1 class="stud-dash-title">
        <i class="bi bi-speedometer2 me-2"></i>Dashboard Overview
    </h1>
    <div class="stud-dash-welcome">
        Welcome back, <span class="stud-dash-username"><?= htmlspecialchars($_SESSION['full_name']); ?></span>! 
        Track your academic achievements and stay updated.
    </div>
</div>

<!-- Stats Cards Grid -->
<div class="stud-dash-stats-grid">
    <!-- GWA Card -->
    <div class="stud-dash-card">
        <div class="stud-dash-card-icon">
            <i class="bi bi-graph-up-arrow"></i>
        </div>
        <div class="stud-dash-card-label">General Weighted Average</div>
        <h2 class="stud-dash-card-value stud-dash-gwa-value"><?= $gwa ?: '—' ?></h2>
    </div>

    <!-- Submission Status Card -->
    <div class="stud-dash-card">
        <div class="stud-dash-card-icon">
            <i class="bi bi-file-earmark-check"></i>
        </div>
        <div class="stud-dash-card-label">Submission Status</div>
        <?php
            $badgeClass = 'stud-dash-badge-none';
            switch (strtolower($status_txt)) {
                case 'approved': $badgeClass = 'stud-dash-badge-approved'; break;
                case 'pending':  $badgeClass = 'stud-dash-badge-pending'; break;
                case 'rejected': $badgeClass = 'stud-dash-badge-rejected'; break;
            }
        ?>
        <span class="stud-dash-status-badge <?= $badgeClass ?>">
            <?= htmlspecialchars(ucfirst($status_txt)); ?>
        </span>
        <div class="stud-dash-card-date">Last updated: <?= $status_date; ?></div>
    </div>

    <!-- Requirements Progress Card -->
    <div class="stud-dash-card">
        <div class="stud-dash-card-icon">
            <i class="bi bi-list-check"></i>
        </div>
        <div class="stud-dash-card-label">Requirements Progress</div>
        <div class="stud-dash-progress-wrapper">
            <div class="stud-dash-progress-bar">
                <div class="stud-dash-progress-fill" style="width: <?= $reqProgress; ?>%;"></div>
            </div>
            <div class="stud-dash-progress-text"><?= $reqProgress; ?>% Complete</div>
        </div>
    </div>

    <!-- Department Rank Card -->
    <div class="stud-dash-card">
        <div class="stud-dash-card-icon">
            <i class="bi bi-award"></i>
        </div>
        <div class="stud-dash-card-label">Department Ranking</div>
        <div class="stud-dash-rank-display <?= $rank_dept ? '' : 'stud-dash-no-rank' ?>">
            <?= $rank_dept ? "#{$rank_dept}" : 'Not Ranked' ?>
        </div>
    </div>
</div>

<!-- Second Row: Top 25 Status & Announcements -->
<div class="stud-dash-row-2col">
    <!-- Overall Top 25 Status -->
    <div class="stud-dash-card">
        <div class="stud-dash-card-icon">
            <i class="bi bi-trophy-fill"></i>
        </div>
        <div class="stud-dash-card-label">Overall Top 25 Status</div>
        <div class="stud-dash-rank-display <?= $rank_overall ? '' : 'stud-dash-no-rank' ?>">
            <?= $rank_overall ? "Rank #{$rank_overall}" : 'Not Listed' ?>
        </div>
    </div>

    <!-- Announcements Card -->
    <div class="stud-dash-announcements-card">
        <div class="stud-dash-announcements-header">
            <div class="stud-dash-announcements-title">
                <i class="bi bi-megaphone-fill stud-dash-announcements-icon"></i>
                Latest Announcements
            </div>
        </div>
        <div class="stud-dash-announcement-list">
            <?php if (count($announcements) > 0): ?>
                <?php foreach ($announcements as $a): ?>
                    <div class="stud-dash-announcement-item">
                        <div class="stud-dash-announcement-message">
                            <?= nl2br(htmlspecialchars($a['message'])) ?>
                        </div>
                        <div class="stud-dash-announcement-time">
                            <i class="bi bi-clock"></i>
                            <?= date('M d, Y • h:i A', strtotime($a['sent_at'])) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="stud-dash-no-announcements">
                    <i class="bi bi-inbox fs-3 text-muted mb-2"></i>
                    <p class="mb-0">No announcements at this time</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Quick Actions Section -->
<div class="stud-dash-quick-actions">
    <!-- Submit Requirements -->
    <a href="submission.php" class="stud-dash-action-card ajax-link">
        <div class="stud-dash-action-icon">
            <i class="bi bi-cloud-upload"></i>
        </div>
        <h3 class="stud-dash-action-title">Submit Requirements</h3>
        <p class="stud-dash-action-desc">
            Upload your grade screenshots, COR, ID, and formal picture
        </p>
    </a>

    <!-- Track Progress -->
    <a href="achievers.php" class="stud-dash-action-card ajax-link">
        <div class="stud-dash-action-icon">
            <i class="bi bi-bar-chart-line"></i>
        </div>
        <h3 class="stud-dash-action-title">Track Your Progress</h3>
        <p class="stud-dash-action-desc">
            Monitor your application status and view achiever rankings
        </p>
    </a>

    <!-- View Notifications -->
    <a href="notifications.php" class="stud-dash-action-card ajax-link">
        <div class="stud-dash-action-icon">
            <i class="bi bi-bell"></i>
        </div>
        <h3 class="stud-dash-action-title">Stay Informed</h3>
        <p class="stud-dash-action-desc">
            Check important updates, deadlines, and announcements
        </p>
    </a>
</div>