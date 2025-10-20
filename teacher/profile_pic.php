<?php
require_once '../config/db.php';
$user_id = $_GET['id'] ?? 0;
$stmt = $conn->prepare("SELECT profile_picture_blob, profile_picture_mime FROM users WHERE user_id=?");
$stmt->execute([$user_id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if ($row && $row['profile_picture_blob']) {
    header('Content-Type: ' . $row['profile_picture_mime']);
    header('Cache-Control: no-cache, must-revalidate');
    echo $row['profile_picture_blob'];
    exit;
}
header('Content-Type: image/png');
readfile('../admin/img/psu_logo.png');