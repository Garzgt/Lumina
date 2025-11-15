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

<div class="pending-container">
  
  <!-- Header -->
  <div class="pending-header">
    <div class="pending-title-section">
      <div class="pending-icon">
        <i class="bi bi-hourglass-split"></i>
      </div>
      <div class="pending-title-text">
        <h2 class="pending-main-title">Pending Submissions</h2>
        <p class="pending-subtitle">Review and compare student grade submissions</p>
      </div>
    </div>
    <div class="pending-count-badge">
      <i class="bi bi-file-earmark-text"></i>
      <span id="pendingCount"><?= count($rows) ?></span> Pending
    </div>
  </div>

  <!-- Filters -->
  <div class="pending-filters-card">
    <div class="pending-filters-horizontal">
      
      <!-- 🔍 Search Bar -->
      <div class="pending-filter-item">
        <label class="pending-filter-label">
          <i class="bi bi-search"></i> Search
        </label>
        <input 
          type="text" 
          id="searchInput" 
          class="pending-filter-select pending-search-input" 
          placeholder="Search by name, course, or semester..."
        >
      </div>
      
      <!-- Campus Filter -->
      <div class="pending-filter-item">
        <label class="pending-filter-label">
          <i class="bi bi-building"></i> Campus
        </label>
        <select id="filterCampus" class="pending-filter-select">
          <option value="">All Campuses</option>
        </select>
      </div>
      
      <!-- Department Filter -->
      <div class="pending-filter-item">
        <label class="pending-filter-label">
          <i class="bi bi-diagram-3"></i> Department
        </label>
        <select id="filterDepartment" class="pending-filter-select">
          <option value="">All Departments</option>
        </select>
      </div>
      
      <!-- Course Filter -->
      <div class="pending-filter-item">
        <label class="pending-filter-label">
          <i class="bi bi-journal-bookmark"></i> Course
        </label>
        <select id="filterCourse" class="pending-filter-select">
          <option value="">All Courses</option>
        </select>
      </div>
      
    </div>
  </div>

  <!-- Table Card -->
  <div class="pending-table-card">
    <div class="pending-table-wrapper">
      <table id="pendingTable" class="pending-data-table">
        <thead>
          <tr>
            <th class="pending-col-num">#</th>
            <th class="pending-col-student">Student Name</th>
            <th class="pending-col-course">Course Code</th>
            <th class="pending-col-semester">Semester</th>
            <th class="pending-col-date">Date Submitted</th>
            <th class="pending-col-status">Status</th>
            <th class="pending-col-action">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if(count($rows) > 0): ?>
            <?php $i=1; foreach($rows as $r): ?>
              <tr class="pending-table-row"
                  data-id="<?= $r['submission_id'] ?>"
                  data-campus-id="<?= $r['campus_id'] ?>"
                  data-dept-id="<?= $r['department_id'] ?>"
                  data-course-id="<?= $r['course_id'] ?>">
                <td class="pending-number-cell">
                  <span class="pending-row-number"><?= $i++ ?></span>
                </td>
                <td class="pending-student-cell">
                  <div class="pending-student-info">
                    <div class="pending-student-avatar">
                      <?= strtoupper(substr($r['full_name'], 0, 1)) ?>
                    </div>
                    <span class="pending-student-name"><?= htmlspecialchars($r['full_name']) ?></span>
                  </div>
                </td>
                <td class="pending-course-cell">
                  <span class="pending-course-badge"><?= htmlspecialchars($r['course_code']) ?></span>
                </td>
                <td class="pending-semester-cell"><?= htmlspecialchars($r['semester_name']) ?></td>
                <td class="pending-date-cell">
                  <i class="bi bi-calendar3"></i>
                  <?= date('M d, Y', strtotime($r['created_at'])) ?>
                </td>
                <td class="pending-status-cell">
                  <span class="pending-status-badge">
                    <i class="bi bi-clock-fill"></i>
                    Pending
                  </span>
                </td>
                <td class="pending-action-cell">
                  <button class="pending-compare-btn compare-btn"
                          data-id="<?= $r['submission_id'] ?>">
                    <i class="bi bi-eye"></i>
                    <span>Compare</span>
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="7" class="pending-empty-state">
                <div class="pending-empty-content">
                  <div class="pending-empty-icon">
                    <i class="bi bi-inbox"></i>
                  </div>
                  <h4>No Pending Submissions</h4>
                  <p>All submissions have been reviewed</p>
                </div>
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    
    <!-- 📄 NEW: Pagination Controls -->
    <div class="pending-pagination">
      <div class="pending-pagination-info">
        Showing <span id="showingStart">0</span> to <span id="showingEnd">0</span> of <span id="totalRows">0</span> entries
      </div>
      <div class="pending-pagination-controls">
        <button id="btnFirst" class="pending-page-btn" title="First Page">
          <i class="bi bi-chevron-double-left"></i>
        </button>
        <button id="btnPrev" class="pending-page-btn" title="Previous">
          <i class="bi bi-chevron-left"></i>
        </button>
        <span class="pending-page-number">
          Page <span id="currentPage">1</span> of <span id="totalPages">1</span>
        </span>
        <button id="btnNext" class="pending-page-btn" title="Next">
          <i class="bi bi-chevron-right"></i>
        </button>
        <button id="btnLast" class="pending-page-btn" title="Last Page">
          <i class="bi bi-chevron-double-right"></i>
        </button>
      </div>
      <div class="pending-pagination-size">
        <label>Rows per page:</label>
        <select id="rowsPerPage" class="pending-page-select">
          <option value="25">25</option>
          <option value="50">50</option>
          <option value="100" selected>100</option>
          <option value="200">200</option>
        </select>
      </div>
    </div>
    
  </div>
</div>

<!-- === MODAL === -->
<div class="modal fade" id="compareModal" tabindex="-1">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content pending-modal-content">
      <div class="modal-header pending-modal-header">
        <h5 class="modal-title pending-modal-title">
          <i class="bi bi-files"></i>
          Grade Comparison
        </h5>
        <button type="button" class="btn-close pending-modal-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body pending-modal-body" id="compareBody">
        <div class="pending-loading">
          <div class="pending-spinner"></div>
          <p>Loading comparison...</p>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="../script/pending.js"></script>