<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');
session_start();

try {
    require_once __DIR__ . '/../config/db.php';
    require_once __DIR__ . '/../vendor/autoload.php';

    // Validate email
    $email = $_POST['forgot_email'] ?? '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email.']);
        exit;
    }

    // Check if email exists
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'Email not found.']);
        exit;
    }

    // Generate and store the code
    $code = rand(100000, 999999);
    $_SESSION['reset_email'] = $email;
    $_SESSION['reset_code']  = $code;

    // SendGrid email sending
    $sendgridApiKey = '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'; // <-- Replace with your API key or use getenv()
    $sendgrid = new \SendGrid($sendgridApiKey);

    $emailObj = new \SendGrid\Mail\Mail();
    $emailObj->setFrom("2023309289@pampangastateu.edu.ph", "LUMINA");
    $emailObj->setSubject("LUMINA - Password Reset Code");
    $emailObj->addTo($email, $user['full_name'] ?? 'User');
    $emailObj->addContent(
        "text/plain",
        "Hello!\n\nYour password reset code is: $code\n\nPlease keep this code secure.\n– LUMINA Support"
    );

    $response = $sendgrid->send($emailObj);
    if ($response->statusCode() >= 200 && $response->statusCode() < 300) {
        echo json_encode(['success' => true, 'message' => 'Verification code sent successfully!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'SendGrid Error: ' . $response->body()]);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => "Exception: " . $e->getMessage()]);
}
?>