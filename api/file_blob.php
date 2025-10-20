<?php
require_once "../config/db.php";

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$type = isset($_GET['type']) ? $_GET['type'] : '';

$allowed = [
    'grade_screenshot',
    'certificate_of_registration',
    'student_id_card',
    'formal_picture',
    'profile' // Add this for user profile images
];

if (!$id || !in_array($type, $allowed)) {
    http_response_code(400);
    exit('Invalid request');
}

if ($type === 'profile') {
    // Fetch from users table
    $stmt = $conn->prepare("SELECT profile_picture_blob, profile_picture_mime FROM users WHERE user_id=?");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row || !$row['profile_picture_blob']) {
        http_response_code(404);
        exit('Profile image not found');
    }

    header("Content-Type: " . ($row['profile_picture_mime'] ?: 'image/png'));
    echo $row['profile_picture_blob'];
    exit;
}

// For submission files
$col_blob = $type . '_blob';
$col_mime = $type . '_mime';

$stmt = $conn->prepare("SELECT $col_blob, $col_mime FROM submissions WHERE submission_id=?");
$stmt->execute([$id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row || !$row[$col_blob]) {
    http_response_code(404);
    exit('File not found');
}

header("Content-Type: " . ($row[$col_mime] ?: 'application/octet-stream'));
echo $row[$col_blob];
exit;