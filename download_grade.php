<?php
require_once "config/db.php";

$grade_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$grade_id) {
    http_response_code(404);
    exit('File not found.');
}

$stmt = $conn->prepare("SELECT grade_file, grade_file_blob, grade_file_mime FROM official_grades WHERE grade_id = ?");
$stmt->execute([$grade_id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row || !$row['grade_file_blob']) {
    http_response_code(404);
    exit('File not found.');
}

header('Content-Description: File Transfer');
header('Content-Type: ' . $row['grade_file_mime']);
header('Content-Disposition: inline; filename="' . basename($row['grade_file']) . '"');
header('Content-Length: ' . strlen($row['grade_file_blob']));
echo $row['grade_file_blob'];
exit;