<?php
session_start();
require_once "../config/db.php";
if ($_SESSION['role'] !== 'teacher') {
  header("Location: ../index.php");
  exit;
}
$user_id = $_SESSION['user_id'];

/* Grade Files Uploaded */
$gradeFilesUploaded = $conn->query("SELECT COUNT(*) FROM official_grades WHERE teacher_id=$user_id")->fetchColumn();

/* Recent Grade Uploads */
$recentUploads = $conn->query("
  SELECT grade_id, subject_name, grade_file, uploaded_at
  FROM official_grades
  WHERE teacher_id=$user_id
  ORDER BY uploaded_at DESC
  LIMIT 5
");

/* Last Upload */
$lastUpload = $conn->query("
  SELECT grade_id, subject_name, grade_file, uploaded_at
  FROM official_grades
  WHERE teacher_id=$user_id
  ORDER BY uploaded_at DESC
  LIMIT 1
")->fetch(PDO::FETCH_ASSOC);

/* Announcements */
$ann = $conn->query("
  SELECT message, sent_at 
  FROM notifications 
  WHERE type='announcement' 
  ORDER BY sent_at DESC 
  LIMIT 5
");
?>

<div class="teacher-dashboard container-fluid py-4">
  <div class="row mb-4">
    <div class="col-12">
      <div class="bg-maroon text-white rounded-4 p-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between shadow-sm">
        <div>
          <h2 class="fw-bold mb-1">Welcome, <?= htmlspecialchars($_SESSION['full_name'] ?? 'Teacher') ?>!</h2>
          <p class="mb-0 fs-5">This is your grade upload portal. Please upload your official grade files for the subjects you handle each semester.</p>
        </div>
        <div class="mt-3 mt-md-0">
          <a href="upload.php" class="btn btn-light text-maroon fw-bold shadow-sm px-3 py-2 ajax-link" style="font-size:1.1rem;">
            <i class="bi bi-upload me-2"></i>Upload Grade File
          </a>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-4">
    <!-- Grade Files Uploaded Card -->
    <div class="col-12 col-md-4">
      <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body d-flex align-items-center">
          <div class="icon-circle bg-maroon text-white me-3 fs-3">
            <i class="bi bi-upload"></i>
          </div>
          <div>
            <div class="text-muted small">Grade Files Uploaded</div>
            <div class="fs-2 fw-bold"><?= $gradeFilesUploaded ?></div>
          </div>
        </div>
      </div>
      <!-- Last Upload Card -->
      <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body">
          <div class="d-flex align-items-center mb-2">
            <div class="icon-circle bg-maroon text-white me-2 fs-5">
              <i class="bi bi-file-earmark-arrow-up"></i>
            </div>
            <div class="fw-semibold">Your Last Upload</div>
          </div>
          <?php if ($lastUpload): ?>
            <div>
              <div class="mb-1"><span class="fw-semibold">Subject:</span> <?= htmlspecialchars($lastUpload['subject_name']) ?></div>
              <div class="mb-1"><span class="fw-semibold">Date:</span> <?= date('M d, Y h:i A', strtotime($lastUpload['uploaded_at'])) ?></div>
              <div>
                <a href="../download_grade.php?id=<?= $lastUpload['grade_id'] ?>" target="_blank" class="btn btn-sm btn-outline-maroon px-3">
                  <i class="bi bi-eye"></i> View File
                </a>
              </div>
            </div>
          <?php else: ?>
            <div class="text-muted small">No uploads yet.</div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Recent Grade Uploads -->
    <div class="col-12 col-md-5">
      <div class="card border-0 shadow-sm rounded-4 h-100">
        <div class="card-header bg-white fw-semibold border-0 pb-0 fs-5">
          <i class="bi bi-clock-history me-2 text-maroon"></i>Recent Grade Uploads
        </div>
        <div class="card-body pt-2">
          <?php if ($recentUploads->rowCount() > 0): ?>
            <div class="table-responsive">
              <table class="table table-borderless align-middle mb-0">
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Subject</th>
                    <th>File</th>
                    <th>Uploaded At</th>
                  </tr>
                </thead>
                <tbody>
                  <?php $i=1; while($r = $recentUploads->fetch(PDO::FETCH_ASSOC)): ?>
                  <tr>
                    <td><?= $i++ ?></td>
                    <td><?= htmlspecialchars($r['subject_name']) ?></td>
                    <td>
                      <?php if ($r['grade_file']): ?>
                        <a href="../download_grade.php?id=<?= $r['grade_id'] ?>" target="_blank" class="text-maroon fw-semibold">View</a>
                      <?php else: ?>
                        <span class="text-muted">N/A</span>
                      <?php endif; ?>
                    </td>
                    <td><?= date('M d, Y h:i A', strtotime($r['uploaded_at'])) ?></td>
                  </tr>
                  <?php endwhile; ?>
                </tbody>
              </table>
            </div>
          <?php else: ?>
            <div class="text-muted small">No recent uploads.</div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Announcements -->
    <div class="col-12 col-md-3">
      <div class="card border-0 shadow-sm rounded-4 h-100">
        <div class="card-header bg-white fw-semibold border-0 pb-0 fs-5">
          <i class="bi bi-info-circle me-2 text-maroon"></i>Announcements
        </div>
        <div class="card-body pt-2">
          <ul class="list-unstyled mb-0">
            <?php if ($ann->rowCount() > 0): while($a = $ann->fetch(PDO::FETCH_ASSOC)): ?>
              <li class="mb-3">
                <i class="bi bi-megaphone-fill text-maroon"></i>
                <?= htmlspecialchars($a['message']) ?>
                <br>
                <small class="text-muted">(<?= date('M d, Y', strtotime($a['sent_at'])) ?>)</small>
              </li>
            <?php endwhile; else: ?>
              <li class="text-muted">No announcements available.</li>
            <?php endif; ?>
          </ul>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Add this to your CSS for better visuals -->
<style>
.bg-maroon { background: #A50000 !important; }
.text-maroon { color: #A50000 !important; }
.btn-outline-maroon {
  border: 1.5px solid #A50000;
  color: #A50000;
  background: #fff;
}
.btn-outline-maroon:hover, .btn-outline-maroon:focus {
  background: #A50000;
  color: #fff;
}
.icon-circle {
  width: 40px; height: 40px; border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  font-size: 1.2rem;
}
.rounded-4 { border-radius: 1.5rem !important; }
</style>