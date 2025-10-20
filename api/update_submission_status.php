<?php
require_once "../auth.php";
require_once "../config/db.php";
header('Content-Type: application/json; charset=utf-8');

try {
  if ($_SESSION['role'] !== 'admin') throw new Exception('Unauthorized.');
  $input = json_decode(file_get_contents('php://input'), true);
  $id = $input['submission_id'] ?? 0;
  $status = $input['status'] ?? '';

  if (!$id || !in_array($status, ['approved', 'rejected', 'resubmit']))
    throw new Exception('Invalid parameters.');

  // Get student_id for notification
  $stmt = $conn->prepare("SELECT student_id FROM submissions WHERE submission_id=?");
  $stmt->execute([$id]);
  $row = $stmt->fetch(PDO::FETCH_ASSOC);
  if (!$row) throw new Exception('Submission not found.');
  $student_id = $row['student_id'];

  if ($status === 'resubmit') {
    $reason = $input['reason'] ?? '';
    if (!$reason) throw new Exception('Reason is required for resubmission.');

    // Notify student
    $notif = $conn->prepare("INSERT INTO notifications (recipient_id, message, type) VALUES (?, ?, 'reminder')");
    $notif->execute([
      $student_id,
      "Your submission was returned for resubmission. Reason: " . htmlspecialchars($reason)
    ]);
    // Optionally: send email here

    // Delete submission
    $del = $conn->prepare("DELETE FROM submissions WHERE submission_id=?");
    $del->execute([$id]);

    echo json_encode(['success'=>true, 'message'=>'Student notified and submission deleted.']);
    exit;
  }

  // For approve/reject
  $stmt = $conn->prepare("UPDATE submissions SET status=? WHERE submission_id=?");
  $stmt->execute([$status, $id]);

  // Notify student
  $notifMsg = $status === 'approved'
    ? "Congratulations! Your submission has been approved."
    : "Your submission has been declined.";
  $notifType = 'submission_status';

  $notif = $conn->prepare("INSERT INTO notifications (recipient_id, message, type) VALUES (?, ?, ?)");
  $notif->execute([$student_id, $notifMsg, $notifType]);
  // Optionally: send email here

  echo json_encode(['success' => true, 'message' => "Submission has been $status."]);
} catch (Exception $e) {
  echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}