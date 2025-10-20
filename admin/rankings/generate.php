<?php
require_once "../../auth.php";
require_once "../../config/db.php";

if ($_SESSION['role'] !== 'admin') {
  header("Location: ../../index.php");
  exit;
}

// Get semesters for dropdown
$semesters = $conn->query("SELECT semester_id, semester_name FROM semesters ORDER BY semester_id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="card shadow-sm border-0 rounded-4 p-4 mb-4">
  <h4 class="fw-bold text-maroon mb-3">Generate Achiever Rankings</h4>
  <form id="generateForm" class="row g-3 align-items-end flex-wrap">
    <div class="col-12 col-md-6">
      <label class="fw-semibold small text-maroon mb-1">Semester</label>
      <select id="semesterSelect" class="form-select form-select-sm" required>
        <option value="">Select Semester</option>
        <?php foreach ($semesters as $sem): ?>
          <option value="<?= $sem['semester_id'] ?>"><?= htmlspecialchars($sem['semester_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-12 col-md-6 d-flex align-items-end">
      <button type="submit" class="btn btn-maroon px-4 w-100 w-md-auto" id="btnGenerate">
        <i class="bi bi-arrow-repeat"></i> Generate Rankings
      </button>
    </div>
  </form>
</div>