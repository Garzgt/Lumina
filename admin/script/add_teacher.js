// ============================================================
// LUMINA – Add Teacher (Final, with duplicate‑email prevention)
// ============================================================

document.addEventListener('content-loaded', (e) => {
  if (!e.detail.includes('users/add_teacher.php')) return;
  initAddTeacherPage();
});

function initAddTeacherPage() {
  const form       = document.getElementById('addTeacherForm');
  const campusSel  = document.getElementById('campusSelect');
  const deptSel    = document.getElementById('departmentSelect');
  const emailField = document.getElementById('teacherEmail');
  const saveBtn    = document.getElementById('saveTeacherBtn');

  // ------------------------------------------------------------
  //  Campus → Department
  // ------------------------------------------------------------
  campusSel.addEventListener('change', async () => {
    const campus = campusSel.value;
    deptSel.innerHTML = '<option value="">Loading...</option>';
    if (!campus) {
      deptSel.innerHTML = '<option value="">Select Department</option>';
      return;
    }
    try {
      const res  = await fetch(`../api/academics/get_academics.php?load=departments&campus=${campus}`);
      const data = await res.json();
      deptSel.innerHTML = '<option value="">Select Department</option>';
      if (Array.isArray(data) && data.length) {
        data.forEach(d => deptSel.innerHTML += `<option value="${d.id}">${d.name}</option>`);
      } else {
        deptSel.innerHTML = '<option value="">No departments found</option>';
      }
    } catch (err) {
      console.error('Department load error:', err);
      deptSel.innerHTML = '<option value="">Error loading departments</option>';
    }
  });

  // ------------------------------------------------------------
  //  Email duplicate check on blur
  // ------------------------------------------------------------
  emailField.addEventListener('blur', async () => {
    const email = emailField.value.trim();
    if (!email) return;

    try {
      const res = await fetch('../api/users/teacher_crud.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ action: 'check_email', email }),
      });
      const result = await res.json();

      if (result.exists) {
        emailField.classList.add('is-invalid');
        saveBtn.disabled = true;
      } else {
        emailField.classList.remove('is-invalid');
        saveBtn.disabled = false;
      }
    } catch (err) {
      console.error('Email check error:', err);
    }
  });

  // ------------------------------------------------------------
  //  Submit Add‑Teacher Form
  // ------------------------------------------------------------
  form.addEventListener('submit', async (e) => {
    e.preventDefault();

    // If email invalid, don’t submit
    if (emailField.classList.contains('is-invalid')) return;

    const fd = new FormData(form);
    fd.append('action', 'add');

    // Generate random 6‑character password
    const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    let pwd = '';
    for (let i = 0; i < 6; i++) pwd += chars.charAt(Math.floor(Math.random() * chars.length));
    fd.append('password', pwd);

    try {
      const res  = await fetch('../api/users/teacher_crud.php', { method: 'POST', body: fd });
      const data = await res.json();

      if (data.success) {
        await Swal.fire({
          icon: 'success',
          title: 'Success',
          text: data.message,
          confirmButtonColor: '#A50000',
        });

        const main = document.getElementById('main-content');
        main.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-maroon"></div></div>';
        const html = await fetch('users/teachers.php').then(r => r.text());
        main.innerHTML = html;
      } else {
        await Swal.fire({
          icon: 'error',
          title: 'Error',
          text: data.message,
          confirmButtonColor: '#A50000',
        });
      }
    } catch (error) {
      console.error('Add Teacher submit error:', error);
      Swal.fire('Error', 'Failed to save teacher.', 'error');
    }
  });
}