<?php
require_once "../auth.php";
require_once "../config/db.php";

if ($_SESSION['role'] !== 'admin') exit;

$subId = $_GET['submission_id'] ?? 0;
if (!$subId) {
  exit('<div class="alert alert-warning">Missing submission ID.</div>');
}

/* ---------- Main submission + student info ---------- */
$qInfo = $conn->prepare("
  SELECT s.submission_id, s.student_id, s.semester_id,
         u.full_name, u.email,
         u.course_id, c.course_code,
         se.semester_name, s.status
    FROM submissions s
    JOIN users u  ON s.student_id = u.user_id
    JOIN semesters se ON s.semester_id = se.semester_id
    LEFT JOIN courses c ON u.course_id = c.course_id
   WHERE s.submission_id = ?");
$qInfo->execute([$subId]);
$info = $qInfo->fetch(PDO::FETCH_ASSOC);
if(!$info){
  exit('<div class="alert alert-danger">Submission not found.</div>');
}

/* ---------- Extract student number from email ---------- */
$studentNum = '';
if (!empty($info['email'])) {
  $parts = explode('@', $info['email']);
  $studentNum = $parts[0];
}

/* ---------- Subjects ---------- */
$q = $conn->prepare("
  SELECT 
    ss.subject_record_id,
    ss.course_code, ss.section, ss.units, ss.equivalent_grade AS student_grade,
    og.grade_id, og.grade_file, t.full_name AS teacher_name,
    og.subject_name AS teacher_course_code
  FROM submitted_subjects ss
  LEFT JOIN official_grades og
    ON og.semester_id = ss.semester_id
    AND og.subject_name = ss.course_code
    AND og.section = ss.section
    AND og.department_id = (
      SELECT department_id FROM users WHERE user_id = ss.student_id
    )
    AND og.campus_id = (
      SELECT campus_id FROM users WHERE user_id = ss.student_id
    )
  LEFT JOIN users t ON t.user_id = og.teacher_id
  WHERE ss.submission_id = ?
");
$q->execute([$subId]);
$rows = $q->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- The rest of your HTML and JS is correct as you posted above! -->

<div class="mb-3">
  <strong>Student Name:</strong> <?= htmlspecialchars($info['full_name']); ?><br>
  <strong>Student ID No.:</strong> <?= htmlspecialchars($studentNum ?: '— Not available —'); ?><br>
  <strong>Course Code:</strong> <?= htmlspecialchars($info['course_code'] ?? '—'); ?><br>
  <strong>Semester:</strong> <?= htmlspecialchars($info['semester_name']); ?><br>
  <strong>Status:</strong>
  <span class="badge bg-<?=
    $info['status']=='approved'?'success':
    ($info['status']=='rejected'?'danger':'warning')
  ?>">
    <?= ucfirst($info['status']); ?>
  </span>
</div>

<div class="row mb-4 text-center">
  <!-- Student ID -->
  <div class="col-md-4">
    <h6 class="fw-semibold mb-2">Student ID Card</h6>
    <?php
    $stmt = $conn->prepare("SELECT student_id_card_blob, student_id_card_mime FROM submissions WHERE submission_id=?");
    $stmt->execute([$subId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row && !empty($row['student_id_card_blob'])) {
        $isPdf = (strpos($row['student_id_card_mime'], 'pdf') !== false);
        if ($isPdf) {
            echo '<a href="../api/file_blob.php?type=student_id_card&id=' . $subId . '" target="_blank" class="btn btn-outline-maroon btn-sm">
                    <i class="bi bi-file-earmark-pdf"></i> Open PDF
                  </a>';
        } else {
            echo '<img src="../api/file_blob.php?type=student_id_card&id=' . $subId . '" alt="Student ID" class="img-thumbnail" style="max-height:200px;object-fit:contain;">';
        }
    } else {
        echo '<p class="text-muted">No file uploaded or file missing.</p>';
    }
    ?>
  </div>

  <!-- COR -->
  <div class="col-md-4">
    <h6 class="fw-semibold mb-2">Certificate of Registration (COR)</h6>
    <?php
    $stmt = $conn->prepare("SELECT certificate_of_registration_blob, certificate_of_registration_mime FROM submissions WHERE submission_id=?");
    $stmt->execute([$subId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row && !empty($row['certificate_of_registration_blob'])) {
        $isPdf = (strpos($row['certificate_of_registration_mime'], 'pdf') !== false);
        if ($isPdf) {
            echo '<a href="../api/file_blob.php?type=certificate_of_registration&id=' . $subId . '" target="_blank" class="btn btn-outline-maroon btn-sm">
                    <i class="bi bi-file-earmark-pdf"></i> Open PDF
                  </a>';
        } else {
            echo '<img src="../api/file_blob.php?type=certificate_of_registration&id=' . $subId . '" alt="COR" class="img-thumbnail" style="max-height:200px;object-fit:contain;">';
        }
    } else {
        echo '<p class="text-muted">No file uploaded or file missing.</p>';
    }
    ?>
  </div>

  <!-- Formal Picture -->
  <div class="col-md-4">
    <h6 class="fw-semibold mb-2">Formal Picture</h6>
    <?php
    $stmt = $conn->prepare("SELECT formal_picture_blob, formal_picture_mime FROM submissions WHERE submission_id=?");
    $stmt->execute([$subId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row && !empty($row['formal_picture_blob'])) {
        echo '<img src="../api/file_blob.php?type=formal_picture&id=' . $subId . '" alt="Formal Picture" class="img-thumbnail formal-square" style="max-height:200px;width:200px;object-fit:cover;">';
    } else {
        echo '<p class="text-muted">No picture uploaded or file missing.</p>';
    }
    ?>
  </div>
</div>

<div class="table-responsive mb-4">
  <table class="table table-bordered align-middle small text-center">
    <thead class="table-maroon text-white">
  <tr>
    <th>#</th>
    <th>Course Code</th>
    <th>Section</th>
    <th>Units</th>
    <th>Student Grade</th>
    <th>Official Grade</th>
    <th>Grade Status</th>
    <th>Teacher File</th>
    <th>Teacher Course Code</th> <!-- NEW COLUMN -->
    <th>Teacher</th>
    <th>Status</th>
  </tr>
</thead>
<tbody>
<?php $i=1;
foreach($rows as $r){
  $hasRecord = $r['grade_file'] ? true : false;
  $clr   = $hasRecord ? 'success' : 'danger';
  $status = $hasRecord ? 'Match' : 'No record';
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
          <td>{$r['student_grade']}</td>
          <td>"; // Official Grade
  if ($hasRecord && $studentNum) {
      echo "<span class=\"official-grade\" data-grade-id=\"{$r['grade_id']}\" data-student-no=\"{$studentNum}\" data-student-grade=\"{$r['student_grade']}\">Checking...</span>";
  } else {
      echo "—";
  }
  echo "</td>
          <td>"; // Grade Status
  if ($hasRecord && $studentNum) {
      echo "<span class=\"grade-status\" data-grade-id=\"{$r['grade_id']}\" data-student-no=\"{$studentNum}\" data-student-grade=\"{$r['student_grade']}\">Checking...</span>";
  } else {
      echo "—";
  }
  echo "</td>
          <td>";
  if ($hasRecord) {
      echo "<a href=\"../download_grade.php?id={$r['grade_id']}\" target=\"_blank\" class=\"text-maroon\">View</a>";
  } else {
      echo "—";
  }
  echo "</td>
          <td>".htmlspecialchars($r['teacher_course_code'] ?? '—')."</td> <!-- NEW COLUMN -->
          <td>".($r['teacher_name']??'—')."</td>
          <td><span class='badge bg-$clr'>".ucfirst($status)."</span></td>
        </tr>";
  $i++;
}
?>
</tbody>
  </table>
  <script>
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
        Swal.fire('Updated!', 'Course code updated.', 'success');
      } else {
        Swal.fire('Error', data.message, 'error');
      }
    } catch (err) {
      Swal.fire('Error', err.message, 'error');
    }
    this.disabled = false;
    this.textContent = 'Save';
  });
});
</script>
</div>

