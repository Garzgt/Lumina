<?php
/* =============================================================
   AUTH.PHP - Session Management with Timeout Warning Support
   ============================================================= */

/* --- Configuration --- */
//$SESSION_LIFETIME = 20 * 60;      // 20 minutes total session
//$WARNING_BEFORE = 5 * 60;         // Show warning 5 minutes before expiry

$SESSION_LIFETIME = 2 * 60;      // 2 minutes for testing
$WARNING_BEFORE = 1 * 60;        // Warning at 1 minute


/* --- Force transient session cookie --- */
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'domain'   => $_SERVER['HTTP_HOST'],
    'secure'   => isset($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Lax'
]);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* --- Check for session expiration --- */
if (isset($_SESSION['LAST_ACTIVITY'])) {
    $inactive_time = time() - $_SESSION['LAST_ACTIVITY'];
    
    if ($inactive_time > $SESSION_LIFETIME) {
        // Session expired - destroy it
        $expired = true;
        $_SESSION = [];
        
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
        
        // Start new session for redirect
        session_start();
        $_SESSION['session_expired'] = true;
    }
}

/* --- Update last activity (but don't reset on AJAX session checks) --- */
$isSessionCheck = isset($_GET['check_session']) || 
                  (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
                   $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest' &&
                   strpos($_SERVER['REQUEST_URI'], 'check_session') !== false);

if (!$isSessionCheck) {
    $_SESSION['LAST_ACTIVITY'] = time();
}

/* --- Calculate session info for JavaScript --- */
if (isset($_SESSION['LAST_ACTIVITY']) && isset($_SESSION['user_id'])) {
    $elapsed = time() - $_SESSION['LAST_ACTIVITY'];
    $remaining = $SESSION_LIFETIME - $elapsed;
    
    $_SESSION['session_remaining'] = max(0, $remaining);
    $_SESSION['session_lifetime'] = $SESSION_LIFETIME;
    $_SESSION['warning_threshold'] = $WARNING_BEFORE;
}

/* --- Normal login session check --- */
if (!isset($_SESSION['user_id'])) {

    /* Handle "remember me" tokens */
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
                $_SESSION['LAST_ACTIVITY'] = time();
            }
        }
    }

    /* Still no session → redirect to login */
    if (!isset($_SESSION['user_id'])) {
        // Check if this is an AJAX request
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
            header('Content-Type: application/json');
            echo json_encode(['expired' => true, 'message' => 'Session expired']);
            exit;
        }
        
        header("Location: ../index.php");
        exit;
    }
}

/* --- Provide session data for JavaScript --- */
function getSessionData() {
    global $SESSION_LIFETIME, $WARNING_BEFORE;
    
    if (!isset($_SESSION['LAST_ACTIVITY'])) {
        return null;
    }
    
    $elapsed = time() - $_SESSION['LAST_ACTIVITY'];
    $remaining = $SESSION_LIFETIME - $elapsed;
    
    return [
        'remaining' => max(0, $remaining),
        'lifetime' => $SESSION_LIFETIME,
        'warning_threshold' => $WARNING_BEFORE,
        'show_warning' => $remaining <= $WARNING_BEFORE && $remaining > 0,
        'expired' => $remaining <= 0
    ];
}
?>