<?php
require_once '../../config/db.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$campusId = intval($_GET['campus_id'] ?? 0);

if ($campusId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid campus ID']);
    exit;
}

try {
    $sql = "
        SELECT 
            template_id,
            campus_id,
            template_name,
            university_name,
            campus_display_name,
            certificate_title,
            recognition_intro,
            campus_head_name,
            campus_head_title,
            issuance_location,
            is_active,
            created_at,
            updated_at,
            CASE WHEN background_image_blob IS NOT NULL THEN 1 ELSE 0 END as has_background,
            CASE WHEN psu_main_logo_blob IS NOT NULL THEN 1 ELSE 0 END as has_psu_logo,
            CASE WHEN campus_logo_blob IS NOT NULL THEN 1 ELSE 0 END as has_campus_logo,
            background_image_mime,
            psu_main_logo_mime,
            campus_logo_mime
        FROM certificate_templates
        WHERE campus_id = ?
        LIMIT 1
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$campusId]);
    $template = $stmt->fetch();

    if ($template) {
        // Add BLOB image URLs
        if ($template['has_background']) {
            $template['background_image_url'] = "../api/certificate/get_template_image.php?campus_id={$campusId}&type=background&t=" . time();
        }
        if ($template['has_psu_logo']) {
            $template['psu_logo_url'] = "../api/certificate/get_template_image.php?campus_id={$campusId}&type=psu_logo&t=" . time();
        }
        if ($template['has_campus_logo']) {
            $template['campus_logo_url'] = "../api/certificate/get_template_image.php?campus_id={$campusId}&type=campus_logo&t=" . time();
        }
        
        echo json_encode([
            'success' => true,
            'template' => $template,
            'exists' => true
        ]);
    } else {
        // No template - return defaults
        $campusStmt = $conn->prepare("SELECT campus_name FROM campuses WHERE campus_id = ?");
        $campusStmt->execute([$campusId]);
        $campus = $campusStmt->fetch();

        echo json_encode([
            'success' => true,
            'template' => [
                'campus_id' => $campusId,
                'template_name' => $campus ? $campus['campus_name'] . ' Template' : 'New Template',
                'university_name' => 'Pampanga State University',
                'campus_display_name' => $campus['campus_name'] ?? '',
                'certificate_title' => 'CERTIFICATE OF RECOGNITION',
                'recognition_intro' => 'This certificate is presented to',
                'campus_head_name' => '',
                'campus_head_title' => 'Campus Director',
                'issuance_location' => '',
                'has_background' => 0,
                'has_psu_logo' => 0,
                'has_campus_logo' => 0
            ],
            'exists' => false
        ]);
    }

} catch (PDOException $e) {
    error_log("Get Template Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load template'
    ]);
}
?>