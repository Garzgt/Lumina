<?php
include '../../config/db.php';
$campuses = $conn
  ->query("SELECT campus_id, campus_name FROM campuses ORDER BY campus_name")
  ->fetchAll(PDO::FETCH_ASSOC);
?>

<section id="teachers-section" class="py-3">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
    <h3 class="fw-bold text-maroon mb-0">
      <i class="bi bi-person-workspace me-2"></i> Manage Teachers
    </h3>
  </div>

  <!-- ===== FILTERS ===== -->
  <div class="filter-controls mb-3">
    <!-- Campus -->
    <select id="campusFilter" class="form-select form-select-sm">
      <option value="all">All Campuses</option>
      <?php foreach ($campuses as $c): ?>
        <option value="<?= $c['campus_id'] ?>">
          <?= htmlspecialchars($c['campus_name']) ?>
        </option>
      <?php endforeach; ?>
    </select>

    <!-- Department -->
    <select id="departmentFilter" class="form-select form-select-sm">
      <option value="all">All Departments</option>
    </select>

    <!-- Search -->
    <input type="text" id="searchTeacher" class="form-control form-control-sm"
           placeholder="Search teacher name or email..." style="min-width:230px;" />

    <!-- Refresh Button -->
    <button class="btn btn-maroon" id="refreshTeachers">
      <i class="bi bi-arrow-clockwise"></i>
    </button>
  </div>

  <!-- ===== TEACHERS TABLE ===== -->
  <div class="card shadow-sm border-0">
    <div class="card-body p-0">
      <table class="table align-middle mb-0" id="teachersTable">
        <thead>
          <tr>
            <th style="width:5%">#</th>
            <th>Teacher Name</th>
            <th>Email</th>
            <th>Department</th>
            <th>Campus</th>
            <th>Status</th>
            <th class="text-center">Actions</th>
          </tr>
        </thead>
        <tbody id="teachersBody">
          <?php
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
            ORDER BY cp.campus_name, d.department_name, u.full_name;
          ";
          $rows = $conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
          $i=1;
          foreach($rows as $r):
            $status = $r['is_verified']
              ? "<span class='badge bg-success'>Active</span>"
              : "<span class='badge bg-secondary'>Inactive</span>";
          ?>
          <tr 
            data-campus="<?= htmlspecialchars($r['campus_name']) ?>" 
            data-department="<?= htmlspecialchars($r['department_name']) ?>"
          >
            <td><?= $i++ ?></td>
            <td><?= htmlspecialchars($r['full_name']) ?></td>
            <td><?= htmlspecialchars($r['email']) ?></td>
            <td><?= htmlspecialchars($r['department_name']) ?></td>
            <td><?= htmlspecialchars($r['campus_name']) ?></td>
            <td><?= $status ?></td>
            <td class="text-center">
              <button
                class="btn btn-sm btn-outline-primary editTeacherBtn"
                data-id="<?= $r['user_id'] ?>"
                data-name="<?= htmlspecialchars($r['full_name'], ENT_QUOTES) ?>"
                data-email="<?= htmlspecialchars($r['email'], ENT_QUOTES) ?>"
              >
                <i class="bi bi-pencil-square"></i>
              </button>
              <button
                class="btn btn-sm btn-outline-danger deleteTeacherBtn"
                data-id="<?= $r['user_id'] ?>"
              >
                <i class="bi bi-trash"></i>
              </button>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>