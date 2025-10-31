<?php
session_start();

/* ========= TEMPORARY DEBUGGING (optional) ========= */
error_reporting(E_ALL);
ini_set('display_errors', 1);
/* ================================================== */

// Clear any accidental previous output
if (ob_get_level()) ob_end_clean();
ob_start();

require_once __DIR__ . "/config/db.php";

header('Content-Type: application/json; charset=utf-8');

// Default response
$response = [
    "success" => false,
    "message" => "Login failed."
];

try {
    if ($_SERVER["REQUEST_METHOD"] === "POST") {

        // --- 1️⃣ Sanitize inputs ---
        $email = trim($_POST["email"] ?? '');
        $password = $_POST["password"] ?? '';

        if ($email === '' || $password === '') {
            $response["message"] = "All fields are required.";
            echo json_encode($response);
            exit;
        }

        // --- 2️⃣ Check if email is banned ---
        $banCheck = $conn->prepare("SELECT reason FROM ban_emails WHERE email = ?");
        $banCheck->execute([$email]);
        $banned = $banCheck->fetch(PDO::FETCH_ASSOC);
        
        if ($banned) {
            $response["message"] = "This email has been permanently banned from accessing LUMINA.";
            $response["banned"] = true;
            echo json_encode($response);
            exit;
        }

        // --- 3️⃣ Find the user ---
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // --- 4️⃣ Verify password ---
        if ($user && password_verify($password, $user["password"])) {

            // --- 5️⃣ Check if account is verified (SKIP FOR ADMIN & TEACHER) ---
            if ($user['role'] === 'student') {
                if (isset($user['is_verified']) && $user['is_verified'] == 0) {
                    $response["message"] = "Your account is not yet verified. Please check your email for the verification code.";
                    $response["not_verified"] = true;
                    $response["email"] = $email;
                    echo json_encode($response);
                    exit;
                }
            }

            // Session variables
            $_SESSION["user_id"]   = $user["user_id"];
            $_SESSION["full_name"] = $user["full_name"];
            $_SESSION["role"]      = $user["role"];
            $_SESSION["email"]     = $user["email"];

            // Redirect by role
            switch ($user["role"]) {
                case 'admin':   $redirect = "admin/index.php";   break;
                case 'teacher': $redirect = "teacher/index.php"; break;
                case 'student': $redirect = "student/index.php"; break;
                default:        $redirect = "index.php";
            }

            // --- 6️⃣ Remember‑Me handling ---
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

            $response["success"]  = true;
            $response["message"]  = "Login successful! Redirecting...";
            $response["redirect"] = $redirect;
            $response["role"]     = $user["role"];
            $response["name"]     = $user["full_name"];

        } else {
            $response["message"] = "Incorrect email or password.";
            $response["invalid_credentials"] = true;
        }
    } else {
        $response["message"] = "Invalid request method.";
    }

} catch (Throwable $e) {
    // --- 🧯 Catch all unexpected errors ---
    $response = [
        "success" => false,
        "message" => "Server error: " . $e->getMessage()
    ];
    // Log internally
    file_put_contents(__DIR__ . "/login_error.log",
        date('Y-m-d H:i:s ') . $e->getMessage() . PHP_EOL,
        FILE_APPEND
    );
}

// --- ✅ Output JSON cleanly ---
ob_end_clean();
echo json_encode($response);
exit;