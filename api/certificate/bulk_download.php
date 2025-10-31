<?php
/**
 * Bulk Download Certificates as ZIP
 * Admin only - download multiple certificates at once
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

// Get certificate IDs from JSON POST
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!isset($data['ids']) || !is_array($data['ids']) || empty($data['ids'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'No certificate IDs provided']);
    exit;
}

$certificateIds = array_map('intval', $data['ids']);

if (empty($certificateIds)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid certificate IDs']);
    exit;
}

try {
    // Get certificates data
    $placeholders = str_repeat('?,', count($certificateIds) - 1) . '?';
    
    $sql = "
        SELECT 
            c.certificate_id,
            c.certificate_path,
            c.is_revoked,
            u.full_name AS student_name,
            s.semester_name
        FROM certificates c
        INNER JOIN users u ON c.student_id = u.user_id
        INNER JOIN semesters s ON c.semester_id = s.semester_id
        WHERE c.certificate_id IN ($placeholders)
        AND c.is_revoked = 0
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute($certificateIds);
    $certificates = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($certificates)) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'No valid certificates found']);
        exit;
    }

    // Create ZIP archive
    $zipFilename = 'Certificates_' . date('Y-m-d_His') . '.zip';
    $zipPath = '../../certificates/temp/' . $zipFilename;

    // Create temp directory if not exists
    if (!is_dir('../../certificates/temp/')) {
        mkdir('../../certificates/temp/', 0755, true);
    }

    $zip = new ZipArchive();
    
    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to create ZIP archive']);
        exit;
    }

    $addedCount = 0;

    foreach ($certificates as $cert) {
        $filePath = '../../' . $cert['certificate_path'];
        
        if (file_exists($filePath)) {
            // Create clean filename for ZIP
            $cleanName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $cert['student_name']);
            $pdfName = "{$cleanName}_{$cert['semester_name']}.pdf";
            $pdfName = str_replace(' ', '_', $pdfName);
            
            // Add file to ZIP
            $zip->addFile($filePath, $pdfName);
            $addedCount++;
        }
    }

    $zip->close();

    if ($addedCount === 0) {
        unlink($zipPath);
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'No certificate files found on server']);
        exit;
    }

    // Log activity
    $logStmt = $conn->prepare("
        INSERT INTO activity_logs (user_id, action_description) 
        VALUES (:user_id, :description)
    ");
    $logStmt->execute([
        ':user_id' => $adminId,
        ':description' => "Bulk downloaded {$addedCount} certificates as ZIP"
    ]);

    // Return ZIP file
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $zipFilename . '"');
    header('Content-Length: ' . filesize($zipPath));
    header('Cache-Control: private, max-age=0, must-revalidate');
    header('Pragma: public');

    // Clear JSON header set earlier
    header_remove('Content-Type');
    header('Content-Type: application/zip');

    readfile($zipPath);

    // Delete temporary ZIP file after sending
    unlink($zipPath);
    exit;

} catch (PDOException $e) {
    error_log("Bulk Download Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
} catch (Exception $e) {
    error_log("Bulk Download Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to create ZIP archive']);
}
?>