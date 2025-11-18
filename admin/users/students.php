<?php
include '../../config/db.php';

// Get all students with related data
$sql = "
  SELECT u.user_id, u.full_name, u.email, u.is_verified,
         c.course_id, c.course_name,
         d.department_id, d.department_name,
         cp.campus_id, cp.campus_name
    FROM users u
    LEFT JOIN courses c ON u.course_id=c.course_id
    LEFT JOIN departments d ON u.department_id=d.department_id
    LEFT JOIN campuses cp ON u.campus_id=cp.campus_id
   WHERE u.role='student'
   ORDER BY cp.campus_name, d.department_name, u.full_name";
$rows = $conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="stu-container">
  
  <!-- Header -->
  <div class="stu-header">
    <div class="stu-title-section">
      <div class="stu-icon">
        <i class="bi bi-people-fill"></i>
      </div>
      <div class="stu-title-text">
        <h2 class="stu-main-title">Manage Students</h2>
        <p class="stu-subtitle">View and manage all registered students</p>
      </div>
    </div>
    <div class="stu-count-badge">
      <i class="bi bi-person-badge-fill"></i>
      <span id="studentCount"><?= count($rows) ?></span> Students
    </div>
  </div>

  <!-- ✅ Performance Notice for Large Dataset -->
  <?php if(count($rows) > 100): ?>
  <div class="alert alert-info alert-dismissible fade show mx-3" role="alert">
    <i class="bi bi-info-circle"></i>
    <strong>Performance Tip:</strong> You have <?= count($rows) ?> students registered. 
    Use filters and pagination below to improve loading speed.
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
  <?php endif; ?>

  <!-- Filters & Search -->
  <div class="stu-filters-card">
    <div class="stu-filters-horizontal">
      
      <!-- 🔍 Search Bar -->
      <div class="stu-filter-item">
        <label class="stu-filter-label">
          <i class="bi bi-search"></i> Search
        </label>
        <input 
          type="text" 
          id="searchStudent" 
          class="stu-filter-select stu-search-input" 
          placeholder="Search name or email..."
          autocomplete="off"
        >
      </div>
      
      <!-- Campus Filter -->
      <div class="stu-filter-item">
        <label class="stu-filter-label">
          <i class="bi bi-building"></i> Campus
        </label>
        <select id="campusFilter" class="stu-filter-select">
          <option value="">All Campuses</option>
          <!-- Populated by JavaScript -->
        </select>
      </div>
      
      <!-- Department Filter -->
      <div class="stu-filter-item">
        <label class="stu-filter-label">
          <i class="bi bi-diagram-3"></i> Department
        </label>
        <select id="departmentFilter" class="stu-filter-select" disabled>
          <option value="">All Departments</option>
        </select>
      </div>
      
      <!-- Course Filter -->
      <div class="stu-filter-item">
        <label class="stu-filter-label">
          <i class="bi bi-journal-bookmark"></i> Course
        </label>
        <select id="courseFilter" class="stu-filter-select" disabled>
          <option value="">All Courses</option>
        </select>
      </div>

      <!-- ✅ Clear Filters Button -->
      <div class="stu-filter-item">
        <button id="clearFilters" class="btn btn-sm btn-outline-secondary">
          <i class="bi bi-x-circle"></i> Clear
        </button>
      </div>
      
    </div>
  </div>

  <!-- Table Card -->
  <div class="stu-table-card">
    <!-- ✅ Loading Overlay -->
    <div id="tableLoading" class="stu-loading-overlay" style="display: none;">
      <div class="spinner-border text-primary" role="status">
        <span class="visually-hidden">Loading...</span>
      </div>
    </div>

    <div class="stu-table-wrapper">
      <table id="studentsTable" class="stu-data-table">
        <thead>
          <tr>
            <th class="stu-col-num">#</th>
            <th class="stu-col-student">
              Student Name
              <i class="bi bi-arrow-down-up sort-icon" data-sort="name"></i>
            </th>
            <th class="stu-col-email">
              Email
              <i class="bi bi-arrow-down-up sort-icon" data-sort="email"></i>
            </th>
            <th class="stu-col-course">Course</th>
            <th class="stu-col-department">Department</th>
            <th class="stu-col-campus">Campus</th>
            <th class="stu-col-status">
              Status
              <i class="bi bi-arrow-down-up sort-icon" data-sort="status"></i>
            </th>
            <th class="stu-col-action">Actions</th>
          </tr>
        </thead>
        <tbody id="studentsBody">
          <?php 
          $i = 1;
          foreach ($rows as $r):
            $isActive = $r['is_verified'];
          ?>
            <tr class="stu-table-row"
                data-id="<?= $r['user_id'] ?>"
                data-campus-id="<?= $r['campus_id'] ?? '' ?>"
                data-dept-id="<?= $r['department_id'] ?? '' ?>"
                data-course-id="<?= $r['course_id'] ?? '' ?>"
                data-status="<?= $isActive ?>">
              <td class="stu-number-cell">
                <span class="stu-row-number"><?= $i++ ?></span>
              </td>
              <td class="stu-student-cell">
                <div class="stu-student-info">
                  <div class="stu-student-avatar">
                    <?= strtoupper(substr($r['full_name'], 0, 1)) ?>
                  </div>
                  <span class="stu-student-name" title="<?= htmlspecialchars($r['full_name']) ?>">
                    <?= htmlspecialchars($r['full_name']) ?>
                  </span>
                </div>
              </td>
              <td class="stu-email-cell">
                <i class="bi bi-envelope"></i>
                <span class="stu-email-text" title="<?= htmlspecialchars($r['email']) ?>">
                  <?= htmlspecialchars($r['email']) ?>
                </span>
              </td>
              <td class="stu-course-cell">
                <span class="stu-course-badge" title="<?= htmlspecialchars($r['course_name'] ?? 'N/A') ?>">
                  <?= htmlspecialchars($r['course_name'] ?? 'N/A') ?>
                </span>
              </td>
              <td class="stu-department-cell">
                <span class="stu-department-text" title="<?= htmlspecialchars($r['department_name'] ?? 'N/A') ?>">
                  <?= htmlspecialchars($r['department_name'] ?? 'N/A') ?>
                </span>
              </td>
              <td class="stu-campus-cell">
                <span class="stu-campus-text" title="<?= htmlspecialchars($r['campus_name'] ?? 'N/A') ?>">
                  <?= htmlspecialchars($r['campus_name'] ?? 'N/A') ?>
                </span>
              </td>
              <td class="stu-status-cell">
                <?php if ($isActive): ?>
                  <span class="stu-status-badge stu-status-active">
                    <i class="bi bi-check-circle-fill"></i>
                    Active
                  </span>
                <?php else: ?>
                  <span class="stu-status-badge stu-status-inactive">
                    <i class="bi bi-x-circle-fill"></i>
                    Inactive
                  </span>
                <?php endif; ?>
              </td>
              <td class="stu-action-cell">
                <div class="stu-action-group">
                  <button class="stu-action-btn stu-btn-toggle toggleStatusBtn"
                          data-id="<?= $r['user_id'] ?>"
                          data-status="<?= $isActive ?>"
                          title="<?= $isActive ? 'Deactivate' : 'Activate' ?> Student">
                    <i class="bi bi-toggle-<?= $isActive ? 'on' : 'off' ?>"></i>
                  </button>
                  <button class="stu-action-btn stu-btn-ban banStudentBtn"
                          data-id="<?= $r['user_id'] ?>"
                          data-email="<?= htmlspecialchars($r['email'], ENT_QUOTES) ?>"
                          title="Ban Email">
                    <i class="bi bi-slash-circle"></i>
                  </button>
                  <button class="stu-action-btn stu-btn-delete deleteStudentBtn"
                          data-id="<?= $r['user_id'] ?>"
                          title="Delete Student">
                    <i class="bi bi-trash"></i>
                  </button>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    
    <!-- 📄 Pagination Controls -->
    <div class="stu-pagination">
      <div class="stu-pagination-info">
        Showing <span id="showingStart">1</span> to 
        <span id="showingEnd"><?= min(25, count($rows)) ?></span> of 
        <span id="totalRows"><?= count($rows) ?></span> entries
      </div>
      <div class="stu-pagination-controls">
        <button id="btnFirst" class="stu-page-btn" title="First Page" disabled>
          <i class="bi bi-chevron-double-left"></i>
        </button>
        <button id="btnPrev" class="stu-page-btn" title="Previous" disabled>
          <i class="bi bi-chevron-left"></i>
        </button>
        <span class="stu-page-number">
          Page <span id="currentPage">1</span> of 
          <span id="totalPages"><?= ceil(count($rows) / 25) ?: 1 ?></span>
        </span>
        <button id="btnNext" class="stu-page-btn" title="Next" <?= count($rows) <= 25 ? 'disabled' : '' ?>>
          <i class="bi bi-chevron-right"></i>
        </button>
        <button id="btnLast" class="stu-page-btn" title="Last Page" <?= count($rows) <= 25 ? 'disabled' : '' ?>>
          <i class="bi bi-chevron-double-right"></i>
        </button>
      </div>
      <div class="stu-pagination-size">
        <label>Rows per page:</label>
        <select id="rowsPerPage" class="stu-page-select">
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
  <div class="stu-export-section mt-3">
    <button id="exportCSV" class="btn btn-sm btn-outline-success">
      <i class="bi bi-file-earmark-csv"></i> Export CSV
    </button>
    <button id="printTable" class="btn btn-sm btn-outline-secondary">
      <i class="bi bi-printer"></i> Print
    </button>
  </div>

  <!-- Ban Emails Button -->
  <div class="stu-footer">
    <button class="stu-ban-emails-btn" id="seeBanEmails">
      <i class="bi bi-eye-fill"></i>
      View Banned Emails
    </button>
  </div>

</div>

<!-- ✅ Additional CSS for optimizations -->
<style>
.stu-loading-overlay {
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

.stu-export-section {
  display: flex;
  gap: 10px;
  padding: 0 15px;
}

#clearFilters {
  margin-top: 24px;
  white-space: nowrap;
}

.stu-table-wrapper {
  position: relative;
  min-height: 400px;
}

.stu-table-row {
  transition: opacity 0.2s ease;
}

.stu-table-row.hiding {
  opacity: 0;
}

.stu-filter-select:disabled {
  opacity: 0.6;
  cursor: not-allowed;
  background-color: #f5f5f5;
  border-color: #ddd;
}

.stu-filter-select:disabled:hover {
  border-color: #ddd;
}
</style>

<script src="../script/students.js?v=<?= time() ?>"></script>