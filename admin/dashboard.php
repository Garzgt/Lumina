<?php
session_start();
require_once "../config/db.php";

/* ░░ Summary Cards ░░ */
$totalStudents  = $conn->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
$pendingSubs    = $conn->query("SELECT COUNT(*) FROM submissions WHERE LOWER(status)='pending'")->fetchColumn();
$verifiedAch    = $conn->query("SELECT COUNT(*) FROM submissions WHERE LOWER(status)='approved'")->fetchColumn();
$activeTeachers = $conn->query("SELECT COUNT(*) FROM users WHERE role='teacher' AND is_verified=1")->fetchColumn();

/* ░░ Recent Submissions ░░ */
$submissions = $conn->query("
  SELECT s.submission_id, u.full_name, c.course_code, d.department_name,
         s.status, s.remarks, s.created_at
  FROM submissions s
   JOIN users u        ON s.student_id = u.user_id
   LEFT JOIN courses c ON u.course_id  = c.course_id
   LEFT JOIN departments d ON u.department_id = d.department_id
  ORDER BY s.created_at DESC
  LIMIT 10
");

/* ░░ Departmental Achievers (bar chart) ░░ */
$deptLabels = [];
$deptValues = [];
$rows = $conn->query("
  SELECT d.department_name, COUNT(a.achiever_id) AS total
  FROM achievers a
   JOIN departments d ON a.department_id = d.department_id
  GROUP BY d.department_id
  ORDER BY total DESC
");
foreach ($rows as $r) {
  $deptLabels[] = $r['department_name'];
  $deptValues[] = (int)$r['total'];
}

/* ░░ Submission Status (doughnut chart) ░░ */
$status = $conn->query("
  SELECT 
    SUM(LOWER(status)='approved') AS approved,
    SUM(LOWER(status)='pending')  AS pending,
    SUM(LOWER(status)='rejected') AS rejected 
  FROM submissions
")->fetch(PDO::FETCH_ASSOC);

/* ░░ Announcements ░░ */
$ann = $conn->query("
  SELECT message, sent_at 
  FROM notifications 
  WHERE type='announcement' 
  ORDER BY sent_at DESC 
  LIMIT 5
");
?>

<!-- ===== Dashboard Container ===== -->
<div class="lad-container">

  <!-- ===== Dashboard Header ===== -->
  <div class="lad-header">
    <div class="lad-header-content">
      <h1 class="lad-title">Admin Dashboard</h1>
      <p class="lad-subtitle">Welcome back! Here's what's happening with LUMINA today.</p>
    </div>
  </div>

  <!-- ===== Summary Cards Grid ===== -->
  <div class="lad-stats-grid">
    
    <div class="lad-card lad-card-students">
      <div class="lad-card-icon">
        <i class="bi bi-mortarboard-fill"></i>
      </div>
      <div class="lad-card-body">
        <h3 class="lad-card-value"><?= number_format($totalStudents) ?></h3>
        <p class="lad-card-label">Total Students</p>
      </div>
    </div>

    <div class="lad-card lad-card-pending">
      <div class="lad-card-icon">
        <i class="bi bi-file-earmark-text"></i>
      </div>
      <div class="lad-card-body">
        <h3 class="lad-card-value"><?= number_format($pendingSubs) ?></h3>
        <p class="lad-card-label">Pending Submissions</p>
      </div>
    </div>

    <div class="lad-card lad-card-achievers">
      <div class="lad-card-icon">
        <i class="bi bi-award-fill"></i>
      </div>
      <div class="lad-card-body">
        <h3 class="lad-card-value"><?= number_format($verifiedAch) ?></h3>
        <p class="lad-card-label">Verified Achievers</p>
      </div>
    </div>

    <div class="lad-card lad-card-teachers">
      <div class="lad-card-icon">
        <i class="bi bi-person-fill"></i>
      </div>
      <div class="lad-card-body">
        <h3 class="lad-card-value"><?= number_format($activeTeachers) ?></h3>
        <p class="lad-card-label">Active Teachers</p>
      </div>
    </div>

  </div>

  <!-- ===== Recent Submissions Table ===== -->
  <div class="lad-section">
    <div class="lad-section-header">
      <h2 class="lad-section-title">Recent Submissions</h2>
    </div>
    <div class="lad-table-wrapper">
      <table class="lad-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Student</th>
            <th>Course</th>
            <th>Department</th>
            <th>Status</th>
            <th>Remarks</th>
            <th>Date</th>
          </tr>
        </thead>
        <tbody>
          <?php 
          $i = 1;
          while ($r = $submissions->fetch(PDO::FETCH_ASSOC)):
            $statusLower = strtolower($r['status']);
            $badgeClass = ($statusLower=='approved') ? 'lad-badge-success' : (($statusLower=='pending') ? 'lad-badge-warning' : 'lad-badge-danger');
          ?>
          <tr>
            <td><?= $i++ ?></td>
            <td class="lad-student-name"><?= htmlspecialchars($r['full_name']) ?></td>
            <td><?= htmlspecialchars($r['course_code']) ?></td>
            <td><?= htmlspecialchars($r['department_name']) ?></td>
            <td><span class="lad-badge <?= $badgeClass ?>"><?= htmlspecialchars($r['status']) ?></span></td>
            <td class="lad-remarks"><?= htmlspecialchars($r['remarks']) ?></td>
            <td><?= date('M d, Y', strtotime($r['created_at'])) ?></td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- ===== Charts Section ===== -->
  <div class="lad-charts-grid">
    
    <div class="lad-chart-card">
      <div class="lad-chart-header">
        <h3 class="lad-chart-title">Departmental Achievers</h3>
      </div>
      <div class="lad-chart-body">
        <canvas id="deptChart"></canvas>
      </div>
    </div>

    <div class="lad-chart-card">
      <div class="lad-chart-header">
        <h3 class="lad-chart-title">Submission Status</h3>
      </div>
      <div class="lad-chart-body">
        <canvas id="statusChart"></canvas>
      </div>
    </div>

  </div>

  <!-- ===== Announcements Section ===== -->
  <div class="lad-section lad-announcements">
    <div class="lad-section-header">
      <h2 class="lad-section-title">📢 Announcements</h2>
    </div>
    <div class="lad-announcement-list">
      <?php if ($ann->rowCount() > 0): 
        while($a = $ann->fetch(PDO::FETCH_ASSOC)): ?>
        <div class="lad-announcement-item">
          <div class="lad-announcement-icon">
            <i class="bi bi-megaphone-fill"></i>
          </div>
          <div class="lad-announcement-content">
            <p class="lad-announcement-text"><?= htmlspecialchars($a['message']) ?></p>
            <span class="lad-announcement-date"><?= date('M d, Y', strtotime($a['sent_at'])) ?></span>
          </div>
        </div>
      <?php endwhile; else: ?>
        <div class="lad-announcement-item lad-announcement-empty">
          <p>No announcements available at the moment.</p>
        </div>
      <?php endif; ?>
    </div>
  </div>

</div>

<!-- ===== Pass dynamic chart data ===== -->
<script>
window.dashboardData = {
  deptLabels: <?= json_encode($deptLabels ?? []) ?>,
  deptValues: <?= json_encode($deptValues ?? []) ?>,
  statusCounts: [
    <?= (int)($status['approved'] ?? 0) ?>,
    <?= (int)($status['pending']  ?? 0) ?>,
    <?= (int)($status['rejected'] ?? 0) ?>
  ]
};
</script>