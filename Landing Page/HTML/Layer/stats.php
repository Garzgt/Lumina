<?php
require_once "config/db.php"; // Adjust path if needed

// Get latest published semester
$sem_stmt = $conn->query("SELECT semester_id FROM semesters WHERE is_published=1 ORDER BY end_date DESC, semester_id DESC LIMIT 1");
$semester_id = $sem_stmt ? $sem_stmt->fetchColumn() : null;
$semester_id = $semester_id ?: 0;

// Applicants this semester (all unique students who submitted)
$applicants_stmt = $conn->prepare("SELECT COUNT(DISTINCT student_id) FROM submissions WHERE semester_id = ?");
$applicants_stmt->execute([$semester_id]);
$applicants = $applicants_stmt->fetchColumn();

// Verified achievers (all unique students with approved submission)
$achievers_stmt = $conn->prepare("SELECT COUNT(DISTINCT student_id) FROM submissions WHERE semester_id = ? AND status = 'approved'");
$achievers_stmt->execute([$semester_id]);
$verified_achievers = $achievers_stmt->fetchColumn();

// Departments participating (with at least one applicant)
$departments_stmt = $conn->prepare("
    SELECT COUNT(DISTINCT u.department_id)
    FROM submissions s
    JOIN users u ON s.student_id = u.user_id
    WHERE s.semester_id = ?
");
$departments_stmt->execute([$semester_id]);
$departments = $departments_stmt->fetchColumn();
?>
<link rel="stylesheet" href="Landing Page/assets/css/stats.css">

<section class="stats">
  <div class="container text-center">
    <h1 class="fw-bold">System Statistics</h1>
    <p class="subtext">Tracking participation and achievement within the current semester.</p>

    <div class="row justify-content-center g-4">
      <div class="col-md-4 col-sm-6">
        <div class="stat-card shadow-sm">
          <img src="Landing Page/assets/img/applicants.png" alt="Applicants Icon" class="stat-icon">
          <h4>Applicants<br>This Semester</h4>
          <p class="number"><?= $applicants ?></p>
        </div>
      </div>

      <div class="col-md-4 col-sm-6">
        <div class="stat-card shadow-sm">
          <img src="Landing Page/assets/img/achievers.png" alt="Achievers Icon" class="stat-icon">
          <h4>Verified<br>Achievers</h4>
          <p class="number"><?= $verified_achievers ?></p>
        </div>
      </div>

      <div class="col-md-4 col-sm-6">
        <div class="stat-card shadow-sm">
          <img src="Landing Page/assets/img/department.png" alt="Department Icon" class="stat-icon">
          <h4>Department<br>Participating</h4>
          <p class="number"><?= $departments ?></p>
        </div>
      </div>
    </div>
  </div>
</section>