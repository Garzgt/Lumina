<?php
require_once '../../config/db.php';
header('Content-Type: text/plain');

$action = $_REQUEST['action'] ?? '';

try {

  // =====================================================
  // GET SEMESTER  (for edit modal)
  // =====================================================
  if ($action === 'get') {
    $id = intval($_GET['id'] ?? 0);
    $stmt = $conn->prepare("SELECT * FROM semesters WHERE semester_id = ?");
    $stmt->execute([$id]);
    echo json_encode($stmt->fetch(PDO::FETCH_ASSOC) ?: []);
    exit;
  }

  // =====================================================
  // SAVE  (insert or update)
  // =====================================================
  if ($action === 'save') {
    $id               = $_POST['semester_id'] ?? '';
    $semester_name    = trim($_POST['semester_name'] ?? '');
    $school_year      = trim($_POST['school_year'] ?? '');
    $start_date       = $_POST['start_date'] ?? null;
    $end_date         = $_POST['end_date'] ?? null;
    $submission_start = $_POST['submission_start'] ?? null;
    $submission_end   = $_POST['submission_end'] ?? null;

    // Basic validation
    if (!$semester_name || !$start_date || !$end_date)
      throw new Exception("All required fields must be filled.");

    // insert
    if (empty($id)) {
      $sql = "INSERT INTO semesters
                (semester_name, start_date, end_date,
                 submission_start, submission_end, is_published)
              VALUES (?,?,?,?,?,0)";
      $conn->prepare($sql)->execute([
        $semester_name, $start_date, $end_date,
        $submission_start, $submission_end
      ]);
      echo "Semester added successfully.";
    }
    // update
    else {
      $sql = "UPDATE semesters SET
                semester_name=?, start_date=?, end_date=?,
                submission_start=?, submission_end=? 
              WHERE semester_id=?";
      $conn->prepare($sql)->execute([
        $semester_name, $start_date, $end_date,
        $submission_start, $submission_end, $id
      ]);
      echo "Semester updated successfully.";
    }
    exit;
  }

  // =====================================================
  // DELETE
  // =====================================================
  if ($action === 'delete') {
    $id = intval($_POST['semester_id'] ?? 0);
    $conn->prepare("DELETE FROM semesters WHERE semester_id=?")->execute([$id]);
    echo "Semester deleted.";
    exit;
  }

  // =====================================================
  // PUBLISH / UNPUBLISH
  // =====================================================
  if ($action === 'publish') {
    $id = intval($_POST['semester_id'] ?? 0);

    // toggle
    $stmt = $conn->prepare("SELECT is_published FROM semesters WHERE semester_id=?");
    $stmt->execute([$id]);
    $curr = $stmt->fetchColumn();

    $newVal = ($curr==1)?0:1;
    $conn->prepare("UPDATE semesters SET is_published=? WHERE semester_id=?")
         ->execute([$newVal,$id]);

    echo $newVal ? "Semester published." : "Semester unpublished.";
    exit;
  }

  // =====================================================
  // fallback
  // =====================================================
  echo "No action specified.";

} catch (Exception $e) {
  http_response_code(400);
  echo "Error: " . $e->getMessage();
}