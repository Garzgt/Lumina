<?php
ini_set('display_errors',1);
error_reporting(E_ALL);
header('Content-Type: application/json');
session_start();

try {
    require_once __DIR__ . '/../config/db.php';

    $data  = json_decode(file_get_contents('php://input'), true);
    $email = $data['email'] ?? '';
    $code  = $data['code'] ?? '';

    if (!$email || !$code) {
        echo json_encode(['success'=>false,'message'=>'Missing email or code.']);
        exit;
    }

    // validate code still valid (10 min window)
    $stmt = $conn->prepare("
        SELECT * FROM email_verifications
        WHERE email = ? AND code = ? AND created_at > (NOW() - INTERVAL 10 MINUTE)
        ORDER BY id DESC LIMIT 1
    ");
    $stmt->execute([$email, $code]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        echo json_encode(['success'=>false,'message'=>'Invalid or expired code.']);
        exit;
    }

    // fetch pending registration details from session
    $pending = $_SESSION['pending_registration'] ?? null;
    if (!$pending || $pending['email'] !== $email) {
        echo json_encode(['success'=>false,'message'=>'Registration session expired. Please register again.']);
        exit;
    }

    // insert verified user now
    $ins = $conn->prepare("
        INSERT INTO users (full_name,email,password,role,campus_id,department_id,course_id,is_verified)
        VALUES (?,?,?,?,?,?,?,1)
    ");
    $ins->execute([
        $pending['full_name'], $pending['email'], $pending['password'],
        'student', $pending['campus_id'], $pending['dept_id'], $pending['course_id']
    ]);

    // mark verified
    $conn->prepare("DELETE FROM email_verifications WHERE email=?")->execute([$email]);
    unset($_SESSION['pending_registration']);

    echo json_encode(['success'=>true,'message'=>'Account verified successfully! You can now log in.']);
} catch (Exception $e) {
    echo json_encode(['success'=>false,'message'=>'Server error: '.$e->getMessage()]);
}