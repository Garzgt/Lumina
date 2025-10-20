<?php
include '../config/db.php';

$semesters = $conn->query("SELECT * FROM semesters ORDER BY start_date DESC")
                  ->fetchAll(PDO::FETCH_ASSOC);

$today = date('Y-m-d');
$activeCount = 0;
$upcomingCount = 0;
$publishedCount = 0;

foreach ($semesters as $s) {
  if ($s['is_published']) $publishedCount++;
  if ($today < $s['submission_start']) $upcomingCount++;
  elseif ($today >= $s['submission_start'] && $today <= $s['submission_end']) $activeCount++;
}
?>

<section id="semesters-section" class="py-3">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h3 class="fw-bold text-maroon mb-0">
      <i class="bi bi-calendar3 me-2"></i> Semesters
    </h3>
    <div class="d-flex gap-2">
      <button class="btn btn-maroon" id="addSemesterBtn">
        <i class="bi bi-plus-circle me-1"></i>Add Semester
      </button>
      <button class="btn btn-secondary" id="refreshSemesters">
        <i class="bi bi-arrow-repeat me-1"></i>Refresh
      </button>
    </div>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
      <div class="card stat-card">
        <div class="card-body text-center">
          <span class="bi bi-collection fs-3 text-maroon"></span>
          <h6 class="fw-bold mt-2">Total Semesters</h6>
          <p class="fs-5 mb-0"><?= count($semesters) ?></p>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-6">
      <div class="card stat-card">
        <div class="card-body text-center">
          <span class="bi bi-calendar-check fs-3 text-maroon"></span>
          <h6 class="fw-bold mt-2">Active Submissions</h6>
          <p class="fs-5 mb-0"><?= $activeCount ?></p>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-6">
      <div class="card stat-card">
        <div class="card-body text-center">
          <span class="bi bi-megaphone fs-3 text-maroon"></span>
          <h6 class="fw-bold mt-2">Published Lists</h6>
          <p class="fs-5 mb-0"><?= $publishedCount ?></p>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-6">
      <div class="card stat-card">
        <div class="card-body text-center">
          <span class="bi bi-clock fs-3 text-maroon"></span>
          <h6 class="fw-bold mt-2">Upcoming Semesters</h6>
          <p class="fs-5 mb-0"><?= $upcomingCount ?></p>
        </div>
      </div>
    </div>
  </div>

  <div class="table-responsive shadow-sm bg-white rounded">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light text-maroon">
        <tr>
          <th>Semester Name</th>
          <th>School Year</th>
          <th>Start</th>
          <th>End</th>
          <th>Submission Start</th>
          <th>Submission End</th>
          <th>Status</th>
          <th>Published</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="semestersBody">
        <?php
          foreach ($semesters as $s):
            $status = 'Upcoming'; $badge = 'warning';
            if ($today > $s['submission_end']) { $status = 'Closed'; $badge = 'danger'; }
            elseif ($today >= $s['submission_start'] && $today <= $s['submission_end']) { $status = 'Active'; $badge = 'success'; }
        ?>
        <tr data-id="<?= $s['semester_id'] ?>">
          <td><?= htmlspecialchars($s['semester_name']) ?></td>
          <td><?= htmlspecialchars(date('Y', strtotime($s['start_date']))) ?>‑<?= htmlspecialchars(date('Y', strtotime($s['end_date']))) ?></td>
          <td><?= $s['start_date'] ?></td>
          <td><?= $s['end_date'] ?></td>
          <td><?= $s['submission_start'] ?></td>
          <td><?= $s['submission_end'] ?></td>
          <td><span class="badge bg-<?= $badge ?>"><?= $status ?></span></td>
          <td><?= $s['is_published'] ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-secondary">No</span>' ?></td>
          <td>
            <button class="btn btn-sm btn-outline-primary editSemesterBtn"><i class="bi bi-pencil-square"></i></button>
            <button class="btn btn-sm btn-outline-success publishSemesterBtn"><i class="bi bi-megaphone"></i></button>
            <button class="btn btn-sm btn-outline-danger deleteSemesterBtn"><i class="bi bi-trash"></i></button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="pt-3 small">
    <span class="badge bg-success">Active</span>
    <span class="badge bg-warning">Upcoming</span>
    <span class="badge bg-danger">Closed</span>
    <span class="badge bg-secondary">Publish / Delete</span>
  </div>

  <div class="modal fade" id="semesterModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <form id="semesterForm">
          <div class="modal-header bg-maroon text-white">
            <h5 class="modal-title">Add / Edit Semester</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <input type="hidden" name="semester_id" id="semesterId">
            <div class="mb-2">
              <label class="form-label fw-semibold">Semester Name</label>
              <input type="text" class="form-control" name="semester_name" required>
            </div>
            <div class="mb-2">
              <label class="form-label fw-semibold">School Year</label>
              <input type="text" class="form-control" name="school_year" placeholder="2025‑2026" required>
            </div>
            <div class="row g-2">
              <div class="col-md-6">
                <label class="form-label fw-semibold">Start Date</label>
                <input type="date" class="form-control" name="start_date" required>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">End Date</label>
                <input type="date" class="form-control" name="end_date" required>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">Submission Start</label>
                <input type="date" class="form-control" name="submission_start" required>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">Submission End</label>
                <input type="date" class="form-control" name="submission_end" required>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="submit" class="btn btn-maroon"><i class="bi bi-save me-1"></i>Save</button>
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</section>