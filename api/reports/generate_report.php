<?php
require_once '../../config/db.php';
header('Content-Type: application/json');

$sem     = $_POST['semester_id']   ?? 'all';
$campus  = $_POST['campus_id']     ?? 'all';
$dept    = $_POST['department_id'] ?? 'all';
$course  = $_POST['course_id']     ?? 'all';
$type    = $_POST['type']          ?? 'achievers';

try {
  switch($type){

    // --------------------------------------------------------
    // ACHIEVERS REPORT
    // --------------------------------------------------------
    case 'achievers':
      $sql = "SELECT 
                u.full_name AS name,
                c.course_name AS course,
                d.department_name AS department,
                s.semester_name AS semester,
                a.gwa,
                a.rank_overall AS rank
              FROM achievers a
              JOIN users u        ON a.student_id  = u.user_id
              LEFT JOIN courses c ON a.course_id   = c.course_id
              LEFT JOIN departments d ON a.department_id = d.department_id
              LEFT JOIN semesters s   ON a.semester_id   = s.semester_id
              WHERE (:sem    = 'all' OR a.semester_id   = :sem)
                AND (:campus = 'all' OR a.campus_id     = :campus)
                AND (:dept   = 'all' OR a.department_id = :dept)
                AND (:course = 'all' OR a.course_id     = :course)
              ORDER BY a.rank_overall ASC";
      break;

    // --------------------------------------------------------
    // SUBMISSIONS REPORT
    // --------------------------------------------------------
    case 'submissions':
      $sql = "SELECT 
                u.full_name AS name,
                c.course_name AS course,
                d.department_name AS department,
                s.semester_name AS semester,
                sub.status,
                sub.remarks
              FROM submissions sub
              JOIN users u        ON sub.student_id = u.user_id
              LEFT JOIN courses c ON u.course_id    = c.course_id
              LEFT JOIN departments d ON u.department_id = d.department_id
              LEFT JOIN semesters s   ON sub.semester_id  = s.semester_id
              WHERE (:sem    = 'all' OR sub.semester_id  = :sem)
                AND (:campus = 'all' OR u.campus_id      = :campus)
                AND (:dept   = 'all' OR u.department_id  = :dept)
                AND (:course = 'all' OR u.course_id      = :course)";
      break;

    // --------------------------------------------------------
    // STUDENTS REPORT
    // --------------------------------------------------------
    case 'students':
      $sql = "SELECT 
                u.full_name AS name,
                c.course_name AS course,
                d.department_name AS department,
                u.email AS email
              FROM users u
              LEFT JOIN courses c     ON u.course_id     = c.course_id
              LEFT JOIN departments d ON u.department_id = d.department_id
              WHERE u.role = 'student'
                AND (:campus = 'all' OR u.campus_id     = :campus)
                AND (:dept   = 'all' OR u.department_id = :dept)
                AND (:course = 'all' OR u.course_id     = :course)
              ORDER BY u.full_name ASC";
      break;

    // --------------------------------------------------------
    // TEACHERS REPORT
    // --------------------------------------------------------
    case 'teachers':
      $sql = "SELECT 
                u.full_name AS name,
                d.department_name AS department,
                u.email AS email
              FROM users u
              LEFT JOIN departments d ON u.department_id = d.department_id
              WHERE u.role = 'teacher'
                AND (:campus = 'all' OR u.campus_id     = :campus)
                AND (:dept   = 'all' OR u.department_id = :dept)
              ORDER BY u.full_name ASC";
      break;
  }

  // ----------------------------------------------------------
  $stmt = $conn->prepare($sql);
  $stmt->execute([
    'sem'    => $sem,
    'campus' => $campus,
    'dept'   => $dept,
    'course' => $course
  ]);

  echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));

} catch (Exception $e) {
  http_response_code(400);
  echo json_encode(['error' => $e->getMessage()]);
}