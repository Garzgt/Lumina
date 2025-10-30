<?php
include '../config/db.php';
$campuses = $conn->query("SELECT campus_id,campus_name FROM campuses ORDER BY campus_name")->fetchAll(PDO::FETCH_ASSOC);
$semesters = $conn->query("SELECT semester_id,semester_name FROM semesters ORDER BY start_date DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="rep-container">
  
  <!-- Header -->
  <div class="rep-header">
    <div class="rep-title-section">
      <div class="rep-icon">
        <i class="bi bi-file-earmark-text-fill"></i>
      </div>
      <div class="rep-title-text">
        <h2 class="rep-main-title">Reports</h2>
        <p class="rep-subtitle">Generate and export academic reports</p>
      </div>
    </div>
    <div class="rep-header-actions">
      <button class="rep-quick-btn" id="quickAchieversBtn" type="button">
        <i class="bi bi-trophy-fill"></i>
        Quick Achievers Report
      </button>
    </div>
  </div>

  <!-- Filters Card -->
  <div class="rep-filters-card">
    <div class="rep-filters-header">
      <i class="bi bi-funnel-fill"></i>
      <span>Report Filters</span>
    </div>
    
    <div class="rep-filters-grid">
      
      <!-- Campus -->
      <div class="rep-filter-item">
        <label class="rep-filter-label">
          <i class="bi bi-building"></i>
          Campus
        </label>
        <select id="reportCampus" class="rep-filter-select">
          <option value="all">All Campuses</option>
          <?php foreach($campuses as $c): ?>
            <option value="<?= $c['campus_id'] ?>"><?= htmlspecialchars($c['campus_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- Department -->
      <div class="rep-filter-item">
        <label class="rep-filter-label">
          <i class="bi bi-diagram-3"></i>
          Department
        </label>
        <select id="reportDepartment" class="rep-filter-select">
          <option value="all">All Departments</option>
        </select>
      </div>

      <!-- Course -->
      <div class="rep-filter-item">
        <label class="rep-filter-label">
          <i class="bi bi-journal-bookmark"></i>
          Course
        </label>
        <select id="reportCourse" class="rep-filter-select">
          <option value="all">All Courses</option>
        </select>
      </div>

      <!-- Semester -->
      <div class="rep-filter-item">
        <label class="rep-filter-label">
          <i class="bi bi-calendar3"></i>
          Semester
        </label>
        <select id="reportSemester" class="rep-filter-select">
          <option value="all">All Semesters</option>
          <?php foreach($semesters as $s): ?>
            <option value="<?= $s['semester_id'] ?>"><?= htmlspecialchars($s['semester_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- Report Type -->
      <div class="rep-filter-item rep-type-item">
        <label class="rep-filter-label">
          <i class="bi bi-file-earmark-bar-graph"></i>
          Report Type
        </label>
        <select id="reportType" class="rep-filter-select rep-type-select">
          <option value="achievers">🏆 Achievers Report</option>
          <option value="submissions">📝 Submissions Report</option>
          <option value="students">👥 Students Report</option>
          <option value="teachers">👨‍🏫 Teachers Report</option>
        </select>
      </div>

    </div>

    <!-- Action Buttons -->
    <div class="rep-actions-section">
      <button class="rep-btn-generate" id="generateReportBtn" type="button">
        <i class="bi bi-bar-chart-line-fill"></i>
        Generate Report
      </button>
      <div class="rep-export-group">
        <button class="rep-btn-export rep-export-pdf" id="exportPdfBtn" type="button">
          <i class="bi bi-file-earmark-pdf-fill"></i>
          Export PDF
        </button>
        <button class="rep-btn-export rep-export-csv" id="exportCsvBtn" type="button">
          <i class="bi bi-file-earmark-spreadsheet-fill"></i>
          Export CSV
        </button>
      </div>
    </div>
  </div>

  <!-- Results Table -->
  <div class="rep-table-card">
    <div class="rep-table-header">
      <h3 class="rep-table-title">Report Results</h3>
      <div class="rep-table-info" id="reportInfo" style="display:none;">
        <span class="rep-info-badge">
          <i class="bi bi-info-circle-fill"></i>
          <span id="reportRowCount">0</span> records found
        </span>
      </div>
    </div>
    
    <div class="rep-table-wrapper">
      <table class="rep-data-table">
        <thead>
          <tr>
            <th class="rep-col-num">#</th>
            <th class="rep-col-name">Name</th>
            <th class="rep-col-course">Course / Department</th>
            <th class="rep-col-semester">Semester</th>
            <th class="rep-col-gwa">GWA / Status</th>
            <th class="rep-col-remarks">Remarks / Rank</th>
          </tr>
        </thead>
        <tbody id="reportBody">
          <tr>
            <td colspan="6" class="rep-empty-state">
              <div class="rep-empty-content">
                <div class="rep-empty-icon">
                  <i class="bi bi-bar-chart-line"></i>
                </div>
                <h4>No Report Generated</h4>
                <p>Select filters and click "Generate Report" to view data</p>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

</div>

<script src="script/reports.js"></script>