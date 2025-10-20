<?php
require_once '../../config/db.php';
$id = $_POST['course_id'] ?? null;
if(!$id){ echo "No course ID."; exit; }

try {
  $stmt = $conn->prepare("DELETE FROM courses WHERE course_id=:i");
  $stmt->execute([':i'=>$id]);
  echo "Course deleted successfully.";
} catch(PDOException $e){
  echo "Error: ".$e->getMessage();
}