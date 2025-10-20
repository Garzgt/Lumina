<?php
require_once '../../config/db.php';
$action = $_POST['action'] ?? '';
$name   = trim($_POST['campus_name'] ?? '');
$id     = $_POST['campus_id'] ?? null;

try {
  if ($action === 'add') {
    $stmt = $conn->prepare("INSERT INTO campuses(campus_name) VALUES(:n)");
    $stmt->execute([':n' => $name]);
    echo "Campus added successfully.";
  } elseif ($action === 'edit' && $id) {
    $stmt = $conn->prepare("UPDATE campuses SET campus_name=:n WHERE campus_id=:i");
    $stmt->execute([':n'=>$name, ':i'=>$id]);
    echo "Campus updated successfully.";
  } else {
    echo "Invalid request.";
  }
} catch (PDOException $e) {
  echo $e->getMessage();
}