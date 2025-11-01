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
  
  // Check if certificates exist for this semester
  $certCheck = $conn->prepare("
    SELECT COUNT(*) FROM certificates c 
    JOIN achievers a ON c.achiever_id = a.achiever_id 
    WHERE a.semester_id = ?
  ");
  $certCheck->execute([$semester_id]);
  $hasCertificates = $certCheck->fetchColumn() > 0;

  if ($hasCertificates) {
    // UPDATE existing achievers (preserve achiever_id for certificates)
    $overallRank = 1;
    foreach ($subs as $row) {
      // Department rank
      $deptList = $deptRanks[$row['department_id']];
      $deptRank = array_search($row, $deptList) + 1;

      // Top 25 flag
      $isTop25 = ($overallRank <= 25) ? 1 : 0;

      // Check if achiever exists
      $checkStmt = $conn->prepare("SELECT achiever_id FROM achievers WHERE student_id = ? AND semester_id = ?");
      $checkStmt->execute([$row['student_id'], $semester_id]);
      $existing = $checkStmt->fetch();

      if ($existing) {
        // UPDATE existing achiever
        $updateStmt = $conn->prepare("UPDATE achievers SET 
          gwa = ?, 
          rank_department = ?, 
          rank_overall = ?, 
          campus_id = ?, 
          department_id = ?, 
          course_id = ?, 
          is_top25 = ?
          WHERE achiever_id = ?");
        $updateStmt->execute([
          $row['gwa'], 
          $deptRank, 
          $overallRank,
          $row['campus_id'], 
          $row['department_id'], 
          $row['course_id'],
          $isTop25,
          $existing['achiever_id']
        ]);
      } else {
        // INSERT new achiever
        $insertStmt = $conn->prepare("INSERT INTO achievers
          (student_id, semester_id, gwa, rank_department, rank_overall, campus_id, department_id, course_id, is_top25)
          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $insertStmt->execute([
          $row['student_id'], $semester_id, $row['gwa'],
          $deptRank, $overallRank,
          $row['campus_id'], $row['department_id'], $row['course_id'],
          $isTop25
        ]);
      }
      $overallRank++;
    }
    
    $message = 'Rankings updated successfully! Existing certificates preserved.';
    
  } else {
    // No certificates - safe to delete and recreate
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
    
    $message = 'Rankings generated and Top 25 flagged!';
  }
  
  $conn->commit();

  echo json_encode(['success' => true, 'message' => $message]);
} catch (Exception $e) {
  if ($conn->inTransaction()) $conn->rollBack();
  echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>