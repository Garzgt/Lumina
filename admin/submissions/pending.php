<?php
require_once "../../auth.php";
require_once "../../config/db.php";

if ($_SESSION['role'] !== 'admin') {
  header("Location: ../../index.php");
  exit;
}

$stmt = $conn->query("
  SELECT s.submission_id, s.status, s.created_at,
         u.full_name,
         se.semester_name,
         c.course_id, c.course_code,
         d.department_id, d.department_name,
         cp.campus_id, cp.campus_name
    FROM submissions s
    JOIN users u ON s.student_id = u.user_id
    JOIN semesters se ON s.semester_id = se.semester_id
    LEFT JOIN courses c ON u.course_id = c.course_id
    LEFT JOIN departments d ON u.department_id = d.department_id
    LEFT JOIN campuses cp ON u.campus_id = cp.campus_id
   WHERE s.status = 'pending'
   ORDER BY s.created_at DESC");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="card shadow-sm border-0 rounded-4 p-3">
  <h4 class="fw-bold text-maroon mb-3">Pending Submissions</h4>

  <!-- === FILTERS === -->
  <div class="row g-3 mb-3">
    <div class="col-md-4">
      <label class="fw-semibold small text-maroon">Campus</label>
      <select id="filterCampus" class="form-select form-select-sm">
        <option value="">All Campuses</option>
      </select>
    </div>
    <div class="col-md-4">
      <label class="fw-semibold small text-maroon">Department</label>
      <select id="filterDepartment" class="form-select form-select-sm">
        <option value="">All Departments</option>
      </select>
    </div>
    <div class="col-md-4">
      <label class="fw-semibold small text-maroon">Course</label>
      <select id="filterCourse" class="form-select form-select-sm">
        <option value="">All Courses</option>
      </select>
    </div>
  </div>

  <!-- === TABLE === -->
  <div class="table-responsive">
    <table id="pendingTable" class="table table-hover align-middle small">
      <thead class="table-maroon text-white">
        <tr>
          <th>#</th>
          <th>Student</th>
          <th>Course Code</th>
          <th>Semester</th>
          <th>Date</th>
          <th>Status</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php $i=1; foreach($rows as $r): ?>
          <tr data-id="<?= $r['submission_id'] ?>"
              data-campus-id="<?= $r['campus_id'] ?>"
              data-dept-id="<?= $r['department_id'] ?>"
              data-course-id="<?= $r['course_id'] ?>">
            <td><?= $i++ ?></td>
            <td><?= htmlspecialchars($r['full_name']) ?></td>
            <td><?= htmlspecialchars($r['course_code']) ?></td>
            <td><?= htmlspecialchars($r['semester_name']) ?></td>
            <td><?= date('M d, Y', strtotime($r['created_at'])) ?></td>
            <td><span class="badge bg-warning text-dark">Pending</span></td>
            <td>
              <button class="btn btn-outline-maroon btn-sm compare-btn"
                      data-id="<?= $r['submission_id'] ?>">
                <i class="bi bi-eye"></i> Compare Grades
              </button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- === MODAL === -->
<div class="modal fade" id="compareModal" tabindex="-1">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header bg-maroon text-white">
        <h5 class="modal-title fw-semibold">Grade Comparison</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="compareBody">
        <div class="text-center p-5">
          <div class="spinner-border text-maroon"></div>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="../script/pending.js"></script>