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
    $sendgridApiKey = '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';
    $sendgrid = new \SendGrid($sendgridApiKey);

    $emailObj = new \SendGrid\Mail\Mail();
    $emailObj->setFrom("2023309289@pampangastateu.edu.ph", "LUMINA");
    $emailObj->setSubject("🔐 LUMINA - Password Reset Code");
    $emailObj->addTo($email, $user['full_name'] ?? 'User');

    // ✅ Enhanced HTML Email Template
    $htmlContent = "
    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; background-color: #f9f9f9; padding: 20px;'>
        <!-- Header -->
        <div style='background: linear-gradient(135deg, #A50000 0%, #8B0000 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0;'>
            <h1 style='color: #ffffff; margin: 0; font-size: 28px; font-weight: bold;'>🔐 Password Reset Request</h1>
            <p style='color: #ffe6e6; margin: 10px 0 0 0; font-size: 14px;'>LUMINA - Academic Achiever Recognition System</p>
        </div>

        <!-- Body -->
        <div style='background-color: #ffffff; padding: 40px 30px; border-radius: 0 0 10px 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);'>
            <p style='font-size: 16px; color: #333; margin: 0 0 20px 0;'>
                Hello <strong>" . htmlspecialchars($user['full_name'] ?? 'User') . "</strong>,
            </p>
            
            <p style='font-size: 14px; color: #666; line-height: 1.6; margin: 0 0 20px 0;'>
                We received a request to reset your password for your LUMINA account. 
                Use the verification code below to proceed with resetting your password.
            </p>

            <!-- Verification Code Box -->
            <div style='background: linear-gradient(135deg, #fff5f5 0%, #ffe6e6 100%); 
                        border: 2px dashed #A50000; 
                        border-radius: 10px; 
                        padding: 25px; 
                        text-align: center; 
                        margin: 30px 0;'>
                <p style='margin: 0 0 10px 0; font-size: 14px; color: #666; text-transform: uppercase; letter-spacing: 1px;'>
                    Your Verification Code
                </p>
                <div style='background-color: #ffffff; 
                            padding: 15px 30px; 
                            border-radius: 8px; 
                            display: inline-block; 
                            box-shadow: 0 2px 5px rgba(165,0,0,0.1);'>
                    <h1 style='margin: 0; 
                               color: #A50000; 
                               font-size: 36px; 
                               letter-spacing: 8px; 
                               font-family: \"Courier New\", monospace;'>
                        {$code}
                    </h1>
                </div>
            </div>

            <!-- Instructions -->
            <div style='background-color: #f8f9fa; 
                        border-left: 4px solid #A50000; 
                        padding: 15px 20px; 
                        margin: 20px 0; 
                        border-radius: 5px;'>
                <p style='margin: 0; font-size: 14px; color: #555; line-height: 1.6;'>
                    <strong>⏱️ Time Sensitive:</strong> This code will expire in <strong>15 minutes</strong> for security reasons.
                </p>
            </div>

            <!-- Security Warning -->
            <div style='background-color: #fff3cd; 
                        border: 1px solid #ffc107; 
                        border-radius: 5px; 
                        padding: 15px; 
                        margin: 20px 0;'>
                <p style='margin: 0; font-size: 13px; color: #856404; line-height: 1.6;'>
                    <strong>⚠️ Security Notice:</strong><br>
                    If you did not request a password reset, please <strong>ignore this email</strong> and ensure your account is secure. 
                    Your password will not be changed unless you complete the reset process.
                </p>
            </div>

            <p style='font-size: 14px; color: #666; line-height: 1.6; margin: 20px 0 0 0;'>
                Need help? Contact our support team or visit the LUMINA help center.
            </p>
        </div>

        <!-- Footer -->
        <div style='text-align: center; padding: 20px; color: #999; font-size: 12px;'>
            <p style='margin: 0 0 10px 0;'>
                This is an automated message from <strong style='color: #A50000;'>LUMINA</strong>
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

    // Plain text fallback
    $plainContent = "
Hello {$user['full_name']},

We received a request to reset your password for your LUMINA account.

YOUR VERIFICATION CODE: {$code}

This code will expire in 15 minutes for security reasons.

If you did not request a password reset, please ignore this email and ensure your account is secure.

Need help? Contact our support team.

– LUMINA Team
Pampanga State University
    ";

    $emailObj->addContent("text/plain", trim($plainContent));
    $emailObj->addContent("text/html", $htmlContent);

    $response = $sendgrid->send($emailObj);
    
    if ($response->statusCode() >= 200 && $response->statusCode() < 300) {
        echo json_encode([
            'success' => true, 
            'message' => 'A password reset code has been sent to your email.'
        ]);
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'Failed to send verification email. Please try again.'
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'An error occurred. Please try again later.'
    ]);
}
?>