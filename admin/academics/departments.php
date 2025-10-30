<?php
include '../../config/db.php';

// Fetch all campuses for the filter
$campuses = $conn->query("SELECT campus_id, campus_name FROM campuses ORDER BY campus_name")->fetchAll(PDO::FETCH_ASSOC);
?>

<section id="departments-section" class="dept-container">

  <!-- ===== Header Bar & Filter ===== -->
  <div class="dept-header">
    <h3 class="dept-main-title">
      <i class="bi bi-diagram-3"></i> Manage Departments
    </h3>

    <div class="dept-controls" id="deptControls">
      <select id="campusFilter" class="dept-filter-select">
        <option value="all">All Campuses</option>
        <?php foreach ($campuses as $campus): ?>
          <option value="<?= $campus['campus_id'] ?>">
            <?= htmlspecialchars($campus['campus_name']) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <button class="dept-add-btn" id="addDepartmentBtn">
        <i class="bi bi-plus-circle"></i> Add Department
      </button>
    </div>
  </div>

  <!-- ===== Departments Table ===== -->
  <div class="dept-table-card">
    <table class="dept-data-table" id="departmentTable">
      <thead>
        <tr>
          <th class="dept-col-num">#</th>
          <th class="dept-col-name">Department Name</th>
          <th class="dept-col-campus">Campus</th>
          <th class="dept-col-action">Actions</th>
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
              <td class='dept-number-cell'>{$i}</td>
              <td class='dept-name-cell'>{$deptName}</td>
              <td class='dept-campus-cell'>
                <span class='dept-campus-badge'>{$campusName}</span>
              </td>
              <td class='dept-action-cell'>
                <button class='dept-edit-btn editDeptBtn'
                        data-id='{$r['department_id']}'
                        data-name='{$deptName}'
                        data-campus='{$campusName}'>
                  <i class='bi bi-pencil-square'></i>
                </button>
                <button class='dept-delete-btn deleteDeptBtn'
                        data-id='{$r['department_id']}'>
                  <i class='bi bi-trash'></i>
                </button>
              </td>
            </tr>";
            $i++;
          }
        } else {
          echo "<tr><td colspan='4' class='dept-empty-msg'>
                  No departments found.
                </td></tr>";
        }
        ?>
      </tbody>
    </table>
  </div>
</section>