<?php
session_start();
require_once "../../config/db.php";
header('Content-Type: application/json');

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

try {
    if ($_SESSION['role'] !== 'teacher') {
        throw new Exception('Unauthorized');
    }
    $user_id = $_SESSION['user_id'];

    // --- GET: Fetch a single grade upload for editing ---
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'get' && isset($_GET['id'])) {
        $stmt = $conn->prepare("SELECT grade_id, subject_name, section, semester_id FROM official_grades WHERE grade_id=? AND teacher_id=?");
        $stmt->execute([$_GET['id'], $user_id]);
        $grade = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($grade) {
            echo json_encode(['success'=>true, 'grade'=>$grade]);
        } else {
            echo json_encode(['success'=>false, 'message'=>'Not found']);
        }
        exit;
    }

    // --- POST: Update (edit/re-upload) ---
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
        $grade_id = $_POST['grade_id'] ?? '';
        $subject = trim($_POST['subject'] ?? '');
        $section = trim($_POST['section'] ?? '');
        $semester = $_POST['semester'] ?? '';

        if (!$grade_id || !$subject || !$section || !$semester) {
            throw new Exception('All fields are required.');
        }

        // Check ownership
        $stmt = $conn->prepare("SELECT * FROM official_grades WHERE grade_id=? AND teacher_id=?");
        $stmt->execute([$grade_id, $user_id]);
        $grade = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$grade) {
            throw new Exception('Not found or unauthorized');
        }

        // Handle file re-upload if present
        $fileName = $grade['grade_file'];
        $blob = $grade['grade_file_blob'];
        $mime = $grade['grade_file_mime'];
        if (isset($_FILES['grade_file']) && $_FILES['grade_file']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['grade_file'];
            $allowed = [
                'application/pdf',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'application/vnd.ms-excel'
            ];
            if (!in_array($file['type'], $allowed)) {
                throw new Exception('Invalid file type.');
            }
            if ($file['size'] > 5 * 1024 * 1024) {
                throw new Exception('File too large.');
            }
            $fileName = $file['name'];
            $blob = file_get_contents($file['tmp_name']);
            $mime = $file['type'];
        }

        $stmt = $conn->prepare("UPDATE official_grades SET subject_name=?, section=?, semester_id=?, grade_file=?, grade_file_blob=?, grade_file_mime=? WHERE grade_id=? AND teacher_id=?");
        $stmt->execute([$subject, $section, $semester, $fileName, $blob, $mime, $grade_id, $user_id]);
        echo json_encode(['success'=>true, 'message'=>'Grade upload updated!']);
        exit;
    }

    // --- POST: Delete ---
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
        $grade_id = $_POST['id'] ?? '';
        if (!$grade_id) throw new Exception('Missing ID.');
        $stmt = $conn->prepare("DELETE FROM official_grades WHERE grade_id=? AND teacher_id=?");
        $stmt->execute([$grade_id, $user_id]);
        echo json_encode(['success'=>true, 'message'=>'Grade upload deleted!']);
        exit;
    }

    // --- POST: New Upload (default) ---
    $semester_id = $_POST['semester'] ?? '';
    $subject_name = trim($_POST['subject'] ?? '');
    $section = trim($_POST['section'] ?? '');

    if (!$semester_id || !$subject_name || !$section || !isset($_FILES['grade_file'])) {
        throw new Exception('All fields are required.');
    }

    $file = $_FILES['grade_file'];
    $allowed = [
        'application/pdf',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-excel'
    ];
    if (!in_array($file['type'], $allowed)) {
        throw new Exception('Invalid file type.');
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        throw new Exception('File too large.');
    }

    // Get teacher's campus and department
    $stmt = $conn->prepare("SELECT campus_id, department_id FROM users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    $campus_id = $user['campus_id'] ?? null;
    $department_id = $user['department_id'] ?? null;

    // Read file as BLOB
    $blob = file_get_contents($file['tmp_name']);
    $mime = $file['type'];
    $filename = $file['name'];

    // Insert into DB (BLOB)
    $stmt = $conn->prepare("INSERT INTO official_grades 
      (teacher_id, semester_id, subject_name, section, department_id, campus_id, grade_file, grade_file_blob, grade_file_mime) 
      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $success = $stmt->execute([
        $user_id,
        $semester_id,
        $subject_name,
        $section,
        $department_id,
        $campus_id,
        $filename,
        $blob,
        $mime
    ]);

    if ($success) {
        echo json_encode(['success' => true, 'message' => 'Grade file uploaded and stored in database!']);
    } else {
        throw new Exception('Database insert failed.');
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}