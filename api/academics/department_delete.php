<?php
require_once '../../config/db.php';
$id = $_POST['department_id'] ?? null;
if(!$id){ echo "No department ID."; exit; }

try{
  $stmt=$conn->prepare("DELETE FROM departments WHERE department_id=:i");
  $stmt->execute([':i'=>$id]);
  echo "Department deleted successfully.";
} catch(PDOException $e){
  echo "Delete failed: ".$e->getMessage();
}