<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');
session_start();

try {
    require_once __DIR__ . '/../config/db.php';
    require_once __DIR__ . '/../vendor/autoload.php';

    $fullName  = trim($_POST['full_name'] ?? '');
    $studentNo = trim($_POST['student_no'] ?? '');
    $password  = $_POST['password'] ?? '';
    $campusId  = $_POST['campus_id'] ?? null;
    $deptId    = $_POST['department_id'] ?? null;
    $courseId  = $_POST['course_id'] ?? null;

    if (!$fullName || !$studentNo || !$password) {
        echo json_encode(['success'=>false,'message'=>'Please fill in all required fields.']);
        exit;
    }

    $email = $studentNo . '@pampangastateu.edu.ph';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success'=>false,'message'=>'Generated email is invalid.']);
        exit;
    }

    /* ==========================================================
       👮  Check BANNED EMAILS before continuing
       ========================================================== */
    $ban = $conn->prepare("SELECT 1 FROM ban_emails WHERE email = ?");
    $ban->execute([$email]);
    if ($ban->fetch()) {
        echo json_encode([
            'success'=>false,
            'message'=>'This email address has been permanently banned from registering in LUMINA.'
        ]);
        exit;
    }
    /* ========================================================== */

    $hash = password_hash($password, PASSWORD_DEFAULT);

    // Prevent duplicate email registrations
    $chk = $conn->prepare("SELECT COUNT(*) FROM users WHERE email=?");
    $chk->execute([$email]);
    if ($chk->fetchColumn() > 0) {
        echo json_encode(['success'=>false,'message'=>'An account with this email already exists.']);
        exit;
    }

    /* --- Generate verification code and store temporarily --- */
    $code = rand(100000, 999999);
    $_SESSION['pending_registration'] = [
        'full_name'  => $fullName,
        'email'      => $email,
        'password'   => $hash,
        'campus_id'  => $campusId,
        'dept_id'    => $deptId,
        'course_id'  => $courseId,
        'code'       => $code
    ];

    $conn->exec("
        CREATE TABLE IF NOT EXISTS email_verifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(150),
            code VARCHAR(10),
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB;
    ");

    $save = $conn->prepare("INSERT INTO email_verifications (email, code) VALUES (?, ?)");
    $save->execute([$email, $code]);

    /* --- Send verification code --- */
    $sendgridApiKey = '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';
    $sendgrid = new \SendGrid($sendgridApiKey);

    $mail = new \SendGrid\Mail\Mail();
    $mail->setFrom("2023309289@pampangastateu.edu.ph", "LUMINA");
    $mail->setSubject("LUMINA - Email Verification Code");
    $mail->addTo($email, $fullName);
    $mail->addContent(
        "text/plain",
        "Hi {$fullName},\n\nYour verification code is: {$code}\n\nEnter this code on the website to complete registration.\n\n– LUMINA Team"
    );

    $response = $sendgrid->send($mail);

    if ($response->statusCode() >= 200 && $response->statusCode() < 300) {
        echo json_encode([
            'success'=>true,
            'message'=>'Verification code sent. Please check your email.',
            'email'=>$email
        ]);
    } else {
        echo json_encode(['success'=>false,'message'=>'SendGrid error: '.$response->body()]);
    }

} catch (Exception $e) {
    echo json_encode(['success'=>false,'message'=>'Server error: '.$e->getMessage()]);
}
?>