<?php
// ✅ Prevent browser caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

require_once "../../auth.php";
require_once "../../config/db.php";

if ($_SESSION['role'] !== 'admin') {
  header("Location: ../../index.php");
  exit;
}

// ✅ Fetch verified achievers - only verified students
$stmt = $conn->query("
  SELECT s.submission_id, s.status, s.created_at, s.gwa,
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
   WHERE s.status = 'approved'
     AND u.is_verified = 1
     AND u.role = 'student'
   ORDER BY s.created_at DESC");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="verified-container">
  
  <!-- Header -->
  <div class="verified-header">
    <div class="verified-title-section">
      <div class="verified-icon">
        <i class="bi bi-award-fill"></i>
      </div>
      <div class="verified-title-text">
        <h2 class="verified-main-title">Verified Achievers</h2>
        <p class="verified-subtitle">Approved academic achievers and their records</p>
      </div>
    </div>
    <div class="verified-count-badge">
      <i class="bi bi-patch-check-fill"></i>
      <span id="verifiedCount"><?= count($rows) ?></span> Verified
    </div>
  </div>

  <!-- ✅ Performance Notice for Large Dataset -->
  <?php if(count($rows) > 100): ?>
  <div class="alert alert-info alert-dismissible fade show mx-3" role="alert">
    <i class="bi bi-info-circle"></i>
    <strong>Performance Tip:</strong> You have <?= count($rows) ?> verified achievers. 
    Use filters and pagination below to improve loading speed.
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
  <?php endif; ?>

  <!-- Filters -->
  <div class="verified-filters-card">
    <div class="verified-filters-horizontal">
      
      <!-- 🔍 Search Bar -->
      <div class="verified-filter-item">
        <label class="verified-filter-label">
          <i class="bi bi-search"></i> Search
        </label>
        <input 
          type="text" 
          id="searchInput" 
          class="verified-filter-select verified-search-input" 
          placeholder="Search by name, course, semester, or GWA..."
          autocomplete="off"
        >
      </div>
      
      <!-- Campus Filter -->
      <div class="verified-filter-item">
        <label class="verified-filter-label">
          <i class="bi bi-building"></i> Campus
        </label>
        <select id="filterCampus" class="verified-filter-select">
          <option value="">All Campuses</option>
          <!-- Populated by JavaScript -->
        </select>
      </div>
      
      <!-- Department Filter -->
      <div class="verified-filter-item">
        <label class="verified-filter-label">
          <i class="bi bi-diagram-3"></i> Department
        </label>
        <select id="filterDepartment" class="verified-filter-select" disabled>
          <option value="">All Departments</option>
        </select>
      </div>
      
      <!-- Course Filter -->
      <div class="verified-filter-item">
        <label class="verified-filter-label">
          <i class="bi bi-journal-bookmark"></i> Course
        </label>
        <select id="filterCourse" class="verified-filter-select" disabled>
          <option value="">All Courses</option>
        </select>
      </div>

      <!-- ✅ Clear Filters Button -->
      <div class="verified-filter-item">
        <button id="clearFilters" class="btn btn-sm btn-outline-secondary">
          <i class="bi bi-x-circle"></i> Clear
        </button>
      </div>
      
    </div>
  </div>

  <!-- Table Card -->
  <div class="verified-table-card">
    <!-- ✅ Loading Overlay -->
    <div id="tableLoading" class="verified-loading-overlay" style="display: none;">
      <div class="spinner-border text-success" role="status">
        <span class="visually-hidden">Loading...</span>
      </div>
    </div>

    <div class="verified-table-wrapper">
      <table id="verifiedTable" class="verified-data-table">
        <thead>
          <tr>
            <th class="verified-col-num">#</th>
            <th class="verified-col-student">
              Student Name
              <i class="bi bi-arrow-down-up sort-icon" data-sort="name"></i>
            </th>
            <th class="verified-col-course">
              Course Code
              <i class="bi bi-arrow-down-up sort-icon" data-sort="course"></i>
            </th>
            <th class="verified-col-semester">
              Semester
              <i class="bi bi-arrow-down-up sort-icon" data-sort="semester"></i>
            </th>
            <th class="verified-col-gwa">
              GWA
              <i class="bi bi-arrow-down-up sort-icon" data-sort="gwa"></i>
            </th>
            <th class="verified-col-date">
              Date Verified
              <i class="bi bi-arrow-down-up sort-icon" data-sort="date"></i>
            </th>
            <th class="verified-col-status">Status</th>
            <th class="verified-col-action">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if(count($rows) > 0): ?>
            <?php $i=1; foreach($rows as $r): ?>
              <tr class="verified-table-row"
                  data-id="<?= $r['submission_id'] ?>"
                  data-campus-id="<?= $r['campus_id'] ?? '' ?>"
                  data-dept-id="<?= $r['department_id'] ?? '' ?>"
                  data-course-id="<?= $r['course_id'] ?? '' ?>">
                <td class="verified-number-cell">
                  <span class="verified-row-number"><?= $i++ ?></span>
                </td>
                <td class="verified-student-cell">
                  <div class="verified-student-info">
                    <div class="verified-student-avatar">
                      <?= strtoupper(substr($r['full_name'], 0, 1)) ?>
                    </div>
                    <span class="verified-student-name" title="<?= htmlspecialchars($r['full_name']) ?>">
                      <?= htmlspecialchars($r['full_name']) ?>
                    </span>
                  </div>
                </td>
                <td class="verified-course-cell">
                  <span class="verified-course-badge" title="<?= htmlspecialchars($r['course_code'] ?? 'N/A') ?>">
                    <?= htmlspecialchars($r['course_code'] ?? 'N/A') ?>
                  </span>
                </td>
                <td class="verified-semester-cell">
                  <?= htmlspecialchars($r['semester_name']) ?>
                </td>
                <td class="verified-gwa-cell">
                  <span class="verified-gwa-badge"><?= number_format($r['gwa'], 2) ?></span>
                </td>
                <td class="verified-date-cell" data-date="<?= $r['created_at'] ?>">
                  <i class="bi bi-calendar-check"></i>
                  <?= date('M d, Y', strtotime($r['created_at'])) ?>
                  <small class="text-muted d-block">
                    <?= date('h:i A', strtotime($r['created_at'])) ?>
                  </small>
                </td>
                <td class="verified-status-cell">
                  <span class="verified-status-badge">
                    <i class="bi bi-check-circle-fill"></i>
                    Verified
                  </span>
                </td>
                <td class="verified-action-cell">
                  <button class="verified-view-btn view-btn"
                          data-id="<?= $r['submission_id'] ?>"
                          title="View achiever details">
                    <i class="bi bi-eye"></i>
                    <span>View</span>
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="8" class="verified-empty-state">
                <div class="verified-empty-content">
                  <div class="verified-empty-icon">
                    <i class="bi bi-inbox"></i>
                  </div>
                  <h4>No Verified Achievers</h4>
                  <p>No submissions have been approved yet</p>
                </div>
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    
    <!-- 📄 Pagination Controls -->
    <div class="verified-pagination">
      <div class="verified-pagination-info">
        Showing <span id="showingStart">1</span> to 
        <span id="showingEnd"><?= min(25, count($rows)) ?></span> of 
        <span id="totalRows"><?= count($rows) ?></span> entries
      </div>
      <div class="verified-pagination-controls">
        <button id="btnFirst" class="verified-page-btn" title="First Page" disabled>
          <i class="bi bi-chevron-double-left"></i>
        </button>
        <button id="btnPrev" class="verified-page-btn" title="Previous" disabled>
          <i class="bi bi-chevron-left"></i>
        </button>
        <span class="verified-page-number">
          Page <span id="currentPage">1</span> of 
          <span id="totalPages"><?= ceil(count($rows) / 25) ?: 1 ?></span>
        </span>
        <button id="btnNext" class="verified-page-btn" title="Next" <?= count($rows) <= 25 ? 'disabled' : '' ?>>
          <i class="bi bi-chevron-right"></i>
        </button>
        <button id="btnLast" class="verified-page-btn" title="Last Page" <?= count($rows) <= 25 ? 'disabled' : '' ?>>
          <i class="bi bi-chevron-double-right"></i>
        </button>
      </div>
      <div class="verified-pagination-size">
        <label>Rows per page:</label>
        <select id="rowsPerPage" class="verified-page-select">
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
  <div class="verified-export-section mt-3">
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

<!-- === VIEW MODAL === -->
<div class="modal fade" id="viewModal" tabindex="-1" aria-labelledby="viewModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content verified-modal-content">
      <div class="modal-header verified-modal-header">
        <h5 class="modal-title verified-modal-title" id="viewModalLabel">
          <i class="bi bi-person-vcard-fill"></i>
          Achiever Details
        </h5>
        <button type="button" class="btn-close verified-modal-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body verified-modal-body" id="viewBody">
        <div class="verified-loading">
          <div class="verified-spinner"></div>
          <p>Loading achiever details...</p>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ✅ Additional CSS for optimizations -->
<style>
.verified-loading-overlay {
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
  color: #FFD700;
}

.verified-export-section {
  display: flex;
  gap: 10px;
  padding: 0 15px;
}

#clearFilters {
  margin-top: 24px;
  white-space: nowrap;
}

/* Performance optimization */
.verified-table-wrapper {
  position: relative;
  min-height: 400px;
}

/* Smooth row transitions */
.verified-table-row {
  transition: opacity 0.2s ease;
}

.verified-table-row.hiding {
  opacity: 0;
}

/* Disabled dropdown visual feedback */
.verified-filter-select:disabled {
  opacity: 0.6;
  cursor: not-allowed;
  background-color: #f5f5f5;
  border-color: #ddd;
}

.verified-filter-select:disabled:hover {
  border-color: #ddd;
}

/* Responsive adjustments */
@media (max-width: 1200px) {
  .verified-filters-horizontal {
    flex-wrap: wrap;
  }
  
  .verified-filter-item {
    flex: 1 1 45%;
    min-width: 200px;
  }
}

@media (max-width: 768px) {
  .verified-filter-item {
    flex: 1 1 100%;
  }
  
  .verified-pagination {
    flex-direction: column;
    gap: 15px;
    align-items: center;
  }
  
  .verified-export-section {
    flex-wrap: wrap;
    justify-content: center;
  }
}
</style>

<script src="../script/verified.js?v=<?= time() ?>"></script>