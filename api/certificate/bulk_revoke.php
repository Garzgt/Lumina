<?php
/**
 * Bulk Revoke Certificates
 * Admin only - revoke multiple certificates at once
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

$certificateIds = isset($data['ids']) ? $data['ids'] : [];
$reason = isset($data['reason']) ? trim($data['reason']) : '';

// Validation
if (!is_array($certificateIds) || empty($certificateIds)) {
    echo json_encode(['success' => false, 'message' => 'No certificate IDs provided']);
    exit;
}

if (empty($reason)) {
    echo json_encode(['success' => false, 'message' => 'Revocation reason is required']);
    exit;
}

$certificateIds = array_map('intval', $certificateIds);
$certificateIds = array_filter($certificateIds, function($id) { return $id > 0; });

if (empty($certificateIds)) {
    echo json_encode(['success' => false, 'message' => 'Invalid certificate IDs']);
    exit;
}

try {
    // Get certificates to revoke (only non-revoked ones)
    $placeholders = str_repeat('?,', count($certificateIds) - 1) . '?';
    
    $selectSql = "
        SELECT 
            c.certificate_id,
            c.student_id,
            u.full_name AS student_name,
            u.email AS student_email,
            s.semester_name
        FROM certificates c
        INNER JOIN users u ON c.student_id = u.user_id
        INNER JOIN semesters s ON c.semester_id = s.semester_id
        WHERE c.certificate_id IN ($placeholders)
        AND c.is_revoked = 0
    ";

    $selectStmt = $conn->prepare($selectSql);
    $selectStmt->execute($certificateIds);
    $certificates = $selectStmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($certificates)) {
        echo json_encode([
            'success' => false,
            'message' => 'No valid certificates found to revoke'
        ]);
        exit;
    }

    // Revoke all certificates
    $updateSql = "
        UPDATE certificates 
        SET 
            is_revoked = 1,
            revoked_reason = :reason,
            revoked_at = CURRENT_TIMESTAMP
        WHERE certificate_id IN ($placeholders)
        AND is_revoked = 0
    ";

    $updateStmt = $conn->prepare($updateSql);
    $params = array_merge([$reason], $certificateIds);
    $updateStmt->execute($params);
    
    $revokedCount = $updateStmt->rowCount();

    // Send notifications to affected students
    $notifStmt = $conn->prepare("
        INSERT INTO notifications (recipient_id, message, type, sent_at)
        VALUES (:recipient_id, :message, 'announcement', CURRENT_TIMESTAMP)
    ");

    foreach ($certificates as $cert) {
        $notifMessage = "Your Certificate of Recognition for {$cert['semester_name']} has been revoked. Reason: {$reason}. Please contact the registrar for clarification.";
        
        $notifStmt->execute([
            ':recipient_id' => $cert['student_id'],
            ':message' => $notifMessage
        ]);
    }

    // Log activity
    $logStmt = $conn->prepare("
        INSERT INTO activity_logs (user_id, action_description) 
        VALUES (:user_id, :description)
    ");
    $logStmt->execute([
        ':user_id' => $adminId,
        ':description' => "Bulk revoked {$revokedCount} certificates. Reason: {$reason}"
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Certificates revoked successfully',
        'revoked' => $revokedCount,
        'total_requested' => count($certificateIds),
        'students_notified' => count($certificates)
    ]);

} catch (PDOException $e) {
    error_log("Bulk Revoke Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to revoke certificates'
    ]);
}
?>