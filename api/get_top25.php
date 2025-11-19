<?php
require_once "../config/db.php";
header('Content-Type: application/json; charset=utf-8');

// ═══════════════════════════════════════════════════════════
// Get Filter Parameters
// ═══════════════════════════════════════════════════════════

$semester_id = $_GET['semester_id'] ?? '';
$campus_id = $_GET['campus_id'] ?? '';
$department_id = $_GET['department_id'] ?? '';
$course_id = $_GET['course_id'] ?? ''; // 🆕 NEW: Course filter
$lister = $_GET['lister'] ?? '';

// ═══════════════════════════════════════════════════════════
// Build WHERE Clause
// ═══════════════════════════════════════════════════════════

$where = "a.semester_id = ?";
$params = [$semester_id];

if ($campus_id) {
    $where .= " AND a.campus_id = ?";
    $params[] = $campus_id;
}

if ($department_id) {
    $where .= " AND a.department_id = ?";
    $params[] = $department_id;
}

// 🆕 NEW: Add course filter
if ($course_id) {
    $where .= " AND a.course_id = ?";
    $params[] = $course_id;
}

// Lister type filters
if ($lister === 'president') {
    $where .= " AND a.gwa <= 1.25";
}

if ($lister === 'dean') {
    $where .= " AND a.gwa > 1.25 AND a.gwa <= 1.75";
}

// ═══════════════════════════════════════════════════════════
// Execute Query
// ═══════════════════════════════════════════════════════════

$sql = "SELECT 
            a.achiever_id,
            a.student_id,
            a.semester_id,
            a.gwa,
            a.rank_overall,
            a.rank_department,
            a.is_top25,
            a.campus_id,
            a.department_id,
            a.course_id,
            u.user_id,
            u.full_name,
            c.course_code,
            c.course_name,
            d.department_name,
            cam.campus_name
        FROM achievers a
        JOIN users u ON a.student_id = u.user_id
        LEFT JOIN courses c ON a.course_id = c.course_id
        LEFT JOIN departments d ON a.department_id = d.department_id
        LEFT JOIN campuses cam ON a.campus_id = cam.campus_id
        WHERE $where
        ORDER BY a.gwa ASC, a.rank_overall ASC
        LIMIT 25";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ═══════════════════════════════════════════════════════════
// Format Response
// ═══════════════════════════════════════════════════════════

$data = [];

foreach ($rows as $r) {
    $data[] = [
        'achiever_id' => $r['achiever_id'],
        'student_id' => $r['student_id'],
        'user_id' => $r['user_id'], // 🔑 Key for BLOB image loading
        'name' => $r['full_name'],
        'gwa' => number_format($r['gwa'], 2),
        'course' => $r['course_code'] . ' - ' . $r['course_name'],
        'course_code' => $r['course_code'],
        'course_name' => $r['course_name'],
        'department' => $r['department_name'],
        'campus' => $r['campus_name'],
        'rank_overall' => $r['rank_overall'],
        'rank_department' => $r['rank_department'],
        'is_top25' => (bool)$r['is_top25']
    ];
}

echo json_encode($data);
?>