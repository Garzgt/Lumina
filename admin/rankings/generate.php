<?php
require_once "../../auth.php";
require_once "../config/role_check.php";
require_once "../../config/db.php";

if ($_SESSION['role'] !== 'admin') {
  header("Location: ../../index.php");
  exit;
}

// Get semesters for dropdown
$semesters = $conn->query("SELECT semester_id, semester_name FROM semesters ORDER BY semester_id DESC")->fetchAll(PDO::FETCH_ASSOC);

// Get initial stats (overall, not semester-specific)
$totalVerified = $conn->query("SELECT COUNT(DISTINCT student_id) FROM submissions WHERE status='approved'")->fetchColumn();
$totalDepts = $conn->query("SELECT COUNT(*) FROM departments")->fetchColumn();
$totalTop25 = $conn->query("SELECT COUNT(*) FROM achievers WHERE is_top25=1")->fetchColumn();
$hasRankings = $conn->query("SELECT COUNT(*) FROM achievers")->fetchColumn() > 0;
?>

<div class="gen-container">
  
  <!-- Header -->
  <div class="gen-header">
    <div class="gen-title-section">
      <div class="gen-icon">
        <i class="bi bi-trophy-fill"></i>
      </div>
      <div class="gen-title-text">
        <h2 class="gen-main-title">Generate Rankings</h2>
        <p class="gen-subtitle">Create and compute achiever rankings by semester</p>
      </div>
    </div>
  </div>



  <!-- Stats Cards -->
  <div class="gen-stats-grid">
    
    <div class="gen-stat-card gen-card-verified">
      <div class="gen-stat-icon">
        <i class="bi bi-patch-check-fill"></i>
      </div>
      <div class="gen-stat-content">
        <h3 class="gen-stat-value" id="verifiedCount"><?= number_format($totalVerified) ?></h3>
        <p class="gen-stat-label">Verified Achievers</p>
      </div>
    </div>

    <div class="gen-stat-card gen-card-departments">
      <div class="gen-stat-icon">
        <i class="bi bi-diagram-3-fill"></i>
      </div>
      <div class="gen-stat-content">
        <h3 class="gen-stat-value" id="deptCount"><?= number_format($totalDepts) ?></h3>
        <p class="gen-stat-label">Departments</p>
      </div>
    </div>

    <div class="gen-stat-card gen-card-top25">
      <div class="gen-stat-icon">
        <i class="bi bi-award-fill"></i>
      </div>
      <div class="gen-stat-content">
        <h3 class="gen-stat-value" id="top25Count"><?= number_format($totalTop25) ?></h3>
        <p class="gen-stat-label">Top 25 Achievers</p>
      </div>
    </div>

    <div class="gen-stat-card gen-card-status">
      <div class="gen-stat-icon">
        <i class="bi bi-clipboard-data-fill"></i>
      </div>
      <div class="gen-stat-content">
        <h3 class="gen-stat-value">
          <span class="gen-status-indicator <?= $hasRankings ? 'generated' : '' ?>" id="rankingStatus">
            <?= $hasRankings ? 'Generated' : 'Not Generated' ?>
          </span>
        </h3>
        <p class="gen-stat-label">Ranking Status</p>
      </div>
    </div>

  </div>














  <!-- Generate Form Card -->
  <div class="gen-form-card">
    <div class="gen-form-header">
      <i class="bi bi-gear-fill"></i>
      <span>Ranking Configuration</span>
    </div>
    
    <form id="generateForm" class="gen-form">
      
      <div class="gen-form-body">
        
        <!-- Semester Selection -->
        <div class="gen-form-group">
          <label class="gen-form-label">
            <i class="bi bi-calendar3"></i>
            Select Semester
          </label>
          <select id="semesterSelect" class="gen-form-select" required>
            <option value="">Choose semester to generate rankings...</option>
            <?php foreach ($semesters as $sem): ?>
              <option value="<?= $sem['semester_id'] ?>">
                <?= htmlspecialchars($sem['semester_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <div class="gen-form-hint">
            <i class="bi bi-info-circle"></i>
            Rankings will be calculated based on verified achievers' GWA
          </div>
        </div>

        <!-- Info Box -->
        <div class="gen-info-box">
          <div class="gen-info-icon">
            <i class="bi bi-lightbulb-fill"></i>
          </div>
          <div class="gen-info-content">
            <h4 class="gen-info-title">How Rankings Work</h4>
            <ul class="gen-info-list">
              <li>Rankings are based on verified achievers with approved submissions</li>
              <li>Departmental rankings show top students per department</li>
              <li>Overall Top 25 displays the highest achievers across all departments</li>
              <li>GWA (General Weighted Average) is the primary ranking metric</li>
            </ul>
          </div>
        </div>

      </div>

      <!-- Action Button -->
      <div class="gen-form-actions">
        <button type="submit" class="gen-btn-generate" id="btnGenerate">
          <i class="bi bi-lightning-charge-fill"></i>
          Generate Rankings
        </button>
      </div>

    </form>
  </div>



  <!-- Preview/Results Section -->
  <div class="gen-results-card" id="resultsSection" style="display: none;">
    <div class="gen-results-header">
      <i class="bi bi-list-ol"></i>
      <span>Generated Rankings Preview</span>
    </div>
    <div class="gen-results-body" id="resultsBody">
      <!-- Results will be loaded here via JavaScript -->
    </div>
  </div>

</div>

<script>
// Update stats when semester is selected
document.getElementById('semesterSelect').addEventListener('change', function() {
    const semesterId = this.value;
    
    if (!semesterId) {
        // Reset to overall stats
        return;
    }
    
    // Fetch semester-specific stats via AJAX
    fetch(`../../api/get_semester_stats.php?semester_id=${semesterId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('verifiedCount').textContent = data.verified_count || 0;
                document.getElementById('deptCount').textContent = data.dept_count || 0;
                document.getElementById('top25Count').textContent = data.top25_count || 0;
                
                const statusEl = document.getElementById('rankingStatus');
                if (data.has_rankings) {
                    statusEl.textContent = 'Generated';
                    statusEl.classList.add('generated');
                } else {
                    statusEl.textContent = 'Not Generated';
                    statusEl.classList.remove('generated');
                }
            }
        })
        .catch(error => {
            console.error('Error fetching stats:', error);
        });
});

// Handle form submission
document.getElementById('generateForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const semesterId = document.getElementById('semesterSelect').value;
    
    if (!semesterId) {
        alert('Please select a semester');
        return;
    }
    
    const btn = document.getElementById('btnGenerate');
    btn.disabled = true;
    btn.innerHTML = '<i class="bi bi-arrow-repeat"></i> Generating...';
    
    // Call generate rankings API
    fetch('../../api/generate_rankings.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            semester_id: semesterId
        })
    })
    .then(response => response.json())
    .then(data => {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-lightning-charge-fill"></i> Generate Rankings';
        
        if (data.success) {
            // Update stats
            document.getElementById('verifiedCount').textContent = data.verified_count || 0;
            document.getElementById('top25Count').textContent = data.top25_count || 0;
            
            const statusEl = document.getElementById('rankingStatus');
            statusEl.textContent = 'Generated';
            statusEl.classList.add('generated');
            
            // Show results section
            const resultsSection = document.getElementById('resultsSection');
            const resultsBody = document.getElementById('resultsBody');
            
            resultsBody.innerHTML = `
                <div class="gen-success-message">
                    <i class="bi bi-check-circle-fill"></i>
                    <h3>Rankings Generated Successfully!</h3>
                    <p>${data.message || 'Rankings have been calculated and saved.'}</p>
                    <div class="gen-results-stats">
                        <div class="gen-result-stat">
                            <strong>${data.verified_count || 0}</strong>
                            <span>Achievers Ranked</span>
                        </div>
                        <div class="gen-result-stat">
                            <strong>${data.dept_count || 0}</strong>
                            <span>Departments</span>
                        </div>
                        <div class="gen-result-stat">
                            <strong>${data.top25_count || 0}</strong>
                            <span>Top 25 Selected</span>
                        </div>
                    </div>
                </div>
            `;
            
            resultsSection.style.display = 'block';
            
            // Show success alert
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: 'Success!',
                    text: 'Rankings generated successfully',
                    confirmButtonColor: '#10b981'
                });
            } else {
                alert('Rankings generated successfully!');
            }
        } else {
            // Show error
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: data.message || 'Failed to generate rankings',
                    confirmButtonColor: '#ef4444'
                });
            } else {
                alert(data.message || 'Failed to generate rankings');
            }
        }
    })
    .catch(error => {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-lightning-charge-fill"></i> Generate Rankings';
        console.error('Error:', error);
       
    });
});
</script>

<script src="../script/generate.js"></script>