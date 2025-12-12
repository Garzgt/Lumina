<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');
session_start();

try {
    require_once __DIR__ . '/../config/db.php';

    // ✅ Handle three separate name fields
    $firstName  = trim($_POST['first_name'] ?? '');
    $middleName = trim($_POST['middle_name'] ?? '');
    $lastName   = trim($_POST['last_name'] ?? '');
    $studentNo  = trim($_POST['student_no'] ?? '');
    $password   = $_POST['password'] ?? '';
    $campusId   = $_POST['campus_id'] ?? null;
    $deptId     = $_POST['department_id'] ?? null;
    $courseId   = $_POST['course_id'] ?? null;

    // ✅ Validate required fields (middle name is optional)
    if (!$firstName || !$lastName || !$studentNo || !$password) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
        exit;
    }

    // ✅ Concatenate full name (middle name optional)
    $fullName = $firstName . ' ' . $middleName . ' ' . $lastName;
    $fullName = trim(preg_replace('/\s+/', ' ', $fullName));

    $email = $studentNo . '@pampangastateu.edu.ph';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Generated email is invalid.']);
        exit;
    }

    /* ==========================================================
       👮  Check BANNED EMAILS before continuing
       ========================================================== */
    $ban = $conn->prepare("SELECT 1 FROM ban_emails WHERE email = ?");
    $ban->execute([$email]);
    if ($ban->fetch()) {
        echo json_encode([
            'success' => false,
            'message' => 'This email address has been permanently banned from registering in LUMINA.'
        ]);
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);

    // Prevent duplicate email registrations
    $chk = $conn->prepare("SELECT COUNT(*) FROM users WHERE email=?");
    $chk->execute([$email]);
    if ($chk->fetchColumn() > 0) {
        echo json_encode(['success' => false, 'message' => 'An account with this email already exists.']);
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

    // ✅ Ensure email_verifications table exists
    $conn->exec("
        CREATE TABLE IF NOT EXISTS email_verifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(150),
            code VARCHAR(10),
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX(email)
        ) ENGINE=InnoDB;
    ");

    // ✅ Delete old codes for this email before inserting new one
    $del = $conn->prepare("DELETE FROM email_verifications WHERE email = ?");
    $del->execute([$email]);

    $save = $conn->prepare("INSERT INTO email_verifications (email, code) VALUES (?, ?)");
    $save->execute([$email, $code]);

    /* --- Send verification code via BREVO (Sendinblue) --- */
    $brevoApiKey = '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';
    $senderEmail = 'nochesky711@gmail.com';
    $senderName  = 'LUMINA';

    // ✅ Enhanced email template (same as before)
    $htmlContent = "
    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
        <h2 style='color: #A50000;'>Welcome to LUMINA!</h2>
        <p>Hi <strong>{$fullName}</strong>,</p>
        <p>Thank you for registering with LUMINA – Web-Based Academic Achiever Recognition and Ranking System for Pampanga State University.</p>
        <div style='background: #f5f5f5; padding: 20px; text-align: center; margin: 20px 0;'>
            <p style='margin: 0; font-size: 14px; color: #666;'>Your verification code is:</p>
            <h1 style='margin: 10px 0; color: #A50000; letter-spacing: 5px;'>{$code}</h1>
        </div>
        <p>Enter this code on the registration page to complete your account setup.</p>
        <p style='color: #999; font-size: 12px;'>This code will expire in 15 minutes.</p>
        <hr style='border: none; border-top: 1px solid #ddd; margin: 20px 0;'>
        <p style='font-size: 12px; color: #666;'>
            If you did not request this code, please ignore this email.
        </p>
        <p style='font-size: 12px; color: #666;'>
            – LUMINA Team<br>
            Pampanga State University
        </p>
    </div>
    ";

    $textContent = "Hi {$fullName},\n\nYour LUMINA verification code is: {$code}\n\nEnter this code on the website to complete registration.\n\nThis code will expire in 15 minutes.\n\n– LUMINA Team";

    // ✅ Brevo API Request
    $data = [
        'sender' => [
            'name'  => $senderName,
            'email' => $senderEmail
        ],
        'to' => [
            [
                'email' => $email,
                'name'  => $fullName
            ]
        ],
        'subject'     => 'LUMINA - Email Verification Code',
        'htmlContent' => $htmlContent,
        'textContent' => $textContent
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

    // ✅ Check response
    if ($curlError) {
        echo json_encode(['success' => false, 'message' => 'Email sending failed: ' . $curlError]);
        exit;
    }

    if ($httpCode >= 200 && $httpCode < 300) {
        echo json_encode([
            'success' => true,
            'message' => 'Verification code sent. Please check your email.',
            'email'   => $email
        ]);
    } else {
        $responseData = json_decode($response, true);
        $errorMessage = $responseData['message'] ?? 'Failed to send verification email.';
        echo json_encode(['success' => false, 'message' => $errorMessage]);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>