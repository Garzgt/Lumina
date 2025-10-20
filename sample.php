<?php
require_once "vendor/autoload.php";
use PhpOffice\PhpSpreadsheet\IOFactory;

$spreadsheet = IOFactory::load('grades_MOBDEV_223_B.xlsx'); // adjust path if needed
$worksheet = $spreadsheet->getActiveSheet();

for ($rowNum = 1; $rowNum <= 20; $rowNum++) {
    $b = $worksheet->getCell('B' . $rowNum)->getValue();
    $c = $worksheet->getCell('C' . $rowNum)->getValue();
    $d = $worksheet->getCell('D' . $rowNum)->getValue();
    $e = $worksheet->getCell('E' . $rowNum)->getValue();
    echo "Row $rowNum: B='$b', C='$c', D='$d', E='$e'<br>";
}