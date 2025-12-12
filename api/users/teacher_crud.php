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
    echo json_encode(['success'=>true, 'message'=>'Profile picture updated.']);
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

  // ========== ADMIN CRUD ==========

  if (!$action) {
    echo json_encode(['success' => false, 'message' => 'No action provided.']);
    exit;
  }

  /* ==========================================================
     1. ADD NEW TEACHER - WITH ENHANCED EMAIL (BREVO)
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

    // ============  Send credentials email via BREVO ============
    try {
      $brevoApiKey = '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';
      $senderEmail = 'nochesky711@gmail.com';
      $senderName  = 'LUMINA - Pampanga State University';

      // ✅ ENHANCED HTML EMAIL TEMPLATE
      $htmlContent = "
      <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; background-color: #f9f9f9; padding: 20px;'>
        <!-- Header -->
        <div style='background: linear-gradient(135deg, #A50000 0%, #8B0000 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0;'>
          <h1 style='color: #ffffff; margin: 0; font-size: 28px; font-weight: bold;'>🎓 Welcome to LUMINA</h1>
          <p style='color: #ffe6e6; margin: 10px 0 0 0; font-size: 14px;'>Teacher Portal Access</p>
        </div>

        <!-- Body -->
        <div style='background-color: #ffffff; padding: 40px 30px; border-radius: 0 0 10px 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);'>
          <p style='font-size: 16px; color: #333; margin: 0 0 20px 0;'>
            Hello <strong>" . htmlspecialchars($full_name) . "</strong>,
          </p>
          
          <p style='font-size: 14px; color: #666; line-height: 1.6; margin: 0 0 20px 0;'>
            Your teacher account for <strong>LUMINA – Academic Achiever Recognition and Ranking System</strong> has been successfully created by the system administrator.
          </p>

          <p style='font-size: 14px; color: #666; line-height: 1.6; margin: 0 0 30px 0;'>
            You can now access the teacher portal to upload official grade files, validate student submissions, and contribute to the academic achiever recognition process.
          </p>

          <!-- Credentials Box -->
          <div style='background: linear-gradient(135deg, #fff5f5 0%, #ffe6e6 100%); 
                      border: 2px solid #A50000; 
                      border-radius: 10px; 
                      padding: 25px; 
                      margin: 30px 0;'>
            <p style='margin: 0 0 15px 0; font-size: 14px; color: #666; text-transform: uppercase; letter-spacing: 1px; text-align: center;'>
              🔐 Your Login Credentials
            </p>
            
            <table style='width: 100%; border-collapse: collapse;'>
              <tr>
                <td style='padding: 10px 0; border-bottom: 1px solid #ddd;'>
                  <strong style='color: #A50000; font-size: 13px;'>📧 Email:</strong>
                </td>
                <td style='padding: 10px 0; border-bottom: 1px solid #ddd; text-align: right;'>
                  <code style='background: #ffffff; padding: 5px 10px; border-radius: 5px; font-size: 14px; color: #333;'>" . htmlspecialchars($email) . "</code>
                </td>
              </tr>
              <tr>
                <td style='padding: 10px 0;'>
                  <strong style='color: #A50000; font-size: 13px;'>🔑 Temporary Password:</strong>
                </td>
                <td style='padding: 10px 0; text-align: right;'>
                  <code style='background: #ffffff; padding: 5px 10px; border-radius: 5px; font-size: 14px; color: #333; font-weight: bold;'>" . htmlspecialchars($rawPassword) . "</code>
                </td>
              </tr>
            </table>
          </div>

          <!-- Login Instructions -->
          <div style='background-color: #f8f9fa; 
                      border-left: 4px solid #A50000; 
                      padding: 15px 20px; 
                      margin: 20px 0; 
                      border-radius: 5px;'>
            <p style='margin: 0 0 10px 0; font-size: 14px; color: #333;'>
              <strong>📝 First Login Steps:</strong>
            </p>
            <ol style='margin: 0; padding-left: 20px; font-size: 14px; color: #666; line-height: 1.8;'>
              <li>Visit the LUMINA portal and click <strong>Login</strong></li>
              <li>Enter your email and temporary password</li>
              <li>Navigate to <strong>Profile → Change Password</strong></li>
              <li>Create a strong, unique password</li>
              <li>Begin uploading official grade files for your subjects</li>
            </ol>
          </div>

          <!-- Security Tips -->
          <div style='background-color: #fff3cd; 
                      border: 1px solid #ffc107; 
                      border-radius: 5px; 
                      padding: 15px; 
                      margin: 20px 0;'>
            <p style='margin: 0; font-size: 13px; color: #856404; line-height: 1.6;'>
              <strong>🔒 Security Reminder:</strong><br>
              • Change your password immediately after first login<br>
              • Do not share your credentials with anyone<br>
              • Always log out when using shared computers<br>
              • Report any suspicious activity to the system administrator
            </p>
          </div>

          <!-- Call to Action -->
          <div style='text-align: center; margin: 30px 0 20px 0;'>
            <a href='#' style='display: inline-block; 
                               background: linear-gradient(135deg, #A50000 0%, #8B0000 100%); 
                               color: #ffffff; 
                               padding: 12px 30px; 
                               text-decoration: none; 
                               border-radius: 5px; 
                               font-weight: bold; 
                               font-size: 14px;'>
              Login to LUMINA Teacher Portal
            </a>
          </div>

          <p style='font-size: 14px; color: #666; line-height: 1.6; margin: 20px 0 0 0;'>
            If you have any questions or need assistance, please contact the system administrator or the LUMINA support team.
          </p>
        </div>

        <!-- Footer -->
        <div style='text-align: center; padding: 20px; color: #999; font-size: 12px;'>
          <p style='margin: 0 0 10px 0;'>
            This is an automated message from <strong style='color: #A50000;'>LUMINA</strong>
          </p>
          <p style='margin: 0 0 5px 0;'>
            Academic Achiever Recognition and Ranking System
          </p>
          <p style='margin: 0 0 5px 0;'>
            Pampanga State University
          </p>
          <p style='margin: 0; color: #ccc;'>
            © " . date('Y') . " LUMINA. All rights reserved.
          </p>
        </div>
      </div>
      ";

      // Plain text version
      $textContent = "
Hello {$full_name},

Your teacher account for LUMINA - Academic Achiever Recognition and Ranking System has been successfully created.

YOUR LOGIN CREDENTIALS
━━━━━━━━━━━━━━━━━━━━━━━━
📧 Email: {$email}
🔑 Temporary Password: {$rawPassword}
━━━━━━━━━━━━━━━━━━━━━━━━

FIRST LOGIN STEPS:
1. Visit the LUMINA portal and click Login
2. Enter your email and temporary password
3. Navigate to Profile → Change Password
4. Create a strong, unique password
5. Begin uploading official grade files for your subjects

SECURITY REMINDER:
• Change your password immediately after first login
• Do not share your credentials with anyone
• Always log out when using shared computers
• Report any suspicious activity to the system administrator

If you have any questions or need assistance, please contact the system administrator.

– LUMINA Team
Pampanga State University
      ";

      // ✅ Brevo API Request
      $data = [
        'sender' => [
          'name'  => $senderName,
          'email' => $senderEmail
        ],
        'to' => [
          [
            'email' => $email,
            'name'  => $full_name
          ]
        ],
        'subject'     => '🎓 Your LUMINA Teacher Account Credentials',
        'htmlContent' => $htmlContent,
        'textContent' => trim($textContent)
      ];

      $ch = curl_init();
      curl_setopt($ch, CURLOPT_URL, 'https://api.brevo.com/v3/smtp/email');
      curl_setopt($ch, CURLOPT_POST, true);
      curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'accept: application/json',
        'api-key: ' . $brevoApiKey,
        'content-type: application/json'
      ]);
      curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
      curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
      curl_setopt($ch, CURLOPT_TIMEOUT, 30);

      $response = curl_exec($ch);
      $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
      $curlError = curl_error($ch);
      curl_close($ch);

      // Log result
      if ($curlError) {
        error_log('Brevo cURL Error: ' . $curlError, 3, '../../config/pdo_error.log');
      } elseif ($httpCode >= 200 && $httpCode < 300) {
        error_log('Teacher credentials email sent successfully to: ' . $email, 3, '../../config/pdo_error.log');
      } else {
        $responseData = json_decode($response, true);
        error_log('Brevo API Error: ' . ($responseData['message'] ?? 'Unknown error'), 3, '../../config/pdo_error.log');
      }

    } catch (Exception $e) {
      error_log('Brevo Teacher Email Error: ' . $e->getMessage(), 3, '../../config/pdo_error.log');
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
  error_log("Teacher CRUD Error: " . $e->getMessage(), 3, "../../config/pdo_error.log");
  http_response_code(500);
  echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}