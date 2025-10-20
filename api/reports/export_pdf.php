<?php
require_once '../../config/db.php';
require_once '../../vendor/autoload.php';   // Composer autoloader brings in fpdf.php

// ─────────────────────────────────────────────
//  Use global class instead of namespaced one.
//  (Composer’s setasign/fpdf actually declares a global "FPDF" class.)
// ─────────────────────────────────────────────

$sem  = $_GET['semester_id']   ?? 'all';
$dept = $_GET['department_id'] ?? 'all';
$type = $_GET['type']          ?? 'achievers';

try {
    switch ($type) {
        case 'achievers':
            $title = 'Achievers Report';
            $sql = "SELECT u.full_name AS Name, c.course_name AS Course,
                           d.department_name AS Department, s.semester_name AS Semester,
                           a.gwa AS GWA, a.rank_overall AS Rank
                    FROM achievers a
                    JOIN users u ON a.student_id=u.user_id
                    LEFT JOIN courses c ON a.course_id=c.course_id
                    LEFT JOIN departments d ON a.department_id=d.department_id
                    LEFT JOIN semesters s ON a.semester_id=s.semester_id
                    WHERE (:sem='all' OR a.semester_id=:sem)
                      AND (:dept='all' OR a.department_id=:dept)
                    ORDER BY a.rank_overall ASC";
            break;
        case 'submissions':
            $title = 'Submissions Report';
            $sql = "SELECT u.full_name AS Name, c.course_name AS Course,
                           d.department_name AS Department, s.semester_name AS Semester,
                           sub.status AS Status, sub.remarks AS Remarks
                    FROM submissions sub
                    JOIN users u ON sub.student_id=u.user_id
                    LEFT JOIN courses c ON u.course_id=c.course_id
                    LEFT JOIN departments d ON u.department_id=d.department_id
                    LEFT JOIN semesters s ON sub.semester_id=s.semester_id
                    WHERE (:sem='all' OR sub.semester_id=:sem)
                      AND (:dept='all' OR u.department_id=:dept)";
            break;
        case 'students':
            $title = 'Students Report';
            $sql = "SELECT u.full_name AS Name, u.email AS Email,
                           c.course_name AS Course, d.department_name AS Department
                    FROM users u
                    LEFT JOIN courses c ON u.course_id=c.course_id
                    LEFT JOIN departments d ON u.department_id=d.department_id
                    WHERE u.role='student'
                      AND (:dept='all' OR u.department_id=:dept)";
            break;
        default:
            $title = 'Teachers Report';
            $sql = "SELECT u.full_name AS Name, u.email AS Email,
                           d.department_name AS Department
                    FROM users u
                    LEFT JOIN departments d ON u.department_id=d.department_id
                    WHERE u.role='teacher'
                      AND (:dept='all' OR u.department_id=:dept)";
            break;
    }

    $stmt = $conn->prepare($sql);
    $stmt->execute(['sem'=>$sem,'dept'=>$dept]);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ───────────  Build PDF  ───────────
    $pdf = new \FPDF(); // <‑‑ direct global call, no namespace
    $pdf->AddPage('L','A4');
    $pdf->SetFont('Arial','B',14);
    $pdf->Cell(0,10,'Pampanga State University',0,1,'C');
    $pdf->Cell(0,8,"LUMINA – $title",0,1,'C');
    $pdf->Ln(5);

    if (!$data) {
        $pdf->SetFont('Arial','',12);
        $pdf->Cell(0,10,'No data found.',0,1,'C');
        $pdf->Output('D', strtolower(str_replace(' ','_',$title)).'.pdf');
        exit;
    }

    $pdf->SetFont('Arial','B',10);
    foreach(array_keys($data[0]) as $col)
        $pdf->Cell(45,8,strtoupper($col),1,0,'C');
    $pdf->Ln();

    $pdf->SetFont('Arial','',9);
    foreach($data as $row){
        foreach($row as $val)
            $pdf->Cell(45,8,utf8_decode($val),1);
        $pdf->Ln();
    }

    $pdf->Ln(6);
    $pdf->SetFont('Arial','I',8);
    $pdf->Cell(0,6,'Generated '.date('Y-m-d H:i').' | LUMINA Admin',0,1,'R');

    $pdf->Output('D', strtolower(str_replace(' ','_',$title)).'.pdf');
    exit;

} catch (Exception $e) {
    http_response_code(400);
    echo "Error: ".$e->getMessage();
}