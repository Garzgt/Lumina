<?php
/**
 * Verify Certificate by Verification Code
 * Public endpoint - no authentication required
 * Params: code (GET)
 */

require_once '../../config/db.php';

header('Content-Type: application/json');

// Get verification code
$code = isset($_GET['code']) ? trim($_GET['code']) : '';

if (empty($code)) {
    echo json_encode([
        'valid' => false,
        'message' => 'Verification code is required'
    ]);
    exit;
}

try {
    $sql = "
        SELECT 
            c.certificate_id,
            c.verification_code,
            c.generated_at,
            c.is_revoked,
            c.revoked_reason,
            u.full_name AS student_name,
            u.email AS student_email,
            s.semester_name,
            a.gwa,
            a.rank_department,
            a.rank_overall,
            a.is_top25,
            d.department_name,
            cam.campus_name
        FROM certificates c
        INNER JOIN users u ON c.student_id = u.user_id
        INNER JOIN achievers a ON c.achiever_id = a.achiever_id
        INNER JOIN semesters s ON c.semester_id = s.semester_id
        LEFT JOIN departments d ON a.department_id = d.department_id
        LEFT JOIN campuses cam ON a.campus_id = cam.campus_id
        WHERE c.verification_code = :code
        LIMIT 1
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bindValue(':code', $code, PDO::PARAM_STR);
    $stmt->execute();
    
    $cert = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$cert) {
        echo json_encode([
            'valid' => false,
            'message' => 'Certificate not found'
        ]);
        exit;
    }

    // Check if revoked
    if ($cert['is_revoked'] == 1) {
        echo json_encode([
            'valid' => false,
            'message' => 'This certificate has been revoked',
            'revoked' => true,
            'reason' => $cert['revoked_reason']
        ]);
        exit;
    }

    // Certificate is valid
    echo json_encode([
        'valid' => true,
        'student_name' => $cert['student_name'],
        'semester' => $cert['semester_name'],
        'gwa' => $cert['gwa'],
        'rank_department' => $cert['rank_department'],
        'rank_overall' => $cert['rank_overall'],
        'is_top25' => (bool)$cert['is_top25'],
        'department' => $cert['department_name'],
        'campus' => $cert['campus_name'],
        'generated_at' => $cert['generated_at'],
        'verification_code' => $cert['verification_code']
    ]);

} catch (PDOException $e) {
    error_log("Certificate Verification Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'valid' => false,
        'message' => 'Verification service temporarily unavailable'
    ]);
}
?>