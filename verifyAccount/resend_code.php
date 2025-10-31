<?php
header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../vendor/autoload.php';

$data = json_decode(file_get_contents('php://input'), true);
$email = $data['email'] ?? '';

if (!$email || !isset($_SESSION['pending_registration'])) {
    echo json_encode(['success'=>false,'message'=>'Invalid request']);
    exit;
}

// Generate new code
$code = rand(100000, 999999);
$_SESSION['pending_registration']['code'] = $code;

// Delete old codes
$conn->prepare("DELETE FROM email_verifications WHERE email = ?")->execute([$email]);
$conn->prepare("INSERT INTO email_verifications (email, code) VALUES (?, ?)")->execute([$email, $code]);

// Send email
$sendgridApiKey = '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';
$sendgrid = new \SendGrid($sendgridApiKey);
$mail = new \SendGrid\Mail\Mail();
$mail->setFrom("2023309289@pampangastateu.edu.ph", "LUMINA");
$mail->setSubject("LUMINA - New Verification Code");
$mail->addTo($email);
$mail->addContent("text/plain", "Your new verification code is: {$code}");

$response = $sendgrid->send($mail);

if ($response->statusCode() >= 200 && $response->statusCode() < 300) {
    echo json_encode(['success'=>true,'message'=>'New code sent']);
} else {
    echo json_encode(['success'=>false,'message'=>'Failed to send email']);
}
?>