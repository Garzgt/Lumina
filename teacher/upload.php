<?php
session_start();
require_once "../config/db.php";
if ($_SESSION['role'] !== 'teacher') {
  header("Location: ../index.php");
  exit;
}
$user_id = $_SESSION['user_id'];

// Get teacher's campus_id
$teacherStmt = $conn->prepare("SELECT campus_id FROM users WHERE user_id = ?");
$teacherStmt->execute([$user_id]);
$teacher = $teacherStmt->fetch(PDO::FETCH_ASSOC);
$teacher_campus_id = $teacher['campus_id'];

// Get available semesters
$semesters = $conn->query("SELECT semester_id, semester_name FROM semesters ORDER BY semester_id DESC");

// Get departments for teacher's campus
$departments = $conn->prepare("SELECT department_id, department_name FROM departments WHERE campus_id = ? ORDER BY department_name ASC");
$departments->execute([$teacher_campus_id]);

// Get recent uploads
$uploads = $conn->prepare("
  SELECT og.grade_id, og.subject_name, og.course_code, og.section, og.grade_file, og.uploaded_at, og.semester_id, og.department_id, og.course_id,
         d.department_name, c.course_name, c.course_code as course_display
  FROM official_grades og
  LEFT JOIN departments d ON og.department_id = d.department_id
  LEFT JOIN courses c ON og.course_id = c.course_id
  WHERE og.teacher_id = ?
  ORDER BY og.uploaded_at DESC
  LIMIT 10
");
$uploads->execute([$user_id]);

// ========== TABLE-ONLY AJAX RELOAD SUPPORT ==========
if (isset($_GET['table_only'])) {
?>
<div class="teacher-upload-card-header">
  <i class="bi bi-clock-history"></i>
  <span>Recent Grade Uploads</span>
</div>
<div class="teacher-upload-card-body">
  <?php if ($uploads->rowCount() > 0): ?>
    <div class="teacher-upload-table-wrapper">
      <table class="teacher-upload-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Semester</th>
            <th>Subject</th>
            <th>Course Code</th>
            <th>Department</th>
            <th>Course</th>
            <th>Section</th>
            <th>File</th>
            <th>Uploaded At</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php $i=1; while($r = $uploads->fetch(PDO::FETCH_ASSOC)): ?>
          <tr>
            <td data-label="#"><?= $i++ ?></td>
            <td data-label="Semester">
              <?php
              $semName = $conn->query("SELECT semester_name FROM semesters WHERE semester_id=".(int)$r['semester_id'])->fetchColumn();
              echo htmlspecialchars($semName);
              ?>
            </td>
            <td data-label="Subject"><?= htmlspecialchars($r['subject_name']) ?></td>
            <td data-label="Course Code"><?= htmlspecialchars($r['course_code']) ?></td>
            <td data-label="Department"><?= htmlspecialchars($r['department_name'] ?? 'N/A') ?></td>
            <td data-label="Course"><?= htmlspecialchars($r['course_display'] ?? 'N/A') ?></td>
            <td data-label="Section"><?= htmlspecialchars($r['section']) ?></td>
            <td data-label="File">
              <?php if ($r['grade_file']): ?>
                <a href="../download_grade.php?id=<?= $r['grade_id'] ?>" target="_blank" class="teacher-upload-file-link">
                  <i class="bi bi-file-earmark-excel"></i>
                  <?= htmlspecialchars($r['grade_file']) ?>
                </a>
              <?php else: ?>
                <span class="teacher-upload-na">N/A</span>
              <?php endif; ?>
            </td>
            <td data-label="Uploaded At">
              <span class="teacher-upload-date"><?= date('M d, Y', strtotime($r['uploaded_at'])) ?></span>
              <span class="teacher-upload-time"><?= date('h:i A', strtotime($r['uploaded_at'])) ?></span>
            </td>
            <td data-label="Actions">
              <div class="teacher-upload-action-btns">
                <button class="teacher-upload-btn-edit edit-btn" data-id="<?= $r['grade_id'] ?>" title="Edit">
                  <i class="bi bi-pencil-square"></i>
                </button>
                <button class="teacher-upload-btn-delete delete-btn" data-id="<?= $r['grade_id'] ?>" title="Delete">
                  <i class="bi bi-trash3"></i>
                </button>
              </div>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div class="teacher-upload-empty">
      <i class="bi bi-inbox"></i>
      <p>No uploads yet.</p>
    </div>
  <?php endif; ?>
</div>
<?php
  exit;
}
// ========== END TABLE-ONLY AJAX RELOAD SUPPORT ==========
?>

<div class="teacher-upload-container">
  <!-- Page Header -->
  <div class="teacher-upload-header">
    <div class="teacher-upload-title-group">
      <i class="bi bi-cloud-upload"></i>
      <h2>Upload Grade File</h2>
    </div>
    <p class="teacher-upload-subtitle">Submit official grade records for your handled subjects</p>
  </div>

  <!-- Upload Form Card -->
  <div class="teacher-upload-card teacher-upload-form-card">
    <div class="teacher-upload-card-body">
      <form id="gradeUploadForm" enctype="multipart/form-data" autocomplete="off">
        <div class="teacher-upload-form-grid">
          <!-- Semester -->
          <div class="teacher-upload-form-group">
            <label for="semester" class="teacher-upload-label">
              Semester <span class="teacher-upload-required">*</span>
            </label>
            <div class="teacher-upload-select-wrapper">
              <select class="teacher-upload-select" id="semester" name="semester" required>
                <option value="">Select Semester</option>
                <?php 
                $semesters->execute();
                while($sem = $semesters->fetch(PDO::FETCH_ASSOC)): ?>
                  <option value="<?= $sem['semester_id'] ?>"><?= htmlspecialchars($sem['semester_name']) ?></option>
                <?php endwhile; ?>
              </select>
              <i class="bi bi-chevron-down teacher-upload-select-icon"></i>
            </div>
          </div>

          <!-- Subject Name -->
          <div class="teacher-upload-form-group">
            <label for="subject" class="teacher-upload-label">
              Subject Name <span class="teacher-upload-required">*</span>
            </label>
            <input 
              type="text" 
              class="teacher-upload-input" 
              id="subject" 
              name="subject" 
              maxlength="100" 
              required 
              placeholder="e.g. Mobile Development"
            >
          </div>

          <!-- Course Code -->
          <div class="teacher-upload-form-group">
            <label for="course_code" class="teacher-upload-label">
              Course Code <span class="teacher-upload-required">*</span>
            </label>
            <input 
              type="text" 
              class="teacher-upload-input" 
              id="course_code" 
              name="course_code" 
              maxlength="50" 
              required 
              placeholder="e.g. MOBDEV 223"
            >
          </div>

          <!-- Department -->
          <div class="teacher-upload-form-group">
            <label for="department" class="teacher-upload-label">
              Department <span class="teacher-upload-required">*</span>
            </label>
            <div class="teacher-upload-select-wrapper">
              <select class="teacher-upload-select" id="department" name="department" required>
                <option value="">Select Department</option>
                <?php 
                $departments->execute([$teacher_campus_id]);
                while($dept = $departments->fetch(PDO::FETCH_ASSOC)): ?>
                  <option value="<?= $dept['department_id'] ?>"><?= htmlspecialchars($dept['department_name']) ?></option>
                <?php endwhile; ?>
              </select>
              <i class="bi bi-chevron-down teacher-upload-select-icon"></i>
            </div>
          </div>

          <!-- Course (dynamically loaded based on department) -->
          <div class="teacher-upload-form-group">
            <label for="course" class="teacher-upload-label">
              Course <span class="teacher-upload-required">*</span>
            </label>
            <div class="teacher-upload-select-wrapper">
              <select class="teacher-upload-select" id="course" name="course" required disabled>
                <option value="">Select Department First</option>
              </select>
              <i class="bi bi-chevron-down teacher-upload-select-icon"></i>
            </div>
          </div>

          <!-- Section -->
          <div class="teacher-upload-form-group">
            <label for="section" class="teacher-upload-label">
              Year And Section <span class="teacher-upload-required">*</span>
            </label>
            <input 
              type="text" 
              class="teacher-upload-input" 
              id="section" 
              name="section" 
              maxlength="50" 
              required 
              placeholder="e.g. 1A, 2B, 3C"
            >
          </div>

          <!-- Grade File -->
          <div class="teacher-upload-form-group teacher-upload-file-group">
            <label for="grade_file" class="teacher-upload-label">
              Grade File <span class="teacher-upload-required">*</span>
            </label>
            <div class="teacher-upload-file-input-wrapper">
              <input 
                type="file" 
                class="teacher-upload-file-input" 
                id="grade_file" 
                name="grade_file" 
                accept=".xlsx,.xls,.pdf" 
                required
              >
              <label for="grade_file" class="teacher-upload-file-label">
                <i class="bi bi-paperclip"></i>
                <span class="teacher-upload-file-text">Choose file</span>
              </label>
            </div>
            <small class="teacher-upload-hint">Accepted: XLSX, XLS, PDF (max 5MB)</small>
          </div>
        </div>

        <!-- Submit Button -->
        <div class="teacher-upload-form-actions">
          <button type="submit" class="teacher-upload-btn-submit">
            <i class="bi bi-upload"></i>
            <span>Upload Grade File</span>
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Recent Uploads Table -->
  <div id="recentUploadsTable">
    <div class="teacher-upload-card">
      <div class="teacher-upload-card-header">
        <i class="bi bi-clock-history"></i>
        <span>Recent Grade Uploads</span>
      </div>
      <div class="teacher-upload-card-body">
        <?php if ($uploads->rowCount() > 0): ?>
          <div class="teacher-upload-table-wrapper">
            <table class="teacher-upload-table">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Semester</th>
                  <th>Subject</th>
                  <th>Course Code</th>
                  <th>Department</th>
                  <th>Course</th>
                  <th>Section</th>
                  <th>File</th>
                  <th>Uploaded At</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php $i=1; while($r = $uploads->fetch(PDO::FETCH_ASSOC)): ?>
                <tr>
                  <td data-label="#"><?= $i++ ?></td>
                  <td data-label="Semester">
                    <?php
                    $semName = $conn->query("SELECT semester_name FROM semesters WHERE semester_id=".(int)$r['semester_id'])->fetchColumn();
                    echo htmlspecialchars($semName);
                    ?>
                  </td>
                  <td data-label="Subject"><?= htmlspecialchars($r['subject_name']) ?></td>
                  <td data-label="Course Code"><?= htmlspecialchars($r['course_code']) ?></td>
                  <td data-label="Department"><?= htmlspecialchars($r['department_name'] ?? 'N/A') ?></td>
                  <td data-label="Course"><?= htmlspecialchars($r['course_display'] ?? 'N/A') ?></td>
                  <td data-label="Section"><?= htmlspecialchars($r['section']) ?></td>
                  <td data-label="File">
                    <?php if ($r['grade_file']): ?>
                      <a href="../download_grade.php?id=<?= $r['grade_id'] ?>" target="_blank" class="teacher-upload-file-link">
                        <i class="bi bi-file-earmark-excel"></i>
                        <?= htmlspecialchars($r['grade_file']) ?>
                      </a>
                    <?php else: ?>
                      <span class="teacher-upload-na">N/A</span>
                    <?php endif; ?>
                  </td>
                  <td data-label="Uploaded At">
                    <span class="teacher-upload-date"><?= date('M d, Y', strtotime($r['uploaded_at'])) ?></span>
                    <span class="teacher-upload-time"><?= date('h:i A', strtotime($r['uploaded_at'])) ?></span>
                  </td>
                  <td data-label="Actions">
                    <div class="teacher-upload-action-btns">
                      <button class="teacher-upload-btn-edit edit-btn" data-id="<?= $r['grade_id'] ?>" title="Edit">
                        <i class="bi bi-pencil-square"></i>
                      </button>
                      <button class="teacher-upload-btn-delete delete-btn" data-id="<?= $r['grade_id'] ?>" title="Delete">
                        <i class="bi bi-trash3"></i>
                      </button>
                    </div>
                  </td>
                </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="teacher-upload-empty">
            <i class="bi bi-inbox"></i>
            <p>No uploads yet.</p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editGradeModal" tabindex="-1" aria-labelledby="editGradeModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <form id="editGradeForm" enctype="multipart/form-data">
      <div class="modal-content teacher-upload-modal">
        <div class="modal-header teacher-upload-modal-header">
          <h5 class="modal-title" id="editGradeModalLabel">
            <i class="bi bi-pencil-square me-2"></i>Edit Grade Upload
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body teacher-upload-modal-body">
          <input type="hidden" name="grade_id" id="edit_grade_id">
          
          <div class="teacher-upload-modal-grid">
            <div class="teacher-upload-form-group">
              <label for="edit_semester" class="teacher-upload-label">Semester</label>
              <div class="teacher-upload-select-wrapper">
                <select class="teacher-upload-select" id="edit_semester" name="semester" required>
                  <?php
                  $semesters2 = $conn->query("SELECT semester_id, semester_name FROM semesters ORDER BY semester_id DESC");
                  while($sem = $semesters2->fetch(PDO::FETCH_ASSOC)): ?>
                    <option value="<?= $sem['semester_id'] ?>"><?= htmlspecialchars($sem['semester_name']) ?></option>
                  <?php endwhile; ?>
                </select>
                <i class="bi bi-chevron-down teacher-upload-select-icon"></i>
              </div>
            </div>

            <div class="teacher-upload-form-group">
              <label for="edit_subject" class="teacher-upload-label">Subject Name</label>
              <input type="text" class="teacher-upload-input" id="edit_subject" name="subject" required>
            </div>

            <div class="teacher-upload-form-group">
              <label for="edit_course_code" class="teacher-upload-label">Course Code</label>
              <input type="text" class="teacher-upload-input" id="edit_course_code" name="course_code" required>
            </div>

            <div class="teacher-upload-form-group">
              <label for="edit_department" class="teacher-upload-label">Department</label>
              <div class="teacher-upload-select-wrapper">
                <select class="teacher-upload-select" id="edit_department" name="department" required>
                  <?php 
                  $departments2 = $conn->prepare("SELECT department_id, department_name FROM departments WHERE campus_id = ? ORDER BY department_name ASC");
                  $departments2->execute([$teacher_campus_id]);
                  while($dept = $departments2->fetch(PDO::FETCH_ASSOC)): ?>
                    <option value="<?= $dept['department_id'] ?>"><?= htmlspecialchars($dept['department_name']) ?></option>
                  <?php endwhile; ?>
                </select>
                <i class="bi bi-chevron-down teacher-upload-select-icon"></i>
              </div>
            </div>

            <div class="teacher-upload-form-group">
              <label for="edit_course" class="teacher-upload-label">Course</label>
              <div class="teacher-upload-select-wrapper">
                <select class="teacher-upload-select" id="edit_course" name="course" required>
                  <option value="">Select Department First</option>
                </select>
                <i class="bi bi-chevron-down teacher-upload-select-icon"></i>
              </div>
            </div>

            <div class="teacher-upload-form-group">
              <label for="edit_section" class="teacher-upload-label">Section</label>
              <input type="text" class="teacher-upload-input" id="edit_section" name="section" required>
            </div>
          </div>
          
          <div class="teacher-upload-form-group">
            <label for="edit_grade_file" class="teacher-upload-label">Replace File (optional)</label>
            <div class="teacher-upload-file-input-wrapper">
              <input type="file" class="teacher-upload-file-input" id="edit_grade_file" name="grade_file" accept=".xlsx,.xls,.pdf">
              <label for="edit_grade_file" class="teacher-upload-file-label">
                <i class="bi bi-paperclip"></i>
                <span class="teacher-upload-file-text">Choose new file</span>
              </label>
            </div>
            <small class="teacher-upload-hint">Leave blank to keep current file.</small>
          </div>
        </div>
        <div class="modal-footer teacher-upload-modal-footer">
          <button type="button" class="teacher-upload-btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="teacher-upload-btn-submit">
            <i class="bi bi-check-circle"></i>
            Save Changes
          </button>
        </div>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="script/upload.js"></script>