<script>
document.querySelectorAll('.official-grade').forEach(span => {
  const gradeId = span.getAttribute('data-grade-id');
  const studentNo = span.getAttribute('data-student-no');
  const studentGrade = span.getAttribute('data-student-grade');
  fetch('../api/admin_grade_match.php?grade_id=' + gradeId + '&student_no=' + studentNo + '&student_grade=' + studentGrade)
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        span.textContent = data.official_grade;
        // Update the status cell in the same row
        const statusSpan = span.parentElement.parentElement.querySelector('.grade-status');
        if (statusSpan) {
          statusSpan.textContent = data.is_match ? 'Match' : 'Mismatch';
          statusSpan.className = 'grade-status badge ' + (data.is_match ? 'bg-success' : 'bg-danger');
        }
      } else {
        span.textContent = '—';
        const statusSpan = span.parentElement.parentElement.querySelector('.grade-status');
        if (statusSpan) {
          statusSpan.textContent = 'No record';
          statusSpan.className = 'grade-status badge bg-danger';
        }
      }
    })
    .catch(() => {
      span.textContent = 'Error';
      const statusSpan = span.parentElement.parentElement.querySelector('.grade-status');
      if (statusSpan) {
        statusSpan.textContent = 'Error';
        statusSpan.className = 'grade-status badge bg-danger';
      }
    });
});
</script>

