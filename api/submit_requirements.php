<?php
require_once "../auth.php";
require_once "../config/db.php";
header('Content-Type: application/json; charset=utf-8');

try {
  if (empty($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    echo json_encode(['success'=>false, 'message'=>'Unauthorized access']); exit;
  }

$student_id = $_SESSION['user_id'];
  $stmt = $conn->prepare("SELECT is_verified FROM users WHERE user_id=? LIMIT 1");
  $stmt->execute([$student_id]);
  $user = $stmt->fetch(PDO::FETCH_ASSOC);

  if (!$user || !$user['is_verified']) {
    echo json_encode([
      'success' => false,
      'message' => 'Your account is deactivated by admin. You can no longer submit requirements.'
    ]);
    exit;
  }




  $student_id = $_SESSION['user_id'];
  $semester_id = $_POST['semester_id'] ?? null;
  $remarks = trim($_POST['remarks'] ?? '');
  $gwa = $_POST['gwa'] ?? null;
  $section = trim($_POST['section'] ?? '');
  $subjects_json = $_POST['subjects_json'] ?? '[]';
  $subjects = json_decode($subjects_json, true);

  if (!$semester_id) {
    echo json_encode(['success'=>false, 'message'=>'Missing semester']); exit;
  }

  // prevent duplicate submission
  $check = $conn->prepare("SELECT submission_id FROM submissions WHERE student_id=? AND semester_id=?");
  $check->execute([$student_id, $semester_id]);
  if ($check->fetch()) {
    echo json_encode(['success'=>false, 'message'=>'You already submitted requirements for this semester.']); exit;
  }

  $fields = ['grade_screenshot','certificate_of_registration','student_id_card','formal_picture'];
  $uploaded_blob = [];
  $uploaded_mime = [];

  foreach ($fields as $f) {
    if (!empty($_FILES[$f]['tmp_name'])) {
      $mime = mime_content_type($_FILES[$f]['tmp_name']);
      $allowed = ['image/jpeg','image/png','application/pdf'];
      if (!in_array($mime, $allowed)) throw new Exception("Invalid file type for $f");

      $uploaded_blob[$f] = file_get_contents($_FILES[$f]['tmp_name']);
      $uploaded_mime[$f] = $mime;
    } else {
      $uploaded_blob[$f] = null;
      $uploaded_mime[$f] = null;
    }
  }

  // ----------  TRANSACTION START  ----------
  $conn->beginTransaction();

  // 1. insert main submission (BLOBs and MIME types)
  $stmt = $conn->prepare("INSERT INTO submissions
    (student_id, semester_id, gwa,
     grade_screenshot_blob, grade_screenshot_mime,
     certificate_of_registration_blob, certificate_of_registration_mime,
     student_id_card_blob, student_id_card_mime,
     formal_picture_blob, formal_picture_mime,
     status, remarks, created_at)
     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())");
  $stmt->execute([
    $student_id, $semester_id, $gwa,
    $uploaded_blob['grade_screenshot'], $uploaded_mime['grade_screenshot'],
    $uploaded_blob['certificate_of_registration'], $uploaded_mime['certificate_of_registration'],
    $uploaded_blob['student_id_card'], $uploaded_mime['student_id_card'],
    $uploaded_blob['formal_picture'], $uploaded_mime['formal_picture'],
    'pending', $remarks
  ]);
  $submission_id = $conn->lastInsertId();

  // 2. insert each detected subject row
  if (is_array($subjects) && count($subjects)) {
    $sub = $conn->prepare("INSERT INTO submitted_subjects
        (submission_id, student_id, semester_id, section, course_code, units, equivalent_grade)
        VALUES (?,?,?,?,?,?,?)");
    foreach ($subjects as $s) {
      $sub->execute([
        $submission_id,
        $student_id,
        $semester_id,
        $section ?: null,
        strtoupper(trim($s['code'] ?? '')),
        $s['unit'] ?? 0,
        $s['grade'] ?? 0
      ]);
    }
  }

  $conn->commit();
  echo json_encode(['success'=>true,'message'=>'Requirements and grades submitted successfully.']);

} catch (Exception $e) {
  if ($conn->inTransaction()) $conn->rollBack();
  echo json_encode(['success'=>false,'message'=>'Server error: '.$e->getMessage()]);
}