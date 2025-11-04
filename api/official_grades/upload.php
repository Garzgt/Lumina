<?php
session_start();
require_once "../../config/db.php";

header('Content-Type: application/json');

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

$teacher_id = $_SESSION['user_id'];

// ========== GET SINGLE GRADE RECORD FOR EDITING ==========
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'get') {
    if (!isset($_GET['id'])) {
        echo json_encode(['success' => false, 'message' => 'Grade ID is required.']);
        exit;
    }

    $grade_id = (int)$_GET['id'];

    try {
        $stmt = $conn->prepare("
            SELECT grade_id, teacher_id, semester_id, subject_name, course_code, section, 
                   department_id, campus_id, course_id, grade_file
            FROM official_grades 
            WHERE grade_id = ? AND teacher_id = ?
        ");
        $stmt->execute([$grade_id, $teacher_id]);
        $grade = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($grade) {
            echo json_encode(['success' => true, 'grade' => $grade]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Grade record not found.']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}

// ========== UPLOAD NEW GRADE FILE ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['action'])) {
    // Validate required fields
    if (empty($_POST['semester']) || empty($_POST['subject']) || empty($_POST['course_code']) || 
        empty($_POST['department']) || empty($_POST['course']) || empty($_POST['section'])) {
        echo json_encode(['success' => false, 'message' => 'All fields are required.']);
        exit;
    }

    $semester_id = (int)$_POST['semester'];
    $subject_name = trim($_POST['subject']);
    $course_code = trim($_POST['course_code']);
    $department_id = (int)$_POST['department'];
    $course_id = (int)$_POST['course'];
    $section = trim($_POST['section']);

    // Validate file upload
    if (!isset($_FILES['grade_file']) || $_FILES['grade_file']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'message' => 'Please upload a valid grade file.']);
        exit;
    }

    $file = $_FILES['grade_file'];
    $allowed_extensions = ['xlsx', 'xls', 'pdf'];
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($file_extension, $allowed_extensions)) {
        echo json_encode(['success' => false, 'message' => 'Invalid file type. Only XLSX, XLS, and PDF are allowed.']);
        exit;
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        echo json_encode(['success' => false, 'message' => 'File size exceeds 5MB limit.']);
        exit;
    }

    // Get teacher's campus_id
    $teacherStmt = $conn->prepare("SELECT campus_id FROM users WHERE user_id = ?");
    $teacherStmt->execute([$teacher_id]);
    $teacher = $teacherStmt->fetch(PDO::FETCH_ASSOC);
    $campus_id = $teacher['campus_id'];

    // Read file as BLOB
    $file_blob = file_get_contents($file['tmp_name']);
    $file_mime = $file['type'];
    $file_name = $file['name'];

    try {
        $stmt = $conn->prepare("
            INSERT INTO official_grades 
            (teacher_id, semester_id, subject_name, course_code, section, department_id, campus_id, course_id, grade_file, grade_file_blob, grade_file_mime, uploaded_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([
            $teacher_id, 
            $semester_id, 
            $subject_name, 
            $course_code, 
            $section, 
            $department_id, 
            $campus_id, 
            $course_id, 
            $file_name, 
            $file_blob, 
            $file_mime
        ]);

        // Log activity
        $log_stmt = $conn->prepare("
            INSERT INTO activity_logs (user_id, action_description, timestamp) 
            VALUES (?, ?, NOW())
        ");
        $log_stmt->execute([$teacher_id, "Uploaded grade file for $subject_name ($section)"]);

        echo json_encode(['success' => true, 'message' => 'Grade file uploaded successfully!']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Upload failed: ' . $e->getMessage()]);
    }
    exit;
}

// ========== UPDATE GRADE RECORD ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    if (empty($_POST['grade_id']) || empty($_POST['semester']) || empty($_POST['subject']) || 
        empty($_POST['course_code']) || empty($_POST['department']) || empty($_POST['course']) || empty($_POST['section'])) {
        echo json_encode(['success' => false, 'message' => 'All fields are required.']);
        exit;
    }

    $grade_id = (int)$_POST['grade_id'];
    $semester_id = (int)$_POST['semester'];
    $subject_name = trim($_POST['subject']);
    $course_code = trim($_POST['course_code']);
    $department_id = (int)$_POST['department'];
    $course_id = (int)$_POST['course'];
    $section = trim($_POST['section']);

    // Check if new file is uploaded
    $update_file = false;
    $file_blob = null;
    $file_mime = null;
    $file_name = null;

    if (isset($_FILES['grade_file']) && $_FILES['grade_file']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['grade_file'];
        $allowed_extensions = ['xlsx', 'xls', 'pdf'];
        $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($file_extension, $allowed_extensions)) {
            echo json_encode(['success' => false, 'message' => 'Invalid file type. Only XLSX, XLS, and PDF are allowed.']);
            exit;
        }

        if ($file['size'] > 5 * 1024 * 1024) {
            echo json_encode(['success' => false, 'message' => 'File size exceeds 5MB limit.']);
            exit;
        }

        $file_blob = file_get_contents($file['tmp_name']);
        $file_mime = $file['type'];
        $file_name = $file['name'];
        $update_file = true;
    }

    try {
        if ($update_file) {
            $stmt = $conn->prepare("
                UPDATE official_grades 
                SET semester_id = ?, subject_name = ?, course_code = ?, section = ?, 
                    department_id = ?, course_id = ?, grade_file = ?, grade_file_blob = ?, grade_file_mime = ?
                WHERE grade_id = ? AND teacher_id = ?
            ");
            $stmt->execute([
                $semester_id, 
                $subject_name, 
                $course_code, 
                $section, 
                $department_id, 
                $course_id, 
                $file_name, 
                $file_blob, 
                $file_mime, 
                $grade_id, 
                $teacher_id
            ]);
        } else {
            $stmt = $conn->prepare("
                UPDATE official_grades 
                SET semester_id = ?, subject_name = ?, course_code = ?, section = ?, 
                    department_id = ?, course_id = ?
                WHERE grade_id = ? AND teacher_id = ?
            ");
            $stmt->execute([
                $semester_id, 
                $subject_name, 
                $course_code, 
                $section, 
                $department_id, 
                $course_id, 
                $grade_id, 
                $teacher_id
            ]);
        }

        // Log activity
        $log_stmt = $conn->prepare("
            INSERT INTO activity_logs (user_id, action_description, timestamp) 
            VALUES (?, ?, NOW())
        ");
        $log_stmt->execute([$teacher_id, "Updated grade file for $subject_name ($section)"]);

        echo json_encode(['success' => true, 'message' => 'Grade record updated successfully!']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Update failed: ' . $e->getMessage()]);
    }
    exit;
}

// ========== DELETE GRADE RECORD ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    if (empty($_POST['id'])) {
        echo json_encode(['success' => false, 'message' => 'Grade ID is required.']);
        exit;
    }

    $grade_id = (int)$_POST['id'];

    try {
        // Get subject name for logging
        $getStmt = $conn->prepare("SELECT subject_name, section FROM official_grades WHERE grade_id = ? AND teacher_id = ?");
        $getStmt->execute([$grade_id, $teacher_id]);
        $grade = $getStmt->fetch(PDO::FETCH_ASSOC);

        if (!$grade) {
            echo json_encode(['success' => false, 'message' => 'Grade record not found or unauthorized.']);
            exit;
        }

        $stmt = $conn->prepare("DELETE FROM official_grades WHERE grade_id = ? AND teacher_id = ?");
        $stmt->execute([$grade_id, $teacher_id]);

        // Log activity
        $log_stmt = $conn->prepare("
            INSERT INTO activity_logs (user_id, action_description, timestamp) 
            VALUES (?, ?, NOW())
        ");
        $log_stmt->execute([$teacher_id, "Deleted grade file for {$grade['subject_name']} ({$grade['section']})"]);

        echo json_encode(['success' => true, 'message' => 'Grade record deleted successfully!']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Delete failed: ' . $e->getMessage()]);
    }
    exit;
}

// Invalid request
echo json_encode(['success' => false, 'message' => 'Invalid request.']);
?>