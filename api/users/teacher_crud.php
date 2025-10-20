<?php

/** ==========================================================
 *  teacher_crud.php
 *  Add / Update / Delete Teachers  + Email sending
 *  Also: Teacher self-service profile update, photo, password
 *  ========================================================== */
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once '../../config/db.php';
require_once '../../vendor/autoload.php';
header('Content-Type: application/json; charset=UTF-8');

$action = $_POST['action'] ?? ($_GET['action'] ?? '');

try {
  // ========== TEACHER SELF-SERVICE (PROFILE) ==========
  session_start();
  $isTeacher = isset($_SESSION['role']) && $_SESSION['role'] === 'teacher';
  $self_id = $isTeacher ? $_SESSION['user_id'] : null;

  // --- Update own profile info (name only)
  if ($isTeacher && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['full_name']) && !$action) {
    $full_name = trim($_POST['full_name']);
    if (!$full_name) throw new Exception('Full name required.');
    $stmt = $conn->prepare("UPDATE users SET full_name=? WHERE user_id=?");
    $stmt->execute([$full_name, $self_id]);
    echo json_encode(['success' => true, 'message' => 'Profile updated.']);
    exit;
  }

if ($isTeacher && $action === 'update_picture') {
    if (!isset($_FILES['profile_picture']) || $_FILES['profile_picture']['error'] !== UPLOAD_ERR_OK)
      throw new Exception('No file uploaded.');
    $file = $_FILES['profile_picture'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg','jpeg','png','gif'])) throw new Exception('Invalid file type.');
    if ($file['size'] > 2*1024*1024) throw new Exception('File too large (max 2MB).');
    $blob = file_get_contents($file['tmp_name']);
    $mime = $file['type'];
    $stmt = $conn->prepare("UPDATE users SET profile_picture_blob=?, profile_picture_mime=? WHERE user_id=?");
    $stmt->execute([$blob, $mime, $self_id]);
    echo json_encode(['success'=>true, 'message'=>'Profile picture updated  .']);
    exit;
}

  // --- Change own password
  if ($isTeacher && $action === 'change_password') {
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    if (!$current || !$new) throw new Exception('All fields required.');
    $stmt = $conn->prepare("SELECT password FROM users WHERE user_id=?");
    $stmt->execute([$self_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user || !password_verify($current, $user['password'])) throw new Exception('Current password incorrect.');
    if (strlen($new) < 6) throw new Exception('New password too short.');
    $newHash = password_hash($new, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE users SET password=? WHERE user_id=?");
    $stmt->execute([$newHash, $self_id]);
    echo json_encode(['success' => true, 'message' => 'Password changed.']);
    exit;
  }

  // ========== ADMIN CRUD (NO CHANGES) ==========

  if (!$action) {
    echo json_encode(['success' => false, 'message' => 'No action provided.']);
    exit;
  }

  /* ==========================================================
     1. ADD NEW TEACHER
     ========================================================== */
  if ($action === 'add') {
    $full_name     = trim($_POST['full_name'] ?? '');
    $email         = trim($_POST['email'] ?? '');
    $campus_id     = $_POST['campus_id'] ?? null;
    $department_id = $_POST['department_id'] ?? null;
    $rawPassword   = $_POST['password'] ?? '';

    if ($full_name === '' || $email === '') {
      echo json_encode(['success' => false, 'message' => 'Full name and email are required.']);
      exit;
    }

    // ============  Check duplicate email  ============
    $existing = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
    $existing->execute([$email]);
    if ($existing->rowCount() > 0) {
      echo json_encode(['success' => false, 'message' => 'Email already exists.']);
      exit;
    }

    // ============  Create hashed password  ===========
    $passwordHash = password_hash($rawPassword ?: 'teacher123', PASSWORD_BCRYPT);

    // ============  Insert new teacher  ===============
    $insert = $conn->prepare("
        INSERT INTO users 
        (full_name, email, password, role, campus_id, department_id, is_verified, created_at)
        VALUES (?, ?, ?, 'teacher', ?, ?, 1, NOW())
    ");
    $insert->execute([$full_name, $email, $passwordHash, $campus_id, $department_id]);

    // ============  Send credentials email ============
    try {
      $sendgridApiKey = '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';
      $sendgrid = new \SendGrid($sendgridApiKey);

      $mail = new \SendGrid\Mail\Mail();
      $mail->setFrom("2023309289@pampangastateu.edu.ph", "LUMINA – Pampanga State University");
      $mail->setSubject("Your LUMINA Teacher Account Credentials");
      $mail->addTo($email, $full_name);
      $mail->addContent(
        "text/plain",
        "Hi {$full_name},

Your PSU LUMINA teacher account has been created.

Login Email:  {$email}
Temporary Password: {$rawPassword}

Please change your password after logging in.

– LUMINA Team"
      );

      $response = $sendgrid->send($mail);
      // optional:  check statusCode or log result
    } catch (Exception $e) {
      error_log('SendGrid Teacher Email Error: ' . $e->getMessage(), 3, '../../config/pdo_error.log');
    }

    echo json_encode(['success' => true, 'message' => 'New teacher added successfully and credentials emailed.']);
    exit;
  }

  /* ==========================================================
     2. UPDATE TEACHER INFO
     ========================================================== */
  if ($action === 'update') {
    $user_id   = $_POST['user_id'] ?? null;
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');

    if (!$user_id) {
      echo json_encode(['success' => false, 'message' => 'Missing teacher ID.']);
      exit;
    }
    if ($full_name === '' || $email === '') {
      echo json_encode(['success' => false, 'message' => 'Name and Email required.']);
      exit;
    }

    // Check duplicate email for other users
    $chk = $conn->prepare("SELECT user_id FROM users WHERE email = ? AND user_id <> ?");
    $chk->execute([$email, $user_id]);
    if ($chk->rowCount() > 0) {
      echo json_encode(['success' => false, 'message' => 'Email already exists.']);
      exit;
    }

    $update = $conn->prepare("
        UPDATE users
        SET full_name = ?, email = ?
        WHERE user_id = ? AND role = 'teacher'
    ");
    $update->execute([$full_name, $email, $user_id]);

    echo json_encode(['success' => true, 'message' => 'Teacher updated.']);
    exit;
  }

  /* ==========================================================
     3. DELETE TEACHER
     ========================================================== */
  if ($action === 'delete') {
    $user_id = $_POST['user_id'] ?? null;
    if (!$user_id) {
      echo json_encode(['success' => false, 'message' => 'Missing teacher ID.']);
      exit;
    }

    $delete = $conn->prepare("DELETE FROM users WHERE user_id = ? AND role='teacher'");
    $delete->execute([$user_id]);
    echo json_encode(['success' => true, 'message' => 'Teacher deleted.']);
    exit;
  }

  /* ==========================================================
     4. CHECK EMAIL AVAILABILITY (AJAX blur)
     ========================================================== */
  if ($action === 'check_email') {
    $email = $_POST['email'] ?? '';
    $chk = $conn->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
    $chk->execute([$email]);
    $exists = $chk->fetchColumn() > 0;

    echo json_encode(['exists' => $exists]);
    exit;
  }

  echo json_encode(['success' => false, 'message' => 'Invalid action requested.']);
  exit;
} catch (Exception $e) {
  error_log("Teacher CRUD Error: " . $e->getMessage(), 3, "../../config/pdo_error.log");
  http_response_code(500);
  echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
