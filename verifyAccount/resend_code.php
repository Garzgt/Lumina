<?php
header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/../config/db.php';

$data = json_decode(file_get_contents('php://input'), true);
$email = $data['email'] ?? '';

if (!$email || !isset($_SESSION['pending_registration'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

// Generate new code
$code = rand(100000, 999999);
$_SESSION['pending_registration']['code'] = $code;

// Delete old codes and insert new one
$conn->prepare("DELETE FROM email_verifications WHERE email = ?")->execute([$email]);
$conn->prepare("INSERT INTO email_verifications (email, code) VALUES (?, ?)")->execute([$email, $code]);

/* --- Send email via BREVO --- */
$brevoApiKey = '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';
$senderEmail = 'nochesky711@gmail.com';
$senderName  = 'LUMINA';

$fullName = $_SESSION['pending_registration']['full_name'] ?? 'Student';

// ✅ Enhanced email template
$htmlContent = "
<div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
    <h2 style='color: #A50000;'>LUMINA - New Verification Code</h2>
    <p>Hi <strong>{$fullName}</strong>,</p>
    <p>You requested a new verification code for your LUMINA account.</p>
    <div style='background: #f5f5f5; padding: 20px; text-align: center; margin: 20px 0;'>
        <p style='margin: 0; font-size: 14px; color: #666;'>Your new verification code is:</p>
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

$textContent = "Hi {$fullName},\n\nYour new LUMINA verification code is: {$code}\n\nEnter this code on the website to complete registration.\n\nThis code will expire in 15 minutes.\n\n– LUMINA Team";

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
    'subject'     => 'LUMINA - New Verification Code',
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
    echo json_encode(['success' => true, 'message' => 'New code sent']);
} else {
    $responseData = json_decode($response, true);
    $errorMessage = $responseData['message'] ?? 'Failed to send email';
    echo json_encode(['success' => false, 'message' => $errorMessage]);
}
?>