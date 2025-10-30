<?php
include '../config/db.php';

$semesters = $conn->query("SELECT * FROM semesters ORDER BY start_date DESC")
                  ->fetchAll(PDO::FETCH_ASSOC);

$today = date('Y-m-d');
$activeCount = 0;
$upcomingCount = 0;
$publishedCount = 0;

foreach ($semesters as $s) {
  if ($s['is_published']) $publishedCount++;
  if ($today < $s['submission_start']) $upcomingCount++;
  elseif ($today >= $s['submission_start'] && $today <= $s['submission_end']) $activeCount++;
}
?>

<div class="sem-container">
  
  <!-- Header -->
  <div class="sem-header">
    <div class="sem-title-section">
      <div class="sem-icon">
        <i class="bi bi-calendar3"></i>
      </div>
      <div class="sem-title-text">
        <h2 class="sem-main-title">Semesters</h2>
        <p class="sem-subtitle">Manage academic semesters and submission windows</p>
      </div>
    </div>
    <div class="sem-header-actions">
      <button class="sem-btn-add" id="addSemesterBtn" type="button">
        <i class="bi bi-plus-circle-fill"></i>
        Add Semester
      </button>
      <button class="sem-btn-refresh" id="refreshSemesters" type="button">
        <i class="bi bi-arrow-clockwise"></i>
      </button>
    </div>
  </div>

  <!-- Stats Cards -->
  <div class="sem-stats-grid">
    
    <div class="sem-stat-card sem-card-total">
      <div class="sem-stat-icon">
        <i class="bi bi-collection-fill"></i>
      </div>
      <div class="sem-stat-content">
        <h3 class="sem-stat-value"><?= count($semesters) ?></h3>
        <p class="sem-stat-label">Total Semesters</p>
      </div>
    </div>

    <div class="sem-stat-card sem-card-active">
      <div class="sem-stat-icon">
        <i class="bi bi-calendar-check-fill"></i>
      </div>
      <div class="sem-stat-content">
        <h3 class="sem-stat-value"><?= $activeCount ?></h3>
        <p class="sem-stat-label">Active Submissions</p>
      </div>
    </div>

    <div class="sem-stat-card sem-card-published">
      <div class="sem-stat-icon">
        <i class="bi bi-megaphone-fill"></i>
      </div>
      <div class="sem-stat-content">
        <h3 class="sem-stat-value"><?= $publishedCount ?></h3>
        <p class="sem-stat-label">Published Lists</p>
      </div>
    </div>

    <div class="sem-stat-card sem-card-upcoming">
      <div class="sem-stat-icon">
        <i class="bi bi-clock-fill"></i>
      </div>
      <div class="sem-stat-content">
        <h3 class="sem-stat-value"><?= $upcomingCount ?></h3>
        <p class="sem-stat-label">Upcoming Semesters</p>
      </div>
    </div>

  </div>

  <!-- Table Card -->
  <div class="sem-table-card">
    <div class="sem-table-wrapper">
      <table class="sem-data-table">
        <thead>
          <tr>
            <th class="sem-col-name">Semester Name</th>
            <th class="sem-col-year">School Year</th>
            <th class="sem-col-date">Start</th>
            <th class="sem-col-date">End</th>
            <th class="sem-col-date">Submission Start</th>
            <th class="sem-col-date">Submission End</th>
            <th class="sem-col-status">Status</th>
            <th class="sem-col-published">Published</th>
            <th class="sem-col-action">Actions</th>
          </tr>
        </thead>
        <tbody id="semestersBody">
          <?php
          foreach ($semesters as $s):
            $status = 'Upcoming'; 
            $statusClass = 'sem-status-upcoming';
            
            if ($today > $s['submission_end']) { 
              $status = 'Closed'; 
              $statusClass = 'sem-status-closed';
            } elseif ($today >= $s['submission_start'] && $today <= $s['submission_end']) { 
              $status = 'Active'; 
              $statusClass = 'sem-status-active';
            }

            // Prepare data for JavaScript
            $semesterData = htmlspecialchars(json_encode([
              'semester_id' => $s['semester_id'],
              'semester_name' => $s['semester_name'],
              'start_date' => $s['start_date'],
              'end_date' => $s['end_date'],
              'submission_start' => $s['submission_start'],
              'submission_end' => $s['submission_end'],
              'is_published' => $s['is_published']
            ]), ENT_QUOTES, 'UTF-8');
          ?>
          <tr class="sem-table-row" 
              data-semester-id="<?= $s['semester_id'] ?>"
              data-semester='<?= $semesterData ?>'>
            <td class="sem-name-cell">
              <span class="sem-name-badge"><?= htmlspecialchars($s['semester_name']) ?></span>
            </td>
            <td class="sem-year-cell">
              <?= htmlspecialchars(date('Y', strtotime($s['start_date']))) ?>‑<?= htmlspecialchars(date('Y', strtotime($s['end_date']))) ?>
            </td>
            <td class="sem-date-cell"><?= date('M d, Y', strtotime($s['start_date'])) ?></td>
            <td class="sem-date-cell"><?= date('M d, Y', strtotime($s['end_date'])) ?></td>
            <td class="sem-date-cell"><?= date('M d, Y', strtotime($s['submission_start'])) ?></td>
            <td class="sem-date-cell"><?= date('M d, Y', strtotime($s['submission_end'])) ?></td>
            <td class="sem-status-cell">
              <span class="sem-status-badge <?= $statusClass ?>">
                <i class="bi bi-circle-fill"></i>
                <?= $status ?>
              </span>
            </td>
            <td class="sem-published-cell">
              <?php if ($s['is_published']): ?>
                <span class="sem-published-badge sem-pub-yes">
                  <i class="bi bi-check-circle-fill"></i>
                  Yes
                </span>
              <?php else: ?>
                <span class="sem-published-badge sem-pub-no">
                  <i class="bi bi-x-circle-fill"></i>
                  No
                </span>
              <?php endif; ?>
            </td>
            <td class="sem-action-cell">
              <div class="sem-action-group">
                <button class="sem-action-btn sem-btn-edit" 
                        type="button"
                        onclick="editSemester(<?= $s['semester_id'] ?>)"
                        title="Edit">
                  <i class="bi bi-pencil-square"></i>
                </button>
                <button class="sem-action-btn sem-btn-publish" 
                        type="button"
                        onclick="togglePublish(<?= $s['semester_id'] ?>, <?= $s['is_published'] ?>)"
                        title="<?= $s['is_published'] ? 'Unpublish' : 'Publish' ?>">
                  <i class="bi bi-megaphone"></i>
                </button>
                <button class="sem-action-btn sem-btn-delete" 
                        type="button"
                        onclick="deleteSemester(<?= $s['semester_id'] ?>)"
                        title="Delete">
                  <i class="bi bi-trash"></i>
                </button>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Legend -->
  <div class="sem-legend">
    <div class="sem-legend-item">
      <span class="sem-legend-badge sem-legend-active">Active</span>
      <span class="sem-legend-text">Accepting submissions</span>
    </div>
    <div class="sem-legend-item">
      <span class="sem-legend-badge sem-legend-upcoming">Upcoming</span>
      <span class="sem-legend-text">Not yet started</span>
    </div>
    <div class="sem-legend-item">
      <span class="sem-legend-badge sem-legend-closed">Closed</span>
      <span class="sem-legend-text">Submission ended</span>
    </div>
  </div>

