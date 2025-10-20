<?php
require_once "../config/db.php";
require_once "../vendor/autoload.php";
use PhpOffice\PhpSpreadsheet\IOFactory;

header('Content-Type: application/json');

$grade_id = isset($_GET['grade_id']) ? intval($_GET['grade_id']) : 0;
$student_no = isset($_GET['student_no']) ? trim($_GET['student_no']) : '';
$student_grade = isset($_GET['student_grade']) ? trim($_GET['student_grade']) : '';

if (!$grade_id || !$student_no || $student_grade === '') {
    echo json_encode(['success' => false, 'message' => 'Missing parameters.']);
    exit;
}

$stmt = $conn->prepare("SELECT grade_file_blob FROM official_grades WHERE grade_id = ?");
$stmt->execute([$grade_id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row || !$row['grade_file_blob']) {
    echo json_encode(['success' => false, 'message' => 'No file found.']);
    exit;
}

$tmpfname = tempnam(sys_get_temp_dir(), "excel");
file_put_contents($tmpfname, $row['grade_file_blob']);

try {
    $spreadsheet = IOFactory::load($tmpfname);
    $worksheet = $spreadsheet->getActiveSheet();

    // Debug: Print first 20 rows, columns B–E
    for ($rowNum = 1; $rowNum <= 20; $rowNum++) {
        $b = $worksheet->getCell('B' . $rowNum)->getValue();
        $c = $worksheet->getCell('C' . $rowNum)->getValue();
        $d = $worksheet->getCell('D' . $rowNum)->getValue();
        $e = $worksheet->getCell('E' . $rowNum)->getValue();
        error_log("Row $rowNum: B='$b', C='$c', D='$d', E='$e'");
    }

    $found = false;
    $official_grade = null;

    $highestRow = $worksheet->getHighestRow();
    for ($rowNum = 9; $rowNum <= $highestRow; $rowNum++) {
        $studentNoCell = $worksheet->getCell('B' . $rowNum)->getValue();
        $studentNoCell = trim((string)$studentNoCell);

        error_log("Row $rowNum: StudentNo = '$studentNoCell', Looking for '$student_no'");

        if ($studentNoCell == $student_no) {
            $official_grade = $worksheet->getCell('E' . $rowNum)->getValue();
            $found = true;
            break;
        }
    }
    unlink($tmpfname);

    if ($found) {
        $is_match = (trim($official_grade) == trim($student_grade));
        echo json_encode([
            'success' => true,
            'official_grade' => $official_grade,
            'is_match' => $is_match
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Student not found in file.']);
    }
} catch (Exception $e) {
    unlink($tmpfname);
    echo json_encode(['success' => false, 'message' => 'Error reading file: ' . $e->getMessage()]);
}