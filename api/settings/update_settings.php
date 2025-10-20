<?php
require_once '../../config/db.php';
session_start();
$userId = $_SESSION['user_id'] ?? 0;
if(!$userId){ http_response_code(403); exit('Not authorized'); }

$action = $_POST['action'] ?? '';
if($action !== 'update'){ echo 'No action provided.'; exit; }

try{
  $full_name = trim($_POST['full_name']);
  $email     = trim($_POST['email']);
  $password  = trim($_POST['password'] ?? '');
  $photoName = null;

  // --- Photo Upload
  if(isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error']===0){
    $dir = '../../admin/img/';
    if(!is_dir($dir)) mkdir($dir,true);
    $ext = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
    $photoName = 'adm_'.$userId.'_'.time().'.'.$ext;
    move_uploaded_file($_FILES['profile_picture']['tmp_name'],$dir.$photoName);
  }

  // Build query dynamically
  $fields = ['full_name=?','email=?'];
  $params = [$full_name,$email];

  if($password){
    $fields[]='password=?';
    $params[]=password_hash($password,PASSWORD_BCRYPT);
  }
  if($photoName){
    $fields[]='profile_picture=?';
    $params[]='img/'.$photoName;
  }

  $params[]=$userId;
  $sql="UPDATE users SET ".implode(', ',$fields)." WHERE user_id=?";
  $stmt=$conn->prepare($sql);
  $stmt->execute($params);

  echo "Profile updated successfully.";
}catch(Exception $e){
  http_response_code(400);
  echo "Error: ".$e->getMessage();
}