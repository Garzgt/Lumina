<?php
/**
 * Get Certificates List with Filters and Pagination
 * Params: search, semester, campus, status, page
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

try {
    
  // Pagination settings (dynamic)
$perPage = isset($_GET['perPage']) ? max(15, min(500, intval($_GET['perPage']))) : 100;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $perPage;
    // Get filters
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $semesterId = isset($_GET['semester']) ? intval($_GET['semester']) : 0;
    $campusId = isset($_GET['campus']) ? intval($_GET['campus']) : 0;
    $status = isset($_GET['status']) ? $_GET['status'] : '';

    // Build WHERE clause
    $where = ['1=1'];
    $params = [];

    // Search filter (student name or ID)
    if (!empty($search)) {
        $where[] = "(u.full_name LIKE :search OR u.email LIKE :search2)";
        $params[':search'] = "%$search%";
        $params[':search2'] = "%$search%";
    }

    // Semester filter
    if ($semesterId > 0) {
        $where[] = "c.semester_id = :semester_id";
        $params[':semester_id'] = $semesterId;
    }

    // Campus filter
    if ($campusId > 0) {
        $where[] = "a.campus_id = :campus_id";
        $params[':campus_id'] = $campusId;
    }

    // Status filter
    if ($status === 'downloaded') {
        $where[] = "c.downloaded_at IS NOT NULL AND c.is_revoked = 0";
    } elseif ($status === 'pending') {
        $where[] = "c.downloaded_at IS NULL AND c.is_revoked = 0";
    } elseif ($status === 'revoked') {
        $where[] = "c.is_revoked = 1";
    }

    $whereClause = implode(' AND ', $where);

    // Count total records
    $countSql = "
        SELECT COUNT(*) 
        FROM certificates c
        INNER JOIN users u ON c.student_id = u.user_id
        INNER JOIN achievers a ON c.achiever_id = a.achiever_id
        WHERE $whereClause
    ";
    
    $countStmt = $conn->prepare($countSql);
    $countStmt->execute($params);
    $totalRecords = (int)$countStmt->fetchColumn();

    // Get certificates data
    $sql = "
        SELECT 
            c.certificate_id,
            c.verification_code,
            c.generated_at,
            c.downloaded_at,
            c.is_revoked,
            u.full_name AS student_name,
            u.email AS student_id_number,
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
        WHERE $whereClause
        ORDER BY c.generated_at DESC
        LIMIT :limit OFFSET :offset
    ";

    $stmt = $conn->prepare($sql);
    
    // Bind pagination params
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    
    // Bind filter params
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    $stmt->execute();
    $certificates = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Convert fields to proper types for JavaScript
    foreach ($certificates as &$cert) {
        $cert['is_revoked'] = (int)$cert['is_revoked'];
        $cert['is_top25'] = (int)$cert['is_top25'];
        $cert['gwa'] = (float)$cert['gwa'];
        $cert['rank_department'] = (int)$cert['rank_department'];
        $cert['rank_overall'] = $cert['rank_overall'] ? (int)$cert['rank_overall'] : null;
    }
    unset($cert); // Break reference

    echo json_encode([
        'success' => true,
        'certificates' => $certificates,
        'total' => $totalRecords,
        'perPage' => $perPage,
        'currentPage' => $page,
        'totalPages' => ceil($totalRecords / $perPage)
    ]);

} catch (PDOException $e) {
    error_log("Get Certificates Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load certificates'
    ]);
}
?>