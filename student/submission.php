<?php
require_once "../auth.php";
require_once "../config/db.php";

$student_id = $_SESSION['user_id'];
$sem_stmt = $conn->query("SELECT * FROM semesters WHERE is_published=1 ORDER BY semester_id DESC LIMIT 1");
$sem = $sem_stmt ? $sem_stmt->fetch(PDO::FETCH_ASSOC) : null;

if(!$sem){
  echo '<div class="alert alert-warning mt-4 shadow-sm text-center p-4">
          <h5 class="fw-bold text-maroon mb-2">No Active Semester</h5>
          <p class="mb-0 small">
            Please check again once the administrator opens a new submission period.
          </p>
        </div>';
  return;
}

$stmt = $conn->prepare("SELECT * FROM submissions WHERE student_id=? AND semester_id=? LIMIT 1");
$stmt->execute([$student_id, $sem['semester_id']]);
$submission = $stmt->fetch(PDO::FETCH_ASSOC);

$today = date('Y-m-d');
$withinWindow = ($today >= $sem['submission_start'] && $today <= $sem['submission_end']);
?>

<div class="submission-header mb-4">
  <h2 class="fw-bold text-maroon mb-1">Submission – Requirements</h2>
  <p class="mb-1">Semester:
    <strong><?= htmlspecialchars($sem['semester_name']); ?></strong>
  </p>
  <p class="text-muted small mb-4">
    Allowed window:
    <?= date("M d, Y", strtotime($sem['submission_start'])); ?> – 
    <?= date("M d, Y", strtotime($sem['submission_end'])); ?>
  </p>
</div>

<div class="card p-4 shadow-sm submission-card bg-white border-0 rounded-4">
<?php if(!$withinWindow): ?>
  <div class="alert alert-info mb-0 p-4 rounded-3">
    The submission window will be open from
    <strong><?= date("M d, Y", strtotime($sem['submission_start'])); ?></strong>
    to <strong><?= date("M d, Y", strtotime($sem['submission_end'])); ?></strong>.
  </div>

