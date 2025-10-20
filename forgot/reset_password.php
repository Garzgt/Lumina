<?php
session_start(); // <-- REQUIRED for $_SESSION to work!
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json');

$newPass = $_POST['new_password'] ?? '';
$confirm = $_POST['confirm_password'] ?? '';

if (!isset($_SESSION['reset_verified']) || !$_SESSION['reset_verified']) {
  echo json_encode(['success' => false, 'message' => 'Verification required.']);
  exit;
}

if ($newPass !== $confirm) {
  echo json_encode(['success' => false, 'message' => 'Passwords do not match.']);
  exit;
}

if (strlen($newPass) < 6) {
  echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters.']);
  exit;
}

$hashed = password_hash($newPass, PASSWORD_DEFAULT);
$stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
$updated = $stmt->execute([$hashed, $_SESSION['reset_email']]);

if ($updated) {
  unset($_SESSION['reset_email'], $_SESSION['reset_code'], $_SESSION['reset_verified']);
  echo json_encode(['success' => true]);
} else {
  echo json_encode(['success' => false, 'message' => 'Failed to reset password.']);
}