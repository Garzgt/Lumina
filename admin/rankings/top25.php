<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>LUMINA – Top 25 Achievers</title>
  <!-- Bootstrap & Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet" />
  <!-- Top 25 CSS -->
  <link rel="stylesheet" href="../css/top25.css" />
</head>
<body>

<!-- LUMINA Public Header -->
<header class="top25-public-header">
  <div class="top25-header-container">
    <div class="top25-header-left">
      <img src="../../Landing Page/assets/img/lumina_logo.png" alt="Lumina Logo" class="top25-logo-lumina" />
      <div class="top25-header-text">
        <h1 class="top25-header-title">LUMINA</h1>
        <p class="top25-header-subtitle">Top 25 Academic Achievers</p>
        <span class="top25-header-university">Pampanga State University</span>
      </div>
    </div>
    <div class="top25-header-right">
      <img src="../../Landing Page/assets/img/psu_logo.png" alt="PSU Logo" class="top25-logo-partner" />
      <img src="../../Landing Page/assets/img/bagong_logo.png" alt="Bagong Pilipinas Logo" class="top25-logo-partner" />
    </div>
  </div>
</header>

<?php
require_once "../../config/db.php";
$semesters = $conn->query("SELECT semester_id, semester_name FROM semesters ORDER BY semester_id DESC")->fetchAll(PDO::FETCH_ASSOC);
$campuses = $conn->query("SELECT campus_id, campus_name FROM campuses ORDER BY campus_name")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="top25-container">
  
  <!-- Page Title -->
  <div class="top25-page-header">
    <div class="top25-title-icon">
      <i class="bi bi-trophy-fill"></i>
    </div>
    <div class="top25-title-content">
      <h2 class="top25-page-title">Academic Achievers Hall of Fame</h2>
      <p class="top25-page-desc">Celebrating excellence and outstanding academic performance</p>
    </div>
  </div>

  <!-- ═══════════════════════════════════════════════════════════ -->
  <!-- CERTIFICATE VERIFICATION CARD -->
  <!-- ═══════════════════════════════════════════════════════════ -->
  <div class="top25-verify-card">
    <div class="top25-verify-header">
      <div class="top25-verify-icon">
        <i class="bi bi-shield-check"></i>
      </div>
      <div class="top25-verify-title">
        <h3>Certificate Verification</h3>
        <p>Verify the authenticity of academic achievement certificates</p>
      </div>
    </div>
    
    <div class="top25-verify-body">
      <form id="verifyForm" class="top25-verify-form">
        <div class="top25-verify-input-wrapper">
          <i class="bi bi-key-fill"></i>
          <input 
            type="text" 
            id="verifyCode" 
            class="top25-verify-input" 
            placeholder="Enter verification code (e.g., ABC123XYZ)"
            maxlength="20"
            required
          />
          <button type="submit" class="top25-verify-btn">
            <i class="bi bi-search"></i>
            Verify
          </button>
        </div>
        <small class="top25-verify-hint">
          <i class="bi bi-info-circle"></i>
          The verification code can be found on the certificate document
        </small>
      </form>
      
      <!-- Verification Result -->
      <div id="verifyResult" class="top25-verify-result" style="display: none;"></div>
    </div>
  </div>

  <!-- Filters Card -->
  <div class="top25-filters-card">
    <div class="top25-filters-header">
      <i class="bi bi-funnel-fill"></i>
      <span>Filter Achievers</span>
    </div>
    <div class="top25-filters-grid">
      
      <div class="top25-filter-item">
        <label class="top25-filter-label">
          <i class="bi bi-calendar3"></i>
          Semester
        </label>
        <select id="filterSemester" class="top25-filter-select">
          <?php foreach ($semesters as $s): ?>
            <option value="<?= $s['semester_id'] ?>"><?= htmlspecialchars($s['semester_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="top25-filter-item">
        <label class="top25-filter-label">
          <i class="bi bi-building"></i>
          Campus
        </label>
        <select id="filterCampus" class="top25-filter-select">
          <option value="">All Campuses</option>
          <?php foreach ($campuses as $c): ?>
            <option value="<?= $c['campus_id'] ?>"><?= htmlspecialchars($c['campus_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="top25-filter-item">
        <label class="top25-filter-label">
          <i class="bi bi-diagram-3"></i>
          Department
        </label>
        <select id="filterDepartment" class="top25-filter-select">
          <option value="">All Departments</option>
        </select>
      </div>

      <div class="top25-filter-item">
        <label class="top25-filter-label">
          <i class="bi bi-book"></i>
          Course
        </label>
        <select id="filterCourse" class="top25-filter-select">
          <option value="">All Courses</option>
        </select>
      </div>

      <div class="top25-filter-item">
        <label class="top25-filter-label">
          <i class="bi bi-award"></i>
          Lister Type
        </label>
        <select id="filterLister" class="top25-filter-select">
          <option value="">All</option>
          <option value="president">President's Lister</option>
          <option value="dean">Dean's Lister</option>
        </select>
      </div>

    </div>
  </div>

  <!-- Top 3 Podium -->
  <div class="top25-podium">
    <div class="top25-podium-title">
      <i class="bi bi-stars"></i>
      Top 3 Achievers
    </div>
    <div class="top25-podium-grid">
      
      <!-- 2nd Place -->
      <div class="top25-podium-card top25-rank-2">
        <div class="top25-podium-rank">
          <i class="bi bi-award"></i>
          2<sup>nd</sup>
        </div>
        <div class="top25-podium-image-wrapper">
          <img id="top2-img" src="../../img/default_user.png" alt="2nd Place" class="top25-podium-image">
          <div class="top25-podium-medal top25-medal-silver">
            <i class="bi bi-trophy-fill"></i>
          </div>
        </div>
        <h3 class="top25-podium-name" id="top2-name">—</h3>
        <div class="top25-podium-gwa" id="top2-gwa">—</div>
        <div class="top25-podium-course" id="top2-course">—</div>
        <div class="top25-podium-badge" id="top2-badge"></div>
      </div>

      <!-- 1st Place -->
      <div class="top25-podium-card top25-rank-1">
        <div class="top25-podium-rank top25-rank-gold">
          <i class="bi bi-trophy-fill"></i>
          1<sup>st</sup>
        </div>
        <div class="top25-podium-image-wrapper">
          <img id="top1-img" src="../../img/default_user.png" alt="1st Place" class="top25-podium-image">
          <div class="top25-podium-medal top25-medal-gold">
            <i class="bi bi-trophy-fill"></i>
          </div>
        </div>
        <h3 class="top25-podium-name" id="top1-name">—</h3>
        <div class="top25-podium-gwa" id="top1-gwa">—</div>
        <div class="top25-podium-course" id="top1-course">—</div>
        <div class="top25-podium-badge" id="top1-badge"></div>
      </div>

      <!-- 3rd Place -->
      <div class="top25-podium-card top25-rank-3">
        <div class="top25-podium-rank">
          <i class="bi bi-award"></i>
          3<sup>rd</sup>
        </div>
        <div class="top25-podium-image-wrapper">
          <img id="top3-img" src="../../img/default_user.png" alt="3rd Place" class="top25-podium-image">
          <div class="top25-podium-medal top25-medal-bronze">
            <i class="bi bi-trophy-fill"></i>
          </div>
        </div>
        <h3 class="top25-podium-name" id="top3-name">—</h3>
        <div class="top25-podium-gwa" id="top3-gwa">—</div>
        <div class="top25-podium-course" id="top3-course">—</div>
        <div class="top25-podium-badge" id="top3-badge"></div>
      </div>

    </div>
  </div>

  <!-- Top 4-25 Table -->
  <div class="top25-table-card">
    <div class="top25-table-header">
      <i class="bi bi-list-ol"></i>
      <span>Ranks 4 - 25</span>
    </div>
    <div class="top25-table-wrapper">
      <table class="top25-data-table">
        <thead>
          <tr>
            <th class="top25-col-rank">Rank</th>
            <th class="top25-col-photo">Photo</th>
            <th class="top25-col-name">Name</th>
            <th class="top25-col-gwa">GWA</th>
            <th class="top25-col-course">Course</th>
            <th class="top25-col-lister">Lister Type</th>
          </tr>
        </thead>
        <tbody id="top25-list">
          <tr>
            <td colspan="6" class="top25-loading">
              <div class="top25-spinner"></div>
              <p>Loading achievers...</p>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

</div>

<!-- LUMINA Public Footer -->
<footer class="top25-public-footer">
  <div class="top25-footer-content">
    <p>&copy; <?= date('Y') ?> Pampanga State University &bull; LUMINA Achiever System</p>
  </div>
</footer>

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- Top 25 JavaScript with BLOB Support + Course Filter -->
<script>
(function() {
  
  console.log('═══════════════════════════════════════════════════');
  console.log('LUMINA Top 25 - v2.1 (with Course Filter)');
  console.log('═══════════════════════════════════════════════════');
  
  // ═══════════════════════════════════════════════════════════
  // Configuration
  // ═══════════════════════════════════════════════════════════
  
  const API_BASE = '../../api/';
  const DEFAULT_IMAGE = '../../img/default_user.png';
  
  // ═══════════════════════════════════════════════════════════
  // Helper Functions
  // ═══════════════════════════════════════════════════════════
  
  function getListerType(gwa) {
    const gwaNum = parseFloat(gwa);
    if (gwaNum <= 1.25) {
      return { 
        type: "President's Lister", 
        badge: '<span class="top25-lister-badge top25-badge-president"><i class="bi bi-trophy-fill"></i> President\'s Lister</span>' 
      };
    }
    if (gwaNum <= 1.75) {
      return { 
        type: "Dean's Lister", 
        badge: '<span class="top25-lister-badge top25-badge-dean"><i class="bi bi-award-fill"></i> Dean\'s Lister</span>' 
      };
    }
    return { type: "", badge: "" };
  }
  
  function getBlobImageUrl(userId) {
    if (!userId || userId === 'null' || userId === '0') {
      return DEFAULT_IMAGE;
    }
    return API_BASE + 'file_blob.php?type=profile&id=' + userId + '&t=' + Date.now();
  }
  
  function setImageWithFallback(imgElement, userId, rank) {
    const url = getBlobImageUrl(userId);
    console.log(`📸 Loading image for rank ${rank}, user ${userId}`);
    
    imgElement.src = url;
    imgElement.onerror = function() {
      console.warn(`❌ Image failed for user ${userId}, using default`);
      this.src = DEFAULT_IMAGE;
      this.onerror = null;
    };
  }
  
  // ═══════════════════════════════════════════════════════════
  // Load Departments
  // ═══════════════════════════════════════════════════════════
  
  async function loadDepartments() {
    const campusId = document.getElementById('filterCampus').value;
    const deptSel = document.getElementById('filterDepartment');
    const courseSel = document.getElementById('filterCourse');
    
    // Reset departments and courses
    deptSel.innerHTML = '<option value="">All Departments</option>';
    courseSel.innerHTML = '<option value="">All Courses</option>';
    
    if (!campusId) return;
    
    try {
      const res = await fetch(API_BASE + 'get_academics.php');
      if (!res.ok) throw new Error('HTTP ' + res.status);
      
      const data = await res.json();
      const campus = data.find(c => c.campus_id == campusId);
      
      if (campus && campus.departments) {
        campus.departments.forEach(d => {
          const opt = document.createElement('option');
          opt.value = d.department_id;
          opt.textContent = d.department_name;
          deptSel.appendChild(opt);
        });
        console.log('✅ Loaded', campus.departments.length, 'departments');
      }
    } catch (error) {
      console.error('❌ Error loading departments:', error);
    }
  }
  
  // ═══════════════════════════════════════════════════════════
  // Load Courses
  // ═══════════════════════════════════════════════════════════
  
  async function loadCourses() {
    const campusId = document.getElementById('filterCampus').value;
    const deptId = document.getElementById('filterDepartment').value;
    const courseSel = document.getElementById('filterCourse');
    
    // Reset courses
    courseSel.innerHTML = '<option value="">All Courses</option>';
    
    if (!campusId || !deptId) return;
    
    try {
      const res = await fetch(API_BASE + 'get_academics.php');
      if (!res.ok) throw new Error('HTTP ' + res.status);
      
      const data = await res.json();
      const campus = data.find(c => c.campus_id == campusId);
      
      if (campus && campus.departments) {
        const department = campus.departments.find(d => d.department_id == deptId);
        
        if (department && department.courses) {
          department.courses.forEach(c => {
            const opt = document.createElement('option');
            opt.value = c.course_id;
            opt.textContent = `${c.course_code} - ${c.course_name}`;
            courseSel.appendChild(opt);
          });
          console.log('✅ Loaded', department.courses.length, 'courses');
        }
      }
    } catch (error) {
      console.error('❌ Error loading courses:', error);
    }
  }
  
  // ═══════════════════════════════════════════════════════════
  // Load Top 25
  // ═══════════════════════════════════════════════════════════
  
  async function loadTop25() {
    console.log('\n═══════════════════════════════════════════════════');
    console.log('Loading Top 25 Achievers...');
    
    const semesterId = document.getElementById('filterSemester').value;
    const campusId = document.getElementById('filterCampus').value || '';
    const deptId = document.getElementById('filterDepartment').value || '';
    const courseId = document.getElementById('filterCourse').value || '';
    const lister = document.getElementById('filterLister').value || '';
    
    try {
      const params = new URLSearchParams({
        semester_id: semesterId,
        campus_id: campusId,
        department_id: deptId,
        course_id: courseId,
        lister: lister
      });
      
      const url = API_BASE + 'get_top25.php?' + params.toString();
      console.log('🔄 Fetching:', url);
      
      const res = await fetch(url);
      if (!res.ok) throw new Error('HTTP ' + res.status);
      
      const data = await res.json();
      console.log('📊 Received', data.length, 'achievers');
      
      // Update Top 3 Podium
      for (let i = 1; i <= 3; i++) {
        const student = data[i - 1];
        const elImg = document.getElementById(`top${i}-img`);
        const elName = document.getElementById(`top${i}-name`);
        const elGwa = document.getElementById(`top${i}-gwa`);
        const elCourse = document.getElementById(`top${i}-course`);
        const elBadge = document.getElementById(`top${i}-badge`);
        
        if (student) {
          console.log(`Rank ${i}:`, student.name, '| User ID:', student.user_id);
          
          setImageWithFallback(elImg, student.user_id, i);
          
          elName.textContent = student.name || '—';
          elGwa.textContent = student.gwa ? 'GWA: ' + student.gwa : '—';
          elCourse.textContent = student.course || '—';
          elBadge.innerHTML = getListerType(student.gwa).badge;
        } else {
          elImg.src = DEFAULT_IMAGE;
          elName.textContent = '—';
          elGwa.textContent = '—';
          elCourse.textContent = '—';
          elBadge.innerHTML = '';
        }
      }
      
      // Update Table (4-25)
      const tbody = document.getElementById('top25-list');
      tbody.innerHTML = '';
      
      if (data.length > 3) {
        const remaining = data.slice(3);
        console.log('📋 Adding', remaining.length, 'students to table');
        
        remaining.forEach((student, idx) => {
          const rank = idx + 4;
          const lister = getListerType(student.gwa);
          
          const tr = document.createElement('tr');
          tr.className = 'top25-table-row';
          tr.innerHTML = `
            <td class="top25-rank-cell">
              <span class="top25-rank-number">${rank}</span>
            </td>
            <td class="top25-photo-cell">
              <img id="table-img-${rank}" 
                   src="${DEFAULT_IMAGE}"
                   alt="${student.name}" 
                   class="top25-table-image">
            </td>
            <td class="top25-name-cell">${student.name}</td>
            <td class="top25-gwa-cell">
              <span class="top25-gwa-value">${student.gwa}</span>
            </td>
            <td class="top25-course-cell">${student.course}</td>
            <td class="top25-lister-cell">${lister.badge}</td>
          `;
          tbody.appendChild(tr);
          
          // Load BLOB image after row is added
          const tableImg = document.getElementById(`table-img-${rank}`);
          if (tableImg) {
            setImageWithFallback(tableImg, student.user_id, rank);
          }
        });
      } else {
        tbody.innerHTML = `
          <tr>
            <td colspan="6" class="top25-empty-state">
              <div class="top25-empty-content">
                <i class="bi bi-inbox"></i>
                <p>No additional achievers found</p>
              </div>
            </td>
          </tr>
        `;
      }
      
      console.log('✅ Top 25 loaded successfully');
      console.log('═══════════════════════════════════════════════════\n');
      
    } catch (error) {
      console.error('❌ Error loading Top 25:', error);
      
      document.getElementById('top25-list').innerHTML = `
        <tr>
          <td colspan="6" class="top25-empty-state">
            <div class="top25-empty-content">
              <i class="bi bi-exclamation-triangle"></i>
              <p>Error loading data. Please try again.</p>
            </div>
          </td>
        </tr>
      `;
    }
  }
  
  // ═══════════════════════════════════════════════════════════
  // CERTIFICATE VERIFICATION
  // ═══════════════════════════════════════════════════════════
  
  const verifyForm = document.getElementById('verifyForm');
  const verifyCodeInput = document.getElementById('verifyCode');
  const verifyResult = document.getElementById('verifyResult');
  
  verifyForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const code = verifyCodeInput.value.trim().toUpperCase();
    
    if (!code) {
      Swal.fire({
        icon: 'warning',
        title: 'Input Required',
        text: 'Please enter a verification code',
        confirmButtonColor: '#A50000'
      });
      return;
    }
    
    // Show loading
    verifyResult.style.display = 'block';
    verifyResult.className = 'top25-verify-result top25-verify-loading';
    verifyResult.innerHTML = `
      <div class="top25-verify-spinner"></div>
      <p>Verifying certificate...</p>
    `;
    
    try {
      const res = await fetch(API_BASE + 'certificate/verify_certificate.php?code=' + encodeURIComponent(code));
      const data = await res.json();
      
      if (data.valid) {
        // Valid certificate
        verifyResult.className = 'top25-verify-result top25-verify-valid';
        verifyResult.innerHTML = `
          <div class="top25-verify-icon">
            <i class="bi bi-check-circle-fill"></i>
          </div>
          <div class="top25-verify-details">
            <h4>✅ Valid Certificate</h4>
            <div class="top25-verify-info-grid">
              <div class="top25-verify-info-item">
                <strong>Student Name:</strong>
                <span>${data.student_name}</span>
              </div>
              <div class="top25-verify-info-item">
                <strong>Semester:</strong>
                <span>${data.semester}</span>
              </div>
              <div class="top25-verify-info-item">
                <strong>GWA:</strong>
                <span class="top25-gwa-highlight">${data.gwa}</span>
              </div>
              <div class="top25-verify-info-item">
                <strong>Department Rank:</strong>
                <span>#${data.rank_department} in ${data.department}</span>
              </div>
              ${data.is_top25 ? `
                <div class="top25-verify-info-item">
                  <strong>Overall Rank:</strong>
                  <span class="top25-rank-highlight">#${data.rank_overall} (Top 25)</span>
                </div>
              ` : ''}
              <div class="top25-verify-info-item">
                <strong>Issued:</strong>
                <span>${new Date(data.generated_at).toLocaleDateString('en-US', { 
                  year: 'numeric', 
                  month: 'long', 
                  day: 'numeric' 
                })}</span>
              </div>
            </div>
          </div>
        `;
      } else {
        // Invalid certificate
        verifyResult.className = 'top25-verify-result top25-verify-invalid';
        verifyResult.innerHTML = `
          <div class="top25-verify-icon">
            <i class="bi bi-x-circle-fill"></i>
          </div>
          <div class="top25-verify-details">
            <h4>❌ Invalid Certificate</h4>
            <p>${data.message || 'Certificate not found or has been revoked'}</p>
            <small>Please check the verification code and try again.</small>
          </div>
        `;
      }
    } catch (error) {
      console.error('Verification error:', error);
      verifyResult.className = 'top25-verify-result top25-verify-error';
      verifyResult.innerHTML = `
        <div class="top25-verify-icon">
          <i class="bi bi-exclamation-triangle-fill"></i>
        </div>
        <div class="top25-verify-details">
          <h4>⚠️ Verification Failed</h4>
          <p>Unable to verify certificate. Please try again later.</p>
        </div>
      `;
    }
  });
  
  // Auto-uppercase verification code input
  verifyCodeInput.addEventListener('input', (e) => {
    e.target.value = e.target.value.toUpperCase();
  });
  
  // ═══════════════════════════════════════════════════════════
  // Event Listeners
  // ═══════════════════════════════════════════════════════════
  
  document.getElementById('filterCampus').addEventListener('change', () => {
    loadDepartments();
    setTimeout(loadTop25, 300);
  });
  
  document.getElementById('filterDepartment').addEventListener('change', () => {
    loadCourses();
    setTimeout(loadTop25, 300);
  });
  
  document.getElementById('filterCourse').addEventListener('change', loadTop25);
  document.getElementById('filterSemester').addEventListener('change', loadTop25);
  document.getElementById('filterLister').addEventListener('change', loadTop25);
  
  // ═══════════════════════════════════════════════════════════
  // Initialize
  // ═══════════════════════════════════════════════════════════
  
  loadDepartments();
  loadTop25();
  
})();
</script>

</body>
</html>