<?php
require_once '../../config/db.php';
session_start();

header('Content-Type: application/json');

// Custom error logging function
function logError($message) {
    $logFile = __DIR__ . '/../../config/pdo_error.log';
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($logFile, "[$timestamp] $message\n", FILE_APPEND);
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$action = $_POST['action'] ?? '';
$adminId = $_SESSION['user_id'];

try {
    
    if ($action === 'save_template') {
        
        $campusId = intval($_POST['campus_id'] ?? 0);
        
        if ($campusId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid campus ID']);
            exit;
        }

        // Get text fields
        $universityName = trim($_POST['university_name'] ?? 'Pampanga State Agricultural University');
        $campusDisplayName = trim($_POST['campus_display_name'] ?? '');
        $certificateTitle = trim($_POST['certificate_title'] ?? 'CERTIFICATE OF RECOGNITION');
        $recognitionIntro = trim($_POST['recognition_intro'] ?? 'This certificate is presented to');
        $campusHeadName = trim($_POST['campus_head_name'] ?? '');
        $campusHeadTitle = trim($_POST['campus_head_title'] ?? '');
        $issuanceLocation = trim($_POST['issuance_location'] ?? '');

        // DEBUG: Log all uploaded files
        logError("=== TEMPLATE UPLOAD DEBUG ===");
        logError("Campus ID: " . $campusId);
        logError("Files received: " . print_r(array_keys($_FILES), true));

        // Check if template exists and get current BLOBs
        $checkStmt = $conn->prepare("
            SELECT 
                template_id,
                background_image_blob,
                background_image_mime,
                psu_main_logo_blob,
                psu_main_logo_mime,
                campus_logo_blob,
                campus_logo_mime
            FROM certificate_templates 
            WHERE campus_id = ?
        ");
        $checkStmt->execute([$campusId]);
        $existing = $checkStmt->fetch();

        // Keep existing BLOBs if not uploading new ones
        $bgBlob = $existing['background_image_blob'] ?? null;
        $bgMime = $existing['background_image_mime'] ?? null;
        $psuBlob = $existing['psu_main_logo_blob'] ?? null;
        $psuMime = $existing['psu_main_logo_mime'] ?? null;
        $campusBlob = $existing['campus_logo_blob'] ?? null;
        $campusMime = $existing['campus_logo_mime'] ?? null;

        // Process Background Image
        if (isset($_FILES['background_image']) && $_FILES['background_image']['error'] === UPLOAD_ERR_OK) {
            $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
            $fileType = $_FILES['background_image']['type'];
            $fileSize = $_FILES['background_image']['size'];
            
            logError("Background - Type: $fileType, Size: $fileSize bytes");
            
            if (in_array($fileType, $allowedTypes)) {
                $bgBlob = file_get_contents($_FILES['background_image']['tmp_name']);
                $bgMime = $fileType;
                logError("Background image loaded successfully");
            } else {
                logError("Background image type not allowed: $fileType");
            }
        }

        // Process PSU Logo
        if (isset($_FILES['psu_main_logo']) && $_FILES['psu_main_logo']['error'] === UPLOAD_ERR_OK) {
            $allowedTypes = ['image/png', 'image/jpeg', 'image/jpg'];
            $fileType = $_FILES['psu_main_logo']['type'];
            $fileSize = $_FILES['psu_main_logo']['size'];
            
            logError("PSU Logo - Type: $fileType, Size: $fileSize bytes");
            
            if (in_array($fileType, $allowedTypes)) {
                $psuBlob = file_get_contents($_FILES['psu_main_logo']['tmp_name']);
                $psuMime = $fileType;
                logError("PSU logo loaded successfully");
            } else {
                logError("PSU logo type not allowed: $fileType");
            }
        }

        // Process Campus Logo
        if (isset($_FILES['campus_logo']) && $_FILES['campus_logo']['error'] === UPLOAD_ERR_OK) {
            $allowedTypes = ['image/png', 'image/jpeg', 'image/jpg'];
            $fileType = $_FILES['campus_logo']['type'];
            $fileSize = $_FILES['campus_logo']['size'];
            $fileName = $_FILES['campus_logo']['name'];
            $tmpName = $_FILES['campus_logo']['tmp_name'];
            
            logError("Campus Logo - Name: $fileName, Type: $fileType, Size: $fileSize bytes, TmpName: $tmpName");
            
            if (in_array($fileType, $allowedTypes)) {
                $campusBlob = file_get_contents($tmpName);
                $campusMime = $fileType;
                logError("Campus logo loaded successfully - Blob size: " . strlen($campusBlob) . " bytes");
            } else {
                logError("Campus logo type not allowed: $fileType");
            }
        } elseif (isset($_FILES['campus_logo'])) {
            logError("Campus logo upload error code: " . $_FILES['campus_logo']['error']);
        }

        // DEBUG: Log final BLOB sizes before DB operation
        logError("Final BLOB sizes:");
        logError("- Background: " . (is_null($bgBlob) ? 'NULL' : strlen($bgBlob) . ' bytes'));
        logError("- PSU Logo: " . (is_null($psuBlob) ? 'NULL' : strlen($psuBlob) . ' bytes'));
        logError("- Campus Logo: " . (is_null($campusBlob) ? 'NULL' : strlen($campusBlob) . ' bytes'));

        if ($existing) {
            // UPDATE
            logError("UPDATING existing template ID: " . $existing['template_id']);
            
            $sql = "UPDATE certificate_templates SET
                    background_image_blob = ?,
                    background_image_mime = ?,
                    psu_main_logo_blob = ?,
                    psu_main_logo_mime = ?,
                    campus_logo_blob = ?,
                    campus_logo_mime = ?,
                    university_name = ?,
                    campus_display_name = ?,
                    certificate_title = ?,
                    recognition_intro = ?,
                    campus_head_name = ?,
                    campus_head_title = ?,
                    issuance_location = ?,
                    updated_at = CURRENT_TIMESTAMP
                    WHERE campus_id = ?";
            
            $stmt = $conn->prepare($sql);
            $result = $stmt->execute([
                $bgBlob, $bgMime,
                $psuBlob, $psuMime,
                $campusBlob, $campusMime,
                $universityName,
                $campusDisplayName,
                $certificateTitle,
                $recognitionIntro,
                $campusHeadName,
                $campusHeadTitle,
                $issuanceLocation,
                $campusId
            ]);
            
            logError("UPDATE result: " . ($result ? 'SUCCESS' : 'FAILED'));
            logError("Rows affected: " . $stmt->rowCount());
            
        } else {
            // INSERT
            logError("INSERTING new template for campus ID: $campusId");
            
            $sql = "INSERT INTO certificate_templates (
                    campus_id,
                    template_name,
                    background_image_blob,
                    background_image_mime,
                    psu_main_logo_blob,
                    psu_main_logo_mime,
                    campus_logo_blob,
                    campus_logo_mime,
                    university_name,
                    campus_display_name,
                    certificate_title,
                    recognition_intro,
                    campus_head_name,
                    campus_head_title,
                    issuance_location,
                    is_active
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)";
            
            $stmt = $conn->prepare($sql);
            $result = $stmt->execute([
                $campusId,
                $campusDisplayName . ' Template',
                $bgBlob, $bgMime,
                $psuBlob, $psuMime,
                $campusBlob, $campusMime,
                $universityName,
                $campusDisplayName,
                $certificateTitle,
                $recognitionIntro,
                $campusHeadName,
                $campusHeadTitle,
                $issuanceLocation
            ]);
            
            logError("INSERT result: " . ($result ? 'SUCCESS' : 'FAILED'));
            logError("Last insert ID: " . $conn->lastInsertId());
        }

        // Log activity
        $logStmt = $conn->prepare("INSERT INTO activity_logs (user_id, action_description) VALUES (?, ?)");
        $logStmt->execute([
            $adminId,
            ($existing ? 'Updated' : 'Created') . ' certificate template for campus ID ' . $campusId
        ]);

        logError("=== TEMPLATE UPLOAD SUCCESS ===");

        echo json_encode([
            'success' => true,
            'message' => 'Template saved successfully',
            'debug' => [
                'campus_id' => $campusId,
                'background_saved' => !is_null($bgBlob),
                'background_size' => is_null($bgBlob) ? 0 : strlen($bgBlob),
                'psu_logo_saved' => !is_null($psuBlob),
                'psu_logo_size' => is_null($psuBlob) ? 0 : strlen($psuBlob),
                'campus_logo_saved' => !is_null($campusBlob),
                'campus_logo_size' => is_null($campusBlob) ? 0 : strlen($campusBlob),
                'operation' => $existing ? 'UPDATE' : 'INSERT'
            ]
        ]);
        
    } elseif ($action === 'delete_template') {
        
        $templateId = intval($_POST['template_id'] ?? 0);
        
        if ($templateId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid template ID']);
            exit;
        }

        $stmt = $conn->prepare("DELETE FROM certificate_templates WHERE template_id = ?");
        $stmt->execute([$templateId]);

        $logStmt = $conn->prepare("INSERT INTO activity_logs (user_id, action_description) VALUES (?, ?)");
        $logStmt->execute([$adminId, 'Deleted certificate template ID ' . $templateId]);

        echo json_encode(['success' => true, 'message' => 'Template deleted successfully']);
        
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }

} catch (PDOException $e) {
    logError("=== TEMPLATE CRUD ERROR ===");
    logError("Error Message: " . $e->getMessage());
    logError("Error Code: " . $e->getCode());
    logError("SQL State: " . ($e->errorInfo[0] ?? 'N/A'));
    logError("Driver Error Code: " . ($e->errorInfo[1] ?? 'N/A'));
    logError("Driver Error Message: " . ($e->errorInfo[2] ?? 'N/A'));
    
    // Check file upload info
    if (isset($_FILES['campus_logo'])) {
        logError("Campus Logo File Info: " . print_r($_FILES['campus_logo'], true));
    }
    
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred',
        'error' => $e->getMessage(),
        'error_code' => $e->getCode(),
        'sql_state' => $e->errorInfo[0] ?? null,
        'driver_code' => $e->errorInfo[1] ?? null,
        'driver_message' => $e->errorInfo[2] ?? null,
        'file_info' => isset($_FILES['campus_logo']) ? [
            'name' => $_FILES['campus_logo']['name'] ?? null,
            'size' => $_FILES['campus_logo']['size'] ?? null,
            'type' => $_FILES['campus_logo']['type'] ?? null,
            'error' => $_FILES['campus_logo']['error'] ?? null
        ] : null
    ]);
}
?>