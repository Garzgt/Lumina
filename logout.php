<?php
session_start();
require_once "config/db.php";

/* --- Remove remember‑me token if it exists --- */
if (isset($_COOKIE['remember_me'])) {
    $token = $_COOKIE['remember_me'];

    // Delete DB row for this token
    $stmt = $conn->prepare("DELETE FROM remember_tokens WHERE token = ?");
    $stmt->execute([$token]);

    // Expire the cookie in the browser
    setcookie("remember_me", "", time() - 3600, "/", "", false, true);
}

/* --- Clear all session data --- */
$_SESSION = [];

/* --- Destroy session cookie if it exists --- */
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

/* --- Finally destroy the session itself --- */
session_destroy();

/* --- Redirect back to landing page --- */
header("Location: index.php");
exit;
?>