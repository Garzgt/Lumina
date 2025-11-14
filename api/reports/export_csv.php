<?php
require_once '../../config/db.php';

// ═══════════════════════════════════════════════════════════════════
//  LUMINA - Professional CSV Report Export
// ═══════════════════════════════════════════════════════════════════

$sem    = $_GET['semester_id']   ?? 'all';
$dept   = $_GET['department_id'] ?? 'all';
$course = $_GET['course_id']     ?? 'all';
$campus = $_GET['campus_id']     ?? 'all';
$type   = $_GET['type']          ?? 'achievers';

// UTF-8 BOM for Excel compatibility
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="LUMINA_' . strtoupper($type) . '_Report_' . date('Ymd_His') . '.csv"');

$out = fopen('php://output', 'w');
fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM

try {
    // ─────────────────────────────────────────────────────────────────
    // Build Query
    // ─────────────────────────────────────────────────────────────────
    switch ($type) {
        case 'achievers':
            $reportName = 'Academic Achievers Report';
            $sql = "SELECT 
                        u.full_name AS 'Student Name',
                        c.course_name AS 'Course',
                        d.department_name AS 'Department',
                        s.semester_name AS 'Semester',
                        a.gwa AS 'GWA',
                        a.rank_department AS 'Dept Rank',
                        a.rank_overall AS 'Overall Rank'
                    FROM achievers a
                    JOIN users u ON a.student_id = u.user_id
                    LEFT JOIN courses c ON a.course_id = c.course_id
                    LEFT JOIN departments d ON a.department_id = d.department_id
                    LEFT JOIN semesters s ON a.semester_id = s.semester_id
                    WHERE (:sem = 'all' OR a.semester_id = :sem)
                      AND (:dept = 'all' OR a.department_id = :dept)
                      AND (:course = 'all' OR a.course_id = :course)
                    ORDER BY a.gwa ASC, a.rank_overall ASC";
            break;

        case 'submissions':
            $reportName = 'Student Submissions Report';
            $sql = "SELECT 
                        u.full_name AS 'Student Name',
                        c.course_name AS 'Course',
                        d.department_name AS 'Department',
                        s.semester_name AS 'Semester',
                        sub.status AS 'Status',
                        DATE_FORMAT(sub.created_at, '%Y-%m-%d %H:%i') AS 'Submitted At',
                        COALESCE(sub.remarks, '-') AS 'Remarks'
                    FROM submissions sub
                    JOIN users u ON sub.student_id = u.user_id
                    LEFT JOIN courses c ON u.course_id = c.course_id
                    LEFT JOIN departments d ON u.department_id = d.department_id
                    LEFT JOIN semesters s ON sub.semester_id = s.semester_id
                    WHERE (:sem = 'all' OR sub.semester_id = :sem)
                      AND (:dept = 'all' OR u.department_id = :dept)
                      AND (:course = 'all' OR u.course_id = :course)
                    ORDER BY sub.created_at DESC";
            break;

        case 'students':
            $reportName = 'Registered Students Report';
            $sql = "SELECT 
                        u.full_name AS 'Full Name',
                        u.email AS 'Email Address',
                        c.course_name AS 'Course',
                        d.department_name AS 'Department',
                        cam.campus_name AS 'Campus',
                        IF(u.is_verified = 1, 'Verified', 'Pending') AS 'Status'
                    FROM users u
                    LEFT JOIN courses c ON u.course_id = c.course_id
                    LEFT JOIN departments d ON u.department_id = d.department_id
                    LEFT JOIN campuses cam ON u.campus_id = cam.campus_id
                    WHERE u.role = 'student'
                      AND (:dept = 'all' OR u.department_id = :dept)
                      AND (:course = 'all' OR u.course_id = :course)
                      AND (:campus = 'all' OR u.campus_id = :campus)
                    ORDER BY u.full_name ASC";
            break;

        default: // teachers
            $reportName = 'Faculty Members Report';
            $sql = "SELECT 
                        u.full_name AS 'Full Name',
                        u.email AS 'Email Address',
                        d.department_name AS 'Department',
                        cam.campus_name AS 'Campus',
                        IF(u.is_verified = 1, 'Verified', 'Pending') AS 'Status'
                    FROM users u
                    LEFT JOIN departments d ON u.department_id = d.department_id
                    LEFT JOIN campuses cam ON u.campus_id = cam.campus_id
                    WHERE u.role = 'teacher'
                      AND (:dept = 'all' OR u.department_id = :dept)
                      AND (:campus = 'all' OR u.campus_id = :campus)
                    ORDER BY u.full_name ASC";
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

    // ─────────────────────────────────────────────────────────────────
    // Write CSV Header Metadata
    // ─────────────────────────────────────────────────────────────────
    fputcsv($out, ['PAMPANGA STATE AGRICULTURAL UNIVERSITY']);
    fputcsv($out, ['LUMINA - Academic Achiever Recognition System']);
    fputcsv($out, [$reportName]);
    fputcsv($out, ['Generated: ' . date('F j, Y - g:i A')]);
    fputcsv($out, []); // blank line

    // ─────────────────────────────────────────────────────────────────
    // Write Data
    // ─────────────────────────────────────────────────────────────────
    if ($data && count($data) > 0) {
        // Column headers
        fputcsv($out, array_keys($data[0]));
        
        // Data rows
        foreach ($data as $row) {
            fputcsv($out, $row);
        }
        
        // Summary
        fputcsv($out, []);
        fputcsv($out, ['Total Records:', count($data)]);
    } else {
        fputcsv($out, ['No records found']);
    }

    fclose($out);
    exit;

} catch (Exception $e) {
    fclose($out);
    http_response_code(500);
    die("Error: " . $e->getMessage());
}