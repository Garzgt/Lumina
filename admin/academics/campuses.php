<?php
// Connect via PDO
include '../../config/db.php';
?>

<section id="campuses-section" class="py-3">
  <!-- ===== Header Bar ===== -->
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="fw-bold text-maroon mb-0">
      <i class="bi bi-building me-2"></i> Manage Campuses
    </h3>
    <button class="btn btn-maroon" id="addCampusBtn">
      <i class="bi bi-plus-circle me-1"></i> Add Campus
    </button>
  </div>

  <!-- ===== Campuses Table ===== -->
  <div class="card shadow-sm border-0">
    <div class="card-body p-0">
      <table class="table table-striped align-middle mb-0" id="campusTable">
        <thead class="table-light">
          <tr>
            <th style="width:5%">#</th>
            <th>Campus Name</th>
            <th style="width:20%">Departments</th>
            <th style="width:12%" class="text-center">Actions</th>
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
                  <td>{$i}</td>
                  <td>{$campusName}</td>
                  <td>{$row['dept_count']}</td>
                  <td class='text-center'>
                    <button class='btn btn-sm btn-outline-primary editBtn'
                            data-id='{$row['campus_id']}'
                            data-name='{$campusName}'>
                      <i class='bi bi-pencil-square'></i>
                    </button>
                    <button class='btn btn-sm btn-outline-danger deleteBtn'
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
                <td colspan='4' class='text-center text-muted py-3'>
                  No campuses found.
                </td>
              </tr>";
          }
          ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Optional container for SweetAlert‑injected modals -->
  <div id="campusModalContainer"></div>
</section>