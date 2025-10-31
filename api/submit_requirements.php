<?php
require_once "../auth.php";
require_once "../config/db.php";
header('Content-Type: application/json; charset=utf-8');

try {
  if (empty($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    echo json_encode(['success'=>false, 'message'=>'Unauthorized access']); exit;
  }

  $student_id = $_SESSION['user_id'];
  
  // Check if student is verified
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

  $semester_id = $_POST['semester_id'] ?? null;
  $remarks = trim($_POST['remarks'] ?? '');
  $gwa = $_POST['gwa'] ?? null;
  $section = trim($_POST['section'] ?? '');
  $subjects_json = $_POST['subjects_json'] ?? '[]';
  $subjects = json_decode($subjects_json, true);

  if (!$semester_id) {
    echo json_encode(['success'=>false, 'message'=>'Missing semester']); exit;
  }

  // Prevent duplicate submission
  $check = $conn->prepare("SELECT submission_id FROM submissions WHERE student_id=? AND semester_id=?");
  $check->execute([$student_id, $semester_id]);
  if ($check->fetch()) {
    echo json_encode(['success'=>false, 'message'=>'You already submitted requirements for this semester.']); exit;
  }

  // Define file fields
  $fields = ['grade_screenshot','certificate_of_registration','student_id_card','formal_picture'];
  $uploaded_blob = [];
  $uploaded_mime = [];
  
  // Maximum file size (10MB per file)
  $maxFileSize = 10 * 1024 * 1024; // 10MB in bytes

  // Process each file upload
  foreach ($fields as $f) {
    if (!empty($_FILES[$f]['tmp_name'])) {
      
      // Check for upload errors
      if ($_FILES[$f]['error'] !== UPLOAD_ERR_OK) {
        $errorMsg = match($_FILES[$f]['error']) {
          UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => "File $f is too large. Max 10MB allowed.",
          UPLOAD_ERR_PARTIAL => "File $f was only partially uploaded. Please try again.",
          UPLOAD_ERR_NO_FILE => "No file was uploaded for $f.",
          default => "Upload error for $f. Please try again."
        };
        throw new Exception($errorMsg);
      }
      
      // Check file size
      if ($_FILES[$f]['size'] > $maxFileSize) {
        throw new Exception("File $f exceeds 10MB limit. Please compress or resize the file.");
      }
      
      // Verify file exists and is readable
      if (!is_uploaded_file($_FILES[$f]['tmp_name'])) {
        throw new Exception("Invalid upload for $f. Please try again.");
      }
      
      // Validate MIME type
      $mime = mime_content_type($_FILES[$f]['tmp_name']);
      $allowed = ['image/jpeg','image/jpg','image/png','application/pdf'];
      
      if (!in_array(strtolower($mime), $allowed)) {
        throw new Exception("Invalid file type for $f. Only JPG, PNG, and PDF are allowed. Detected: $mime");
      }

      // Read file content
      $fileContent = file_get_contents($_FILES[$f]['tmp_name']);
      
      if ($fileContent === false) {
        throw new Exception("Failed to read file $f. Please try again.");
      }
      
      // Verify content was read
      if (empty($fileContent)) {
        throw new Exception("File $f appears to be empty. Please upload a valid file.");
      }

      $uploaded_blob[$f] = $fileContent;
      $uploaded_mime[$f] = $mime;
      
      // Log successful processing
      error_log("✅ Processed $f: " . strlen($fileContent) . " bytes, MIME: $mime");
      
    } else {
      $uploaded_blob[$f] = null;
      $uploaded_mime[$f] = null;
      error_log("⚠️ No file uploaded for $f");
    }
  }

  // Verify at least one required file was uploaded
  if (empty($uploaded_blob['grade_screenshot'])) {
    throw new Exception("Grade screenshot is required.");
  }
  
  if (empty($uploaded_blob['certificate_of_registration'])) {
    throw new Exception("Certificate of Registration is required.");
  }
  
  if (empty($uploaded_blob['student_id_card'])) {
    throw new Exception("Student ID card is required.");
  }
  
  if (empty($uploaded_blob['formal_picture'])) {
    throw new Exception("Formal picture is required.");
  }

  // ----------  TRANSACTION START  ----------
  $conn->beginTransaction();

  try {
    // 1. Insert main submission (BLOBs and MIME types)
    $stmt = $conn->prepare("INSERT INTO submissions
      (student_id, semester_id, gwa,
       grade_screenshot_blob, grade_screenshot_mime,
       certificate_of_registration_blob, certificate_of_registration_mime,
       student_id_card_blob, student_id_card_mime,
       formal_picture_blob, formal_picture_mime,
       status, remarks, created_at)
       VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())");
    
    $result = $stmt->execute([
      $student_id, 
      $semester_id, 
      $gwa,
      $uploaded_blob['grade_screenshot'], 
      $uploaded_mime['grade_screenshot'],
      $uploaded_blob['certificate_of_registration'], 
      $uploaded_mime['certificate_of_registration'],
      $uploaded_blob['student_id_card'], 
      $uploaded_mime['student_id_card'],
      $uploaded_blob['formal_picture'], 
      $uploaded_mime['formal_picture'],
      'pending', 
      $remarks
    ]);
    
    if (!$result) {
      throw new Exception("Failed to insert submission record.");
    }
    
    $submission_id = $conn->lastInsertId();
    
    if (!$submission_id) {
      throw new Exception("Failed to get submission ID.");
    }
    
    error_log("✅ Submission created with ID: $submission_id");

    // 2. Insert each detected subject row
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
      
      error_log("✅ Inserted " . count($subjects) . " subject records");
    }

    $conn->commit();
    
    error_log("✅ Transaction committed successfully for submission $submission_id");
    
    echo json_encode([
      'success' => true,
      'message' => 'Requirements and grades submitted successfully.',
      'submission_id' => $submission_id
    ]);

  } catch (Exception $e) {
    $conn->rollBack();
    error_log("❌ Transaction rolled back: " . $e->getMessage());
    throw $e;
  }

} catch (Exception $e) {
  if ($conn->inTransaction()) {
    $conn->rollBack();
  }
  
  error_log("❌ Submission error: " . $e->getMessage());
  
  echo json_encode([
    'success' => false,
    'message' => $e->getMessage()
  ]);
}
?>