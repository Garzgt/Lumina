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

<!-- ===== Dashboard Body ===== -->
<div class="dashboard-header">
  <h2>Admin Dashboard</h2>
  <p>Welcome to admin dashboard.</p>
</div>

<!-- ===== Summary Cards ===== -->
<div class="stats-cards">
  <div class="card-item">
    <div class="icon"><i class="bi bi-mortarboard-fill"></i></div>
    <div class="text"><h5>Total Students</h5><h2><?= number_format($totalStudents) ?></h2></div>
  </div>
  <div class="card-item">
    <div class="icon"><i class="bi bi-file-earmark-text"></i></div>
    <div class="text"><h5>Pending Submissions</h5><h2><?= number_format($pendingSubs) ?></h2></div>
  </div>
  <div class="card-item">
    <div class="icon"><i class="bi bi-award"></i></div>
    <div class="text"><h5>Verified Achievers</h5><h2><?= number_format($verifiedAch) ?></h2></div>
  </div>
  <div class="card-item">
    <div class="icon"><i class="bi bi-person"></i></div>
    <div class="text"><h5>Active Teachers</h5><h2><?= number_format($activeTeachers) ?></h2></div>
  </div>
</div>

<!-- ===== Recent Submissions ===== -->
<div class="table-section">
  <h4>Recent Submissions</h4>
  <div class="table-responsive">
    <table class="table table-striped align-middle">
      <thead class="table-light">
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
        <?php $i = 1;
        while ($r = $submissions->fetch(PDO::FETCH_ASSOC)):
          // convert to lowercase for matching classes
          $statusLower = strtolower($r['status']);
          $badge = ($statusLower=='approved')?'success':(($statusLower=='pending')?'warning':'danger'); ?>
        <tr>
          <td><?= $i++ ?></td>
          <td><?= htmlspecialchars($r['full_name']) ?></td>
          <td><?= htmlspecialchars($r['course_code']) ?></td>
          <td><?= htmlspecialchars($r['department_name']) ?></td>
          <td><span class="badge bg-<?= $badge ?> text-uppercase"><?= htmlspecialchars($r['status']) ?></span></td>
          <td><?= htmlspecialchars($r['remarks']) ?></td>
          <td><?= date('Y-m-d', strtotime($r['created_at'])) ?></td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- ===== Charts ===== -->
<div class="charts-section">
  <div class="chart-card">
    <h5>Departmental Achievers</h5>
    <canvas id="deptChart"></canvas>
  </div>
  <div class="chart-card">
    <h5>Submission Status</h5>
    <canvas id="statusChart"></canvas>
  </div>
</div>

<!-- ===== Announcements ===== -->
<div class="announcement-section">
  <h5>Announcements</h5>
  <ul>
    <?php if ($ann->rowCount() > 0): while($a = $ann->fetch(PDO::FETCH_ASSOC)): ?>
      <li>📢 <?= htmlspecialchars($a['message']) ?>
        <small class="text-muted">(<?= date('M d, Y', strtotime($a['sent_at'])) ?>)</small>
      </li>
    <?php endwhile; else: ?>
      <li>No announcements available.</li>
    <?php endif; ?>
  </ul>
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

