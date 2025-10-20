<?php
require_once '../../config/db.php';

/* ==========================================================
   CAMPUSES
   ========================================================== */
if ($_GET['load'] === 'campuses') {
  $stmt = $conn->query("
      SELECT campus_id AS id, campus_name AS name
        FROM campuses
       ORDER BY campus_name
  ");
  echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
  exit;
}

/* ==========================================================
   DEPARTMENTS  (by campus_id)
   ========================================================== */
if ($_GET['load'] === 'departments') {
  $campus = $_GET['campus'] ?? null;

  if ($campus && $campus !== 'all') {
    $stmt = $conn->prepare("
      SELECT department_id AS id, department_name AS name
        FROM departments
       WHERE campus_id = :c
       ORDER BY department_name");
    $stmt->execute([':c' => $campus]);
  } else {
    $stmt = $conn->query("
      SELECT department_id AS id, department_name AS name
        FROM departments ORDER BY department_name");
  }
  echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
  exit;
}

/* ==========================================================
   COURSES (by department_id -> campus_id chain)
   ========================================================== */
if ($_GET['load'] === 'courses') {
  $department = $_GET['department'] ?? null;

  if ($department && $department !== 'all') {
    $stmt = $conn->prepare("
      SELECT course_id AS id, course_name AS name
        FROM courses
       WHERE department_id = :d
       ORDER BY course_name");
    $stmt->execute([':d' => $department]);
  } else {
    $stmt = $conn->query("
      SELECT course_id AS id, course_name AS name
        FROM courses ORDER BY course_name");
  }

  echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
  exit;
}

/* ==========================================================
   SAFE DEFAULT
   ========================================================== */
echo json_encode(['error' => 'Invalid or missing load parameter']);
exit;