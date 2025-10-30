<?php
// Connect via PDO
include '../../config/db.php';
?>

<section id="campuses-section" class="campus-container">
  <!-- ===== Header Bar ===== -->
  <div class="campus-header">
    <h3 class="campus-main-title">
      <i class="bi bi-building"></i> Manage Campuses
    </h3>
    <button class="campus-add-btn" id="addCampusBtn">
      <i class="bi bi-plus-circle"></i> Add Campus
    </button>
  </div>

  <!-- ===== Campuses Table ===== -->
  <div class="campus-table-card">
    <table class="campus-data-table" id="campusTable">
      <thead>
        <tr>
          <th class="campus-col-num">#</th>
          <th class="campus-col-name">Campus Name</th>
          <th class="campus-col-dept">Departments</th>
          <th class="campus-col-action">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php
        // --- Query Campuses with Department Count ---
        $sql = "
          SELECT c.campus_id,
                 c.campus_name,
                 COUNT(d.department_id) AS dept_count
          FROM campuses c
          LEFT JOIN departments d ON c.campus_id = d.campus_id
          GROUP BY c.campus_id, c.campus_name
          ORDER BY c.campus_id ASC
        ";

        $stmt = $conn->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $i = 1;

        if ($rows) {
          foreach ($rows as $row) {
            $campusName = htmlspecialchars($row['campus_name'], ENT_QUOTES);
            echo "
              <tr>
                <td class='campus-number-cell'>{$i}</td>
                <td class='campus-name-cell'>{$campusName}</td>
                <td class='campus-dept-cell'>
                  <span class='campus-dept-badge'>{$row['dept_count']}</span>
                </td>
                <td class='campus-action-cell'>
                  <button class='campus-edit-btn editBtn'
                          data-id='{$row['campus_id']}'
                          data-name='{$campusName}'>
                    <i class='bi bi-pencil-square'></i>
                  </button>
                  <button class='campus-delete-btn deleteBtn'
                          data-id='{$row['campus_id']}'>
                    <i class='bi bi-trash'></i>
                  </button>
                </td>
              </tr>";
            $i++;
          }
        } else {
          echo "
            <tr>
              <td colspan='4' class='campus-empty-msg'>
                No campuses found.
              </td>
            </tr>";
        }
        ?>
      </tbody>
    </table>
  </div>

  <!-- Optional container for SweetAlert‑injected modals -->
  <div id="campusModalContainer"></div>
</section>