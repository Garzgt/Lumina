<?php
require_once '../../config/db.php';

$action = $_POST['action'] ?? '';
$name   = trim($_POST['department_name'] ?? '');
$id     = $_POST['department_id'] ?? null;
$campus = $_POST['campus_id'] ?? null;

try {
  if ($action === 'add') {
    $stmt = $conn->prepare(
      "INSERT INTO departments (department_name, campus_id)
       VALUES (:n, :c)"
    );
    $stmt->execute([':n'=>$name, ':c'=>$campus]);
    echo "Department added successfully.";
  }
  elseif ($action === 'edit' && $id) {
    $stmt = $conn->prepare(
      "UPDATE departments 
       SET department_name=:n, campus_id=:c 
       WHERE department_id=:i"
    );
    $stmt->execute([':n'=>$name, ':c'=>$campus, ':i'=>$id]);
    echo "Department updated successfully.";
  }
  else {
    echo "Invalid request.";
  }
} catch(PDOException $e){
  if($e->getCode()=='23000') echo "Department already exists.";
  else echo "Database error: ".$e->getMessage();
}