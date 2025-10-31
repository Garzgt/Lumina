<?php
/**
 * Get Certificate Template by Campus ID
 * Returns existing template configuration or defaults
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

// Get campus ID
$campusId = isset($_GET['campus_id']) ? intval($_GET['campus_id']) : 0;

if ($campusId <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid campus ID'
    ]);
    exit;
}

try {
    $sql = "
        SELECT 
            template_id,
            campus_id,
            template_name,
            background_image,
            psu_main_logo,
            campus_logo,
            university_name,
            campus_display_name,
            certificate_title,
            recognition_intro,
            campus_head_name,
            campus_head_title,
            issuance_location,
            is_active,
            created_at,
            updated_at
        FROM certificate_templates
        WHERE campus_id = :campus_id
        LIMIT 1
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bindValue(':campus_id', $campusId, PDO::PARAM_INT);
    $stmt->execute();
    
    $template = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($template) {
        // Template exists
        echo json_encode([
            'success' => true,
            'template' => $template,
            'exists' => true
        ]);
    } else {
        // No template yet - return defaults with campus info
        $campusStmt = $conn->prepare("SELECT campus_name FROM campuses WHERE campus_id = :id");
        $campusStmt->execute([':id' => $campusId]);
        $campus = $campusStmt->fetch(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'template' => [
                'campus_id' => $campusId,
                'template_name' => $campus ? $campus['campus_name'] . ' Template' : 'New Template',
                'background_image' => null,
                'psu_main_logo' => 'logos/psu-main-logo.png',
                'campus_logo' => null,
                'university_name' => 'Pampanga State University',
                'campus_display_name' => $campus ? $campus['campus_name'] : '',
                'certificate_title' => 'CERTIFICATE OF RECOGNITION',
                'recognition_intro' => 'This certificate is presented to',
                'campus_head_name' => '',
                'campus_head_title' => 'Campus Director',
                'issuance_location' => '',
                'is_active' => 1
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