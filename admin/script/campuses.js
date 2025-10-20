// =============================================================
// LUMINA – Campuses Page interactions (Add, Edit, Delete)
// Works with dynamic content loaded into #main-content
// =============================================================

// Delegated global listener ensures working after AJAX reload
document.addEventListener('click', async (e) => {

  // ===== ADD CAMPUS =====
  if (e.target.closest('#addCampusBtn')) {
    const { value: campusName } = await Swal.fire({
      title: 'Add Campus',
      input: 'text',
      inputPlaceholder: 'Enter campus name',
      showCancelButton: true,
      confirmButtonColor: '#A50000',
      confirmButtonText: 'Add',
      preConfirm: (v) => {
        if (!v) Swal.showValidationMessage('Please enter a campus name');
      }
    });

    if (campusName) {
      fetch('../api/academics/campus_crud.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
          action: 'add',
          campus_name: campusName
        })
      })
      .then(r => r.text())
      .then(msg => {
        Swal.fire('Added!', msg, 'success');
        reloadCampuses();
      })
      .catch(err => console.error('Add error:', err));
    }
  }

  // ===== EDIT CAMPUS =====
  if (e.target.closest('.editBtn')) {
    const btn = e.target.closest('.editBtn');
    const id = btn.dataset.id;
    const name = btn.dataset.name;

    const { value: newName } = await Swal.fire({
      title: 'Edit Campus',
      input: 'text',
      inputValue: name,
      inputLabel: 'Campus name',
      showCancelButton: true,
      confirmButtonColor: '#A50000',
      confirmButtonText: 'Update'
    });

    if (newName) {
      fetch('../api/academics/campus_crud.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
          action: 'edit',
          campus_id: id,
          campus_name: newName
        })
      })
      .then(r => r.text())
      .then(msg => {
        Swal.fire('Updated!', msg, 'success');
        reloadCampuses();
      })
      .catch(err => console.error('Edit error:', err));
    }
  }

  // ===== DELETE CAMPUS =====
  if (e.target.closest('.deleteBtn')) {
    const id = e.target.closest('.deleteBtn').dataset.id;

    const confirm = await Swal.fire({
      title: 'Delete this campus?',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Yes, delete',
      confirmButtonColor: '#A50000'
    });

    if (confirm.isConfirmed) {
      fetch('../api/academics/campus_delete.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ campus_id: id })
      })
      .then(r => r.text())
      .then(msg => {
        Swal.fire('Deleted!', msg, 'success');
        reloadCampuses();
      })
      .catch(err => console.error('Delete error:', err));
    }
  }
});

// -------------------------------------------------------------
// Helper: reload the campuses list after CRUD operation
// -------------------------------------------------------------
function reloadCampuses() {
  const main = document.getElementById('main-content');
  main.innerHTML =
    '<div class="text-center py-5"><div class="spinner-border text-maroon"></div></div>';
  fetch('academics/campuses.php')
    .then(res => res.text())
    .then(html => { main.innerHTML = html; })
    .catch(err => {
      main.innerHTML =
        `<div class="alert alert-danger m-3">Error reloading campuses:<br>${err}</div>`;
      console.error(err);
    });
}