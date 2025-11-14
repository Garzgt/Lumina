<?php
require_once '../../config/db.php';
require_once '../../vendor/autoload.php';

// ═══════════════════════════════════════════════════════════════════
//  LUMINA - Professional PDF Report Generator
// ═══════════════════════════════════════════════════════════════════

$sem    = $_GET['semester_id']   ?? 'all';
$dept   = $_GET['department_id'] ?? 'all';
$course = $_GET['course_id']     ?? 'all';
$campus = $_GET['campus_id']     ?? 'all';
$type   = $_GET['type']          ?? 'achievers';

try {
    // ─────────────────────────────────────────────────────────────────
    // Build Query Based on Report Type
    // ─────────────────────────────────────────────────────────────────
    switch ($type) {
        case 'achievers':
            $title = 'Academic Achievers Report';
            $sql = "SELECT 
                        u.full_name AS Name,
                        c.course_name AS Course,
                        d.department_name AS Department,
                        s.semester_name AS Semester,
                        a.gwa AS GWA,
                        CONCAT(
                            COALESCE(a.rank_department, '-'), ' / ',
                            COALESCE(a.rank_overall, '-')
                        ) AS `Dept/Overall Rank`
                    FROM achievers a
                    JOIN users u ON a.student_id = u.user_id
                    LEFT JOIN courses c ON a.course_id = c.course_id
                    LEFT JOIN departments d ON a.department_id = d.department_id
                    LEFT JOIN semesters s ON a.semester_id = s.semester_id
                    WHERE (:sem = 'all' OR a.semester_id = :sem)
                      AND (:dept = 'all' OR a.department_id = :dept)
                      AND (:course = 'all' OR a.course_id = :course)
                    ORDER BY a.gwa ASC, a.rank_overall ASC";
            $colWidths = [55, 50, 50, 45, 25, 35]; // Total = 260
            break;

        case 'submissions':
            $title = 'Student Submissions Report';
            $sql = "SELECT 
                        u.full_name AS Name,
                        c.course_name AS Course,
                        d.department_name AS Department,
                        s.semester_name AS Semester,
                        sub.status AS Status,
                        COALESCE(sub.remarks, '-') AS Remarks
                    FROM submissions sub
                    JOIN users u ON sub.student_id = u.user_id
                    LEFT JOIN courses c ON u.course_id = c.course_id
                    LEFT JOIN departments d ON u.department_id = d.department_id
                    LEFT JOIN semesters s ON sub.semester_id = s.semester_id
                    WHERE (:sem = 'all' OR sub.semester_id = :sem)
                      AND (:dept = 'all' OR u.department_id = :dept)
                      AND (:course = 'all' OR u.course_id = :course)
                    ORDER BY sub.created_at DESC";
            $colWidths = [50, 45, 50, 40, 30, 45];
            break;

        case 'students':
            $title = 'Registered Students Report';
            $sql = "SELECT 
                        u.full_name AS Name,
                        u.email AS Email,
                        c.course_name AS Course,
                        d.department_name AS Department,
                        cam.campus_name AS Campus
                    FROM users u
                    LEFT JOIN courses c ON u.course_id = c.course_id
                    LEFT JOIN departments d ON u.department_id = d.department_id
                    LEFT JOIN campuses cam ON u.campus_id = cam.campus_id
                    WHERE u.role = 'student'
                      AND (:dept = 'all' OR u.department_id = :dept)
                      AND (:course = 'all' OR u.course_id = :course)
                      AND (:campus = 'all' OR u.campus_id = :campus)
                    ORDER BY u.full_name ASC";
            $colWidths = [55, 65, 50, 50, 40];
            break;

        default: // teachers
            $title = 'Faculty Members Report';
            $sql = "SELECT 
                        u.full_name AS Name,
                        u.email AS Email,
                        d.department_name AS Department,
                        cam.campus_name AS Campus
                    FROM users u
                    LEFT JOIN departments d ON u.department_id = d.department_id
                    LEFT JOIN campuses cam ON u.campus_id = cam.campus_id
                    WHERE u.role = 'teacher'
                      AND (:dept = 'all' OR u.department_id = :dept)
                      AND (:campus = 'all' OR u.campus_id = :campus)
                    ORDER BY u.full_name ASC";
            $colWidths = [70, 80, 60, 50];
            break;
    }

    $stmt = $conn->prepare($sql);
    $stmt->execute([
        'sem'    => $sem,
        'dept'   => $dept,
        'course' => $course ?? 'all',
        'campus' => $campus ?? 'all'
    ]);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ═══════════════════════════════════════════════════════════════════
    //  Custom PDF Class with Header/Footer
    // ═══════════════════════════════════════════════════════════════════
    class PDF extends FPDF {
        public $reportTitle = '';
        
        function Header() {
            // PSU Maroon color
            $this->SetDrawColor(165, 0, 0);
            $this->SetLineWidth(0.8);
            $this->Line(10, 10, 287, 10);
            
            // University Header
            $this->SetFont('Arial', 'B', 16);
            $this->SetTextColor(165, 0, 0);
            $this->Cell(0, 8, 'PAMPANGA STATE AGRICULTURAL UNIVERSITY', 0, 1, 'C');
            
            $this->SetFont('Arial', '', 10);
            $this->SetTextColor(80, 80, 80);
            $this->Cell(0, 5, 'LUMINA - Academic Achiever Recognition System', 0, 1, 'C');
            
            // Report Title
            $this->Ln(3);
            $this->SetFont('Arial', 'B', 14);
            $this->SetTextColor(0, 0, 0);
            $this->Cell(0, 7, strtoupper($this->reportTitle), 0, 1, 'C');
            
            // Bottom border
            $this->SetDrawColor(165, 0, 0);
            $this->SetLineWidth(0.3);
            $this->Line(10, $this->GetY() + 2, 287, $this->GetY() + 2);
            $this->Ln(5);
        }
        
        function Footer() {
            $this->SetY(-15);
            $this->SetDrawColor(165, 0, 0);
            $this->SetLineWidth(0.3);
            $this->Line(10, $this->GetY(), 287, $this->GetY());
            
            $this->Ln(2);
            $this->SetFont('Arial', 'I', 8);
            $this->SetTextColor(100, 100, 100);
            $this->Cell(0, 5, 'Generated: ' . date('F j, Y - g:i A') . ' | LUMINA Admin System', 0, 0, 'L');
            $this->Cell(0, 5, 'Page ' . $this->PageNo() . ' of {nb}', 0, 0, 'R');
        }
        
        function FancyTable($header, $data, $widths) {
            // Header with maroon background
            $this->SetFillColor(165, 0, 0);
            $this->SetTextColor(255, 255, 255);
            $this->SetDrawColor(165, 0, 0);
            $this->SetLineWidth(0.3);
            $this->SetFont('Arial', 'B', 10);
            
            for ($i = 0; $i < count($header); $i++) {
                $this->Cell($widths[$i], 8, $header[$i], 1, 0, 'C', true);
            }
            $this->Ln();
            
            // Data rows with alternating colors
            $this->SetFillColor(245, 245, 245);
            $this->SetTextColor(0, 0, 0);
            $this->SetFont('Arial', '', 9);
            
            $fill = false;
            foreach ($data as $row) {
                $rowValues = array_values($row);
                
                // Calculate row height based on content
                $nb = 0;
                for ($i = 0; $i < count($rowValues); $i++) {
                    $nb = max($nb, $this->NbLines($widths[$i], $rowValues[$i]));
                }
                $h = 6 * $nb;
                
                // Draw cells
                for ($i = 0; $i < count($rowValues); $i++) {
                    $w = $widths[$i];
                    $x = $this->GetX();
                    $y = $this->GetY();
                    
                    // Draw border
                    $this->Rect($x, $y, $w, $h);
                    
                    // Print text with MultiCell
                    $this->MultiCell($w, 6, utf8_decode($rowValues[$i] ?? '-'), 0, 'L', $fill);
                    
                    // Move to next column
                    $this->SetXY($x + $w, $y);
                }
                $this->Ln($h);
                $fill = !$fill;
            }
        }
        
        function NbLines($w, $txt) {
            $cw = &$this->CurrentFont['cw'];
            if ($w == 0) $w = $this->w - $this->rMargin - $this->x;
            $wmax = ($w - 2 * $this->cMargin) * 1000 / $this->FontSize;
            $s = str_replace("\r", '', $txt);
            $nb = strlen($s);
            if ($nb > 0 && $s[$nb - 1] == "\n") $nb--;
            $sep = -1;
            $i = 0;
            $j = 0;
            $l = 0;
            $nl = 1;
            while ($i < $nb) {
                $c = $s[$i];
                if ($c == "\n") {
                    $i++;
                    $sep = -1;
                    $j = $i;
                    $l = 0;
                    $nl++;
                    continue;
                }
                if ($c == ' ') $sep = $i;
                $l += $cw[$c];
                if ($l > $wmax) {
                    if ($sep == -1) {
                        if ($i == $j) $i++;
                    } else {
                        $i = $sep + 1;
                    }
                    $sep = -1;
                    $j = $i;
                    $l = 0;
                    $nl++;
                } else {
                    $i++;
                }
            }
            return $nl;
        }
    }

    // ═══════════════════════════════════════════════════════════════════
    //  Generate PDF
    // ═══════════════════════════════════════════════════════════════════
    $pdf = new PDF('L', 'mm', 'A4'); // Landscape
    $pdf->reportTitle = $title;
    $pdf->AliasNbPages();
    $pdf->SetAutoPageBreak(true, 20);
    $pdf->AddPage();

    if (!$data || count($data) === 0) {
        $pdf->SetFont('Arial', 'I', 12);
        $pdf->SetTextColor(150, 150, 150);
        $pdf->Cell(0, 20, 'No records found matching the selected filters.', 0, 1, 'C');
    } else {
        $headers = array_keys($data[0]);
        $pdf->FancyTable($headers, $data, $colWidths);
        
        // Summary footer
        $pdf->Ln(5);
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->SetTextColor(165, 0, 0);
        $pdf->Cell(0, 6, 'Total Records: ' . count($data), 0, 1, 'L');
    }

    // Output PDF
    $filename = strtolower(str_replace(' ', '_', $title)) . '_' . date('Ymd') . '.pdf';
    $pdf->Output('D', $filename);
    exit;

} catch (Exception $e) {
    http_response_code(500);
    die("Error generating PDF: " . $e->getMessage());
}