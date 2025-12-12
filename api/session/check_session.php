<?php
/* =============================================================
   CHECK SESSION STATUS - AJAX Endpoint
   ============================================================= */
header('Content-Type: application/json');

//$SESSION_LIFETIME = 20 * 60;  // Must match auth.php
//$WARNING_BEFORE = 5 * 60;

$SESSION_LIFETIME = 2 * 60;      // 2 minutes for testing
$WARNING_BEFORE = 1 * 60;        // Warning at 1 minute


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

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['LAST_ACTIVITY'])) {
    echo json_encode([
        'success' => false,
        'expired' => true,
        'message' => 'No active session'
    ]);
    exit;
}

// Calculate remaining time
$elapsed = time() - $_SESSION['LAST_ACTIVITY'];
$remaining = $SESSION_LIFETIME - $elapsed;

// Check if expired
if ($remaining <= 0) {
    // Destroy session
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
    
    echo json_encode([
        'success' => false,
        'expired' => true,
        'remaining' => 0,
        'message' => 'Session has expired'
    ]);
    exit;
}

// Return session status
echo json_encode([
    'success' => true,
    'expired' => false,
    'remaining' => $remaining,
    'lifetime' => $SESSION_LIFETIME,
    'warning_threshold' => $WARNING_BEFORE,
    'show_warning' => $remaining <= $WARNING_BEFORE,
    'user' => [
        'id' => $_SESSION['user_id'],
        'name' => $_SESSION['full_name'] ?? 'User',
        'role' => $_SESSION['role'] ?? 'unknown'
    ]
]);
?>