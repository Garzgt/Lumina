<?php
include '../../config/db.php';
$campuses = $conn->query("SELECT campus_id,campus_name FROM campuses ORDER BY campus_name")->fetchAll(PDO::FETCH_ASSOC);

// Get all students
$sql = "
  SELECT u.user_id,u.full_name,u.email,u.is_verified,
         c.course_name,d.department_name,cp.campus_name
    FROM users u
    LEFT JOIN courses c ON u.course_id=c.course_id
    LEFT JOIN departments d ON u.department_id=d.department_id
    LEFT JOIN campuses cp ON u.campus_id=cp.campus_id
   WHERE u.role='student'
   ORDER BY cp.campus_name,d.department_name,u.full_name";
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
        >
      </div>
      
      <!-- Campus Filter -->
      <div class="stu-filter-item">
        <label class="stu-filter-label">
          <i class="bi bi-building"></i> Campus
        </label>
        <select id="campusFilter" class="stu-filter-select">
          <option value="all">All Campuses</option>
          <?php foreach ($campuses as $c): ?>
            <option value="<?= $c['campus_id'] ?>"><?= htmlspecialchars($c['campus_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      
      <!-- Department Filter -->
      <div class="stu-filter-item">
        <label class="stu-filter-label">
          <i class="bi bi-diagram-3"></i> Department
        </label>
        <select id="departmentFilter" class="stu-filter-select">
          <option value="all">All Departments</option>
        </select>
      </div>
      
      <!-- Course Filter -->
      <div class="stu-filter-item">
        <label class="stu-filter-label">
          <i class="bi bi-journal-bookmark"></i> Course
        </label>
        <select id="courseFilter" class="stu-filter-select">
          <option value="all">All Courses</option>
        </select>
      </div>
      
    </div>
  </div>

  <!-- Table Card -->
  <div class="stu-table-card">
    <div class="stu-table-wrapper">
      <table id="studentsTable" class="stu-data-table">
        <thead>
          <tr>
            <th class="stu-col-num">#</th>
            <th class="stu-col-student">Student Name</th>
            <th class="stu-col-email">Email</th>
            <th class="stu-col-course">Course</th>
            <th class="stu-col-department">Department</th>
            <th class="stu-col-campus">Campus</th>
            <th class="stu-col-status">Status</th>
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
                data-campus="<?= htmlspecialchars($r['campus_name']) ?>"
                data-department="<?= htmlspecialchars($r['department_name']) ?>"
                data-course="<?= htmlspecialchars($r['course_name']) ?>">
              <td class="stu-number-cell">
                <span class="stu-row-number"><?= $i++ ?></span>
              </td>
              <td class="stu-student-cell">
                <div class="stu-student-info">
                  <div class="stu-student-avatar">
                    <?= strtoupper(substr($r['full_name'], 0, 1)) ?>
                  </div>
                  <span class="stu-student-name"><?= htmlspecialchars($r['full_name']) ?></span>
                </div>
              </td>
              <td class="stu-email-cell">
                <i class="bi bi-envelope"></i>
                <span class="stu-email-text"><?= htmlspecialchars($r['email']) ?></span>
              </td>
              <td class="stu-course-cell">
                <span class="stu-course-badge"><?= htmlspecialchars($r['course_name']) ?></span>
              </td>
              <td class="stu-department-cell">
                <span class="stu-department-text"><?= htmlspecialchars($r['department_name']) ?></span>
              </td>
              <td class="stu-campus-cell">
                <span class="stu-campus-text"><?= htmlspecialchars($r['campus_name']) ?></span>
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
                          title="Toggle Status">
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
        Showing <span id="showingStart">0</span> to <span id="showingEnd">0</span> of <span id="totalRows">0</span> entries
      </div>
      <div class="stu-pagination-controls">
        <button id="btnFirst" class="stu-page-btn" title="First Page">
          <i class="bi bi-chevron-double-left"></i>
        </button>
        <button id="btnPrev" class="stu-page-btn" title="Previous">
          <i class="bi bi-chevron-left"></i>
        </button>
        <span class="stu-page-number">
          Page <span id="currentPage">1</span> of <span id="totalPages">1</span>
        </span>
        <button id="btnNext" class="stu-page-btn" title="Next">
          <i class="bi bi-chevron-right"></i>
        </button>
        <button id="btnLast" class="stu-page-btn" title="Last Page">
          <i class="bi bi-chevron-double-right"></i>
        </button>
      </div>
      <div class="stu-pagination-size">
        <label>Rows per page:</label>
        <select id="rowsPerPage" class="stu-page-select">
          <option value="25">25</option>
          <option value="50">50</option>
          <option value="100" selected>100</option>
          <option value="200">200</option>
        </select>
      </div>
    </div>
    
  </div>

  <!-- Ban Emails Button -->
  <div class="stu-footer">
    <button class="stu-ban-emails-btn" id="seeBanEmails">
      <i class="bi bi-eye-fill"></i>
      View Banned Emails
    </button>
  </div>

</div>

<script src="../script/students.js"></script>