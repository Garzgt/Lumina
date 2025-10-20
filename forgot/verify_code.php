<?php
session_start();

header('Content-Type: application/json');
$inputCode = $_POST['verification_code'] ?? '';

if ($_SESSION['reset_code'] == $inputCode) {
  $_SESSION['reset_verified'] = true;
  echo json_encode(['success' => true]);
} else {
  echo json_encode(['success' => false, 'message' => 'Incorrect verification code.']);
}