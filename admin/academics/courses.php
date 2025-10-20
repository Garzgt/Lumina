<?php
include '../../config/db.php';

// For filters
$campuses = $conn->query("SELECT campus_id, campus_name FROM campuses ORDER BY campus_name")
                 ->fetchAll(PDO::FETCH_ASSOC);
$departments = $conn->query("SELECT department_id, department_name FROM departments ORDER BY department_name")
                   ->fetchAll(PDO::FETCH_ASSOC);
?>

<section id="courses-section" class="py-3">

  <!-- ===== Header Bar & Filters ===== -->
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h3 class="fw-bold text-maroon mb-0">
      <i class="bi bi-journal-bookmark me-2"></i> Manage Courses
    </h3>

    <div id="courseControls" class="d-flex align-items-center flex-wrap gap-2">
      <select id="campusFilter" class="form-select form-select-sm">
        <option value="all">All Campuses</option>
        <?php foreach($campuses as $campus): ?>
          <option value="<?= $campus['campus_id'] ?>">
            <?= htmlspecialchars($campus['campus_name']) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <select id="departmentFilter" class="form-select form-select-sm">
        <option value="all">All Departments</option>
        <?php foreach($departments as $dept): ?>
          <option value="<?= $dept['department_id'] ?>">
            <?= htmlspecialchars($dept['department_name']) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <button class="btn btn-maroon" id="addCourseBtn">
        <i class="bi bi-plus-circle me-1"></i> Add Course
      </button>
    </div>
  </div>

  <!-- ===== Courses Table ===== -->
  <div class="card shadow-sm border-0">
    <div class="card-body p-0">
      <table class="table table-striped align-middle mb-0" id="coursesTable">
        <thead class="table-light">
          <tr>
            <th style="width:5%">#</th>
            <th>Course Code</th>
            <th>Course Name</th>
            <th>Department</th>
            <th>Campus</th>
            <th style="width:12%" class="text-center">Actions</th>
          </tr>
        </thead>
        <tbody id="courseBody">
          <?php
          $sql = "
            SELECT c.course_id, c.course_code, c.course_name,
                   d.department_name, cp.campus_name, d.department_id, cp.campus_id
              FROM courses c
              LEFT JOIN departments d ON c.department_id = d.department_id
              LEFT JOIN campuses cp ON d.campus_id = cp.campus_id
              ORDER BY cp.campus_name, d.department_name, c.course_code
          ";
          $stmt = $conn->query($sql);
          $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
          $i = 1;

          foreach ($rows as $r):
            $courseCode = htmlspecialchars($r['course_code']);
            $courseName = htmlspecialchars($r['course_name']);
            $deptName = htmlspecialchars($r['department_name']);
            $campusName = htmlspecialchars($r['campus_name']);
          ?>
            <tr data-campus="<?= $r['campus_id'] ?>" data-department="<?= $r['department_id'] ?>">
              <td><?= $i++ ?></td>
              <td><?= $courseCode ?></td>
              <td><?= $courseName ?></td>
              <td><?= $deptName ?></td>
              <td><?= $campusName ?></td>
              <td class="text-center">
                <button class="btn btn-sm btn-outline-primary editCourseBtn"
                        data-id="<?= $r['course_id'] ?>"
                        data-code="<?= $courseCode ?>"
                        data-name="<?= $courseName ?>"
                        data-dept="<?= $r['department_id'] ?>">
                  <i class="bi bi-pencil-square"></i>
                </button>
                <button class="btn btn-sm btn-outline-danger deleteCourseBtn"
                        data-id="<?= $r['course_id'] ?>">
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