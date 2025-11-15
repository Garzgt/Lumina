<?php
require_once "../../auth.php";
require_once "../../config/db.php";

if ($_SESSION['role'] !== 'admin') {
  header("Location: ../../index.php");
  exit;
}

// Fetch verified achievers (approved submissions)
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
          placeholder="Search by name, course, or semester..."
        >
      </div>
      
      <!-- Campus Filter -->
      <div class="verified-filter-item">
        <label class="verified-filter-label">
          <i class="bi bi-building"></i> Campus
        </label>
        <select id="filterCampus" class="verified-filter-select">
          <option value="">All Campuses</option>
        </select>
      </div>
      
      <!-- Department Filter -->
      <div class="verified-filter-item">
        <label class="verified-filter-label">
          <i class="bi bi-diagram-3"></i> Department
        </label>
        <select id="filterDepartment" class="verified-filter-select">
          <option value="">All Departments</option>
        </select>
      </div>
      
      <!-- Course Filter -->
      <div class="verified-filter-item">
        <label class="verified-filter-label">
          <i class="bi bi-journal-bookmark"></i> Course
        </label>
        <select id="filterCourse" class="verified-filter-select">
          <option value="">All Courses</option>
        </select>
      </div>
      
    </div>
  </div>

  <!-- Table Card -->
  <div class="verified-table-card">
    <div class="verified-table-wrapper">
      <table id="verifiedTable" class="verified-data-table">
        <thead>
          <tr>
            <th class="verified-col-num">#</th>
            <th class="verified-col-student">Student Name</th>
            <th class="verified-col-course">Course Code</th>
            <th class="verified-col-semester">Semester</th>
            <th class="verified-col-gwa">GWA</th>
            <th class="verified-col-date">Date Verified</th>
            <th class="verified-col-status">Status</th>
            <th class="verified-col-action">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if(count($rows) > 0): ?>
            <?php $i=1; foreach($rows as $r): ?>
              <tr class="verified-table-row"
                  data-id="<?= $r['submission_id'] ?>"
                  data-campus-id="<?= $r['campus_id'] ?>"
                  data-dept-id="<?= $r['department_id'] ?>"
                  data-course-id="<?= $r['course_id'] ?>">
                <td class="verified-number-cell">
                  <span class="verified-row-number"><?= $i++ ?></span>
                </td>
                <td class="verified-student-cell">
                  <div class="verified-student-info">
                    <div class="verified-student-avatar">
                      <?= strtoupper(substr($r['full_name'], 0, 1)) ?>
                    </div>
                    <span class="verified-student-name"><?= htmlspecialchars($r['full_name']) ?></span>
                  </div>
                </td>
                <td class="verified-course-cell">
                  <span class="verified-course-badge"><?= htmlspecialchars($r['course_code']) ?></span>
                </td>
                <td class="verified-semester-cell"><?= htmlspecialchars($r['semester_name']) ?></td>
                <td class="verified-gwa-cell">
                  <span class="verified-gwa-badge"><?= number_format($r['gwa'], 2) ?></span>
                </td>
                <td class="verified-date-cell">
                  <i class="bi bi-calendar-check"></i>
                  <?= date('M d, Y', strtotime($r['created_at'])) ?>
                </td>
                <td class="verified-status-cell">
                  <span class="verified-status-badge">
                    <i class="bi bi-check-circle-fill"></i>
                    Verified
                  </span>
                </td>
                <td class="verified-action-cell">
                  <button class="verified-view-btn view-btn"
                          data-id="<?= $r['submission_id'] ?>">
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
        Showing <span id="showingStart">0</span> to <span id="showingEnd">0</span> of <span id="totalRows">0</span> entries
      </div>
      <div class="verified-pagination-controls">
        <button id="btnFirst" class="verified-page-btn" title="First Page">
          <i class="bi bi-chevron-double-left"></i>
        </button>
        <button id="btnPrev" class="verified-page-btn" title="Previous">
          <i class="bi bi-chevron-left"></i>
        </button>
        <span class="verified-page-number">
          Page <span id="currentPage">1</span> of <span id="totalPages">1</span>
        </span>
        <button id="btnNext" class="verified-page-btn" title="Next">
          <i class="bi bi-chevron-right"></i>
        </button>
        <button id="btnLast" class="verified-page-btn" title="Last Page">
          <i class="bi bi-chevron-double-right"></i>
        </button>
      </div>
      <div class="verified-pagination-size">
        <label>Rows per page:</label>
        <select id="rowsPerPage" class="verified-page-select">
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
<div class="modal fade" id="viewModal" tabindex="-1">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content verified-modal-content">
      <div class="modal-header verified-modal-header">
        <h5 class="modal-title verified-modal-title">
          <i class="bi bi-person-vcard-fill"></i>
          Achiever Details
        </h5>
        <button type="button" class="btn-close verified-modal-close" data-bs-dismiss="modal"></button>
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

<script src="../script/verified.js"></script>