</div>

<!-- Modal -->
<div class="modal fade" id="semesterModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content sem-modal-content">
      <form id="semesterForm">
        <div class="modal-header sem-modal-header">
          <h5 class="modal-title sem-modal-title" id="semesterModalTitle">
            <i class="bi bi-calendar-plus"></i>
            <span>Add Semester</span>
          </h5>
          <button type="button" class="btn-close sem-modal-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body sem-modal-body">
          <input type="hidden" name="semester_id" id="semesterId">
          
          <div class="sem-form-group">
            <label class="sem-form-label">
              <i class="bi bi-tag"></i>
              Semester Name
            </label>
            <input type="text" 
                   class="sem-form-input" 
                   name="semester_name" 
                   id="semesterName"
                   placeholder="e.g., 1st Semester" 
                   required>
          </div>

          <div class="sem-form-row">
            <div class="sem-form-group">
              <label class="sem-form-label">
                <i class="bi bi-calendar-event"></i>
                Start Date
              </label>
              <input type="date" 
                     class="sem-form-input" 
                     name="start_date" 
                     id="startDate"
                     required>
            </div>
            <div class="sem-form-group">
              <label class="sem-form-label">
                <i class="bi bi-calendar-event"></i>
                End Date
              </label>
              <input type="date" 
                     class="sem-form-input" 
                     name="end_date" 
                     id="endDate"
                     required>
            </div>
          </div>

          <div class="sem-form-row">
            <div class="sem-form-group">
              <label class="sem-form-label">
                <i class="bi bi-calendar-check"></i>
                Submission Start
              </label>
              <input type="date" 
                     class="sem-form-input" 
                     name="submission_start" 
                     id="submissionStart"
                     required>
            </div>
            <div class="sem-form-group">
              <label class="sem-form-label">
                <i class="bi bi-calendar-x"></i>
                Submission End
              </label>
              <input type="date" 
                     class="sem-form-input" 
                     name="submission_end" 
                     id="submissionEnd"
                     required>
            </div>
          </div>

        </div>
        <div class="modal-footer sem-modal-footer">
          <button type="submit" class="sem-btn-save">
            <i class="bi bi-check-circle-fill"></i>
            Save Semester
          </button>
          <button type="button" class="sem-btn-cancel" data-bs-dismiss="modal">
            <i class="bi bi-x-circle-fill"></i>
            Cancel
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
// Inline JavaScript for better button handling
function editSemester(semesterId) {
    const row = document.querySelector(`tr[data-semester-id="${semesterId}"]`);
    if (row) {
        const semesterData = JSON.parse(row.dataset.semester);
        
        // Fill modal form
        document.getElementById('semesterId').value = semesterData.semester_id;
        document.getElementById('semesterName').value = semesterData.semester_name;
        document.getElementById('startDate').value = semesterData.start_date;
        document.getElementById('endDate').value = semesterData.end_date;
        document.getElementById('submissionStart').value = semesterData.submission_start;
        document.getElementById('submissionEnd').value = semesterData.submission_end;
        
        // Update modal title
        document.querySelector('#semesterModalTitle span').textContent = 'Edit Semester';
        
        // Show modal
        const modal = new bootstrap.Modal(document.getElementById('semesterModal'));
        modal.show();
    }
}

