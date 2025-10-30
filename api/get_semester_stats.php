<?php
require_once "../config/db.php";
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$semesterId = $_GET['semester_id'] ?? null;

if (!$semesterId) {
    echo json_encode(['success' => false, 'message' => 'Semester ID required']);
    exit;
}

try {
    // Get verified achievers count for this semester
    $verifiedCount = $conn->prepare("
        SELECT COUNT(DISTINCT student_id) 
        FROM submissions 
        WHERE semester_id = ? AND status = 'approved'
    ");
    $verifiedCount->execute([$semesterId]);
    $verified = $verifiedCount->fetchColumn();

    // Get department count (with achievers in this semester)
    $deptCount = $conn->prepare("
        SELECT COUNT(DISTINCT department_id) 
        FROM achievers 
        WHERE semester_id = ?
    ");
    $deptCount->execute([$semesterId]);
    $depts = $deptCount->fetchColumn();

    // Get top 25 count for this semester
    $top25Count = $conn->prepare("
        SELECT COUNT(*) 
        FROM achievers 
        WHERE semester_id = ? AND is_top25 = 1
    ");
    $top25Count->execute([$semesterId]);
    $top25 = $top25Count->fetchColumn();

    // Check if rankings exist for this semester
    $hasRankings = $conn->prepare("
        SELECT COUNT(*) 
        FROM achievers 
        WHERE semester_id = ?
    ");
    $hasRankings->execute([$semesterId]);
    $rankingsExist = $hasRankings->fetchColumn() > 0;

    echo json_encode([
        'success' => true,
        'verified_count' => (int)$verified,
        'dept_count' => (int)$depts,
        'top25_count' => (int)$top25,
        'has_rankings' => $rankingsExist
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>