<?php if ($info['status'] === 'pending'): ?>
<div class="text-end">
  <button id="btnResubmit" class="btn btn-outline-primary me-2"><i class="bi bi-arrow-repeat"></i> Resubmit</button>
  <button id="btnReject" class="btn btn-outline-danger me-2"><i class="bi bi-x-circle"></i> Decline</button>
  <button id="btnApprove" class="btn btn-success"><i class="bi bi-check-circle"></i> Accept</button>
</div>

<script>
const submissionId = <?= (int)$info['submission_id'];?>;

// Accept
document.getElementById('btnApprove').addEventListener('click',()=>updateStatus('approved'));

// Decline
document.getElementById('btnReject').addEventListener('click',()=>updateStatus('rejected'));

// Resubmit
document.getElementById('btnResubmit').addEventListener('click', async () => {
  const { value: reason } = await Swal.fire({
    title: 'Request Resubmission',
    input: 'textarea',
    inputLabel: 'Reason for resubmission',
    inputPlaceholder: 'Enter your reason here...',
    inputAttributes: { 'aria-label': 'Reason' },
    showCancelButton: true,
    confirmButtonText: 'Send & Delete Submission',
    confirmButtonColor: '#0d6efd'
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
    if (data.success) Swal.fire('Notified!', data.message, 'success').then(()=>location.reload());
    else Swal.fire('Error', data.message, 'error');
  } catch (err) {
    Swal.fire('Error', err.message, 'error');
  }
});

async function updateStatus(newStatus){
  const confirm = await Swal.fire({
    title:(newStatus==='approved'?'Accept':'Decline')+' Submission?',
    icon:'question',showCancelButton:true,
    confirmButtonColor:(newStatus==='approved'?'#198754':'#dc3545'),
    confirmButtonText:'Yes, continue'
  });
  if(!confirm.isConfirmed)return;
  try{
    const res=await fetch('../api/update_submission_status.php',{
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body:JSON.stringify({submission_id:submissionId,status:newStatus})
    });
    const data=await res.json();
    if(data.success)Swal.fire('Updated!',data.message,'success').then(()=>location.reload());
    else Swal.fire('Error',data.message,'error');
  }catch(err){Swal.fire('Error',err.message,'error');}
}
</script>
<?php endif; ?>