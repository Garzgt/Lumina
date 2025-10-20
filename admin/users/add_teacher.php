<?php
include '../../config/db.php';

$campuses = $conn
  ->query("SELECT campus_id, campus_name FROM campuses ORDER BY campus_name")
  ->fetchAll(PDO::FETCH_ASSOC);
?>

<section id="add-teacher-section" class="py-3">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h3 class="fw-bold text-maroon mb-0">
      <i class="bi bi-person-plus me-2"></i> Add Teacher
    </h3>
  </div>

  <!-- ================= FORM ================= -->
  <form id="addTeacherForm" class="teacher-form">
    <div class="row g-3">

      <div class="col-lg-6 col-md-12">
        <label class="form-label fw-semibold">Full Name</label>
        <input type="text" name="full_name" class="form-control" placeholder="Enter full name" required>
      </div>

      <div class="col-lg-6 col-md-12">
        <label class="form-label fw-semibold">Email</label>
        <input type="email" name="email" id="teacherEmail" class="form-control" placeholder="teacher@pampangastateu.edu.ph" required>
        <div class="invalid-feedback">This email already exists in the database.</div>
      </div>

      <div class="col-lg-6 col-md-12">
        <label class="form-label fw-semibold">Campus</label>
        <select name="campus_id" id="campusSelect" class="form-select" required>
          <option value="">Select Campus</option>
          <?php foreach ($campuses as $c): ?>
            <option value="<?= $c['campus_id'] ?>"><?= htmlspecialchars($c['campus_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-lg-6 col-md-12">
        <label class="form-label fw-semibold">Department</label>
        <select name="department_id" id="departmentSelect" class="form-select" required>
          <option value="">Select Department</option>
        </select>
      </div>
    </div>

    <div class="mt-4 d-flex justify-content-end gap-2">
      <button type="submit" class="btn btn-maroon" id="saveTeacherBtn">
        <i class="bi bi-save me-1"></i> Save Teacher
      </button>
      <button type="reset" class="btn btn-secondary">
        <i class="bi bi-x-circle me-1"></i> Cancel
      </button>
    </div>
  </form>
</section>