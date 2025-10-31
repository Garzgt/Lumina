<?php
/**
 * Get Certificate Statistics for Dashboard
 * Returns: total, downloaded, pending, revoked counts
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

try {
    // Get total certificates (not revoked)
    $totalStmt = $conn->query("
        SELECT COUNT(*) 
        FROM certificates 
        WHERE is_revoked = 0
    ");
    $total = (int)$totalStmt->fetchColumn();

    // Get downloaded certificates
    $downloadedStmt = $conn->query("
        SELECT COUNT(*) 
        FROM certificates 
        WHERE downloaded_at IS NOT NULL 
        AND is_revoked = 0
    ");
    $downloaded = (int)$downloadedStmt->fetchColumn();

    // Get pending (not downloaded)
    $pendingStmt = $conn->query("
        SELECT COUNT(*) 
        FROM certificates 
        WHERE downloaded_at IS NULL 
        AND is_revoked = 0
    ");
    $pending = (int)$pendingStmt->fetchColumn();

    // Get revoked certificates
    $revokedStmt = $conn->query("
        SELECT COUNT(*) 
        FROM certificates 
        WHERE is_revoked = 1
    ");
    $revoked = (int)$revokedStmt->fetchColumn();

    echo json_encode([
        'success' => true,
        'total' => $total,
        'downloaded' => $downloaded,
        'pending' => $pending,
        'revoked' => $revoked
    ]);

} catch (PDOException $e) {
    error_log("Certificate Stats Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred'
    ]);
}
?>