function togglePublish(semesterId, isPublished) {
    const action = isPublished ? 'unpublish' : 'publish';
    const message = isPublished 
        ? 'Are you sure you want to unpublish this semester?' 
        : 'Are you sure you want to publish this semester?';
    
    if (confirm(message)) {
        // Call your API to toggle publish status
        fetch('api/semesters/semester_crud.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'togglePublish',
                semester_id: semesterId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload(); // Refresh the page
            } else {
                alert('Failed to ' + action + ' semester: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(error => {
            alert('Error: ' + error.message);
        });
    }
}

function deleteSemester(semesterId) {
    if (confirm('Are you sure you want to delete this semester? This action cannot be undone.')) {
        // Call your API to delete semester
        fetch('api/semesters/semester_crud.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'delete',
                semester_id: semesterId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload(); // Refresh the page
            } else {
                alert('Failed to delete semester: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(error => {
            alert('Error: ' + error.message);
        });
    }
}

// Add Semester button
document.getElementById('addSemesterBtn').addEventListener('click', function() {
    // Clear form
    document.getElementById('semesterForm').reset();
    document.getElementById('semesterId').value = '';
    
    // Update modal title
    document.querySelector('#semesterModalTitle span').textContent = 'Add Semester';
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('semesterModal'));
    modal.show();
});

// Refresh button
document.getElementById('refreshSemesters').addEventListener('click', function() {
    location.reload();
});

// Form submission
document.getElementById('semesterForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const action = formData.get('semester_id') ? 'update' : 'create';
    
    // Convert to JSON
    const data = {
        action: action
    };
    for (let [key, value] of formData.entries()) {
        data[key] = value;
    }
    
    fetch('api/semesters/semester_crud.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('Error: ' + (data.message || 'Unknown error'));
        }
    })
    .catch(error => {
        alert('Error: ' + error.message);
    });
});
</script>

<!-- External script for additional functionality -->
<script src="script/semesters.js"></script>