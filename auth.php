<?php
/* --- Force transient session cookie --- */
session_set_cookie_params([
    'lifetime' => 0,        // cookie dies when browser closes
    'path'     => '/',
    'domain'   => $_SERVER['HTTP_HOST'],
    'secure'   => isset($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

/* --- OPTIONAL: custom session lifetime (e.g., 20 minutes) --- */
$max_inactivity = 20 * 60;                 // seconds
if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY']) > $max_inactivity) {
    // expired session: fully clear it
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
}
$_SESSION['LAST_ACTIVITY'] = time();

/* --- Normal login session check --- */
if (!isset($_SESSION['user_id'])) {

    /* Optional: handle deliberate "remember me" tokens */
    if (isset($_COOKIE['remember_me'])) {
        require_once __DIR__ . "/config/db.php";
        $token = $_COOKIE['remember_me'];

        $stmt = $conn->prepare("SELECT * FROM remember_tokens WHERE token = ? AND expires_at > NOW()");
        $stmt->execute([$token]);
        $remember = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($remember) {
            $userStmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
            $userStmt->execute([$remember['user_id']]);
            $user = $userStmt->fetch(PDO::FETCH_ASSOC);

            if ($user && $user['is_verified']) {
                $_SESSION['user_id']   = $user['user_id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role']      = $user['role'];
            }
        }
    }

    /* After the optional check, still no session → back to login */
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../index.php");
        exit;
    }
}
?>