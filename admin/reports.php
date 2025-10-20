<?php
include '../config/db.php';
$campuses = $conn->query("SELECT campus_id,campus_name FROM campuses ORDER BY campus_name")->fetchAll(PDO::FETCH_ASSOC);
$semesters = $conn->query("SELECT semester_id,semester_name FROM semesters ORDER BY start_date DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<section id="reports-section" class="py-3">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h3 class="fw-bold text-maroon mb-0">
      <i class="bi bi-file-earmark-text me-2"></i> Reports
    </h3>
  </div>

  <!-- ============ Filters ============ -->
  <div class="card shadow-sm mb-4">
    <div class="card-body">
      <div class="row g-3 align-items-end">
        <div class="col-md-3">
          <label class="form-label fw-semibold">Campus</label>
          <select id="reportCampus" class="form-select">
            <option value="all">All Campuses</option>
            <?php foreach($campuses as $c): ?>
              <option value="<?= $c['campus_id'] ?>"><?= htmlspecialchars($c['campus_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label fw-semibold">Department</label>
          <select id="reportDepartment" class="form-select">
            <option value="all">All Departments</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label fw-semibold">Course</label>
          <select id="reportCourse" class="form-select">
            <option value="all">All Courses</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label fw-semibold">Semester</label>
          <select id="reportSemester" class="form-select">
            <option value="all">All Semesters</option>
            <?php foreach($semesters as $s): ?>
              <option value="<?= $s['semester_id'] ?>"><?= htmlspecialchars($s['semester_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label fw-semibold">Report Type</label>
          <select id="reportType" class="form-select">
            <option value="achievers">Achievers</option>
            <option value="submissions">Submissions</option>
            <option value="students">Students</option>
            <option value="teachers">Teachers</option>
          </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
          <button class="btn btn-maroon flex-fill" id="generateReportBtn"><i class="bi bi-bar-chart-line me-1"></i>Generate</button>
          <button class="btn btn-outline-secondary flex-fill" id="exportPdfBtn"><i class="bi bi-file-earmark-pdf me-1"></i>PDF</button>
          <button class="btn btn-outline-secondary flex-fill" id="exportCsvBtn"><i class="bi bi-file-earmark-spreadsheet me-1"></i>CSV</button>
        </div>
      </div>
    </div>
  </div>

  <!-- ============ Table Results ============ -->
  <div class="table-responsive shadow-sm bg-white rounded">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light text-maroon">
        <tr>
          <th>#</th>
          <th>Name</th>
          <th>Course / Dept</th>
          <th>Semester</th>
          <th>GWA / Status</th>
          <th>Remarks / Rank</th>
        </tr>
      </thead>
      <tbody id="reportBody">
        <tr><td colspan="6" class="text-center text-muted py-4">Generate a report to view data.</td></tr>
      </tbody>
    </table>
  </div>
</section>