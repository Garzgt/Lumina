<?php
require_once "../config/db.php";
header('Content-Type: application/json; charset=utf-8');

$semester_id = $_GET['semester_id'] ?? '';
$campus_id = $_GET['campus_id'] ?? '';
$department_id = $_GET['department_id'] ?? '';
$lister = $_GET['lister'] ?? '';

$where = "a.semester_id = ?";
$params = [$semester_id];
if ($campus_id) { $where .= " AND a.campus_id = ?"; $params[] = $campus_id; }
if ($department_id) { $where .= " AND a.department_id = ?"; $params[] = $department_id; }
if ($lister === 'president') { $where .= " AND a.gwa <= 1.25"; }
if ($lister === 'dean') { $where .= " AND a.gwa > 1.25 AND a.gwa <= 1.75"; }

$sql = "SELECT a.*, u.full_name, u.user_id, c.course_code
        FROM achievers a
        JOIN users u ON a.student_id = u.user_id
        LEFT JOIN courses c ON a.course_id = c.course_id
        WHERE $where
        ORDER BY a.gwa ASC, a.rank_overall ASC
        LIMIT 25";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$data = [];
foreach ($rows as $r) {
  $data[] = [
    'name' => $r['full_name'],
    'gwa' => $r['gwa'],
    'course' => $r['course_code'],
    'user_id' => $r['user_id'] // <-- This is the key for BLOB image
  ];
}
echo json_encode($data);