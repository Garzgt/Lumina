<?php
require_once "../../auth.php";
require_once "../../config/db.php";

header('Content-Type: application/json');

$student_id = $_SESSION['user_id'] ?? 0;
if (!$student_id) {
  echo json_encode(['error' => 'Not logged in']);
  exit;
}

$sql = "
  SELECT 
    s.semester_name,
    a.gwa
  FROM achievers AS a
  LEFT JOIN semesters AS s ON a.semester_id = s.semester_id
  WHERE a.student_id = ?
  ORDER BY s.start_date ASC
";
$stmt = $conn->prepare($sql);
$stmt->execute([$student_id]);

$labels = [];
$gwa     = [];

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
  $labels[] = $row['semester_name'] ?: 'Semester ' . (count($labels) + 1);
  $gwa[]    = (float)$row['gwa'];
}

if (empty($labels)) {
  echo json_encode([
    'semesters' => [],
    'gwa' => [],
    'notice' => 'No GWA data yet.'
  ]);
  exit;
}

echo json_encode([
  'semesters' => $labels,
  'gwa' => $gwa,
  'count' => count($labels)
]);