<?php
include '../../config/db.php';

$campuses = $conn
  ->query("SELECT campus_id, campus_name FROM campuses ORDER BY campus_name")
  ->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="aat-container">
  
  <!-- Header -->
  <div class="aat-header">
    <div class="aat-title-section">
      <div class="aat-icon">
        <i class="bi bi-person-plus-fill"></i>
      </div>
      <div class="aat-title-text">
        <h2 class="aat-main-title">Add Teacher</h2>
        <p class="aat-subtitle">Create a new faculty account</p>
      </div>
    </div>
  </div>

  <!-- Form Card -->
  <div class="aat-form-card">
    <form id="addTeacherForm" class="aat-form">
      
      <div class="aat-form-grid">
        
        <!-- Full Name -->
        <div class="aat-form-group">
          <label class="aat-form-label">
            <i class="bi bi-person"></i>
            Full Name
          </label>
          <input type="text" 
                 name="full_name" 
                 class="aat-form-input" 
                 placeholder="Enter teacher's full name" 
                 required>
        </div>

        <!-- Email -->
        <div class="aat-form-group">
          <label class="aat-form-label">
            <i class="bi bi-envelope"></i>
            Email Address
          </label>
          <input type="email" 
                 name="email" 
                 id="teacherEmail" 
                 class="aat-form-input" 
                 placeholder="teacher@pampangastateu.edu.ph" 
                 required>
          <div class="aat-invalid-feedback">This email already exists in the database.</div>
        </div>

        <!-- Campus -->
        <div class="aat-form-group">
          <label class="aat-form-label">
            <i class="bi bi-building"></i>
            Campus
          </label>
          <select name="campus_id" id="campusSelect" class="aat-form-select" required>
            <option value="">Select Campus</option>
            <?php foreach ($campuses as $c): ?>
              <option value="<?= $c['campus_id'] ?>">
                <?= htmlspecialchars($c['campus_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Department -->
        <div class="aat-form-group">
          <label class="aat-form-label">
            <i class="bi bi-diagram-3"></i>
            Department
          </label>
          <select name="department_id" id="departmentSelect" class="aat-form-select" required>
            <option value="">Select Department</option>
          </select>
        </div>

      </div>

      <!-- Action Buttons -->
      <div class="aat-form-actions">
        <button type="submit" class="aat-btn-submit" id="saveTeacherBtn">
          <i class="bi bi-check-circle-fill"></i>
          Save Teacher
        </button>
        <button type="reset" class="aat-btn-reset">
          <i class="bi bi-x-circle-fill"></i>
          Reset Form
        </button>
      </div>

    </form>
  </div>

</div>

<script src="../script/add_teacher.js"></script>