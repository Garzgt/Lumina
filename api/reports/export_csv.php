<?php
require_once '../../config/db.php';

$sem = $_GET['semester_id'] ?? 'all';
$dept = $_GET['department_id'] ?? 'all';
$type = $_GET['type'] ?? 'achievers';

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="'.$type.'_report.csv"');

$out=fopen('php://output','w');

switch($type){
  case 'achievers':
    $sql = "SELECT u.full_name AS Name, c.course_name AS Course, d.department_name AS Department,
                   s.semester_name AS Semester, a.gwa AS GWA, a.rank_overall AS Rank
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
    $sql = "SELECT u.full_name AS Name, c.course_name AS Course, d.department_name AS Department,
                   s.semester_name AS Semester, sub.status AS Status, sub.remarks AS Remarks
            FROM submissions sub
            JOIN users u ON sub.student_id=u.user_id
            LEFT JOIN courses c ON u.course_id=c.course_id
            LEFT JOIN departments d ON u.department_id=d.department_id
            LEFT JOIN semesters s ON sub.semester_id=s.semester_id
            WHERE (:sem='all' OR sub.semester_id=:sem)
              AND (:dept='all' OR u.department_id=:dept)";
    break;
  case 'students':
    $sql = "SELECT u.full_name AS Name, u.email AS Email, c.course_name AS Course, d.department_name AS Department
            FROM users u
            LEFT JOIN courses c ON u.course_id=c.course_id
            LEFT JOIN departments d ON u.department_id=d.department_id
            WHERE u.role='student' AND (:dept='all' OR u.department_id=:dept)";
    break;
  default:
    $sql = "SELECT u.full_name AS Name, u.email AS Email, d.department_name AS Department
            FROM users u
            LEFT JOIN departments d ON u.department_id=d.department_id
            WHERE u.role='teacher' AND (:dept='all' OR u.department_id=:dept)";
}

$stmt=$conn->prepare($sql);
$stmt->execute(['sem'=>$sem,'dept'=>$dept]);
$data=$stmt->fetchAll(PDO::FETCH_ASSOC);

if ($data){
  fputcsv($out,array_keys($data[0]));
  foreach($data as $row){ fputcsv($out,$row); }
}else{
  fputcsv($out,['No data']);
}
fclose($out);
exit;