<?php
require_once '../../config/db.php';
header('Content-Type: application/json; charset=UTF-8');

$action = $_REQUEST['action'] ?? '';

try {
    /* ---- LIST BANNED EMAILS ---- */
    if ($action === 'list') {
        $stmt = $conn->query("SELECT ban_id, email, reason, created_at FROM ban_emails ORDER BY created_at DESC");
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit;
    }

    /* ---- UNBAN EMAIL ---- */
    if ($action === 'unban') {
        $email = $_POST['email'] ?? '';
        if (!$email) { echo 'Missing email.'; exit; }

        $del = $conn->prepare("DELETE FROM ban_emails WHERE email = ?");
        $del->execute([$email]);
        echo "Email {$email} has been unbanned.";
        exit;
    }

    echo json_encode([]);
} catch (PDOException $e) {
    error_log("Ban Email Error: " . $e->getMessage(), 3, "../../config/pdo_error.log");
    http_response_code(500);
    echo json_encode(['error' => 'Database error occurred.']);
}