<?php
session_start();
require_once '../../config/db.php';

header('Content-Type: application/json');
$action = $_POST['action'] ?? ($_GET['action'] ?? '');

try {
  // --- Get Single Notification
  if ($action === 'get') {
    $id = intval($_GET['id'] ?? 0);
    $st = $conn->prepare("SELECT * FROM notifications WHERE notification_id=?");
    $st->execute([$id]);
    echo json_encode($st->fetch(PDO::FETCH_ASSOC));
    exit;
  }

  // --- Create New
  if ($action === 'send') {
    $recipient_id = $_POST['recipient_id'] ?: null;
    $type = $_POST['type'] ?? 'announcement';
    $message = trim($_POST['message'] ?? '');
    if (!$message) throw new Exception('Message required.');
    $st = $conn->prepare("INSERT INTO notifications (recipient_id,message,type,is_read)
                          VALUES (?,?,?,0)");
    $st->execute([$recipient_id,$message,$type]);
    echo json_encode(['success' => true, 'message' => 'Notification created.']);
    exit;
  }

  // --- Update Existing
  if ($action === 'update') {
    $id = intval($_POST['notification_id']);
    $recipient_id = $_POST['recipient_id'] ?: null;
    $type = $_POST['type'] ?? 'announcement';
    $message = trim($_POST['message'] ?? '');
    $st = $conn->prepare("UPDATE notifications 
                          SET recipient_id=?, type=?, message=?
                          WHERE notification_id=?");
    $st->execute([$recipient_id,$type,$message,$id]);
    echo json_encode(['success' => true, 'message' => 'Notification updated.']);
    exit;
  }

  // --- Mark as Read (for AJAX)
  if ($action === 'mark_read') {
    $id = intval($_POST['id'] ?? 0);
    $st = $conn->prepare("UPDATE notifications SET is_read=1 WHERE notification_id=?");
    $st->execute([$id]);
    echo json_encode(['success' => true]);
    exit;
  }

  // --- Delete (for AJAX)
  if ($action === 'delete') {
    // Accept both notification_id and id for compatibility
    $id = intval($_POST['notification_id'] ?? ($_POST['id'] ?? 0));
    $conn->prepare("DELETE FROM notifications WHERE notification_id=?")->execute([$id]);
    echo json_encode(['success' => true, 'message' => 'Notification deleted.']);
    exit;
  }

  echo json_encode(['success' => false, 'message' => 'No valid action.']);
}catch(Exception $e){
  http_response_code(400);
  echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}