<?php
require_once "config/db.php";
require_once "vendor/autoload.php"; // Adjust path if needed

use PhpOffice\PhpSpreadsheet\IOFactory;

$grade_id = isset($_GET['grade_id']) ? intval($_GET['grade_id']) : 0;

if (!$grade_id) {
    exit('Missing grade_id');
}

// Fetch the BLOB
$stmt = $conn->prepare("SELECT grade_file_blob FROM official_grades WHERE grade_id = ?");
$stmt->execute([$grade_id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row || !$row['grade_file_blob']) {
    exit('No file found.');
}

// Save BLOB to temp file
$tmpfname = tempnam(sys_get_temp_dir(), "excel");
file_put_contents($tmpfname, $row['grade_file_blob']);

try {
    $spreadsheet = IOFactory::load($tmpfname);
    $worksheet = $spreadsheet->getActiveSheet();

    echo "<table border='1' cellpadding='4'>";
    foreach ($worksheet->getRowIterator() as $row) {
        echo "<tr>";
        $cellIterator = $row->getCellIterator();
        $cellIterator->setIterateOnlyExistingCells(false);
        foreach ($cellIterator as $cell) {
            echo "<td>" . htmlspecialchars($cell->getValue()) . "</td>";
        }
        echo "</tr>";
    }
    echo "</table>";

    unlink($tmpfname);
} catch (Exception $e) {
    unlink($tmpfname);
    exit('Error reading file: ' . $e->getMessage());
}