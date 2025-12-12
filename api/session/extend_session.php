<?php
/* =============================================================
   EXTEND SESSION - Resets the session timer
   ============================================================= */
header('Content-Type: application/json');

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
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'No active session to extend'
    ]);
    exit;
}

// Reset the activity timer
$_SESSION['LAST_ACTIVITY'] = time();

// Log the extension (optional)
try {
    require_once __DIR__ . '/../../config/db.php';
    
    $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action_description) VALUES (?, ?)");
    $stmt->execute([
        $_SESSION['user_id'],
        'Session extended by user'
    ]);
} catch (Exception $e) {
    // Silently fail - not critical
}

$SESSION_LIFETIME = 20 * 60;

echo json_encode([
    'success' => true,
    'message' => 'Session extended successfully',
    'new_expiry' => time() + $SESSION_LIFETIME,
    'remaining' => $SESSION_LIFETIME
]);
?>