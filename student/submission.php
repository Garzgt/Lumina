<?php
require_once "../auth.php";
require_once "../config/db.php";

$student_id = $_SESSION['user_id'];
$sem_stmt = $conn->query("SELECT * FROM semesters WHERE is_published=1 ORDER BY semester_id DESC LIMIT 1");
$sem = $sem_stmt ? $sem_stmt->fetch(PDO::FETCH_ASSOC) : null;

if(!$sem){
  echo '<div class="stud-sub-no-semester">
          <div class="stud-sub-no-semester-icon">
            <i class="bi bi-calendar-x"></i>
          </div>
          <h5 class="stud-sub-no-semester-title">No Active Semester</h5>
          <p class="stud-sub-no-semester-text">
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

<!-- Submission Page Header -->
<div class="stud-sub-page-header">
  <div class="stud-sub-header-content">
    <div class="stud-sub-header-icon">
      <i class="bi bi-file-earmark-arrow-up"></i>
    </div>
    <div class="stud-sub-header-text">
      <h2 class="stud-sub-page-title">Submit Your Requirements</h2>
      <p class="stud-sub-page-subtitle">
        <i class="bi bi-calendar-event me-2"></i>
        <strong><?= htmlspecialchars($sem['semester_name']); ?></strong>
      </p>
    </div>
  </div>
  <div class="stud-sub-deadline-badge">
    <div class="stud-sub-deadline-label">Submission Window</div>
    <div class="stud-sub-deadline-dates">
      <?= date("M d, Y", strtotime($sem['submission_start'])); ?> 
      <i class="bi bi-arrow-right mx-2"></i>
      <?= date("M d, Y", strtotime($sem['submission_end'])); ?>
    </div>
  </div>
</div>


<!-- Submission Status Preview -->
<?php if($submission): ?>
<div class="stud-sub-status-card">
  <div class="stud-sub-status-header">
    <i class="bi bi-info-circle me-2"></i>
    <h5 class="stud-sub-status-title">Your Previous Submission</h5>
  </div>
  <div class="stud-sub-status-body">
    <div class="stud-sub-status-item">
      <span class="stud-sub-status-label">Status:</span>
      <span class="stud-sub-status-badge stud-sub-status-<?= strtolower($submission['status']) ?>">
        <i class="bi bi-<?= 
          strtolower($submission['status'])=='approved'?'check-circle':
          (strtolower($submission['status'])=='rejected'?'x-circle':'clock-history')
        ?> me-1"></i>
        <?= htmlspecialchars(ucfirst($submission['status'])); ?>
      </span>
    </div>
    <div class="stud-sub-status-item">
      <span class="stud-sub-status-label">Submitted on:</span>
      <span class="stud-sub-status-value"><?= date("M d, Y h:i A", strtotime($submission['created_at'])); ?></span>
    </div>
    <?php if (!empty($submission['remarks'])): ?>
    <div class="stud-sub-status-item">
      <span class="stud-sub-status-label">Admin Remarks:</span>
      <span class="stud-sub-status-value"><?= htmlspecialchars($submission['remarks']); ?></span>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>















<!-- Main Submission Container -->
<div class="stud-sub-main-container">
<?php if(!$withinWindow): ?>
  <div class="stud-sub-window-closed">
    <div class="stud-sub-window-closed-icon">
      <i class="bi bi-clock-history"></i>
    </div>
    <h4 class="stud-sub-window-closed-title">Submission Window Not Active</h4>
    <p class="stud-sub-window-closed-text">
      The submission window will be open from
      <strong><?= date("M d, Y", strtotime($sem['submission_start'])); ?></strong>
      to <strong><?= date("M d, Y", strtotime($sem['submission_end'])); ?></strong>.
    </p>
    <p class="stud-sub-window-closed-note">Please return during the active submission period.</p>
  </div>

<?php else: ?>
<form id="submissionForm" enctype="multipart/form-data" class="stud-sub-form">
  <input type="hidden" name="semester_id" value="<?= $sem['semester_id']; ?>">

  <!-- Step Indicator -->
  <div class="stud-sub-steps">
    <div class="stud-sub-step stud-sub-step-active">
      <div class="stud-sub-step-number">1</div>
      <div class="stud-sub-step-label">Upload Files</div>
    </div>
    <div class="stud-sub-step-line"></div>
    <div class="stud-sub-step">
      <div class="stud-sub-step-number">2</div>
      <div class="stud-sub-step-label">Verify Details</div>
    </div>
    <div class="stud-sub-step-line"></div>
    <div class="stud-sub-step">
      <div class="stud-sub-step-number">3</div>
      <div class="stud-sub-step-label">Submit</div>
    </div>
  </div>

  <!-- Upload Section Title -->
  <div class="stud-sub-section-header">
    <i class="bi bi-cloud-upload stud-sub-section-icon"></i>
    <h4 class="stud-sub-section-title">Document Uploads</h4>
    <p class="stud-sub-section-desc">Upload all required documents. Drag and drop or click to browse.</p>
  </div>

  <!-- Upload Grid -->
  <div class="stud-sub-upload-grid">

    <!-- 1: Grades Screenshot -->
    <div class="stud-sub-upload-item">
      <label class="stud-sub-upload-label">
        <i class="bi bi-graph-up me-2"></i>Grades Screenshot
        <span class="stud-sub-required">*</span>
      </label>
      <div class="stud-sub-dropzone" id="box-grade">
        <input type="file" name="grade_screenshot" id="file-grade" accept="image/*,.pdf" hidden>
        <div class="stud-sub-dropzone-content" id="inner-grade">
          <div class="stud-sub-dropzone-icon">
            <i class="bi bi-cloud-arrow-up"></i>
          </div>
          <p class="stud-sub-dropzone-title">Drop file here or click to upload</p>
          <span class="stud-sub-dropzone-hint">Clear table of grades (PNG, JPG, PDF)</span>
        </div>
        <img id="img-grade" class="stud-sub-preview-img" style="display:none;" alt="Preview grades">
      </div>
    </div>

    <!-- 2: Certificate of Registration -->
    <div class="stud-sub-upload-item">
      <label class="stud-sub-upload-label">
        <i class="bi bi-file-earmark-text me-2"></i>Certificate of Registration
        <span class="stud-sub-required">*</span>
      </label>
      <div class="stud-sub-dropzone" id="box-cor">
        <input type="file" name="certificate_of_registration" id="file-cor" accept="image/*,.pdf" hidden>
        <div class="stud-sub-dropzone-content" id="inner-cor">
          <div class="stud-sub-dropzone-icon">
            <i class="bi bi-file-earmark-pdf"></i>
          </div>
          <p class="stud-sub-dropzone-title">Drop file here or click to upload</p>
          <span class="stud-sub-dropzone-hint">Official COR document (PNG, JPG, PDF)</span>
        </div>
        <img id="img-cor" class="stud-sub-preview-img" style="display:none;" alt="Preview COR">
      </div>
    </div>

    <!-- 3: Student ID -->
    <div class="stud-sub-upload-item">
      <label class="stud-sub-upload-label">
        <i class="bi bi-person-badge me-2"></i>Student ID Card
        <span class="stud-sub-required">*</span>
      </label>
      <div class="stud-sub-dropzone" id="box-id">
        <input type="file" name="student_id_card" id="file-id" accept="image/*,.pdf" hidden>
        <div class="stud-sub-dropzone-content" id="inner-id">
          <div class="stud-sub-dropzone-icon">
            <i class="bi bi-person-badge"></i>
          </div>
          <p class="stud-sub-dropzone-title">Drop file here or click to upload</p>
          <span class="stud-sub-dropzone-hint">University ID card (PNG, JPG, PDF)</span>
        </div>
        <img id="img-id" class="stud-sub-preview-img" style="display:none;" alt="Preview ID">
      </div>
    </div>

    <!-- 4: Formal Picture -->
    <div class="stud-sub-upload-item">
      <label class="stud-sub-upload-label">
        <i class="bi bi-image me-2"></i>Formal Picture
        <span class="stud-sub-required">*</span>
      </label>
      <div class="stud-sub-dropzone" id="box-pic">
        <input type="file" name="formal_picture" id="file-pic" accept="image/*" hidden>
        <div class="stud-sub-dropzone-content" id="inner-pic">
          <div class="stud-sub-dropzone-icon">
            <i class="bi bi-image"></i>
          </div>
          <p class="stud-sub-dropzone-title">Drop file here or click to upload</p>
          <span class="stud-sub-dropzone-hint">1×1 or 2×2 Formal Photo (PNG, JPG)</span>
        </div>
        <img id="img-pic" class="stud-sub-preview-img" style="display:none;" alt="Preview Picture">
      </div>
    </div>

  </div> <!-- end upload grid -->

  <!-- Section Input -->
  <div class="stud-sub-section-header mt-5">
    <i class="bi bi-pencil-square stud-sub-section-icon"></i>
    <h4 class="stud-sub-section-title">Additional Information</h4>
  </div>

  <div class="stud-sub-field-group">
    <label class="stud-sub-field-label">
      <i class="bi bi-people me-2"></i>Year And Section
      <span class="stud-sub-required">*</span>
    </label>
    <input type="text"
           class="stud-sub-input"
           id="sectionInput"
           name="section"
           maxlength="10"
           placeholder="e.g., 1A / 2B / 3C / 4D"
           required>
    <small class="stud-sub-field-hint">Enter your class section</small>
  </div>

  <!-- Reminder Box -->
  <div class="stud-sub-reminder-box">
    <div class="stud-sub-reminder-icon">
      <i class="bi bi-exclamation-triangle"></i>
    </div>
    <div class="stud-sub-reminder-content">
      <strong>Important Reminder:</strong> Make sure your uploaded screenshot matches the table below. 
      You can edit the table if the OCR made a mistake.
    </div>
    <button type="button" class="stud-sub-sample-btn" id="showSampleBtn">
      <i class="bi bi-image me-2"></i>View Sample
    </button>
  </div>

  <!-- OCR Result Table -->
  <div class="stud-sub-ocr-section" id="ocrResultTable" style="display:none;">
    <!-- JS will inject the editable table and GWA here -->
  </div>

  <!-- Remarks -->
  <div class="stud-sub-field-group">
    <label class="stud-sub-field-label">
      <i class="bi bi-chat-left-text me-2"></i>Remarks (optional)
    </label>
    <textarea class="stud-sub-textarea" 
              name="remarks" 
              rows="3" 
              placeholder="Add any additional notes or comments here (optional)"></textarea>
  </div>

  <!-- Submit Button -->
  <div class="stud-sub-submit-section">
    <button type="submit" class="stud-sub-submit-btn" id="submitBtn" disabled>
      <i class="bi bi-send-check me-2"></i>Submit Requirements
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

