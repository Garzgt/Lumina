<?php
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

require_once "../../auth.php";
require_once "../../config/db.php";

if ($_SESSION['role'] !== 'admin') {
  header("Location: ../../index.php");
  exit;
}

// ✅ NEW - only verified active students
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
     AND u.is_verified = 1
     AND u.role = 'student'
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

  <!-- ✅ Performance Notice for Large Dataset -->
  <?php if(count($rows) > 100): ?>
  <div class="alert alert-info alert-dismissible fade show mx-3" role="alert">
    <i class="bi bi-info-circle"></i>
    <strong>Performance Tip:</strong> You have <?= count($rows) ?> pending submissions. 
    Use filters and pagination below to improve loading speed.
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
  <?php endif; ?>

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
          autocomplete="off"
        >
      </div>
      
      <!-- Campus Filter -->
      <div class="pending-filter-item">
        <label class="pending-filter-label">
          <i class="bi bi-building"></i> Campus
        </label>
        <select id="filterCampus" class="pending-filter-select">
          <option value="">All Campuses</option>
          <!-- Populated by JavaScript -->
        </select>
      </div>
      
      <!-- Department Filter -->
      <div class="pending-filter-item">
        <label class="pending-filter-label">
          <i class="bi bi-diagram-3"></i> Department
        </label>
        <select id="filterDepartment" class="pending-filter-select" disabled>
          <option value="">All Departments</option>
        </select>
      </div>
      
      <!-- Course Filter -->
      <div class="pending-filter-item">
        <label class="pending-filter-label">
          <i class="bi bi-journal-bookmark"></i> Course
        </label>
        <select id="filterCourse" class="pending-filter-select" disabled>
          <option value="">All Courses</option>
        </select>
      </div>

      <!-- ✅ Clear Filters Button -->
      <div class="pending-filter-item">
        <button id="clearFilters" class="btn btn-sm btn-outline-secondary">
          <i class="bi bi-x-circle"></i> Clear
        </button>
      </div>
      
    </div>
  </div>

  <!-- Table Card -->
  <div class="pending-table-card">
    <!-- ✅ Loading Overlay -->
    <div id="tableLoading" class="pending-loading-overlay" style="display: none;">
      <div class="spinner-border text-maroon" role="status">
        <span class="visually-hidden">Loading...</span>
      </div>
    </div>

    <div class="pending-table-wrapper">
      <table id="pendingTable" class="pending-data-table">
        <thead>
          <tr>
            <th class="pending-col-num">#</th>
            <th class="pending-col-student">
              Student Name
              <i class="bi bi-arrow-down-up sort-icon" data-sort="name"></i>
            </th>
            <th class="pending-col-course">
              Course Code
              <i class="bi bi-arrow-down-up sort-icon" data-sort="course"></i>
            </th>
            <th class="pending-col-semester">
              Semester
              <i class="bi bi-arrow-down-up sort-icon" data-sort="semester"></i>
            </th>
            <th class="pending-col-date">
              Date Submitted
              <i class="bi bi-arrow-down-up sort-icon" data-sort="date"></i>
            </th>
            <th class="pending-col-status">Status</th>
            <th class="pending-col-action">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if(count($rows) > 0): ?>
            <?php $i=1; foreach($rows as $r): ?>
              <tr class="pending-table-row"
                  data-id="<?= $r['submission_id'] ?>"
                  data-campus-id="<?= $r['campus_id'] ?? '' ?>"
                  data-dept-id="<?= $r['department_id'] ?? '' ?>"
                  data-course-id="<?= $r['course_id'] ?? '' ?>">
                <td class="pending-number-cell">
                  <span class="pending-row-number"><?= $i++ ?></span>
                </td>
                <td class="pending-student-cell">
                  <div class="pending-student-info">
                    <div class="pending-student-avatar">
                      <?= strtoupper(substr($r['full_name'], 0, 1)) ?>
                    </div>
                    <span class="pending-student-name" title="<?= htmlspecialchars($r['full_name']) ?>">
                      <?= htmlspecialchars($r['full_name']) ?>
                    </span>
                  </div>
                </td>
                <td class="pending-course-cell">
                  <span class="pending-course-badge" title="<?= htmlspecialchars($r['course_code'] ?? 'N/A') ?>">
                    <?= htmlspecialchars($r['course_code'] ?? 'N/A') ?>
                  </span>
                </td>
                <td class="pending-semester-cell">
                  <?= htmlspecialchars($r['semester_name']) ?>
                </td>
                <td class="pending-date-cell" data-date="<?= $r['created_at'] ?>">
                  <i class="bi bi-calendar3"></i>
                  <?= date('M d, Y', strtotime($r['created_at'])) ?>
                  <small class="text-muted d-block">
                    <?= date('h:i A', strtotime($r['created_at'])) ?>
                  </small>
                </td>
                <td class="pending-status-cell">
                  <span class="pending-status-badge">
                    <i class="bi bi-clock-fill"></i>
                    Pending
                  </span>
                </td>
                <td class="pending-action-cell">
                  <button class="pending-compare-btn compare-btn"
                          data-id="<?= $r['submission_id'] ?>"
                          title="View and compare grades">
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
    
    <!-- 📄 Pagination Controls -->
    <div class="pending-pagination">
      <div class="pending-pagination-info">
        Showing <span id="showingStart">1</span> to 
        <span id="showingEnd"><?= min(25, count($rows)) ?></span> of 
        <span id="totalRows"><?= count($rows) ?></span> entries
      </div>
      <div class="pending-pagination-controls">
        <button id="btnFirst" class="pending-page-btn" title="First Page" disabled>
          <i class="bi bi-chevron-double-left"></i>
        </button>
        <button id="btnPrev" class="pending-page-btn" title="Previous" disabled>
          <i class="bi bi-chevron-left"></i>
        </button>
        <span class="pending-page-number">
          Page <span id="currentPage">1</span> of 
          <span id="totalPages"><?= ceil(count($rows) / 25) ?: 1 ?></span>
        </span>
        <button id="btnNext" class="pending-page-btn" title="Next" <?= count($rows) <= 25 ? 'disabled' : '' ?>>
          <i class="bi bi-chevron-right"></i>
        </button>
        <button id="btnLast" class="pending-page-btn" title="Last Page" <?= count($rows) <= 25 ? 'disabled' : '' ?>>
          <i class="bi bi-chevron-double-right"></i>
        </button>
      </div>
      <div class="pending-pagination-size">
        <label>Rows per page:</label>
        <select id="rowsPerPage" class="pending-page-select">
          <option value="10">10</option>
          <option value="25" selected>25</option>
          <option value="50">50</option>
          <option value="100">100</option>
          <option value="200">200</option>
        </select>
      </div>
    </div>
    
  </div>

  <!-- ✅ Export Options -->
  <div class="pending-export-section mt-3">
    <button id="exportCSV" class="btn btn-sm btn-outline-success">
      <i class="bi bi-file-earmark-csv"></i> Export CSV
    </button>
    <button id="exportPDF" class="btn btn-sm btn-outline-danger">
      <i class="bi bi-file-earmark-pdf"></i> Export PDF
    </button>
    <button id="printTable" class="btn btn-sm btn-outline-secondary">
      <i class="bi bi-printer"></i> Print
    </button>
  </div>
