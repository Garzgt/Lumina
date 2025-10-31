<?php
/**
 * Serve Template Images from BLOB
 * Usage: get_template_image.php?campus_id=1&type=background
 */

require_once '../../config/db.php';

$campusId = intval($_GET['campus_id'] ?? 0);
$type = $_GET['type'] ?? '';

if ($campusId <= 0 || empty($type)) {
    http_response_code(400);
    die('Invalid parameters');
}

try {
    $column = '';
    $mimeColumn = '';
    
    switch ($type) {
        case 'background':
            $column = 'background_image_blob';
            $mimeColumn = 'background_image_mime';
            break;
        case 'psu_logo':
            $column = 'psu_main_logo_blob';
            $mimeColumn = 'psu_main_logo_mime';
            break;
        case 'campus_logo':
            $column = 'campus_logo_blob';
            $mimeColumn = 'campus_logo_mime';
            break;
        default:
            http_response_code(400);
            die('Invalid type');
    }
    
    $stmt = $conn->prepare("
        SELECT {$column} as image_blob, {$mimeColumn} as mime_type 
        FROM certificate_templates 
        WHERE campus_id = ? 
        LIMIT 1
    ");
    $stmt->execute([$campusId]);
    $row = $stmt->fetch();
    
    if ($row && $row['image_blob']) {
        header('Content-Type: ' . $row['mime_type']);
        header('Content-Length: ' . strlen($row['image_blob']));
        header('Cache-Control: max-age=86400, public'); // Cache for 1 day
        header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 86400) . ' GMT');
        echo $row['image_blob'];
    } else {
        http_response_code(404);
        header('Content-Type: image/svg+xml');
        echo '<svg xmlns="http://www.w3.org/2000/svg" width="400" height="300"><rect width="100%" height="100%" fill="#f0f0f0"/><text x="50%" y="50%" text-anchor="middle" fill="#999" font-size="20">No Image</text></svg>';
    }
    
} catch (PDOException $e) {
    error_log("Get Template Image Error: " . $e->getMessage());
    http_response_code(500);
    die('Error loading image');
}
?>