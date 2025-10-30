<?php
include '../../config/db.php';

// For filters
$campuses = $conn->query("SELECT campus_id, campus_name FROM campuses ORDER BY campus_name")
                 ->fetchAll(PDO::FETCH_ASSOC);
$departments = $conn->query("SELECT department_id, department_name FROM departments ORDER BY department_name")
                   ->fetchAll(PDO::FETCH_ASSOC);
?>

<section id="courses-section" class="course-container">

  <!-- ===== Header Bar & Filters ===== -->
  <div class="course-header">
    <h3 class="course-main-title">
      <i class="bi bi-journal-bookmark"></i> Manage Courses
    </h3>

    <div id="courseControls" class="course-controls">
      <select id="campusFilter" class="course-filter-select">
        <option value="all">All Campuses</option>
        <?php foreach($campuses as $campus): ?>
          <option value="<?= $campus['campus_id'] ?>">
            <?= htmlspecialchars($campus['campus_name']) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <select id="departmentFilter" class="course-filter-select">
        <option value="all">All Departments</option>
        <?php foreach($departments as $dept): ?>
          <option value="<?= $dept['department_id'] ?>">
            <?= htmlspecialchars($dept['department_name']) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <button class="course-add-btn" id="addCourseBtn">
        <i class="bi bi-plus-circle"></i> Add Course
      </button>
    </div>
  </div>

  <!-- ===== Courses Table ===== -->
  <div class="course-table-card">
    <table class="course-data-table" id="coursesTable">
      <thead>
        <tr>
          <th class="course-col-num">#</th>
          <th class="course-col-code">Course Code</th>
          <th class="course-col-name">Course Name</th>
          <th class="course-col-dept">Department</th>
          <th class="course-col-campus">Campus</th>
          <th class="course-col-action">Actions</th>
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
            <td class="course-number-cell"><?= $i++ ?></td>
            <td class="course-code-cell">
              <span class="course-code-badge"><?= $courseCode ?></span>
            </td>
            <td class="course-name-cell"><?= $courseName ?></td>
            <td class="course-dept-cell">
              <span class="course-dept-badge"><?= $deptName ?></span>
            </td>
            <td class="course-campus-cell">
              <span class="course-campus-badge"><?= $campusName ?></span>
            </td>
            <td class="course-action-cell">
              <button class="course-edit-btn editCourseBtn"
                      data-id="<?= $r['course_id'] ?>"
                      data-code="<?= $courseCode ?>"
                      data-name="<?= $courseName ?>"
                      data-dept="<?= $r['department_id'] ?>">
                <i class="bi bi-pencil-square"></i>
              </button>
              <button class="course-delete-btn deleteCourseBtn"
                      data-id="<?= $r['course_id'] ?>">
                <i class="bi bi-trash"></i>
              </button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>