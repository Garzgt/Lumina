<?php
require_once '../../config/db.php';
$id = $_POST['campus_id'] ?? null;
if(!$id){ echo "No campus ID."; exit; }

$stmt = $conn->prepare("DELETE FROM campuses WHERE campus_id=:i");
$stmt->execute([':i'=>$id]);
echo "Campus deleted successfully.";