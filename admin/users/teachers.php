<?php
include '../../config/db.php';
$campuses = $conn
  ->query("SELECT campus_id, campus_name FROM campuses ORDER BY campus_name")
  ->fetchAll(PDO::FETCH_ASSOC);

// Get all teachers
$sql = "
  SELECT 
    u.user_id, 
    u.full_name, 
    u.email, 
    u.is_verified,
    d.department_name, 
    cp.campus_name
  FROM users u
  LEFT JOIN departments d ON u.department_id = d.department_id
  LEFT JOIN campuses cp ON u.campus_id = cp.campus_id
  WHERE u.role='teacher'
  ORDER BY cp.campus_name, d.department_name, u.full_name";
$rows = $conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="tea-container">
  
  <!-- Header -->
  <div class="tea-header">
    <div class="tea-title-section">
      <div class="tea-icon">
        <i class="bi bi-person-workspace"></i>
      </div>
      <div class="tea-title-text">
        <h2 class="tea-main-title">Manage Teachers</h2>
        <p class="tea-subtitle">View and manage faculty accounts</p>
      </div>
    </div>
    <div class="tea-count-badge">
      <i class="bi bi-person-video3"></i>
      <span id="teacherCount"><?= count($rows) ?></span> Teachers
    </div>
  </div>

  <!-- Filters & Search -->
  <div class="tea-filters-card">
    <div class="tea-filters-grid">
      <div class="tea-filter-item">
        <label class="tea-filter-label">
          <i class="bi bi-building"></i> Campus
        </label>
        <select id="campusFilter" class="tea-filter-select">
          <option value="all">All Campuses</option>
          <?php foreach ($campuses as $c): ?>
            <option value="<?= $c['campus_id'] ?>">
              <?= htmlspecialchars($c['campus_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      
      <div class="tea-filter-item">
        <label class="tea-filter-label">
          <i class="bi bi-diagram-3"></i> Department
        </label>
        <select id="departmentFilter" class="tea-filter-select">
          <option value="all">All Departments</option>
        </select>
      </div>
      
      <div class="tea-filter-item tea-search-item">
        <label class="tea-filter-label">
          <i class="bi bi-search"></i> Search
        </label>
        <div class="tea-search-wrapper">
          <input type="text" id="searchTeacher" class="tea-search-input"
                 placeholder="Search name or email...">
          <button class="tea-refresh-btn" id="refreshTeachers">
            <i class="bi bi-arrow-clockwise"></i>
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Table Card -->
  <div class="tea-table-card">
    <div class="tea-table-wrapper">
      <table id="teachersTable" class="tea-data-table">
        <thead>
          <tr>
            <th class="tea-col-num">#</th>
            <th class="tea-col-teacher">Teacher Name</th>
            <th class="tea-col-email">Email</th>
            <th class="tea-col-department">Department</th>
            <th class="tea-col-campus">Campus</th>
            <th class="tea-col-status">Status</th>
            <th class="tea-col-action">Actions</th>
          </tr>
        </thead>
        <tbody id="teachersBody">
          <?php 
          $i = 1;
          foreach ($rows as $r):
            $isActive = $r['is_verified'];
          ?>
            <tr class="tea-table-row"
                data-id="<?= $r['user_id'] ?>"
                data-campus="<?= htmlspecialchars($r['campus_name']) ?>"
                data-department="<?= htmlspecialchars($r['department_name']) ?>">
              <td class="tea-number-cell">
                <span class="tea-row-number"><?= $i++ ?></span>
              </td>
              <td class="tea-teacher-cell">
                <div class="tea-teacher-info">
                  <div class="tea-teacher-avatar">
                    <?= strtoupper(substr($r['full_name'], 0, 1)) ?>
                  </div>
                  <span class="tea-teacher-name"><?= htmlspecialchars($r['full_name']) ?></span>
                </div>
              </td>
              <td class="tea-email-cell">
                <i class="bi bi-envelope"></i>
                <?= htmlspecialchars($r['email']) ?>
              </td>
              <td class="tea-department-cell">
                <span class="tea-department-badge"><?= htmlspecialchars($r['department_name']) ?></span>
              </td>
              <td class="tea-campus-cell"><?= htmlspecialchars($r['campus_name']) ?></td>
              <td class="tea-status-cell">
                <?php if ($isActive): ?>
                  <span class="tea-status-badge tea-status-active">
                    <i class="bi bi-check-circle-fill"></i>
                    Active
                  </span>
                <?php else: ?>
                  <span class="tea-status-badge tea-status-inactive">
                    <i class="bi bi-x-circle-fill"></i>
                    Inactive
                  </span>
                <?php endif; ?>
              </td>
              <td class="tea-action-cell">
                <div class="tea-action-group">
                  <button class="tea-action-btn tea-btn-edit editTeacherBtn"
                          data-id="<?= $r['user_id'] ?>"
                          data-name="<?= htmlspecialchars($r['full_name'], ENT_QUOTES) ?>"
                          data-email="<?= htmlspecialchars($r['email'], ENT_QUOTES) ?>"
                          title="Edit Teacher">
                    <i class="bi bi-pencil-square"></i>
                  </button>
                  <button class="tea-action-btn tea-btn-delete deleteTeacherBtn"
                          data-id="<?= $r['user_id'] ?>"
                          title="Delete Teacher">
                    <i class="bi bi-trash"></i>
                  </button>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<script src="../script/teachers.js"></script>