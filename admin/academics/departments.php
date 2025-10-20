<?php
include '../../config/db.php';

// Fetch all campuses for the filter
$campuses = $conn->query("SELECT campus_id, campus_name FROM campuses ORDER BY campus_name")->fetchAll(PDO::FETCH_ASSOC);
?>

<section id="departments-section" class="py-3">

  <!-- ===== Header Bar & Filter ===== -->
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">

    <h3 class="fw-bold text-maroon mb-0">
      <i class="bi bi-diagram-3 me-2"></i> Manage Departments
    </h3>

    <div class="d-flex align-items-center flex-wrap gap-2" id="deptControls">
      <select id="campusFilter" class="form-select form-select-sm">
        <option value="all">All Campuses</option>
        <?php foreach ($campuses as $campus): ?>
          <option value="<?= $campus['campus_id'] ?>">
            <?= htmlspecialchars($campus['campus_name']) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <button class="btn btn-maroon" id="addDepartmentBtn">
        <i class="bi bi-plus-circle me-1"></i> Add Department
      </button>
    </div>
  </div>

  <!-- ===== Departments Table ===== -->
  <div class="card shadow-sm border-0">
    <div class="card-body p-0">
      <table class="table table-striped align-middle mb-0" id="departmentTable">
        <thead class="table-light">
          <tr>
            <th style="width:5%">#</th>
            <th>Department Name</th>
            <th>Campus</th>
            <th style="width:15%" class="text-center">Actions</th>
          </tr>
        </thead>
        <tbody id="deptBody">
          <?php
          $stmt = $conn->query("
            SELECT d.department_id, d.department_name, c.campus_name
            FROM departments d
            LEFT JOIN campuses c ON d.campus_id = c.campus_id
            ORDER BY c.campus_name, d.department_name
          ");
          $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

          if ($rows) {
            $i = 1;
            foreach ($rows as $r) {
              $deptName = htmlspecialchars($r['department_name'], ENT_QUOTES);
              $campusName = htmlspecialchars($r['campus_name']);
              echo "
              <tr data-campus='{$campusName}'>
                <td>{$i}</td>
                <td>{$deptName}</td>
                <td>{$campusName}</td>
                <td class='text-center'>
                  <button class='btn btn-sm btn-outline-primary editDeptBtn'
                          data-id='{$r['department_id']}'
                          data-name='{$deptName}'
                          data-campus='{$campusName}'>
                    <i class='bi bi-pencil-square'></i>
                  </button>
                  <button class='btn btn-sm btn-outline-danger deleteDeptBtn'
                          data-id='{$r['department_id']}'>
                    <i class='bi bi-trash'></i>
                  </button>
                </td>
              </tr>";
              $i++;
            }
          } else {
            echo "<tr><td colspan='4' class='text-center text-muted py-3'>
                    No departments found.
                  </td></tr>";
          }
          ?>
        </tbody>
      </table>
    </div>
  </div>
</section>