<?php
/**
 * Generate Certificates for Achievers
 * This is the CORE certificate generation engine
 * Uses FPDF for PDF generation
 */

require_once '../../config/db.php';
require_once '../../vendor/autoload.php'; // If using Composer
// OR require_once '../../libs/fpdf/fpdf.php'; // If manual installation

session_start();

header('Content-Type: application/json');

// Verify admin authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$adminId = $_SESSION['user_id'];

try {
    // ═══════════════════════════════════════════
    // GET PARAMETERS
    // ═══════════════════════════════════════════
    
    $semesterId = isset($_POST['semester_id']) ? intval($_POST['semester_id']) : 0;
    $campusId = isset($_POST['campus_id']) ? intval($_POST['campus_id']) : 0;
    $departmentId = isset($_POST['department_id']) ? intval($_POST['department_id']) : 0;
    $newOnly = isset($_POST['new_only']) ? intval($_POST['new_only']) : 1;
    $includeTop25 = isset($_POST['include_top25']) ? intval($_POST['include_top25']) : 1;

    if ($semesterId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Please select a semester']);
        exit;
    }

    // ═══════════════════════════════════════════
    // BUILD QUERY TO GET ACHIEVERS
    // ═══════════════════════════════════════════
    
    $where = ['a.semester_id = :semester_id'];
    $params = [':semester_id' => $semesterId];

    if ($campusId > 0) {
        $where[] = 'a.campus_id = :campus_id';
        $params[':campus_id'] = $campusId;
    }

    if ($departmentId > 0) {
        $where[] = 'a.department_id = :department_id';
        $params[':department_id'] = $departmentId;
    }

    // Only get achievers without certificates if new_only is enabled
    if ($newOnly) {
        $where[] = 'NOT EXISTS (
            SELECT 1 FROM certificates c 
            WHERE c.achiever_id = a.achiever_id 
            AND c.is_revoked = 0
        )';
    }

    $whereClause = implode(' AND ', $where);

    $sql = "
        SELECT 
            a.achiever_id,
            a.student_id,
            a.semester_id,
            a.gwa,
            a.rank_department,
            a.rank_overall,
            a.campus_id,
            a.department_id,
            a.course_id,
            a.is_top25,
            u.full_name AS student_name,
            u.email AS student_email,
            s.semester_name,
            s.start_date,
            s.end_date,
            d.department_name,
            c.course_name,
            c.course_code,
            cam.campus_name
        FROM achievers a
        INNER JOIN users u ON a.student_id = u.user_id
        INNER JOIN semesters s ON a.semester_id = s.semester_id
        LEFT JOIN departments d ON a.department_id = d.department_id
        LEFT JOIN courses c ON a.course_id = c.course_id
        LEFT JOIN campuses cam ON a.campus_id = cam.campus_id
        WHERE $whereClause
        ORDER BY a.rank_overall ASC, a.rank_department ASC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $achievers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($achievers)) {
        echo json_encode([
            'success' => false,
            'message' => 'No achievers found matching criteria',
            'generated' => 0,
            'skipped' => 0
        ]);
        exit;
    }

    // ═══════════════════════════════════════════
    // PREPARE CERTIFICATE GENERATION
    // ═══════════════════════════════════════════
    
    $certificatesDir = '../../certificates/generated/';
    $semesterDir = $certificatesDir . $semesterId . '/';
    
    // Create directories if not exist
    if (!is_dir($certificatesDir)) {
        mkdir($certificatesDir, 0755, true);
    }
    if (!is_dir($semesterDir)) {
        mkdir($semesterDir, 0755, true);
    }

    $generatedCount = 0;
    $skippedCount = 0;
    $errors = [];

    // ═══════════════════════════════════════════
    // GENERATE CERTIFICATES
    // ═══════════════════════════════════════════
    
    foreach ($achievers as $achiever) {
        
        try {
            // Get campus template
            $templateStmt = $conn->prepare("
                SELECT * FROM certificate_templates 
                WHERE campus_id = :campus_id 
                AND is_active = 1 
                LIMIT 1
            ");
            $templateStmt->execute([':campus_id' => $achiever['campus_id']]);
            $template = $templateStmt->fetch(PDO::FETCH_ASSOC);

            if (!$template) {
                $errors[] = "No active template for campus: {$achiever['campus_name']}";
                $skippedCount++;
                continue;
            }

            // Generate unique verification code
            $verificationCode = generateVerificationCode($semesterId, $achiever['campus_id'], $achiever['achiever_id']);
            
            // Check if code already exists (extremely rare but safety check)
            $codeCheck = $conn->prepare("SELECT certificate_id FROM certificates WHERE verification_code = :code");
            $codeCheck->execute([':code' => $verificationCode]);
            if ($codeCheck->fetch()) {
                $verificationCode .= '-' . substr(md5(uniqid()), 0, 4); // Add random suffix
            }

            // Generate PDF
            $pdfFilename = 'cert_' . $achiever['student_id'] . '_sem' . $semesterId . '_' . time() . '.pdf';
            $pdfPath = $semesterDir . $pdfFilename;
            $relativePath = 'certificates/generated/' . $semesterId . '/' . $pdfFilename;

            $pdfGenerated = generateCertificatePDF(
                $pdfPath,
                $achiever,
                $template,
                $verificationCode
            );

            if (!$pdfGenerated) {
                $errors[] = "Failed to generate PDF for: {$achiever['student_name']}";
                $skippedCount++;
                continue;
            }

            // Save certificate record to database
            $insertStmt = $conn->prepare("
                INSERT INTO certificates (
                    achiever_id,
                    student_id,
                    semester_id,
                    verification_code,
                    certificate_path,
                    generated_at
                ) VALUES (
                    :achiever_id,
                    :student_id,
                    :semester_id,
                    :verification_code,
                    :certificate_path,
                    CURRENT_TIMESTAMP
                )
            ");

            $insertStmt->execute([
                ':achiever_id' => $achiever['achiever_id'],
                ':student_id' => $achiever['student_id'],
                ':semester_id' => $semesterId,
                ':verification_code' => $verificationCode,
                ':certificate_path' => $relativePath
            ]);

            $generatedCount++;

            // Optional: Send notification to student
            $notifStmt = $conn->prepare("
                INSERT INTO notifications (recipient_id, message, type, sent_at)
                VALUES (:recipient_id, :message, 'announcement', CURRENT_TIMESTAMP)
            ");
            $notifStmt->execute([
                ':recipient_id' => $achiever['student_id'],
                ':message' => 'Your Certificate of Recognition is ready for download!'
            ]);

        } catch (Exception $e) {
            error_log("Certificate generation error for achiever {$achiever['achiever_id']}: " . $e->getMessage());
            $errors[] = "Error for {$achiever['student_name']}: " . $e->getMessage();
            $skippedCount++;
        }
    }

    // ═══════════════════════════════════════════
    // LOG ACTIVITY
    // ═══════════════════════════════════════════
    
    $logStmt = $conn->prepare("
        INSERT INTO activity_logs (user_id, action_description) 
        VALUES (:user_id, :description)
    ");
    $logStmt->execute([
        ':user_id' => $adminId,
        ':description' => "Generated {$generatedCount} certificates for semester ID {$semesterId}"
    ]);

    // ═══════════════════════════════════════════
    // RETURN RESULT
    // ═══════════════════════════════════════════
    
// Build a more descriptive message
$message = "Successfully generated {$generatedCount} certificate(s)";
if ($skippedCount > 0) {
    $message .= " ({$skippedCount} skipped)";
}

$response = [
    'success' => true,
    'message' => $message,
    'generated' => $generatedCount,
    'skipped' => $skippedCount
];

// Only add errors if there are any
if (!empty($errors)) {
    $response['errors'] = $errors;
}

echo json_encode($response);
    

} catch (PDOException $e) {
    error_log("Certificate Generation Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred'
    ]);
}

// ═══════════════════════════════════════════════════════════
// HELPER FUNCTIONS
// ═══════════════════════════════════════════════════════════

/**
 * Generate unique verification code
 */
function generateVerificationCode($semesterId, $campusId, $achieverId) {
    $year = date('Y');
    $random = strtoupper(substr(md5(uniqid($achieverId, true)), 0, 6));
    return "LUMINA-{$year}-C{$campusId}-S{$semesterId}-{$random}";
}

/**
 * Generate Certificate PDF using FPDF
 */
/**
 * Generate Certificate PDF using FPDF with BLOB support
 */
function generateCertificatePDF($outputPath, $achiever, $template, $verificationCode) {
    
    try {
        // Create PDF instance (A4 landscape for certificate)
        $pdf = new FPDF('L', 'mm', 'A4');
        $pdf->AddPage();
        $pdf->SetAutoPageBreak(false);

        // ═══════════════════════════════════════════
        // BACKGROUND IMAGE FROM BLOB
        // ═══════════════════════════════════════════
        
        if (!empty($template['background_image_blob'])) {
            // Create temporary file from BLOB
            $tempBg = sys_get_temp_dir() . '/cert_bg_' . uniqid() . '.jpg';
            file_put_contents($tempBg, $template['background_image_blob']);
            
            if (file_exists($tempBg)) {
                $pdf->Image($tempBg, 0, 0, 297, 210); // Full A4 landscape
                unlink($tempBg); // Delete temp file
            }
        } else {
            // Default background color if no image
            $pdf->SetFillColor(255, 255, 255);
            $pdf->Rect(0, 0, 297, 210, 'F');
            
            // Add border
            $pdf->SetDrawColor(165, 0, 0); // Maroon
            $pdf->SetLineWidth(1);
            $pdf->Rect(10, 10, 277, 190);
        }

        // ═══════════════════════════════════════════
        // LOGOS FROM BLOB
        // ═══════════════════════════════════════════
        
        // PSU Main Logo (left) FROM BLOB
        if (!empty($template['psu_main_logo_blob'])) {
            $tempPsu = sys_get_temp_dir() . '/cert_psu_' . uniqid() . '.png';
            file_put_contents($tempPsu, $template['psu_main_logo_blob']);
            
            if (file_exists($tempPsu)) {
                $pdf->Image($tempPsu, 40, 20, 25, 25);
                unlink($tempPsu);
            }
        }

        // Campus Logo (right) FROM BLOB
        if (!empty($template['campus_logo_blob'])) {
            $tempCampus = sys_get_temp_dir() . '/cert_campus_' . uniqid() . '.png';
            file_put_contents($tempCampus, $template['campus_logo_blob']);
            
            if (file_exists($tempCampus)) {
                $pdf->Image($tempCampus, 232, 20, 25, 25);
                unlink($tempCampus);
            }
        }

        // ═══════════════════════════════════════════
        // HEADER - UNIVERSITY NAME
        // ═══════════════════════════════════════════
        
        $pdf->SetFont('Arial', 'B', 18);
        $pdf->SetTextColor(165, 0, 0); // Maroon
        $pdf->SetY(25);
        $pdf->Cell(0, 8, strtoupper($template['university_name']), 0, 1, 'C');

        // Campus name
        $pdf->SetFont('Arial', 'B', 14);
        $pdf->SetTextColor(80, 80, 80);
        $pdf->Cell(0, 7, strtoupper($template['campus_display_name']), 0, 1, 'C');

        // ═══════════════════════════════════════════
        // CERTIFICATE TITLE
        // ═══════════════════════════════════════════
        
        $pdf->SetY(55);
        $pdf->SetFont('Arial', 'B', 24);
        $pdf->SetTextColor(165, 0, 0);
        $pdf->Cell(0, 12, strtoupper($template['certificate_title']), 0, 1, 'C');

        // ═══════════════════════════════════════════
        // RECOGNITION INTRO TEXT
        // ═══════════════════════════════════════════
        
        $pdf->SetY(75);
        $pdf->SetFont('Arial', 'I', 12);
        $pdf->SetTextColor(60, 60, 60);
        $pdf->Cell(0, 8, $template['recognition_intro'], 0, 1, 'C');

        // ═══════════════════════════════════════════
        // STUDENT NAME (HIGHLIGHTED)
        // ═══════════════════════════════════════════
        
        $pdf->SetY(88);
        $pdf->SetFont('Arial', 'B', 22);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Cell(0, 10, strtoupper($achiever['student_name']), 0, 1, 'C');

        // Underline
        $pdf->SetDrawColor(165, 0, 0);
        $pdf->SetLineWidth(0.5);
        $nameWidth = $pdf->GetStringWidth(strtoupper($achiever['student_name']));
        $pdf->Line((297 - $nameWidth) / 2, 100, (297 + $nameWidth) / 2, 100);

        // ═══════════════════════════════════════════
        // ACHIEVEMENT DETAILS
        // ═══════════════════════════════════════════
        
        $pdf->SetY(107);
        $pdf->SetFont('Arial', '', 11);
        $pdf->SetTextColor(50, 50, 50);
        
        $achievementText = "for being recognized as an Academic Achiever\n";
        $achievementText .= "with a General Weighted Average of {$achiever['gwa']}\n";
        
        // Department rank
        if ($achiever['rank_department']) {
            $achievementText .= "Ranked #{$achiever['rank_department']} in {$achiever['department_name']}\n";
        }
        
        // Overall rank (Top 25)
        if ($achiever['is_top25'] && $achiever['rank_overall']) {
            $achievementText .= "Overall Campus Rank: #{$achiever['rank_overall']} (Top 25)\n";
        }
        
        $achievementText .= "\n{$achiever['semester_name']}";
        
        $pdf->MultiCell(0, 6, $achievementText, 0, 'C');

        // ═══════════════════════════════════════════
        // SIGNATURE SECTION
        // ═══════════════════════════════════════════
        
        $pdf->SetY(155);
        
        // Campus Head Signature
        if (!empty($template['campus_head_name'])) {
            $pdf->SetFont('Arial', 'B', 12);
            $pdf->SetTextColor(0, 0, 0);
            $pdf->Cell(0, 6, strtoupper($template['campus_head_name']), 0, 1, 'C');
            
            $pdf->SetFont('Arial', '', 10);
            $pdf->SetTextColor(80, 80, 80);
            $pdf->Cell(0, 5, $template['campus_head_title'], 0, 1, 'C');
            
            // Signature line
            $pdf->SetY(150);
            $pdf->SetDrawColor(100, 100, 100);
            $pdf->SetLineWidth(0.3);
            $pdf->Line(120, 153, 177, 153);
        }

        // ═══════════════════════════════════════════
        // FOOTER - DATE AND LOCATION
        // ═══════════════════════════════════════════
        
        $pdf->SetY(175);
        $pdf->SetFont('Arial', 'I', 9);
        $pdf->SetTextColor(100, 100, 100);
        
        $issueDate = date('F d, Y');
        $footerText = "Issued on {$issueDate}";
        
        if (!empty($template['issuance_location'])) {
            $footerText .= " at {$template['issuance_location']}";
        }
        
        $pdf->Cell(0, 5, $footerText, 0, 1, 'C');

        // ═══════════════════════════════════════════
        // VERIFICATION CODE
        // ═══════════════════════════════════════════
        
        $pdf->SetY(188);
        $pdf->SetFont('Courier', 'B', 8);
        $pdf->SetTextColor(120, 120, 120);
        $pdf->Cell(0, 4, "Verification Code: {$verificationCode}", 0, 1, 'C');
        
        $pdf->SetFont('Arial', '', 7);
        $pdf->Cell(0, 3, "Verify authenticity at: lumina.psu.edu.ph/verify", 0, 1, 'C');

        // ═══════════════════════════════════════════
        // DECORATIVE ELEMENTS (Optional)
        // ═══════════════════════════════════════════
        
        // Top left corner decoration
        $pdf->SetDrawColor(165, 0, 0);
        $pdf->SetLineWidth(0.8);
        $pdf->Line(15, 15, 30, 15);
        $pdf->Line(15, 15, 15, 30);
        
        // Top right corner
        $pdf->Line(267, 15, 282, 15);
        $pdf->Line(282, 15, 282, 30);
        
        // Bottom left corner
        $pdf->Line(15, 195, 30, 195);
        $pdf->Line(15, 180, 15, 195);
        
        // Bottom right corner
        $pdf->Line(267, 195, 282, 195);
        $pdf->Line(282, 180, 282, 195);

        // ═══════════════════════════════════════════
        // OUTPUT PDF
        // ═══════════════════════════════════════════
        
        $pdf->Output('F', $outputPath);
        
        return file_exists($outputPath);

    } catch (Exception $e) {
        error_log("PDF Generation Error: " . $e->getMessage());
        return false;
    }
}
?>