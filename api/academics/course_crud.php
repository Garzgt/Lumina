<?php
require_once '../../config/db.php';

$action = $_POST['action'] ?? '';
$id = $_POST['course_id'] ?? null;
$code = trim($_POST['course_code'] ?? '');
$name = trim($_POST['course_name'] ?? '');
$dept = $_POST['department_id'] ?? null;

try {
  if ($action === 'add') {
    $stmt = $conn->prepare("INSERT INTO courses (course_code, course_name, department_id)
                             VALUES (:code, :name, :dept)");
    $stmt->execute([':code'=>$code, ':name'=>$name, ':dept'=>$dept]);
    echo "Course added successfully.";
  } elseif ($action === 'edit' && $id) {
    $stmt = $conn->prepare("UPDATE courses SET course_code=:code, course_name=:name, department_id=:dept
                             WHERE course_id=:id");
    $stmt->execute([':code'=>$code, ':name'=>$name, ':dept'=>$dept, ':id'=>$id]);
    echo "Course updated successfully.";
  } else {
    echo "Invalid action.";
  }
} catch(PDOException $e){
  echo "Database error: ".$e->getMessage();
}