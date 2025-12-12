<?php
session_start();

error_reporting(E_ALL);
ini_set('display_errors', 1);

if (ob_get_level()) ob_end_clean();
ob_start();

require_once __DIR__ . "/config/db.php";

header('Content-Type: application/json; charset=utf-8');

$response = [
    "success" => false,
    "message" => "Login failed."
];

// ============================================
// 🔐 SECURITY CONFIGURATION
// ============================================
$MAX_LOGIN_ATTEMPTS = 5;          // Max failed attempts
$LOCKOUT_TIME = 15 * 60;          // 15 minutes lockout (in seconds)
$RECAPTCHA_SECRET = '6Ldw7ygsAAAAANxiXV9mHVOUcKYs87MyNFwJsToJ'; // Replace with your secret key
$ENABLE_CAPTCHA = true;           // Set to false to disable during development

// ============================================
// 🛡️ HELPER FUNCTIONS
// ============================================

/**
 * Get client IP address
 */
function getClientIP() {
    $ip = $_SERVER['REMOTE_ADDR'];
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    }
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : 'UNKNOWN';
}

/**
 * Check if user/IP is locked out
 */
function isLockedOut($conn, $email, $ip, $maxAttempts, $lockoutTime) {
    $cutoff = date('Y-m-d H:i:s', time() - $lockoutTime);
    
    $stmt = $conn->prepare("
        SELECT COUNT(*) as attempts 
        FROM login_attempts 
        WHERE (email = ? OR ip_address = ?) 
        AND attempted_at > ? 
        AND success = 0
    ");
    $stmt->execute([$email, $ip, $cutoff]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return $result['attempts'] >= $maxAttempts;
}

/**
 * Get remaining lockout time
 */
function getRemainingLockoutTime($conn, $email, $ip, $lockoutTime) {
    $stmt = $conn->prepare("
        SELECT MAX(attempted_at) as last_attempt 
        FROM login_attempts 
        WHERE (email = ? OR ip_address = ?) 
        AND success = 0
    ");
    $stmt->execute([$email, $ip]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result && $result['last_attempt']) {
        $lastAttempt = strtotime($result['last_attempt']);
        $unlockTime = $lastAttempt + $lockoutTime;
        $remaining = $unlockTime - time();
        return $remaining > 0 ? $remaining : 0;
    }
    return 0;
}

/**
 * Get failed attempts count
 */
function getFailedAttempts($conn, $email, $ip, $lockoutTime) {
    $cutoff = date('Y-m-d H:i:s', time() - $lockoutTime);
    
    $stmt = $conn->prepare("
        SELECT COUNT(*) as attempts 
        FROM login_attempts 
        WHERE (email = ? OR ip_address = ?) 
        AND attempted_at > ? 
        AND success = 0
    ");
    $stmt->execute([$email, $ip, $cutoff]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return (int)$result['attempts'];
}

/**
 * Record login attempt
 */
function recordLoginAttempt($conn, $email, $ip, $success) {
    $stmt = $conn->prepare("
        INSERT INTO login_attempts (email, ip_address, success) 
        VALUES (?, ?, ?)
    ");
    $stmt->execute([$email, $ip, $success ? 1 : 0]);
}

/**
 * Clear failed attempts on successful login
 */
function clearFailedAttempts($conn, $email, $ip) {
    $stmt = $conn->prepare("
        DELETE FROM login_attempts 
        WHERE (email = ? OR ip_address = ?) 
        AND success = 0
    ");
    $stmt->execute([$email, $ip]);
}

/**
 * Record login history
 */
function recordLoginHistory($conn, $userId, $ip, $userAgent) {
    $stmt = $conn->prepare("
        INSERT INTO login_history (user_id, ip_address, user_agent) 
        VALUES (?, ?, ?)
    ");
    $stmt->execute([$userId, $ip, $userAgent]);
}

/**
 * Verify reCAPTCHA
 */
function verifyCaptcha($captchaResponse, $secretKey) {
    if (empty($captchaResponse)) {
        return false;
    }
    
    $url = 'https://www.google.com/recaptcha/api/siteverify';
    $data = [
        'secret' => $secretKey,
        'response' => $captchaResponse,
        'remoteip' => getClientIP()
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    $result = json_decode($response, true);
    return isset($result['success']) && $result['success'] === true;
}

// ============================================
// 🚀 MAIN LOGIN LOGIC
// ============================================

try {
    if ($_SERVER["REQUEST_METHOD"] === "POST") {

        $email = trim($_POST["email"] ?? '');
        $password = $_POST["password"] ?? '';
        $captchaResponse = $_POST["g-recaptcha-response"] ?? '';
        $ip = getClientIP();
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

        // --- 1️⃣ Validate inputs ---
        if ($email === '' || $password === '') {
            $response["message"] = "All fields are required.";
            echo json_encode($response);
            exit;
        }

        // --- 2️⃣ Check if locked out ---
        if (isLockedOut($conn, $email, $ip, $MAX_LOGIN_ATTEMPTS, $LOCKOUT_TIME)) {
            $remainingTime = getRemainingLockoutTime($conn, $email, $ip, $LOCKOUT_TIME);
            $minutes = ceil($remainingTime / 60);
            
            $response["message"] = "Too many failed attempts. Please try again in {$minutes} minute(s).";
            $response["locked_out"] = true;
            $response["remaining_seconds"] = $remainingTime;
            echo json_encode($response);
            exit;
        }

        // --- 3️⃣ Get current failed attempts ---
        $failedAttempts = getFailedAttempts($conn, $email, $ip, $LOCKOUT_TIME);
        $requireCaptcha = $failedAttempts >= 3; // Show CAPTCHA after 3 failed attempts

        // --- 4️⃣ Verify CAPTCHA (if required) ---
        if ($ENABLE_CAPTCHA && $requireCaptcha) {
            if (empty($captchaResponse)) {
                $response["message"] = "Please complete the CAPTCHA verification.";
                $response["captcha_required"] = true;
                echo json_encode($response);
                exit;
            }
            
            if (!verifyCaptcha($captchaResponse, $RECAPTCHA_SECRET)) {
                $response["message"] = "CAPTCHA verification failed. Please try again.";
                $response["captcha_required"] = true;
                echo json_encode($response);
                exit;
            }
        }

        // --- 5️⃣ Check if email is banned ---
        $banCheck = $conn->prepare("SELECT reason FROM ban_emails WHERE email = ?");
        $banCheck->execute([$email]);
        $banned = $banCheck->fetch(PDO::FETCH_ASSOC);
        
        if ($banned) {
            recordLoginAttempt($conn, $email, $ip, false);
            $response["message"] = "This email has been permanently banned from accessing LUMINA.";
            $response["banned"] = true;
            echo json_encode($response);
            exit;
        }

        // --- 6️⃣ Find the user ---
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // --- 7️⃣ Verify password ---
        if ($user && password_verify($password, $user["password"])) {

            // --- 8️⃣ Check if account is verified (SKIP FOR ADMIN & TEACHER) ---
            if ($user['role'] === 'student') {
                if (isset($user['is_verified']) && $user['is_verified'] == 0) {
                    $response["message"] = "Your account is not yet verified. Please check your email for the verification code.";
                    $response["not_verified"] = true;
                    $response["email"] = $email;
                    echo json_encode($response);
                    exit;
                }
            }

            // --- 9️⃣ Clear failed attempts & record success ---
            clearFailedAttempts($conn, $email, $ip);
            recordLoginAttempt($conn, $email, $ip, true);
            recordLoginHistory($conn, $user["user_id"], $ip, $userAgent);

            // Session variables
            $_SESSION["user_id"]   = $user["user_id"];
            $_SESSION["full_name"] = $user["full_name"];
            $_SESSION["role"]      = $user["role"];
            $_SESSION["email"]     = $user["email"];
            $_SESSION["last_activity"] = time(); // For session timeout
            $_SESSION["login_time"] = time();

            // Redirect by role
            switch ($user["role"]) {
                case 'admin':   $redirect = "admin/index.php";   break;
                case 'teacher': $redirect = "teacher/index.php"; break;
                case 'student': $redirect = "student/index.php"; break;
                default:        $redirect = "index.php";
            }

            // --- 🔟 Remember-Me handling ---
            if (!empty($_POST['remember_me']) && $_POST['remember_me'] === "on") {
                $token  = bin2hex(random_bytes(32));
                $expiry = date('Y-m-d H:i:s', strtotime('+30 days'));
                $insert = $conn->prepare("INSERT INTO remember_tokens (user_id, token, expires_at) VALUES (?, ?, ?)");
                $insert->execute([$user["user_id"], $token, $expiry]);
                setcookie("remember_me", $token, time() + (86400 * 30), "/", "", false, true);
            } else {
                setcookie("remember_me", "", time() - 3600, "/");
                $clear = $conn->prepare("DELETE FROM remember_tokens WHERE user_id = ?");
                $clear->execute([$user["user_id"]]);
            }

            // --- Log activity ---
            $logStmt = $conn->prepare("INSERT INTO activity_logs (user_id, action_description) VALUES (?, ?)");
            $logStmt->execute([$user["user_id"], "User logged in from IP: {$ip}"]);

            $response["success"]  = true;
            $response["message"]  = "Login successful! Redirecting...";
            $response["redirect"] = $redirect;
            $response["role"]     = $user["role"];
            $response["name"]     = $user["full_name"];

        } else {
            // --- ❌ Failed login ---
            recordLoginAttempt($conn, $email, $ip, false);
            $newAttemptCount = getFailedAttempts($conn, $email, $ip, $LOCKOUT_TIME);
            $attemptsRemaining = $MAX_LOGIN_ATTEMPTS - $newAttemptCount;

            $response["message"] = "Incorrect email or password.";
            $response["invalid_credentials"] = true;
            $response["attempts_remaining"] = max(0, $attemptsRemaining);
            
            // Tell frontend to show CAPTCHA after 3 attempts
            if ($newAttemptCount >= 3) {
                $response["captcha_required"] = true;
            }
            
            // Warning message
            if ($attemptsRemaining > 0 && $attemptsRemaining <= 2) {
                $response["message"] = "Incorrect email or password. {$attemptsRemaining} attempt(s) remaining before lockout.";
            }
        }
    } else {
        $response["message"] = "Invalid request method.";
    }

} catch (Throwable $e) {
    $response = [
        "success" => false,
        "message" => "An error occurred. Please try again."
    ];
    file_put_contents(__DIR__ . "/login_error.log",
        date('Y-m-d H:i:s ') . $e->getMessage() . PHP_EOL,
        FILE_APPEND
    );
}

ob_end_clean();
echo json_encode($response);
exit;