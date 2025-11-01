<?php
require_once '../config/db.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ../index.php');
    exit;
}

$studentId = $_SESSION['user_id'];

// Get student info
$stmt = $conn->prepare("
    SELECT u.full_name, u.email, c.campus_name, d.department_name, co.course_name
    FROM users u
    LEFT JOIN campuses c ON u.campus_id = c.campus_id
    LEFT JOIN departments d ON u.department_id = d.department_id
    LEFT JOIN courses co ON u.course_id = co.course_id
    WHERE u.user_id = ?
");
$stmt->execute([$studentId]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

// Get certificates count
$countStmt = $conn->prepare("SELECT COUNT(*) FROM certificates WHERE student_id = ? AND is_revoked = 0");
$countStmt->execute([$studentId]);
$totalCertificates = $countStmt->fetchColumn();
?>

<div class="student-cert-container">
  
  <!-- Header Section -->
  <div class="student-cert-header">
    <div class="student-cert-header-content">
      <div class="student-cert-icon-wrapper">
        <i class="bi bi-award-fill"></i>
      </div>
      <div class="student-cert-title-section">
        <h2 class="student-cert-main-title">My Certificates</h2>
        <p class="student-cert-subtitle">Download and verify your academic achievement certificates</p>
      </div>
    </div>
    <div class="student-cert-count-badge">
      <i class="bi bi-file-earmark-check"></i>
      <span id="certCount"><?= $totalCertificates ?></span>
    </div>
  </div>

  <!-- Student Info Card -->
  <div class="student-info-card">
    <div class="student-info-row">
      <div class="student-info-item">
        <i class="bi bi-person-fill"></i>
        <div>
          <small>Full Name</small>
          <strong><?= htmlspecialchars($student['full_name']) ?></strong>
        </div>
      </div>
      <div class="student-info-item">
        <i class="bi bi-envelope-fill"></i>
        <div>
          <small>Student ID</small>
          <strong><?= htmlspecialchars($student['email']) ?></strong>
        </div>
      </div>
      <div class="student-info-item">
        <i class="bi bi-building"></i>
        <div>
          <small>Campus</small>
          <strong><?= htmlspecialchars($student['campus_name'] ?? 'N/A') ?></strong>
        </div>
      </div>
      <div class="student-info-item">
        <i class="bi bi-book-fill"></i>
        <div>
          <small>Course</small>
          <strong><?= htmlspecialchars($student['course_name'] ?? 'N/A') ?></strong>
        </div>
      </div>
    </div>
  </div>

  <!-- Certificates Grid -->
  <div class="student-cert-grid" id="certificatesGrid">
    <!-- Loading state -->
    <div class="student-cert-loading">
      <div class="student-cert-spinner"></div>
      <p>Loading your certificates...</p>
    </div>
  </div>

  <!-- Empty State (hidden by default, shown by JS if no certificates) -->
  <div class="student-cert-empty" id="emptyState" style="display: none;">
    <div class="empty-icon">
      <i class="bi bi-inbox"></i>
    </div>
    <h3>No Certificates Yet</h3>
    <p>You don't have any certificates at the moment.</p>
    <p class="empty-hint">Certificates will appear here once you're verified as an academic achiever.</p>
  </div>

</div>

<!-- Certificate Preview Modal -->
<div class="cert-preview-modal" id="previewModal" style="display: none;">
  <div class="cert-preview-overlay"></div>
  <div class="cert-preview-content">
    <button class="cert-preview-close" id="closePreview">
      <i class="bi bi-x-lg"></i>
    </button>
    <div class="cert-preview-header">
      <i class="bi bi-file-earmark-pdf-fill"></i>
      <h3>Certificate Preview</h3>
    </div>
    <div class="cert-preview-body">
      <iframe id="previewFrame" src="" frameborder="0"></iframe>
    </div>
    <div class="cert-preview-footer">
      <button class="cert-preview-btn-secondary" id="closePreviewBtn">
        <i class="bi bi-x-circle"></i> Close
      </button>
      <button class="cert-preview-btn-primary" id="downloadFromPreview">
        <i class="bi bi-download"></i> Download
      </button>
    </div>
  </div>
</div>

<link rel="stylesheet" href="css/certificate.css">
<script src="script/certificate.js"></script>