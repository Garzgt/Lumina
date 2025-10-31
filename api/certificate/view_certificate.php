<?php
/**
 * View/Preview Certificate in Browser
 * Displays PDF inline without downloading
 */

require_once '../../config/db.php';
session_start();

// Allow both admin and students to view certificates
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    die('Unauthorized access');
}

$userId = $_SESSION['user_id'];
$userRole = $_SESSION['role'];
$certificateId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($certificateId <= 0) {
    http_response_code(400);
    die('Invalid certificate ID');
}

try {
    // Get certificate details
    $sql = "
        SELECT 
            c.certificate_id,
            c.certificate_path,
            c.student_id,
            c.is_revoked,
            c.revoked_reason,
            u.full_name AS student_name
        FROM certificates c
        INNER JOIN users u ON c.student_id = u.user_id
        WHERE c.certificate_id = :cert_id
        LIMIT 1
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bindValue(':cert_id', $certificateId, PDO::PARAM_INT);
    $stmt->execute();
    
    $cert = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$cert) {
        http_response_code(404);
        die('Certificate not found');
    }

    // Authorization check
    // Admin can view all, students can only view their own
    if ($userRole !== 'admin' && $cert['student_id'] != $userId) {
        http_response_code(403);
        die('Access denied - This certificate does not belong to you');
    }

    // Check if revoked
    if ($cert['is_revoked']) {
        http_response_code(410);
        die('This certificate has been revoked. Reason: ' . htmlspecialchars($cert['revoked_reason']));
    }

    // Get file path
    $filePath = '../../' . $cert['certificate_path'];

    if (!file_exists($filePath)) {
        http_response_code(404);
        die('Certificate file not found on server');
    }

    // Serve PDF for inline viewing
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="Certificate_' . $cert['student_name'] . '.pdf"');
    header('Content-Length: ' . filesize($filePath));
    header('Cache-Control: private, max-age=0, must-revalidate');
    header('Pragma: public');

    // Output file
    readfile($filePath);
    exit;

} catch (PDOException $e) {
    error_log("View Certificate Error: " . $e->getMessage());
    http_response_code(500);
    die('Failed to retrieve certificate');
}
?>