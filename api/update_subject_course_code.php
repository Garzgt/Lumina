<?php
require_once "../auth.php";
require_once "../config/db.php";
header('Content-Type: application/json; charset=utf-8');

try {
  if ($_SESSION['role'] !== 'admin') throw new Exception('Unauthorized.');
  $input = json_decode(file_get_contents('php://input'), true);
  $subject_id = $input['subject_id'] ?? 0;
  $course_code = trim($input['course_code'] ?? '');
  if (!$subject_id || !$course_code) throw new Exception('Invalid parameters.');

  // Use subject_record_id as the primary key!
  $stmt = $conn->prepare("UPDATE submitted_subjects SET course_code=? WHERE subject_record_id=?");
  $stmt->execute([$course_code, $subject_id]);
  echo json_encode(['success' => true]);
} catch (Exception $e) {
  echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}