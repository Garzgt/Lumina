<?php
require_once '../../config/db.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$studentId = $_SESSION['user_id'];

try {
    $sql = "
        SELECT 
            c.certificate_id,
            c.verification_code,
            c.generated_at,
            c.downloaded_at,
            s.semester_name,
            a.gwa,
            a.rank_department,
            a.rank_overall,
            a.is_top25,
            d.department_name,
            cam.campus_name
        FROM certificates c
        INNER JOIN achievers a ON c.achiever_id = a.achiever_id
        INNER JOIN semesters s ON c.semester_id = s.semester_id
        LEFT JOIN departments d ON a.department_id = d.department_id
        LEFT JOIN campuses cam ON a.campus_id = cam.campus_id
        WHERE c.student_id = ? 
          AND c.is_revoked = 0
        ORDER BY c.generated_at DESC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$studentId]);
    $certificates = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Convert to proper types
    foreach ($certificates as &$cert) {
        $cert['is_top25'] = (int)$cert['is_top25'];
        $cert['gwa'] = (float)$cert['gwa'];
        $cert['rank_department'] = (int)$cert['rank_department'];
        $cert['rank_overall'] = $cert['rank_overall'] ? (int)$cert['rank_overall'] : null;
    }
    unset($cert);

    echo json_encode([
        'success' => true,
        'certificates' => $certificates
    ]);

} catch (PDOException $e) {
    error_log("Get Student Certificates Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load certificates'
    ]);
}
?>