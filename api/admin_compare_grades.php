<?php
require_once "../auth.php";
require_once "../config/db.php";

if ($_SESSION['role'] !== 'admin') exit;

$subId = $_GET['submission_id'] ?? 0;
if (!$subId) {
  exit('<div class="alert alert-warning">Missing submission ID.</div>');
}

/* ---------- Main submission + student info ---------- */
$qInfo = $conn->prepare("
  SELECT s.submission_id, s.student_id, s.semester_id,
         u.full_name, u.email,
         u.course_id, c.course_code,
         u.department_id, u.campus_id,
         se.semester_name, s.status
    FROM submissions s
    JOIN users u  ON s.student_id = u.user_id
    JOIN semesters se ON s.semester_id = se.semester_id
    LEFT JOIN courses c ON u.course_id = c.course_id
   WHERE s.submission_id = ?");
$qInfo->execute([$subId]);
$info = $qInfo->fetch(PDO::FETCH_ASSOC);
if(!$info){
  exit('<div class="alert alert-danger">Submission not found.</div>');
}

/* ---------- Extract student number from email ---------- */
$studentNum = '';
if (!empty($info['email'])) {
  $parts = explode('@', $info['email']);
  $studentNum = $parts[0];
}

/* ---------- Subjects with UPDATED JOIN LOGIC ---------- */
$q = $conn->prepare("
  SELECT 
    ss.subject_record_id,
    ss.course_code, 
    ss.section, 
    ss.units, 
    ss.equivalent_grade AS student_grade,
    og.grade_id, 
    og.grade_file, 
    og.subject_name AS teacher_subject_name,
    og.course_code AS teacher_course_code,
    t.full_name AS teacher_name
  FROM submitted_subjects ss
  LEFT JOIN official_grades og
    ON og.semester_id = ss.semester_id
    AND UPPER(TRIM(og.course_code)) = UPPER(TRIM(ss.course_code))
    AND UPPER(TRIM(og.section)) = UPPER(TRIM(ss.section))
    AND og.department_id = ?
    AND og.campus_id = ?
  LEFT JOIN users t ON t.user_id = og.teacher_id
  WHERE ss.submission_id = ?
  ORDER BY ss.subject_record_id ASC
");
$q->execute([$info['department_id'], $info['campus_id'], $subId]);
$rows = $q->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Custom styles for the comparison modal -->
<style>
.comparison-header {
  background: linear-gradient(135deg, #A50000 0%, #7a0000 100%);
  color: white;
  padding: 1.5rem;
  border-radius: 12px 12px 0 0;
  margin: -1rem -1rem 1.5rem -1rem;
}

.comparison-header h5 {
  margin: 0;
  font-weight: 700;
  font-size: 1.25rem;
}

.student-info-card {
  background: #f8f9fa;
  border-left: 4px solid #A50000;
  padding: 1rem;
  border-radius: 8px;
  margin-bottom: 1.5rem;
}

.student-info-card strong {
  color: #A50000;
  display: inline-block;
  min-width: 140px;
}

.document-card {
  background: white;
  border: 2px solid #e2e8f0;
  border-radius: 12px;
  padding: 1rem;
  text-align: center;
  transition: all 0.3s ease;
  height: 100%;
}

.document-card:hover {
  border-color: #A50000;
  box-shadow: 0 4px 12px rgba(165, 0, 0, 0.15);
}

.document-card h6 {
  color: #A50000;
  font-weight: 700;
  margin-bottom: 1rem;
  font-size: 0.9rem;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.document-preview {
  background: #f8f9fa;
  border-radius: 8px;
  padding: 1rem;
  min-height: 220px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.document-preview img {
  max-width: 100%;
  max-height: 200px;
  object-fit: contain;
  border-radius: 6px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.formal-picture-preview img {
  width: 200px;
  height: 200px;
  object-fit: cover;
  border-radius: 8px;
}

.pdf-link {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.75rem 1.5rem;
  background: linear-gradient(135deg, #A50000 0%, #7a0000 100%);
  color: white;
  text-decoration: none;
  border-radius: 8px;
  font-weight: 600;
  transition: all 0.3s ease;
  box-shadow: 0 4px 12px rgba(165, 0, 0, 0.2);
}

.pdf-link:hover {
  color: white;
  transform: translateY(-2px);
  box-shadow: 0 6px 16px rgba(165, 0, 0, 0.3);
}

.no-file-message {
  color: #6c757d;
  font-style: italic;
  padding: 2rem;
  background: #f8f9fa;
  border-radius: 8px;
  border: 2px dashed #dee2e6;
}

.table-maroon {
  background: linear-gradient(135deg, #A50000 0%, #8a0000 100%);
}

.editable-course {
  background: #fff3cd;
  padding: 2px 6px;
  border-radius: 4px;
  border: 1px dashed #ffc107;
  cursor: text;
  transition: all 0.3s ease;
}

.editable-course:focus {
  background: #fff;
  border-color: #A50000;
  outline: none;
}

.btn-save-course {
  font-size: 0.75rem;
  padding: 0.25rem 0.5rem;
}

.action-buttons {
  display: flex;
  gap: 0.75rem;
  justify-content: flex-end;
  margin-top: 1.5rem;
  padding-top: 1.5rem;
  border-top: 2px solid #e2e8f0;
}

.action-buttons .btn {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.75rem 1.5rem;
  font-weight: 600;
  border-radius: 8px;
  transition: all 0.3s ease;
}

.action-buttons .btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.match-info {
  font-size: 0.85rem;
  color: #6c757d;
  margin-top: 0.25rem;
}

.match-info i {
  font-size: 0.75rem;
}

@media (max-width: 768px) {
  .document-card {
    margin-bottom: 1rem;
  }
  
  .action-buttons {
    flex-direction: column;
  }
  
  .action-buttons .btn {
    width: 100%;
  }
}
</style>

<div class="comparison-header">
  <h5><i class="bi bi-files"></i> Grade Comparison & Verification</h5>
</div>

<div class="student-info-card">
  <div class="row">
    <div class="col-md-6">
      <p class="mb-2"><strong>Student Name:</strong> <?= htmlspecialchars($info['full_name']); ?></p>
      <p class="mb-2"><strong>Student ID No.:</strong> <?= htmlspecialchars($studentNum ?: '— Not available —'); ?></p>
    </div>
    <div class="col-md-6">
      <p class="mb-2"><strong>Course Code:</strong> <?= htmlspecialchars($info['course_code'] ?? '—'); ?></p>
      <p class="mb-2"><strong>Semester:</strong> <?= htmlspecialchars($info['semester_name']); ?></p>
    </div>
  </div>
  <p class="mb-0">
    <strong>Status:</strong>
    <span class="badge bg-<?=
      $info['status']=='approved'?'success':
      ($info['status']=='rejected'?'danger':'warning')
    ?>">
      <?= ucfirst($info['status']); ?>
    </span>
  </p>
</div>

<h6 class="mb-3" style="color: #A50000; font-weight: 700;">
  <i class="bi bi-file-earmark-image"></i> Submitted Documents
</h6>

<div class="row mb-4">
  <!-- Student ID Card -->
  <div class="col-md-4 mb-3">
    <div class="document-card">
      <h6><i class="bi bi-person-badge"></i> Student ID Card</h6>
      <div class="document-preview">
        <?php
        $stmt = $conn->prepare("SELECT student_id_card_blob, student_id_card_mime FROM submissions WHERE submission_id = ?");
        $stmt->execute([$subId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($row && !empty($row['student_id_card_blob'])) {
            $isPdf = (strpos($row['student_id_card_mime'], 'pdf') !== false);
            if ($isPdf) {
                echo '<a href="../api/file_blob.php?type=student_id_card&id=' . $subId . '" 
                         target="_blank" 
                         class="pdf-link">
                        <i class="bi bi-file-earmark-pdf"></i> 
                        <span>Open PDF</span>
                      </a>';
            } else {
                echo '<img src="../api/file_blob.php?type=student_id_card&id=' . $subId . '" 
                           alt="Student ID" 
                           class="img-fluid"
                           onerror="this.parentElement.innerHTML=\'<div class=\\\'no-file-message\\\'><i class=\\\'bi bi-exclamation-circle\\\'></i><br>Failed to load image</div>\'">';
            }
        } else {
            echo '<div class="no-file-message">
                    <i class="bi bi-inbox"></i><br>
                    No file uploaded
                  </div>';
        }
        ?>
      </div>
    </div>
  </div>

  <!-- Certificate of Registration (COR) -->
  <div class="col-md-4 mb-3">
    <div class="document-card">
      <h6><i class="bi bi-file-earmark-text"></i> Certificate of Registration</h6>
      <div class="document-preview">
        <?php
        $stmt = $conn->prepare("SELECT certificate_of_registration_blob, certificate_of_registration_mime FROM submissions WHERE submission_id = ?");
        $stmt->execute([$subId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($row && !empty($row['certificate_of_registration_blob'])) {
            $isPdf = (strpos($row['certificate_of_registration_mime'], 'pdf') !== false);
            if ($isPdf) {
                echo '<a href="../api/file_blob.php?type=certificate_of_registration&id=' . $subId . '" 
                         target="_blank" 
                         class="pdf-link">
                        <i class="bi bi-file-earmark-pdf"></i> 
                        <span>Open PDF</span>
                      </a>';
            } else {
                echo '<img src="../api/file_blob.php?type=certificate_of_registration&id=' . $subId . '" 
                           alt="COR" 
                           class="img-fluid"
                           onerror="this.parentElement.innerHTML=\'<div class=\\\'no-file-message\\\'><i class=\\\'bi bi-exclamation-circle\\\'></i><br>Failed to load image</div>\'">';
            }
        } else {
            echo '<div class="no-file-message">
                    <i class="bi bi-inbox"></i><br>
                    No file uploaded
                  </div>';
        }
        ?>
      </div>
    </div>
  </div>

  <!-- Formal Picture -->
  <div class="col-md-4 mb-3">
    <div class="document-card">
      <h6><i class="bi bi-person-square"></i> Formal Picture</h6>
      <div class="document-preview formal-picture-preview">
        <?php
        $stmt = $conn->prepare("SELECT formal_picture_blob, formal_picture_mime FROM submissions WHERE submission_id = ?");
        $stmt->execute([$subId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($row && !empty($row['formal_picture_blob'])) {
            echo '<img src="../api/file_blob.php?type=formal_picture&id=' . $subId . '" 
                       alt="Formal Picture" 
                       class="img-fluid"
                       onerror="this.parentElement.innerHTML=\'<div class=\\\'no-file-message\\\'><i class=\\\'bi bi-exclamation-circle\\\'></i><br>Failed to load image</div>\'">';
        } else {
            echo '<div class="no-file-message">
                    <i class="bi bi-inbox"></i><br>
                    No picture uploaded
                  </div>';
        }
        ?>
      </div>
    </div>
  </div>
</div>

<h6 class="mb-3" style="color: #A50000; font-weight: 700;">
  <i class="bi bi-card-checklist"></i> Grade Verification Table
</h6>

<div class="table-responsive mb-4">
  <table class="table table-bordered align-middle small text-center">
    <thead class="table-maroon text-white">
      <tr>
        <th>#</th>
        <th>Student's Course Code</th>
        <th>Year & Section</th>
        <th>Units</th>
        <th>Student Grade</th>
        <th>Official Grade</th>
        <th>Grade Status</th>
        <th>Teacher File</th>
        <th>Teacher Subject</th>
        <th>Teacher Course Code</th>
        <th>Teacher</th>
        <th>Match Status</th>
      </tr>
    </thead>
    <tbody>
    <?php 
    $i = 1;
    foreach($rows as $r){
      $hasRecord = $r['grade_file'] ? true : false;
      $clr   = $hasRecord ? 'success' : 'danger';
      $status = $hasRecord ? 'Found' : 'Not Found';
      
      echo "<tr class='table-$clr' data-subject-id='{$r['subject_record_id']}'>
              <td>$i</td>
              <td>
                <span class='editable-course' contenteditable='true' data-original='{$r['course_code']}'>"
                  .htmlspecialchars($r['course_code'])."
                </span>
                <button class='btn btn-sm btn-outline-primary btn-save-course ms-2' style='display:none;'>Save</button>
              </td>
              <td>{$r['section']}</td>
              <td>{$r['units']}</td>
              <td><strong>{$r['student_grade']}</strong></td>
              <td>";
      
      if ($hasRecord && $studentNum) {
          echo "<span class=\"official-grade\" data-grade-id=\"{$r['grade_id']}\" data-student-no=\"{$studentNum}\" data-student-grade=\"{$r['student_grade']}\">
                  <i class='bi bi-hourglass-split'></i> Checking...
                </span>";
      } else {
          echo "<span class='text-muted'>—</span>";
      }
      
      echo "</td>
              <td>";
      
      if ($hasRecord && $studentNum) {
          echo "<span class=\"grade-status\" data-grade-id=\"{$r['grade_id']}\" data-student-no=\"{$studentNum}\" data-student-grade=\"{$r['student_grade']}\">
                  <i class='bi bi-hourglass-split'></i> Checking...
                </span>";
      } else {
          echo "<span class='badge bg-secondary'>N/A</span>";
      }
      
      echo "</td>
              <td>";
      
      if ($hasRecord) {
          echo "<a href=\"../download_grade.php?id={$r['grade_id']}\" target=\"_blank\" class=\"btn btn-sm btn-outline-primary\">
                  <i class=\"bi bi-download\"></i> View
                </a>";
      } else {
          echo "<span class='text-muted'>—</span>";
      }
      
      echo "</td>
              <td>".htmlspecialchars($r['teacher_subject_name'] ?? '—')."</td>
              <td>".htmlspecialchars($r['teacher_course_code'] ?? '—')."</td>
              <td>".htmlspecialchars($r['teacher_name'] ?? '—')."</td>
              <td><span class='badge bg-$clr'>".ucfirst($status)."</span></td>
            </tr>";
      $i++;
    }
    ?>
    </tbody>
  </table>
</div>

<?php if (count($rows) === 0): ?>
<div class="alert alert-warning">
  <i class="bi bi-exclamation-triangle"></i>
  No subjects found in this submission.
</div>
<?php endif; ?>

<script>
// ═══════════════════════════════════════════════════════════
// EDITABLE COURSE CODE FUNCTIONALITY
// ═══════════════════════════════════════════════════════════
document.querySelectorAll('.editable-course').forEach(span => {
  span.addEventListener('input', function() {
    const btn = this.parentElement.querySelector('.btn-save-course');
    btn.style.display = (this.textContent.trim() !== this.dataset.original.trim()) ? 'inline-block' : 'none';
  });
});

document.querySelectorAll('.btn-save-course').forEach(btn => {
  btn.addEventListener('click', async function() {
    const row = this.closest('tr');
    const subjectId = row.dataset.subjectId;
    const newCode = row.querySelector('.editable-course').textContent.trim();
    if (!subjectId || !newCode) return;
    
    this.disabled = true;
    this.textContent = 'Saving...';
    
    try {
      const res = await fetch('../api/update_subject_course_code.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ subject_id: subjectId, course_code: newCode })
      });
      const data = await res.json();
      
      if (data.success) {
        row.querySelector('.editable-course').dataset.original = newCode;
        this.style.display = 'none';
        Swal.fire({
          icon: 'success',
          title: 'Updated!',
          text: 'Course code updated successfully. Reloading comparison...',
          timer: 1500,
          confirmButtonColor: '#A50000'
        }).then(() => {
          // Reload the modal content
          location.reload();
        });
      } else {
        Swal.fire({
          icon: 'error',
          title: 'Error',
          text: data.message,
          confirmButtonColor: '#A50000'
        });
      }
    } catch (err) {
      Swal.fire({
        icon: 'error',
        title: 'Error',
        text: err.message,
        confirmButtonColor: '#A50000'
      });
    }
    
    this.disabled = false;
    this.textContent = 'Save';
  });
});

// ═══════════════════════════════════════════════════════════
// OFFICIAL GRADE VERIFICATION
// ═══════════════════════════════════════════════════════════
document.querySelectorAll('.official-grade').forEach(span => {
  const gradeId = span.getAttribute('data-grade-id');
  const studentNo = span.getAttribute('data-student-no');
  const studentGrade = span.getAttribute('data-student-grade');
  
  fetch('../api/admin_grade_match.php?grade_id=' + gradeId + '&student_no=' + studentNo + '&student_grade=' + studentGrade)
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        span.innerHTML = `<strong>${data.official_grade}</strong>`;
        
        // Update the status cell in the same row
        const statusSpan = span.closest('tr').querySelector('.grade-status');
        if (statusSpan) {
          statusSpan.innerHTML = data.is_match 
            ? '<span class="badge bg-success"><i class="bi bi-check-circle"></i> Match</span>' 
            : '<span class="badge bg-danger"><i class="bi bi-x-circle"></i> Mismatch</span>';
        }
        
        // Change row background based on match
        if (!data.is_match) {
          span.closest('tr').classList.remove('table-success');
          span.closest('tr').classList.add('table-warning');
        }
      } else {
        span.innerHTML = '<span class="text-muted">—</span>';
        const statusSpan = span.closest('tr').querySelector('.grade-status');
        if (statusSpan) {
          statusSpan.innerHTML = '<span class="badge bg-secondary">No Data</span>';
        }
      }
    })
    .catch(() => {
      span.innerHTML = '<span class="text-danger">Error</span>';
      const statusSpan = span.closest('tr').querySelector('.grade-status');
      if (statusSpan) {
        statusSpan.innerHTML = '<span class="badge bg-danger">Error</span>';
      }
    });
});
</script>

<?php if ($info['status'] === 'pending'): ?>
<div class="action-buttons">
  <button id="btnResubmit" class="btn btn-outline-primary">
    <i class="bi bi-arrow-repeat"></i> 
    <span>Request Resubmission</span>
  </button>
  <button id="btnReject" class="btn btn-outline-danger">
    <i class="bi bi-x-circle"></i> 
    <span>Decline</span>
  </button>
  <button id="btnApprove" class="btn btn-success">
    <i class="bi bi-check-circle"></i> 
    <span>Accept</span>
  </button>
</div>

<script>
const submissionId = <?= (int)$info['submission_id'];?>;

// ═══════════════════════════════════════════════════════════
// APPROVE SUBMISSION
// ═══════════════════════════════════════════════════════════
document.getElementById('btnApprove').addEventListener('click', () => updateStatus('approved'));

// ═══════════════════════════════════════════════════════════
// REJECT SUBMISSION
// ═══════════════════════════════════════════════════════════
document.getElementById('btnReject').addEventListener('click', () => updateStatus('rejected'));

// ═══════════════════════════════════════════════════════════
// REQUEST RESUBMISSION
// ═══════════════════════════════════════════════════════════
document.getElementById('btnResubmit').addEventListener('click', async () => {
  const { value: reason } = await Swal.fire({
    title: 'Request Resubmission',
    input: 'textarea',
    inputLabel: 'Reason for resubmission',
    inputPlaceholder: 'Enter your reason here...',
    inputAttributes: { 'aria-label': 'Reason' },
    showCancelButton: true,
    confirmButtonText: 'Send & Delete Submission',
    confirmButtonColor: '#0d6efd',
    cancelButtonColor: '#6c757d'
  });
  
  if (!reason) return;
  
  try {
    const res = await fetch('../api/update_submission_status.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({
        submission_id: submissionId,
        status: 'resubmit',
        reason: reason
      })
    });
    
    const data = await res.json();
    
    if (data.success) {
      Swal.fire({
        icon: 'success',
        title: 'Notified!',
        text: data.message,
        confirmButtonColor: '#A50000'
      }).then(() => {
        // Close modal and reload pending list
        const modal = bootstrap.Modal.getInstance(document.getElementById('compareModal'));
        if (modal) modal.hide();
        
        // Remove the row from pending table
        const row = document.querySelector(`#pendingTable tbody tr[data-id="${submissionId}"]`);
        if (row) row.remove();
      });
    } else {
      Swal.fire({
        icon: 'error',
        title: 'Error',
        text: data.message,
        confirmButtonColor: '#A50000'
      });
    }
  } catch (err) {
    Swal.fire({
      icon: 'error',
      title: 'Error',
      text: err.message,
      confirmButtonColor: '#A50000'
    });
  }
});

// ═══════════════════════════════════════════════════════════
// UPDATE SUBMISSION STATUS (APPROVE/REJECT)
// ═══════════════════════════════════════════════════════════
async function updateStatus(newStatus) {
  const confirm = await Swal.fire({
    title: (newStatus === 'approved' ? 'Accept' : 'Decline') + ' Submission?',
    text: newStatus === 'approved' 
      ? 'This will add the student to the achievers list.'
      : 'This will reject the submission permanently.',
    icon: 'question',
    showCancelButton: true,
    confirmButtonColor: (newStatus === 'approved' ? '#198754' : '#dc3545'),
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Yes, continue'
  });
  
  if (!confirm.isConfirmed) return;
  
  try {
    const res = await fetch('../api/update_submission_status.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({
        submission_id: submissionId,
        status: newStatus
      })
    });
    
    const data = await res.json();
    
    if (data.success) {
      Swal.fire({
        icon: 'success',
        title: 'Updated!',
        text: data.message,
        confirmButtonColor: '#A50000'
      }).then(() => {
        // Close modal and reload pending list
        const modal = bootstrap.Modal.getInstance(document.getElementById('compareModal'));
        if (modal) modal.hide();
        
        // Remove the row from pending table
        const row = document.querySelector(`#pendingTable tbody tr[data-id="${submissionId}"]`);
        if (row) row.remove();
      });
    } else {
      Swal.fire({
        icon: 'error',
        title: 'Error',
        text: data.message,
        confirmButtonColor: '#A50000'
      });
    }
  } catch (err) {
    Swal.fire({
      icon: 'error',
      title: 'Error',
      text: err.message,
      confirmButtonColor: '#A50000'
    });
  }
}
</script>
<?php endif; ?>