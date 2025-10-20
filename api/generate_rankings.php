<?php
require_once "../auth.php";
require_once "../config/db.php";
header('Content-Type: application/json; charset=utf-8');

try {
  if ($_SESSION['role'] !== 'admin') throw new Exception('Unauthorized.');
  $input = json_decode(file_get_contents('php://input'), true);
  $semester_id = $input['semester_id'] ?? 0;
  if (!$semester_id) throw new Exception('Invalid semester.');

  // 1. Get all approved submissions for the semester
  $stmt = $conn->prepare("SELECT s.submission_id, s.student_id, s.gwa, u.campus_id, u.department_id, u.course_id
    FROM submissions s
    JOIN users u ON s.student_id = u.user_id
    WHERE s.status = 'approved' AND s.semester_id = ? AND s.gwa IS NOT NULL
    ORDER BY s.gwa ASC");
  $stmt->execute([$semester_id]);
  $subs = $stmt->fetchAll(PDO::FETCH_ASSOC);

  if (!$subs) throw new Exception('No approved submissions found for this semester.');

  // 2. Rank per department
  $deptRanks = [];
  foreach ($subs as $row) {
    $deptRanks[$row['department_id']][] = $row;
  }

  // 3. Insert/update achievers table
  $conn->beginTransaction();
  $conn->prepare("DELETE FROM achievers WHERE semester_id=?")->execute([$semester_id]);

  $overallRank = 1;
  foreach ($subs as $row) {
    // Department rank
    $deptList = $deptRanks[$row['department_id']];
    $deptRank = array_search($row, $deptList) + 1;

    // Top 25 flag
    $isTop25 = ($overallRank <= 25) ? 1 : 0;

    $stmt2 = $conn->prepare("INSERT INTO achievers
      (student_id, semester_id, gwa, rank_department, rank_overall, campus_id, department_id, course_id, is_top25)
      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt2->execute([
      $row['student_id'], $semester_id, $row['gwa'],
      $deptRank, $overallRank,
      $row['campus_id'], $row['department_id'], $row['course_id'],
      $isTop25
    ]);
    $overallRank++;
  }
  $conn->commit();

  echo json_encode(['success' => true, 'message' => 'Rankings generated and Top 25 flagged!']);
} catch (Exception $e) {
  if ($conn->inTransaction()) $conn->rollBack();
  echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}