<?php else: ?>
<form id="submissionForm" enctype="multipart/form-data" class="submission-form">
  <input type="hidden" name="semester_id" value="<?= $sem['semester_id']; ?>">

  <!-- ================= Upload Boxes ================= -->
  <div class="row g-4">

    <!-- 1: Grades Screenshot -->
    <div class="col-lg-6 col-md-12">
      <label class="form-label fw-semibold">Grades Screenshot <span class="text-danger">*</span></label>
      <div class="upload-box" id="box-grade">
        <input type="file" name="grade_screenshot" id="file-grade" accept="image/*,.pdf" hidden>
        <div class="upload-inner text-center" id="inner-grade">
          <i class="bi bi-cloud-arrow-up display-5 text-maroon"></i>
          <p class="fw-semibold mb-1">Drag & Drop or Click to Browse</p>
          <small class="text-muted">Upload a clear table of grades</small>
        </div>
        <img id="img-grade" class="preview-img" style="display:none;max-width:100%;max-height:200px;" alt="Preview grades">
      </div>
    </div>

    <!-- 2: Certificate of Registration -->
    <div class="col-lg-6 col-md-12">
      <label class="form-label fw-semibold">Certificate of Registration (COR) <span class="text-danger">*</span></label>
      <div class="upload-box" id="box-cor">
        <input type="file" name="certificate_of_registration" id="file-cor" accept="image/*,.pdf" hidden>
        <div class="upload-inner text-center" id="inner-cor">
          <i class="bi bi-file-earmark-pdf display-5 text-maroon"></i>
          <p class="fw-semibold mb-1">Drag & Drop or Click to Upload</p>
          <small class="text-muted">PDF or Image format only</small>
        </div>
        <img id="img-cor" class="preview-img" style="display:none;" alt="Preview COR">
      </div>
    </div>

    <!-- 3: Student ID -->
    <div class="col-lg-6 col-md-12">
      <label class="form-label fw-semibold">Student ID Card <span class="text-danger">*</span></label>
      <div class="upload-box" id="box-id">
        <input type="file" name="student_id_card" id="file-id" accept="image/*,.pdf" hidden>
        <div class="upload-inner text-center" id="inner-id">
          <i class="bi bi-person-badge display-5 text-maroon"></i>
          <p class="fw-semibold mb-1">Drag & Drop or Click to Upload</p>
          <small class="text-muted">Upload your University ID</small>
        </div>
        <img id="img-id" class="preview-img" style="display:none;" alt="Preview ID">
      </div>
    </div>

    <!-- 4: Formal Picture -->
    <div class="col-lg-6 col-md-12">
      <label class="form-label fw-semibold">Formal Picture <span class="text-danger">*</span></label>
      <div class="upload-box" id="box-pic">
        <input type="file" name="formal_picture" id="file-pic" accept="image/*" hidden>
        <div class="upload-inner text-center" id="inner-pic">
          <i class="bi bi-image display-5 text-maroon"></i>
          <p class="fw-semibold mb-1">Drag & Drop or Click to Upload</p>
          <small class="text-muted">1×1 or 2×2 Formal Photo</small>
        </div>
        <img id="img-pic" class="preview-img" style="display:none;" alt="Preview Picture">
      </div>
    </div>

  </div> <!-- end row g-4 -->

  <!-- ================= Section Input ================= -->
  <div class="mt-4">
    <label class="form-label fw-semibold">Section <span class="text-danger">*</span></label>
    <input type="text"
           class="form-control"
           id="sectionInput"
           name="section"
           maxlength="10"
           placeholder="e.g., A / B / C / D"
           required>
  </div>

  <!-- ================= Reminder and Sample Button ================= -->
  <div class="alert alert-warning mt-4" style="font-size:1rem;">
    <b>Reminder:</b> Make sure your uploaded screenshot matches the table below. You can edit the table if the OCR made a mistake.
    <button type="button" class="btn btn-outline-primary btn-sm ms-2" id="showSampleBtn">
      <i class="bi bi-image"></i> View Sample Screenshot
    </button>
  </div>

  <!-- ================= Detected Grades (Editable Table) ================= -->
  <div class="mt-4" id="ocrResultTable" style="display:none;">
    <!-- JS will inject the editable table and GWA here -->
  </div>

  <!-- ================= Remarks & Submit ================= -->
  <div class="mt-4">
    <label class="form-label fw-semibold">Remarks (optional)</label>
    <textarea class="form-control" name="remarks" rows="2" placeholder="Add a note (optional)"></textarea>
  </div>

  <div class="text-end mt-4">
    <button type="submit" class="btn btn-maroon px-5 py-2 fw-semibold" id="submitBtn" disabled>
      <i class="bi bi-cloud-upload me-2"></i>Submit Requirements
    </button>
  </div>
</form>

<!-- PDF Preview Modal -->
<div class="modal fade" id="pdfModal" tabindex="-1" aria-labelledby="pdfModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="pdfModalLabel">PDF Preview</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" style="height:80vh;">
        <iframe id="pdfFrame" src="" style="width:100%;height:100%;border:none;"></iframe>
      </div>
    </div>
  </div>
</div>


<!-- Sample Screenshot Modal -->
<div class="modal fade" id="sampleModal" tabindex="-1" aria-labelledby="sampleModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="sampleModalLabel">Sample Grade Screenshot</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body text-center">
        <img src="sample_grade_template.jpg" alt="Sample Grade Screenshot" style="max-width:100%;border:1px solid #ccc;">
      </div>
    </div>
  </div>
</div>
<?php endif; ?>
</div>

<?php if($submission): ?>
<div class="card mt-4 p-3 shadow-sm">
  <h6 class="fw-semibold">Submission Status Preview</h6>
  <p>Status:
    <span class="badge bg-<?=
      strtolower($submission['status'])=='approved'?'success':
      (strtolower($submission['status'])=='rejected'?'danger':'warning')
    ?>">
      <?= htmlspecialchars($submission['status']); ?>
    </span>
  </p>
  <p>Date: <?= date("M d, Y", strtotime($submission['created_at'])); ?></p>
  <?php if (!empty($submission['remarks'])): ?>
    <p>Admin Remarks: <?= htmlspecialchars($submission['remarks']); ?></p>
  <?php endif; ?>
</div>
<?php endif; ?>