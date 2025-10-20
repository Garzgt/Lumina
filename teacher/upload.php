<?php
session_start();
require_once "../config/db.php";
if ($_SESSION['role'] !== 'teacher') {
  header("Location: ../index.php");
  exit;
}
$user_id = $_SESSION['user_id'];

// Get available semesters
$semesters = $conn->query("SELECT semester_id, semester_name FROM semesters ORDER BY semester_id DESC");

// Get recent uploads
$uploads = $conn->prepare("
  SELECT grade_id, subject_name, section, grade_file, uploaded_at, semester_id
  FROM official_grades
  WHERE teacher_id = ?
  ORDER BY uploaded_at DESC
  LIMIT 10
");
$uploads->execute([$user_id]);

// ========== TABLE-ONLY AJAX RELOAD SUPPORT ==========
if (isset($_GET['table_only'])) {
?>
<div class="card-header bg-white fw-semibold border-0 pb-0">
  <i class="bi bi-clock-history me-2 text-maroon"></i>Recent Grade Uploads
</div>
<div class="card-body pt-2">
  <?php if ($uploads->rowCount() > 0): ?>
    <div class="table-responsive">
      <table class="table table-borderless align-middle mb-0">
        <thead>
          <tr>
            <th>#</th>
            <th>Semester</th>
            <th>Subject</th>
            <th>Section</th>
            <th>File</th>
            <th>Uploaded At</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php $i=1; while($r = $uploads->fetch(PDO::FETCH_ASSOC)): ?>
          <tr>
            <td><?= $i++ ?></td>
            <td>
              <?php
              $semName = $conn->query("SELECT semester_name FROM semesters WHERE semester_id=".(int)$r['semester_id'])->fetchColumn();
              echo htmlspecialchars($semName);
              ?>
            </td>
            <td><?= htmlspecialchars($r['subject_name']) ?></td>
            <td><?= htmlspecialchars($r['section']) ?></td>
            <td>
              <?php if ($r['grade_file']): ?>
                <a href="../download_grade.php?id=<?= $r['grade_id'] ?>" target="_blank" class="text-maroon"><?= htmlspecialchars($r['grade_file']) ?></a>
              <?php else: ?>
                <span class="text-muted">N/A</span>
              <?php endif; ?>
            </td>
            <td><?= date('M d, Y h:i A', strtotime($r['uploaded_at'])) ?></td>
            <td>
              <button class="btn btn-sm btn-outline-primary me-1 edit-btn" data-id="<?= $r['grade_id'] ?>">
                <i class="bi bi-pencil"></i>
              </button>
              <button class="btn btn-sm btn-outline-danger delete-btn" data-id="<?= $r['grade_id'] ?>">
                <i class="bi bi-trash"></i>
              </button>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div class="text-muted small">No uploads yet.</div>
  <?php endif; ?>
</div>
<?php
  exit;
}
// ========== END TABLE-ONLY AJAX RELOAD SUPPORT ==========
?>

<div class="upload-grade-container">
  <h2 class="fw-bold text-maroon mb-3">Upload Grade File</h2>
  <div class="card shadow-sm mb-4">
    <div class="card-body">
      <form id="gradeUploadForm" enctype="multipart/form-data" autocomplete="off">
        <div class="row g-3 align-items-end">
          <div class="col-md-3">
            <label for="semester" class="form-label fw-semibold">Semester <span class="text-danger">*</span></label>
            <select class="form-select" id="semester" name="semester" required>
              <option value="">Select Semester</option>
              <?php while($sem = $semesters->fetch(PDO::FETCH_ASSOC)): ?>
                <option value="<?= $sem['semester_id'] ?>"><?= htmlspecialchars($sem['semester_name']) ?></option>
              <?php endwhile; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label for="subject" class="form-label fw-semibold">Subject Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="subject" name="subject" maxlength="100" required placeholder="e.g. MOBDEV 223">
          </div>
          <div class="col-md-2">
            <label for="section" class="form-label fw-semibold">Section <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="section" name="section" maxlength="50" required placeholder="e.g. B">
          </div>
          <div class="col-md-4">
            <label for="grade_file" class="form-label fw-semibold">Grade File <span class="text-danger">*</span></label>
            <input type="file" class="form-control" id="grade_file" name="grade_file" accept=".xlsx,.xls,.pdf" required>
            <div class="form-text">Accepted: XLSX, XLS, PDF (max 5MB)</div>
          </div>
        </div>
        <div class="mt-4 d-flex justify-content-end">
          <button type="submit" class="btn btn-maroon btn-lg px-4">
            <i class="bi bi-upload me-2"></i>Upload
          </button>
        </div>
      </form>
    </div>
  </div>

  <div id="recentUploadsTable">
    <div class="card shadow-sm">
      <div class="card-header bg-white fw-semibold border-0 pb-0">
        <i class="bi bi-clock-history me-2 text-maroon"></i>Recent Grade Uploads
      </div>
      <div class="card-body pt-2">
        <?php if ($uploads->rowCount() > 0): ?>
          <div class="table-responsive">
            <table class="table table-borderless align-middle mb-0">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Semester</th>
                  <th>Subject</th>
                  <th>Section</th>
                  <th>File</th>
                  <th>Uploaded At</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php $i=1; while($r = $uploads->fetch(PDO::FETCH_ASSOC)): ?>
                <tr>
                  <td><?= $i++ ?></td>
                  <td>
                    <?php
                    $semName = $conn->query("SELECT semester_name FROM semesters WHERE semester_id=".(int)$r['semester_id'])->fetchColumn();
                    echo htmlspecialchars($semName);
                    ?>
                  </td>
                  <td><?= htmlspecialchars($r['subject_name']) ?></td>
                  <td><?= htmlspecialchars($r['section']) ?></td>
                  <td>
                    <?php if ($r['grade_file']): ?>
                      <a href="../download_grade.php?id=<?= $r['grade_id'] ?>" target="_blank" class="text-maroon"><?= htmlspecialchars($r['grade_file']) ?></a>
                    <?php else: ?>
                      <span class="text-muted">N/A</span>
                    <?php endif; ?>
                  </td>
                  <td><?= date('M d, Y h:i A', strtotime($r['uploaded_at'])) ?></td>
                  <td>
                    <button class="btn btn-sm btn-outline-primary me-1 edit-btn" data-id="<?= $r['grade_id'] ?>">
                      <i class="bi bi-pencil"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger delete-btn" data-id="<?= $r['grade_id'] ?>">
                      <i class="bi bi-trash"></i>
                    </button>
                  </td>
                </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="text-muted small">No uploads yet.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editGradeModal" tabindex="-1" aria-labelledby="editGradeModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form id="editGradeForm" enctype="multipart/form-data">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="editGradeModalLabel">Edit Grade Upload</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="grade_id" id="edit_grade_id">
          <div class="mb-3">
            <label for="edit_subject" class="form-label">Subject Name</label>
            <input type="text" class="form-control" id="edit_subject" name="subject" required>
          </div>
          <div class="mb-3">
            <label for="edit_section" class="form-label">Section</label>
            <input type="text" class="form-control" id="edit_section" name="section" required>
          </div>
          <div class="mb-3">
            <label for="edit_semester" class="form-label">Semester</label>
            <select class="form-select" id="edit_semester" name="semester" required>
              <?php
              $semesters2 = $conn->query("SELECT semester_id, semester_name FROM semesters ORDER BY semester_id DESC");
              while($sem = $semesters2->fetch(PDO::FETCH_ASSOC)): ?>
                <option value="<?= $sem['semester_id'] ?>"><?= htmlspecialchars($sem['semester_name']) ?></option>
              <?php endwhile; ?>
            </select>
          </div>
          <div class="mb-3">
            <label for="edit_grade_file" class="form-label">Replace File (optional)</label>
            <input type="file" class="form-control" id="edit_grade_file" name="grade_file" accept=".xlsx,.xls,.pdf">
            <div class="form-text">Leave blank to keep current file.</div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-maroon">Save Changes</button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Make sure these are at the bottom of your page -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="script/upload.js"></script>