</div>

<!-- === COMPARISON MODAL === -->
<div class="modal fade" id="compareModal" tabindex="-1" aria-labelledby="compareModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content pending-modal-content">
      <div class="modal-header pending-modal-header">
        <h5 class="modal-title pending-modal-title" id="compareModalLabel">
          <i class="bi bi-files"></i>
          Grade Comparison
        </h5>
        <button type="button" class="btn-close pending-modal-close" data-bs-dismiss="modal" aria-label="Close"></button>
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

<!-- ✅ Additional CSS for optimizations -->
<style>
.pending-loading-overlay {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(255, 255, 255, 0.9);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 100;
}

.sort-icon {
  cursor: pointer;
  font-size: 0.8rem;
  opacity: 0.5;
  margin-left: 5px;
  transition: opacity 0.2s;
}

.sort-icon:hover {
  opacity: 1;
}

.sort-icon.active {
  opacity: 1;
  color: #A50000;
}

.pending-export-section {
  display: flex;
  gap: 10px;
  padding: 0 15px;
}

#clearFilters {
  margin-top: 24px;
  white-space: nowrap;
}

/* Performance optimization */
.pending-table-wrapper {
  position: relative;
  min-height: 400px;
}

/* Smooth row transitions */
.pending-table-row {
  transition: opacity 0.2s ease;
}

.pending-table-row.hiding {
  opacity: 0;
}

/* Responsive adjustments */
@media (max-width: 1200px) {
  .pending-filters-horizontal {
    flex-wrap: wrap;
  }
  
  .pending-filter-item {
    flex: 1 1 45%;
    min-width: 200px;
  }
}

@media (max-width: 768px) {
  .pending-filter-item {
    flex: 1 1 100%;
  }
  
  .pending-pagination {
    flex-direction: column;
    gap: 15px;
    align-items: center;
  }
  
  .pending-export-section {
    flex-wrap: wrap;
    justify-content: center;
  }
}
</style>

<script src="../script/pending.js?v=<?= time() ?>"></script>