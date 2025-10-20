<?php
require_once '../../config/db.php';
header('Content-Type: application/json');

$level = $_GET['level'] ?? '';
$campus = $_GET['campus'] ?? '';
$dept = $_GET['department'] ?? '';

try{
  if($level==='departments' && $campus){
    $sql="SELECT department_id,department_name FROM departments WHERE campus_id=? ORDER BY department_name";
    $st=$conn->prepare($sql);
    $st->execute([$campus]);
    echo json_encode($st->fetchAll(PDO::FETCH_ASSOC));
    exit;
  }

  if($level==='courses' && $dept){
    $sql="SELECT course_id,course_name FROM courses WHERE department_id=? ORDER BY course_name";
    $st=$conn->prepare($sql);
    $st->execute([$dept]);
    echo json_encode($st->fetchAll(PDO::FETCH_ASSOC));
    exit;
  }

  echo json_encode([]);
}catch(Exception $e){
  http_response_code(400);
  echo json_encode(['error'=>$e->getMessage()]);
}