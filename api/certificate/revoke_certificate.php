<?php
/**
 * Revoke Single Certificate
 * Admin only - mark certificate as invalid with reason
 */

require_once '../../config/db.php';
session_start();

header('Content-Type: application/json');

// Verify admin authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$adminId = $_SESSION['user_id'];

// Get input data
$input = file_get_contents('php://input');
$data = json_decode($input, true);

$certificateId = isset($data['id']) ? intval($data['id']) : 0;
$reason = isset($data['reason']) ? trim($data['reason']) : '';

// Validation
if ($certificateId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid certificate ID']);
    exit;
}

if (empty($reason)) {
    echo json_encode(['success' => false, 'message' => 'Revocation reason is required']);
    exit;
}

try {
    // Check if certificate exists and is not already revoked
    $checkStmt = $conn->prepare("
        SELECT 
            c.certificate_id,
            c.is_revoked,
            c.student_id,
            u.full_name AS student_name,
            u.email AS student_email,
            s.semester_name
        FROM certificates c
        INNER JOIN users u ON c.student_id = u.user_id
        INNER JOIN semesters s ON c.semester_id = s.semester_id
        WHERE c.certificate_id = :cert_id
        LIMIT 1
    ");
    
    $checkStmt->execute([':cert_id' => $certificateId]);
    $cert = $checkStmt->fetch(PDO::FETCH_ASSOC);

    if (!$cert) {
        echo json_encode(['success' => false, 'message' => 'Certificate not found']);
        exit;
    }

    if ($cert['is_revoked'] == 1) {
        echo json_encode(['success' => false, 'message' => 'Certificate is already revoked']);
        exit;
    }

    // Revoke the certificate
    $revokeStmt = $conn->prepare("
        UPDATE certificates 
        SET 
            is_revoked = 1,
            revoked_reason = :reason,
            revoked_at = CURRENT_TIMESTAMP
        WHERE certificate_id = :cert_id
    ");

    $revokeStmt->execute([
        ':reason' => $reason,
        ':cert_id' => $certificateId
    ]);

    // Log activity
    $logStmt = $conn->prepare("
        INSERT INTO activity_logs (user_id, action_description) 
        VALUES (:user_id, :description)
    ");
    $logStmt->execute([
        ':user_id' => $adminId,
        ':description' => "Revoked certificate for {$cert['student_name']} ({$cert['semester_name']}). Reason: {$reason}"
    ]);

    // Send notification to student
    $notifStmt = $conn->prepare("
        INSERT INTO notifications (recipient_id, message, type, sent_at)
        VALUES (:recipient_id, :message, 'announcement', CURRENT_TIMESTAMP)
    ");
    
    $notifMessage = "Your Certificate of Recognition for {$cert['semester_name']} has been revoked. Reason: {$reason}. Please contact the registrar for clarification.";
    
    $notifStmt->execute([
        ':recipient_id' => $cert['student_id'],
        ':message' => $notifMessage
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Certificate revoked successfully',
        'certificate_id' => $certificateId,
        'student_notified' => true
    ]);

} catch (PDOException $e) {
    error_log("Revoke Certificate Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to revoke certificate'
    ]);
}
?>