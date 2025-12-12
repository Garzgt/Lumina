<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');
session_start();

try {
    require_once __DIR__ . '/../config/db.php';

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

    /* --- Send email via BREVO --- */
    $brevoApiKey = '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';
    $senderEmail = 'nochesky711@gmail.com';
    $senderName  = 'LUMINA';

    $fullName = $user['full_name'] ?? 'User';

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
                Hello <strong>" . htmlspecialchars($fullName) . "</strong>,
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
    $textContent = "
Hello {$fullName},

We received a request to reset your password for your LUMINA account.

YOUR VERIFICATION CODE: {$code}

This code will expire in 15 minutes for security reasons.

If you did not request a password reset, please ignore this email and ensure your account is secure.

Need help? Contact our support team.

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
                'name'  => $fullName
            ]
        ],
        'subject'     => '🔐 LUMINA - Password Reset Code',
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

    // ✅ Check response
    if ($curlError) {
        echo json_encode(['success' => false, 'message' => 'Email sending failed: ' . $curlError]);
        exit;
    }

    if ($httpCode >= 200 && $httpCode < 300) {
        echo json_encode([
            'success' => true,
            'message' => 'A password reset code has been sent to your email.'
        ]);
    } else {
        $responseData = json_decode($response, true);
        $errorMessage = $responseData['message'] ?? 'Failed to send verification email. Please try again.';
        echo json_encode(['success' => false, 'message' => $errorMessage]);
    }

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred. Please try again later.'
    ]);
}
?>