<?php
require_once '../config/db.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

$adminId = $_SESSION['user_id'];

// Get statistics
$stats = [
    'total' => $conn->query("SELECT COUNT(*) FROM certificates WHERE is_revoked=0")->fetchColumn(),
    'downloaded' => $conn->query("SELECT COUNT(*) FROM certificates WHERE downloaded_at IS NOT NULL AND is_revoked=0")->fetchColumn(),
    'pending' => $conn->query("SELECT COUNT(*) FROM certificates WHERE downloaded_at IS NULL AND is_revoked=0")->fetchColumn(),
    'revoked' => $conn->query("SELECT COUNT(*) FROM certificates WHERE is_revoked=1")->fetchColumn()
];

// Get campuses for dropdowns
$campuses = $conn->query("SELECT * FROM campuses ORDER BY campus_name")->fetchAll(PDO::FETCH_ASSOC);

// Get semesters
$semesters = $conn->query("SELECT * FROM semesters ORDER BY semester_id DESC")->fetchAll(PDO::FETCH_ASSOC);

// Get departments WITH campus_id
$departments = $conn->query("SELECT department_id, department_name, campus_id FROM departments ORDER BY department_name")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="cert-container">
  
  <!-- Header -->
  <div class="cert-header">
    <div class="cert-title-section">
      <div class="cert-icon">
        <i class="bi bi-award-fill"></i>
      </div>
      <div class="cert-title-text">
        <h2 class="cert-main-title">Certificate Management</h2>
        <p class="cert-subtitle">Generate, manage and track academic achievement certificates</p>
      </div>
    </div>
  </div>

  <!-- Statistics Cards -->
  <div class="cert-stats-grid">
    <div class="cert-stat-card cert-stat-total">
      <div class="cert-stat-icon">
        <i class="bi bi-file-earmark-text-fill"></i>
      </div>
      <div class="cert-stat-content">
        <h3 class="cert-stat-number"><?= number_format($stats['total']) ?></h3>
        <p class="cert-stat-label">Total Certificates</p>
      </div>
    </div>

    <div class="cert-stat-card cert-stat-downloaded">
      <div class="cert-stat-icon">
        <i class="bi bi-download"></i>
      </div>
      <div class="cert-stat-content">
        <h3 class="cert-stat-number"><?= number_format($stats['downloaded']) ?></h3>
        <p class="cert-stat-label">Downloaded</p>
      </div>
    </div>

    <div class="cert-stat-card cert-stat-pending">
      <div class="cert-stat-icon">
        <i class="bi bi-hourglass-split"></i>
      </div>
      <div class="cert-stat-content">
        <h3 class="cert-stat-number"><?= number_format($stats['pending']) ?></h3>
        <p class="cert-stat-label">Pending Download</p>
      </div>
    </div>

    <div class="cert-stat-card cert-stat-revoked">
      <div class="cert-stat-icon">
        <i class="bi bi-x-circle-fill"></i>
      </div>
      <div class="cert-stat-content">
        <h3 class="cert-stat-number"><?= number_format($stats['revoked']) ?></h3>
        <p class="cert-stat-label">Revoked</p>
      </div>
    </div>
  </div>

  <!-- Main Content Grid -->
  <div class="cert-content-grid">
    
    <!-- Left Column: Generation & Template -->
    <div class="cert-left-column">
      
      <!-- Certificate Generation Panel -->
      <div class="cert-panel cert-generation-panel">
        <div class="cert-panel-header">
          <i class="bi bi-lightning-charge-fill"></i>
          Generate Certificates
        </div>
        <div class="cert-panel-body">
          <form id="generateForm">
            
            <div class="cert-form-group">
              <label class="cert-form-label">
                <i class="bi bi-calendar-event"></i>
                Semester
              </label>
              <select name="semester_id" class="cert-form-select" required>
                <option value="">Select Semester</option>
                <?php foreach($semesters as $sem): ?>
                  <option value="<?= $sem['semester_id'] ?>">
                    <?= htmlspecialchars($sem['semester_name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="cert-form-group">
              <label class="cert-form-label">
                <i class="bi bi-building"></i>
                Campus
              </label>
              <select name="campus_id" class="cert-form-select">
                <option value="">All Campuses</option>
                <?php foreach($campuses as $campus): ?>
                  <option value="<?= $campus['campus_id'] ?>">
                    <?= htmlspecialchars($campus['campus_name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="cert-form-group">
              <label class="cert-form-label">
                <i class="bi bi-diagram-3"></i>
                Department (Optional)
              </label>
              <select name="department_id" class="cert-form-select">
                <option value="">All Departments</option>
                <?php foreach($departments as $dept): ?>
                  <option value="<?= $dept['department_id'] ?>" 
                          data-campus-id="<?= $dept['campus_id'] ?>">
                    <?= htmlspecialchars($dept['department_name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="cert-options">
              <label class="cert-checkbox-label">
                <input type="checkbox" name="new_only" value="1" checked>
                <span>Generate for new achievers only</span>
              </label>
              <label class="cert-checkbox-label">
                <input type="checkbox" name="include_top25" value="1" checked>
                <span>Include Top 25 badge</span>
              </label>
            </div>

            <button type="submit" class="cert-btn-generate">
              <i class="bi bi-stars"></i>
              Generate Certificates
            </button>
          </form>
        </div>
      </div>

      <!-- Template Management Panel -->
      <div class="cert-panel cert-template-panel">
        <div class="cert-panel-header">
          <i class="bi bi-palette-fill"></i>
          Certificate Templates
        </div>
        <div class="cert-panel-body">
          
          <div class="cert-form-group">
            <label class="cert-form-label">
              <i class="bi bi-building"></i>
              Select Campus
            </label>
            <select id="templateCampusSelect" class="cert-form-select">
              <option value="">Choose campus to configure</option>
              <?php foreach($campuses as $campus): ?>
                <option value="<?= $campus['campus_id'] ?>">
                  <?= htmlspecialchars($campus['campus_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <button type="button" id="openTemplateConfig" class="cert-btn-template" disabled>
            <i class="bi bi-gear-fill"></i>
            Configure Template
          </button>

          <div class="cert-template-info">
            <i class="bi bi-info-circle"></i>
            <p>Each campus can have its own certificate template with custom background, logos, and signatory details.</p>
          </div>

        </div>
      </div>

    </div>

    <!-- Right Column: Certificates List -->
    <div class="cert-right-column">
      
      <div class="cert-panel cert-list-panel">
        <div class="cert-panel-header">
          <i class="bi bi-list-ul"></i>
          Generated Certificates
        </div>
        <div class="cert-panel-body">
          
          <!-- Filters -->
          <div class="cert-filters">
            <input type="text" 
                   id="searchCert" 
                   class="cert-filter-input" 
                   placeholder="Search by name or student ID...">
            
            <select id="filterSemester" class="cert-filter-select">
              <option value="">All Semesters</option>
              <?php foreach($semesters as $sem): ?>
                <option value="<?= $sem['semester_id'] ?>">
                  <?= htmlspecialchars($sem['semester_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>

            <select id="filterCampus" class="cert-filter-select">
              <option value="">All Campuses</option>
              <?php foreach($campuses as $campus): ?>
                <option value="<?= $campus['campus_id'] ?>">
                  <?= htmlspecialchars($campus['campus_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>

            <select id="filterStatus" class="cert-filter-select">
              <option value="">All Status</option>
              <option value="downloaded">Downloaded</option>
              <option value="pending">Pending</option>
              <option value="revoked">Revoked</option>
            </select>
          </div>

          <!-- Bulk Actions -->
          <div class="cert-bulk-actions" id="bulkActions" style="display:none;">
            <span class="cert-bulk-label">
              <span id="selectedCount">0</span> selected
            </span>
            <button type="button" class="cert-bulk-btn" id="bulkDownload">
              <i class="bi bi-download"></i> Download All
            </button>
            <button type="button" class="cert-bulk-btn cert-bulk-danger" id="bulkRevoke">
              <i class="bi bi-x-circle"></i> Revoke
            </button>
          </div>

          <!-- Certificates Table -->
          <div class="cert-table-wrapper">
            <table class="cert-table" id="certificatesTable">
              <thead>
                <tr>
                  <th width="40">
                    <input type="checkbox" id="selectAll">
                  </th>
                  <th>Student</th>
                  <th>Semester</th>
                  <th>GWA</th>
                  <th>Rank</th>
                  <th>Verification Code</th>
                  <th>Status</th>
                  <th width="180">Actions</th>
                </tr>
              </thead>
              <tbody id="certificatesBody">
                <tr>
                  <td colspan="8" class="cert-table-loading">
                    <div class="cert-spinner"></div>
                    Loading certificates...
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

       <!-- 📄 Enhanced Pagination Controls -->
<div class="cert-pagination-wrapper">
  <div class="cert-pagination-info">
    Showing <span id="showingStart">0</span> to <span id="showingEnd">0</span> of <span id="totalCerts">0</span> entries
  </div>
  <div class="cert-pagination-controls">
    <button id="btnFirst" class="cert-page-btn" title="First Page">
      <i class="bi bi-chevron-double-left"></i>
    </button>
    <button id="btnPrev" class="cert-page-btn" title="Previous">
      <i class="bi bi-chevron-left"></i>
    </button>
    <span class="cert-page-number">
      Page <span id="currentPageSpan">1</span> of <span id="totalPagesSpan">1</span>
    </span>
    <button id="btnNext" class="cert-page-btn" title="Next">
      <i class="bi bi-chevron-right"></i>
    </button>
    <button id="btnLast" class="cert-page-btn" title="Last Page">
      <i class="bi bi-chevron-double-right"></i>
    </button>
  </div>
  <div class="cert-pagination-size">
    <label>Rows per page:</label>
    <select id="rowsPerPage" class="cert-page-select">
      <option value="15">15</option>
      <option value="25">25</option>
      <option value="50">50</option>
      <option value="100" selected>100</option>
      <option value="200">200</option>
    </select>
  </div>
</div>

        </div>
      </div>

    </div>

  </div>

  <!-- Bottom Section: Verification & Activity -->
  <div class="cert-bottom-grid">
    
    <!-- Verification Tool -->
    <div class="cert-panel cert-verify-panel">
      <div class="cert-panel-header">
        <i class="bi bi-shield-check"></i>
        Quick Verification
      </div>
      <div class="cert-panel-body">
        <form id="verifyForm">
          <div class="cert-verify-input-group">
            <input type="text" 
                   id="verifyCode" 
                   class="cert-verify-input" 
                   placeholder="Enter verification code..."
                   required>
            <button type="submit" class="cert-btn-verify">
              <i class="bi bi-search"></i>
              Verify
            </button>
          </div>
        </form>
        <div id="verifyResult" class="cert-verify-result"></div>
      </div>
    </div>

    <!-- Recent Activity -->
    <div class="cert-panel cert-activity-panel">
      <div class="cert-panel-header">
        <i class="bi bi-clock-history"></i>
        Recent Activity
      </div>
      <div class="cert-panel-body">
        <div id="activityLog" class="cert-activity-list">
          <div class="cert-activity-item">
            <i class="bi bi-hourglass-split"></i>
            <span>Loading activity...</span>
          </div>
        </div>
      </div>
    </div>

  </div>

</div>

<!-- Template Configuration Modal -->
<div id="templateModal" class="cert-modal" style="display:none;">
  <div class="cert-modal-overlay"></div>
  <div class="cert-modal-content">
    <div class="cert-modal-header">
      <h3>
        <i class="bi bi-palette"></i>
        Configure Certificate Template
      </h3>
      <button type="button" class="cert-modal-close" id="closeTemplateModal">
        <i class="bi bi-x-lg"></i>
      </button>
    </div>
    <div class="cert-modal-body">
      <form id="templateForm" enctype="multipart/form-data">
        <input type="hidden" name="campus_id" id="templateCampusId">
        
        <div class="cert-template-grid">
          
          <!-- Left: Preview -->
          <div class="cert-template-preview">
            <h4>Preview</h4>
            <div class="cert-preview-canvas" id="templatePreview">
              <div class="cert-preview-placeholder">
                <i class="bi bi-image"></i>
                <p>Template preview will appear here</p>
              </div>
            </div>
          </div>

          <!-- Right: Form Fields -->
          <div class="cert-template-form">
            
            <h4>Visual Assets</h4>
            
            <div class="cert-form-group">
              <label class="cert-form-label">
                <i class="bi bi-image"></i>
                Background Image (1920x1080 recommended)
              </label>
              <input type="file" 
                     name="background_image" 
                     class="cert-file-input" 
                     accept="image/*">
              <small class="cert-help-text">Current: <span id="currentBg">None</span></small>
            </div>

            <div class="cert-form-row">
              <div class="cert-form-group">
                <label class="cert-form-label">
                  <i class="bi bi-image"></i>
                  PSU Main Logo
                </label>
                <input type="file" 
                       name="psu_main_logo" 
                       class="cert-file-input" 
                       accept="image/*">
                <small class="cert-help-text">Current: <span id="currentPsuLogo">Default</span></small>
              </div>

              <div class="cert-form-group">
                <label class="cert-form-label">
                  <i class="bi bi-image"></i>
                  Campus Logo
                </label>
                <input type="file" 
                       name="campus_logo" 
                       class="cert-file-input" 
                       accept="image/*">
                <small class="cert-help-text">Current: <span id="currentCampusLogo">None</span></small>
              </div>
            </div>

            <hr class="cert-divider">
            <h4>Certificate Details</h4>

            <div class="cert-form-group">
              <label class="cert-form-label">
                <i class="bi bi-building"></i>
                University Name
              </label>
              <input type="text" 
                     name="university_name" 
                     class="cert-form-input" 
                     value="Pampanga State University">
            </div>

            <div class="cert-form-group">
              <label class="cert-form-label">
                <i class="bi bi-geo-alt"></i>
                Campus Display Name
              </label>
              <input type="text" 
                     name="campus_display_name" 
                     class="cert-form-input" 
                     placeholder="e.g., Main Campus">
            </div>

            <div class="cert-form-group">
              <label class="cert-form-label">
                <i class="bi bi-award"></i>
                Certificate Title
              </label>
              <input type="text" 
                     name="certificate_title" 
                     class="cert-form-input" 
                     value="CERTIFICATE OF RECOGNITION">
            </div>

            <div class="cert-form-group">
              <label class="cert-form-label">
                <i class="bi bi-chat-quote"></i>
                Recognition Intro Text
              </label>
              <textarea name="recognition_intro" 
                        class="cert-form-textarea" 
                        rows="2">This certificate is presented to</textarea>
            </div>

            <hr class="cert-divider">
            <h4>Signatory Details</h4>

            <div class="cert-form-group">
              <label class="cert-form-label">
                <i class="bi bi-person"></i>
                Campus Head Name
              </label>
              <input type="text" 
                     name="campus_head_name" 
                     class="cert-form-input" 
                     placeholder="Dr. Juan Dela Cruz">
            </div>

            <div class="cert-form-group">
              <label class="cert-form-label">
                <i class="bi bi-briefcase"></i>
                Campus Head Title
              </label>
              <input type="text" 
                     name="campus_head_title" 
                     class="cert-form-input" 
                     placeholder="Campus Director">
            </div>

            <div class="cert-form-group">
              <label class="cert-form-label">
                <i class="bi bi-geo"></i>
                Issuance Location
              </label>
              <input type="text" 
                     name="issuance_location" 
                     class="cert-form-input" 
                     placeholder="City of San Fernando, Pampanga">
            </div>

          </div>

        </div>

        <div class="cert-modal-footer">
          <button type="button" class="cert-btn-secondary" id="cancelTemplate">
            <i class="bi bi-x-circle"></i>
            Cancel
          </button>
          <button type="submit" class="cert-btn-primary">
            <i class="bi bi-check-circle"></i>
            Save Template
          </button>
        </div>

      </form>
    </div>
  </div>
</div>

<script src="script/certificate.js"></script>