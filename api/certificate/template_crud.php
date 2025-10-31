<?php
require_once '../../config/db.php';
session_start();

header('Content-Type: application/json');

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
        $universityName = trim($_POST['university_name'] ?? 'Pampanga State University');
        $campusDisplayName = trim($_POST['campus_display_name'] ?? '');
        $certificateTitle = trim($_POST['certificate_title'] ?? 'CERTIFICATE OF RECOGNITION');
        $recognitionIntro = trim($_POST['recognition_intro'] ?? 'This certificate is presented to');
        $campusHeadName = trim($_POST['campus_head_name'] ?? '');
        $campusHeadTitle = trim($_POST['campus_head_title'] ?? '');
        $issuanceLocation = trim($_POST['issuance_location'] ?? '');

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
            if (in_array($_FILES['background_image']['type'], $allowedTypes)) {
                $bgBlob = file_get_contents($_FILES['background_image']['tmp_name']);
                $bgMime = $_FILES['background_image']['type'];
            }
        }

        // Process PSU Logo
        if (isset($_FILES['psu_main_logo']) && $_FILES['psu_main_logo']['error'] === UPLOAD_ERR_OK) {
            $allowedTypes = ['image/png', 'image/jpeg', 'image/jpg'];
            if (in_array($_FILES['psu_main_logo']['type'], $allowedTypes)) {
                $psuBlob = file_get_contents($_FILES['psu_main_logo']['tmp_name']);
                $psuMime = $_FILES['psu_main_logo']['type'];
            }
        }

        // Process Campus Logo
        if (isset($_FILES['campus_logo']) && $_FILES['campus_logo']['error'] === UPLOAD_ERR_OK) {
            $allowedTypes = ['image/png', 'image/jpeg', 'image/jpg'];
            if (in_array($_FILES['campus_logo']['type'], $allowedTypes)) {
                $campusBlob = file_get_contents($_FILES['campus_logo']['tmp_name']);
                $campusMime = $_FILES['campus_logo']['type'];
            }
        }

        if ($existing) {
            // UPDATE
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
            $stmt->execute([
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
            
        } else {
            // INSERT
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
            $stmt->execute([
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
        }

        // Log activity
        $logStmt = $conn->prepare("INSERT INTO activity_logs (user_id, action_description) VALUES (?, ?)");
        $logStmt->execute([
            $adminId,
            ($existing ? 'Updated' : 'Created') . ' certificate template for campus ID ' . $campusId
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Template saved successfully',
            'debug' => [
                'background_saved' => !is_null($bgBlob),
                'psu_logo_saved' => !is_null($psuBlob),
                'campus_logo_saved' => !is_null($campusBlob)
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
    error_log("Template CRUD Error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred',
        'error' => $e->getMessage()
    ]);
}
?>