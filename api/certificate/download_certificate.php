<?php
/**
 * Download Single Certificate
 * Forces download with proper filename
 * Updates downloaded_at timestamp
 */

require_once '../../config/db.php';
session_start();

// Allow both admin and students to download certificates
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
            c.verification_code,
            c.is_revoked,
            c.revoked_reason,
            c.downloaded_at,
            u.full_name AS student_name,
            s.semester_name,
            a.gwa
        FROM certificates c
        INNER JOIN users u ON c.student_id = u.user_id
        INNER JOIN semesters s ON c.semester_id = s.semester_id
        INNER JOIN achievers a ON c.achiever_id = a.achiever_id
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
    if ($userRole !== 'admin' && $cert['student_id'] != $userId) {
        http_response_code(403);
        die('Access denied');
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

    // Update downloaded_at timestamp (only first time for students)
    if ($userRole === 'student' && empty($cert['downloaded_at'])) {
        $updateStmt = $conn->prepare("
            UPDATE certificates 
            SET downloaded_at = CURRENT_TIMESTAMP 
            WHERE certificate_id = :cert_id
        ");
        $updateStmt->execute([':cert_id' => $certificateId]);
    }

    // Log download activity
    $logStmt = $conn->prepare("
        INSERT INTO activity_logs (user_id, action_description) 
        VALUES (:user_id, :description)
    ");
    $logStmt->execute([
        ':user_id' => $userId,
        ':description' => ($userRole === 'admin' ? 'Admin downloaded' : 'Student downloaded') . 
                         " certificate for {$cert['student_name']} ({$cert['semester_name']})"
    ]);

    // Create clean filename
    $cleanName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $cert['student_name']);
    $filename = "Certificate_{$cleanName}_{$cert['semester_name']}.pdf";
    $filename = str_replace(' ', '_', $filename);

    // Serve PDF for download
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($filePath));
    header('Cache-Control: private, max-age=0, must-revalidate');
    header('Pragma: public');

    // Clear output buffer
    ob_clean();
    flush();

    // Output file
    readfile($filePath);
    exit;

} catch (PDOException $e) {
    error_log("Download Certificate Error: " . $e->getMessage());
    http_response_code(500);
    die('Failed to download certificate');
}
?>